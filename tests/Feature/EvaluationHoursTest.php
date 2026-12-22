<?php

use App\Enums\UserRole;
use App\Models\Placement;

function hoursSetup(int $rendered): array
{
    $company = makeCompany();
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $student = makeStudent(['company_id' => $company->id, 'required_hours' => 100, 'rendered_hours' => $rendered]);

    return compact('company', 'sup', 'student');
}

it('keeps the evaluation closed until the intern completes the required hours', function () {
    ['sup' => $sup, 'student' => $student] = hoursSetup(60);

    $this->actingAs($sup)->postJson(route('supervisor.evaluations.save', $student), ['ratings' => [], 'submit' => false])
        ->assertStatus(422)->assertJsonFragment(['message' => "{$student->full_name} has not completed the required hours yet (40 to go). The evaluation opens once they do."]);

    $this->actingAs($sup)->get(route('supervisor.evaluations.index'))->assertOk()->assertSee('Evaluation opens when the intern completes the required hours.');
});

it('opens it once the hours are complete', function () {
    ['sup' => $sup, 'student' => $student] = hoursSetup(100);

    $this->actingAs($sup)->postJson(route('supervisor.evaluations.save', $student), ['ratings' => [], 'submit' => false])->assertSuccessful();
    expect($student->fresh()->hasCompletedHours())->toBeTrue();
});

it('does not treat a missing required-hours figure as completed', function () {
    expect(makeStudent(['required_hours' => 0, 'rendered_hours' => 0])->hasCompletedHours())->toBeFalse();
});
