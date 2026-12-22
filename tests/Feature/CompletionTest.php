<?php

use App\Enums\UserRole;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Support\Clearance;

function requirement_(array $attrs = []): Requirement
{
    return Requirement::create(array_merge(['name' => 'Waiver', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true], $attrs));
}

function clear_(\App\Models\Student $s, Requirement $r): void
{
    RequirementSubmission::create(['requirement_id' => $r->id, 'student_id' => $s->id, 'period' => '', 'status' => 'approved']);
    Evaluation::create(['student_id' => $s->id, 'term' => 'midterm', 'status' => 'submitted']);
}

it('is ready only when hours, requirements and evaluation are all met', function () {
    $s = makeStudent(['required_hours' => 100, 'rendered_hours' => 100]);
    $r = requirement_();

    expect(Clearance::check($s)['ready'])->toBeFalse()
        ->and(Clearance::check($s)['requirements']['ok'])->toBeFalse()
        ->and(Clearance::check($s)['evaluation']['ok'])->toBeFalse();

    clear_($s, $r);

    expect(Clearance::check($s->fresh())['ready'])->toBeTrue();
});

it('is not ready when hours are short', function () {
    $s = makeStudent(['required_hours' => 100, 'rendered_hours' => 99]);
    clear_($s, requirement_());

    expect(Clearance::check($s)['hours']['ok'])->toBeFalse()
        ->and(Clearance::check($s)['ready'])->toBeFalse();
});

it('does not count a pending evaluation', function () {
    $s = makeStudent(['required_hours' => 100, 'rendered_hours' => 100]);
    Evaluation::create(['student_id' => $s->id, 'term' => 'midterm', 'status' => 'pending']);

    expect(Clearance::check($s)['evaluation']['ok'])->toBeFalse();
});

it('refuses to complete a student who is not ready', function () {
    $s = makeStudent(['required_hours' => 100, 'rendered_hours' => 10]);

    $this->actingAs(makeUser(UserRole::Coordinator))->post(route('completion.complete', $s))->assertSessionHas('error');

    expect($s->fresh()->completed_at)->toBeNull();
});

it('completes a ready student, closes the placement and records who did it', function () {
    $coordinator = makeUser(UserRole::Coordinator);
    $company     = makeCompany();
    $s           = makeStudent(['required_hours' => 100, 'rendered_hours' => 100, 'company_id' => $company->id]);
    clear_($s, requirement_());
    $placement = Placement::create(['student_id' => $s->id, 'company_id' => $company->id, 'start_date' => today()->subDays(60), 'status' => 'active']);

    $this->actingAs($coordinator)->post(route('completion.complete', $s))->assertSessionHas('status');

    $s->refresh();
    expect($s->completed_at)->not->toBeNull()
        ->and($s->completed_by)->toBe($coordinator->id)
        ->and($placement->fresh()->status)->toBe('completed');
});

it('lets the coordinator reopen a completed record', function () {
    $s = makeStudent();
    $s->forceFill(['completed_at' => now()])->save();

    $this->actingAs(makeUser(UserRole::Coordinator))->patch(route('completion.reopen', $s))->assertSessionHas('status');

    expect($s->fresh()->completed_at)->toBeNull();
});
