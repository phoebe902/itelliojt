<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\CatchupPlan;
use App\Models\Evaluation;
use App\Models\RequirementSubmission;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * The coordinator inbox is not stored: it is worked out from live records each
 * time, so it can never be out of date. Read/unread is remembered in the browser.
 */
class NotificationController extends Controller
{
    private const TONES = [
        'placements'   => 'bg-blue-50 text-blue-600',
        'requirements' => 'bg-sky-50 text-sky-600',
        'monitoring'   => 'bg-rose-50 text-rose-600',
        'evaluations'  => 'bg-emerald-50 text-emerald-600',
    ];

    public function index()
    {
        $link  = fn (string $name) => Route::has($name) ? route($name) : '#';
        $items = collect();
        $add   = function (string $key, string $type, string $icon, bool $urgent, string $title, string $body, Carbon $at, ?string $action, string $route) use (&$items, $link) {
            $items->push([
                'key' => $key, 'type' => $type, 'icon' => $icon, 'tone' => self::TONES[$type], 'urgent' => $urgent,
                'title' => $title, 'body' => $body, 'at' => $at->timestamp, 'time' => $at->diffForHumans(),
                'action' => $action, 'href' => $link($route),
            ]);
        };

        // ---- Requirements waiting for validation ----
        $waiting = RequirementSubmission::where('status', 'submitted');
        $count   = (clone $waiting)->count();
        if ($count) {
            $oldest = (clone $waiting)->min('submitted_at');
            $at     = Carbon::parse((clone $waiting)->max('submitted_at') ?? now());
            $add('req-queue', 'requirements', 'document', true,
                "{$count} " . str('document')->plural($count) . ' ' . ($count === 1 ? 'is' : 'are') . ' waiting for validation',
                $oldest ? 'The oldest has been waiting since ' . Carbon::parse($oldest)->format('M j') . '.' : 'Open the review queue to approve or send back.',
                $at, 'Open requirements', 'requirements.index');
        }

        RequirementSubmission::with(['student', 'requirement'])->where('status', 'submitted')
            ->latest('submitted_at')->limit(3)->get()->each(function ($s) use ($add) {
                $add("req-{$s->id}", 'requirements', 'clock', false,
                    "{$s->student->full_name} submitted {$s->requirement->name}",
                    'Waiting for your decision.', $s->submitted_at ?? $s->created_at, 'Review', 'requirements.index');
            });

        // ---- Placements ----
        $unplaced = Student::whereNull('company_id')->count();
        if ($unplaced) {
            $add('unplaced', 'placements', 'building', true,
                "{$unplaced} " . str('student')->plural($unplaced) . ' without a host company',
                'Assign them to a partner company so they can start logging hours.',
                Carbon::parse(Student::whereNull('company_id')->max('updated_at') ?? now()), 'Review placements', 'placements.index');
        }

        // ---- Monitoring ----
        Student::whereNotNull('company_id')->whereIn('risk_level', ['high', 'medium'])
            ->withMax('attendanceLogs as last_log', 'log_date')
            ->orderByRaw("case risk_level when 'high' then 0 else 1 end")->limit(6)->get()
            ->each(function (Student $s) use ($add) {
                $silent = ! $s->last_log || Carbon::parse($s->last_log)->lt(today()->subDays(7));
                $high   = $s->risk_level->value === 'high';
                $add("risk-{$s->id}", 'monitoring', 'alert', $high,
                    $high ? "{$s->full_name} is at high risk" : "{$s->full_name} needs a follow-up",
                    "Rendered {$s->rendered_hours} of {$s->required_hours} hours" . ($silent ? ', and has no attendance log in the last 7 days.' : '.'),
                    Carbon::parse($s->last_log ?? $s->updated_at), 'View monitoring', 'monitoring.index');
            });

        // ---- Interns who just got worse (one alert on the day, not every day) ----
        (\App\Models\RiskSnapshot::hasAlertColumns()
            ? \App\Models\RiskSnapshot::with('student')->where('worsened', true)->whereDate('snapshot_date', '>=', today()->subDays(3))->latest('snapshot_date')->limit(6)->get()
            : collect())
            ->each(function ($snap) use ($add) {
                if (! $snap->student) {
                    return;
                }
                $label = fn ($l) => ['on_track' => 'on track', 'medium' => 'medium risk', 'high' => 'high risk'][$l] ?? $l;
                $add("worse-{$snap->id}", 'monitoring', 'alert', $snap->level === 'high',
                    "{$snap->student->full_name} got worse: now {$label($snap->level)}",
                    'Was ' . $label($snap->previous_level) . ' before. ' . ($snap->reasons[0]['detail'] ?? ''),
                    $snap->created_at, 'View monitoring', 'monitoring.index');
            });

        // ---- Catch-up plans sent by interns ----
        CatchupPlan::with('student')->where('status', 'pending')->latest()->limit(5)->get()
            ->each(function (CatchupPlan $c) use ($add) {
                $add("catchup-{$c->id}", 'monitoring', 'alert', false,
                    "{$c->student->full_name} requested a catch-up plan",
                    ($c->schedule ? "Proposed: {$c->schedule}" : 'Proposed a plan to finish on time')
                        . ($c->expected_finish ? ', finishing around ' . $c->expected_finish->format('M j') . '.' : '.'),
                    $c->created_at, 'View monitoring', 'monitoring.index');
            });

        // ---- Action plans ----
        \App\Models\ActionPlan::with('student')->where('status', 'pending')->latest()->limit(5)->get()
            ->each(fn ($p) => $add("plan-{$p->id}", 'monitoring', 'alert', true,
                "{$p->student->full_name} sent an action plan", 'It includes an action that needs your agreement before it starts.',
                $p->created_at, 'Review plan', 'plans.index'));

        \App\Models\ActionPlan::with('student')->where('status', 'closed')->where('outcome', 'not_helped')
            ->where('closed_at', '>=', now()->subDays(7))->latest('closed_at')->limit(3)->get()
            ->each(fn ($p) => $add("plan-end-{$p->id}", 'monitoring', 'alert', false,
                "{$p->student->full_name}'s action plan ended without enough change", 'Talk to the student about a different approach.',
                $p->closed_at, 'See plans', 'plans.index'));

        // ---- Evaluations ----
        Evaluation::awaitingReview()->with('student')->latest('submitted_on')->limit(3)->get()
            ->each(function (Evaluation $e) use ($add) {
                $add("eval-{$e->id}", 'evaluations', 'check', false,
                    "{$e->student->full_name}'s {$e->term} evaluation needs review",
                    ($e->evaluator_name ? "{$e->evaluator_name} submitted it" : 'It was submitted') . ($e->submitted_on ? ' on ' . $e->submitted_on->format('M j') . '.' : '.'),
                    Carbon::parse($e->submitted_on ?? $e->updated_at), 'Review evaluations', 'evaluations.index');
            });

        $notifications = $items->sortByDesc('at')->values()->all();

        // Bell dropdown: read state for coordinators lives in the browser, under the same key as the inbox page
        if (request()->wantsJson()) {
            return response()->json([
                'items'   => array_map(fn ($n) => ['key' => $n['key'], 'title' => $n['title'], 'body' => $n['body'], 'time' => $n['time'], 'href' => $n['href']], array_slice($notifications, 0, 30)),
                'userKey' => 'ojt-inbox-' . auth()->id(),
            ])->withHeaders(['Vary' => 'Accept', 'Cache-Control' => 'no-store, private']);
        }

        return view('coordinator.notification.index', [
            'notifications' => $notifications,
            'userKey'       => 'ojt-inbox-' . auth()->id(),
            'dues'          => \App\Support\DueCalendar::forStaff(auth()->user()),
            'quickActions'  => [
                ['label' => 'Validate submissions',   'detail' => "{$count} waiting",                 'href' => $link('requirements.index')],
                ['label' => 'Review placements',      'detail' => "{$unplaced} unplaced",             'href' => $link('placements.index')],
                ['label' => 'Check at-risk students', 'detail' => Student::where('risk_level', 'high')->count() . ' high risk', 'href' => $link('monitoring.index')],
            ],
        ]);
    }
}
