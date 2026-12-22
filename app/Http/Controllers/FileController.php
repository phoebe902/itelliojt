<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Evaluation;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Support\Files;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function show(Request $request, string $kind, int $id)
    {
        [$path, $student] = match ($kind) {
            'requirement' => $this->resolve(RequirementSubmission::findOrFail($id), 'file_path'),
            'task'        => $this->resolve(WeeklyTask::findOrFail($id), 'proof_path'),
            'intent'      => $this->resolve(Application::findOrFail($id), 'intent_path'),
            'letter'      => $this->resolve(Application::findOrFail($id), 'letter_path'),
            'evaluation'  => $this->resolve(Evaluation::findOrFail($id), 'signed_pdf_path'),
            default       => abort(404),
        };

        abort_unless($path, 404);
        abort_unless($this->canView($request->user(), $kind, $student, $id), 403);

        $disk = Files::diskFor($path);
        abort_unless($disk, 404, 'That file is no longer available.');

        $full = Storage::disk($disk)->path($path);
        $mime = mime_content_type($full) ?: 'application/octet-stream';

        // PDFs and images open in the browser; everything else downloads
        return response()->file($full, [
            'Content-Type'           => $mime,
            'Content-Disposition'    => (str_starts_with($mime, 'image/') || $mime === 'application/pdf' ? 'inline' : 'attachment') . '; filename="' . basename($path) . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolve($model, string $column): array
    {
        return [$model->{$column}, Student::find($model->student_id)];
    }

    private function canView(User $user, string $kind, ?Student $student, int $id): bool
    {
        if (! $student) {
            return false;
        }

        return match ($user->role) {
            UserRole::Administrator, UserRole::Coordinator => true,
            // Interns see their own files, including their own signed evaluation
            UserRole::Student           => $user->student_number === $student->student_number,
            UserRole::FacultySupervisor => $student->faculty_id === $user->id,
            // Company supervisors see the work and applications of their own company's interns only
            UserRole::CompanySupervisor => $kind !== 'requirement' && (
                in_array($kind, ['task', 'evaluation'], true)
                    ? $student->company_id === $user->company_id
                    : Application::whereKey($id)->where('company_id', $user->company_id)->exists()
            ),
        };
    }
}
