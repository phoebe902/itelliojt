<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;

/** Live results for the search box in the top bar, limited to what the signed-in role may open */
class SearchController extends Controller
{
    private const LIMIT = 6;

    public function __invoke(Request $request)
    {
        $user = $request->user();
        $q    = trim((string) $request->query('q'));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = collect();
        $role    = $user->role;

        // Students
        if (in_array($role, [UserRole::Administrator, UserRole::Coordinator, UserRole::FacultySupervisor], true)) {
            Student::search($q)->with('company')
                ->when($role === UserRole::FacultySupervisor, fn ($s) => $s->where('faculty_id', $user->id))
                ->orderBy('last_name')->limit(self::LIMIT)->get()
                ->each(fn (Student $s) => $results->push([
                    'group' => 'Students', 'title' => $s->full_name,
                    'sub'   => $s->student_number . ' · ' . ($s->company?->name ?? 'No company'),
                    'url'   => route('students.show', $s),
                ]));
        } elseif ($role === UserRole::CompanySupervisor && $user->company_id) {
            Student::search($q)->where('company_id', $user->company_id)->orderBy('last_name')->limit(self::LIMIT)->get()
                ->each(fn (Student $s) => $results->push([
                    'group' => 'Your interns', 'title' => $s->full_name,
                    'sub'   => $s->student_number, 'url' => route('supervisor.attendance.index'),
                ]));
        }

        // Companies
        if ($role !== UserRole::CompanySupervisor) {
            $like = fn ($w) => '%' . addcslashes($w, '%_\\') . '%';
            $words = preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY);

            $companies = Company::where('is_active', true);
            foreach ($words as $w) {
                $companies->where(fn ($c) => $c->where('name', 'like', $like($w))->orWhere('industry', 'like', $like($w))->orWhere('city', 'like', $like($w)));
            }

            $companies->orderBy('name')->limit(self::LIMIT)->get()->each(fn (Company $c) => $results->push([
                'group' => 'Companies', 'title' => $c->name, 'sub' => $c->industry ?: '',
                'url'   => $role === UserRole::Student
                    ? route('student.companies.index')
                    : route('companies.index', ['search' => $c->name]),
            ]));
        }

        // Accounts (administrators only)
        if ($role === UserRole::Administrator) {
            User::query()->where(function ($u) use ($q) {
                foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $w) {
                    $like = '%' . addcslashes($w, '%_\\') . '%';
                    $u->where(fn ($x) => $x->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                        ->orWhere('username', 'like', $like)->orWhere('email', 'like', $like));
                }
            })->limit(self::LIMIT)->get()->each(fn (User $u) => $results->push([
                'group' => 'Accounts', 'title' => $u->full_name, 'sub' => $u->email,
                'url'   => route('admin.users.index', ['search' => $u->email]),
            ]));
        }

        return response()->json(['results' => $results->values()]);
    }
}
