<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\MonitoringReport;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Faculty supervisors record and submit their monitoring visits; coordinators and heads read them */
class MonitoringReportController extends Controller
{
    public function index(Request $request)
    {
        $user      = $request->user();
        $isFaculty = $user->role === UserRole::FacultySupervisor;

        $students = Student::query()
            ->when($isFaculty, fn ($q) => $q->where('faculty_id', $user->id))
            ->orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'student_number']);

        $standing = array_key_exists($request->query('standing'), MonitoringReport::STANDINGS) ? $request->query('standing') : null;

        $reports = MonitoringReport::with(['student', 'author'])
            ->when($isFaculty, fn ($q) => $q->where('author_id', $user->id))
            ->when($standing, fn ($q) => $q->where('standing', $standing))
            ->when($request->query('student'), fn ($q, $id) => $q->where('student_id', $id))
            ->latest('visit_date')->latest('id')->paginate(15)->withQueryString();

        return view('monitoring.index', [
            'reports'   => $reports,
            'students'  => $students,
            'standing'  => $standing,
            'studentId' => $request->query('student'),
            'canWrite'  => $isFaculty,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validateWithBag('report', [
            'student_id'      => ['required', Rule::exists('students', 'id')->where('faculty_id', $user->id)],
            'visit_date'      => ['required', 'date', 'before_or_equal:today'],
            'mode'            => ['required', Rule::in(array_keys(MonitoringReport::MODES))],
            'standing'        => ['required', Rule::in(array_keys(MonitoringReport::STANDINGS))],
            'findings'        => ['required', 'string', 'max:3000'],
            'recommendations' => ['nullable', 'string', 'max:3000'],
        ]);

        MonitoringReport::create($data + ['author_id' => $user->id]);

        return back()->with('status', 'Monitoring report submitted.');
    }

    public function destroy(Request $request, MonitoringReport $report)
    {
        $user = $request->user();
        abort_unless($report->author_id === $user->id || $user->role === UserRole::Administrator, 403);

        $report->delete();

        return back()->with('status', 'Report deleted.');
    }
}
