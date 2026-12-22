<?php

namespace App\Http\Controllers\Supervisor;

use App\Models\Company;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;

trait ResolvesCompany
{
    protected function company(): Company
    {
        $company = auth()->user()?->company;

        abort_unless($company, 403, 'Your account is not linked to a company yet. Please contact the OJT coordinator.');

        return $company;
    }

    /** The interns placed with this supervisor's company */
    protected function interns(): Builder
    {
        return Student::where('company_id', $this->company()->id);
    }

    protected function toneFor(Student $s): string
    {
        return $s->risk_level->avatar();
    }
}
