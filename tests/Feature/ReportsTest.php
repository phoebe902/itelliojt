<?php

use App\Enums\UserRole;
use App\Models\AttendanceLog;

function logDay(int $studentId, int $daysBack, array $attrs = []): AttendanceLog
{
    return AttendanceLog::create(array_merge([
        'student_id' => $studentId, 'log_date' => today()->subDays($daysBack)->toDateString(), 'hours' => 8,
        'time_in' => '08:00:00', 'time_out' => '17:00:00', 'status' => 'present',
    ], $attrs));
}

it('counts logged, verified, late and absent days in the attendance report', function () {
    $s = makeStudent(['first_name' => 'Ana', 'last_name' => 'Reyes']);
    logDay($s->id, 1, ['verified_at' => now()]);
    logDay($s->id, 2, ['verified_at' => now(), 'status' => 'late']);
    logDay($s->id, 3);                                   // waiting for the supervisor
    logDay($s->id, 4, ['status' => 'absent', 'time_in' => null, 'time_out' => null, 'hours' => 0]);

    $coord = makeUser(UserRole::Coordinator);
    $csv   = $this->actingAs($coord)->get(route('reports.download', ['report' => 'attendance', 'format' => 'csv']))->assertOk()->streamedContent();

    expect($csv)->toContain('Days logged', 'Reyes')
        ->and($csv)->toContain(',4,2,1,0,1,1,16,8,');   // logged 4, verified 2, awaiting 1, flagged 0, late 1, absent 1, hours 16 / 8
});

it('limits the attendance report to a date range', function () {
    $s = makeStudent(['last_name' => 'Ranged']);
    logDay($s->id, 1, ['verified_at' => now()]);
    logDay($s->id, 30, ['verified_at' => now()]);

    $csv = $this->actingAs(makeUser(UserRole::Coordinator))->get(route('reports.download', [
        'report' => 'attendance', 'format' => 'csv', 'from' => today()->subDays(5)->toDateString(),
    ]))->streamedContent();

    expect($csv)->toContain('Ranged')->and($csv)->toContain(',1,1,0,0,0,0,8,0,');
});

it('shows completion clearance and status', function () {
    makeStudent(['last_name' => 'Finished', 'required_hours' => 10, 'rendered_hours' => 10, 'completed_at' => now()]);
    makeStudent(['last_name' => 'Behindly', 'required_hours' => 100, 'rendered_hours' => 5]);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('reports.index', ['report' => 'completion', 'status' => 'Completed']))
        ->assertOk()->assertSee('Finished')->assertDontSee('Behindly');
});

it('filters and searches the preview, and exports only what is filtered', function () {
    makeStudent(['first_name' => 'Juan', 'last_name' => 'Cruz', 'risk_level' => 'high']);
    makeStudent(['first_name' => 'Maria', 'last_name' => 'Santos', 'risk_level' => 'on_track']);
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('reports.index', ['report' => 'student-progress', 'q' => 'maria']))->assertOk()->assertSee('Santos')->assertDontSee('Cruz');
    $this->actingAs($coord)->get(route('reports.index', ['report' => 'student-progress', 'status' => 'High Risk']))->assertOk()->assertSee('Cruz')->assertDontSee('Santos');

    $csv = $this->actingAs($coord)->get(route('reports.download', ['report' => 'student-progress', 'format' => 'csv', 'q' => 'maria']))->streamedContent();
    expect($csv)->toContain('Santos')->and($csv)->not->toContain('Cruz');
});

it('pages through every row instead of cutting the preview at 50', function () {
    foreach (range(1, 60) as $i) {
        makeStudent(['last_name' => sprintf('Zed%02d', $i)]);
    }
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('reports.index'))->assertOk()->assertSee('Zed01')->assertDontSee('Zed60');
    $this->actingAs($coord)->get(route('reports.index', ['page' => 3]))->assertOk()->assertSee('Zed60');
});

it('shows a faculty supervisor only their own students', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['last_name' => 'Mine', 'faculty_id' => $faculty->id]);
    makeStudent(['last_name' => 'Theirs']);

    foreach (['student-progress', 'attendance', 'completion'] as $report) {
        $this->actingAs($faculty)->get(route('reports.index', ['report' => $report]))->assertOk()->assertSee('Mine')->assertDontSee('Theirs');
    }
    // they can download too, but only the rows of their own students
    $csv = $this->actingAs($faculty)->get(route('reports.download', ['report' => 'student-progress', 'format' => 'csv']))->assertOk()->streamedContent();
    expect($csv)->toContain('Mine')->not->toContain('Theirs');
});
