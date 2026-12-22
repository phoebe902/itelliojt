<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function password()
    {
        return view('account.password');
    }

    public function updateEmailPreferences(Request $request)
    {
        $request->user()->update(['email_reminders' => $request->boolean('email_reminders')]);

        return back()->with('status', $request->boolean('email_reminders') ? 'Reminder emails are on.' : 'Reminder emails are off.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);

        $request->user()->forceFill(['password' => $data['password']])->save();
        \App\Support\Sessions::endOthers($request->user(), $request->session()->getId());   // other devices must sign in again
        Audit::record('security', 'account.password.update', 'Changed their password', $request->user(), $request);

        return back()->with('status', 'Your password was changed.');
    }
}
