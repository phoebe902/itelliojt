<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Support\SecurityCheck;
use App\Support\Sessions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

function login_(string $login, string $password, string $role = 'coordinator')
{
    return test()->post(route('login.store'), ['role' => $role, 'login' => $login, 'password' => $password]);
}

it('sends the protective headers on every page', function () {
    $this->get(route('login'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');

    expect($this->get(route('login'))->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")->toContain("form-action 'self'");
});

it('adds HSTS only over HTTPS', function () {
    $this->withServerVariables(['HTTPS' => 'on'])->get(route('login'))->assertHeader('Strict-Transport-Security');
});

it('keeps pages for signed-in people out of the browser cache', function () {
    $response = $this->actingAs(makeUser(UserRole::Coordinator))->get(route('dashboard'));

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('locks an account for a while after five wrong passwords', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    makeUser(UserRole::Coordinator, ['username' => 'target']);
    makeUser(UserRole::Coordinator, ['username' => 'bystander']);

    foreach (range(1, 5) as $i) {
        login_('target', 'wrong-' . $i)->assertSessionHasErrors('login');
    }

    // even the right password is refused during the lock ...
    login_('target', 'password')->assertSessionHasErrors('login');
    $this->assertGuest();
    expect(session('errors')->first('login'))->toContain('Too many failed attempts');

    // ... other accounts are not affected
    login_('bystander', 'password')->assertRedirect();
    $this->assertAuthenticated();
});

it('forgets earlier failures after a successful sign-in', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    makeUser(UserRole::Coordinator, ['username' => 'careful']);

    foreach (range(1, 4) as $i) {
        login_('careful', 'nope')->assertSessionHasErrors('login');
    }
    login_('careful', 'password')->assertRedirect();
    $this->post(route('logout'));

    foreach (range(1, 4) as $i) {
        login_('careful', 'nope')->assertSessionHasErrors('login');
    }
    login_('careful', 'password')->assertRedirect();   // would be locked if the first four had still counted
});

it('records a lockout in the audit trail', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    makeUser(UserRole::Coordinator, ['username' => 'audited']);

    foreach (range(1, 6) as $i) {
        login_('audited', 'wrong');
    }

    expect(\App\Models\AuditLog::where('action', 'login.locked')->exists())->toBeTrue();
});

it('signs a person out of their other devices when the password changes', function () {
    config(['session.driver' => 'database']);
    $user  = makeUser(UserRole::Coordinator);
    $other = makeUser(UserRole::Coordinator);

    foreach (['mine', 'phone', 'laptop'] as $id) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    }
    DB::table('sessions')->insert(['id' => 'someone-else', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()]);

    Sessions::endOthers($user, 'mine');

    expect(DB::table('sessions')->pluck('id')->sort()->values()->all())->toBe(['mine', 'someone-else']);
});

it('uses one password rule everywhere', function () {
    $user = makeUser(UserRole::Coordinator);

    foreach (['onlyletters', '12345678', 'short1'] as $weak) {
        $this->actingAs($user)->put(route('account.password.update'), ['current_password' => 'password', 'password' => $weak, 'password_confirmation' => $weak])
            ->assertSessionHasErrors('password');
    }

    $this->actingAs($user)->put(route('account.password.update'), ['current_password' => 'password', 'password' => 'better-pass-7', 'password_confirmation' => 'better-pass-7'])
        ->assertSessionHasNoErrors();
});

it('reports unsafe settings in the security check', function () {
    config(['app.debug' => true, 'app.url' => 'http://school.test']);
    app()->detectEnvironment(fn () => 'production');
    Cache::forget('security.demo_accounts');
    User::create(['username' => 'demo', 'email' => 'demo@example.com', 'first_name' => 'D', 'last_name' => 'Emo', 'password' => 'password', 'role' => UserRole::Administrator, 'status' => 'active']);

    $status = collect(SecurityCheck::run())->pluck('status', 'label');

    expect($status['Debug mode off'])->toBe('fail')
        ->and($status['Served over HTTPS'])->toBe('fail')
        ->and($status['No demo accounts with the default password'])->toBe('fail')
        ->and($status['Application key'])->toBe('ok')
        ->and($status['Session cookie hidden from scripts'])->toBe('ok');
});

it('passes a correctly configured production setup', function () {
    config([
        'app.debug' => false, 'app.url' => 'https://ojt.school.test', 'session.secure' => true, 'session.encrypt' => true,
        'hashing.bcrypt.rounds' => 12, 'mail.default' => 'smtp',
    ]);
    app()->detectEnvironment(fn () => 'production');
    Cache::forget('security.demo_accounts');

    expect(SecurityCheck::issues())->toBe([]);
});

it('runs the security check command and fails only on real problems', function () {
    Cache::forget('security.demo_accounts');

    // not production: problems are warnings, so the command still succeeds
    $this->artisan('ojt:security-check')->assertSuccessful();

    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => true]);
    $this->artisan('ojt:security-check')->assertFailed();
});

it('warns the administrator on the settings page when production is unsafe', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.debug' => true]);
    Cache::forget('security.demo_accounts');

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.settings.edit'))
        ->assertSuccessful()->assertSee('Security settings need attention')->assertSee('APP_DEBUG');
});
