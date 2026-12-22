<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reminder emails normally go out from the scheduler (`php artisan schedule:work`, or a cron entry). On a server where
 * nothing runs it, the first visit after 7:35 AM sends them instead, after the page has been delivered.
 * It does nothing when the scheduler has already sent today's reminders.
 */
class RunDueReminders
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if (! Setting::bool('email_reminders', false) || now()->format('H:i') < '07:35') {
                return;
            }

            $last = Cache::get('reminders.last_run');
            if ($last && Carbon::parse($last)->isToday()) {
                return;
            }

            // One visit does it; others that arrive meanwhile skip
            if (! Cache::add('reminders.fallback:' . today()->toDateString(), 1, now()->addDay())) {
                return;
            }

            Artisan::call('ojt:send-reminders');
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
