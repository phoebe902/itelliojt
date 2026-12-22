<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicationController extends Controller
{
    use ResolvesCompany;

    public function index()
    {
        $company = $this->company();

        $apps   = Application::with('student.program')->where('company_id', $company->id)->latest()->get();
        $emails = User::whereIn('student_number', $apps->pluck('student.student_number'))->pluck('email', 'student_number');

        $rows = $apps->map(function (Application $a) use ($emails) {
            $s     = $a->student;
            $files = collect([
                ['label' => 'Letter of intent',   'path' => $a->intent_path, 'kind' => 'intent'],
                ['label' => 'Application letter', 'path' => $a->letter_path, 'kind' => 'letter'],
            ])->filter(fn ($f) => $f['path'])->map(fn ($f) => [
                'label' => $f['label'], 'name' => basename($f['path']), 'url' => \App\Support\Files::url($f['kind'], $a->id),
            ])->values()->all();

            return [
                'id'        => $a->id,
                'initials'  => $s->initials,
                'tone'      => $this->toneFor($s),
                'name'      => $s->full_name,
                'program'   => $s->program?->name ?? '—',
                'year'      => $s->student_number,
                'submitted' => $a->created_at->isToday() ? 'Today, ' . $a->created_at->format('g:i A') : $a->created_at->format('M j, g:i A'),
                'email'     => $emails[$s->student_number] ?? '—',
                'phone'     => 'Not provided',
                'files'     => $files,
                'message'   => $a->message ?: 'No message provided.',
                'skills'    => [],
                'status'    => $a->status,
            ];
        })->all();

        return view('supervisor.applications.index', [
            'applications' => $rows,
            'totalSlots'   => $company->capacity,
            'filledSlots'  => $company->students()->count(),
        ]);
    }

    public function decide(Request $request, Application $application)
    {
        abort_unless($application->company_id === $this->company()->id, 403);

        $data = $request->validate(['status' => ['required', 'in:approved,declined']]);

        if ($application->status !== 'pending') {
            return response()->json(['message' => 'This application was already decided.'], 422);
        }

        $company = $this->company();

        if ($data['status'] === 'approved' && $company->students()->count() >= $company->capacity) {
            return response()->json(['message' => 'No open slots left at your company.'], 422);
        }

        DB::transaction(function () use ($application, $data, $request, $company) {
            $application->update(['status' => $data['status'], 'decided_by' => $request->user()->id, 'decided_at' => now()]);

            if ($data['status'] === 'approved') {
                $student = $application->student;
                Placement::where('student_id', $student->id)->where('status', 'active')->update(['status' => 'cancelled', 'end_date' => today()]);
                Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'start_date' => today(), 'status' => 'active', 'awaiting_start' => true]);
                $student->update(['company_id' => $company->id]);
                \App\Support\FacultyAssignment::sync($student->refresh());
            }
        });

        return response()->json(['status' => $application->status, 'filled' => $company->students()->count()]);
    }
}
