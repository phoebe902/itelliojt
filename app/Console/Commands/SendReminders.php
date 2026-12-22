<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\DailyReminder;
use App\Support\ReminderBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendReminders extends Command
{
    protected $signature   = 'ojt:send-reminders {--dry : List who would be emailed without sending} {--force : Send even if reminders are switched off in Settings}';
    protected $description = 'Email each person a short list of what is due or waiting for them';

    public function handle(): int
    {
        if (! $this->option('force') && ! Setting::bool('email_reminders', false)) {
            $this->info('Email reminders are switched off in Settings.');

            return self::SUCCESS;
        }

        $sent = 0;

        User::where('status', 'active')->where('email_reminders', true)->whereNotNull('email')
            ->when(Setting::bool('require_email_verification', false), fn ($q) => $q->whereNotNull('email_verified_at'))
            ->orderBy('id')->chunkById(100, function ($users) use (&$sent) {
                foreach ($users as $user) {
                    $lines = ReminderBuilder::for($user);

                    if (! $lines) {
                        continue;
                    }

                    if ($this->option('dry')) {
                        $this->line("{$user->email}: " . count($lines) . ' item(s)');
                        $sent++;

                        continue;
                    }

                    // At most one reminder per person per day, even if the command runs twice
                    if (! Cache::add('reminder:' . $user->id . ':' . today()->toDateString(), 1, now()->addDay())) {
                        continue;
                    }

                    try {
                        $user->notify(new DailyReminder($lines));
                        $sent++;
                    } catch (\Throwable $e) {
                        Cache::forget('reminder:' . $user->id . ':' . today()->toDateString());
                        $this->error("Could not email {$user->email}: " . $e->getMessage());
                    }
                }
            });

        if (! $this->option('dry')) {
            // The Settings page shows this, so the administrator can tell whether the daily run is happening at all
            Cache::forever('reminders.last_run', now()->toIso8601String());
            Cache::forever('reminders.last_sent', $sent);
        }

        $this->info(($this->option('dry') ? 'Would email ' : 'Emailed ') . $sent . ' ' . ($sent === 1 ? 'person' : 'people') . '.');

        return self::SUCCESS;
    }
}
