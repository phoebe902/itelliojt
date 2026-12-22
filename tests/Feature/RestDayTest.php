<?php

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Holiday;
use App\Models\Placement;
use App\Models\RestDayRequest;
use App\Support\DtrPdf;
use App\Support\WorkCalendar;
use Illuminate\Support\Carbon;

/** An intern with a placement; with no attendance yet the forecast marks them behind (high risk) */
function behindIntern(array $attrs = []): array
{
    $company = makeCompany();
    [$user, $s] = makeIntern(array_merge(['company_id' => $company->id, 'required_hours' => 486], $attrs));
    Placement::create(['student_id' => $s->id, 'company_id' => $company->id, 'start_date' => today()->subDays(30), 'end_date' => today()->addDays(20), 'status' => 'active']);

    return [$user, $s, $company];
}

afterEach(fn () => Carbon::setTestNow());

// ---- holidays ------------------------------------------------------------------------------------

it('knows the standard holidays, including Holy Week and National Heroes Day', function () {
    $dates = collect(Holiday::defaultsFor(2026))->pluck('name', 'date');

    expect($dates['2026-04-02'])->toBe('Maundy Thursday')
        ->and($dates['2026-04-03'])->toBe('Good Friday')
        ->and($dates['2026-08-31'])->toBe('National Heroes Day')
        ->and($dates['2026-12-25'])->toBe('Christmas Day');
});

it('treats a weekday holiday like a weekend', function () {
    Holiday::create(['date' => '2026-12-30', 'name' => 'Rizal Day', 'type' => 'regular']);

    expect(WorkCalendar::isWorkday(Carbon::parse('2026-12-30')))->toBeFalse()
        ->and(WorkCalendar::restLabel(Carbon::parse('2026-12-30')))->toBe('Rizal Day')
        ->and(WorkCalendar::isWorkday(Carbon::parse('2026-12-29')))->toBeTrue()
        ->and(WorkCalendar::restLabel(Carbon::parse('2026-12-27')))->toBe('Sunday');
});

it('only lets an admin manage the holiday list', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('admin.holidays.index'))->assertForbidden();

    $this->actingAs(makeUser(UserRole::Administrator))->post(route('admin.holidays.store'), ['date' => '2026-12-30', 'name' => 'Rizal Day', 'type' => 'regular'])->assertRedirect();
    expect(Holiday::where('name', 'Rizal Day')->exists())->toBeTrue();
});

// ---- clocking on rest days ------------------------------------------------------------------------

it('closes the clock on weekends and holidays', function () {
    [$user] = behindIntern();

    Carbon::setTestNow('2026-12-12 09:00:00');   // Saturday
    $this->actingAs($user)->postJson(route('student.attendance.clock'))->assertStatus(422)->assertSee('Saturday');

    Holiday::create(['date' => '2026-12-14', 'name' => 'School Foundation Day', 'type' => 'local']);
    Carbon::setTestNow('2026-12-14 09:00:00');   // a Monday, but a holiday
    $this->actingAs($user)->postJson(route('student.attendance.clock'))->assertStatus(422)->assertSee('School Foundation Day');
});

it('opens a rest day for an intern whose request was approved', function () {
    [$user, $s, $company] = behindIntern();
    $supervisor = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    Carbon::setTestNow('2026-12-10 10:00:00');   // Thursday: ask for Saturday
    $this->actingAs($user)->post(route('student.restdays.store'), ['work_date' => '2026-12-12', 'reason' => 'Catching up on hours'])->assertSessionHasNoErrors();
    $request = RestDayRequest::first();
    expect($request->status)->toBe('pending')->and($request->risk_level)->toBe('high');

    $this->actingAs($supervisor)->patch(route('supervisor.restdays.decide', $request), ['decision' => 'approved'])->assertRedirect();
    expect($request->fresh()->status)->toBe('approved');

    Carbon::setTestNow('2026-12-12 09:00:00');
    $this->actingAs($user)->postJson(route('student.attendance.clock'))->assertOk();
    expect(AttendanceLog::where('student_id', $s->id)->count())->toBe(1);
});

it('does not let an on-track intern ask, or ask for a regular workday', function () {
    [$user, $s] = behindIntern(['required_hours' => 1]);   // 1 hour needed: nothing to catch up on
    AttendanceLog::create(['student_id' => $s->id, 'log_date' => today()->subDay(), 'hours' => 8, 'time_in' => '08:00:00', 'time_out' => '17:00:00', 'status' => 'present', 'verified_at' => now()]);

    Carbon::setTestNow('2026-12-10 10:00:00');
    $this->actingAs($user)->post(route('student.restdays.store'), ['work_date' => '2026-12-12', 'reason' => 'x'])->assertSessionHasErrors('work_date', null, 'rest');
    expect(RestDayRequest::count())->toBe(0);

    [$behind] = behindIntern();
    $this->actingAs($behind)->post(route('student.restdays.store'), ['work_date' => '2026-12-11', 'reason' => 'x'])->assertSessionHasErrors('work_date', null, 'rest');   // Friday
});

it('keeps another company\'s supervisor out of the decision', function () {
    [, $s] = behindIntern();
    $request = RestDayRequest::create(['student_id' => $s->id, 'work_date' => today()->addDays(3), 'reason' => 'x', 'risk_level' => 'high']);
    $other = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);

    $this->actingAs($other)->patch(route('supervisor.restdays.decide', $request), ['decision' => 'approved'])->assertForbidden();
});

// ---- forecast ---------------------------------------------------------------------------------------

it('does not count holidays as duty days in the forecast', function () {
    Carbon::setTestNow('2026-12-07 08:00:00');   // Monday
    expect(WorkCalendar::countDays(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-11')))->toBe(5);

    Holiday::create(['date' => '2026-12-08', 'name' => 'Feast of the Immaculate Conception', 'type' => 'special']);
    expect(WorkCalendar::countDays(Carbon::parse('2026-12-07'), Carbon::parse('2026-12-11')))->toBe(4);
});

// ---- DTR --------------------------------------------------------------------------------------------

it('marks holidays on the DTR and keeps unverified days off the official copy', function () {
    $s = makeStudent();
    Holiday::create(['date' => '2026-11-30', 'name' => 'Bonifacio Day', 'type' => 'regular']);
    $logs = collect([
        AttendanceLog::create(['student_id' => $s->id, 'log_date' => '2026-11-02', 'time_in' => '08:00:00', 'time_out' => '17:00:00', 'hours' => 8, 'status' => 'present', 'verified_at' => now()]),
        AttendanceLog::create(['student_id' => $s->id, 'log_date' => '2026-11-03', 'time_in' => '08:00:00', 'time_out' => '17:00:00', 'hours' => 8, 'status' => 'present']),
    ]);
    $month = Carbon::create(2026, 11, 1);

    $official = DtrPdf::rows($month, $logs);
    $preview  = DtrPdf::rows($month, $logs, true);

    expect($official['rows'][30]['note'])->toBe('HOLIDAY - Bonifacio Day')
        ->and($official['rows'][2]['state'])->toBe('verified')
        ->and($official['rows'][3]['cells'])->toBe(['', '', '', ''])
        ->and($preview['rows'][3]['state'])->toBe('unverified')
        ->and($preview['rows'][3]['cells'][0])->toBe('8:00');
});

it('shows rest-day work on the DTR without undertime', function () {
    $s = makeStudent();
    $log = AttendanceLog::create(['student_id' => $s->id, 'log_date' => '2026-11-07', 'time_in' => '08:00:00', 'time_out' => '12:00:00', 'hours' => 4, 'status' => 'present', 'verified_at' => now()]);   // a Saturday

    $r = DtrPdf::rows(Carbon::create(2026, 11, 1), collect([$log]));

    expect($r['rows'][7]['cells'][0])->toBe('8:00')->and($r['rows'][7]['under'])->toBe(['', ''])->and($r['rows'][7]['rest'])->toBeTrue()
        ->and($r['undertime_minutes'])->toBe(0);
});

it('previews the DTR with unverified days for the intern', function () {
    [$user, $s] = makeIntern();
    AttendanceLog::create(['student_id' => $s->id, 'log_date' => today()->startOfMonth()->addDays(1), 'time_in' => '08:00:00', 'time_out' => '17:00:00', 'hours' => 8, 'status' => 'present']);

    $this->actingAs($user)->get(route('student.attendance.dtr.preview'))->assertOk()->assertSee('not verified yet')->assertSee('Daily Time Record');
});
