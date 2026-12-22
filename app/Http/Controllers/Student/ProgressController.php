<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Supervisor\EvaluationController;
use App\Models\CatchupPlan;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\WeeklyTask;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProgressController extends Controller
{
    use ResolvesStudent;

    public function index()
    {
        $student   = $this->student();
        $tasks     = $student->weeklyTasks()->orderBy('week_no')->get();
        $placement = Placement::active()->where('student_id', $student->id)->first();

        $assignedWeeks = $tasks->map(fn (WeeklyTask $w) => [
            'no'          => $w->week_no,
            'title'       => $w->title,
            'status'      => $w->display_status,
            'due'         => $w->due_on->toDateString(),
            'submittedOn' => $w->submitted_at?->toDateString(),
            'approvedOn'  => $w->approved_at?->toDateString(),
            'hours'       => (int) $w->hours,
            'note'        => match ($w->display_status) {
                'submitted'   => 'Waiting for your supervisor to review the proof',
                'revision'    => 'Supervisor asked for a revision',
                'in_progress' => $w->due_on->lt(today()) ? 'Past its due date' : '',
                default       => '',
            },
        ])->values()->all();

        $deadline = $placement?->end_date?->toDateString()
            ?? $tasks->max('due_on')?->toDateString()
            ?? now()->addDays(60)->toDateString();
        $required = $student->required_hours ?: 486;

        // Official hours come from verified attendance
        $h = app(\App\Support\ProgressForecast::class)->hours($student, Carbon::parse($deadline));
        $attendance = [
            'verified'     => (int) round($h['verified']),
            'pending'      => (int) round($h['pending']),
            'dailyPace'    => round($h['pace'], 2),
            'workdaysLeft' => $h['workdaysLeft'],
        ];

        // Requirements compliance per phase
        $subs = RequirementSubmission::where('student_id', $student->id)->where('status', 'approved')->get()->groupBy('requirement_id');
        $compliance = [];
        $bars = ['before' => 'bg-emerald-500', 'during' => 'bg-blue-600', 'after' => 'bg-slate-300'];
        foreach (Requirement::PHASES as $key => $label) {
            $reqs = Requirement::forProgram($student->program_id)->where('phase', $key)->get();
            $compliance[] = [
                'label' => $label,
                'done'  => $reqs->filter(fn ($r) => $subs->has($r->id))->count(),
                'total' => $reqs->count(),
                'bar'   => $bars[$key] ?? 'bg-blue-600',
            ];
        }

        // Midterm evaluation scores from the company supervisor
        $evaluation = Evaluation::where(['student_id' => $student->id, 'term' => 'midterm'])->first();
        $ratings    = $evaluation?->ratings ?? [];
        $scores = collect(\App\Support\EvaluationCriteria::all(\App\Support\EvaluationCriteria::formFor($evaluation)))
            ->filter(fn ($c) => isset($ratings[$c['key']]))
            ->map(fn ($c) => ['label' => $c['label'], 'score' => (float) $ratings[$c['key']]])
            ->values()->all();

        $facts = [
            'requirementsDone' => collect($compliance)->firstWhere('label', Requirement::PHASES['before'])['done'] ?? 0,
            'requirementsAll'  => collect($compliance)->firstWhere('label', Requirement::PHASES['before'])['total'] ?? 0,
            'started'          => $placement?->start_date?->format('M j, Y'),
            'midterm'          => $evaluation ? (count($scores) ? 'done' : 'review') : 'none',
        ];

        return view('students.progress.index', ['assignedWeeks' => $assignedWeeks, 'deadline' => $deadline, 'required' => $required, 'compliance' => $compliance, 'scores' => $scores, 'facts' => $facts, 'attendance' => $attendance, 'catchUpUrl' => route('student.progress.catchup'), 'company' => $student->company, 'catchup' => CatchupPlan::where('student_id', $student->id)->latest('id')->first()]);
    }

    public function catchUp(Request $request)
    {
        $student = $this->student();
        $data = $request->validate([
            'plan'     => ['required', 'in:standard,longer,weekend'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'finish'   => ['nullable', 'string', 'max:40'],
        ]);

        try {
            $finish = ! empty($data['finish']) ? Carbon::parse($data['finish'])->toDateString() : null;
        } catch (\Throwable) {
            $finish = null;
        }

        // One open request at a time: sending a new plan replaces the pending one
        CatchupPlan::where('student_id', $student->id)->where('status', 'pending')->delete();
        CatchupPlan::create([
            'student_id' => $student->id, 'plan' => $data['plan'],
            'schedule' => $data['schedule'] ?? null, 'expected_finish' => $finish,
            // the weeks as they would be rearranged; they only change when the company supervisor agrees
            'proposal' => \App\Support\CatchupRearranger::propose($student, $data['plan']),
        ]);

        return response()->json(['ok' => true]);
    }
}
