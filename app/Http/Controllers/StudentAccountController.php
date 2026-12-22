<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;
use App\Rules\UniqueIgnoringCase;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** A coordinator or administrator creates the sign-in account for a student who has not registered yet */
class StudentAccountController extends Controller
{
    public function store(Request $request, Student $student)
    {
        if (User::whereRaw('LOWER(student_number) = ?', [mb_strtolower($student->student_number)])->exists()) {
            return back()->with('error', 'This student already has an account.');
        }

        $request->merge([
            'username' => trim((string) $request->input('username')),
            'email'    => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', new UniqueIgnoringCase('users', 'username', null, 'That username is taken. Try another one.')],
            'email'    => ['required', 'email', 'max:255', new UniqueIgnoringCase('users', 'email', null, 'An account with that email already exists.')],
            'password' => ['nullable', 'string', Password::defaults()],
        ], ['username.alpha_dash' => 'Use only letters, numbers, dashes and underscores (no spaces).']);

        // Left blank: make a temporary password the staff member hands over once
        $password  = $data['password'] ?: Str::password(10, true, true, false);
        $generated = empty($data['password']);

        try {
            User::create([
                'first_name'     => $student->first_name,
                'last_name'      => $student->last_name,
                'username'       => $data['username'],
                'email'          => $data['email'],
                'password'       => $password,   // hashed by the model cast
                'role'           => UserRole::Student,
                'status'         => 'active',
                'student_number' => $student->student_number,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'An account with those details already exists.']);
        }

        Audit::record('user', 'create', "Created the account of student {$student->full_name} ({$student->student_number})", $request->user(), $request);

        return redirect()->route('students.show', $student)
            ->with('status', 'Account created for ' . $student->full_name . '.')
            ->with('new_account', ['username' => $data['username'], 'password' => $generated ? $password : null]);
    }
}
