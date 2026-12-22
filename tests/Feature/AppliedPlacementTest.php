<?php

it('hides the Apply buttons once a student is assigned to a company, and refuses a late application', function () {
    $company = makeCompany();
    [$user, $student] = makeIntern(['company_id' => $company->id]);

    $this->actingAs($user)->get(route('student.companies.index'))->assertOk()
        ->assertDontSee('Apply to this company')->assertDontSee('>Apply</button>', false);

    $this->actingAs($user)->postJson(route('student.companies.apply', makeCompany()), [])->assertStatus(422)
        ->assertJsonPath('message', 'You are already assigned to a company, so you cannot apply to another one.');
});
