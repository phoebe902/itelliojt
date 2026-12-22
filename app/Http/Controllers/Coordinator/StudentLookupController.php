<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Type-ahead behind the student pickers (placements, record a requirement).
 * Returns at most 15 matches, so the pages never have to ship every student to the browser.
 */
class StudentLookupController extends Controller
{
    private const LIMIT = 15;

    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $students = Student::query()->with('company:id,name')
            ->when($q !== '', fn ($query) => $query->search($q))
            ->when($request->boolean('unplaced'), fn ($query) => $query->whereNull('company_id'))
            ->orderBy('last_name')->orderBy('first_name')
            ->limit(self::LIMIT)
            ->get(['id', 'first_name', 'last_name', 'student_number', 'company_id']);

        return response()->json($students->map(fn (Student $s) => [
            'id'    => $s->id,
            'label' => "{$s->last_name}, {$s->first_name}",
            'note'  => $s->student_number . ($s->company ? ' · now at ' . $s->company->name : ' · unplaced'),
        ])->values());
    }
}
