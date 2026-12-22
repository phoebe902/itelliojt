<?php

namespace App\Support;

use App\Models\Student;
use App\Models\WeeklyTask;

/**
 * A suggested order for the student's open weekly tasks. The supervisor's tasks and due dates are never changed:
 * this is only how the student's own list is sorted, with a reason on every row.
 * Order: returned for changes, then overdue (oldest first), then due soon, then later, then not started.
 */
class TaskSuggestions
{
    public function for(Student $student): array
    {
        $analysis = app(ProgressForecast::class)->forStudent($student);
        $behind   = $analysis && $analysis['level'] !== 'on_track';
        $planKeys = $student->openActionPlan()?->items->pluck('action_key')->all() ?? [];

        $tasks = WeeklyTask::where('student_id', $student->id)->with('rescheduleRequests')->orderBy('week_no')->get();

        $items = $tasks->filter(fn (WeeklyTask $w) => in_array($w->display_status, ['in_progress', 'revision', 'upcoming'], true))
            ->map(function (WeeklyTask $w) use ($behind, $planKeys) {
                $days = (int) today()->diffInDays($w->due_on, false);   // negative = overdue

                if ($w->display_status === 'revision') {
                    $rank = 0; $tag = 'Returned for changes'; $tone = 'rose';
                    $reason = 'Your supervisor asked for changes. It is waiting on you, and a returned week stays a risk until you resubmit.';
                    $inPlan = in_array('fix_revisions', $planKeys, true);
                } elseif ($w->display_status === 'upcoming') {
                    $rank = 4; $tag = 'Starts ' . $w->starts_on->format('M j'); $tone = 'slate';
                    $reason = 'Not open yet. Nothing to do until it starts.';
                    $inPlan = false;
                } elseif ($days < 0) {
                    $rank = 1; $tag = 'Overdue by ' . abs($days) . ' ' . str('day')->plural(abs($days)); $tone = 'rose';
                    $reason = $behind ? 'It is past its due date and you are behind on hours too, so clear this first.' : 'It is past its due date. The oldest overdue week goes first.';
                    $inPlan = in_array('clear_overdue', $planKeys, true);
                } elseif ($days <= 7) {
                    $rank = 2; $tag = $days === 0 ? 'Due today' : 'Due in ' . $days . ' ' . str('day')->plural($days); $tone = 'amber';
                    $reason = 'Due within the week. Finish it before it becomes overdue.';
                    $inPlan = false;
                } else {
                    $rank = 3; $tag = 'Due ' . $w->due_on->format('M j'); $tone = 'blue';
                    $reason = 'In progress with time left.';
                    $inPlan = false;
                }

                $pending = $w->rescheduleRequests->firstWhere('status', 'pending');
                $last    = $w->rescheduleRequests->where('status', '!=', 'pending')->sortByDesc('decided_at')->first();

                return [
                    'task'     => $w,
                    'rank'     => $rank,
                    'tag'      => $tag,
                    'tone'     => $tone,
                    'reason'   => $reason,
                    'in_plan'  => $inPlan,
                    'pending'  => $pending,
                    'decision' => $last && $last->decided_at && $last->decided_at->gte(now()->subDays(7)) ? $last : null,
                    'fixed'    => (bool) $w->is_fixed,
                    'can_move' => ! $pending && $rank <= 3 && ! $w->is_fixed,
                ];
            })
            ->sortBy([['rank', 'asc'], ['task.due_on', 'asc'], ['task.week_no', 'asc']])
            ->values()
            ->all();

        $troubled = collect($items)->whereIn('rank', [0, 1])->count();

        return [
            'items'   => $items,
            'waiting' => $tasks->where('status', 'submitted')->count(),
            'behind'  => $behind,
            'headline' => match (true) {
                $troubled > 0 => $troubled . ' ' . str('task')->plural($troubled) . ($troubled === 1 ? ' needs' : ' need') . ' your attention first. Here is the order that clears ' . ($troubled === 1 ? 'it' : 'them') . ' fastest.',
                $behind       => 'Your tasks are on time. The gap is in hours, so log your attendance every working day.',
                default       => null,
            },
        ];
    }
}
