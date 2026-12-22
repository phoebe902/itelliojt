<?php

use App\Enums\UserRole;
use App\Models\AuditLog;

it('records a successful sign-in', function () {
    $user = makeUser(UserRole::Coordinator, ['username' => 'coord', 'password' => 'secret-pass-1']);

    $this->post(route('login.store'), ['role' => 'coordinator', 'login' => 'coord', 'password' => 'secret-pass-1'])->assertRedirect();

    expect(AuditLog::where('user_id', $user->id)->where('action', 'login')->exists())->toBeTrue();
});

it('records a failed sign-in as a security event', function () {
    makeUser(UserRole::Coordinator, ['username' => 'coord', 'password' => 'secret-pass-1']);

    $this->post(route('login.store'), ['role' => 'coordinator', 'login' => 'coord', 'password' => 'wrong'])->assertSessionHasErrors('login');

    $row = AuditLog::where('action', 'login.failed')->first();
    expect($row)->not->toBeNull()->and($row->event)->toBe('security');
});

it('records changes made by signed-in users with who, what and which record', function () {
    $coordinator = makeUser(UserRole::Coordinator);
    $s = makeStudent(['required_hours' => 10, 'rendered_hours' => 10, 'risk_level' => 'on_track']);
    \App\Models\Requirement::count();   // no required requirements and no evaluation: completion will be refused, but the attempt is still a POST

    $this->actingAs($coordinator)->post(route('completion.complete', $s));

    $row = AuditLog::where('action', 'completion.complete')->first();
    expect($row)->not->toBeNull()
        ->and($row->user_id)->toBe($coordinator->id)
        ->and($row->subject_type)->toBe('Student')
        ->and($row->subject_id)->toBe($s->id);
});

it('does not record plain page views', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.audit.index'))->assertSuccessful();

    expect(AuditLog::count())->toBe(0);
});

it('lets only the administrator read and export the audit trail', function () {
    AuditLog::create(['event' => 'login', 'action' => 'login', 'description' => 'Signed in', 'user_name' => 'Someone']);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.audit.index'))->assertSee('Signed in');
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.audit.export'))->assertSuccessful();
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('admin.audit.export'))->assertForbidden();
});
