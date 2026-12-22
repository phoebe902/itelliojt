<?php

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Support\Clearance;

function prog(string $code): Program
{
    return Program::create(['code' => $code, 'name' => "Program {$code}", 'required_hours' => 100, 'is_active' => true]);
}

function req(array $attrs = []): Requirement
{
    return Requirement::create(array_merge(['name' => 'Doc', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true], $attrs));
}

it('applies a requirement with no programs to everyone', function () {
    $r = req();
    expect($r->appliesToProgram(prog('A')->id))->toBeTrue()->and($r->appliesToProgram(null))->toBeTrue();
});

it('limits a requirement to the chosen programs', function () {
    [$a, $b] = [prog('A'), prog('B')];
    $r = req(['name' => 'OnlyA']);
    $r->programs()->sync([$a->id]);

    expect($r->fresh()->appliesToProgram($a->id))->toBeTrue()
        ->and($r->fresh()->appliesToProgram($b->id))->toBeFalse()
        ->and(Requirement::forProgram($a->id)->pluck('name')->all())->toContain('OnlyA')
        ->and(Requirement::forProgram($b->id)->pluck('name')->all())->not->toContain('OnlyA');
});

it('does not hold a student to a requirement of another program at clearance', function () {
    [$a, $b] = [prog('A'), prog('B')];
    req(['name' => 'OnlyA'])->programs()->sync([$a->id]);

    $inA = makeStudent(['program_id' => $a->id]);
    $inB = makeStudent(['program_id' => $b->id]);

    expect(Clearance::check($inA)['requirements']['ok'])->toBeFalse()
        ->and(Clearance::check($inB)['requirements']['ok'])->toBeTrue();
});

it('uses the program deadline when there is one', function () {
    [$a, $b] = [prog('A'), prog('B')];
    $r = req(['due_on' => '2027-06-30']);
    $r->programs()->sync([$a->id => ['due_on' => '2027-03-01'], $b->id => ['due_on' => null]]);
    $r = $r->fresh('programs');

    expect($r->dueOnFor(makeStudent(['program_id' => $a->id]))->toDateString())->toBe('2027-03-01')
        ->and($r->dueOnFor(makeStudent(['program_id' => $b->id]))->toDateString())->toBe('2027-06-30');
});

it('shows a student only the requirements of their program and blocks uploads to others', function () {
    [$a, $b] = [prog('A'), prog('B')];
    req(['name' => 'Everyone Form']);
    $onlyA = req(['name' => 'Alpha Only Form']);
    $onlyA->programs()->sync([$a->id]);

    [$userB] = makeIntern(['program_id' => $b->id]);
    $this->actingAs($userB)->get(route('student.requirements.index'))->assertOk()->assertSee('Everyone Form')->assertDontSee('Alpha Only Form');
    $this->actingAs($userB)->post(route('student.requirements.store', $onlyA), ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertForbidden();

    [$userA] = makeIntern(['program_id' => $a->id]);
    $this->actingAs($userA)->get(route('student.requirements.index'))->assertSee('Alpha Only Form');
});

it('lets the coordinator save programs and per-program deadlines', function () {
    [$a, $b] = [prog('A'), prog('B')];
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->post(route('requirements.store'), [
        'name' => 'Medical cert', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'due_on' => '2027-06-01',
        'is_required' => 1, 'programs' => [$a->id, $b->id], 'program_due' => [$a->id => '2027-02-01', $b->id => ''],
    ])->assertSessionHasNoErrors();

    $r = Requirement::where('name', 'Medical cert')->first()->load('programs');
    expect($r->programs->pluck('id')->all())->toEqualCanonicalizing([$a->id, $b->id])
        ->and($r->programs->firstWhere('id', $a->id)->pivot->due_on)->toContain('2027-02-01')
        ->and($r->programs->firstWhere('id', $b->id)->pivot->due_on)->toBeNull();

    // unticking everything makes it apply to all programs again
    $this->actingAs($coord)->put(route('requirements.update', $r), [
        'name' => 'Medical cert', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => 1,
    ])->assertSessionHasNoErrors();
    expect($r->fresh()->programs()->count())->toBe(0);
});

it('counts only applicable students on the coordinator requirements page', function () {
    $a = prog('AAA');
    makeStudent(['program_id' => $a->id]);
    makeStudent(['program_id' => prog('BBB')->id]);
    req(['name' => 'AOnly'])->programs()->sync([$a->id]);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('requirements.index'))->assertOk()->assertSee('AAA only');
});
