<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Support\EvaluationPdf;
use App\Support\Files;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Setting;

class EvaluationController extends Controller
{
    public function index(Request $request)
    {
        $term = (string) $request->query('term', Setting::get('current_term', 'midterm'));
        $showAll = $request->boolean('all');

        $base = Evaluation::term($term);

        $total     = (clone $base)->count();
        $submitted = (clone $base)->submitted()->count();

        $stats = [
            'awaiting'    => (clone $base)->awaitingReview()->count(),
            'dueSoon'     => (clone $base)->pending()->whereBetween('due_on', [today(), today()->addDays(7)])->count(),
            'submitted'   => $submitted,
            'pending'     => (clone $base)->pending()->where('due_on', '>=', today())->count(),
            'overdue'     => (clone $base)->pending()->where('due_on', '<', today())->count(),
            'total'       => $total,
            'percent'     => $total > 0 ? (int) round($submitted / $total * 100) : 0,
        ];

        $nextDeadline = (clone $base)->pending()->where('due_on', '>=', today())->min('due_on');

        $queue = Evaluation::term($term)
            ->submitted()
            ->with('student.company')
            ->orderByDesc('submitted_on')
            ->orderByDesc('id');

        return view('evaluations.index', [
            'term'         => $term,
            'showAll'      => $showAll,
            'stats'        => $stats,
            'nextDeadline' => $nextDeadline ? Carbon::parse($nextDeadline) : null,
            'evaluations'  => $showAll ? $queue->paginate(10)->withQueryString() : $queue->take(5)->get(),
        ]);
    }

    public function remind(Request $request)
    {
        $count = Evaluation::term((string) $request->input('term', 'midterm'))->pending()->count();

        // TODO: send a reminder notification/email to each evaluator with a pending evaluation

        return back()->with('status', "{$count} pending evaluations are ready for reminders. Email sending isn't connected yet.");
    }

    /** Staff copy of an evaluation: the signed PDF when there is one, otherwise a plain export */
    public function pdf(Request $request, Evaluation $evaluation)
    {
        $evaluation->load('student');
        $user = $request->user();

        abort_if($user->role === UserRole::FacultySupervisor && $evaluation->student->faculty_id !== $user->id, 403);

        if ($evaluation->isSigned()) {
            return redirect(Files::url('evaluation', $evaluation->id));
        }

        abort_if($evaluation->status === \App\Enums\EvaluationStatus::Pending, 404, 'This evaluation has not been submitted yet.');

        if (! EvaluationPdf::available()) {
            abort(503, 'PDF export is not installed yet. Run: composer require tecnickcom/tcpdf');
        }

        return response(EvaluationPdf::make($evaluation), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . EvaluationPdf::filename($evaluation) . '"',
        ]);
    }
}
