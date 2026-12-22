<?php

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\Setting;
use App\Support\EvaluationCriteria;

/** A form payload as the admin editor posts it: two sections, 60% / 40% */
function formPayload(array $over = []): array
{
    return ['sections' => array_replace_recursive([
        ['key' => 'tasks', 'label' => 'Technical work', 'column' => 'Tasks', 'weight' => 60, 'items' => [
            ['key' => 'tasks_technology', 'label' => 'Uses technology well'],
            ['key' => '', 'label' => 'Writes clear documentation'],
        ]],
        ['key' => '', 'label' => 'Conduct', 'column' => 'Factors', 'weight' => 40, 'items' => [
            ['key' => '', 'label' => 'Punctuality'],
        ]],
    ], $over)];
}

function supervisorWithIntern(): array
{
    $company    = makeCompany();
    $supervisor = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $student    = makeStudent(['company_id' => $company->id, 'rendered_hours' => 100]);

    return [$supervisor, $student];
}

/** Rate every row of the current form 4 out of 5 and submit */
function submitEvaluation($test, $supervisor, $student, int $rating = 4)
{
    $keys = EvaluationCriteria::keys();

    return $test->actingAs($supervisor)->postJson(route('supervisor.evaluations.save', $student), [
        'ratings'  => array_fill_keys($keys, $rating),
        'outcomes' => array_fill_keys($keys, 'passed'),
        'suitability' => 'very_well', 'recommend' => 'yes', 'submit' => true,
    ]);
}

it('uses the ITIP-3 form until the administrator changes it', function () {
    expect(EvaluationCriteria::isCustomized())->toBeFalse()
        ->and(array_column(EvaluationCriteria::form(), 'weight'))->toBe([40, 40, 20])
        ->and(EvaluationCriteria::keys())->toContain('tasks_technology', 'perf_dependability', 'att_school');
});

it('lets coordinators, and not administrators, open the evaluation form editor', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('evaluation-form.edit'))->assertSuccessful()->assertSee('Evaluation form');
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('evaluation-form.edit'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::Administrator))->put(route('evaluation-form.update'), formPayload())->assertForbidden();
});

it('saves a custom form, keeps the keys of rows that were renamed and gives new rows their own', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->put(route('evaluation-form.update'), formPayload())->assertSessionHasNoErrors();

    $form = EvaluationCriteria::form();
    expect(EvaluationCriteria::isCustomized())->toBeTrue()
        ->and(collect($form)->pluck('label')->all())->toBe(['Technical work', 'Conduct'])
        ->and($form[0]['items'][0])->toBe(['key' => 'tasks_technology', 'label' => 'Uses technology well'])   // renamed, same key
        ->and($form[0]['items'][1]['key'])->toStartWith('r')                                                  // new row
        ->and(count(EvaluationCriteria::keys()))->toBe(3);
});

it('requires the section weights to add up to 100', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))
        ->put(route('evaluation-form.update'), formPayload([1 => ['weight' => 30]]))
        ->assertSessionHasErrors('sections');

    expect(EvaluationCriteria::isCustomized())->toBeFalse();
});

it('ignores blank rows and refuses a form with no rows', function () {
    $admin = makeUser(UserRole::Coordinator);

    $this->actingAs($admin)->put(route('evaluation-form.update'), formPayload([0 => ['items' => [1 => ['label' => '   ']]]]))->assertSessionHasNoErrors();
    expect(count(EvaluationCriteria::form()[0]['items']))->toBe(1);

    $empty = ['sections' => [['label' => 'Empty', 'column' => 'Factors', 'weight' => 100, 'items' => [['label' => '']]]]];
    $this->actingAs($admin)->put(route('evaluation-form.update'), $empty)->assertSessionHasErrors('sections');
});

it('shows the supervisor the new rows and scores with the new weights', function () {
    Setting::set('evaluation_form', json_encode(EvaluationCriteria::normalize(formPayload()['sections'])));
    [$supervisor, $student] = supervisorWithIntern();

    $this->actingAs($supervisor)->get(route('supervisor.evaluations.index'))->assertSuccessful()->assertSee('Writes clear documentation')->assertSee('Punctuality');

    // a rating on a row that no longer exists is dropped
    $keys = EvaluationCriteria::keys();
    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.save', $student), [
        'ratings' => [$keys[0] => 5, $keys[2] => 1, 'perf_dependability' => 5],
        'outcomes' => [$keys[0] => 'skilled', $keys[2] => 'passed'],
    ])->assertSuccessful();

    $evaluation = Evaluation::where('student_id', $student->id)->first();
    expect(array_keys($evaluation->ratings))->toBe([$keys[0], $keys[2]])
        ->and((float) $evaluation->score)->toBe(3.4);   // (5 x 60 + 1 x 40) / 100
});

it('needs every configured row before submitting', function () {
    Setting::set('evaluation_form', json_encode(EvaluationCriteria::normalize(formPayload()['sections'])));
    [$supervisor, $student] = supervisorWithIntern();
    $keys = EvaluationCriteria::keys();

    $this->actingAs($supervisor)->postJson(route('supervisor.evaluations.save', $student), [
        'ratings' => [$keys[0] => 4], 'outcomes' => [$keys[0] => 'passed'], 'suitability' => 'very_well', 'recommend' => 'yes', 'submit' => true,
    ])->assertStatus(422);

    submitEvaluation($this, $supervisor, $student)->assertSuccessful()->assertJson(['status' => 'submitted', 'score' => 4.0]);
});

it('keeps a submitted evaluation on the form it was filled in with', function () {
    [$supervisor, $student] = supervisorWithIntern();
    [$internUser]           = [makeUser(UserRole::Student, ['student_number' => $student->student_number])];

    submitEvaluation($this, $supervisor, $student)->assertSuccessful();

    // the administrator then replaces the form
    $this->actingAs(makeUser(UserRole::Coordinator))->put(route('evaluation-form.update'), formPayload())->assertSessionHasNoErrors();

    $this->actingAs($internUser)->get(route('student.evaluations.index'))
        ->assertSuccessful()->assertSee('Dependability')->assertDontSee('Writes clear documentation');

    // a new evaluation (another intern) uses the new form
    $other = makeStudent(['company_id' => $supervisor->company_id, 'rendered_hours' => 100]);
    $this->actingAs($supervisor)->get(route('supervisor.evaluations.index'))->assertSee('Writes clear documentation');
    submitEvaluation($this, $supervisor, $other)->assertSuccessful();
    expect(Evaluation::where('student_id', $other->id)->first()->details['form'][0]['label'])->toBe('Technical work');
});

it('freezes evaluations made before the form was ever changed', function () {
    $student = makeStudent();
    $legacy  = Evaluation::create([
        'student_id' => $student->id, 'term' => 'midterm', 'status' => 'submitted', 'score' => 4.0, 'submitted_on' => today(),
        'ratings' => ['perf_dependability' => 4], 'details' => ['outcomes' => ['perf_dependability' => 'passed']],
    ]);

    $this->actingAs(makeUser(UserRole::Coordinator))->put(route('evaluation-form.update'), formPayload())->assertSessionHasNoErrors();

    $labels = collect(EvaluationCriteria::all(EvaluationCriteria::formFor($legacy->fresh())))->pluck('label');
    expect($labels)->toContain('Dependability')->not->toContain('Punctuality');
});

it('resets to the ITIP-3 form', function () {
    $admin = makeUser(UserRole::Coordinator);
    $this->actingAs($admin)->put(route('evaluation-form.update'), formPayload());
    expect(EvaluationCriteria::isCustomized())->toBeTrue();

    $this->actingAs($admin)->post(route('evaluation-form.reset'))->assertRedirect(route('evaluation-form.edit'));
    expect(EvaluationCriteria::isCustomized())->toBeFalse();
});

it('counts analytics criteria under the names they had when rated', function () {
    [$supervisor, $student] = supervisorWithIntern();
    submitEvaluation($this, $supervisor, $student, 5)->assertSuccessful();
    $this->actingAs(makeUser(UserRole::Coordinator))->put(route('evaluation-form.update'), formPayload());

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('analytics.index'))->assertSuccessful()->assertSee('Dependability');
});
