<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\College;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    private const STATUSES = ['pending', 'active', 'suspended'];

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $role   = UserRole::tryFrom((string) $request->query('role'));
        $search = trim((string) $request->query('search'));

        $users = User::query()
            ->with(['company', 'college'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($role, fn ($q) => $q->where('role', $role->value))
            ->when($search, function ($q) use ($search) {
                // every word must match something, so "juan cruz" finds Juan Dela Cruz
                foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    $like = '%' . addcslashes($word, '%_\\') . '%';
                    $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                        ->orWhere('username', 'like', $like)->orWhere('email', 'like', $like));
                }
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")   // pending first
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users'     => $users,
            'counts'    => User::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'roles'     => UserRole::cases(),
            'companies' => Company::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'colleges'  => College::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'status'    => $status,
            'role'      => $role,
            'search'    => $search,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validateWithBag('createUser', [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name'  => ['required', 'string', 'max:60'],
            'email'      => ['required', 'email', 'max:255', new \App\Rules\UniqueIgnoringCase('users', 'email', null, 'An account with that email already exists.')],
            'role'       => ['required', Rule::enum(UserRole::class)],
            'password'   => ['required', Password::defaults()],

            'student_number' => ['exclude_unless:role,student', 'nullable', 'string', 'max:30', new \App\Rules\UniqueIgnoringCase('users', 'student_number', null, 'An account already exists for that student number.')],
            'company_id'     => ['exclude_unless:role,company_supervisor', 'nullable', 'exists:companies,id'],
            // coordinators and faculty supervisors belong to a college
            'college_id'     => ['exclude_unless:role,coordinator,faculty_supervisor', 'required', 'exists:colleges,id'],
        ], ['college_id.required' => 'Choose the college this person belongs to.']);

        $collegeName = isset($data['college_id']) ? College::whereKey($data['college_id'])->value('name') : null;

        $user = User::create([
            'username'       => $this->makeUsername($data['email']),
            'first_name'     => $data['first_name'],
            'last_name'      => $data['last_name'],
            'email'          => $data['email'],
            'password'       => $data['password'],   // hashed by the model cast
            'role'           => $data['role'],
            'status'         => 'active',            // created by an administrator, so no approval needed
            'student_number' => $data['student_number'] ?? null,
            'company_id'     => $data['company_id'] ?? null,
            'college_id'     => $data['college_id'] ?? null,
            'department'     => $collegeName,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();   // an administrator vouches for the address

        return back()->with('status', "Account created for {$user->full_name}. Their username is {$user->username}.");
    }

    public function update(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot change your own role or status.');
        }

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'role'   => ['sometimes', Rule::enum(UserRole::class)],
        ]);

        $user->update($data);

        $message = isset($data['role'])
            ? "{$user->full_name} is now " . UserRole::from($data['role'])->label() . '.'
            : match ($data['status'] ?? null) {
                'active'    => "{$user->full_name}'s account is active.",
                'suspended' => "{$user->full_name}'s account was suspended.",
                default     => 'Account updated.',
            };

        return back()->with('status', $message);
    }

    /** Edit the details of an account that already exists (name, email, college, company, student number, a new password) */
    public function save(Request $request, User $user)
    {
        $needsCollege = in_array($user->role, [UserRole::Coordinator, UserRole::FacultySupervisor], true);

        $data = $request->validateWithBag('editUser', [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name'  => ['required', 'string', 'max:60'],
            'email'      => ['required', 'email', 'max:255', new \App\Rules\UniqueIgnoringCase('users', 'email', $user, 'An account with that email already exists.')],
            'password'   => ['nullable', Password::defaults()],

            'student_number' => [$user->role === UserRole::Student ? 'nullable' : 'exclude', 'string', 'max:30', new \App\Rules\UniqueIgnoringCase('users', 'student_number', $user, 'An account already exists for that student number.')],
            'company_id'     => [$user->role === UserRole::CompanySupervisor ? 'nullable' : 'exclude', 'exists:companies,id'],
            'college_id'     => [$needsCollege ? 'required' : 'exclude', 'exists:colleges,id'],
        ], ['college_id.required' => 'Choose the college this person belongs to.']);

        $changes = collect($data)->except('password')->all();
        if ($needsCollege) {
            $changes['department'] = College::whereKey($data['college_id'])->value('name');
        }

        $collegeMoved = $needsCollege && (int) $user->college_id !== (int) $data['college_id'];

        $user->fill($changes);
        if (! empty($data['password'])) {
            $user->password = $data['password'];   // hashed by the model cast
        }
        $user->save();

        // A faculty supervisor can only handle programs of their own college
        $detached = 0;
        if ($collegeMoved && $user->role === UserRole::FacultySupervisor) {
            $detached = $user->programs()->where('programs.college_id', '!=', $data['college_id'])->count();
            $user->programs()->detach($user->programs()->where('programs.college_id', '!=', $data['college_id'])->pluck('programs.id'));
        }

        return back()->with('status', "{$user->full_name}'s account was updated."
            . ($detached ? " {$detached} program(s) of their old college were unassigned." : '')
            . (! empty($data['password']) ? ' Their password was changed.' : ''));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return back()->with('status', "{$user->full_name}'s account was deleted.");
    }

    /** "febb.edano@nmsc.edu.ph" => "febb.edano" (then febb.edano2, febb.edano3 ... if taken) */
    private function makeUsername(string $email): string
    {
        $base = Str::of($email)->before('@')->lower()
            ->replaceMatches('/[^a-z0-9_.-]/', '')
            ->limit(24, '')
            ->toString() ?: 'user';

        $username = $base;
        $i = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base . ++$i;
        }

        return $username;
    }
}