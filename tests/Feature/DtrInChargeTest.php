<?php

use App\Support\DtrPdf;

it('prints the company supervisor under "In Charge" unless the intern typed another name', function () {
    $company = makeCompany(['supervisor_name' => 'Juan Dela Cruz']);
    $s       = makeStudent(['company_id' => $company->id]);

    expect(DtrPdf::inCharge($s))->toBe('Juan Dela Cruz')
        ->and(DtrPdf::inCharge($s, '   '))->toBe('Juan Dela Cruz')
        ->and(DtrPdf::inCharge($s, ' Maria Santos '))->toBe('Maria Santos');
});

it('lets the intern change the In Charge name on the DTR preview, starting from the supervisor', function () {
    $company = makeCompany(['supervisor_name' => 'Juan Dela Cruz']);
    [$user]  = makeIntern(['company_id' => $company->id]);

    $this->actingAs($user)->get(route('student.attendance.dtr.preview'))
        ->assertSuccessful()->assertSee('In Charge')->assertSee('Juan Dela Cruz');

    $this->actingAs($user)->get(route('student.attendance.dtr.preview', ['in_charge' => 'Maria Santos']))
        ->assertSuccessful()->assertSee('Maria Santos');

    $this->actingAs($user)->get(route('student.attendance.dtr.preview', ['in_charge' => str_repeat('x', 121)]))->assertSessionHasErrors('in_charge');
});

it('no longer asks the company for a DTR In Charge name', function () {
    $company = makeCompany(['supervisor_name' => 'Juan Dela Cruz']);
    $sup     = makeUser(\App\Enums\UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->get(route('supervisor.company.edit'))->assertSuccessful()->assertDontSee('In Charge');
});
