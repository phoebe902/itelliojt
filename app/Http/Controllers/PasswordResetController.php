<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Only active accounts can reset; the answer is the same either way so nobody can probe which emails exist
        $user = User::where('email', $request->email)->where('status', 'active')->first();
        if ($user) {
            Password::sendResetLink(['email' => $user->email]);
            Audit::record('security', 'password.email', 'Requested a password reset link', $user, $request);
        }

        return back()->with('status', 'If that email belongs to an active account, a reset link has been sent.');
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) use ($request) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            \App\Support\Sessions::endOthers($user);   // everyone signed in with the old password is signed out
            event(new PasswordReset($user));
            Audit::record('security', 'password.update', 'Reset their password', $user, $request);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password was changed. You can sign in now.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired. Please request a new one.'])->withInput($request->only('email'));
    }
}
