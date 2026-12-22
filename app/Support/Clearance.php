<?php

namespace App\Support;

use App\Enums\EvaluationStatus;
use App\Models\Evaluation;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;

/** The checks that must pass before a student's OJT can be recorded as completed */
class Clearance
{
    /**
     * @return array{hours: array, requirements: array, evaluation: array, ready: bool}
     */
    public static function check(Student $student): array
    {
        $required = max(0, (int) $student->required_hours);
        $rendered = (int) $student->rendered_hours;

        $reqs     = Requirement::forProgram($student->program_id)->where('is_required', true)->get(['id', 'name']);
        $approved = RequirementSubmission::where('student_id', $student->id)->where('status', 'approved')
            ->pluck('requirement_id')->unique();
        $missing  = $reqs->reject(fn ($r) => $approved->contains($r->id))->pluck('name')->values()->all();

        $evaluation = Evaluation::where('student_id', $student->id)
            ->where('status', '!=', EvaluationStatus::Pending->value)->exists();

        $checks = [
            'hours' => [
                'ok'     => $required > 0 && $rendered >= $required,
                'label'  => 'Required hours',
                'detail' => "{$rendered} of {$required} hours",
            ],
            'requirements' => [
                'ok'     => $missing === [],
                'label'  => 'Requirements',
                'detail' => $missing === [] ? 'All approved' : count($missing) . ' missing: ' . collect($missing)->take(2)->implode(', ') . (count($missing) > 2 ? '…' : ''),
            ],
            'evaluation' => [
                'ok'     => $evaluation,
                'label'  => 'Evaluation',
                'detail' => $evaluation ? 'Submitted' : 'Not yet submitted',
            ],
        ];

        $checks['ready'] = collect($checks)->every(fn ($c) => $c['ok']);

        return $checks;
    }

    /**
     * Plain-language list of what is still outstanding, for attention notices.
     *
     * @return list<array{label: string, detail: string}>
     */
    public static function issues(Student $student): array
    {
        $required = max(0, (int) $student->required_hours);
        $rendered = (int) $student->rendered_hours;
        $issues   = [];

        if ($required <= 0) {
            $issues[] = ['label' => 'Required hours', 'detail' => 'No required hours are set for this student.'];
        } elseif ($rendered < $required) {
            $issues[] = ['label' => 'Incomplete OJT hours', 'detail' => "{$rendered} of {$required} hours rendered (" . ($required - $rendered) . ' remaining).'];
        }

        $approved = RequirementSubmission::where('student_id', $student->id)->where('status', 'approved')
            ->pluck('requirement_id')->unique();
        $missing  = Requirement::forProgram($student->program_id)->where('is_required', true)->get(['id', 'name'])
            ->reject(fn ($r) => $approved->contains($r->id))->pluck('name')->values()->all();

        if ($missing !== []) {
            $issues[] = ['label' => 'Missing requirements', 'detail' => count($missing) . ' not yet approved: ' . implode(', ', $missing) . '.'];
        }

        $hasEvaluation = Evaluation::where('student_id', $student->id)
            ->where('status', '!=', EvaluationStatus::Pending->value)->exists();
        if (! $hasEvaluation) {
            $issues[] = ['label' => 'Evaluation', 'detail' => 'The supervisor evaluation has not been submitted yet.'];
        }

        return $issues;
    }
}
