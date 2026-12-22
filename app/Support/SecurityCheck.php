<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/** Is this installation set up safely? Used by `php artisan ojt:security-check` and the administrator's settings page. */
class SecurityCheck
{
    /** @return array<int, array{label: string, status: 'ok'|'warn'|'fail', detail: string}> */
    public static function run(): array
    {
        $prod  = app()->isProduction();
        $bad   = $prod ? 'fail' : 'warn';        // the same problem matters more on the live server
        $https = str_starts_with((string) config('app.url'), 'https://');
        $rows  = [];

        $add = function (string $label, bool $ok, string $detail, ?string $failStatus = null) use (&$rows, $bad) {
            $rows[] = ['label' => $label, 'status' => $ok ? 'ok' : ($failStatus ?? $bad), 'detail' => $detail];
        };

        $add('Application key', filled(config('app.key')), 'APP_KEY encrypts cookies and sessions. Run: php artisan key:generate', 'fail');
        $add('Environment', $prod, 'APP_ENV is "' . config('app.env') . '". The live server should use APP_ENV=production.', 'warn');
        $add('Debug mode off', ! config('app.debug'), 'APP_DEBUG=true shows code and settings in error pages. Set APP_DEBUG=false.');
        $add('Served over HTTPS', $https, 'APP_URL is ' . config('app.url') . '. Use an https:// address on the live server.');
        $add('Session cookie is HTTPS-only', (bool) config('session.secure'), 'Set SESSION_SECURE_COOKIE=true (it turns on by itself when APP_URL is https).');
        $add('Session data encrypted', (bool) config('session.encrypt'), 'Set SESSION_ENCRYPT=true (it turns on by itself when APP_ENV=production).');
        $add('Session cookie hidden from scripts', (bool) config('session.http_only'), 'Set SESSION_HTTP_ONLY=true.');
        $add('Cookie not sent from other sites', in_array(strtolower((string) config('session.same_site')), ['lax', 'strict'], true), 'Set SESSION_SAME_SITE=lax.');
        $add('Idle sign-out', (int) config('session.lifetime') <= 120, 'Sessions last ' . config('session.lifetime') . ' minutes. Use SESSION_LIFETIME=120 or less.', 'warn');
        $add('Password hashing strength', (int) config('hashing.bcrypt.rounds') >= 12, 'BCRYPT_ROUNDS is ' . config('hashing.bcrypt.rounds') . '. Use 12 or more.');
        $add('Email delivery configured', config('mail.default') !== 'log', 'MAIL_MAILER=log only writes emails to a file, so password reset and verification emails are never delivered.', 'warn');

        $demo = self::demoAccounts();
        $add('No demo accounts with the default password', $demo === 0, $demo . ' account(s) at an example.com address still use the password "password". Change or delete them.');

        return $rows;
    }

    /** Only the lines that need attention */
    public static function issues(): array
    {
        return array_values(array_filter(self::run(), fn ($r) => $r['status'] !== 'ok'));
    }

    /** Cached for ten minutes: it checks password hashes */
    private static function demoAccounts(): int
    {
        return Cache::remember('security.demo_accounts', 600, function () {
            try {
                return User::where('email', 'like', '%@example.%')->limit(8)->get(['password'])
                    ->filter(fn ($u) => Hash::check('password', $u->password))->count();
            } catch (\Throwable) {
                return 0;
            }
        });
    }
}
