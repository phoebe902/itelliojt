<?php

namespace App\Http\Controllers\Coordinator;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** A coordinator manages the faculty supervisors of their own college: approval and which partner companies (and so which interns) each follows */
class FacultyManagementController extends Controller
{
    private function college(Request $request): College
    {
        $college = $request->user()->college;

        abort_unless($college, 403, 'Your account is not assigned to a college yet. Ask the administrator to assign one.');

        return $college;
    }

    /** Faculty supervisors who signed up under this college, or who handle one of its programs */
    private function facultyQuery(College $college)
    {
        return User::where('role', UserRole::FacultySupervisor->value)->where(function ($q) use ($college) {
            $q->where('department', $college->name)
                ->orWhere('college_id', $college->id)
                ->orWhereHas('programs', fn ($p) => $p->where('programs.college_id', $college->id));
        });
    }

    private function own(Request $request, User $user): College
    {
        $college = $this->college($request);
        abort_unless($this->facultyQuery($college)->whereKey($user->id)->exists(), 404);

        return $college;
    }

    public function index(Request $request)
    {
        $college   = $this->college($request);
        $companies = $college->companies()->orderBy('name')->get(['companies.id', 'companies.name']);

        $faculty = $this->facultyQuery($college)->with('companies:id')->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->orderBy('last_name')->get();

        $students  = Student::with('program:id,code', 'company:id,name')->orderBy('last_name')->orderBy('first_name')->get();
        $byFaculty = $students->whereNotNull('faculty_id')->groupBy('faculty_id');

        // company id => the faculty supervisor who follows it (one per company within a college)
        $owner = [];
        foreach ($faculty as $f) {
            foreach ($f->companies as $c) {
                $owner[$c->id] ??= $f->full_name;
            }
        }

        $faculty->each(function (User $f) use ($students, $byFaculty) {
            $f->company_ids = $f->companies->pluck('id')->all();
            $f->assigned    = $byFaculty->get($f->id, collect());
            $f->available   = $students->whereNull('faculty_id')->whereIn('company_id', $f->companies->pluck('id'))->values();
        });

        return view('coordinator.college.faculty', [
            'college'    => $college,
            'companies'  => $companies,
            'owner'      => $owner,
            'faculty'    => $faculty,
            'unassigned' => $students->whereNull('faculty_id')->whereNotNull('company_id')->count(),
        ]);
    }

    /** Approve a pending sign-up, or suspend / reactivate an account */
    public function status(Request $request, User $user)
    {
        $this->own($request, $user);
        $data = $request->validate(['status' => ['required', 'in:active,suspended']]);

        $user->update(['status' => $data['status']]);

        return back()->with('status', match (true) {
            $data['status'] === 'suspended' => "{$user->full_name} was suspended.",
            default                         => "{$user->full_name} can now sign in.",
        });
    }

    /**
     * Set which partner companies a supervisor follows. The interns placed there become theirs;
     * a company belongs to one supervisor per college, so ticking it takes it from a colleague.
     */
    public function companies(Request $request, User $user)
    {
        $college = $this->own($request, $user);
        $data    = $request->validate(['company_ids' => ['nullable', 'array'], 'company_ids.*' => ['integer']]);

        $partners = $college->companies()->pluck('companies.id');
        $chosen   = collect($data['company_ids'] ?? [])->map(fn ($id) => (int) $id)->intersect($partners)->values();
        $dropped  = $user->companies()->pluck('companies.id')->diff($chosen);

        $count = DB::transaction(function () use ($college, $user, $chosen, $dropped) {
            $colleagues = $this->facultyQuery($college)->whereKeyNot($user->id)->pluck('users.id');

            DB::table('company_user')->whereIn('user_id', $colleagues)->whereIn('company_id', $chosen)->delete();
            $user->companies()->sync($chosen->all());

            // their interns follow the company
            Student::where('faculty_id', $user->id)->whereIn('company_id', $dropped)->update(['faculty_id' => null]);

            return Student::whereIn('company_id', $chosen)->where(fn ($q) => $q->whereNull('faculty_id')->orWhere('faculty_id', '!=', $user->id))
                ->update(['faculty_id' => $user->id]);
        });

        return back()->with('status', "Companies updated for {$user->full_name}." . ($count ? " {$count} intern(s) now follow them." : ''));
    }

    /** Give a supervisor interns placed at the companies they follow (for interns who were released earlier) */
    public function assign(Request $request, User $user)
    {
        $this->own($request, $user);
        $data = $request->validate(['student_ids' => ['required', 'array', 'min:1'], 'student_ids.*' => ['integer']]);

        $count = Student::whereIn('id', $data['student_ids'])->whereIn('company_id', $user->companies()->pluck('companies.id'))
            ->update(['faculty_id' => $user->id]);

        if (! $count) {
            return back()->with('error', 'None of those interns are placed at a company this supervisor follows. Assign the company first.');
        }

        return back()->with('status', "{$count} intern(s) assigned to {$user->full_name}.");
    }

    public function release(Request $request, User $user, Student $student)
    {
        $this->own($request, $user);
        abort_unless($student->faculty_id === $user->id, 404);

        $student->update(['faculty_id' => null]);

        return back()->with('status', "{$student->full_name} is no longer assigned to {$user->full_name}.");
    }
}
