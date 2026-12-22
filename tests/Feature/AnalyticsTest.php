<?php

use App\Enums\UserRole;
use App\Models\ActionPlan;
use App\Models\College;
use App\Models\Evaluation;
use App\Models\Program;
use App\Models\RiskSnapshot;

function analyticsCohort(): array
{
    $bsit = Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
    $bscs = Program::create(['code' => 'BSCS', 'name' => 'BS Computer Science']);
    $company = makeCompany(['name' => 'Vertex Labs']);

    $a = makeStudent(['first_name' => 'Ana', 'last_name' => 'Ontrack', 'program_id' => $bsit->id, 'company_id' => $company->id, 'required_hours' => 100, 'rendered_hours' => 80, 'risk_level' => 'on_track']);
    $b = makeStudent(['first_name' => 'Ben', 'last_name' => 'Risky', 'program_id' => $bsit->id, 'company_id' => $company->id, 'required_hours' => 100, 'rendered_hours' => 20, 'risk_level' => 'high']);
    $c = makeStudent(['first_name' => 'Cara', 'last_name' => 'Cs', 'program_id' => $bscs->id, 'required_hours' => 100, 'rendered_hours' => 50, 'risk_level' => 'medium']);

    RiskSnapshot::create(['student_id' => $b->id, 'snapshot_date' => today(), 'level' => 'high', 'score' => 82,
        'reasons' => [['key' => 'pace', 'label' => 'Far behind the needed pace', 'detail' => '', 'weight' => 50]]]);

    return compact('bsit', 'bscs', 'a', 'b', 'c', 'company');
}

it('shows the key figures, risk reasons and who needs help', function () {
    analyticsCohort();

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('analytics.index'))
        ->assertSuccessful()
        ->assertSee('Far behind the needed pace')
        ->assertSee('Ben Risky')
        ->assertSee('Risk score 82')
        ->assertSee('Vertex Labs')
        ->assertSee('BS Computer Science');
});

it('filters by program', function () {
    ['bsit' => $bsit] = analyticsCohort();

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('analytics.index', ['program' => $bsit->id]))
        ->assertSuccessful()->assertSee('Ben Risky')->assertDontSee('BS Computer Science</p>', false);
});

it('exports one row per student as CSV and defuses spreadsheet formulas', function () {
    ['a' => $a] = analyticsCohort();
    $a->update(['first_name' => '=SUM(1)']);
    Evaluation::create(['student_id' => $a->id, 'term' => 'midterm', 'status' => 'submitted', 'score' => 4.5, 'ratings' => ['technical' => 5], 'submitted_on' => today()]);

    $response = $this->actingAs(makeUser(UserRole::Coordinator))->get(route('analytics.export'));
    $response->assertSuccessful();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Student number')->toContain('Ben Risky')->toContain("'=SUM(1) Ontrack")
        ->and(substr_count(trim($csv), "\n"))->toBe(3)          // header + 3 students
        ->and($csv)->toContain('4.5');                          // Ana's evaluation average
});

it('shows faculty only their own students', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['first_name' => 'Mine', 'last_name' => 'Intern', 'faculty_id' => $faculty->id, 'risk_level' => 'high']);
    makeStudent(['first_name' => 'Theirs', 'last_name' => 'Intern', 'faculty_id' => makeUser(UserRole::FacultySupervisor)->id, 'risk_level' => 'high']);

    $this->actingAs($faculty)->get(route('analytics.index'))->assertSuccessful()->assertSee('Mine Intern')->assertDontSee('Theirs Intern');
    expect($this->actingAs($faculty)->get(route('analytics.export'))->streamedContent())->toContain('Mine Intern')->not->toContain('Theirs Intern');
});

it('keeps a college coordinator inside their own college', function () {
    $ict = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $cte = College::create(['code' => 'CTE', 'name' => 'College of Teacher Education', 'required_hours' => 600]);
    $bsit = Program::create(['code' => 'BSIT', 'name' => 'BS IT', 'college_id' => $ict->id]);
    $beed = Program::create(['code' => 'BEED', 'name' => 'BEEd', 'college_id' => $cte->id]);
    makeStudent(['first_name' => 'Ict', 'last_name' => 'Student', 'program_id' => $bsit->id, 'risk_level' => 'high']);
    makeStudent(['first_name' => 'Teach', 'last_name' => 'Student', 'program_id' => $beed->id, 'risk_level' => 'high']);

    $this->actingAs(makeUser(UserRole::Coordinator, ['college_id' => $ict->id]))->get(route('analytics.index'))
        ->assertSuccessful()->assertSee('Ict Student')->assertDontSee('Teach Student');
});

it('reports how often action plans helped', function () {
    ['a' => $a, 'b' => $b] = analyticsCohort();
    foreach ([[$a, 'helped'], [$b, 'not_helped'], [$a, 'helped']] as [$s, $outcome]) {
        ActionPlan::create(['student_id' => $s->id, 'status' => 'completed', 'level_at_start' => 'high', 'started_on' => today()->subDays(10), 'review_on' => today(), 'outcome' => $outcome]);
    }

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('analytics.index'))->assertSee('67%');
});

it('shows an empty state with no students and rejects odd periods safely', function () {
    $user = makeUser(UserRole::Administrator);

    $this->actingAs($user)->get(route('analytics.index'))->assertSuccessful()->assertSee('No students to analyze yet');
    analyticsCohort();
    $this->actingAs($user)->get(route('analytics.index', ['weeks' => 999, 'program' => 'abc']))->assertSuccessful()->assertSee('Last 8 weeks');
});

it('shows the administrator every college and keeps interns out', function () {
    analyticsCohort();
    [$intern] = makeIntern();
    $admin = makeUser(UserRole::Administrator);

    $this->actingAs($admin)->get(route('analytics.index'))->assertSuccessful()->assertSee('Ana Ontrack')->assertSee('Ben Risky');
    expect($this->actingAs($admin)->get(route('analytics.export'))->streamedContent())->toContain('Cara Cs');
    $this->actingAs($intern)->get(route('analytics.index'))->assertForbidden();
});
