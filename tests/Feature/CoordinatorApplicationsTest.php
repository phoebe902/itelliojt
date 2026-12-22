<?php

use App\Enums\UserRole;
use App\Models\Application;

function apply(int $studentId, int $companyId, string $status = 'pending'): Application
{
    return Application::create(['student_id' => $studentId, 'company_id' => $companyId, 'status' => $status, 'message' => 'Hello']);
}

it('lets a coordinator see applications for every company', function () {
    $a = makeStudent(['last_name' => 'Alpha']);
    $b = makeStudent(['last_name' => 'Bravo']);
    apply($a->id, makeCompany(['name' => 'Acme Corp'])->id);
    apply($b->id, makeCompany(['name' => 'Globex'])->id, 'approved');

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('applications.index'))
        ->assertOk()->assertSee('Alpha')->assertSee('Bravo')->assertSee('Acme Corp')->assertSee('Globex');
});

it('filters by status and searches by student or company', function () {
    $c = makeCompany(['name' => 'Initech']);
    apply(makeStudent(['last_name' => 'Pendingson'])->id, $c->id);
    apply(makeStudent(['last_name' => 'Declinedson'])->id, $c->id, 'declined');
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('applications.index', ['status' => 'declined']))->assertSee('Declinedson')->assertDontSee('Pendingson');
    $this->actingAs($coord)->get(route('applications.index', ['q' => 'pendingson']))->assertSee('Pendingson')->assertDontSee('Declinedson');
    $this->actingAs($coord)->get(route('applications.index', ['q' => 'initech']))->assertSee('Pendingson')->assertSee('Declinedson');
});

it('shows a faculty supervisor only their own students applications', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    $c = makeCompany();
    apply(makeStudent(['last_name' => 'Mine', 'faculty_id' => $faculty->id])->id, $c->id);
    apply(makeStudent(['last_name' => 'Theirs'])->id, $c->id);

    $this->actingAs($faculty)->get(route('applications.index'))->assertOk()->assertSee('Mine')->assertDontSee('Theirs');
});

it('keeps the page away from students and company supervisors', function () {
    $this->actingAs(makeUser(UserRole::Student))->get(route('applications.index'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]))->get(route('applications.index'))->assertForbidden();
});
