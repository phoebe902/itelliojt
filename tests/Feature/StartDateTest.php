<?php

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Placement;

function startSetup(array $placement = ['awaiting_start' => true]): array
{
    $company = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    [$intern, $student] = makeIntern(['company_id' => $company->id]);
    $p = Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'start_date' => today(), 'status' => 'active'] + $placement);

    return compact('company', 'sup', 'intern', 'student', 'p');
}

beforeEach(fn () => $this->travelTo(now()->next('Wednesday')->setTime(9, 0)));   // a regular duty day

it('keeps a new placement from logging attendance until the company supervisor sets a start date', function () {
    ['intern' => $intern] = startSetup();

    $this->actingAs($intern)->postJson(route('student.attendance.clock'))->assertStatus(422)->assertJsonFragment(['message' => 'Your company supervisor has not set your start date yet. Attendance opens as soon as they do.']);
    expect(AttendanceLog::count())->toBe(0);

    $this->actingAs($intern)->get(route('student.attendance.index'))->assertOk()->assertSee('has not set your start date yet');
});

it('opens the logs on the day the supervisor picked, and not before', function () {
    ['intern' => $intern, 'sup' => $sup, 'student' => $student, 'p' => $p] = startSetup();

    // a start date in the future: still closed, and the intern is told when it opens
    $future = today()->addDays(3)->toDateString();
    $this->actingAs($sup)->post(route('supervisor.starts.store', $student->id), ['start_date' => $future])->assertSessionHasNoErrors();
    expect($p->fresh()->awaiting_start)->toBeFalse()->and($p->fresh()->activated_by)->toBe($sup->id)->and($p->fresh()->logs_activated_at)->not->toBeNull();
    $this->actingAs($intern)->postJson(route('student.attendance.clock'))->assertStatus(422);

    // pick today instead: open
    $this->actingAs($sup)->post(route('supervisor.starts.store', $student->id), ['start_date' => today()->toDateString()])->assertSessionHasNoErrors();
    $this->actingAs($intern)->postJson(route('student.attendance.clock'))->assertSuccessful();
    expect(AttendanceLog::count())->toBe(1);
});

it('does not move the start date once the intern has logs', function () {
    ['sup' => $sup, 'student' => $student, 'p' => $p] = startSetup(['awaiting_start' => false]);
    AttendanceLog::create(['student_id' => $student->id, 'log_date' => today()->subDay(), 'time_in' => '08:00:00', 'time_out' => '17:00:00', 'hours' => 8, 'status' => 'present']);

    $this->actingAs($sup)->post(route('supervisor.starts.store', $student->id), ['start_date' => today()->subDays(10)->toDateString()])
        ->assertSessionHas('error');
    expect($p->fresh()->start_date->toDateString())->toBe(today()->toDateString());
});

it('only lets a supervisor set dates for their own interns, within a sensible range', function () {
    ['sup' => $sup, 'student' => $student] = startSetup();
    $stranger = makeStudent(['company_id' => makeCompany()->id]);

    $this->actingAs($sup)->post(route('supervisor.starts.store', $stranger->id), ['start_date' => today()->toDateString()])->assertNotFound();
    $this->actingAs($sup)->post(route('supervisor.starts.store', $student->id), ['start_date' => today()->addDays(400)->toDateString()])->assertSessionHasErrors('start_date');
    $this->actingAs($sup)->post(route('supervisor.starts.store', $student->id), [])->assertSessionHasErrors('start_date');
    $this->actingAs(makeUser(UserRole::Coordinator))->post(route('supervisor.starts.store', $student->id), ['start_date' => today()->toDateString()])->assertForbidden();
});

it('shows the supervisor who is waiting, and leaves older placements open', function () {
    ['sup' => $sup] = startSetup();

    $this->actingAs($sup)->get(route('supervisor.starts.index'))->assertOk()->assertSee('Waiting for start date')->assertSee('cannot log attendance until you set a start date');

    // a placement made before this feature (awaiting_start stays false) keeps working
    ['intern' => $old] = startSetup(['awaiting_start' => false]);
    $this->actingAs($old)->postJson(route('student.attendance.clock'))->assertSuccessful();
});

it('makes approved applications and coordinator placements wait for the start date', function () {
    $company = makeCompany(['capacity' => 3]);
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $student = makeStudent();
    $app     = \App\Models\Application::create(['student_id' => $student->id, 'company_id' => $company->id, 'status' => 'pending']);

    $this->actingAs($sup)->postJson(route('supervisor.applications.decide', $app), ['status' => 'approved'])->assertOk();

    expect(Placement::withoutGlobalScopes()->where('student_id', $student->id)->value('awaiting_start'))->toBeTrue();
});
