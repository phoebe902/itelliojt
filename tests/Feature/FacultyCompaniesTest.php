<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Program;
use App\Models\Student;
use App\Support\FacultyAssignment;

function ictSetup(): array
{
    $college = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'is_active' => true]);
    $prog    = Program::create(['code' => 'BSIT', 'name' => 'BS IT', 'college_id' => $college->id, 'required_hours' => 300, 'is_active' => true]);
    $coord   = makeUser(UserRole::Coordinator, ['college_id' => $college->id]);
    $a       = makeUser(UserRole::FacultySupervisor, ['college_id' => $college->id]);
    $b       = makeUser(UserRole::FacultySupervisor, ['college_id' => $college->id]);
    $acme    = makeCompany(['name' => 'Acme']);
    $globex  = makeCompany(['name' => 'Globex']);
    $college->companies()->attach([$acme->id, $globex->id]);

    return compact('college', 'prog', 'coord', 'a', 'b', 'acme', 'globex');
}

it('assigns a company to a supervisor and their interns follow', function () {
    ['prog' => $prog, 'coord' => $coord, 'a' => $a, 'acme' => $acme, 'globex' => $globex] = ictSetup();
    $atAcme   = makeStudent(['program_id' => $prog->id, 'company_id' => $acme->id]);
    $atGlobex = makeStudent(['program_id' => $prog->id, 'company_id' => $globex->id]);

    $this->actingAs($coord)->put(route('college.faculty.companies', $a), ['company_ids' => [$acme->id]])->assertSessionHasNoErrors();

    expect($atAcme->fresh()->faculty_id)->toBe($a->id)->and($atGlobex->fresh()->faculty_id)->toBeNull()
        ->and($a->companies()->pluck('companies.id')->all())->toBe([$acme->id]);
});

it('moves a company from one supervisor to another', function () {
    ['prog' => $prog, 'coord' => $coord, 'a' => $a, 'b' => $b, 'acme' => $acme] = ictSetup();
    $s = makeStudent(['program_id' => $prog->id, 'company_id' => $acme->id]);

    $this->actingAs($coord)->put(route('college.faculty.companies', $a), ['company_ids' => [$acme->id]]);
    $this->actingAs($coord)->put(route('college.faculty.companies', $b), ['company_ids' => [$acme->id]]);

    expect($s->fresh()->faculty_id)->toBe($b->id)->and($a->companies()->count())->toBe(0)->and($b->companies()->count())->toBe(1);
});

it('releases interns when a company is unticked and ignores companies that are not partners', function () {
    ['prog' => $prog, 'coord' => $coord, 'a' => $a, 'acme' => $acme] = ictSetup();
    $stranger = makeCompany(['name' => 'Not a partner']);
    $s = makeStudent(['program_id' => $prog->id, 'company_id' => $acme->id]);

    $this->actingAs($coord)->put(route('college.faculty.companies', $a), ['company_ids' => [$acme->id, $stranger->id]]);
    expect($a->companies()->count())->toBe(1);

    $this->actingAs($coord)->put(route('college.faculty.companies', $a), ['company_ids' => []]);
    expect($s->fresh()->faculty_id)->toBeNull()->and($a->companies()->count())->toBe(0);
});

it('gives a newly placed intern the supervisor of the company', function () {
    ['prog' => $prog, 'a' => $a, 'acme' => $acme] = ictSetup();
    $a->companies()->attach($acme->id);
    $s = makeStudent(['program_id' => $prog->id]);

    $s->update(['company_id' => $acme->id]);
    FacultyAssignment::sync($s->fresh());

    expect($s->fresh()->faculty_id)->toBe($a->id);
});

it('shows the company list on the faculty page', function () {
    ['coord' => $coord, 'a' => $a] = ictSetup();

    $this->actingAs($coord)->get(route('college.faculty.index'))->assertOk()->assertSee('Companies followed')->assertSee('Acme')->assertSee('Globex');
});

it('opens the company details page', function () {
    $company = makeCompany(['name' => 'Detail Co', 'contact_email' => 'hi@detail.test', 'address' => '5 Elm St', 'agreement_type' => 'MOA']);
    makeStudent(['last_name' => 'Placed', 'company_id' => $company->id]);

    foreach ([UserRole::Administrator, UserRole::Coordinator, UserRole::FacultySupervisor] as $role) {
        $this->actingAs(makeUser($role))->get(route('companies.show', $company))->assertOk()->assertSee('Detail Co')->assertSee('hi@detail.test')->assertSee('5 Elm St');
    }
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('companies.show', $company))->assertSee('Placed');
    $this->actingAs(makeUser(UserRole::Student))->get(route('companies.show', $company))->assertForbidden();
});

it('shows a faculty supervisor only the interns they follow on the company page', function () {
    $company = makeCompany();
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['last_name' => 'Followed', 'company_id' => $company->id, 'faculty_id' => $faculty->id]);
    makeStudent(['last_name' => 'Elsewhere', 'company_id' => $company->id]);

    $this->actingAs($faculty)->get(route('companies.show', $company))->assertSee('Followed')->assertDontSee('Elsewhere');
});
