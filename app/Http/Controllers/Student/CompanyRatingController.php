<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CompanyRating;
use Illuminate\Http\Request;

/** An intern rates the company that hosts them: 1 to 5 stars and an optional comment, editable later */
class CompanyRatingController extends Controller
{
    use ResolvesStudent;

    public function store(Request $request)
    {
        $student = $this->student();
        abort_unless($student->company_id, 403, 'You can rate a company once you have been placed in one.');

        $data = $request->validate([
            'score'   => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], ['score.required' => 'Pick a rating from 1 to 5 stars.']);

        CompanyRating::updateOrCreate(
            ['company_id' => $student->company_id, 'student_id' => $student->id],
            ['score' => $data['score'], 'comment' => $data['comment'] ?: null],
        );

        return back()->with('status', 'Thanks, your rating was saved.');
    }
}
