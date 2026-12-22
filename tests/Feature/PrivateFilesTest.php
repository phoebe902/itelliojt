<?php

use App\Enums\UserRole;
use App\Models\RequirementSubmission;
use App\Models\Requirement;
use Illuminate\Support\Facades\Storage;

function uploaded_(\App\Models\Student $s): RequirementSubmission
{
    Storage::fake('local');
    Storage::disk('local')->put("requirements/{$s->id}/waiver.pdf", '%PDF-1.4 test');

    $r = Requirement::create(['name' => 'Waiver', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true]);

    return RequirementSubmission::create([
        'requirement_id' => $r->id, 'student_id' => $s->id, 'period' => '', 'status' => 'submitted',
        'file_path' => "requirements/{$s->id}/waiver.pdf", 'submitted_at' => now(),
    ]);
}

it('lets the owner and staff open a requirement file', function () {
    [$owner, $student] = makeIntern();
    $sub = uploaded_($student);

    $this->actingAs($owner)->get(route('files.show', ['requirement', $sub->id]))->assertSuccessful();
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('files.show', ['requirement', $sub->id]))->assertSuccessful();
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('files.show', ['requirement', $sub->id]))->assertSuccessful();
});

it('keeps requirement files from other students', function () {
    [, $student] = makeIntern();
    [$stranger]  = makeIntern();
    $sub = uploaded_($student);

    $this->actingAs($stranger)->get(route('files.show', ['requirement', $sub->id]))->assertForbidden();
});

it('only lets faculty open files of their own students', function () {
    $faculty = makeUser(UserRole::FacultySupervisor);
    $mine    = makeStudent(['faculty_id' => $faculty->id]);
    $other   = makeStudent();
    $a = uploaded_($mine);
    $b = uploaded_($other);

    $this->actingAs($faculty)->get(route('files.show', ['requirement', $a->id]))->assertSuccessful();
    $this->actingAs($faculty)->get(route('files.show', ['requirement', $b->id]))->assertForbidden();
});

it('never shows requirement documents to company supervisors', function () {
    $company = makeCompany();
    $student = makeStudent(['company_id' => $company->id]);
    $sub     = uploaded_($student);
    $sup     = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);

    $this->actingAs($sup)->get(route('files.show', ['requirement', $sub->id]))->assertForbidden();
});

it('shows task proof to the supervisor of the same company only', function () {
    $company = makeCompany();
    $student = makeStudent(['company_id' => $company->id]);
    Storage::fake('local');
    Storage::disk('local')->put("task-proofs/{$student->id}/proof.pdf", '%PDF-1.4 proof');
    $task = \App\Models\WeeklyTask::create([
        'student_id' => $student->id, 'week_no' => 1, 'title' => 'Week 1', 'starts_on' => today()->startOfWeek(), 'due_on' => today()->endOfWeek(),
        'hours' => 40, 'status' => 'submitted', 'proof_type' => 'file_or_link', 'proof_path' => "task-proofs/{$student->id}/proof.pdf",
    ]);

    $same  = makeUser(UserRole::CompanySupervisor, ['company_id' => $company->id]);
    $other = makeUser(UserRole::CompanySupervisor, ['company_id' => makeCompany()->id]);

    $this->actingAs($same)->get(route('files.show', ['task', $task->id]))->assertSuccessful();
    $this->actingAs($other)->get(route('files.show', ['task', $task->id]))->assertForbidden();
});

it('needs a signed-in user', function () {
    $this->get('/files/requirement/1')->assertRedirect(route('login'));
});

it('answers 404 when the file is gone', function () {
    [$owner, $student] = makeIntern();
    $sub = uploaded_($student);
    Storage::disk('local')->delete($sub->file_path);

    $this->actingAs($owner)->get(route('files.show', ['requirement', $sub->id]))->assertNotFound();
});
