<?php

use App\Enums\UserRole;

it('lists the intern menu in the order an internship goes, under short headings', function () {
    [$intern] = makeIntern();

    $html = $this->actingAs($intern)->get(route('dashboard'))->assertOk()->getContent();

    foreach (['Placement', 'Daily work', 'My performance'] as $heading) {
        expect($html)->toContain($heading);
    }

    $order = ['Overview', 'Requirements', 'Companies', 'Attendance', 'Tasks', 'Accomplishment', 'Progress', 'Evaluations', 'Action plan', 'Notifications', 'Account'];
    $last = -1;
    foreach ($order as $label) {
        $at = strpos($html, '<span class="flex-1">' . $label . '</span>');
        expect($at)->not->toBeFalse()->and($at)->toBeGreaterThan($last);
        $last = $at;
    }
});

it('loads the confirmation and loading helpers on signed-in pages, but no confirmation on the sign-in page', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('dashboard'))->assertOk()->assertSee('id="ojt-confirm"', false)->assertSee('ojt-bar', false);

    auth()->logout();
    $this->get(route('login'))->assertOk()->assertSee('ojt-bar', false)->assertDontSee('id="ojt-confirm"', false);
});

it('uses the university name on the weekly report form', function () {
    [$intern] = makeIntern();

    $this->actingAs($intern)->get(route('student.accomplishment.index'))->assertOk()
        ->assertSee('UNIVERSITY OF NORTHWESTERN MINDANAO')->assertDontSee('STATE COLLEGE OF SCIENCE AND TECHNOLOGY');
});
