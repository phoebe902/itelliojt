<?php

use App\Enums\UserRole;
use App\Models\Company;

it('saves contact and agreement details from the coordinator form', function () {
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->post(route('companies.store'), [
        'name' => 'Acme', 'capacity' => 3, 'is_active' => 1,
        'contact_email' => 'hr@acme.test', 'contact_phone' => '0917 000 0000', 'address' => '1 Main St',
        'agreement_type' => 'MOA', 'agreement_start' => '2026-01-01', 'agreement_end' => '2027-01-01', 'partnership_notes' => 'Renew yearly',
    ])->assertRedirect(route('companies.index'));

    $c = Company::where('name', 'Acme')->first();
    expect($c->contact_email)->toBe('hr@acme.test')->and($c->agreement_type)->toBe('MOA')
        ->and($c->agreement_end->toDateString())->toBe('2027-01-01');
});

it('rejects an agreement that ends before it starts or a bad email', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->post(route('companies.store'), [
        'name' => 'Bad', 'capacity' => 1, 'contact_email' => 'nope',
        'agreement_start' => '2026-06-01', 'agreement_end' => '2026-01-01',
    ])->assertSessionHasErrors(['contact_email', 'agreement_end']);
});

it('works out the agreement status', function () {
    expect(makeCompany()->agreement_status)->toBe('none');
    expect(makeCompany(['agreement_type' => 'MOA', 'agreement_end' => today()->subDay()])->agreement_status)->toBe('expired');
    expect(makeCompany(['agreement_type' => 'MOA', 'agreement_end' => today()->addDays(30)])->agreement_status)->toBe('expiring');
    expect(makeCompany(['agreement_type' => 'MOA', 'agreement_end' => today()->addYear()])->agreement_status)->toBe('active');
    expect(makeCompany(['agreement_type' => 'MOU'])->agreement_status)->toBe('active');
});

it('shows contact details and agreement status on the partner list', function () {
    makeCompany(['name' => 'Showcase Inc', 'contact_email' => 'hello@showcase.test', 'address' => '9 Pine Rd', 'agreement_type' => 'MOA', 'agreement_end' => today()->subDay()]);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('companies.index'))
        ->assertOk()->assertSee('hello@showcase.test')->assertSee('9 Pine Rd')->assertSee('expired');
});

it('lets a company supervisor update contact details but not the agreement', function () {
    $company = makeCompany(['agreement_type' => 'MOA']);
    $sup = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->put(route('supervisor.company.update'), [
        'name' => $company->name, 'work_mode' => 'Hybrid', 'contact_email' => 'me@co.test', 'contact_phone' => '123', 'address' => 'Somewhere', 'open_slots' => 2,
        'agreement_type' => 'Other', 'agreement_end' => '2030-01-01',
    ])->assertSessionHasNoErrors();

    $company->refresh();
    expect($company->contact_email)->toBe('me@co.test')->and($company->agreement_type)->toBe('MOA')->and($company->agreement_end)->toBeNull();
});

it('lets a company supervisor set how many slots are open, on top of the interns already placed', function () {
    $company = makeCompany(['capacity' => 1]);
    makeStudent(['company_id' => $company->id]);
    makeStudent(['company_id' => $company->id]);
    $sup = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $base = ['name' => $company->name, 'work_mode' => 'Hybrid'];

    $this->actingAs($sup)->get(route('supervisor.company.edit'))->assertOk()->assertSee('Open slots for interns');

    $this->actingAs($sup)->put(route('supervisor.company.update'), $base + ['open_slots' => 3])->assertSessionHasNoErrors();
    expect($company->fresh()->capacity)->toBe(5);   // 2 placed + 3 open

    $this->actingAs($sup)->put(route('supervisor.company.update'), $base + ['open_slots' => 0])->assertSessionHasNoErrors();
    expect($company->fresh()->capacity)->toBe(2);

    $this->actingAs($sup)->put(route('supervisor.company.update'), $base + ['open_slots' => -1])->assertSessionHasErrors('open_slots');
    $this->actingAs($sup)->put(route('supervisor.company.update'), $base)->assertSessionHasErrors('open_slots');
});
