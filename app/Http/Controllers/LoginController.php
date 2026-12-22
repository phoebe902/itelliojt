<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;     // wrong passwords allowed ...
    private const LOCK_SECONDS = 900;   // ... within 15 minutes

    public function create()
    {
        return view('auth.login', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'role'     => ['required', Rule::enum(UserRole::class)],
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // People can sign in with either their email or their username
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $data['login'])
            ->where('role', $data['role'])
            ->first();

        // Too many wrong passwords for one account from one place: wait before trying again
        $lockKey = 'login:' . Str::lower($data['login']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($lockKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($lockKey) / 60);
            \App\Support\Audit::record('security', 'login.locked', 'Sign-in blocked after repeated failures for "' . Str::limit($data['login'], 60, '') . '"', $user, $request);

            throw ValidationException::withMessages([
                'login' => "Too many failed attempts. Please wait {$minutes} " . Str::plural('minute', $minutes) . ' and try again.',
            ]);
        }

        // Same message for "no such user", "wrong password" and "wrong user type"
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($lockKey, self::LOCK_SECONDS);
            \App\Support\Audit::record('security', 'login.failed', 'Failed sign-in attempt for "' . \Illuminate\Support\Str::limit($data['login'], 60, '') . '"', $user, $request);
            throw ValidationException::withMessages([
                'login' => 'These credentials do not match the selected user type.',
            ]);
        }

        if (\App\Models\Setting::bool('require_email_verification', false) && ! $user->hasVerifiedEmail()) {
            return back()->withInput($request->only('role', 'login'))
                ->with('unverified_email', $user->email)
                ->withErrors(['login' => 'Please verify your email address first. Use the link we sent to ' . $user->email . '.']);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'login' => $user->status === 'pending'
                    ? 'Your account is awaiting administrator approval.'
                    : 'This account is not active. Please contact an administrator.',
            ]);
        }

        RateLimiter::clear($lockKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        \App\Support\Audit::record('login', 'login', 'Signed in', $user, $request);

        return redirect()->intended(
    $request->user()->role === \App\Enums\UserRole::FacultySupervisor
        ? route('faculty.students.index')
        : route('dashboard')
);
    }

    public function destroy(Request $request)
    {
        \App\Support\Audit::record('logout', 'logout', 'Signed out', $request->user(), $request);
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}