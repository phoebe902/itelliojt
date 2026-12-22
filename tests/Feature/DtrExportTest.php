<?php

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Support\DtrPdf;
use Illuminate\Support\Carbon;

it('splits a clock-in/out pair into the form\'s A.M. and P.M. columns', function () {
    expect(DtrPdf::split('08:03:00', '17:02:00'))->toBe(['8:03', '12:00', '1:00', '5:02'])
        ->and(DtrPdf::split('08:00:00', '11:30:00'))->toBe(['8:00', '11:30', '', ''])
        ->and(DtrPdf::split('13:00:00', '17:00:00'))->toBe(['', '', '1:00', '5:00'])
        ->and(DtrPdf::split('08:00:00', null))->toBe(['8:00', '', '', '']);
});

it('computes undertime and marks weekends', function () {
    $month = Carbon::create(2026, 11, 1);            // 1 Nov 2026 is a Sunday
    $s     = makeStudent();
    $logs  = collect([
        AttendanceLog::create(['student_id' => $s->id, 'log_date' => '2026-11-02', 'time_in' => '08:00:00', 'time_out' => '17:00:00', 'hours' => 8, 'status' => 'present', 'verified_at' => now()]),
        AttendanceLog::create(['student_id' => $s->id, 'log_date' => '2026-11-03', 'time_in' => '09:00:00', 'time_out' => '16:30:00', 'hours' => 6.5, 'status' => 'late', 'verified_at' => now()]),
    ]);

    $r = DtrPdf::rows($month, $logs);

    expect($r['rows'][1]['note'])->toBe('SUNDAY')
        ->and($r['rows'][2]['under'])->toBe(['', ''])
        ->and($r['rows'][3]['under'])->toBe([1, 30])
        ->and($r['undertime_minutes'])->toBe(90)
        ->and($r['rows'][31]['cells'])->toBe(['', '', '', '']);   // November has 30 days
});

it('lets an intern export their own DTR and rejects future months', function () {
    if (! class_exists(\TCPDF::class)) {
        $this->markTestSkipped('Run: composer require tecnickcom/tcpdf');
    }

    [$user] = makeIntern(['company_id' => makeCompany()->id]);

    $res = $this->actingAs($user)->get(route('student.attendance.dtr', ['month' => now()->format('Y-m')]));
    $res->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with($res->getContent(), '%PDF'))->toBeTrue();

    $this->actingAs($user)->get(route('student.attendance.dtr', ['month' => now()->addMonth()->format('Y-m')]))->assertStatus(422);
});

it('keeps the DTR export to interns', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('student.attendance.dtr'))->assertForbidden();
});
