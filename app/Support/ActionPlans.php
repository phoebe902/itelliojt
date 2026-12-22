<?php

namespace App\Support;

use App\Models\ActionPlan;
use App\Models\ActionPlanItem;
use App\Models\AttendanceLog;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Action plans: a student picks 1-3 actions, the system measures them from real records
 * (attendance, weekly tasks, requirements), and the plan is closed with an outcome
 * when everything is met or the review date has come.
 */
class ActionPlans
{
    /** A plan that meets every target earlier than this is not closed yet (hour targets need a few days to mean something) */
    private const MIN_DAYS = 3;

    private const RANK = ['on_track' => 0, 'medium' => 1, 'high' => 2];

    /** The current value of a metric for a student, counted from $since where it makes sense */
    public static function measure(string $metric, Student $student, Carbon $since): float
    {
        $since = $since->copy()->startOfDay();
        $logs  = AttendanceLog::where('student_id', $student->id)->where('is_flagged', false);

        return match ($metric) {
            'weekly_hours' => (float) (clone $logs)->whereDate('log_date', '>=', today()->subDays(6))->sum('hours'),
            'days_logged'  => (float) (clone $logs)->whereDate('log_date', '>=', $since)->get()
                ->filter(fn ($l) => $l->log_date->isWeekday())->pluck('log_date')->map->toDateString()->unique()->count(),
            'late_count'   => (float) (clone $logs)->where('status', 'late')->whereDate('log_date', '>=', $since)->count(),
            'overdue_tasks' => (float) WeeklyTask::where('student_id', $student->id)
                ->whereIn('status', ['upcoming', 'in_progress'])
                ->whereDate('starts_on', '<=', today())
                ->whereDate('due_on', '<', today())->count(),
            'revisions_pending'    => (float) WeeklyTask::where('student_id', $student->id)->where('status', 'revision')->count(),
            'requirements_missing' => (float) self::missingRequirements($student),
            default => 0.0,
        };
    }

    private static function missingRequirements(Student $student): int
    {
        [$done, $total] = ProgressForecast::requirementGap($student);

        return max(0, $total - $done);
    }

    /**
     * Where one item stands right now.
     * @return array{current: float, target: float, percent: int, met: bool, text: string}
     */
    public function progress(ActionPlanItem $item, ActionPlan $plan, Student $student): array
    {
        $kind   = ActionCatalog::kind($item->metric);
        $target = (float) $item->target;

        if ($kind === 'manual') {
            $met = $item->confirmed_at !== null;

            return [
                'current' => $met ? 1.0 : 0.0, 'target' => 1.0, 'met' => $met,
                'percent' => $met ? 100 : ($item->marked_done_at ? 60 : 0),
                'text'    => $met ? 'Confirmed by your coordinator' : ($item->marked_done_at ? 'Waiting for your coordinator to confirm' : 'Not done yet'),
            ];
        }

        $current = self::measure($item->metric, $student, $plan->started_on);

        if ($kind === 'at_least') {
            $percent = $target > 0 ? (int) min(100, round($current / $target * 100)) : 100;
            $text    = $item->metric === 'weekly_hours'
                ? self::n($current) . ' of ' . self::n($target) . ' hours in the last 7 days'
                : self::n($current) . ' of ' . self::n($target) . ' working days logged';

            return ['current' => $current, 'target' => $target, 'percent' => $percent, 'met' => $current >= $target, 'text' => $text];
        }

        // at_most: bring the number down to the target
        $met      = $current <= $target;
        $baseline = (float) $item->baseline;
        $percent  = $met ? 100 : ($item->metric !== 'late_count' && $baseline > $target
            ? (int) max(0, min(100, round(($baseline - $current) / ($baseline - $target) * 100)))
            : 0);

        $text = match ($item->metric) {
            'late_count'           => self::n($current) . ' late ' . Str::plural('arrival', (int) $current) . ' since the plan started',
            'overdue_tasks'        => self::n($current) . ' overdue ' . Str::plural('task', (int) $current) . ' left (started with ' . self::n($baseline) . ')',
            'revisions_pending'    => self::n($current) . ' returned ' . Str::plural('week', (int) $current) . ' left (started with ' . self::n($baseline) . ')',
            default                => self::n($current) . ' missing ' . Str::plural('requirement', (int) $current) . ' left (started with ' . self::n($baseline) . ')',
        };

        return ['current' => $current, 'target' => $target, 'percent' => $percent, 'met' => $met, 'text' => $text];
    }

    /**
     * Start a plan from catalog keys (and optionally one action in the student's own words).
     * A plan that includes an action needing the coordinator's agreement waits as "pending".
     */
    public function create(Student $student, array $keys, ?string $custom = null, ?User $by = null): ActionPlan
    {
        $analysis = app(ProgressForecast::class)->forStudent($student);
        $rows     = [];

        foreach (array_values(array_unique($keys)) as $key) {
            if (! ActionCatalog::has($key)) {
                continue;
            }
            $def = ActionCatalog::ACTIONS[$key];
            $d   = ActionCatalog::defaults($key, $student, $analysis);

            $rows[] = [
                'action_key' => $key, 'label' => $def['label'], 'metric' => $def['metric'],
                'target' => $d['target'], 'baseline' => $d['baseline'], 'due_on' => $d['due_on']->toDateString(),
                'note' => null, 'approval' => $def['approval'],
            ];
        }

        $custom = trim((string) $custom);
        if ($custom !== '') {
            $rows[] = [
                'action_key' => 'custom', 'label' => 'My own action', 'metric' => 'self_report', 'target' => 1, 'baseline' => 0,
                'due_on' => today()->addWeeks(2)->toDateString(), 'note' => Str::limit($custom, 160, ''), 'approval' => false,
            ];
        }

        $rows = array_slice($rows, 0, ActionCatalog::MAX_ITEMS);
        abort_if(count($rows) === 0, 422, 'Choose at least one action.');

        $needsApproval = collect($rows)->contains('approval', true);

        $plan = ActionPlan::create([
            'student_id'     => $student->id,
            'status'         => $needsApproval ? 'pending' : 'active',
            'level_at_start' => $student->risk_level->value,
            'score_at_start' => (int) ($analysis['score'] ?? 0),
            'reasons'        => collect($analysis['reasons'] ?? [])->map(fn ($r) => ['key' => $r['key'], 'label' => $r['label']])->values()->all(),
            'started_on'     => today()->toDateString(),
            'review_on'      => collect($rows)->max('due_on'),
            'decided_by'     => $needsApproval ? null : $by?->id,
            'decided_at'     => $needsApproval ? null : now(),
        ]);

        foreach ($rows as $row) {
            unset($row['approval']);
            $plan->items()->create($row);
        }

        return $plan->load('items');
    }

    /** The coordinator agreed: the plan starts today and every starting value is measured again */
    public function activate(ActionPlan $plan, ?User $by = null, ?string $note = null): void
    {
        $student = $plan->student;
        $shift   = (int) $plan->started_on->diffInDays(today());

        foreach ($plan->items as $item) {
            $item->update([
                'baseline' => $item->metric === 'self_report' ? 0 : self::measure($item->metric, $student, today()),
                'due_on'   => $item->due_on->copy()->addDays($shift)->toDateString(),
            ]);
        }

        $plan->update([
            'status' => 'active', 'started_on' => today()->toDateString(),
            'review_on' => $plan->review_on->copy()->addDays($shift)->toDateString(),
            'decided_by' => $by?->id, 'decided_at' => now(), 'coordinator_note' => $note ?: $plan->coordinator_note,
        ]);
    }

    /** The coordinator adds a required action to a plan that is already open (max 3 in all) */
    public function addRequired(ActionPlan $plan, string $key): bool
    {
        if (! ActionCatalog::has($key) || $plan->items()->count() >= ActionCatalog::MAX_ITEMS || $plan->items()->where('action_key', $key)->exists()) {
            return false;
        }

        $def = ActionCatalog::ACTIONS[$key];
        $d   = ActionCatalog::defaults($key, $plan->student, app(ProgressForecast::class)->forStudent($plan->student));

        $plan->items()->create([
            'action_key' => $key, 'label' => $def['label'], 'metric' => $def['metric'], 'target' => $d['target'],
            'baseline' => $d['baseline'], 'due_on' => $d['due_on']->toDateString(), 'required_by_coordinator' => true,
        ]);

        if ($d['due_on']->gt($plan->review_on)) {
            $plan->update(['review_on' => $d['due_on']->toDateString()]);
        }

        return true;
    }

    /** Close a plan by hand (the student gave up, or the coordinator ended it) */
    public function abandon(ActionPlan $plan, string $outcome = 'abandoned', ?string $note = null): void
    {
        $plan->update(['status' => $outcome === 'declined' ? 'declined' : 'abandoned', 'outcome' => $outcome, 'closed_at' => now(),
            'coordinator_note' => $note ?: $plan->coordinator_note]);
    }

    /** Check one student's active plan; close it when it is met or its review date has come. Returns the plan. */
    public function evaluate(Student $student): ?ActionPlan
    {
        $plan = $student->actionPlans()->where('status', 'active')->with('items')->first();
        if (! $plan) {
            return null;
        }

        $results = $plan->items->mapWithKeys(fn ($i) => [$i->id => $this->progress($i, $plan, $student)]);
        $allMet  = $results->every(fn ($r) => $r['met']);
        $elapsed = (int) $plan->started_on->diffInDays(today());

        if (! (($allMet && $elapsed >= self::MIN_DAYS) || today()->gte($plan->review_on))) {
            return $plan;
        }

        foreach ($plan->items as $item) {
            $item->update(['status' => $results[$item->id]['met'] ? 'done' : 'missed']);
        }

        $nowRank   = self::RANK[$student->risk_level->value] ?? 0;
        $startRank = self::RANK[$plan->level_at_start] ?? 0;

        $plan->update([
            'status'    => $allMet ? 'completed' : 'closed',
            'outcome'   => ($allMet || $nowRank < $startRank) ? 'helped' : 'not_helped',
            'closed_at' => now(),
        ]);

        return $plan->fresh('items');
    }

    public function evaluateAll(): int
    {
        $n = 0;
        Student::whereHas('actionPlans', fn ($q) => $q->where('status', 'active'))->each(function (Student $s) use (&$n) {
            $this->evaluate($s);
            $n++;
        });

        return $n;
    }

    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1), '0'), '.');
    }
}
