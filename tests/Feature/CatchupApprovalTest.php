<?php

use App\Enums\UserRole;
use App\Models\CatchupPlan;
use App\Models\Placement;
use App\Models\WeeklyTask;
use App\Support\CatchupRearranger;
use Database\Seeders\RiskDemoSeeder;

beforeEach(fn () => $this->travelTo(now()->next('Wednesday')->setTime(9, 0)));

function behindIntern(): array
{
    $company = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    [$intern, $student] = makeIntern(['company_id' => $company->id, 'required_hours' => 200]);
    Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'status' => 'active', 'start_date' => today()->subWeeks(4), 'end_date' => today()->addWeeks(4)]);

    $mk = fn (int $no, string $status, int $startsWeeksAgo) => WeeklyTask::create([
        'student_id' => $student->id, 'week_no' => $no, 'title' => "Week {$no}", 'hours' => 40, 'status' => $status,
        'starts_on' => today()->startOfWeek()->subWeeks($startsWeeksAgo), 'due_on' => today()->startOfWeek()->subWeeks($startsWeeksAgo)->addDays(6),
        'proof_type' => 'file_or_link',
    ]);
    $done    = $mk(1, 'approved', 3);
    $overdue = $mk(2, 'in_progress', 2);
    $back    = $mk(3, 'revision', 1);
    $next    = $mk(4, 'upcoming', -1);

    return compact('company', 'sup', 'intern', 'student', 'done', 'overdue', 'back', 'next');
}

it('works out a rearranged schedule that leaves finished weeks alone and puts returned work first', function () {
    ['student' => $student, 'done' => $done, 'overdue' => $overdue, 'back' => $back, 'next' => $next] = behindIntern();

    $rows = collect(CatchupRearranger::propose($student, 'standard'))->keyBy('task_id');

    expect($rows->has($done->id))->toBeFalse()
        ->and($rows->keys()->all())->toBe([$back->id, $overdue->id, $next->id])   // revision, then overdue, then upcoming
        ->and($rows[$back->id]['to_due'])->toBe(today()->addDays(7)->toDateString())            // 40 h at 40 h a week = 1 week
        ->and($rows[$overdue->id]['to_due'])->toBe(today()->addDays(14)->toDateString());

    // a longer duty day finishes the same weeks sooner
    $fast = collect(CatchupRearranger::propose($student, 'longer'))->keyBy('task_id');
    expect($fast[$next->id]['to_due'] <= $rows[$next->id]['to_due'])->toBeTrue();
});

it('stores the chosen plan with its proposal and changes no dates until the supervisor agrees', function () {
    ['intern' => $intern, 'overdue' => $overdue] = behindIntern();
    $before = $overdue->due_on->toDateString();

    $this->actingAs($intern)->postJson(route('student.progress.catchup'), ['plan' => 'standard', 'schedule' => '5 weekdays x 8 h'])->assertOk();

    $plan = CatchupPlan::firstOrFail();
    expect($plan->status)->toBe('pending')->and($plan->proposal)->not->toBeEmpty()
        ->and($overdue->fresh()->due_on->toDateString())->toBe($before);
});

it('rearranges the weeks when the company supervisor agrees', function () {
    ['intern' => $intern, 'sup' => $sup, 'overdue' => $overdue, 'back' => $back] = behindIntern();
    $this->actingAs($intern)->postJson(route('student.progress.catchup'), ['plan' => 'standard'])->assertOk();
    $plan = CatchupPlan::firstOrFail();

    $this->actingAs($sup)->get(route('supervisor.reschedules.index'))->assertOk()->assertSee('Catch-up plans')->assertSee('Agree and rearrange');
    $this->actingAs($sup)->patch(route('supervisor.catchups.decide', $plan), ['decision' => 'accepted', 'response' => 'Go for it.'])->assertSessionHas('status');

    expect($plan->fresh()->status)->toBe('accepted')->and($plan->fresh()->decided_by)->toBe($sup->id)
        ->and($back->fresh()->due_on->toDateString())->toBe(today()->addDays(7)->toDateString())
        ->and($overdue->fresh()->due_on->toDateString())->toBe(today()->addDays(14)->toDateString());

    $this->actingAs($intern)->get(route('student.progress.index'))->assertOk()->assertSee('Your supervisor agreed to your catch-up plan');
});

it('leaves the dates alone when the supervisor declines, and keeps other companies out', function () {
    ['intern' => $intern, 'sup' => $sup, 'overdue' => $overdue] = behindIntern();
    $before = $overdue->due_on->toDateString();
    $this->actingAs($intern)->postJson(route('student.progress.catchup'), ['plan' => 'longer'])->assertOk();
    $plan = CatchupPlan::firstOrFail();

    $stranger = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);
    $this->actingAs($stranger)->patch(route('supervisor.catchups.decide', $plan), ['decision' => 'accepted'])->assertForbidden();

    $this->actingAs($sup)->patch(route('supervisor.catchups.decide', $plan), ['decision' => 'declined', 'response' => 'Let us talk first.']);
    expect($plan->fresh()->status)->toBe('declined')->and($overdue->fresh()->due_on->toDateString())->toBe($before);

    // an answered plan cannot be answered again
    $this->actingAs($sup)->patch(route('supervisor.catchups.decide', $plan), ['decision' => 'accepted'])->assertSessionHas('error');
    expect($overdue->fresh()->due_on->toDateString())->toBe($before);
});

it('seeds an on-track and an at-risk intern of the same program with tasks for the whole OJT', function () {
    $this->seed([\Database\Seeders\ProgramSeeder::class, \Database\Seeders\CompanySeeder::class, RiskDemoSeeder::class]);
    $this->seed(RiskDemoSeeder::class);   // running it again must not duplicate anything

    $on = \App\Models\Student::where('student_number', 'BSIT-DEMO-0001')->firstOrFail();
    $at = \App\Models\Student::where('student_number', 'BSIT-DEMO-0002')->firstOrFail();

    expect($on->program_id)->toBe($at->program_id)->and($on->company_id)->toBe($at->company_id)
        ->and($on->weeklyTasks()->count())->toBe((int) ceil($on->required_hours / 40))
        ->and($at->weeklyTasks()->count())->toBe($on->weeklyTasks()->count())
        ->and($on->risk_level->value)->toBe('on_track')
        ->and($at->risk_level->value)->not->toBe('on_track')
        ->and(\App\Models\User::where('email', 'atrisk@student.test')->count())->toBe(1);
});

it('lets the company supervisor assign one task to several interns, or all, in one go', function () {
    $company = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $a = makeStudent(['company_id' => $company->id, 'required_hours' => 200]);
    $b = makeStudent(['company_id' => $company->id, 'required_hours' => 200]);
    $full = makeStudent(['company_id' => $company->id, 'required_hours' => 40]);   // 1 week allowed
    $full->weeklyTasks()->create(['week_no' => 1, 'title' => 'x', 'starts_on' => today(), 'due_on' => today()->addDays(6), 'hours' => 40, 'status' => 'upcoming', 'proof_type' => 'none']);
    $outsider = makeStudent(['company_id' => makeCompany()->id, 'required_hours' => 200]);

    $res = $this->actingAs($sup)->postJson(route('supervisor.assigntasks.store', $a), [
        'title' => 'Build the report page', 'weeks' => 2, 'proofType' => 'file', 'also' => [$b->id, $full->id, $outsider->id],
    ])->assertOk();

    expect($a->weeklyTasks()->count())->toBe(2)->and($b->weeklyTasks()->count())->toBe(2)
        ->and($full->weeklyTasks()->count())->toBe(1)                 // would go over the hours: skipped
        ->and($outsider->weeklyTasks()->count())->toBe(0)             // not this company's intern: ignored
        ->and($res->json('skipped'))->toBe([$full->full_name])
        ->and(array_keys($res->json('results')))->toEqualCanonicalizing([(string) $a->id, (string) $b->id]);
});
