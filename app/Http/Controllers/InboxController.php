<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Evaluation;
use App\Models\MonitoringReport;
use App\Models\ProgressNote;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Support\Clearance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * Notification inbox for faculty supervisors, company supervisors, and administrators.
 * Items are worked out from live records, so they never go stale. "Read" is remembered per session.
 */
class InboxController extends Controller
{
    private const TONES = [
        'amber'   => 'bg-amber-50 text-amber-600',
        'rose'    => 'bg-rose-50 text-rose-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'blue'    => 'bg-blue-50 text-blue-600',
        'violet'  => 'bg-violet-50 text-violet-600',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $this->notifications($user, (array) Cache::get('inbox_seen_keys:' . $user->id, []));

        if ($request->wantsJson()) {
            return response()->json([
                'items' => array_map(fn ($n) => ['title' => $n['title'], 'body' => $n['body'], 'time' => $n['time'], 'unread' => $n['unread'], 'href' => $n['href'] ?? null], array_slice($notifications, 0, 8)),
                'unread' => collect($notifications)->where('unread', true)->count(),
                'readUrl' => route('inbox.read'),
            ])->withHeaders(['Vary' => 'Accept', 'Cache-Control' => 'no-store, private']);
        }

        $countByType = collect($notifications)->countBy('type');

        return view('students.notification.index', [
            'notifications' => $notifications,
            'filters'       => ['all' => 'All', 'unread' => 'Unread', 'requirements' => 'Work to review', 'attendance' => 'Attendance'],
            'unreadCount'   => collect($notifications)->where('unread', true)->count(),
            'typeSummary'   => [
                ['label' => 'Work to review', 'count' => $countByType['requirements'] ?? 0, 'dot' => 'bg-amber-400'],
                ['label' => 'Attendance',     'count' => $countByType['attendance'] ?? 0,   'dot' => 'bg-emerald-500'],
                ['label' => 'System',         'count' => $countByType['system'] ?? 0,       'dot' => 'bg-blue-500'],
            ],
            'readUrl'       => route('inbox.read'),
            'dues'          => \App\Support\DueCalendar::forStaff($user),
            'subtitle'      => 'Things that need your attention, worked out from the latest records.',
        ]);
    }

    public function markRead()
    {
        // Remember which items were showing, so only genuinely new ones count as unread afterwards
        $user = auth()->user();
        Cache::forever('inbox_seen_keys:' . $user->id, collect($this->notifications($user, []))->pluck('key')->all());

        return response()->json(['ok' => true]);
    }

    /** Builds the inbox for one person. An item is unread until its key has been marked as seen. */
    private function notifications(User $user, array $seenKeys): array
    {
        $items = collect();

        $add = function (string $type, string $icon, string $tone, string $title, string $body, ?Carbon $at = null, ?string $route = null, ?string $key = null) use (&$items, $seenKeys) {
            $at ??= now();
            $key ??= md5($type . '|' . $title);
            $items->push([
                'key' => $key, 'type' => $type, 'icon' => $icon, 'tone' => self::TONES[$tone], 'unread' => ! in_array($key, $seenKeys, true),
                'title' => $title, 'body' => $body, 'time' => $at->diffForHumans(), 'at' => $at->timestamp,
                'href' => $route && Route::has($route) ? route($route) : null,
            ]);
        };

        match ($user->role) {
            UserRole::FacultySupervisor => $this->faculty($user, $add),
            UserRole::CompanySupervisor => $this->companySupervisor($user, $add),
            UserRole::Administrator     => $this->administrator($add),
            default                     => abort(404),
        };

        $notifications = $items->sortByDesc('at')->values()->all();
        if (! $notifications) {
            $notifications = [[
                'key' => 'caught-up', 'type' => 'system', 'icon' => 'check', 'tone' => self::TONES['emerald'], 'unread' => false,
                'title' => 'You are all caught up', 'body' => 'Nothing needs your attention right now.', 'time' => 'just now', 'at' => now()->timestamp, 'href' => null,
            ]];
        }

        return $notifications;
    }

    private function faculty(User $user, \Closure $add): void
    {
        $students = Student::where('faculty_id', $user->id)->get();

        foreach ($students->whereIn('risk_level', ['high', 'medium']) as $s) {
            $high = $s->risk_level->value === 'high';
            $add('attendance', 'alert', $high ? 'rose' : 'amber', $high ? "{$s->full_name} is at high risk" : "{$s->full_name} needs a follow-up",
                "Rendered {$s->rendered_hours} of {$s->required_hours} hours.", $s->updated_at, 'monitoring.index');
        }

        ProgressNote::whereIn('student_id', $students->pluck('id'))->where('is_flagged', true)->whereNull('resolved_at')->with('student')->latest()->limit(5)->get()
            ->each(fn ($n) => $add('system', 'alert', 'amber', "Open flag on {$n->student->full_name}", str($n->body)->limit(110), $n->created_at, 'faculty.students.index'));

        // Anything an OJT coordinator put on the schedule that reaches this supervisor (visits, shared events, events tagged to their interns).
        // Each event is its own notification, and an edited event shows up again.
        \App\Models\ScheduleEvent::visibleTo($user)->with(['student', 'creator'])
            ->where('created_by', '!=', $user->id)
            ->whereHas('creator', fn ($c) => $c->where('role', UserRole::Coordinator->value))
            ->where('starts_at', '>=', today())->latest('updated_at')->limit(15)->get()
            ->each(function ($e) use ($add) {
                $visit = $e->type->value === 'visit';
                $when  = $e->starts_at->format('D, M j') . ' at ' . $e->starts_at->format('g:i A');
                $add('requirements', 'clock', $visit ? 'violet' : 'blue',
                    ($visit ? 'Visit scheduled: ' : 'New schedule: ') . $e->title . ' (' . $e->starts_at->format('M j, g:i A') . ')',
                    collect([$e->student?->full_name, $when, $e->location, 'set by ' . ($e->creator?->full_name ?? 'the OJT coordinator')])->filter()->implode(' · '),
                    $e->updated_at ?? $e->created_at, 'schedule.index', 'sched-' . $e->id . '-' . ($e->updated_at?->timestamp ?? 0));
            });

        $lastReport = MonitoringReport::where('author_id', $user->id)->selectRaw('student_id, max(visit_date) as last')->groupBy('student_id')->pluck('last', 'student_id');
        foreach ($students->whereNotNull('company_id') as $s) {
            $last = $lastReport->get($s->id);
            if (! $last || Carbon::parse($last)->lt(today()->subDays(14))) {
                $add('requirements', 'clock', 'rose', "No monitoring report for {$s->full_name}",
                    $last ? 'Last report was ' . Carbon::parse($last)->format('M j') . '.' : 'No monitoring visit has been recorded yet.', null, 'monitoring-reports.index');
            }
        }

        Evaluation::awaitingReview()->whereIn('student_id', $students->pluck('id'))->with('student')->latest('submitted_on')->limit(4)->get()
            ->each(fn ($e) => $add('system', 'check', 'emerald', "{$e->student->full_name}'s {$e->term} evaluation was submitted", 'Open Evaluations to see the scores.', Carbon::parse($e->submitted_on ?? $e->updated_at), 'evaluations.index'));
    }

    private function companySupervisor(User $user, \Closure $add): void
    {
        $ids = Student::where('company_id', $user->company_id)->pluck('id');

        $unverified = AttendanceLog::whereIn('student_id', $ids)->whereNull('verified_at')->where('is_flagged', false)->count();
        if ($unverified) {
            $add('attendance', 'clock', 'amber', "{$unverified} attendance " . str('log')->plural($unverified) . ' to verify', 'Open Verify attendance to approve or flag them.', null, 'supervisor.attendance.index');
        }

        $corrections = AttendanceCorrection::whereIn('student_id', $ids)->where('status', 'pending')->count();
        if ($corrections) {
            $add('attendance', 'alert', 'rose', "{$corrections} attendance correction " . str('request')->plural($corrections), 'Interns are waiting for your decision.', null, 'supervisor.corrections.index');
        }

        $moves = \App\Models\TaskRescheduleRequest::whereIn('student_id', $ids)->where('status', 'pending')->count();
        if ($moves) {
            $add('requirements', 'clock', 'blue', "{$moves} due date " . str('request')->plural($moves), 'Interns asked for more time on a weekly task. Open Due date requests.', null, 'supervisor.reschedules.index');
        }

        $tasks = WeeklyTask::whereIn('student_id', $ids)->where('status', 'submitted')->count();
        if ($tasks) {
            $add('requirements', 'document', 'amber', "{$tasks} weekly " . str('task')->plural($tasks) . ' waiting for review', 'Open Assign tasks to approve or return the proof.', null, 'supervisor.assigntasks.index');
        }

        \App\Models\Placement::with('student')->where('company_id', $user->company_id)->where('created_at', '>=', now()->subDays(14))->latest()->limit(5)->get()
            ->each(fn ($p) => $add('system', 'check', 'emerald', ($p->student?->full_name ?? 'An intern') . ' was placed with your company',
                $p->awaiting_start ? 'Set their start date so they can log attendance.' : 'Start date: ' . Carbon::parse($p->start_date)->format('M j') . '. You can now assign tasks and verify attendance.', $p->created_at, $p->awaiting_start ? 'supervisor.starts.index' : 'supervisor.assigntasks.index'));

        $apps = Application::where('company_id', $user->company_id)->where('status', 'pending')->count();
        if ($apps) {
            $add('requirements', 'document', 'blue', "{$apps} pending internship " . str('application')->plural($apps), 'Open Applications to accept or decline.', null, 'supervisor.applications.index');
        }

        $done = Evaluation::whereIn('student_id', $ids)->where('status', '!=', 'pending')->pluck('student_id');
        $missing = $ids->diff($done)->count();
        if ($missing) {
            $add('system', 'check', 'violet', "{$missing} " . str('intern')->plural($missing) . ' not evaluated yet', 'Open Evaluate interns to rate their performance.', null, 'supervisor.evaluations.index');
        }
    }

    private function administrator(\Closure $add): void
    {
        $pending = User::where('status', 'pending')->count();
        if ($pending) {
            $add('requirements', 'alert', 'amber', "{$pending} " . str('account')->plural($pending) . ' awaiting approval', 'Open Users to approve or reject them.', null, 'admin.users.index');
        }

        $unplaced = Student::whereNull('company_id')->count();
        if ($unplaced) {
            $add('system', 'document', 'blue', "{$unplaced} " . str('student')->plural($unplaced) . ' without a host company', 'The coordinator can place them from the Placements page.', null, 'placements.index');
        }

        $deletes = AuditLog::where('event', 'delete')->where('created_at', '>=', now()->subDays(7))->count();
        if ($deletes) {
            $add('system', 'alert', 'rose', "{$deletes} " . str('record')->plural($deletes) . ' deleted this week', 'Review them in the Audit trail.', null, 'admin.audit.index');
        }

        $flagged = Evaluation::awaitingReview()->count();
        if ($flagged) {
            $add('requirements', 'check', 'violet', "{$flagged} " . str('evaluation')->plural($flagged) . ' awaiting review', 'Open Evaluations.', null, 'evaluations.index');
        }

        // oversight of the whole program
        $high = Student::where('risk_level', 'high')->count();
        $med  = Student::where('risk_level', 'medium')->count();
        if ($high || $med) {
            $add('attendance', 'alert', $high ? 'rose' : 'amber', "{$high} high-risk and {$med} medium-risk " . str('student')->plural($high + $med), 'Open Monitoring for the details.', null, 'monitoring.index');
        }

        $ready = Student::whereNull('completed_at')->get()->filter(fn ($s) => Clearance::check($s)['ready'])->count();
        if ($ready) {
            $add('system', 'check', 'emerald', "{$ready} " . str('student')->plural($ready) . ' ready to be marked completed', 'The coordinator can finish them from the Completion page.', null, 'completion.index');
        }

        $done = Student::where('completed_at', '>=', now()->startOfMonth())->count();
        if ($done) {
            $add('system', 'check', 'emerald', "{$done} " . str('student')->plural($done) . ' completed OJT this month', 'Well done to everyone involved.', now());
        }
    }

}
