<?php

use App\Enums\UserRole;
use App\Models\ActionPlan;
use App\Models\AttendanceLog;
use App\Models\Placement;
use App\Models\RiskSnapshot;
use App\Models\TaskRescheduleRequest;
use App\Models\WeeklyTask;
use App\Support\ActionCatalog;
use App\Support\ActionPlans;
use App\Support\ProgressForecast;
use App\Support\TaskSuggestions;

/** A placed student: 486 required hours and an end date close enough to make the pace matter */
function placedStudent(array $student = [], int $daysLeft = 20, int $daysAgo = 30)
{
    $company = makeCompany();
    $s = makeStudent(array_merge(['company_id' => $company->id, 'required_hours' => 486], $student));
    Placement::create(['student_id' => $s->id, 'company_id' => $company->id, 'start_date' => today()->subDays($daysAgo), 'end_date' => today()->addDays($daysLeft), 'status' => 'active']);

    return $s;
}

function weekTask(int $studentId, int $week, array $attrs = []): WeeklyTask
{
    return WeeklyTask::create(array_merge([
        'student_id' => $studentId, 'week_no' => $week, 'title' => "Task {$week}", 'hours' => 40,
        'starts_on' => today()->subDays(10)->toDateString(), 'due_on' => today()->addDays(5)->toDateString(), 'status' => 'in_progress',
    ], $attrs));
}

function attend(int $studentId, int $daysBack, array $attrs = []): AttendanceLog
{
    return AttendanceLog::create(array_merge([
        'student_id' => $studentId, 'log_date' => today()->subDays($daysBack)->toDateString(), 'hours' => 8,
        'time_in' => '08:00:00', 'time_out' => '17:00:00', 'status' => 'present',
    ], $attrs));
}

// ---- reasons and score -------------------------------------------------------------------------------

it('explains a student who is behind with reasons and a score', function () {
    $s = placedStudent();

    $f   = app(ProgressForecast::class)->forStudent($s);
    $keys = array_column($f['reasons'], 'key');

    expect($f['level'])->toBe('high')
        ->and($keys)->toContain('pace', 'silent')
        ->and($f['score'])->toBeGreaterThan(50)
        ->and($f['reasons'][0]['weight'])->toBeGreaterThanOrEqual($f['reasons'][1]['weight'])   // biggest reason first
        ->and($f['needed_per_week'])->toBeGreaterThan(50)
        ->and($f['needs_extension'])->toBeTrue();
});

it('reports no reasons for a student who attends steadily', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    for ($i = 1; $i <= 13; $i++) {
        if (today()->subDays($i)->isWeekday()) {
            attend($s->id, $i, ['verified_at' => now()]);
        }
    }

    $f = app(ProgressForecast::class)->forStudent($s);

    expect($f['level'])->toBe('on_track')
        ->and($f['reasons'])->toBe([])
        ->and($f['score'])->toBe(0)
        ->and($f['projected_finish']->lte($f['deadline']))->toBeTrue();
});

it('flags overdue weeks and returned weeks as reasons', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    weekTask($s->id, 1, ['due_on' => today()->subDays(3)->toDateString()]);
    weekTask($s->id, 2, ['status' => 'revision']);

    $keys = array_column(app(ProgressForecast::class)->forStudent($s)['reasons'], 'key');

    expect($keys)->toContain('overdue', 'revision');
});

// ---- snapshots and trend -----------------------------------------------------------------------------

it('keeps one snapshot per student per day', function () {
    $s = placedStudent();

    app(ProgressForecast::class)->refresh($s);
    app(ProgressForecast::class)->refresh($s);

    expect(RiskSnapshot::where('student_id', $s->id)->count())->toBe(1)
        ->and(RiskSnapshot::first()->reasons)->not->toBeEmpty();
});

it('says whether a student is better or worse than a week ago', function () {
    $s = placedStudent();
    $old = RiskSnapshot::create(['student_id' => $s->id, 'snapshot_date' => today()->subDays(7), 'level' => 'high', 'score' => 70]);

    $better = RiskSnapshot::create(['student_id' => $s->id, 'snapshot_date' => today(), 'level' => 'medium', 'score' => 40]);
    expect(RiskSnapshot::trend($better, $old)['direction'])->toBe('better');

    $better->update(['score' => 72]);
    expect(RiskSnapshot::trend($better->fresh(), $old)['direction'])->toBe('same');

    $better->update(['score' => 90]);
    expect(RiskSnapshot::trend($better->fresh(), $old)['direction'])->toBe('worse')
        ->and(RiskSnapshot::trend(null, $old))->toBeNull();
});

// ---- catalog -----------------------------------------------------------------------------------------

it('only suggests actions that answer the student\'s reasons', function () {
    $s = placedStudent();
    $keys = array_column(ActionCatalog::suggest(app(ProgressForecast::class)->forStudent($s), $s), 'key');

    expect($keys)->toContain('extra_hours', 'daily_attendance', 'request_extension')
        ->and($keys)->not->toContain('on_time', 'clear_overdue');
});

// ---- plans -------------------------------------------------------------------------------------------

it('starts a plan right away unless an action needs the coordinator', function () {
    $s = placedStudent();

    $plan = app(ActionPlans::class)->create($s, ['extra_hours', 'daily_attendance']);

    expect($plan->status)->toBe('active')
        ->and($plan->items)->toHaveCount(2)
        ->and($plan->items->first()->metric)->toBe('weekly_hours')
        ->and($plan->level_at_start)->toBe('on_track')
        ->and($plan->review_on->gte(today()->addWeeks(2)))->toBeTrue();
});

it('holds a plan with an extension request until it is approved', function () {
    $s = placedStudent();

    $plan = app(ActionPlans::class)->create($s, ['request_extension']);

    expect($plan->status)->toBe('pending');
});

it('caps a plan at three actions and counts a custom action', function () {
    $s = placedStudent();

    $plan = app(ActionPlans::class)->create($s, ['extra_hours', 'daily_attendance', 'request_extension', 'talk_supervisor'], 'My own');

    expect($plan->items)->toHaveCount(3);
});

it('measures attendance days from the day the plan started', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    $plan = app(ActionPlans::class)->create($s, ['daily_attendance']);
    $item = $plan->items->first();

    // an earlier log does not count; today's does when it is a weekday
    attend($s->id, 3);
    $p = app(ActionPlans::class)->progress($item, $plan, $s);
    expect($p['current'])->toBe(0.0)->and($p['met'])->toBeFalse();

    if (today()->isWeekday()) {
        attend($s->id, 0);
        $p = app(ActionPlans::class)->progress($item, $plan, $s);
        expect($p['current'])->toBe(1.0);
    }
});

it('measures a shrinking number against where it started', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    $a = weekTask($s->id, 1, ['due_on' => today()->subDays(4)->toDateString()]);
    $b = weekTask($s->id, 2, ['due_on' => today()->subDays(2)->toDateString()]);

    $plan = app(ActionPlans::class)->create($s, ['clear_overdue']);
    $item = $plan->items->first();
    expect($item->baseline)->toBe(2.0);

    $a->update(['status' => 'submitted']);
    $p = app(ActionPlans::class)->progress($item, $plan, $s);
    expect($p['percent'])->toBe(50)->and($p['met'])->toBeFalse();

    $b->update(['status' => 'submitted']);
    expect(app(ActionPlans::class)->progress($item, $plan, $s)['met'])->toBeTrue();
});

it('closes a plan as helped when every target is met', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    $a = weekTask($s->id, 1, ['due_on' => today()->subDays(4)->toDateString()]);
    $plan = app(ActionPlans::class)->create($s, ['clear_overdue']);
    $plan->update(['started_on' => today()->subDays(5)->toDateString()]);   // past the 3-day minimum

    $a->update(['status' => 'submitted']);
    $closed = app(ActionPlans::class)->evaluate($s->fresh());

    expect($closed->status)->toBe('completed')
        ->and($closed->outcome)->toBe('helped')
        ->and($closed->items->first()->status)->toBe('done');
});

it('closes a plan on its review date and records when it did not help', function () {
    $s = placedStudent();
    $plan = app(ActionPlans::class)->create($s, ['daily_attendance']);
    $plan->update(['review_on' => today()->subDay()->toDateString()]);

    $closed = app(ActionPlans::class)->evaluate($s->fresh());

    expect($closed->status)->toBe('closed')
        ->and($closed->outcome)->toBe('not_helped')
        ->and($closed->items->first()->status)->toBe('missed');
});

it('checks the plan whenever the forecast is refreshed', function () {
    $s = placedStudent();
    $plan = app(ActionPlans::class)->create($s, ['daily_attendance']);
    $plan->update(['review_on' => today()->subDay()->toDateString()]);

    app(ProgressForecast::class)->refresh($s);

    expect($plan->fresh()->status)->toBe('closed');
});

// ---- the student's page ------------------------------------------------------------------------------

it('lets an intern pick actions and see them tracked', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id, 'required_hours' => 486, 'risk_level' => 'high']);
    Placement::create(['student_id' => $s->id, 'company_id' => $s->company_id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);

    $this->actingAs($user)->get(route('student.plan.index'))->assertSuccessful()->assertSee('What is slowing you down');

    $this->actingAs($user)->post(route('student.plan.store'), ['actions' => ['daily_attendance']])->assertRedirect(route('student.plan.index'));

    expect(ActionPlan::where('student_id', $s->id)->count())->toBe(1);
    $this->actingAs($user)->get(route('student.plan.index'))->assertSuccessful()->assertSee('Clock in every working day');
});

it('refuses a second open plan and an empty or oversized choice', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id, 'required_hours' => 486, 'risk_level' => 'medium']);
    Placement::create(['student_id' => $s->id, 'company_id' => $s->company_id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);

    $this->actingAs($user)->post(route('student.plan.store'), ['actions' => []])->assertSessionHas('error');
    $this->actingAs($user)->post(route('student.plan.store'), ['actions' => ['extra_hours', 'daily_attendance', 'request_extension', 'talk_supervisor']])->assertSessionHasErrors('actions');

    $this->actingAs($user)->post(route('student.plan.store'), ['actions' => ['extra_hours']]);
    $this->actingAs($user)->post(route('student.plan.store'), ['actions' => ['daily_attendance']])->assertSessionHas('error');

    expect(ActionPlan::count())->toBe(1);
});

it('lets an intern close their plan but not somebody else\'s', function () {
    [$user, $s]  = makeIntern(['company_id' => makeCompany()->id]);
    [$other, $o] = makeIntern();
    $mine   = app(ActionPlans::class)->create(placedStudentFor($s), ['extra_hours']);
    $theirs = app(ActionPlans::class)->create(placedStudentFor($o), ['extra_hours']);

    $this->actingAs($user)->post(route('student.plan.abandon', $theirs))->assertForbidden();
    $this->actingAs($user)->post(route('student.plan.abandon', $mine))->assertRedirect();

    expect($mine->fresh()->status)->toBe('abandoned')->and($theirs->fresh()->status)->toBe('active');
});

function placedStudentFor($student)
{
    $company = $student->company_id ? $student->company : makeCompany();
    $student->update(['company_id' => $company->id, 'required_hours' => 486]);
    Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);

    return $student->fresh();
}

// ---- the coordinator's page --------------------------------------------------------------------------

it('lets a coordinator approve a pending plan, which then starts today', function () {
    $s = placedStudent();
    $plan = app(ActionPlans::class)->create($s, ['request_extension']);
    $coordinator = makeUser(UserRole::Coordinator);

    $this->actingAs($coordinator)->get(route('plans.index', ['tab' => 'pending']))->assertSuccessful()->assertSee($s->full_name);
    $this->actingAs($coordinator)->patch(route('plans.decide', $plan), ['decision' => 'approved', 'note' => 'Go ahead'])->assertRedirect();

    $plan->refresh();
    expect($plan->status)->toBe('active')->and($plan->started_on->isToday())->toBeTrue()->and($plan->coordinator_note)->toBe('Go ahead');
});

it('lets a coordinator decline, confirm a manual action and add a required one', function () {
    $s = placedStudent();
    $coordinator = makeUser(UserRole::Coordinator);

    $declined = app(ActionPlans::class)->create($s, ['request_extension']);
    $this->actingAs($coordinator)->patch(route('plans.decide', $declined), ['decision' => 'declined'])->assertRedirect();
    expect($declined->fresh()->status)->toBe('declined')->and($declined->fresh()->outcome)->toBe('declined');

    $plan = app(ActionPlans::class)->create($s, ['talk_supervisor']);
    $item = $plan->items->first();
    $this->actingAs($coordinator)->patch(route('plans.items.confirm', $item))->assertRedirect();
    expect($item->fresh()->confirmed_at)->not->toBeNull();

    $this->actingAs($coordinator)->post(route('plans.require', $plan), ['action' => 'daily_attendance'])->assertSessionHas('status');
    expect($plan->items()->where('required_by_coordinator', true)->count())->toBe(1);
});

it('keeps plans visible but read-only for the administrator and scoped for faculty', function () {
    $s = placedStudent();
    $plan = app(ActionPlans::class)->create($s, ['request_extension']);

    $head = makeUser(UserRole::Administrator);
    $this->actingAs($head)->get(route('plans.index', ['tab' => 'pending']))->assertSuccessful()->assertSee($s->full_name);
    $this->actingAs($head)->patch(route('plans.decide', $plan), ['decision' => 'approved'])->assertForbidden();

    $faculty = makeUser(UserRole::FacultySupervisor);
    $this->actingAs($faculty)->get(route('plans.index', ['tab' => 'pending']))->assertSuccessful()->assertDontSee($s->full_name);
    $s->update(['faculty_id' => $faculty->id]);
    $this->actingAs($faculty)->get(route('plans.index', ['tab' => 'pending']))->assertSee($s->full_name);

    [$intern] = makeIntern();
    $this->actingAs($intern)->get(route('plans.index'))->assertForbidden();
});

// ---- task order and due date requests ---------------------------------------------------------------

it('orders open weeks: returned, then overdue oldest first, then due soon, then later', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    weekTask($s->id, 1, ['due_on' => today()->addDays(12)->toDateString()]);                     // later
    weekTask($s->id, 2, ['due_on' => today()->addDays(2)->toDateString()]);                      // due soon
    weekTask($s->id, 3, ['due_on' => today()->subDays(2)->toDateString()]);                      // overdue
    weekTask($s->id, 4, ['due_on' => today()->subDays(6)->toDateString()]);                      // overdue, older
    weekTask($s->id, 5, ['status' => 'revision']);                                               // returned
    weekTask($s->id, 6, ['status' => 'submitted']);                                              // not listed

    $r = app(TaskSuggestions::class)->for($s);

    expect(collect($r['items'])->map(fn ($i) => $i['task']->week_no)->all())->toBe([5, 4, 3, 2, 1])
        ->and($r['waiting'])->toBe(1)
        ->and($r['headline'])->toContain('3 tasks need');
});

it('never changes the supervisor\'s tasks when suggesting an order', function () {
    $s = placedStudent();
    $t = weekTask($s->id, 1, ['due_on' => today()->subDays(2)->toDateString()]);
    $before = $t->fresh()->only(['due_on', 'status', 'title']);

    app(TaskSuggestions::class)->for($s);

    expect($t->fresh()->only(['due_on', 'status', 'title']))->toEqual($before);
});

it('sends a due date request that only the supervisor can approve', function () {
    $company = makeCompany();
    [$user, $s] = makeIntern(['company_id' => $company->id]);
    $task = weekTask($s->id, 1, ['due_on' => today()->addDays(2)->toDateString()]);
    $sup  = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $new  = today()->addDays(9)->toDateString();

    $this->actingAs($user)->post(route('student.tasks.reschedule', $task), ['proposed_due_on' => $new, 'reason' => 'Exams this week'])->assertSessionHas('status');
    expect($task->fresh()->due_on->toDateString())->toBe(today()->addDays(2)->toDateString());   // unchanged until approved

    // one open request per task
    $this->actingAs($user)->post(route('student.tasks.reschedule', $task), ['proposed_due_on' => $new, 'reason' => 'Again please'])->assertSessionHas('error');

    $req = TaskRescheduleRequest::first();
    $this->actingAs($sup)->get(route('supervisor.reschedules.index'))->assertSuccessful()->assertSee('Exams this week');
    $this->actingAs($sup)->patch(route('supervisor.reschedules.decide', $req), ['decision' => 'approved'])->assertRedirect();

    expect($task->fresh()->due_on->toDateString())->toBe($new)->and($req->fresh()->status)->toBe('approved');
});

it('rejects a request that moves the date backwards or too far', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id]);
    $task = weekTask($s->id, 1, ['due_on' => today()->addDays(5)->toDateString()]);

    $this->actingAs($user)->post(route('student.tasks.reschedule', $task), ['proposed_due_on' => today()->addDays(3)->toDateString(), 'reason' => 'Earlier please'])->assertSessionHas('error');
    $this->actingAs($user)->post(route('student.tasks.reschedule', $task), ['proposed_due_on' => today()->addDays(40)->toDateString(), 'reason' => 'Much later'])->assertSessionHas('error');

    expect(TaskRescheduleRequest::count())->toBe(0);
});

it('keeps another company\'s supervisor out of the request', function () {
    $company = makeCompany();
    [, $s] = makeIntern(['company_id' => $company->id]);
    $task = weekTask($s->id, 1);
    $req = TaskRescheduleRequest::create(['weekly_task_id' => $task->id, 'student_id' => $s->id, 'current_due_on' => $task->due_on, 'proposed_due_on' => today()->addDays(9), 'reason' => 'More time']);

    $stranger = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);
    $this->actingAs($stranger)->patch(route('supervisor.reschedules.decide', $req), ['decision' => 'approved'])->assertForbidden();
});

it('renders the new pages for the roles that own them', function () {
    $company = makeCompany();
    [$intern, $s] = makeIntern(['company_id' => $company->id]);
    weekTask($s->id, 1, ['due_on' => today()->subDay()->toDateString()]);

    $this->actingAs($intern)->get(route('student.tasks.index'))->assertSuccessful()->assertSee('What to do first');
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('students.show', $s))->assertSuccessful()->assertSee('Risk analysis');
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('monitoring.index'))->assertSuccessful();
    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]))->get(route('supervisor.reschedules.index'))->assertSuccessful();
});

// ---- fixed deadlines ---------------------------------------------------------------------------------

it('lets a supervisor lock and unlock a week, and only for their own interns', function () {
    $company = makeCompany();
    [, $s] = makeIntern(['company_id' => $company->id]);
    $task = weekTask($s->id, 1);
    $sup  = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->postJson(route('supervisor.assigntasks.fixed', $task), ['fixed' => true])->assertSuccessful()->assertJson(['fixed' => true]);
    expect($task->fresh()->is_fixed)->toBeTrue();

    $this->actingAs($sup)->postJson(route('supervisor.assigntasks.fixed', $task), ['fixed' => false])->assertJson(['fixed' => false]);
    expect($task->fresh()->is_fixed)->toBeFalse();

    $stranger = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);
    $this->actingAs($stranger)->postJson(route('supervisor.assigntasks.fixed', $task), ['fixed' => true])->assertForbidden();
});

it('creates weeks as fixed when the supervisor asks for it', function () {
    $company = makeCompany();
    [, $s] = makeIntern(['company_id' => $company->id, 'required_hours' => 486]);
    $sup = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->postJson(route('supervisor.assigntasks.store', $s), [
        'title' => 'Client launch', 'weeks' => 2, 'proofType' => 'none', 'fixed' => true,
    ])->assertSuccessful();

    expect(WeeklyTask::where('student_id', $s->id)->pluck('is_fixed')->all())->toBe([true, true]);

    $this->actingAs($sup)->postJson(route('supervisor.assigntasks.store', $s), ['title' => 'Docs', 'weeks' => 1, 'proofType' => 'none'])->assertSuccessful();
    expect(WeeklyTask::where('student_id', $s->id)->where('title', 'Docs')->first()->is_fixed)->toBeFalse();
});

it('does not let an intern ask to move a fixed week', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id]);
    $task = weekTask($s->id, 1, ['is_fixed' => true, 'due_on' => today()->addDays(3)->toDateString()]);

    $this->actingAs($user)->post(route('student.tasks.reschedule', $task), ['proposed_due_on' => today()->addDays(8)->toDateString(), 'reason' => 'I need more time'])
        ->assertSessionHas('error');

    expect(TaskRescheduleRequest::count())->toBe(0);
});

it('marks a fixed week in the suggested order and offers no way to move it', function () {
    $s = placedStudent(['required_hours' => 200], 60, 20);
    weekTask($s->id, 1, ['is_fixed' => true, 'due_on' => today()->addDays(2)->toDateString()]);
    weekTask($s->id, 2, ['due_on' => today()->addDays(3)->toDateString()]);

    $rows = collect(app(TaskSuggestions::class)->for($s)['items'])->keyBy(fn ($r) => $r['task']->week_no);

    expect($rows[1]['fixed'])->toBeTrue()->and($rows[1]['can_move'])->toBeFalse()
        ->and($rows[2]['fixed'])->toBeFalse()->and($rows[2]['can_move'])->toBeTrue();
});

it('answers a waiting request when the supervisor locks the week afterwards', function () {
    $company = makeCompany();
    [, $s] = makeIntern(['company_id' => $company->id]);
    $task = weekTask($s->id, 1);
    $req  = TaskRescheduleRequest::create(['weekly_task_id' => $task->id, 'student_id' => $s->id, 'current_due_on' => $task->due_on, 'proposed_due_on' => today()->addDays(9), 'reason' => 'More time']);
    $sup  = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->postJson(route('supervisor.assigntasks.fixed', $task), ['fixed' => true])->assertSuccessful();

    expect($req->fresh()->status)->toBe('declined')->and($req->fresh()->response)->toBe('This week has a fixed deadline.');
});

it('declines an approval that arrives after the week was locked', function () {
    $company = makeCompany();
    [, $s] = makeIntern(['company_id' => $company->id]);
    $task = weekTask($s->id, 1, ['due_on' => today()->addDays(2)->toDateString()]);
    $req  = TaskRescheduleRequest::create(['weekly_task_id' => $task->id, 'student_id' => $s->id, 'current_due_on' => $task->due_on, 'proposed_due_on' => today()->addDays(9), 'reason' => 'More time']);
    $task->update(['is_fixed' => true]);   // locked without going through the toggle
    $sup = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->patch(route('supervisor.reschedules.decide', $req), ['decision' => 'approved'])->assertRedirect();

    expect($task->fresh()->due_on->toDateString())->toBe(today()->addDays(2)->toDateString())->and($req->fresh()->status)->toBe('declined');
});


// ---- on-track students are not asked to plan ---------------------------------------------------------

it('does not suggest an action plan to an on-track intern', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id, 'required_hours' => 486, 'risk_level' => 'on_track']);
    Placement::create(['student_id' => $s->id, 'company_id' => $s->company_id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);

    $this->actingAs($user)->get(route('student.plan.index'))
        ->assertSuccessful()->assertSee('You are on track')->assertDontSee('Choose how you will get back on track');

    $this->actingAs($user)->post(route('student.plan.store'), ['actions' => ['daily_attendance']])->assertSessionHas('error');
    expect(ActionPlan::count())->toBe(0);
});

it('tells an intern plainly whether they are on track or at risk, with a plan button only when at risk', function () {
    [$ok]   = makeIntern(['risk_level' => 'on_track']);
    [$risk] = makeIntern(['risk_level' => 'high']);

    $this->actingAs($ok)->get(route('dashboard'))->assertSuccessful()->assertSee('On track')->assertDontSee('See action plan');
    $this->actingAs($risk)->get(route('dashboard'))->assertSuccessful()->assertSee('At risk')->assertSee('See action plan');
});

it('gives the at-risk intern a preview of what each action would change', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id, 'required_hours' => 486, 'risk_level' => 'high']);
    Placement::create(['student_id' => $s->id, 'company_id' => $s->company_id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);

    $this->actingAs($user)->get(route('student.plan.index'))
        ->assertSuccessful()->assertSee('If you do this')->assertViewHas('preview', fn ($p) => isset($p['actions']['daily_attendance']) && $p['actions']['daily_attendance']['weekly'] === 40.0);
});

it('previews the open tasks rearranged at the pace each action gives', function () {
    [$user, $s] = makeIntern(['company_id' => makeCompany()->id, 'required_hours' => 486, 'risk_level' => 'high']);
    Placement::create(['student_id' => $s->id, 'company_id' => $s->company_id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);
    weekTask($s->id, 1, ['due_on' => today()->addDays(10)->toDateString()]);
    weekTask($s->id, 2, ['status' => 'revision', 'due_on' => today()->addDays(12)->toDateString()]);

    $this->actingAs($user)->get(route('student.plan.index'))->assertSuccessful()
        ->assertViewHas('preview', function ($p) {
            $at40 = $p['tasks']['byWeekly']['40'] ?? [];

            return count($p['tasks']['now']) === 2 && count($at40) === 2
                && $at40[0]['label'] === 'Week 2';   // the returned week goes first
        });
});
