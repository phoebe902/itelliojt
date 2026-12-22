<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    /** The link in the email (signed). Works whether or not the person is signed in. */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            Audit::record('security', 'email.verified', 'Verified their email address', $user, $request);
        }

        return redirect()->route('login')->with('status', $user->status === 'pending'
            ? 'Email verified. An administrator still needs to approve your account before you can sign in.'
            : 'Email verified. You can sign in now.');
    }

    /** Send the link again. The answer is the same for every address, so nobody can probe which emails exist. */
    public function resend(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();
        if ($user && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('login')->with('status', 'If that address needs verifying, we have sent a new link. Check your inbox (and spam).');
    }
}
