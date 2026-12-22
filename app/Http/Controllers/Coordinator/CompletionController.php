<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Placement;
use App\Models\Student;
use App\Support\Clearance;
use Illuminate\Http\Request;

class CompletionController extends Controller
{
    public function index(Request $request)
    {
        $filter = in_array($request->query('show'), ['ready', 'pending', 'completed'], true) ? $request->query('show') : 'all';
        $q      = trim((string) $request->query('q'));

        $students = Student::with(['company', 'program'])
            ->search($q)
            ->orderBy('last_name')->orderBy('first_name')->get()
            ->map(function (Student $s) {
                $c = Clearance::check($s);

                return [
                    'student'   => $s,
                    'checks'    => collect($c)->except('ready')->all(),
                    'ready'     => $c['ready'],
                    'completed' => (bool) $s->completed_at,
                ];
            });

        $counts = [
            'all'       => $students->count(),
            'ready'     => $students->where('completed', false)->where('ready', true)->count(),
            'pending'   => $students->where('completed', false)->where('ready', false)->count(),
            'completed' => $students->where('completed', true)->count(),
        ];

        $rows = match ($filter) {
            'ready'     => $students->where('completed', false)->where('ready', true),
            'pending'   => $students->where('completed', false)->where('ready', false),
            'completed' => $students->where('completed', true),
            default     => $students,
        };

        return view('coordinator.completion.index', [
            'rows' => $rows->values(), 'counts' => $counts, 'filter' => $filter, 'q' => $q,
            'canManage' => $request->user()->role->value === 'coordinator',
        ]);
    }

    public function complete(Request $request, Student $student)
    {
        if ($student->completed_at) {
            return back()->with('error', "{$student->full_name} is already marked as completed.");
        }

        if (! Clearance::check($student)['ready']) {
            return back()->with('error', "{$student->full_name} has not met every completion requirement yet.");
        }

        $student->forceFill(['completed_at' => now(), 'completed_by' => $request->user()->id])->save();
        Placement::where('student_id', $student->id)->where('status', 'active')
            ->update(['status' => 'completed', 'end_date' => today()]);

        return back()->with('status', "{$student->full_name}'s OJT is now recorded as completed.");
    }

    public function reopen(Student $student)
    {
        $student->forceFill(['completed_at' => null, 'completed_by' => null])->save();

        return back()->with('status', "{$student->full_name}'s OJT record was reopened.");
    }
}
