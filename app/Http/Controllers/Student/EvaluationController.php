<?php

namespace App\Http\Controllers\Student;

use App\Enums\EvaluationStatus;
use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Support\EvaluationCriteria;
use App\Support\EvaluationPdf;
use App\Support\Files;
use Illuminate\Support\Str;

/** An intern's read-only view of the evaluations their company supervisor has submitted about them */
class EvaluationController extends Controller
{
    use ResolvesStudent;

    public function index()
    {
        $student  = $this->student();
        $evaluations = Evaluation::where('student_id', $student->id)
            ->where('status', '!=', EvaluationStatus::Pending->value)   // drafts are not visible to the intern
            ->orderByDesc('submitted_on')->orderByDesc('id')
            ->get()
            ->map(function (Evaluation $e) {
                $ratings  = collect($e->ratings ?? []);
                $criteria = collect(EvaluationCriteria::all(EvaluationCriteria::formFor($e)))->pluck('label', 'key');   // the form it was filled in with

                // Configured criteria first, then any older rating keys that are no longer configured
                $rows = $criteria->filter(fn ($l, $k) => $ratings->has($k))
                    ->map(fn ($label, $k) => ['label' => $label, 'value' => (int) $ratings[$k]])
                    ->values()
                    ->merge($ratings->reject(fn ($v, $k) => $criteria->has($k))
                        ->map(fn ($v, $k) => ['label' => Str::headline($k), 'value' => (int) $v])->values());

                return [
                    'id'        => $e->id,
                    'term'      => Str::headline($e->term),
                    'evaluator' => $e->evaluator_name ?: 'Company supervisor',
                    'date'      => $e->submitted_on?->format('M j, Y'),
                    'score'     => $e->score !== null ? (float) $e->score : null,
                    'ratings'   => $rows->all(),
                    'comment'   => $e->comment,
                    'recommend' => EvaluationCriteria::HIRE_LABELS[$e->recommendation] ?? null,
                    'reviewed'  => $e->status === EvaluationStatus::Reviewed,
                    'signed'    => $e->isSigned(),
                    'signer'    => $e->signer_name,
                    'signedAt'  => $e->signed_at?->format('M j, Y g:i A'),
                    'pdfUrl'    => $e->isSigned() || EvaluationPdf::available() ? route('student.evaluations.pdf', $e) : null,
                ];
            });

        $company = $student->company;
        $myRating = $company ? \App\Models\CompanyRating::where(['company_id' => $company->id, 'student_id' => $student->id])->first() : null;

        return view('students.evaluations.index', compact('evaluations', 'company', 'myRating'));
    }

    /** The signed PDF when there is one, otherwise a plain copy; only for the intern's own evaluation */
    public function pdf(Evaluation $evaluation)
    {
        abort_unless($evaluation->student_id === $this->student()->id, 403);
        abort_if($evaluation->status === EvaluationStatus::Pending, 404, 'This evaluation has not been submitted yet.');

        if ($evaluation->isSigned()) {
            return redirect(Files::url('evaluation', $evaluation->id));
        }

        abort_unless(EvaluationPdf::available(), 503, 'PDF export is not installed yet. Run: composer require tecnickcom/tcpdf');

        return response(EvaluationPdf::make($evaluation), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . EvaluationPdf::filename($evaluation) . '"',
        ]);
    }
}
