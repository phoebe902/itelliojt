<?php

use App\Enums\UserRole;

it('finds a student by first and last name together', function () {
    $s = makeStudent(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
    makeStudent(['first_name' => 'Maria', 'last_name' => 'Santos']);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('students.index', ['search' => 'juan cruz']))
        ->assertOk()->assertSee('Dela Cruz')->assertDontSee('Santos');
});

it('gives the top bar live results scoped to the role', function () {
    $company = makeCompany(['name' => 'Acme Labs']);
    $mine    = makeStudent(['first_name' => 'Ana', 'last_name' => 'Reyes', 'company_id' => $company->id]);
    makeStudent(['first_name' => 'Ana', 'last_name' => 'Lopez']);

    $coord = $this->actingAs(makeUser(UserRole::Coordinator))->getJson(route('search', ['q' => 'ana']))->assertOk();
    expect(collect($coord->json('results'))->where('group', 'Students'))->toHaveCount(2);

    $sup = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $res = $this->actingAs($sup)->getJson(route('search', ['q' => 'ana']))->assertOk()->json('results');
    expect($res)->toHaveCount(1)->and($res[0]['title'])->toBe($mine->full_name);

    $this->actingAs(makeUser(UserRole::Coordinator))->getJson(route('search', ['q' => 'a']))->assertOk()->assertJson(['results' => []]);
});

it('does not show other companies\' interns to a supervisor without a company', function () {
    makeStudent(['first_name' => 'Zed', 'last_name' => 'Unplaced']);

    $this->actingAs(makeUser(UserRole::CompanySupervisor))->get(route('dashboard'))->assertOk()->assertDontSee('Zed');
});

it('renders the overview for every role', function () {
    foreach ([UserRole::Administrator, UserRole::Coordinator, UserRole::FacultySupervisor, UserRole::CompanySupervisor] as $role) {
        $this->actingAs(makeUser($role, ['company_id' => makeCompany()->id]))->get(route('dashboard'))->assertOk();
    }
    [$intern] = makeIntern(['company_id' => makeCompany()->id]);
    $this->actingAs($intern)->get(route('dashboard'))->assertOk();
});

it('has no global search box in the top bar, only on pages that need one', function () {
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('dashboard'))->assertOk()->assertDontSee('aria-label="Search"', false);
    $this->actingAs($coord)->get(route('placements.index'))->assertOk()->assertSee('aria-label="Search"', false);
});
