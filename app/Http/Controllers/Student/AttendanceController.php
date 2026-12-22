<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\RestDayRequest;
use App\Support\DtrPdf;
use App\Support\WorkCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    use ResolvesStudent;

    /** Clocking in after this time counts as late */
    private const LATE_AFTER = '08:15';

    public function index()
    {
        $student = $this->student();

        $logs = AttendanceLog::where('student_id', $student->id)->orderByDesc('log_date')->limit(30)->get();

        $weekLogs = $logs->filter(fn ($l) => $l->log_date->between(now()->startOfWeek(), now()->endOfWeek()));
        $weekHours = (float) $weekLogs->sum('hours');

        $since    = today()->subDays(29);
        $present  = $logs->filter(fn ($l) => $l->log_date->gte($since) && $l->status !== 'absent')->count();
        $workdays = collect(range(0, 29))->filter(fn ($d) => WorkCalendar::isWorkday(today()->subDays($d)))->count();   // holidays are not duty days
        $late     = AttendanceLog::where('student_id', $student->id)->where('status', 'late')->count();

        $week = collect(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'])->map(fn ($day, $i) => [
            'day'   => $day,
            'hours' => (float) ($weekLogs->first(fn ($l) => $l->log_date->isSameDay(now()->startOfWeek()->addDays($i)))?->hours ?? 0),
        ])->all();

        $today = $logs->first(fn ($l) => $l->log_date->isToday());

        return view('students.attendance.index', [
            'restDays'     => RestDayRequest::where('student_id', $student->id)->latest()->limit(6)->get(),
            'restBlocked'  => WorkCalendar::whyCannotRequest($student),
            'restMax'      => today()->addDays(30)->toDateString(),
            'corrections' => \App\Models\AttendanceCorrection::where('student_id', $student->id)->latest()->limit(4)->get(),
            'stats' => [
                ['icon' => 'clock',    'tone' => 'bg-blue-50 text-blue-600',       'value' => $student->rendered_hours . ' h', 'label' => 'Hours rendered',  'note' => 'of ' . $student->required_hours . ' required'],
                ['icon' => 'calendar', 'tone' => 'bg-violet-50 text-violet-600',   'value' => rtrim(rtrim(number_format($weekHours, 1), '0'), '.') . ' h', 'label' => 'This week', 'note' => 'Target: 40 h'],
                ['icon' => 'check',    'tone' => 'bg-emerald-50 text-emerald-600', 'value' => ($workdays ? min(100, round($present / $workdays * 100)) : 0) . '%', 'label' => 'Attendance rate', 'note' => "{$present} of {$workdays} workdays (30 days)"],
                ['icon' => 'alert',    'tone' => 'bg-amber-50 text-amber-600',     'value' => $late, 'label' => 'Late arrivals', 'note' => 'All time'],
            ],
            'logs' => $logs->map(fn (AttendanceLog $l) => [
                'date'     => $l->log_date->format('D, M j'),
                'in'       => $l->time_in ? Carbon::parse($l->time_in)->format('g:i A') : '—',
                'out'      => $l->time_out ? Carbon::parse($l->time_out)->format('g:i A') : '—',
                'hours'    => number_format((float) $l->hours, 1),
                'status'   => ucfirst($l->status ?: 'present'),
                'verified' => (bool) $l->verified_at,
            ])->all(),
            'week'  => $week,
            'clock' => [
                'on'    => (bool) ($today && $today->time_in && ! $today->time_out),
                'inAt'  => $today?->time_in ? Carbon::parse($today->time_in)->format('g:i A') : '',
                'outAt' => $today?->time_out ? Carbon::parse($today->time_out)->format('g:i A') : '',
                // today is a weekend or holiday and nothing was approved: the button stays off
                'closed' => ! WorkCalendar::canWork($student, today()) ? WorkCalendar::restLabel(today()) : null,
                // the company supervisor has not opened the logs yet (or the start date is still ahead)
                'notStarted' => \App\Models\Placement::startBlock($student),
            ],
        ]);
    }

    /** One button: the first press clocks in, the second clocks out */
    public function clock()
    {
        $student = $this->student();
        $now     = now();

        abort_unless($student->company_id, 422, 'You need a placement before you can clock in.');
        abort_if($block = \App\Models\Placement::startBlock($student), 422, (string) $block);

        // Weekends and holidays are closed unless the company supervisor approved this intern working that day
        if (! WorkCalendar::canWork($student, $now->copy()->startOfDay())) {
            $label = WorkCalendar::restLabel($now);
            abort(422, "Today is {$label}, so attendance is closed. If you are behind schedule you can ask your supervisor to approve rest-day work.");
        }

        $log = AttendanceLog::where(['student_id' => $student->id])->whereDate('log_date', today())->first();

        if (! $log) {
            $log = AttendanceLog::create([
                'student_id' => $student->id,
                'log_date'   => today(),
                'time_in'    => $now->format('H:i:s'),
                'hours'      => 0,
                'status'     => $now->format('H:i') > self::LATE_AFTER ? 'late' : 'present',
            ]);
        } elseif (! $log->time_out && $log->time_in) {
            $in    = Carbon::parse($log->time_in);
            $hours = max(0, round($in->diffInMinutes($now) / 60, 1));
            // a long lunch break is not counted on a full day
            $log->update(['time_out' => $now->format('H:i:s'), 'hours' => min(12, $hours >= 5 ? $hours - 1 : $hours)]);
        } else {
            return response()->json(['message' => 'You have already clocked out today.'], 422);
        }

        $log->refresh();

        return response()->json([
            'on'    => ! $log->time_out,
            'inAt'  => Carbon::parse($log->time_in)->format('g:i A'),
            'outAt' => $log->time_out ? Carbon::parse($log->time_out)->format('g:i A') : '',
        ]);
    }

    /** Month picked on the DTR pages; the current month by default, never a future one */
    private function dtrMonth(Request $request): Carbon
    {
        $data  = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('Y-m-d', ($data['month'] ?? now()->format('Y-m')) . '-01')->startOfDay();
        abort_if($month->gt(now()->startOfMonth()), 422, 'Choose the current month or an earlier one.');

        return $month;
    }

    /** The "In Charge" name typed on the DTR preview (max 120 characters); empty means the company supervisor */
    private function inCharge(Request $request): string
    {
        $data = $request->validate(['in_charge' => ['nullable', 'string', 'max:120']]);

        return trim((string) ($data['in_charge'] ?? ''));
    }

    private function monthLogs($student, Carbon $month)
    {
        return AttendanceLog::where('student_id', $student->id)
            ->whereBetween('log_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->get();
    }

    /** What the DTR looks like now, including entries the supervisor has not verified yet (those are left out of the PDF) */
    public function dtrPreview(Request $request)
    {
        $student = $this->student();
        $month   = $this->dtrMonth($request);
        $logs    = $this->monthLogs($student, $month);

        return view('students.attendance.dtr', [
            'student'    => $student,
            'month'      => $month,
            'dtr'        => DtrPdf::rows($month, $logs, true),
            'unverified' => $logs->filter(fn ($l) => ! DtrPdf::counts($l))->count(),
            'verified'   => $logs->filter(fn ($l) => DtrPdf::counts($l))->count(),
            'inCharge'   => DtrPdf::inCharge($student, $this->inCharge($request)),
            'supervisor' => trim((string) $student->company?->supervisor_name),
            'prev'       => $month->copy()->subMonth()->format('Y-m'),
            'next'       => $month->lt(now()->startOfMonth()) ? $month->copy()->addMonth()->format('Y-m') : null,
        ]);
    }

    /** The official Civil Service Form No. 48 PDF: only entries the company supervisor has verified */
    public function dtr(Request $request)
    {
        $student = $this->student();
        $month   = $this->dtrMonth($request);

        if (! class_exists(\TCPDF::class)) {
            abort(503, 'PDF export is not installed yet. Run: composer require tecnickcom/tcpdf');
        }

        $all      = $this->monthLogs($student, $month);
        $verified = $all->filter(fn ($l) => DtrPdf::counts($l))->values();

        return response(DtrPdf::make($student, $month, $verified, $all->count() - $verified->count(), $this->inCharge($request)), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . DtrPdf::filename($student, $month) . '"',
        ]);
    }
}
