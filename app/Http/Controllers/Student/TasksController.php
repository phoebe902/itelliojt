<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\TaskEntry;
use App\Models\TaskRescheduleRequest;
use App\Models\WeeklyTask;
use App\Support\TaskSuggestions;
use Illuminate\Http\Request;

class TasksController extends Controller
{
    use ResolvesStudent;

    public const HOURS_PER_WEEK = 40;

    public function index()
    {
        $student = $this->student()->load('program', 'company');
        $tasks   = $student->weeklyTasks()->with('assigner')->orderBy('week_no')->get();
        $user    = auth()->user();

        $intern = [
            'name'       => $user->fullName ?? trim($student->first_name . ' ' . $student->last_name),
            'track'      => $student->program?->name ?? 'OJT Intern',
            'department' => $user->department ?: ($student->program?->name ?? '—'),
            'supervisor' => $tasks->first()?->assigner?->fullName ?? 'Your supervisor',
            'company'    => $student->company?->name ?? 'Not yet placed',
            'started'    => $tasks->first()?->starts_on?->format('M j, Y') ?? '—',
        ];

        $weeks = $tasks->map(fn (WeeklyTask $w) => [
            'id'        => $w->id,
            'title'     => $w->title,
            'body'      => (string) $w->body,
            'range'     => $w->range,
            'status'    => $w->display_status,
            'proofType' => $w->proof_type,
            'proof'     => $w->proof_label,
            'submitted' => $w->submitted_at?->format('M j'),
            'feedback'  => $w->feedback,
        ])->values()->all();

        $h = app(\App\Support\ProgressForecast::class)->hours($student);
        $creditedHours = (int) round($h['verified']);
        $pendingHours  = (int) round($h['pending']);

        $totalHours   = $student->required_hours ?: 486;
        $hoursPerWeek = self::HOURS_PER_WEEK;

        $statusStyles = [
            'upcoming'    => ['label' => 'Upcoming',        'class' => 'bg-slate-100 text-slate-500'],
            'in_progress' => ['label' => 'In progress',     'class' => 'bg-blue-50 text-blue-600'],
            'submitted'   => ['label' => 'In review',       'class' => 'bg-amber-50 text-amber-600'],
            'revision'    => ['label' => 'Revision needed', 'class' => 'bg-rose-50 text-rose-600'],
            'approved'    => ['label' => 'Approved',        'class' => 'bg-emerald-50 text-emerald-600'],
        ];
        $filters = ['all' => 'All', 'todo' => 'To do', 'submitted' => 'In review', 'approved' => 'Approved'];

        $suggestions = app(TaskSuggestions::class)->for($student);
        $atRisk = $student->isAtRisk();

        return view('students.tasks.index', compact('intern', 'weeks', 'totalHours', 'hoursPerWeek', 'statusStyles', 'filters', 'creditedHours', 'pendingHours', 'suggestions', 'atRisk'));
    }

    /** Ask the company supervisor to move a week's due date. Only the supervisor can actually change it. */
    public function reschedule(Request $request, WeeklyTask $task)
    {
        $student = $this->student();
        abort_unless($task->student_id === $student->id, 403);

        if (! in_array($task->display_status, ['in_progress', 'revision', 'upcoming'], true)) {
            return back()->with('error', 'This week is already submitted, so its date cannot be moved.');
        }

        if ($task->is_fixed) {
            return back()->with('error', 'Your supervisor set a fixed deadline for this week, so it cannot be moved. Talk to them directly if something is in the way.');
        }

        $data = $request->validate([
            'proposed_due_on' => ['required', 'date', 'after_or_equal:today'],
            'reason'          => ['required', 'string', 'min:5', 'max:300'],
        ], ['reason.required' => 'Tell your supervisor briefly why you need more time.']);

        $proposed = \Illuminate\Support\Carbon::parse($data['proposed_due_on'])->startOfDay();

        if ($proposed->lte($task->due_on)) {
            return back()->with('error', 'Pick a date after the current due date (' . $task->due_on->format('M j') . ').');
        }
        if ($proposed->gt($task->due_on->copy()->addDays(21))) {
            return back()->with('error', 'You can ask for up to three weeks more. For a longer break, talk to your supervisor.');
        }
        if ($task->rescheduleRequests()->where('status', 'pending')->exists()) {
            return back()->with('error', 'You already asked to move this week. Your supervisor has not answered yet.');
        }

        TaskRescheduleRequest::create([
            'weekly_task_id' => $task->id, 'student_id' => $student->id,
            'current_due_on' => $task->due_on->toDateString(), 'proposed_due_on' => $proposed->toDateString(),
            'reason' => $data['reason'],
        ]);

        return back()->with('status', 'Request sent. Your supervisor decides, and the original date stays until they approve.');
    }

    public function submit(Request $request, WeeklyTask $task)
    {
        $student = $this->student();
        abort_unless($task->student_id === $student->id, 403);

        if (! in_array($task->display_status, ['in_progress', 'revision'], true)) {
            return response()->json(['message' => 'This week is not open for submission.'], 422);
        }

        $data = $request->validate([
            'file'      => ['nullable', 'file', 'max:51200', 'mimes:pdf,png,jpg,jpeg,gif,webp,mp4,mov,doc,docx,ppt,pptx,xls,xlsx,zip'],
            'link'      => ['nullable', 'url', 'max:500'],
            'note'      => ['nullable', 'string', 'max:2000'],
            'entries'   => ['nullable', 'array', 'max:7'],
            'entries.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $hasFile = $request->hasFile('file');
        $hasLink = ! empty($data['link']);

        $ok = match ($task->proof_type) {
            'none'      => true,
            'file_only' => $hasFile,
            'link_only' => $hasLink,
            default     => $hasFile || $hasLink,
        };
        if (! $ok) {
            return response()->json(['message' => 'Please attach the required proof.'], 422);
        }

        $path = $task->proof_path;
        if ($hasFile && $task->proof_type !== 'link_only') {
            $path = \App\Support\Files::store($request->file('file'), "task-proofs/{$student->id}");
        }

        $task->update([
            'proof_path'   => $path,
            'proof_link'   => $task->proof_type === 'file_only' ? null : ($data['link'] ?? $task->proof_link),
            'proof_note'   => $data['note'] ?? null,
            'status'       => 'submitted',
            'submitted_at' => now(),
            'feedback'     => null,
        ]);

        // Optional daily accomplishment lines (one per weekday, Monday first)
        if (! empty($data['entries'])) {
            $task->entries()->delete();
            foreach (array_values($data['entries']) as $i => $text) {
                if (trim((string) $text) === '') {
                    continue;
                }
                TaskEntry::create([
                    'weekly_task_id' => $task->id,
                    'entry_date'     => $task->starts_on->copy()->addDays($i),
                    'body'           => trim($text),
                    'hours'          => 8,
                ]);
            }
        }

        return response()->json([
            'proof'     => $task->proof_label,
            'submitted' => $task->submitted_at->format('M j'),
        ]);
    }
}
