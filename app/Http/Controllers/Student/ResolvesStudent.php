<?php

namespace App\Http\Controllers\Student;

use App\Models\Student;

trait ResolvesStudent
{
    /** The student record that belongs to the signed-in intern account */
    protected function student(): Student
    {
        $student = auth()->user()?->student;

        abort_unless($student, 403, 'Your account is not linked to a student record yet. Please contact your OJT coordinator.');

        return $student;
    }
}
