<?php

namespace App\Http\Controllers\Coordinator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActionPlan;
use App\Models\ActionPlanItem;
use App\Support\ActionCatalog;
use App\Support\ActionPlans;
use Illuminate\Http\Request;

/**
 * Where a coordinator sees the plans interns made for themselves: approve the ones that need it,
 * confirm what only a person can confirm, add a required action, and see whether plans help.
 */
class PlanController extends Controller
{
    public function index(Request $request, ActionPlans $plans)
    {
        $user = $request->user();
        $tab  = in_array($request->query('tab'), ['pending', 'active', 'closed'], true) ? $request->query('tab') : 'active';

        $q       = trim((string) $request->query('q'));
        $risk    = in_array($request->query('risk'), ['on_track', 'medium', 'high'], true) ? $request->query('risk') : null;
        $college = $user->role === UserRole::Administrator ? (int) $request->query('college') : 0;
        $filters = array_filter(['q' => $q, 'risk' => $risk, 'college' => $college]);

        $scope = fn () => ActionPlan::query()->when($filters, fn ($query) => $query->whereHas('student', fn ($s) => $s
            ->search($q)
            ->when($risk, fn ($x) => $x->where('risk_level', $risk))
            ->when($college, fn ($x) => $x->whereHas('program', fn ($p) => $p->where('college_id', $college)))
        ))->when(
            $user->role === UserRole::FacultySupervisor,
            fn ($q) => $q->whereHas('student', fn ($s) => $s->where('faculty_id', $user->id)),
        );

        $statuses = ['pending' => ['pending'], 'active' => ['active'], 'closed' => ['completed', 'closed', 'abandoned', 'declined']];

        $list = $scope()->with(['student.company', 'student.program.college', 'items'])->whereIn('status', $statuses[$tab])
            ->orderByRaw("(SELECT CASE risk_level WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END FROM students WHERE students.id = action_plans.student_id)")
            ->orderByDesc($tab === 'closed' ? 'closed_at' : 'id')->paginate(15)->withQueryString();

        // live progress for the plans still being tracked
        $progress = [];
        if ($tab !== 'closed') {
            foreach ($list as $plan) {
                foreach ($plan->items as $item) {
                    $progress[$item->id] = $plans->progress($item, $plan, $plan->student);
                }
            }
        }

        $closed = $scope()->whereIn('status', ['completed', 'closed'])->whereNotNull('outcome');

        return view('coordinator.plans.index', [
            'tab'      => $tab,
            'filters'  => $filters,
            'colleges' => $user->role === UserRole::Administrator ? \App\Models\College::orderBy('name')->pluck('code', 'id') : collect(),
            'plans'    => $list,
            'progress' => $progress,
            'counts'   => [
                'pending' => $scope()->where('status', 'pending')->count(),
                'active'  => $scope()->where('status', 'active')->count(),
                'closed'  => $scope()->whereIn('status', ['completed', 'closed', 'abandoned', 'declined'])->count(),
            ],
            // does it work? Share of finished plans that ended with the student better off
            'helpedRate' => (clone $closed)->count() ? (int) round((clone $closed)->where('outcome', 'helped')->count() / (clone $closed)->count() * 100) : null,
            'helpedOf'   => (clone $closed)->count(),
            'catalog'    => ActionCatalog::ACTIONS,
            'readOnly'   => $user->role !== UserRole::Coordinator,
        ]);
    }

    public function decide(Request $request, ActionPlan $plan, ActionPlans $plans)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,declined'],
            'note'     => ['nullable', 'string', 'max:300'],
        ]);

        if ($plan->status !== 'pending') {
            return back()->with('error', 'That plan is not waiting for a decision.');
        }

        if ($data['decision'] === 'approved') {
            $plans->activate($plan, $request->user(), $data['note'] ?? null);
        } else {
            $plan->update(['decided_by' => $request->user()->id, 'decided_at' => now()]);
            $plans->abandon($plan, 'declined', $data['note'] ?? null);
        }

        return back()->with('status', $data['decision'] === 'approved' ? 'Plan approved. It starts today.' : 'Plan declined.');
    }

    /** Confirm an action only a person can judge (a conversation, an extension request) */
    public function confirm(ActionPlanItem $item)
    {
        abort_unless($item->metric === 'self_report' && $item->plan->status === 'active', 403);

        $item->update(['confirmed_at' => now()]);

        return back()->with('status', 'Confirmed.');
    }

    public function requireAction(Request $request, ActionPlan $plan, ActionPlans $plans)
    {
        $data = $request->validate(['action' => ['required', 'string']]);

        if (! $plan->is_open) {
            return back()->with('error', 'That plan is closed.');
        }

        return $plans->addRequired($plan, $data['action'])
            ? back()->with('status', 'Required action added to the plan.')
            : back()->with('error', 'That action could not be added. A plan holds at most ' . ActionCatalog::MAX_ITEMS . ' different actions.');
    }

    public function close(Request $request, ActionPlan $plan, ActionPlans $plans)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:300']]);

        if (! $plan->is_open) {
            return back()->with('error', 'That plan is already closed.');
        }

        $plans->abandon($plan, 'abandoned', $data['note'] ?? null);

        return back()->with('status', 'Plan closed.');
    }
}
