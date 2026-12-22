<?php

use App\Enums\UserRole;

it('returns at most 15 matches for the student picker', function () {
    foreach (range(1, 20) as $i) {
        makeStudent(['first_name' => 'Lookup', 'last_name' => 'Person' . str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
    }
    $coord = makeUser(UserRole::Coordinator);

    $res = $this->actingAs($coord)->getJson(route('students.lookup', ['q' => 'Lookup']))->assertOk();

    expect($res->json('results'))->toHaveCount(15);
});

it('finds a student by name or student number', function () {
    $s = makeStudent(['first_name' => 'Zelda', 'last_name' => 'Quintero']);
    makeStudent(['first_name' => 'Other', 'last_name' => 'Person']);
    $coord = makeUser(UserRole::Coordinator);

    $byName = $this->actingAs($coord)->getJson(route('students.lookup', ['q' => 'quintero']))->json('results');
    $byNo   = $this->actingAs($coord)->getJson(route('students.lookup', ['q' => $s->student_number]))->json('results');

    expect($byName)->toHaveCount(1)->and($byName[0]['id'])->toBe($s->id)
        ->and(collect($byNo)->pluck('id'))->toContain($s->id);
});

it('keeps the picker to coordinators', function () {
    $this->actingAs(makeUser(UserRole::FacultySupervisor))->getJson(route('students.lookup'))->assertForbidden();
});

it('no longer puts every student into the placements page', function () {
    makeStudent(['first_name' => 'Hidden', 'last_name' => 'Fromlist']);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('placements.index'))
        ->assertOk()->assertDontSee('Fromlist');
});
