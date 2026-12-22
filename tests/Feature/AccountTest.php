<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('changes a password only with the right current password', function () {
    $user = makeUser(UserRole::Coordinator, ['password' => 'old-password-1']);

    $this->actingAs($user)->put(route('account.password.update'), [
        'current_password' => 'wrong', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
    ])->assertSessionHasErrors('current_password');
    expect(Hash::check('old-password-1', $user->fresh()->password))->toBeTrue();

    $this->actingAs($user)->put(route('account.password.update'), [
        'current_password' => 'old-password-1', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
    ])->assertSessionHas('status');
    expect(Hash::check('brand-new-pass-9', $user->fresh()->password))->toBeTrue();
});

it('sends a reset link to an active account only, with the same answer either way', function () {
    Notification::fake();
    $active  = makeUser(UserRole::Coordinator);
    $pending = makeUser(UserRole::Coordinator, ['status' => 'pending']);

    $this->post(route('password.email'), ['email' => $active->email])->assertSessionHas('status');
    $this->post(route('password.email'), ['email' => $pending->email])->assertSessionHas('status');
    $this->post(route('password.email'), ['email' => 'nobody@nowhere.test'])->assertSessionHas('status');

    Notification::assertSentTo($active, ResetPassword::class);
    Notification::assertNotSentTo($pending, ResetPassword::class);
});

it('resets a password with a valid token', function () {
    $user  = makeUser(UserRole::Coordinator, ['password' => 'old-password-1']);
    $token = \Illuminate\Support\Facades\Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token, 'email' => $user->email, 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
    ])->assertRedirect(route('login'));

    expect(Hash::check('brand-new-pass-9', $user->fresh()->password))->toBeTrue();
});

it('requires the privacy notice at sign-up and stores when it was accepted', function () {
    $student = makeStudent();
    $form = [
        'role' => 'student', 'username' => 'newintern', 'email' => 'intern@test.local',
        'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
        'first_name' => $student->first_name, 'last_name' => $student->last_name,
        'student_number' => $student->student_number,
    ];

    $this->post(route('register.store'), $form)->assertSessionHasErrors('accept_privacy');
    expect(User::where('username', 'newintern')->exists())->toBeFalse();

    $this->post(route('register.store'), $form + ['accept_privacy' => '1']);
    expect(User::where('username', 'newintern')->value('privacy_accepted_at'))->not->toBeNull();
});

it('blocks sign-in for pending accounts', function () {
    makeUser(UserRole::FacultySupervisor, ['username' => 'waiting', 'password' => 'secret-pass-1', 'status' => 'pending']);

    $this->post(route('login.store'), ['role' => 'faculty_supervisor', 'login' => 'waiting', 'password' => 'secret-pass-1'])
        ->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('remembers "mark all as read" for the intern, even after the next visit', function () {
    [$user, $student] = makeIntern();
    \App\Models\ScheduleEvent::create(['student_id' => $student->id, 'title' => 'Monitoring visit', 'starts_at' => now()->addDays(3), 'type' => 'visit']);

    $this->actingAs($user)->get(route('student.notifications.index'))->assertSuccessful();
    $this->actingAs($user)->postJson(route('student.notifications.read'))->assertOk();
    $this->actingAs($user)->get(route('student.notifications.index'))->assertSee('0</span> unread', false);
});
