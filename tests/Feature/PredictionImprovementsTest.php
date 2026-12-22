<?php

use App\Enums\UserRole;
use App\Models\MonitoringReport;
use App\Models\Placement;
use App\Models\RiskSnapshot;
use App\Models\Setting;
use App\Models\WeeklyTask;
use App\Support\PredictionAccuracy;
use App\Support\ProgressForecast;

/** An intern who attends every weekday and so is comfortably on pace */
function steadyIntern(array $over = []): \App\Models\Student
{
    $s = makeStudent($over + ['required_hours' => 200]);
    Placement::create(['student_id' => $s->id, 'company_id' => makeCompany()->id, 'start_date' => today()->subDays(20), 'end_date' => today()->addDays(60), 'status' => 'active']);
    for ($i = 1; $i <= 14; $i++) {
        $d = today()->subDays($i);
        if ($d->isWeekday()) {
            log_($s->id, $d, ['verified_at' => now()]);
        }
    }

    return $s;
}

function forecast(\App\Models\Student $s): array
{
    return app(ProgressForecast::class)->forStudent($s);
}

it('adds a concern when the faculty supervisor\'s latest visit says needs attention', function () {
    $s = steadyIntern();
    expect(collect(forecast($s)['reasons'])->pluck('key'))->not->toContain('monitoring');

    $author = makeUser(UserRole::FacultySupervisor);
    MonitoringReport::create(['student_id' => $s->id, 'author_id' => $author->id, 'visit_date' => today()->subDays(3), 'mode' => 'onsite',
        'standing' => 'needs_attention', 'findings' => 'Often away from the workstation.']);

    $reason = collect(forecast($s)['reasons'])->firstWhere('key', 'monitoring');
    expect($reason)->not->toBeNull()->and($reason['weight'])->toBe(8)->and($reason['detail'])->toContain('needs attention');

    // a later visit that says on track clears it
    MonitoringReport::create(['student_id' => $s->id, 'author_id' => $author->id, 'visit_date' => today()->subDay(), 'mode' => 'onsite', 'standing' => 'on_track', 'findings' => 'Better.']);
    expect(collect(forecast($s)['reasons'])->pluck('key'))->not->toContain('monitoring');
});

it('lets the administrator switch an indicator off or change its weight', function () {
    $s = steadyIntern();
    $author = makeUser(UserRole::FacultySupervisor);
    MonitoringReport::create(['student_id' => $s->id, 'author_id' => $author->id, 'visit_date' => today()->subDays(2), 'mode' => 'onsite', 'standing' => 'critical', 'findings' => 'x']);

    expect(collect(forecast($s)['reasons'])->firstWhere('key', 'monitoring')['weight'])->toBe(15);

    Setting::set('risk_w_monitoring', 30);                       // twice the default
    expect(collect(forecast($s)['reasons'])->firstWhere('key', 'monitoring')['weight'])->toBe(30);

    Setting::set('risk_on_monitoring', '0');                     // off
    expect(collect(forecast($s)['reasons'])->pluck('key'))->not->toContain('monitoring');
});

it('raises an intern whose hours look fine but whose concern score is high', function () {
    $s = steadyIntern();
    expect(forecast($s)['level'])->toBe('on_track');

    // overdue weeks and a critical visit push the score past the line even though the hours are on pace
    foreach ([1, 2, 3] as $n) {
        WeeklyTask::create(['student_id' => $s->id, 'week_no' => $n, 'title' => "W{$n}", 'hours' => 40, 'status' => 'in_progress',
            'starts_on' => today()->subWeeks(5), 'due_on' => today()->subWeeks(4), 'proof_type' => 'none']);
    }
    MonitoringReport::create(['student_id' => $s->id, 'author_id' => makeUser(UserRole::FacultySupervisor)->id, 'visit_date' => today()->subDay(),
        'mode' => 'onsite', 'standing' => 'critical', 'findings' => 'x']);
    Setting::set('risk_escalate_score', 25);

    $f = forecast($s);
    expect($f['score'])->toBeGreaterThanOrEqual(25)->and($f['base_level'])->toBe('on_track')->and($f['level'])->toBe('medium')->and($f['escalated'])->toBeTrue();
});

it('says how sure it is and gives a best and worst finish', function () {
    $steady = forecast(steadyIntern());
    expect($steady['confidence'])->toBe('high')->and($steady['finish_best'])->not->toBeNull();

    $few = makeStudent(['required_hours' => 200]);
    Placement::create(['student_id' => $few->id, 'company_id' => makeCompany()->id, 'start_date' => today()->subDays(3), 'end_date' => today()->addDays(60), 'status' => 'active']);
    log_($few->id, today()->subDay(), ['verified_at' => now()]);
    $f = forecast($few);
    expect($f['confidence'])->toBe('low')->and($f['early_estimate'])->toBeTrue();
});

it('keeps a level set by hand for a week, then lets the forecast take over', function () {
    $coord = makeUser(UserRole::Coordinator);
    $s = steadyIntern();

    $this->actingAs($coord)->patch(route('monitoring.risk', $s), ['risk_level' => 'high'])->assertSessionHas('status');
    app(ProgressForecast::class)->refresh($s->fresh());
    expect($s->fresh()->risk_level->value)->toBe('high');

    $this->travel(8)->days();
    app(ProgressForecast::class)->refresh($s->fresh());
    expect($s->fresh()->risk_level->value)->toBe(forecast($s->fresh())['level']);   // the hand-set level has expired
});

it('marks the day an intern got worse once, and tells the coordinator', function () {
    $coord = makeUser(UserRole::Coordinator);
    $s = steadyIntern();
    RiskSnapshot::create(['student_id' => $s->id, 'snapshot_date' => today()->subDay()->toDateString(), 'level' => 'on_track', 'score' => 0, 'coverage' => 150, 'hours_short' => 0]);

    // today the intern is marked high by hand, which the snapshot records as a worse level than yesterday
    $s->forceFill(['risk_override_level' => 'high', 'risk_override_until' => today()->addDays(3)->toDateString()])->save();
    app(ProgressForecast::class)->refresh($s->fresh());

    $snap = RiskSnapshot::where('student_id', $s->id)->whereDate('snapshot_date', today())->first();
    expect($snap->worsened)->toBeTrue()->and($snap->previous_level)->toBe('on_track');

    $this->actingAs($coord)->get(route('coordinator.notifications.index'))->assertOk()->assertSee('got worse');
});

it('shows the accuracy report, and says when there is not enough history yet', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('analytics.index'))
        ->assertOk()->assertSee('How accurate were we?')->assertSee('Not enough finished interns yet');

    expect(PredictionAccuracy::build()['lookahead']['enough'])->toBeFalse();
});

it('counts a finished intern who was flagged four weeks before the end as a correct warning', function () {
    $company = makeCompany();
    foreach (range(1, 5) as $i) {
        $s = makeStudent();
        $s->forceFill(['completed_at' => today()->addDays(3)])->save();     // finished 3 days after the end date = late
        Placement::create(['student_id' => $s->id, 'company_id' => $company->id, 'start_date' => today()->subMonths(3), 'end_date' => today(), 'status' => 'completed']);
        RiskSnapshot::create(['student_id' => $s->id, 'snapshot_date' => today()->subDays(35)->toDateString(), 'level' => 'high', 'score' => 70, 'coverage' => 40, 'hours_short' => 100]);
    }

    $la = PredictionAccuracy::build()['lookahead'];
    expect($la['enough'])->toBeTrue()->and($la['tp'])->toBe(5)->and($la['caught'])->toBe(100)->and($la['correct'])->toBe(100);
});

it('lists the indicator weights on the settings page', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.settings.edit'))
        ->assertOk()->assertSee('Concern from a monitoring visit')->assertSee('Concern score that raises On track to Medium');
});
