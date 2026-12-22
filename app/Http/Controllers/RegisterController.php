<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Company;
use App\Models\Student;
use App\Models\User;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Support\StudentImport;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use App\Models\Setting;

class RegisterController extends Controller
{
    public function create()
    {
        abort_unless(Setting::bool('registration_open', true), 403, 'Registration is currently closed.');
        return view('auth.register', [
            'roles'         => UserRole::cases(),
            'approvalRoles' => collect(UserRole::cases())->filter->requiresApproval()->map->value
                ->when(Setting::bool('approve_students', false), fn ($c) => $c->push(UserRole::Student->value))
                ->unique()->values()->all(),
            'companies'     => Company::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'colleges'      => College::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Setting::bool('registration_open', true), 403, 'Registration is currently closed.');
        // Tidy what was typed so stray spaces or capitals don't cause "already taken" or match failures
        $request->merge(array_filter([
            'username'       => is_string($request->input('username')) ? trim($request->input('username')) : null,
            'email'          => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : null,
            'first_name'     => is_string($request->input('first_name')) ? trim($request->input('first_name')) : null,
            'last_name'      => is_string($request->input('last_name')) ? trim($request->input('last_name')) : null,
            'student_number' => is_string($request->input('student_number')) ? trim($request->input('student_number')) : null,
        ], fn ($v) => $v !== null));

        $data = $request->validate([
            'role'     => ['required', Rule::enum(UserRole::class)],
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', new UniqueIgnoringCase('users', 'username', null, 'That username is taken. Try another one.')],
            'email'    => ['required', 'email', 'max:255', new UniqueIgnoringCase('users', 'email', null, 'An account with that email already exists. Try signing in instead.')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'accept_privacy' => ['accepted'],

            // Role-specific fields: only validated (and kept) for the matching role
            // Students are checked against the eligible-student records below
            'first_name'     => ['exclude_unless:role,student', 'required', 'string', 'max:60'],
            'last_name'      => ['exclude_unless:role,student', 'required', 'string', 'max:60'],
            'student_number' => ['exclude_unless:role,student', 'required', 'string', 'max:30'],
            'company_id'     => ['exclude_unless:role,company_supervisor', 'required', 'exists:companies,id'],
            'department'     => ['exclude_unless:role,faculty_supervisor', 'required', 'string', Rule::exists('colleges', 'name')->where('is_active', true)],
        ], [
            'first_name.required'   => 'Please enter your first name.',
            'last_name.required'    => 'Please enter your last name.',
            'company_id.required'   => 'Please choose your company.',
            'department.required'   => 'Please choose your college.',
            'department.exists'     => 'Please choose a college from the list.',
            'username.unique'       => 'That username is taken. Try another one.',
            'email.unique'          => 'An account with that email already exists. Try signing in instead.',
            'username.alpha_dash'   => 'Use only letters, numbers, dashes and underscores (no spaces).',
            'accept_privacy.accepted' => 'Please read and accept the Data Privacy Notice to continue.',
        ]);

        $role = UserRole::from($data['role']);

        // A student can only request an account if their name and student number are on the eligible list
        $record = null;
        if ($role === UserRole::Student) {
            $record = Student::whereRaw('LOWER(student_number) = ?', [mb_strtolower(trim($data['student_number']))])->first();

            $matches = $record
                && StudentImport::normalizeName($record->first_name) === StudentImport::normalizeName($data['first_name'])
                && StudentImport::normalizeName($record->last_name) === StudentImport::normalizeName($data['last_name']);

            // One message for "no such number" and "wrong name", so the list cannot be probed
            if (! $matches) {
                throw ValidationException::withMessages([
                    'student_number' => 'We could not match that name and student number to the list of students eligible for OJT. Check the spelling, or contact your OJT coordinator or administrator.',
                ]);
            }

            if (User::where('student_number', $record->student_number)->exists()) {
                throw ValidationException::withMessages([
                    'student_number' => 'An account already exists for that student number.',
                ]);
            }
        }

        // Two quick clicks (or two tabs) can both pass the checks above: the database has the last word
        try {
        $user = User::create([
            'first_name'     => $record?->first_name,
            'last_name'      => $record?->last_name,
            'username'       => $data['username'],
            'email'          => $data['email'],
            'password'       => $data['password'],      // hashed by the model cast
            'role'           => $role,
            'status' => ($role->requiresApproval() || Setting::bool('approve_students', false)) ? 'pending' : 'active',
            'student_number' => $record?->student_number,
            'company_id'     => $data['company_id'] ?? null,
            'department'     => $data['department'] ?? null,
            'privacy_accepted_at' => now(),
        ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'An account with those details already exists. Try signing in instead.']);
        }

        // Ask the person to confirm their email before anything else (when the administrator turned that on)
        if (Setting::bool('require_email_verification', false)) {
            $user->sendEmailVerificationNotification();

            return redirect(Route::has('login') ? route('login') : url('/'))
                ->with('status', 'Account created. We emailed a verification link to ' . $user->email . '. Click it to continue'
                    . ($user->status === 'pending' ? ', then wait for an administrator to approve your account.' : '.'));
        }

        if ($user->status === 'pending') {
            return redirect(Route::has('login') ? route('login') : url('/'))
                ->with('status', 'Account created. An administrator needs to approve it before you can sign in.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}