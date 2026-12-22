<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\TaskRescheduleRequest;
use App\Support\ProgressForecast;
use Illuminate\Http\Request;

/** Interns ask to move a weekly task's due date; only the company supervisor can approve it */
class RescheduleController extends Controller
{
    use ResolvesCompany;

    public function index()
    {
        $base = TaskRescheduleRequest::with(['student', 'task'])->whereIn('student_id', $this->interns()->select('id'));

        $plans = \App\Models\CatchupPlan::with('student')->whereIn('student_id', $this->interns()->select('id'));

        return view('supervisor.reschedules.index', [
            'planRequests' => (clone $plans)->where('status', 'pending')->oldest()->get(),
            'planHistory'  => (clone $plans)->where('status', '!=', 'pending')->latest('decided_at')->limit(10)->get(),
            'pending' => (clone $base)->where('status', 'pending')->oldest()->get(),
            'history' => (clone $base)->where('status', '!=', 'pending')->latest('decided_at')->limit(15)->get(),
        ]);
    }

    public function decide(Request $request, TaskRescheduleRequest $reschedule)
    {
        abort_unless($this->interns()->whereKey($reschedule->student_id)->exists(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,declined'],
            'response' => ['nullable', 'string', 'max:300'],
        ]);

        if ($reschedule->status !== 'pending') {
            return back()->with('error', 'That request was already answered.');
        }

        $task = $reschedule->task;

        // A week that was handed in meanwhile has nothing left to move
        if ($data['decision'] === 'approved' && in_array($task->status, ['submitted', 'approved'], true)) {
            $data['decision'] = 'declined';
            $data['response'] = trim(($data['response'] ?? '') . ' (The week was already submitted.)');
        }
        if ($data['decision'] === 'approved' && $task->is_fixed) {
            $data['decision'] = 'declined';
            $data['response'] = trim(($data['response'] ?? '') . ' (This week has a fixed deadline.)');
        }

        if ($data['decision'] === 'approved') {
            $task->update(['due_on' => $reschedule->proposed_due_on->toDateString()]);
        }

        $reschedule->update([
            'status' => $data['decision'], 'response' => $data['response'] ?? null,
            'decided_by' => $request->user()->id, 'decided_at' => now(),
        ]);

        if ($data['decision'] === 'approved') {
            app(ProgressForecast::class)->refresh($reschedule->student);   // an overdue week may no longer be overdue
        }

        return back()->with('status', $data['decision'] === 'approved' ? 'Due date moved to ' . $reschedule->proposed_due_on->format('M j') . '.' : 'Request declined.');
    }
}
