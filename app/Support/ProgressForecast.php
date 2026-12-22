<?php

namespace App\Support;

use App\Models\AttendanceLog;
use App\Models\Evaluation;
use App\Models\MonitoringReport;
use App\Models\ForecastSnapshot;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\RiskSignal;
use App\Models\RiskSnapshot;
use App\Models\Setting;
use App\Models\Student;
use App\Models\WeeklyTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Prediction for each intern, based on verified attendance.
 * Rendered hours = hours carried over from before + hours the company supervisor has verified. The forecast adds the hours waiting for
 * verification plus the student's recent daily pace for the working days left before the end date.
 * Overdue and returned weekly tasks are reported as risk signals but do not change the hours.
 */
class ProgressForecast
{
    public const SIGNALS = [
        'overdue'  => 'Overdue weekly tasks',
        'revision' => 'Revisions pending',
        'late'     => 'Frequent late arrivals',
        'silent'   => 'No recent attendance',
        'requirements' => 'Missing requirements',
    ];

    /** Days the supervisor needs to verify the last days of duty */
    private const VERIFY_LAG_DAYS = 1;

    /**
     * Official hours come from verified attendance: a day counts once the company supervisor verifies it.
     * Also returns the hours still waiting for verification and the student's recent daily pace.
     */
    public function hours(Student $student, ?Carbon $deadline = null): array
    {
        $logs     = AttendanceLog::where('student_id', $student->id)->where('is_flagged', false);
        // carried hours = hours rendered before attendance was tracked here
        $verified = (float) $student->carried_hours + (float) (clone $logs)->whereNotNull('verified_at')->sum('hours');
        $pending  = (float) (clone $logs)->whereNull('verified_at')->whereNotNull('time_out')->sum('hours');

        // Recent pace: hours per weekday over the last 14 days, counting only days since the placement began
        $start    = Placement::active()->where('student_id', $student->id)->value('start_date');
        $from     = today()->subDays(13);
        if ($start && Carbon::parse($start)->gt($from)) {
            $from = Carbon::parse($start)->startOfDay();
        }
        $weekdays = WorkCalendar::countDays($from, today(), $student);   // holidays do not count; approved rest-day work does
        $recent   = (float) (clone $logs)->whereDate('log_date', '>=', $from->toDateString())->sum('hours');
        $pace     = $weekdays > 0 ? min(8.0, $recent / $weekdays) : 0.0;

        $daysLeft = $deadline ? max(0, WorkCalendar::countDays(today()->addDay(), $deadline->copy()->subDays(self::VERIFY_LAG_DAYS), $student)) : 0;

        return [
            'verified' => $verified, 'pending' => $pending, 'pace' => $pace, 'workdaysLeft' => $daysLeft,
            'hasLogs'  => (clone $logs)->exists() || $student->carried_hours > 0,
        ];
    }

    /** What the forecast says about one student, or null when there is nothing to forecast from */
    public function forStudent(Student $student): ?array
    {
        $placement = Placement::active()->where('student_id', $student->id)->first();
        $tasks     = WeeklyTask::where('student_id', $student->id)->get();
        $deadline  = $placement?->end_date?->copy()->startOfDay() ?? $tasks->max('due_on')?->copy()->startOfDay();

        if (! $placement || ! $deadline) {
            return null;
        }

        $required  = max(1, (int) $student->required_hours);
        $h         = $this->hours($student, $deadline);
        $remaining = max(0.0, $required - $h['verified']);
        $more      = $h['pending'] + $h['pace'] * $h['workdaysLeft'];
        $coverage  = $remaining > 0 ? $more / $remaining : 1;

        $mediumBelow = Setting::get('risk_medium_coverage', 100) / 100;
        $highBelow   = Setting::get('risk_high_coverage', 60) / 100;
        $baseLevel = $remaining <= 0 || $coverage >= $mediumBelow ? 'on_track' : ($coverage >= $highBelow ? 'medium' : 'high');

        $overdue  = $tasks->filter(fn ($w) => $w->display_status === 'in_progress' && $w->due_on->lt(today()))->count();
        $revision = $tasks->where('status', 'revision')->count();

        $signals  = $this->signals($student, $overdue, $revision);
        $analysis = $this->analysis($student, $h, $remaining, $coverage, $deadline, $overdue, $revision, $signals);

        // Hours alone can look fine while everything else is going wrong: a high enough concern score raises the level one step
        $level     = $baseLevel;
        $escalated = false;
        if ($remaining > 0) {
            if ($baseLevel === 'on_track' && $analysis['score'] >= (int) Setting::get('risk_escalate_score', 40)) {
                $level = 'medium';
            } elseif ($baseLevel === 'medium' && $analysis['score'] >= (int) Setting::get('risk_escalate_high_score', 70)) {
                $level = 'high';
            }
            $escalated = $level !== $baseLevel;
        }

        return [
            'level'       => $level,
            'base_level'  => $baseLevel,
            'escalated'   => $escalated,
            'coverage'    => $coverage,
            'credited'    => $h['verified'],
            'signals'     => $signals,
            // enough history to trust the pace: at least a week of logged days
            'has_history' => AttendanceLog::where('student_id', $student->id)->count() >= 5,
        ] + $analysis;
    }

    /**
     * WHY a student is (or is not) a concern, in numbers a coordinator can act on.
     * The level above is still decided by coverage alone; this adds a 0-100 concern score,
     * the reasons behind it, when the student would finish at the current pace and how many hours a week
     * would be needed to finish on time.
     *
     * Weights: pace gap up to 50, no recent attendance 15, overdue tasks 10-15, missing requirements 10,
     * low evaluation 10, revisions 5, late arrivals 5, a falling week 5.
     */
    private function analysis(Student $student, array $h, float $remaining, float $coverage, Carbon $deadline, int $overdue, int $revision, array $signals): array
    {
        $pending      = $h['pending'];
        $pace         = $h['pace'];
        $left         = $h['workdaysLeft'];
        $afterPending = max(0.0, $remaining - $pending);
        $hoursShort   = max(0.0, $remaining - ($pending + $pace * $left));

        // When would the student finish if nothing changes?
        $finish = null;
        if ($remaining <= 0) {
            $finish = today();
        } elseif ($pace > 0) {
            $finish = self::addWeekdays(today(), (int) ceil($afterPending / $pace) + self::VERIFY_LAG_DAYS);
        }

        // Hours per week needed from now on to still finish by the end date
        $neededPerWeek = $afterPending <= 0 ? 0.0 : ($left > 0 ? $afterPending / $left * 5 : $afterPending);

        $logs  = AttendanceLog::where('student_id', $student->id)->where('is_flagged', false);
        $reasons = [];

        if ($remaining > 0 && $coverage < 1) {
            $reasons[] = [
                'key'    => 'pace',
                'label'  => 'Behind the pace needed to finish',
                'weight' => (int) round((1 - min(1, $coverage)) * 50),
                'detail' => $pace > 0
                    ? sprintf('At the current pace about %d hours would still be missing by %s.', round($hoursShort), $deadline->format('M j'))
                    : 'There is no recent attendance, so the remaining hours would not be reached by ' . $deadline->format('M j') . '.',
            ];
        }

        // This week against the week before: a sharp drop shows up before the pace gap does
        $thisWeek = (float) (clone $logs)->whereDate('log_date', '>=', today()->subDays(6))->whereDate('log_date', '<=', today())->sum('hours');
        $prevWeek = (float) (clone $logs)->whereDate('log_date', '>=', today()->subDays(13))->whereDate('log_date', '<=', today()->subDays(7))->sum('hours');
        if ($prevWeek >= 16 && $thisWeek < $prevWeek * 0.6) {
            $reasons[] = [
                'key' => 'declining', 'label' => 'Fewer hours than the week before', 'weight' => 5,
                'detail' => sprintf('%s hours this week, down from %s hours the week before.', self::fmt($thisWeek), self::fmt($prevWeek)),
            ];
        }

        if (in_array('overdue', $signals, true)) {
            $reasons[] = [
                'key' => 'overdue', 'label' => 'Overdue weekly tasks', 'weight' => min(15, 10 + 3 * max(0, $overdue - 1)),
                'detail' => $overdue . ' weekly ' . str('task')->plural($overdue) . ' past the due date.',
            ];
        }
        if (in_array('revision', $signals, true)) {
            $reasons[] = [
                'key' => 'revision', 'label' => 'Revisions waiting', 'weight' => 5,
                'detail' => $revision . ' weekly ' . str('task')->plural($revision) . ' returned by the supervisor for changes.',
            ];
        }

        if (in_array('late', $signals, true)) {
            $late = (clone $logs)->where('status', 'late')->whereDate('log_date', '>=', today()->subDays(30))->count();
            $reasons[] = [
                'key' => 'late', 'label' => 'Frequent late arrivals', 'weight' => 5,
                'detail' => $late . ' late ' . str('arrival')->plural($late) . ' in the last 30 days.',
            ];
        }

        if (in_array('silent', $signals, true)) {
            $last = (clone $logs)->max('log_date');
            $reasons[] = [
                'key' => 'silent', 'label' => 'No recent attendance', 'weight' => 15,
                'detail' => $last ? 'The last attendance log was on ' . Carbon::parse($last)->format('M j') . '.' : 'No attendance has been logged yet.',
            ];
        }

        if (in_array('requirements', $signals, true)) {
            [$done, $total] = self::requirementGap($student);
            $reasons[] = [
                'key' => 'requirements', 'label' => 'Missing requirements', 'weight' => 10,
                'detail' => ($total - $done) . ' of ' . $total . ' pre-deployment ' . str('requirement')->plural($total) . ' not approved yet.',
            ];
        }

        $eval = Evaluation::where('student_id', $student->id)->whereNotNull('score')->orderByDesc('submitted_on')->first();
        if ($eval && (float) $eval->score < 3.5) {
            $reasons[] = [
                'key' => 'low_evaluation', 'label' => 'Low evaluation score', 'weight' => 10,
                'detail' => 'The ' . $eval->term . ' evaluation scored ' . $eval->score . ' out of 5.',
            ];
        }

        // Two more inputs FR-12 asks for: what the faculty supervisor saw on a visit, and how evaluations are moving
        $visit = MonitoringReport::where('student_id', $student->id)->whereDate('visit_date', '>=', today()->subDays(30))
            ->whereIn('standing', ['needs_attention', 'critical'])->orderByDesc('visit_date')->first();
        $newest = MonitoringReport::where('student_id', $student->id)->orderByDesc('visit_date')->orderByDesc('id')->first();
        if ($visit && $newest && $newest->id === $visit->id) {   // a later "on track" visit clears the concern
            $reasons[] = [
                'key' => 'monitoring', 'label' => 'Concern from a monitoring visit', 'weight' => $visit->standing === 'critical' ? 15 : 8,
                'detail' => 'Visit on ' . $visit->visit_date->format('M j') . ' rated the intern "' . strtolower(MonitoringReport::STANDINGS[$visit->standing][0]) . '"'
                    . ($visit->findings ? ': ' . \Illuminate\Support\Str::limit($visit->findings, 90) : '.'),
            ];
        }

        $scores = Evaluation::where('student_id', $student->id)->whereNotNull('score')->orderByDesc('submitted_on')->orderByDesc('id')->limit(2)->pluck('score');
        if ($scores->count() === 2 && (float) $scores[0] >= 3.5 && (float) $scores[0] <= (float) $scores[1] - 0.5) {
            $reasons[] = [
                'key' => 'eval_drop', 'label' => 'Evaluation score fell', 'weight' => 5,
                'detail' => 'The latest evaluation scored ' . $scores[0] . ', down from ' . $scores[1] . ' before it.',
            ];
        }

        // An early sign: the last three logged days were all late, even if the month total is still low
        if (! in_array('late', $signals, true)) {
            $lastThree = (clone $logs)->orderByDesc('log_date')->limit(3)->pluck('status');
            if ($lastThree->count() === 3 && $lastThree->every(fn ($st) => $st === 'late')) {
                $reasons[] = ['key' => 'late_streak', 'label' => 'Late several days in a row', 'weight' => 5, 'detail' => 'The last three logged days were all late arrivals.'];
            }
        }

        // The coordinator decides which indicators count and how much each can add
        $reasons = collect($reasons)
            ->filter(fn ($r) => ! isset(RiskIndicators::DEFS[$r['key']]) || RiskIndicators::enabled($r['key']))
            ->map(function ($r) {
                if (isset(RiskIndicators::DEFS[$r['key']])) {
                    $r['weight'] = RiskIndicators::scale($r['key'], $r['weight']);
                }

                return $r;
            })->filter(fn ($r) => $r['weight'] > 0)->values()->all();

        usort($reasons, fn ($a, $b) => $b['weight'] <=> $a['weight']);

        // How far to trust it: days actually logged in the last two weeks, and a best / worst finish around the likely one
        $loggedDays = (int) (clone $logs)->whereDate('log_date', '>=', today()->subDays(13))->distinct()->count('log_date');
        $confidence = $loggedDays >= 8 ? 'high' : ($loggedDays >= 4 ? 'medium' : 'low');
        $finishAt   = function (float $p) use ($remaining, $afterPending) {
            if ($remaining <= 0) {
                return today();
            }

            return $p > 0 ? self::addWeekdays(today(), (int) ceil($afterPending / $p) + self::VERIFY_LAG_DAYS) : null;
        };

        return [
            'score'            => (int) min(100, array_sum(array_column($reasons, 'weight'))),
            'reasons'          => $reasons,
            'projected_finish' => $finish,
            'finish_best'      => $finishAt(min(8.0, $pace * 1.25)),
            'finish_worst'     => $finishAt($pace * 0.75),
            'confidence'       => $confidence,
            'logged_days'      => $loggedDays,
            'early_estimate'   => AttendanceLog::where('student_id', $student->id)->count() < 5,
            'hours_short'      => $hoursShort,
            'needed_per_week'  => $neededPerWeek,
            'needs_extension'  => $neededPerWeek > 50,   // not even a 50-hour week would be enough
            'pace_per_week'    => $pace * 5,
            'remaining'        => $remaining,
            'pending'          => $pending,
            'deadline'         => $deadline,
        ];
    }

    private static function addWeekdays(Carbon $from, int $n): Carbon
    {
        $d = $from->copy();
        for ($added = 0; $added < $n && $added < 800;) {
            $d->addDay();
            if (WorkCalendar::isWorkday($d)) {
                $added++;
            }
        }

        return $d;
    }

    private static function fmt(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 1), '0'), '.');
    }

    /** [approved, total] pre-deployment requirements of a student */
    public static function requirementGap(Student $student): array
    {
        $before = Requirement::forProgram($student->program_id)->where('phase', 'before')->pluck('id');
        $done   = RequirementSubmission::where('student_id', $student->id)->where('status', 'approved')
            ->whereIn('requirement_id', $before)->distinct('requirement_id')->count('requirement_id');

        return [$done, $before->count()];
    }

    private function signals(Student $student, int $overdue, int $revision): array
    {
        $keys = [];
        if ($overdue)  { $keys[] = 'overdue'; }
        if ($revision) { $keys[] = 'revision'; }

        $logs = AttendanceLog::where('student_id', $student->id);
        if ((clone $logs)->where('status', 'late')->where('log_date', '>=', today()->subDays(30))->count() >= (int) Setting::get('risk_late_count', 3)) {
            $keys[] = 'late';
        }
        $last = (clone $logs)->max('log_date');
        if ($student->company_id && (! $last || Carbon::parse($last)->lt(today()->subDays((int) Setting::get('risk_silent_days', 7))))) {
            $keys[] = 'silent';
        }

        [$done, $total] = self::requirementGap($student);
        if ($total > $done) {
            $keys[] = 'requirements';
        }

        return $keys;
    }

    /** Rendered hours = verified attendance. Students with no attendance logs keep whatever was entered. */
    public function syncHours(Student $student): void
    {
        $h = $this->hours($student);
        if (! $h['hasLogs']) {
            return;
        }

        $verified = (int) round($h['verified']);
        if ((int) $student->rendered_hours !== $verified) {
            $student->forceFill(['rendered_hours' => $verified])->save();
        }
    }

    /** Re-evaluate one student: hours, risk level and risk signals. Returns the forecast or null. */
    public function refresh(Student $student): ?array
    {
        $this->syncHours($student);
        $f = $this->forStudent($student);
        if (! $f) {
            return null;
        }

        // A level the coordinator set by hand holds until its date; the analysis underneath keeps running
        $overridden = $student->risk_override_level && $student->risk_override_until && Carbon::parse($student->risk_override_until)->gte(today());
        if ($overridden) {
            $f['level'] = $student->risk_override_level;
        }
        $student->forceFill(['risk_level' => $f['level']])->save();

        $ids = collect($f['signals'])->map(fn ($k) => RiskSignal::firstOrCreate(['label' => self::SIGNALS[$k]])->id)->all();
        DB::table('risk_signal_student')->where('student_id', $student->id)->delete();
        if ($ids) {
            DB::table('risk_signal_student')->insert(collect($ids)->map(fn ($id) => ['risk_signal_id' => $id, 'student_id' => $student->id])->all());
        }

        // One snapshot a day keeps the history needed for "better or worse than last week"
        $snapshot = [
            'level'            => $f['level'],
            'score'            => $f['score'],
            'coverage'         => round(min($f['coverage'], 5) * 100, 2),
            'hours_short'      => round($f['hours_short'], 1),
            'projected_finish' => $f['projected_finish']?->toDateString(),
            'reasons'          => $f['reasons'],
        ];
        if (RiskSnapshot::hasAlertColumns()) {
            $snapshot['confidence'] = $f['confidence'] ?? null;
        }

        // Tell staff when an intern gets WORSE, once, instead of repeating the same warning every day
        $rank     = ['on_track' => 0, 'medium' => 1, 'high' => 2];
        $previous = RiskSnapshot::where('student_id', $student->id)->whereDate('snapshot_date', '<', today())->orderByDesc('snapshot_date')->first();
        if (RiskSnapshot::hasAlertColumns()) {
            $snapshot['previous_level'] = $previous?->level;
            $snapshot['worsened']       = $previous && ($rank[$f['level']] ?? 0) > ($rank[$previous->level] ?? 0);
        }
        // whereDate: a date column may hold "2026-12-06 00:00:00", so a plain equality would miss it
        $today = RiskSnapshot::where('student_id', $student->id)->whereDate('snapshot_date', today())->first();
        $today
            ? $today->update($snapshot)
            : RiskSnapshot::create($snapshot + ['student_id' => $student->id, 'snapshot_date' => today()->toDateString()]);

        // Is the student's action plan working? Closes it when it is done or its review date has come.
        app(ActionPlans::class)->evaluate($student->fresh());

        return $f;
    }

    /** Refresh every placed student and write the cohort forecast snapshot */
    public function run(): array
    {
        $results = [];
        Student::whereNotNull('company_id')->each(function (Student $s) use (&$results) {
            if ($f = $this->refresh($s)) {
                $results[$s->id] = $f;
            }
        });

        app(ActionPlans::class)->evaluateAll();

        $n = count($results);
        if ($n === 0) {
            return ['students' => 0];
        }

        $onTrack = collect($results)->where('level', 'on_track')->count();
        $history = collect($results)->where('has_history', true)->count();

        ForecastSnapshot::create([
            'success_rate'     => round($onTrack / $n * 100, 1),
            'model_confidence' => round($history / $n * 100, 1),
            'calculated_at'    => now(),
        ]);

        return ['students' => $n, 'on_track' => $onTrack, 'with_history' => $history];
    }
}
