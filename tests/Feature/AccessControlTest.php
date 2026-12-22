<?php

use App\Enums\UserRole;

it('sends guests to the login page', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/', '/students', '/student/requirements', '/admin/users', '/inbox']);

it('keeps students out of staff and admin pages', function (string $route) {
    [$user] = makeIntern();

    $this->actingAs($user)->get(route($route))->assertForbidden();
})->with(['students.index', 'admin.users.index', 'completion.index', 'requirements.index', 'supervisor.attendance.index']);

it('keeps the coordinator out of administration', function (string $route) {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route($route))->assertForbidden();
})->with(['admin.users.index', 'admin.audit.index', 'admin.backups.index', 'admin.settings.edit']);

it('lets the administrator open the administration pages', function (string $route) {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route($route))->assertSuccessful();
})->with(['admin.users.index', 'admin.audit.index', 'admin.backups.index', 'admin.settings.edit', 'admin.programs.index']);

it('gives the administrator a view-only oversight of the OJT program', function () {
    $admin   = makeUser(UserRole::Administrator);
    $student = makeStudent();

    $this->actingAs($admin)->get(route('completion.index'))->assertSuccessful();
    $this->actingAs($admin)->get(route('students.index'))->assertSuccessful();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertSuccessful();

    // ... but the coordinator's actions stay with the coordinator
    $this->actingAs($admin)->post(route('completion.complete', $student))->assertForbidden();
    $this->actingAs($admin)->post(route('evaluations.remind'))->assertForbidden();
    $this->actingAs($admin)->post(route('placements.store'), [])->assertForbidden();
    $this->actingAs($admin)->get(route('schedule.index'))->assertForbidden();
});

it('turns old department head accounts into administrators', function () {
    \Illuminate\Support\Facades\DB::table('users')->insert([
        'username' => 'oldhead', 'email' => 'oldhead@test.local', 'password' => 'x', 'role' => 'department_head', 'status' => 'active',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    (require base_path('database/migrations/2026_12_15_000001_merge_department_head_into_administrator.php'))->up();

    expect(\App\Models\User::where('username', 'oldhead')->first()->role)->toBe(UserRole::Administrator);
});

it('keeps faculty and company supervisors off the completion page', function () {
    $this->actingAs(makeUser(UserRole::FacultySupervisor))->get(route('completion.index'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]))->get(route('completion.index'))->assertForbidden();
});

it('only lets faculty open their own students', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    $mine    = makeStudent(['faculty_id' => $faculty->id]);
    $other   = makeStudent();

    $this->actingAs($faculty)->get(route('students.show', $mine))->assertSuccessful();
    $this->actingAs($faculty)->get(route('students.show', $other))->assertForbidden();
});

it('only lets company supervisors write for their own company', function () {
    $company = makeCompany();
    $other   = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $mine    = makeStudent(['company_id' => $company->id]);
    $theirs  = makeStudent(['company_id' => $other->id]);

    $log = fn ($s) => \App\Models\AttendanceLog::create(['student_id' => $s->id, 'log_date' => today(), 'hours' => 8]);

    $this->actingAs($sup)->postJson(route('supervisor.attendance.verify'), ['ids' => [$log($theirs)->id]])->assertSuccessful();
    expect(\App\Models\AttendanceLog::where('student_id', $theirs->id)->whereNotNull('verified_at')->exists())->toBeFalse();

    $this->actingAs($sup)->postJson(route('supervisor.attendance.verify'), ['ids' => [$log($mine)->id]])->assertSuccessful();
    expect(\App\Models\AttendanceLog::where('student_id', $mine->id)->whereNotNull('verified_at')->exists())->toBeTrue();
});
