<?php

use App\Enums\UserRole;
use App\Models\User;

function signup(array $over = []): array
{
    return $over + [
        'role' => 'company_supervisor', 'username' => 'maria_cruz', 'email' => 'maria@example.com',
        'password' => 'Password123', 'password_confirmation' => 'Password123', 'accept_privacy' => '1',
        'company_id' => makeCompany()->id,
    ];
}

it('does not let anyone register twice with the same email or username, whatever the capitals', function () {
    $this->post(route('register.store'), signup())->assertSessionHasNoErrors();
    expect(User::where('email', 'maria@example.com')->count())->toBe(1);

    $this->post(route('register.store'), signup(['username' => 'someone_else', 'email' => 'MARIA@Example.com ']))->assertSessionHasErrors('email');
    $this->post(route('register.store'), signup(['username' => 'MARIA_CRUZ', 'email' => 'other@example.com']))->assertSessionHasErrors('username');

    expect(User::count())->toBe(1);
});

it('does not let a student register a second account for the same student number', function () {
    $student = makeStudent(['student_number' => 'BSIT-2025-9001', 'first_name' => 'Ana', 'last_name' => 'Reyes']);
    $body = fn (array $o) => $o + ['role' => 'student', 'first_name' => 'Ana', 'last_name' => 'Reyes', 'student_number' => 'bsit-2025-9001',
        'password' => 'Password123', 'password_confirmation' => 'Password123', 'accept_privacy' => '1'];

    $this->post(route('register.store'), $body(['username' => 'ana_r', 'email' => 'ana@example.com']))->assertSessionHasNoErrors();
    auth()->logout();
    $this->post(route('register.store'), $body(['username' => 'ana_two', 'email' => 'ana2@example.com']))->assertSessionHasErrors('student_number');

    expect(User::where('student_number', $student->student_number)->count())->toBe(1);
});

it('keeps administrators and coordinators from creating duplicates too', function () {
    $admin = makeUser(UserRole::Administrator);
    makeUser(UserRole::Coordinator, ['email' => 'dup@example.com']);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'first_name' => 'D', 'last_name' => 'Up', 'email' => 'DUP@example.com', 'role' => 'administrator', 'password' => 'Password123',
    ])->assertSessionHasErrorsIn('createUser', 'email');

    $program = \App\Models\Program::create(['code' => 'TST', 'name' => 'Test Program', 'required_hours' => 100, 'is_active' => true]);
    makeStudent(['student_number' => 'X-2']);
    $this->actingAs($admin)->post(route('students.store'), ['student_number' => ' x-2 ', 'first_name' => 'A', 'last_name' => 'B', 'required_hours' => 100, 'program_id' => $program->id])
        ->assertSessionHasErrors('student_number');
});

it('shows monitoring and monitoring reports as one page with two views', function () {
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('monitoring.index'))->assertOk()->assertSee('Visit reports')->assertSee('aria-current="page"', false);
    $this->actingAs($coord)->get(route('monitoring-reports.index'))->assertOk()->assertSee('Students')->assertSee('Visit reports')->assertDontSee('>Monitoring reports<', false);
});
