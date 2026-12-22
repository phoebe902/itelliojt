<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\DailyReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        $groups = config('ojt_settings');
        $values = [];

        foreach ($groups as $fields) {
            foreach ($fields as $key => $field) {
                $values[$key] = Setting::get($key, $field['default'] ?? null);
            }
        }

        $securityIssues = app()->isProduction() ? \App\Support\SecurityCheck::issues() : [];

        $lastRun = Cache::get('reminders.last_run');
        $health  = [
            'on'       => Setting::bool('email_reminders', false),
            'mailer'   => config('mail.default'),
            'lastRun'  => $lastRun ? Carbon::parse($lastRun) : null,
            'lastSent' => Cache::get('reminders.last_sent'),
            'optedIn'  => User::where('status', 'active')->where('email_reminders', true)->whereNotNull('email')->count(),
        ];

        return view('admin.settings.edit', compact('groups', 'values', 'securityIssues', 'health'));
    }

    /** Sends one sample reminder to the signed-in administrator, to prove the mail setup works */
    public function testEmail(Request $request)
    {
        $user = $request->user();

        if (! $user->email) {
            return back()->withErrors(['mail' => 'Your account has no email address.']);
        }

        try {
            $user->notify(new DailyReminder([['text' => 'This is a test of IntelliOJT email notifications.', 'url' => url('/')]]));
        } catch (\Throwable $e) {
            return back()->withErrors(['mail' => 'The email could not be sent: ' . $e->getMessage()]);
        }

        return back()->with('status', config('mail.default') === 'log'
            ? 'The test email was written to storage/logs/laravel.log because MAIL_MAILER=log. Set a real mail server in .env to deliver emails.'
            : "A test email was sent to {$user->email}.");
    }

    /** Sends today's reminders now, even if the switch is off (the administrator asked for it) */
    public function sendReminders()
    {
        Artisan::call('ojt:send-reminders', ['--force' => true]);

        return back()->with('status', trim(Artisan::output()) . (config('mail.default') === 'log' ? ' (Emails are only written to the log: MAIL_MAILER=log.)' : ''));
    }

    public function update(Request $request)
    {
        $fields = collect(config('ojt_settings'))->collapse();   // key => definition

        $rules = $fields->map(fn ($f) => match ($f['type']) {
            'email'  => ['nullable', 'email', 'max:150'],
            'number' => ['required', 'integer', 'min:' . ($f['min'] ?? 0), 'max:' . ($f['max'] ?? 100000)],
            'select' => ['required', Rule::in(array_keys($f['options']))],
            'toggle' => ['boolean'],
            'textarea' => [($f['required'] ?? false) ? 'required' : 'nullable', 'string', 'max:2000'],
            default  => ['nullable', 'string', 'max:150'],
        })->all();

        $data = $request->validate($rules);

        $medium = (int) ($data['risk_medium_coverage'] ?? 100);
        $high   = (int) ($data['risk_high_coverage'] ?? 60);
        if ($high >= $medium) {
            return back()->withErrors(['risk_high_coverage' => 'The high-risk value must be lower than the medium-risk value.'])->withInput();
        }

        foreach ($fields as $key => $field) {
            $value = $field['type'] === 'toggle'
                ? ($request->boolean($key) ? '1' : '0')
                : ($data[$key] ?? null);

            Setting::set($key, $value);
        }

        return back()->with('status', 'Settings saved.');
    }
}