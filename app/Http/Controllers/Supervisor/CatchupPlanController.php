<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\CatchupPlan;
use App\Support\CatchupRearranger;
use App\Support\ProgressForecast;
use Illuminate\Http\Request;

/** An at-risk intern chose a catch-up plan; the company supervisor agrees (the weeks are rearranged) or declines */
class CatchupPlanController extends Controller
{
    use ResolvesCompany;

    public function decide(Request $request, CatchupPlan $plan)
    {
        abort_unless($this->interns()->whereKey($plan->student_id)->exists(), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:accepted,declined'],
            'response' => ['nullable', 'string', 'max:300'],
        ]);

        if ($plan->status !== 'pending') {
            return back()->with('error', 'That plan was already answered.');
        }

        $changed = 0;
        if ($data['decision'] === 'accepted') {
            // Worked out again now, so it reflects the weeks as they are today and not as they were when the intern sent it
            $proposal = CatchupRearranger::propose($plan->student, $plan->plan);
            $changed  = CatchupRearranger::apply($proposal);
            $plan->proposal = $proposal;
        }

        $plan->forceFill([
            'status' => $data['decision'], 'response' => $data['response'] ?? null,
            'decided_by' => $request->user()->id, 'decided_at' => now(),
        ])->save();

        if ($changed) {
            app(ProgressForecast::class)->refresh($plan->student);
        }

        return back()->with('status', $data['decision'] === 'accepted'
            ? "Plan agreed. {$changed} " . str('week')->plural($changed) . ' rearranged.'
            : 'Plan declined.');
    }
}
