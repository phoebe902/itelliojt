<?php

namespace App\Support;

use App\Models\Student;
use App\Models\WeeklyTask;
use Illuminate\Support\Carbon;

/**
 * Turns the catch-up plan an at-risk student picked into new dates for the weeks still open.
 * Same idea as the "Your rearranged tasks" list on the progress page: quickest credit first
 * (revisions, then overdue, then in progress, then upcoming), worked through at the plan's weekly hours.
 * Weeks already handed in or approved, and weeks with a fixed deadline, are left alone.
 * Nothing changes until the company supervisor agrees (see apply()).
 */
class CatchupRearranger
{
    /** Hours a week under each plan: 5 x 8 h, 5 x 10 h, 5 x 8 h plus a Saturday */
    public const WEEKLY_HOURS = ['standard' => 40, 'longer' => 50, 'weekend' => 48];

    private const PRIORITY = ['revision' => 1, 'overdue' => 2, 'in_progress' => 3, 'upcoming' => 4];

    /** @return array<int, array{task_id:int, week_no:int, title:string, hours:int, from_start:string, from_due:string, to_start:string, to_due:string}> */
    public static function propose(Student $student, string $plan, ?Carbon $today = null): array
    {
        return self::proposeAt($student, (float) (self::WEEKLY_HOURS[$plan] ?? 40), $today);
    }

    /** The same rearrangement at any number of hours a week (used to preview an action plan) */
    public static function proposeAt(Student $student, float $weekly, ?Carbon $today = null): array
    {
        $today  = ($today ?? today())->copy()->startOfDay();
        $weekly = max(1.0, $weekly);

        $queue = WeeklyTask::where('student_id', $student->id)
            ->whereIn('status', ['upcoming', 'in_progress', 'revision'])
            ->where('is_fixed', false)->get()
            ->sortBy(fn (WeeklyTask $w) => self::PRIORITY[self::state($w, $today)] * 1000 + $w->week_no)
            ->values();

        $cum  = 0;
        $rows = [];
        foreach ($queue as $w) {
            $hours = max(1, (int) $w->hours);
            $start = $today->copy()->addDays((int) floor($cum / $weekly * 7));
            $cum  += $hours;
            $due   = self::weekday($today->copy()->addDays((int) ceil($cum / $weekly * 7)));

            $rows[] = [
                'task_id'    => $w->id, 'week_no' => $w->week_no, 'title' => $w->title, 'hours' => $hours, 'state' => self::state($w, $today),
                'from_start' => $w->starts_on->toDateString(), 'from_due' => $w->due_on->toDateString(),
                // a week that has not begun may start earlier; one already under way keeps its start
                'to_start'   => ($w->status === 'upcoming' && $start->lt($w->starts_on) ? $start : $w->starts_on)->toDateString(),
                'to_due'     => $due->toDateString(),
            ];
        }

        return $rows;
    }

    /** Write the proposal into the weeks. Returns how many weeks changed (weeks handed in meanwhile are skipped). */
    public static function apply(array $proposal): int
    {
        $changed = 0;
        foreach ($proposal as $row) {
            $task = WeeklyTask::find($row['task_id'] ?? 0);
            if (! $task || $task->is_fixed || ! in_array($task->status, ['upcoming', 'in_progress', 'revision'], true)) {
                continue;
            }
            $task->update(['starts_on' => $row['to_start'], 'due_on' => $row['to_due']]);
            $changed++;
        }

        return $changed;
    }

    private static function state(WeeklyTask $w, Carbon $today): string
    {
        if ($w->status === 'revision') {
            return 'revision';
        }

        return ($w->status === 'in_progress' && $w->due_on->lt($today)) ? 'overdue' : $w->status;
    }

    /** A due date on a weekend moves back to the Friday before */
    private static function weekday(Carbon $d): Carbon
    {
        while ($d->isWeekend()) {
            $d->subDay();
        }

        return $d;
    }
}
