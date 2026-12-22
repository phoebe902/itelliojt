<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Placement;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlacementController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['active', 'completed', 'cancelled'], true)
            ? $request->query('status')
            : 'active';

        $placements = Placement::with(['student.program', 'company'])
            ->where('status', $status)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Outstanding completion items per active placement, for the "Complete" attention notice
        $attention = [];
        if ($status === 'active') {
            foreach ($placements as $placement) {
                $attention[$placement->id] = \App\Support\Clearance::issues($placement->student);
            }
        }

        $companies = $this->availableCompanies($request)->withCount('students')->orderBy('name')->get();

        return view('coordinator.placements.index', [
            'placements' => $placements,
            'status'     => $status,
            'attention'  => $attention,
            'counts'     => Placement::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'stats'      => [
                'students' => Student::count(),
                'placed'   => Student::whereNotNull('company_id')->count(),
                'unplaced' => Student::whereNull('company_id')->count(),
                'open'     => max(0, $companies->sum('capacity') - $companies->sum('students_count')),
            ],
            'companies'  => $companies,
            'students'   => Student::with('company')->orderBy('last_name')->orderBy('first_name')->get(),
        ]);
    }

    /** Active companies a coordinator may place interns at: their college's partners (everyone else sees all) */
    private function availableCompanies(Request $request)
    {
        $college = $request->user()->college_id;

        return Company::where('is_active', true)
            ->when($college, fn ($q) => $q->whereHas('colleges', fn ($c) => $c->where('colleges.id', $college)));
    }

    public function store(Request $request)
    {
        $data = $request->validateWithBag('place', [
            'student_id' => ['required', 'exists:students,id'],
            'company_id' => ['required', 'exists:companies,id'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['nullable', 'date', 'after:start_date'],
            'notes'      => ['nullable', 'string', 'max:500'],
        ]);

        $student = Student::findOrFail($data['student_id']);
        $company = $this->availableCompanies($request)->find($data['company_id']);

        if (! $company) {
            throw ValidationException::withMessages([
                'company_id' => 'That company is not a partner of your college. Add it under College companies first.',
            ])->errorBag('place');
        }

        if ($student->company_id === $company->id) {
            throw ValidationException::withMessages([
                'company_id' => "{$student->full_name} is already placed at {$company->name}.",
            ])->errorBag('place');
        }

        if ($company->students()->count() >= $company->capacity) {
            throw ValidationException::withMessages([
                'company_id' => "{$company->name} has no open slots.",
            ])->errorBag('place');
        }

        DB::transaction(function () use ($data, $student) {
            // Moving a student closes their current placement
            Placement::where('student_id', $student->id)->where('status', 'active')
                ->update(['status' => 'cancelled', 'end_date' => today()]);

            Placement::create($data + ['status' => 'active', 'awaiting_start' => true]);

            $student->update(['company_id' => $data['company_id']]);
            \App\Support\FacultyAssignment::sync($student->refresh());
        });

        return back()->with('status', "{$student->full_name} is now placed at {$company->name}.");
    }

    public function update(Request $request, Placement $placement)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'cancelled'])],
        ]);

        if ($placement->status !== 'active') {
            return back()->with('error', 'This placement has already ended.');
        }

        // Completing with outstanding items is allowed, but only when the coordinator has acknowledged them
        $issues = $data['status'] === 'completed' ? \App\Support\Clearance::issues($placement->student) : [];
        if ($issues !== [] && ! $request->boolean('acknowledged')) {
            return back()->with('error', "{$placement->student->full_name} still has outstanding items. Review the attention notice before completing.");
        }

        DB::transaction(function () use ($placement, $data) {
            $placement->update(['status' => $data['status'], 'end_date' => today()]);

            // Free the company's slot
            Student::where('id', $placement->student_id)
                ->where('company_id', $placement->company_id)
                ->update(['company_id' => null]);
        });

        if ($issues !== []) {
            \App\Support\Audit::record('placement', 'complete.override', "Completed the placement of {$placement->student->full_name} with outstanding items ignored: " . collect($issues)->pluck('label')->implode(', '), $request->user(), $request, $placement, ['issues' => $issues]);
        }

        return back()->with('status', $data['status'] === 'completed' ? 'Placement marked as completed.' : 'Placement cancelled.');
    }
}