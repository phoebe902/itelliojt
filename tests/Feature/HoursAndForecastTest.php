<?php

use App\Models\AttendanceLog;
use App\Models\Placement;
use App\Support\ProgressForecast;

function log_(int $studentId, $date, array $attrs = []): AttendanceLog
{
    return AttendanceLog::create(array_merge([
        'student_id' => $studentId, 'log_date' => $date->toDateString(), 'hours' => 8,
        'time_in' => '08:00:00', 'time_out' => '17:00:00', 'status' => 'present',
    ], $attrs));
}

it('counts carried hours plus verified days, and lists unverified days as pending', function () {
    $s = makeStudent(['carried_hours' => 100]);
    log_($s->id, today()->subDays(3), ['verified_at' => now()]);
    log_($s->id, today()->subDays(2));                           // clocked out, not verified yet
    log_($s->id, today()->subDays(1), ['is_flagged' => true]);   // flagged: counts for nothing

    $h = app(ProgressForecast::class)->hours($s);

    expect($h['verified'])->toBe(108.0)
        ->and($h['pending'])->toBe(8.0);
});

it('sets rendered hours to carried plus verified hours', function () {
    $s = makeStudent(['carried_hours' => 20, 'rendered_hours' => 999]);
    log_($s->id, today()->subDays(2), ['verified_at' => now()]);

    app(ProgressForecast::class)->syncHours($s);

    expect($s->fresh()->rendered_hours)->toBe(28);
});

it('does not change hours for a student with no logs and no carried hours', function () {
    $s = makeStudent(['carried_hours' => 0, 'rendered_hours' => 50]);

    app(ProgressForecast::class)->syncHours($s);

    expect($s->fresh()->rendered_hours)->toBe(50);
});

it('has no forecast without a placement', function () {
    expect(app(ProgressForecast::class)->forStudent(makeStudent()))->toBeNull();
});

it('marks a student with no attendance and a close end date as high risk', function () {
    $s = makeStudent(['required_hours' => 486]);
    Placement::create(['student_id' => $s->id, 'company_id' => makeCompany()->id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(5), 'status' => 'active']);

    expect(app(ProgressForecast::class)->forStudent($s)['level'])->toBe('high');
});

it('marks a student who attends steadily as on track', function () {
    $s = makeStudent(['required_hours' => 200]);
    Placement::create(['student_id' => $s->id, 'company_id' => makeCompany()->id, 'start_date' => today()->subDays(20), 'end_date' => today()->addDays(60), 'status' => 'active']);

    for ($i = 1; $i <= 13; $i++) {
        $d = today()->subDays($i);
        if ($d->isWeekday()) {
            log_($s->id, $d, ['verified_at' => now()]);
        }
    }

    expect(app(ProgressForecast::class)->forStudent($s)['level'])->toBe('on_track');
});

it('uses the thresholds set by the administrator', function () {
    $s = makeStudent(['required_hours' => 486]);
    Placement::create(['student_id' => $s->id, 'company_id' => makeCompany()->id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(5), 'status' => 'active']);

    // With nothing logged coverage is 0, so even a 0% high-risk threshold cannot reach "high"
    \App\Models\Setting::set('risk_high_coverage', 0);
    \App\Models\Setting::set('risk_medium_coverage', 100);

    expect(app(ProgressForecast::class)->forStudent($s)['level'])->toBe('medium');
});

it('refreshes risk level and rendered hours when a supervisor verifies a day', function () {
    $company = makeCompany();
    $sup     = makeUser(\App\Enums\UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $s       = makeStudent(['company_id' => $company->id, 'required_hours' => 486, 'risk_level' => 'on_track']);
    Placement::create(['student_id' => $s->id, 'company_id' => $company->id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(5), 'status' => 'active']);
    $log = log_($s->id, today()->subDays(2));

    $this->actingAs($sup)->postJson(route('supervisor.attendance.verify'), ['ids' => [$log->id]])->assertSuccessful();

    $s->refresh();
    expect($s->rendered_hours)->toBe(8)
        ->and($s->risk_level->value)->toBe('high');
});

it('writes a cohort snapshot when the forecast command runs', function () {
    $company = makeCompany();
    $s       = makeStudent(['company_id' => $company->id]);
    Placement::create(['student_id' => $s->id, 'company_id' => $company->id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(5), 'status' => 'active']);

    $this->artisan('ojt:forecast')->assertSuccessful();

    expect(\App\Models\ForecastSnapshot::count())->toBe(1);
});
