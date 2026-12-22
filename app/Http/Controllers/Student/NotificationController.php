<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\RequirementSubmission;
use App\Models\ScheduleEvent;
use App\Models\WeeklyTask;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * The intern inbox is worked out from live records (reviews, attendance, tasks,
 * schedule). "Read" is remembered per account as a timestamp.
 */
class NotificationController extends Controller
{
    use ResolvesStudent;

    private const TONES = [
        'amber'   => 'bg-amber-50 text-amber-600',
        'rose'    => 'bg-rose-50 text-rose-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'blue'    => 'bg-blue-50 text-blue-600',
        'violet'  => 'bg-violet-50 text-violet-600',
    ];

    public function index()
    {
        $student = $this->student();
        $seen    = (int) Cache::get($this->seenKey(), 0);
        $items   = collect();

        $add = function (string $type, string $icon, string $tone, string $title, string $body, ?Carbon $at, ?string $route = null) use (&$items, $seen) {
            $at ??= now();
            $items->push([
                'href' => $route && Route::has($route) ? route($route) : null,
                'type' => $type, 'icon' => $icon, 'tone' => self::TONES[$tone], 'unread' => min($at->timestamp, now()->timestamp) > $seen,   // upcoming events count as read once marked
                'title' => $title, 'body' => $body, 'time' => $at->diffForHumans(), 'at' => $at->timestamp,
            ]);
        };

        // Placement, application answers, new work and results: the things an intern most wants to hear about
        $student->placements()->with('company')->where('created_at', '>=', now()->subDays(14))->latest()->limit(1)->get()
            ->each(fn ($p) => $add('system', 'check', 'emerald', 'You were placed at ' . ($p->company?->name ?? 'your host company'),
                $p->awaiting_start ? 'Your company supervisor will set your start date. Attendance opens once they do.' : 'Your start date is ' . Carbon::parse($p->start_date)->format('M j') . '.', $p->created_at, 'student.attendance.index'));

        $student->applications()->with('company')->whereIn('status', ['approved', 'declined'])->where('decided_at', '>=', now()->subDays(14))->get()
            ->each(fn ($a) => $add('system', $a->status === 'approved' ? 'check' : 'alert', $a->status === 'approved' ? 'emerald' : 'amber',
                ($a->company?->name ?? 'A company') . ($a->status === 'approved' ? ' accepted your application' : ' declined your application'),
                $a->status === 'approved' ? 'Check Companies and your placement details.' : 'You can apply to another partner company.', $a->decided_at, 'student.companies.index'));

        WeeklyTask::where('student_id', $student->id)->whereIn('status', ['upcoming', 'in_progress'])->where('created_at', '>=', now()->subDays(7))->get()
            ->each(fn (WeeklyTask $w) => $add('requirements', 'document', 'blue', 'New task assigned: Week ' . $w->week_no, $w->title . ' is due ' . $w->due_on->format('M j') . '.', $w->created_at, 'student.tasks.index'));

        $student->evaluations()->where('status', '!=', 'pending')->where('submitted_on', '>=', now()->subDays(14))->get()
            ->each(fn ($e) => $add('system', 'check', 'violet', 'Your ' . $e->term . ' evaluation is available', 'Your company supervisor submitted it. You can read it under My evaluations.', Carbon::parse($e->submitted_on), 'student.evaluations.index'));

        if ($student->completed_at && $student->completed_at->gte(now()->subDays(30))) {
            $add('system', 'check', 'emerald', 'You completed your OJT', 'Congratulations! Your coordinator marked your OJT as completed.', $student->completed_at, 'student.accomplishment.index');
        }

        // Action plan and due date requests
        $plan = $student->actionPlans()->first();
        if ($plan) {
            if ($plan->status === 'pending') {
                $add('system', 'clock', 'amber', 'Your action plan is waiting for approval', 'Your coordinator will look at it soon.', $plan->created_at);
            } elseif ($plan->status === 'declined') {
                $add('system', 'alert', 'amber', 'Your action plan was not approved', $plan->coordinator_note ?: 'You can choose different actions and try again.', $plan->closed_at ?? $plan->updated_at);
            } elseif ($plan->status === 'active' && $plan->review_on->lte(today()->addDays(3))) {
                $add('system', 'clock', 'blue', 'Your action plan is reviewed ' . ($plan->review_on->isToday() ? 'today' : 'on ' . $plan->review_on->format('M j')), 'See how far each action has come.', $plan->review_on->copy()->subDays(3));
            } elseif (in_array($plan->status, ['completed', 'closed'], true) && $plan->closed_at && $plan->closed_at->gte(now()->subDays(14))) {
                $add('system', 'check', $plan->outcome === 'helped' ? 'emerald' : 'amber',
                    $plan->outcome === 'helped' ? 'Your action plan helped' : 'Your action plan ended',
                    $plan->outcome === 'helped' ? 'Nice work. Keep logging your hours.' : 'Little changed. You can start a new plan with different actions.', $plan->closed_at);
            }
        }

        \App\Models\TaskRescheduleRequest::with('task')->where('student_id', $student->id)->where('status', '!=', 'pending')
            ->where('decided_at', '>=', now()->subDays(14))->get()->each(function ($r) use ($add) {
                $add('requirements', 'clock', $r->status === 'approved' ? 'emerald' : 'amber',
                    $r->status === 'approved' ? 'More time granted for Week ' . $r->task->week_no : 'Due date kept for Week ' . $r->task->week_no,
                    $r->status === 'approved' ? 'The new due date is ' . $r->proposed_due_on->format('M j') . '.' : ($r->response ?: 'Your supervisor kept the original date.'), $r->decided_at);
            });

        // Requirement reviews
        RequirementSubmission::with('requirement')->where('student_id', $student->id)
            ->whereIn('status', ['approved', 'rejected'])->latest('reviewed_at')->limit(15)->get()
            ->each(function ($s) use ($add) {
                $name = $s->requirement?->name ?? 'a requirement';
                if ($s->status === 'approved') {
                    $add('requirements', 'check', 'emerald', 'Requirement approved: ' . $name, 'Your coordinator approved this document.', $s->reviewed_at);
                } else {
                    $add('requirements', 'alert', 'amber', 'Revision needed: ' . $name, $s->remarks ?: 'Your coordinator asked you to upload this requirement again.', $s->reviewed_at);
                }
            });

        // Weekly tasks (deadlines are shown in the due-date calendar instead)
        WeeklyTask::where('student_id', $student->id)->get()->each(function (WeeklyTask $w) use ($add) {
            if ($w->status === 'approved') {
                $add('system', 'check', 'emerald', 'Week ' . $w->week_no . ' approved', $w->title . ' was approved. ' . $w->hours . ' hours were credited.', $w->approved_at);
            } elseif ($w->status === 'revision') {
                $add('requirements', 'alert', 'amber', 'Revision needed: Week ' . $w->week_no, $w->feedback ?: 'Your supervisor asked for changes to ' . $w->title . '.', $w->updated_at);
            }
        });

        // Attendance
        AttendanceLog::where('student_id', $student->id)->latest('log_date')->limit(30)->get()->each(function ($l) use ($add) {
            if ($l->verified_at) {
                $add('attendance', 'check', 'emerald', 'Attendance verified', 'Your attendance on ' . $l->log_date->format('M j') . ' was verified.', $l->verified_at);
            }
            if ($l->status === 'late') {
                $add('attendance', 'alert', 'amber', 'Late arrival recorded', 'You clocked in late on ' . $l->log_date->format('M j') . '.', $l->log_date->copy()->setTime(9, 0));
            }
            if ($l->is_flagged) {
                $add('attendance', 'alert', 'rose', 'Attendance flagged', 'Your supervisor flagged ' . $l->log_date->format('M j') . ($l->note ? ': ' . $l->note : '.'), $l->updated_at);
            }
        });

        // Schedule events (monitoring visits, evaluations, etc.)
        ScheduleEvent::where('student_id', $student->id)->latest('starts_at')->limit(5)->get()->each(function ($e) use ($add) {
            $add('system', 'document', 'violet', $e->title, ($e->location ? $e->location . ' · ' : '') . $e->starts_at->format('M j, g:i A'), $e->starts_at);
        });

        $notifications = $items->sortByDesc('at')->values()->all();
        if (! $notifications) {
            $notifications = [[
                'type' => 'system', 'icon' => 'bell', 'tone' => self::TONES['blue'], 'unread' => false,
                'title' => 'Welcome to IntelliOJT', 'body' => 'Submit your requirements to get started. Updates will show up here.', 'time' => 'just now', 'at' => now()->timestamp,
            ]];
        }

        if (request()->wantsJson()) {
            return response()->json([
                'items' => array_map(fn ($n) => ['title' => $n['title'], 'body' => $n['body'], 'time' => $n['time'], 'unread' => $n['unread'], 'href' => $n['href'] ?? null], array_slice($notifications, 0, 8)),
                'unread' => collect($notifications)->where('unread', true)->count(),
                'readUrl' => route('student.notifications.read'),
            ])->withHeaders(['Vary' => 'Accept', 'Cache-Control' => 'no-store, private']);
        }

        $filters = ['all' => 'All', 'unread' => 'Unread', 'requirements' => 'Requirements', 'attendance' => 'Attendance'];
        $unreadCount = collect($notifications)->where('unread', true)->count();
        $countByType = collect($notifications)->countBy('type');
        $typeSummary = [
            ['label' => 'Requirements', 'count' => $countByType['requirements'] ?? 0, 'dot' => 'bg-amber-400'],
            ['label' => 'Attendance',   'count' => $countByType['attendance'] ?? 0,   'dot' => 'bg-emerald-500'],
            ['label' => 'System',       'count' => $countByType['system'] ?? 0,       'dot' => 'bg-blue-500'],
        ];

        return view('students.notification.index', compact('notifications', 'filters', 'unreadCount', 'typeSummary') + ['dues' => \App\Support\DueCalendar::forStudent($student)]);
    }

    public function markRead(Request $request)
    {
        // Remembered per account (not per session), so it survives signing out and in
        Cache::forever($this->seenKey(), now()->timestamp);

        return response()->json(['ok' => true]);
    }

    private function seenKey(): string
    {
        return 'student_notifications_seen_at:' . auth()->id();
    }
}
