<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\WeeklyTask;
use Illuminate\Http\Request;

class AssignTasksController extends Controller
{
    use ResolvesCompany;

    private const HOURS_PER_WEEK = 40;

    private const TONES = [
        ['bg-blue-50 text-blue-600', 'bg-blue-500'],
        ['bg-violet-50 text-violet-600', 'bg-violet-500'],
        ['bg-emerald-50 text-emerald-600', 'bg-emerald-500'],
        ['bg-amber-50 text-amber-600', 'bg-amber-500'],
    ];

    public function index()
    {
        $interns = $this->interns()->with(['program', 'weeklyTasks', 'placements'])->orderBy('last_name')->orderBy('first_name')->get();

        $tracks = $interns->values()->map(function (Student $s, int $i) {
            [$tone, $bar] = self::TONES[$i % count(self::TONES)];
            $started = $s->placements->where('status', 'active')->sortBy('start_date')->first()?->start_date;

            return [
                'id'         => $s->id,
                'name'       => $s->program?->name ?? 'OJT Intern',
                'intern'     => $s->full_name,
                'department' => $s->program?->department ?? '—',
                'started'    => $started?->format('M j, Y') ?? '—',
                'tone'       => $tone,
                'bar'        => $bar,
                'weeks'      => $s->weeklyTasks->map(fn (WeeklyTask $w) => $this->week($w))->values()->all(),
            ];
        })->all();

        return view('supervisor.assigntasks.index', [
            'tracks'       => $tracks,
            'totalHours'   => $interns->first()?->required_hours ?? 486,
            'hoursPerWeek' => self::HOURS_PER_WEEK,
        ]);
    }

    /**
     * Assign a task to one intern, or to several at once: the intern in the URL plus any ids in "also"
     * (the page sends every ticked intern, "Select all" ticks them all). Each intern is checked on their own:
     * one who would go over the required OJT hours is skipped and named in the answer, the others still get the task.
     */
    public function store(Request $request, Student $student)
    {
        $company = $this->company();
        abort_unless($student->company_id === $company->id, 403);

        $data = $request->validate([
            'title'     => ['required', 'string', 'max:160'],
            'body'      => ['nullable', 'string', 'max:600'],
            'weeks'     => ['required', 'integer', 'between:1,8'],
            'proofType' => ['required', 'in:file,file_only,link_only,none'],
            'fixed'     => ['nullable', 'boolean'],
            'also'      => ['nullable', 'array', 'max:200'],
            'also.*'    => ['integer'],
        ]);

        // Only interns of this company can be picked, whatever ids are sent
        $others = Student::where('company_id', $company->id)
            ->whereIn('id', $data['also'] ?? [])->where('id', '!=', $student->id)->get();
        $targets = collect([$student])->concat($others);

        $results = [];
        $skipped = [];
        foreach ($targets as $target) {
            $weeks = $this->assignTo($target, $data, $request->user()->id);
            if ($weeks === null) {
                $skipped[] = $target->full_name;
                continue;
            }
            $results[$target->id] = $weeks;
        }

        if (empty($results)) {
            return response()->json(['message' => $targets->count() > 1
                ? 'None of the chosen interns can take that many more weeks without going over the required OJT hours.'
                : 'That would go over the required OJT hours.'], 422);
        }

        return response()->json([
            'weeks'   => $results[$student->id] ?? [],   // kept for older callers
            'results' => $results,
            'skipped' => $skipped,
        ]);
    }

    /** Create the weeks for one intern; null when it would go over their required hours */
    private function assignTo(Student $student, array $data, int $by): ?array
    {
        $assigned = $student->weeklyTasks()->count() * self::HOURS_PER_WEEK;
        if ($assigned + $data['weeks'] * self::HOURS_PER_WEEK > $student->required_hours + self::HOURS_PER_WEEK - 1) {
            return null;
        }

        // The relation is already ordered by week_no ascending, so reorder to find the real last week
        $last   = $student->weeklyTasks()->reorder('week_no', 'desc')->first();
        $no     = (int) ($last?->week_no ?? 0);
        $starts = $last ? $last->starts_on->copy()->addWeek() : now()->startOfWeek();

        $created = [];
        for ($i = 0; $i < $data['weeks']; $i++) {
            $created[] = $this->week(WeeklyTask::create([
                'student_id'  => $student->id,
                'assigned_by' => $by,
                'week_no'     => ++$no,
                'title'       => $data['title'],
                'body'        => $data['body'] ?? null,
                'starts_on'   => $starts->copy(),
                'due_on'      => $starts->copy()->addDays(6),
                'is_fixed'    => (bool) ($data['fixed'] ?? false),
                'hours'       => self::HOURS_PER_WEEK,
                'status'      => 'upcoming',
                'proof_type'  => $data['proofType'] === 'file' ? 'file_or_link' : $data['proofType'],
            ]));
            $starts->addWeek();
        }

        return $created;
    }

    public function review(Request $request, WeeklyTask $task)
    {
        abort_unless($task->student->company_id === $this->company()->id, 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,revision'],
            'feedback' => ['nullable', 'string', 'max:500', 'required_if:decision,revision'],
        ]);

        if ($task->status !== 'submitted') {
            return response()->json(['message' => 'Only submitted work can be reviewed.'], 422);
        }

        $task->update([
            'status'      => $data['decision'],
            'feedback'    => $data['feedback'] ?? null,
            'approved_at' => $data['decision'] === 'approved' ? now() : null,
        ]);

        // Approved hours count toward the student's rendered hours; refresh the prediction too
        app(\App\Support\ProgressForecast::class)->refresh($task->student);

        return response()->json($this->week($task->fresh()));
    }

    /** Lock or unlock a week's due date. Locked weeks cannot be the subject of a due date request. */
    public function fixed(Request $request, WeeklyTask $task)
    {
        abort_unless($task->student->company_id === $this->company()->id, 403);

        $data  = $request->validate(['fixed' => ['nullable', 'boolean']]);
        $fixed = array_key_exists('fixed', $data) && $data['fixed'] !== null ? (bool) $data['fixed'] : ! $task->is_fixed;

        if ($task->status === 'approved') {
            return response()->json(['message' => 'This week is already approved, so its date no longer matters.'], 422);
        }

        $task->update(['is_fixed' => $fixed]);

        // Requests that were waiting on a date that is now locked get a clear answer instead of hanging
        if ($fixed) {
            $task->rescheduleRequests()->where('status', 'pending')->update([
                'status' => 'declined', 'response' => 'This week has a fixed deadline.',
                'decided_by' => $request->user()->id, 'decided_at' => now(),
            ]);
        }

        return response()->json($this->week($task->fresh()));
    }

    public function destroy(WeeklyTask $task)
    {
        abort_unless($task->student->company_id === $this->company()->id, 403);
        abort_unless(in_array($task->status, ['upcoming', 'in_progress'], true) && ! $task->submitted_at, 422);

        $task->delete();

        return response()->json(['ok' => true]);
    }

    private function week(WeeklyTask $w): array
    {
        return [
            'id'         => $w->id,
            'title'      => $w->title,
            'body'       => $w->body,
            'status'     => $w->display_status === 'upcoming' ? 'planned' : $w->display_status,
            'proof'      => $w->proof_label,
            'proofUrl'   => $w->proof_path ? \App\Support\Files::url('task', $w->id) : $w->proof_link,
            'proofType'  => $w->proof_type,
            'submitted'  => $w->submitted_at?->format('M j'),
            'size'       => null,
            'reviewNote' => $w->feedback,
            'fixed'      => (bool) $w->is_fixed,
        ];
    }
}
