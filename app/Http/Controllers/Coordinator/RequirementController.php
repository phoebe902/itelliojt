<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Support\RequirementSchedule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RequirementController extends Controller
{
    public function index()
    {
        $requirements    = Requirement::with('programs:id,code')->orderBy('sort_order')->orderBy('name')->get();
        $studentPrograms = Student::pluck('program_id', 'id');   // student id => program id

        $starts      = Placement::active()->pluck('start_date', 'student_id');   // student_id => start date
        $submissions = RequirementSubmission::select('requirement_id', 'student_id', 'period', 'status')->get()->groupBy('requirement_id');

        $rows = $requirements->map(function (Requirement $req) use ($studentPrograms, $starts, $submissions) {
            // Only the students whose program this requirement applies to count
            $applicable = $studentPrograms->filter(fn ($p) => $req->appliesToProgram($p ? (int) $p : null))->keys();
            $subs       = $submissions->get($req->id, collect())->whereIn('student_id', $applicable);

            if ($req->recurrence === 'none') {
                $expected = $applicable->count();
                $approved = $subs->where('status', 'approved')->count();
                $missing  = max(0, $expected - $subs->count());
            } else {
                // Only periods whose due date has arrived count as "expected"
                $expected = $approved = $missing = 0;
                $byStudent = $subs->groupBy('student_id');

                foreach ($starts as $studentId => $start) {
                    if (! $applicable->contains($studentId)) {
                        continue;
                    }

                    $mine = $byStudent->get($studentId, collect())->keyBy('period');

                    foreach (RequirementSchedule::periods($req, $start) as $period) {
                        $expected++;
                        $submission = $mine->get($period);

                        if (! $submission) {
                            $missing++;
                        } elseif ($submission->status === 'approved') {
                            $approved++;
                        }
                    }
                }
            }

            return [
                'requirement' => $req,
                'expected'    => $expected,
                'approved'    => $approved,
                'missing'     => $missing,
                'awaiting'    => $subs->where('status', 'submitted')->count(),
                'rejected'    => $subs->where('status', 'rejected')->count(),
            ];
        });

        $oneTime = $rows->filter(fn ($r) => $r['requirement']->recurrence === 'none' && $r['requirement']->is_required);

        // Per phase: overall % approved (drives the phase progress bar)
        $phaseStats = collect(Requirement::PHASES)->map(function ($label, $key) use ($rows) {
            $group    = $rows->filter(fn ($r) => $r['requirement']->phase === $key);
            $expected = $group->sum('expected');

            return $expected > 0 ? (int) round($group->sum('approved') / $expected * 100) : 0;
        });

        return view('coordinator.requirements.index', [
            'phaseStats'    => $phaseStats,
            'attention'     => $this->attention($requirements),
            'canManage'     => auth()->user()->role->value === 'coordinator',                                   // validate / record submissions
            'canDefine'     => auth()->user()->role->value === 'coordinator',   // add / edit / delete requirements (OJT coordinator only)
            'rows'          => $rows,
            'queue'         => RequirementSubmission::with(['student', 'requirement'])
                ->where('status', 'submitted')->orderBy('submitted_at')->take(8)->get(),
            'awaiting'      => RequirementSubmission::where('status', 'submitted')->count(),
            'overdue'       => $rows->filter(fn ($r) => $r['requirement']->recurrence !== 'none')->sum('missing'),
            'compliance'    => $oneTime->sum('expected') > 0
                ? (int) round($oneTime->sum('approved') / $oneTime->sum('expected') * 100)
                : 0,
            'programs'      => $this->collegePrograms()->get(['id', 'code', 'name']),
            'students'      => Student::orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'student_number']),
            'recurrenceMap' => $requirements->pluck('recurrence', 'id'),
            'phaseDeadlines' => Requirement::phaseDeadlines(),
        ]);
    }

    /**
     * Students with at least one one-time requirement that is not approved yet,
     * with the status of every one-time requirement per phase (for the slide-over).
     */
    private function attention($requirements): array
    {
        $oneTime = $requirements->where('recurrence', 'none');
        $subs    = RequirementSubmission::whereIn('requirement_id', $oneTime->pluck('id'))->get()->groupBy('student_id');

        return Student::with(['company', 'program'])->orderBy('last_name')->orderBy('first_name')->get()
            ->map(function (Student $student) use ($oneTime, $subs) {
                $mine   = $subs->get($student->id, collect())->keyBy('requirement_id');
                $phases = [];
                $listed = false;

                foreach (Requirement::PHASES as $key => $label) {
                    $items = $oneTime->where('phase', $key)->filter(fn (Requirement $r) => $r->appliesTo($student))->map(function (Requirement $req) use ($mine) {
                        $sub = $mine->get($req->id);

                        return [
                            'id'            => $req->id,
                            'title'         => $req->name,
                            'status'        => match ($sub?->status) {
                                'approved'  => 'approved',
                                'submitted' => 'review',
                                'rejected'  => 'rejected',
                                default     => 'missing',
                            },
                            'submission_id' => $sub?->id,
                        ];
                    })->values();

                    $pending = $items->contains(fn ($i) => $i['status'] !== 'approved');
                    $listed  = $listed || $pending;
                    $phases[$key] = ['listed' => $pending, 'items' => $items->all()];
                }

                return [
                    'id'       => $student->id,
                    'name'     => $student->full_name,
                    'initials' => $student->initials,
                    'tone'     => $student->risk_level->avatar(),
                    'program'  => $student->program?->code ?? '—',
                    'company'  => $student->company?->name ?? 'Unplaced',
                    'phases'   => $phases,
                    'listed'   => $listed,
                ];
            })->filter(fn ($s) => $s['listed'])->values()->all();
    }

    public function store(Request $request)
    {
        $data = $this->validatedDefinition($request);
        $data['sort_order'] = (int) Requirement::max('sort_order') + 1;

        $requirement = Requirement::create($data);
        $this->syncPrograms($requirement, $request, $data['recurrence']);

        return back()->with('status', 'Requirement added.');
    }

    public function update(Request $request, Requirement $requirement)
    {
        $data = $this->validatedDefinition($request);
        $requirement->update($data);
        $this->syncPrograms($requirement, $request, $data['recurrence']);

        return back()->with('status', 'Requirement updated.');
    }

    /** Deadline for everything in one phase (before / during / after); empty clears it */
    public function phaseDeadline(Request $request)
    {
        $data = $request->validate([
            'phase'  => ['required', Rule::in(array_keys(Requirement::PHASES))],
            'due_on' => ['nullable', 'date'],
        ]);

        \App\Models\Setting::set('requirement_deadline_' . $data['phase'], $data['due_on'] ?: null);

        $label = Requirement::PHASES[$data['phase']];

        return back()->with('status', $data['due_on']
            ? "Deadline for \"{$label}\" set to " . \Illuminate\Support\Carbon::parse($data['due_on'])->format('M j, Y') . '.'
            : "Deadline for \"{$label}\" cleared.");
    }

    public function destroy(Requirement $requirement)
    {
        $requirement->delete();   // its submissions are removed with it

        return back()->with('status', "\"{$requirement->name}\" was deleted.");
    }

    /** Coordinator records a submission on a student's behalf (PDOS attendance, HTE evaluation received, hard copies...) */
    public function record(Request $request)
    {
        $data = $request->validateWithBag('record', [
            'student_id'     => ['required', 'exists:students,id'],
            'requirement_id' => ['required', 'exists:requirements,id'],
            'period'         => ['nullable', 'string', 'max:10'],
            'status'         => ['required', Rule::in(['approved', 'submitted'])],
            'remarks'        => ['nullable', 'string', 'max:300'],
        ]);

        $requirement = Requirement::findOrFail($data['requirement_id']);
        $period      = $data['period'] ?? '';

        $valid = match ($requirement->recurrence) {
            'monthly' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1,
            'weekly'  => preg_match('/^\d{4}-W(0[1-9]|[1-4]\d|5[0-3])$/', $period) === 1,
            default   => $period === '',
        };

        if (! $valid) {
            throw ValidationException::withMessages(['period' => 'Choose the month or week this covers.'])->errorBag('record');
        }

        $approved = $data['status'] === 'approved';

        $submission = RequirementSubmission::updateOrCreate(
            ['requirement_id' => $requirement->id, 'student_id' => $data['student_id'], 'period' => $period],
            [
                'status'       => $data['status'],
                'submitted_at' => now(),
                'reviewed_at'  => $approved ? now() : null,
                'reviewed_by'  => $approved ? $request->user()->id : null,
                'remarks'      => $data['remarks'] ?? null,
            ],
        );

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'id' => $submission->id]);
        }

        return back()->with('status', 'Submission recorded.');
    }

    public function review(Request $request, RequirementSubmission $submission)
    {
        $data = $request->validate([
            'status'  => ['required', Rule::in(['approved', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:300', 'required_if:status,rejected'],
        ]);

        $submission->update($data + [
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', $data['status'] === 'approved' ? 'Submission approved.' : 'Submission sent back to the student.');
    }

    /** Programs the signed-in coordinator may pick: only those of their own college */
    private function collegePrograms()
    {
        $college = auth()->user()->college_id;

        return \App\Models\Program::where('is_active', true)
            ->when($college, fn ($q) => $q->where('college_id', $college))
            ->orderBy('name');
    }

    /** Limit the requirement to the chosen programs (none chosen = every program), each with an optional own deadline */
    private function syncPrograms(Requirement $requirement, Request $request, string $recurrence): void
    {
        $due     = (array) $request->input('program_due', []);
        $mine    = $this->collegePrograms()->pluck('id')->all();
        $chosen  = collect($request->input('programs', []))->map(fn ($id) => (int) $id)->intersect($mine);

        // Programs of other colleges that were already on this requirement are left alone
        $others = $requirement->programs()->whereNotIn('programs.id', $mine)->get()
            ->mapWithKeys(fn ($p) => [$p->id => ['due_on' => $p->pivot->due_on]])->all();

        $requirement->programs()->sync($others + $chosen->mapWithKeys(fn ($id) => [
            $id => ['due_on' => $recurrence === 'none' ? ($due[$id] ?? null) ?: null : null],
        ])->all());
    }

    private function validatedDefinition(Request $request): array
    {
        $data = $request->validateWithBag('requirement', [
            'name'        => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:600'],
            'phase'       => ['required', Rule::in(array_keys(Requirement::PHASES))],
            'type'        => ['required', Rule::in(array_keys(Requirement::TYPES))],
            'recurrence'  => ['required', Rule::in(array_keys(Requirement::RECURRENCES))],
            'due_on'      => ['nullable', 'date'],
            'programs'    => ['nullable', 'array'],
            'programs.*'  => ['integer', \Illuminate\Validation\Rule::in($this->collegePrograms()->pluck('id')->all())],
            'program_due' => ['nullable', 'array'],
            'program_due.*' => ['nullable', 'date'],
        ]);
        unset($data['programs'], $data['program_due']);

        $data['is_required'] = $request->boolean('is_required');

        // Monthly / weekly deadlines come from the schedule rules, not a typed date
        if ($data['recurrence'] !== 'none') {
            $data['due_on'] = null;
        }

        return $data;
    }
}