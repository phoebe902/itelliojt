<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\User;

/**
 * A company supervisor's view of one of their interns: who they are, where they are in the placement,
 * their hours, attendance and tasks. Academic records, risk levels and coordinator notes are not shown here.
 */
class InternController extends Controller
{
    use ResolvesCompany;

    public function show(int $student)
    {
        $intern = $this->interns()->with(['program.college', 'faculty'])->findOrFail($student);

        $placement = Placement::withoutGlobalScopes()->active()->where('student_id', $intern->id)->latest('id')->first();
        $logs      = $intern->attendanceLogs()->orderByDesc('log_date')->get();
        $verified  = $logs->whereNotNull('verified_at')->where('is_flagged', false);
        $tasks     = $intern->weeklyTasks()->get();
        $required  = max(0, (int) $intern->required_hours);
        $rendered  = (int) $intern->rendered_hours;

        return view('supervisor.interns.show', [
            'intern'     => $intern,
            'account'    => User::where('student_number', $intern->student_number)->first(['id', 'email', 'status']),
            'placement'  => $placement,
            'startState' => ! $placement || $placement->awaiting_start ? 'awaiting' : ($placement->start_date?->gt(today()) ? 'scheduled' : 'open'),
            'hours'      => ['rendered' => $rendered, 'required' => $required, 'left' => max(0, $required - $rendered), 'pct' => $required ? min(100, (int) round($rendered / $required * 100)) : 0],
            'attendance' => [
                'days'       => $verified->count(),
                'waiting'    => $logs->whereNull('verified_at')->where('is_flagged', false)->whereNotNull('time_out')->count(),
                'late'       => $logs->where('status', 'late')->count(),
                'flagged'    => $logs->where('is_flagged', true)->count(),
                'recent'     => $logs->take(8),
            ],
            'tasks'      => $tasks->groupBy(fn ($t) => (string) ($t->status?->value ?? $t->status))->map->count(),
            'taskTotal'  => $tasks->count(),
            'evaluation' => Evaluation::where(['student_id' => $intern->id, 'term' => EvaluationController::TERM])->first(),
        ]);
    }
}
