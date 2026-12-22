<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ActionPlan;
use App\Models\ActionPlanItem;
use App\Models\RiskSnapshot;
use App\Support\ActionCatalog;
use App\Support\ActionPlans;
use App\Support\ProgressForecast;
use Illuminate\Http\Request;

/** The student's own action plan: see why, choose what to do, watch it being measured */
class PlanController extends Controller
{
    use ResolvesStudent;

    public function index(ActionPlans $plans)
    {
        $student  = $this->student();
        $analysis = app(ProgressForecast::class)->forStudent($student);
        $plan     = $student->openActionPlan();

        $progress = [];
        if ($plan) {
            foreach ($plan->items as $item) {
                $progress[$item->id] = $plans->progress($item, $plan, $student);
            }
        }

        return view('students.plan.index', [
            'student'     => $student,
            'analysis'    => $analysis,
            'trend'       => RiskSnapshot::trend(
                RiskSnapshot::latestFor([$student->id])->get($student->id),
                RiskSnapshot::weekAgoFor([$student->id])->get($student->id),
            ),
            'plan'        => $plan,
            'progress'    => $progress,
            'atRisk'      => $student->isAtRisk(),
            // only at-risk students are offered actions; on-track students are not asked to plan
            'suggestions' => ($analysis && ! $plan && $student->isAtRisk()) ? ActionCatalog::suggest($analysis, $student) : [],
            'preview'     => ($analysis && ! $plan && $student->isAtRisk()) ? $this->preview($analysis, ActionCatalog::suggest($analysis, $student)) : null,
            'history'     => $student->actionPlans()->whereNotIn('status', ActionPlan::OPEN)->with('items')->limit(5)->get(),
            'max'         => ActionCatalog::MAX_ITEMS,
        ]);
    }

    /**
     * What choosing each action would change, so the page can show the result before the plan starts.
     * Hour-raising actions move the finish date (their weekly hours are worked out here); the rest clear the concern they answer.
     */
    private function preview(array $analysis, array $suggestions): array
    {
        $afterPending = max(0.0, (float) $analysis['remaining'] - (float) $analysis['pending']);
        $finishAt = function (float $weekly) use ($afterPending): ?\Illuminate\Support\Carbon {
            if ($weekly <= 0) {
                return null;
            }
            $days = (int) ceil($afterPending / ($weekly / 5)) + 1;   // + a day for the supervisor to verify
            for ($d = today(), $n = 0; $n < $days && $n < 800;) {
                $d = $d->copy()->addDay();
                $n += \App\Support\WorkCalendar::isWorkday($d) ? 1 : 0;
            }

            return $d;
        };

        $actions = [];
        foreach ($suggestions as $s) {
            $weekly = match ($s['key']) {
                'extra_hours'      => (float) ActionCatalog::defaults('extra_hours', $this->student(), $analysis)['target'],
                'daily_attendance' => 40.0,
                default            => 0.0,
            };
            $finish = $weekly > 0 ? $finishAt($weekly) : null;
            $actions[$s['key']] = [
                'clears'    => $s['matched'],
                'weekly'    => $weekly,
                'finish'    => $finish?->toDateString(),
                'finishLabel' => $finish?->format('M j'),
                'extension' => $s['key'] === 'request_extension',
            ];
        }

        // The open weekly tasks as they are now, and as they would be rearranged at each pace the actions give
        $deadline = $analysis['deadline'];
        $show = fn (array $rows) => collect($rows)->values()->map(fn ($r, $i) => [
            'n'     => $i + 1, 'label' => 'Week ' . $r['week_no'], 'title' => $r['title'], 'hours' => $r['hours'],
            'state' => $r['state'],
            'due'   => \Illuminate\Support\Carbon::parse($r['to_due'])->format('M j'),
            'was'   => \Illuminate\Support\Carbon::parse($r['from_due'])->format('M j'),
            'moved' => $r['to_due'] !== $r['from_due'],
            'late'  => $r['to_due'] > $deadline->toDateString(),
        ])->all();

        $student  = $this->student();
        $current  = collect(\App\Support\CatchupRearranger::proposeAt($student, 40))
            ->map(fn ($r) => ['to_due' => $r['from_due'], 'to_start' => $r['from_start']] + $r)->sortBy('week_no')->all();
        $base     = (float) ($analysis['pace_per_week'] > 0 ? $analysis['pace_per_week'] : 40);
        $byWeekly = [];
        foreach (collect($actions)->pluck('weekly')->push($base)->filter(fn ($w) => $w > 0)->unique() as $w) {
            $byWeekly[(string) (int) $w] = $show(\App\Support\CatchupRearranger::proposeAt($student, $w));
        }

        return [
            'tasks'    => ['now' => $show($current), 'byWeekly' => $byWeekly, 'base' => (string) (int) $base,
                           'reorder' => ['clear_overdue', 'fix_revisions']],
            'now'      => $analysis['projected_finish']?->toDateString(),
            'nowLabel' => $analysis['projected_finish']?->format('M j'),
            'deadline' => $analysis['deadline']->toDateString(),
            'deadlineLabel' => $analysis['deadline']->format('M j'),
            'reasons'  => collect($analysis['reasons'])->map(fn ($r) => ['key' => $r['key'], 'label' => $r['label']])->values()->all(),
            'actions'  => $actions,
        ];
    }

    public function store(Request $request, ActionPlans $plans)
    {
        $student = $this->student();

        $data = $request->validate([
            'actions'   => ['nullable', 'array', 'max:' . ActionCatalog::MAX_ITEMS],
            'actions.*' => ['string'],
            'custom'    => ['nullable', 'string', 'max:160'],
        ]);

        if (! $student->isAtRisk()) {
            return back()->with('error', 'You are on track, so there is no action plan to make right now.');
        }

        if ($student->openActionPlan()) {
            return back()->with('error', 'You already have a plan in progress. Finish or close it before starting another.');
        }

        $keys = array_values(array_filter($data['actions'] ?? [], fn ($k) => ActionCatalog::has($k)));
        $has  = count($keys) + (trim((string) ($data['custom'] ?? '')) !== '' ? 1 : 0);

        if ($has < 1 || $has > ActionCatalog::MAX_ITEMS) {
            return back()->with('error', 'Choose between 1 and ' . ActionCatalog::MAX_ITEMS . ' actions. A short plan is easier to follow.')->withInput();
        }

        $plan = $plans->create($student, $keys, $data['custom'] ?? null, $request->user());

        return redirect()->route('student.plan.index')->with('status', $plan->status === 'pending'
            ? 'Your plan was sent to your coordinator. It starts once they agree.'
            : 'Your plan has started. We will measure your progress automatically and review it on ' . $plan->review_on->format('M j') . '.');
    }

    public function abandon(Request $request, ActionPlan $plan, ActionPlans $plans)
    {
        abort_unless($plan->student_id === $this->student()->id && $plan->is_open, 403);

        $plans->abandon($plan);

        return back()->with('status', 'Plan closed. You can start a new one whenever you are ready.');
    }

    /** "I did it" for actions only a person can confirm; the coordinator then confirms */
    public function done(Request $request, ActionPlanItem $item)
    {
        abort_unless($item->plan->student_id === $this->student()->id && $item->plan->status === 'active' && $item->metric === 'self_report', 403);

        $item->update(['marked_done_at' => $item->marked_done_at ?? now()]);

        return back()->with('status', 'Thanks. Your coordinator will confirm it.');
    }
}
