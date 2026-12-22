<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;

/** Faculty supervisors are assigned per partner company: an intern follows the supervisor of the company they are placed at */
class FacultyAssignment
{
    /** The active faculty supervisor of the student's college who handles the student's company, if any */
    public static function supervisorFor(Student $student): ?User
    {
        if (! $student->company_id) {
            return null;
        }

        $collegeId = $student->program_id ? Program::whereKey($student->program_id)->value('college_id') : null;

        return User::where('role', UserRole::FacultySupervisor->value)->where('status', 'active')
            ->when($collegeId, fn ($q) => $q->where('college_id', $collegeId))
            ->whereHas('companies', fn ($q) => $q->whereKey($student->company_id))
            ->orderBy('id')->first();
    }

    /** Called after a student is placed: the company's supervisor takes over (a student already followed by someone else keeps them when the company has none) */
    public static function sync(Student $student): void
    {
        $faculty = self::supervisorFor($student);

        if ($faculty && $student->faculty_id !== $faculty->id) {
            $student->update(['faculty_id' => $faculty->id]);
        }
    }
}
