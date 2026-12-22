<?php

use App\Enums\UserRole;

// Smoke tests: every page opens without an error for the role that owns it

it('renders the coordinator pages', function (string $route) {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route($route))->assertSuccessful();
})->with([
    'dashboard', 'students.index', 'companies.index', 'placements.index', 'requirements.index', 'monitoring.index',
    'reports.index', 'evaluations.index', 'schedule.index', 'analytics.index', 'completion.index', 'monitoring-reports.index',
    'coordinator.notifications.index',
]);

it('renders the dashboard for every role', function (UserRole $role) {
    $attrs = $role === UserRole::CompanySupervisor ? ['company_id' => makeCompany()->id] : [];
    if ($role === UserRole::Student) {
        [$user] = makeIntern();
    } else {
        $user = makeUser($role, $attrs);
    }

    $this->actingAs($user)->get(route('dashboard'))->assertSuccessful();
})->with(UserRole::cases());

it('renders the notification inbox for roles that use it', function (UserRole $role) {
    $attrs = $role === UserRole::CompanySupervisor ? ['company_id' => makeCompany()->id] : [];

    $this->actingAs(makeUser($role, $attrs))->get(route('inbox.index'))->assertSuccessful();
})->with([UserRole::FacultySupervisor, UserRole::CompanySupervisor, UserRole::Administrator]);

it('renders the student pages', function (string $route) {
    [$user] = makeIntern(['company_id' => makeCompany()->id]);

    $this->actingAs($user)->get(route($route))->assertSuccessful();
})->with([
    'student.requirements.index', 'student.attendance.index', 'student.companies.index', 'student.tasks.index',
    'student.accomplishment.index', 'student.progress.index', 'student.evaluations.index', 'student.notifications.index',
]);

it('renders the company supervisor pages', function (string $route) {
    $sup = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);

    $this->actingAs($sup)->get(route($route))->assertSuccessful();
})->with([
    'supervisor.attendance.index', 'supervisor.evaluations.index', 'supervisor.applications.index',
    'supervisor.assigntasks.index', 'supervisor.corrections.index',
]);

it('renders the faculty pages', function (string $route) {
    $this->actingAs(makeUser(UserRole::FacultySupervisor))->get(route($route))->assertSuccessful();
})->with(['faculty.students.index', 'monitoring-reports.index', 'requirements.index', 'monitoring.index']);

it('shows the privacy notice and sign-in pages to guests', function (string $route) {
    $this->get(route($route))->assertSuccessful();
})->with(['privacy', 'login', 'register', 'password.request']);
