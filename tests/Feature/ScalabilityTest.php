<?php

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Support\Clearance;
use Illuminate\Support\Facades\DB;

it('looks students up by name or number, a few at a time', function () {
    foreach (range(1, 30) as $i) {
        makeStudent(['first_name' => 'Maria', 'last_name' => sprintf('Lookup%02d', $i)]);
    }
    makeStudent(['first_name' => 'Zed', 'last_name' => 'Unique']);
    $coord = makeUser(UserRole::Coordinator);

    $json = $this->actingAs($coord)->getJson(route('students.lookup', ['q' => 'maria']))->assertOk()->json();
    expect($json)->toHaveCount(15)->and($json[0])->toHaveKeys(['id', 'label', 'note']);

    $this->actingAs($coord)->getJson(route('students.lookup', ['q' => 'unique']))->assertOk()->assertJsonCount(1)->assertJsonPath('0.label', 'Unique, Zed');
});

it('only offers unplaced students when asked', function () {
    makeStudent(['last_name' => 'Placed', 'company_id' => makeCompany()->id]);
    makeStudent(['last_name' => 'Waiting']);

    $this->actingAs(makeUser(UserRole::Coordinator))->getJson(route('students.lookup', ['unplaced' => 1]))->assertOk()
        ->assertJsonCount(1)->assertJsonPath('0.label', 'Waiting, ' . \App\Models\Student::where('last_name', 'Waiting')->value('first_name'));
});

it('keeps the student lookup away from students and company supervisors', function () {
    $this->actingAs(makeUser(UserRole::Student))->getJson(route('students.lookup'))->assertForbidden();
    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]))->getJson(route('students.lookup'))->assertForbidden();
});

it('no longer puts every student into the placement page', function () {
    foreach (range(1, 40) as $i) {
        makeStudent(['last_name' => sprintf('Crowd%02d', $i)]);
    }

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('placements.index'))->assertOk()->assertDontSee('Crowd07');
});

it('gives the same clearance for one student or a batch', function () {
    $req = Requirement::create(['name' => 'Waiver', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true]);
    $done = makeStudent(['required_hours' => 10, 'rendered_hours' => 10]);
    $todo = makeStudent(['required_hours' => 10, 'rendered_hours' => 3]);
    RequirementSubmission::create(['requirement_id' => $req->id, 'student_id' => $done->id, 'period' => '', 'status' => 'approved']);

    $many = Clearance::checkMany(collect([$done, $todo]));

    expect($many[$done->id]['requirements']['ok'])->toBeTrue()->and($many[$done->id]['hours']['ok'])->toBeTrue()
        ->and($many[$todo->id]['requirements']['ok'])->toBeFalse()->and($many[$todo->id]['ready'])->toBeFalse()
        ->and(Clearance::check($done))->toEqual($many[$done->id]);
});

it('builds the completion report with a fixed number of queries', function () {
    Requirement::create(['name' => 'Waiver', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true]);
    foreach (range(1, 25) as $i) {
        makeStudent();
    }
    $coord = makeUser(UserRole::Coordinator);

    DB::enableQueryLog();
    $this->actingAs($coord)->get(route('reports.download', ['report' => 'completion', 'format' => 'csv']))->assertOk()->streamedContent();
    $queries = count(DB::getQueryLog());

    expect($queries)->toBeLessThan(40);   // was about 3 per student before
});

it('pages the completion list', function () {
    foreach (range(1, 30) as $i) {
        makeStudent(['last_name' => sprintf('Done%02d', $i)]);
    }
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('completion.index'))->assertOk()->assertSee('Done01')->assertDontSee('Done30');
    $this->actingAs($coord)->get(route('completion.index', ['page' => 2]))->assertOk()->assertSee('Done30');
});

it('caps the requirements attention list and says so', function () {
    Requirement::create(['name' => 'Waiver', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true]);
    foreach (range(1, 310) as $i) {
        makeStudent(['last_name' => sprintf('Att%03d', $i)]);
    }

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('requirements.index'))->assertOk()
        ->assertSee('Showing the first 300 of 310');
});
