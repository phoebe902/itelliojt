<?php

namespace App\Http\Controllers\Supervisor;

use App\Enums\EvaluationStatus;
use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Student;
use App\Support\EvaluationCriteria;
use App\Support\EvaluationPdf;
use App\Support\Files;
use App\Support\Pnpki;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EvaluationController extends Controller
{
    use ResolvesCompany;

    public const TERM = 'midterm';

    public function index()
    {
        $interns = $this->interns()->with('program')->orderBy('last_name')->orderBy('first_name')->get();
        $evals   = Evaluation::where('term', self::TERM)->whereIn('student_id', $interns->pluck('id'))->get()->keyBy('student_id');

        $current = EvaluationCriteria::form();

        $rows = $interns->map(function (Student $s) use ($evals, $current) {
            $e       = $evals->get($s->id);
            $ratings = $e?->ratings ?? [];
            $d       = $e?->details ?? [];
            $done    = $e && $e->status !== EvaluationStatus::Pending;

            return [
                'id'        => $s->id,
                // a submitted evaluation keeps the form it was filled in with; everything else uses today's form
                'sections'  => $done ? EvaluationCriteria::formFor($e) : $current,
                'name'      => $s->full_name,
                'initials'  => $s->initials,
                'tone'      => $this->toneFor($s),
                'program'   => $s->program?->code ?? '—',
                'hours'     => (int) $s->rendered_hours,
                'requiredHours' => (int) $s->required_hours,
                'hoursLeft' => max(0, (int) $s->required_hours - (int) $s->rendered_hours),
                // opens only once the intern has completed the required OJT hours (a submitted evaluation stays readable)
                'locked'    => ! $done && ! $s->hasCompletedHours(),
                'status'    => $done ? 'submitted' : (count($ratings) || $d ? 'draft' : 'pending'),
                'studentNo' => $s->student_number,
                'ratings'   => (object) $ratings,
                'outcomes'  => (object) ($d['outcomes'] ?? []),
                'periods'   => (object) ($d['periods'] ?? []),
                'comments'  => (object) ($d['comments'] ?? []),
                'suitability' => $d['suitability'] ?? '',
                'recommend' => $e?->recommendation ?? '',
                'signed'    => (bool) $e?->isSigned(),
                'signer'    => $e?->signer_name,
                'signedAt'  => $e?->signed_at?->format('M j, Y g:i A'),
                'signedUrl' => $e?->isSigned() ? Files::url('evaluation', $e->id) : null,
                'pdfUrl'    => route('supervisor.evaluations.pdf', $s),
                'profileUrl' => route('supervisor.interns.show', $s->id),
            ];
        })->all();

        return view('supervisor.evaluations.index', [
            'interns'  => $rows,
            'sections' => EvaluationCriteria::form(),
            'company'  => $this->company(),
        ]);
    }

    public function save(Request $request, Student $student)
    {
        abort_unless($student->company_id === $this->company()->id, 403);
        $this->ensureOpen($student);

        $form     = EvaluationCriteria::form();
        $keys     = EvaluationCriteria::keys($form);
        $sections = EvaluationCriteria::sectionKeys($form);
        $data = $request->validate([
            'ratings'       => ['nullable', 'array'],
            'ratings.*'     => ['nullable', 'integer', 'between:1,5'],
            'outcomes'      => ['nullable', 'array'],
            'outcomes.*'    => ['nullable', 'in:' . implode(',', array_keys(EvaluationCriteria::OUTCOMES))],
            'periods'       => ['nullable', 'array'],
            'periods.*'     => ['nullable', 'string', 'max:40'],
            'comments'      => ['nullable', 'array'],
            'comments.*'    => ['nullable', 'string', 'max:1000'],
            'suitability'   => ['nullable', 'in:' . implode(',', array_keys(EvaluationCriteria::SUITABILITY))],
            'recommend'     => ['nullable', 'in:' . implode(',', array_keys(EvaluationCriteria::HIRE))],
            'submit'        => ['boolean'],
        ]);

        $outcomes = collect($data['outcomes'] ?? [])->only($keys)->filter()->all();
        // A row marked N/A is not rated
        $ratings  = collect($data['ratings'] ?? [])->only($keys)->filter()
            ->reject(fn ($v, $k) => ($outcomes[$k] ?? null) === 'na')->map(fn ($v) => (int) $v)->all();
        $periods  = collect($data['periods'] ?? [])->only($keys)->map(fn ($v) => trim((string) $v))->filter()->all();
        $comments = collect($data['comments'] ?? [])->only($sections)->map(fn ($v) => trim((string) $v))->filter()->all();
        $submit   = (bool) ($data['submit'] ?? false);

        $existing = Evaluation::where(['student_id' => $student->id, 'term' => self::TERM])->first();
        if ($existing && $existing->status !== EvaluationStatus::Pending) {
            return response()->json(['message' => 'This evaluation was already submitted.'], 422);
        }

        if ($submit) {
            $missing = collect($keys)->contains(fn ($k) => empty($outcomes[$k]) || (($outcomes[$k] ?? null) !== 'na' && empty($ratings[$k])));
            if ($missing || empty($data['suitability']) || empty($data['recommend'])) {
                return response()->json(['message' => 'Give every row an outcome and rating (or N/A), then answer the suitability and hiring questions.'], 422);
            }
        }

        $commentText = collect($comments)->map(fn ($v, $k) => EvaluationCriteria::sectionLabel($k, $form) . ': ' . $v)->implode("\n\n");

        $evaluation = Evaluation::updateOrCreate(
            ['student_id' => $student->id, 'term' => self::TERM],
            [
                'evaluator_name' => $request->user()->full_name,
                'ratings'        => $ratings,
                // the form is copied onto the evaluation so a later change to the form never rewrites it
                'details'        => ['outcomes' => $outcomes, 'periods' => $periods, 'comments' => $comments, 'suitability' => $data['suitability'] ?? null, 'form' => $form],
                'comment'        => $commentText ?: null,
                'recommendation' => $data['recommend'] ?? null,
                'score'          => EvaluationCriteria::score($ratings, $form),
                'status'         => $submit ? EvaluationStatus::Submitted->value : EvaluationStatus::Pending->value,
                'submitted_on'   => $submit ? today() : null,
            ],
        );

        return response()->json(['status' => $submit ? 'submitted' : 'draft', 'score' => $evaluation->score]);
    }

    /** The evaluation is not open until the intern has completed the required OJT hours */
    private function ensureOpen(Student $student): void
    {
        if (! $student->hasCompletedHours()) {
            $left = max(0, (int) $student->required_hours - (int) $student->rendered_hours);
            abort(response()->json(['message' => "{$student->full_name} has not completed the required hours yet ({$left} to go). The evaluation opens once they do."], 422));
        }
    }

    /** Download the evaluation as a plain, unsigned PDF */
    public function pdf(Student $student)
    {
        abort_unless($student->company_id === $this->company()->id, 403);

        $evaluation = Evaluation::where(['student_id' => $student->id, 'term' => self::TERM])->first();
        abort_unless($evaluation, 404, 'Save the evaluation first, then export it.');

        if (! EvaluationPdf::available()) {
            abort(503, 'PDF export is not installed yet. Run: composer require tecnickcom/tcpdf');
        }

        return response(EvaluationPdf::make($evaluation), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . EvaluationPdf::filename($evaluation) . '"',
        ]);
    }

    /** Sign a submitted evaluation with the supervisor's PNPKI certificate (.p12 / .pfx) and keep the signed PDF */
    public function sign(Request $request, Student $student)
    {
        abort_unless($student->company_id === $this->company()->id, 403);
        $this->ensureOpen($student);

        $request->validate([
            'certificate' => ['required', 'file', 'max:' . config('pnpki.max_kb')],
            'password'    => ['required', 'string', 'max:255'],
            'confirm'     => ['accepted'],
        ], [
            'certificate.required' => 'Choose your PNPKI certificate file (.p12 or .pfx).',
            'password.required'    => 'Enter the certificate password.',
            'confirm.accepted'     => 'Tick the box to confirm you are signing this evaluation.',
        ]);

        if (! in_array(strtolower($request->file('certificate')->getClientOriginalExtension()), ['p12', 'pfx'], true)) {
            return response()->json(['message' => 'The certificate must be a .p12 or .pfx file.'], 422);
        }

        if (! EvaluationPdf::available()) {
            return response()->json(['message' => 'PDF signing is not installed yet. Run: composer require tecnickcom/tcpdf'], 503);
        }

        $evaluation = Evaluation::where(['student_id' => $student->id, 'term' => self::TERM])->first();
        if (! $evaluation || $evaluation->status === EvaluationStatus::Pending) {
            return response()->json(['message' => 'Submit the evaluation before signing it.'], 422);
        }
        if ($evaluation->isSigned()) {
            return response()->json(['message' => 'This evaluation is already signed.'], 422);
        }

        try {
            $signer = Pnpki::read((string) file_get_contents($request->file('certificate')->getRealPath()), (string) $request->input('password'));
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        try {
            $pdf = EvaluationPdf::make($evaluation, $signer);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The PDF could not be signed with that certificate.'], 500);
        }

        $path = "evaluations/{$student->id}/" . EvaluationPdf::filename($evaluation, true);
        Storage::disk(Files::DISK)->put($path, $pdf);

        $evaluation->update([
            'signed_pdf_path'   => $path,
            'signed_at'         => now(),
            'signed_by'         => $request->user()->id,
            'signer_name'       => $signer['name'],
            'signer_serial'     => $signer['serial'],
            'signer_issuer'     => $signer['issuer'],
            'signed_pdf_sha256' => hash('sha256', $pdf),
        ]);

        return response()->json([
            'signed'    => true,
            'signer'    => $signer['name'],
            'signedAt'  => $evaluation->signed_at->format('M j, Y g:i A'),
            'signedUrl' => Files::url('evaluation', $evaluation->id),
        ]);
    }
}
