<?php

namespace App\Models\Scopes;

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * A coordinator assigned to a college only ever sees that college's students
 * (and the records that belong to those students). Everyone else, and console jobs, are unaffected.
 *
 * $column is null on the Student model itself, or the student_id column on a student-owned model.
 */
class CollegeScope implements Scope
{
    public function __construct(private ?string $column = null, private bool $keepUnowned = false) {}

    public static function collegeOf(): ?int
    {
        $user = Auth::user();

        if (! $user || ! $user->role === UserRole::Coordinator) {
            return null;
        }

        return $user->college_id ?: null;
    }

    public function apply(Builder $builder, Model $model): void
    {
        $college = self::collegeOf();

        if (! $college) {
            return;
        }

        $programs = Program::query()->where('college_id', $college)->select('id');

        if ($this->column === null) {
            $builder->whereIn($model->qualifyColumn('program_id'), $programs);

            return;
        }

        $col = $model->qualifyColumn($this->column);

        $builder->where(function ($q) use ($col) {
            $q->whereIn($col, Student::query()->select('id'));

            if ($this->keepUnowned) {
                $q->orWhereNull($col);
            }
        });
    }
}
