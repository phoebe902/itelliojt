<?php

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Placement;

it('shows a company supervisor the profile of their own intern', function () {
    $company = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    [$internUser, $student] = makeIntern(['company_id' => $company->id, 'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'required_hours' => 100, 'rendered_hours' => 40]);
    Placement::create(['student_id' => $student->id, 'company_id' => $company->id, 'start_date' => today()->subWeek(), 'status' => 'active']);
    AttendanceLog::create(['student_id' => $student->id, 'log_date' => today()->subDay(), 'time_in' => '08:10:00', 'time_out' => '17:00:00', 'hours' => 8, 'status' => 'late']);

    $this->actingAs($sup)->get(route('supervisor.interns.show', $student->id))->assertOk()
        ->assertSee('Juan Dela Cruz')->assertSee($student->student_number)->assertSee('40 of 100')->assertSee('60 hours to go')->assertSee('Opens after 100 hours')
        ->assertDontSee('Risk');   // risk levels and coordinator notes stay with the school
});

it('does not show it to another company, to interns, or without a login', function () {
    $company = makeCompany();
    $student = makeStudent(['company_id' => $company->id]);
    $other   = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);
    [$intern] = makeIntern();

    $this->actingAs($other)->get(route('supervisor.interns.show', $student->id))->assertNotFound();
    $this->actingAs($intern)->get(route('supervisor.interns.show', $student->id))->assertForbidden();

    auth()->logout();
    $this->get(route('supervisor.interns.show', $student->id))->assertRedirect(route('login'));
});

it('links to the profile from the start dates and evaluation pages', function () {
    $company = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $student = makeStudent(['company_id' => $company->id]);

    $this->actingAs($sup)->get(route('supervisor.starts.index'))->assertOk()->assertSee(route('supervisor.interns.show', $student->id), false);
    $this->actingAs($sup)->get(route('supervisor.evaluations.index'))->assertOk()->assertSee(route('supervisor.interns.show', $student->id), false);
});
