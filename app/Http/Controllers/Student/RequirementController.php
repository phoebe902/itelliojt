<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Support\RequirementSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RequirementController extends Controller
{
    use ResolvesStudent;

    /** The "after OJT" requirements open once this share of the hours is rendered */
    private const UNLOCK_AT = 0.9;

    public function index()
    {
        $student = $this->student();
        $started = Placement::active()->where('student_id', $student->id)->value('start_date');
        $started = $started ? Carbon::parse($started) : null;

        $subs = RequirementSubmission::where('student_id', $student->id)->get()->groupBy('requirement_id');
        $unlocked = $student->required_hours > 0 && ($student->rendered_hours / $student->required_hours) >= self::UNLOCK_AT;

        $phases = [];
        foreach (Requirement::PHASES as $key => $label) {
            $items = Requirement::forProgram($student->program_id)->with('programs')->where('phase', $key)->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (Requirement $req) => $this->item($req, $subs->get($req->id, collect()), $started, $key === 'after' && ! $unlocked, $student))
                ->all();

            $phases[$key] = [
                'label'    => $label,
                'subtitle' => ['before' => 'Pre-deployment compliance', 'during' => 'Ongoing submissions', 'after' => 'Post-deployment completion'][$key],
                'items'    => $items,
            ];
        }

        $next = collect($phases)->flatMap(fn ($p) => $p['items'])->whereNotNull('due')
            ->whereIn('status', ['missing', 'revision'])->sortBy('due')->first();

        return view('students.requirements.index', ['phases' => $phases, 'next' => $next]);
    }

    public function store(Request $request, Requirement $requirement)
    {
        $student = $this->student();

        abort_unless($requirement->type === 'document', 403, 'This requirement is recorded by your coordinator.');
        abort_unless($requirement->appliesTo($student), 403, 'This requirement is not part of your program.');

        $data = $request->validate([
            'file'   => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'period' => ['nullable', 'string', 'max:10'],
        ], ['file.max' => 'The file must be 5 MB or smaller.', 'file.mimes' => 'Upload a PDF, JPG or PNG.']);

        if ($requirement->phase === 'after' && ($student->rendered_hours / max(1, $student->required_hours)) < self::UNLOCK_AT) {
            return back()->with('error', 'This requirement is not open yet.');
        }

        $period = $requirement->recurrence === 'none' ? '' : (string) ($data['period'] ?? '');
        $valid = match ($requirement->recurrence) {
            'monthly' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1,
            'weekly'  => preg_match('/^\d{4}-W(0[1-9]|[1-4]\d|5[0-3])$/', $period) === 1,
            default   => true,
        };
        abort_unless($valid, 422);

        $existing = RequirementSubmission::where(['requirement_id' => $requirement->id, 'student_id' => $student->id, 'period' => $period])->first();
        if ($existing?->status === 'approved') {
            return back()->with('error', 'That document is already approved.');
        }

        $path = \App\Support\Files::store($request->file('file'), "requirements/{$student->id}");

        RequirementSubmission::updateOrCreate(
            ['requirement_id' => $requirement->id, 'student_id' => $student->id, 'period' => $period],
            ['status' => 'submitted', 'file_path' => $path, 'submitted_at' => now(), 'reviewed_at' => null, 'reviewed_by' => null, 'remarks' => null],
        );

        return back()->with('status', "{$requirement->name} was uploaded and is waiting for review.");
    }

    private function item(Requirement $req, $mine, ?Carbon $started, bool $locked, $student): array
    {
        $period = '';
        $due    = $req->dueOnFor($student);
        $note   = '';

        if ($req->recurrence !== 'none') {
            // catch up on the oldest missing period first, otherwise the current one
            $done    = $mine->pluck('period');
            $missing = RequirementSchedule::missing($req, $started, $done);
            $period  = $missing[0] ?? ($req->recurrence === 'monthly' ? today()->format('Y-m') : today()->format('o-\WW'));
            $due     = RequirementSchedule::dueDate($req, $period);
            $note    = RequirementSchedule::label($req, $period) . ' · due ' . $due->format('M j');
            if (count($missing) > 1) {
                $note .= ' · ' . (count($missing) - 1) . ' earlier ' . (count($missing) === 2 ? 'period' : 'periods') . ' also missing';
            }
        } elseif ($due) {
            $note = 'Due ' . $due->format('M j, Y');
        }

        $sub = $mine->firstWhere('period', $period);

        $status = match (true) {
            $locked                       => 'locked',
            $sub?->status === 'approved'  => 'approved',
            $sub?->status === 'submitted' => 'review',
            $sub?->status === 'rejected'  => 'revision',
            default                       => 'missing',
        };

        $note = match ($status) {
            'locked'   => 'Opens at ' . (int) ceil($student->required_hours * self::UNLOCK_AT) . ' hours',
            'approved' => 'Approved' . ($sub->reviewed_at ? ' ' . $sub->reviewed_at->format('M j') : ''),
            'review'   => 'Submitted ' . ($sub->submitted_at?->format('M j') ?? ''),
            'revision' => $sub->remarks ?: 'Please re-upload.',
            default    => $req->type === 'document' ? ($note ?: 'Not submitted yet') : ($req->type === 'received' ? 'Received from the company by your coordinator' : 'Confirmed by your coordinator'),
        };

        return [
            'id'        => $req->id,
            'title'     => $req->name,
            'desc'      => $req->description,
            'status'    => $status,
            'note'      => $note,
            'period'    => $period,
            'due'       => in_array($status, ['missing', 'revision'], true) ? $due : null,
            'canUpload' => $req->type === 'document' && in_array($status, ['missing', 'revision'], true),
            'file'      => $sub?->file_path ? \App\Support\Files::url('requirement', $sub->id) : null,
        ];
    }
}
