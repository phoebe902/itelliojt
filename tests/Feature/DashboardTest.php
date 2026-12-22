<?php

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\College;
use App\Models\Program;
use App\Models\Requirement;
use App\Models\RequirementSubmission;

function dashboardWith(): array
{
    $ict = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $cte = College::create(['code' => 'CTE', 'name' => 'College of Teacher Education', 'required_hours' => 600]);
    $bsit = Program::create(['code' => 'BSIT', 'name' => 'BS IT', 'college_id' => $ict->id]);
    $beed = Program::create(['code' => 'BEED', 'name' => 'BEEd', 'college_id' => $cte->id]);

    makeStudent(['program_id' => $bsit->id, 'risk_level' => 'high', 'first_name' => 'Ict', 'last_name' => 'Risky']);
    makeStudent(['program_id' => $beed->id, 'risk_level' => 'high', 'first_name' => 'Teach', 'last_name' => 'Risky']);
    makeStudent(['program_id' => $beed->id, 'risk_level' => 'high', 'first_name' => 'Teach2', 'last_name' => 'Risky']);

    return compact('ict', 'cte');
}

it('renders an overview for every role', function (UserRole $role) {
    $user = makeUser($role);

    $this->actingAs($user)->get(route('dashboard'))->assertSuccessful()->assertSee('Needs your attention');
})->with([
    UserRole::Coordinator,
    UserRole::FacultySupervisor, UserRole::CompanySupervisor, UserRole::Student,
]);

it('shows the college health chart instead of the attention list for the administrator', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('dashboard'))
        ->assertSuccessful()->assertSee('College health')->assertDontSee('Needs your attention');
});

it('no longer offers a period filter or a trend chart', function () {
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('dashboard', ['period' => 'term']))
        ->assertSuccessful()->assertDontSee('Performance overview')->assertDontSee('name="period"', false);
});

// ---------------------------------------------------------------- administrator

it('lets the administrator see every college in one table', function () {
    dashboardWith();

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('dashboard'))
        ->assertSuccessful()->assertSee('CICT')->assertSee('CTE')->assertSee('Required hours');
});

it('lists what the administrator still has to do', function () {
    makeUser(UserRole::Coordinator, ['status' => 'pending']);
    makeUser(UserRole::Coordinator);   // active but no college
    $cx = College::create(['code' => 'CX', 'name' => 'College X', 'required_hours' => 486]);   // no coordinator
    makeStudent(['company_id' => makeCompany()->id]);        // a company with interns and no faculty supervisor

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('dashboard'))
        ->assertSee('Approve new accounts')
        ->assertSee('Assign coordinators to a college')
        ->assertSee('Colleges without a coordinator')
        ->assertSee('Companies without a faculty supervisor')
        ->assertSee('Back up the data');
});

it('flags recent deletions on the administrator dashboard and links to the filtered audit trail', function () {
    AuditLog::create(['event' => 'delete', 'action' => 'students.destroy', 'description' => 'Deleted a student', 'user_name' => 'Someone']);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('dashboard'))
        ->assertSee('Review recent deletions')
        ->assertSee(route('admin.audit.index', ['event' => 'delete']), false);
});

it('counts interns without a company for the administrator and links to the unplaced list', function () {
    makeStudent(['company_id' => null]);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('dashboard'))
        ->assertSee('Interns without a company')
        ->assertSee(route('students.index', ['company' => 'none']), false);
});

// ---------------------------------------------------------------- coordinator

it('shows a college coordinator only their own college\'s numbers', function () {
    ['ict' => $ict] = dashboardWith();
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);

    $this->actingAs($coord)->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('College of ICT')
        ->assertSee('Ict Risky')
        ->assertDontSee('Teach Risky')
        ->assertDontSee('Teach2 Risky');
});

it('links stat cards and attention items to the pages that do the work', function () {
    makeStudent(['company_id' => null]);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('dashboard'))
        ->assertSee(route('placements.index'), false)
        ->assertSee('Place unplaced students');
});

it('puts the oldest waiting document in the coordinator review queue', function () {
    $student = makeStudent();
    $req = Requirement::create(['name' => 'Waiver', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true]);
    RequirementSubmission::create(['requirement_id' => $req->id, 'student_id' => $student->id, 'period' => '', 'status' => 'submitted', 'file_path' => 'requirements/x.pdf', 'submitted_at' => now()->subDays(4)]);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('dashboard'))
        ->assertSee('Review requirement submissions')
        ->assertSee('Documents to validate')
        ->assertSee('Oldest has waited 4 days');
});

it('shows the coordinator a placement and requirements funnel per phase', function () {
    makeStudent(['company_id' => makeCompany()->id]);
    makeStudent(['company_id' => null]);

    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('dashboard'))
        ->assertSee('Placed with a company')->assertSee('1 of 2')
        ->assertSee('Before OJT')->assertSee('During OJT duty')->assertSee('After OJT duty');
});

it('warns a coordinator about placed interns who stopped logging attendance', function () {
    $company = makeCompany();
    makeStudent(['company_id' => $company->id, 'first_name' => 'Silent', 'last_name' => 'Intern']);
    $active = makeStudent(['company_id' => $company->id, 'first_name' => 'Active', 'last_name' => 'Intern']);
    AttendanceLog::create(['student_id' => $active->id, 'log_date' => today(), 'hours' => 8]);

    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($coord)->get(route('dashboard'))->assertSee('Interns not logging attendance');

    // the link behind it lists the silent intern only
    $this->actingAs($coord)->get(route('students.index', ['inactive' => 1]))
        ->assertSee('Silent Intern')->assertDontSee('Active Intern');
});

// ---------------------------------------------------------------- faculty supervisor

it('shows a faculty supervisor only assigned students', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['faculty_id' => $faculty->id, 'risk_level' => 'high', 'first_name' => 'Assigned', 'last_name' => 'One']);
    makeStudent(['risk_level' => 'high', 'first_name' => 'Other', 'last_name' => 'Two']);

    $this->actingAs($faculty)->get(route('dashboard'))->assertSee('Assigned One')->assertDontSee('Other Two');
});

it('asks a faculty supervisor for a monitoring report after 14 days without one', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['faculty_id' => $faculty->id, 'company_id' => makeCompany()->id]);

    $this->actingAs($faculty)->get(route('dashboard'))
        ->assertSee('Write a monitoring report')
        ->assertSee(route('monitoring-reports.index'), false);
});

it('filters the faculty list when a dashboard card is clicked', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    makeStudent(['faculty_id' => $faculty->id, 'risk_level' => 'high', 'first_name' => 'Risky', 'last_name' => 'One']);
    makeStudent(['faculty_id' => $faculty->id, 'risk_level' => 'on_track', 'first_name' => 'Fine', 'last_name' => 'Two']);

    $this->actingAs($faculty)->get(route('faculty.students.index', ['risk' => 'high']))
        ->assertSee('Risky One')->assertDontSee('Fine Two');

    $this->actingAs($faculty)->get(route('faculty.students.index', ['risk' => 'follow']))
        ->assertSee('Risky One')->assertDontSee('Fine Two');
});

// ---------------------------------------------------------------- company supervisor

it('shows a company supervisor only their own interns', function () {
    $company = makeCompany();
    makeStudent(['company_id' => $company->id, 'first_name' => 'Mine', 'last_name' => 'Intern']);
    makeStudent(['company_id' => makeCompany()->id, 'first_name' => 'Theirs', 'last_name' => 'Intern']);

    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]))->get(route('dashboard'))
        ->assertSee('Mine Intern')->assertDontSee('Theirs Intern')
        ->assertSee("Today's attendance")->assertSee('Hours this week');
});

it('shows a company supervisor the interns still waiting for an evaluation', function () {
    $company = makeCompany();
    makeStudent(['company_id' => $company->id, 'first_name' => 'Waiting', 'last_name' => 'Intern']);

    $this->actingAs(makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]))->get(route('dashboard'))
        ->assertSee('Not yet evaluated')->assertSee('Submit evaluations');
});

// ---------------------------------------------------------------- intern

it('shows an intern their own progress and the next thing to do', function () {
    [$user] = makeIntern(['required_hours' => 200, 'rendered_hours' => 50, 'company_id' => makeCompany()->id]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()->assertSee('25%')->assertSee('Clock in for today')
        ->assertSee('Projected completion')->assertSee('Milestones');
});

it('tells an intern without a placement what is going on', function () {
    [$user] = makeIntern();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSuccessful()->assertSee('Waiting for a placement')->assertSee('Not assigned yet');
});

it('shows an intern their assigned company and supervisor', function () {
    $company = makeCompany(['name' => 'Acme Software', 'supervisor_name' => 'Ms. Reyes']);
    [$user] = makeIntern(['company_id' => $company->id]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertSee('Acme Software')->assertSee('Ms. Reyes');
});

it('still renders when a builder leaves out its lists or sends null rows', function () {
    $this->actingAs(makeUser(UserRole::Coordinator));
    $base = ['role' => UserRole::Coordinator, 'name' => 'Ana', 'greeting' => 'Hello', 'college' => null];

    // nothing but a subtitle
    expect(view('dashboard', $base + ['ui' => ['subtitle' => 'Quiet day']])->render())
        ->toContain('Needs your attention');

    // a table whose rows are null shows its empty message instead of failing
    $ui = ['subtitle' => 'x', 'stats' => [], 'attention' => [], 'side' => null, 'blocks' => [
        ['type' => 'table', 'title' => 'Colleges', 'empty' => 'No colleges yet.', 'columns' => ['College'], 'rows' => null],
    ]];
    expect(view('dashboard', $base + ['ui' => $ui])->render())->toContain('No colleges yet.');
});
