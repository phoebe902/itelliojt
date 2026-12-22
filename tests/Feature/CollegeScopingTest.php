<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Program;
use App\Models\Student;

function twoColleges(): array
{
    $ict = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $cte = College::create(['code' => 'CTE', 'name' => 'College of Teacher Education', 'required_hours' => 600]);

    $bsit = Program::create(['code' => 'BSIT', 'name' => 'BS IT', 'college_id' => $ict->id]);
    $beed = Program::create(['code' => 'BEED', 'name' => 'BEEd', 'college_id' => $cte->id, 'required_hours' => 720]);

    $a = makeStudent(['program_id' => $bsit->id, 'first_name' => 'Ict', 'last_name' => 'Student']);
    $b = makeStudent(['program_id' => $beed->id, 'first_name' => 'Teach', 'last_name' => 'Student']);

    return compact('ict', 'cte', 'bsit', 'beed', 'a', 'b');
}

it('uses the program hours, then the college hours, then the system default', function () {
    ['bsit' => $bsit, 'beed' => $beed] = twoColleges();

    expect($bsit->fresh()->hours)->toBe(486)    // follows its college
        ->and($beed->fresh()->hours)->toBe(720); // own figure wins
});

it('shows a college coordinator only the students of that college', function () {
    ['ict' => $ict, 'a' => $a, 'b' => $b] = twoColleges();
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);

    $this->actingAs($coord)->get(route('students.index'))->assertSee('Ict')->assertDontSee('Teach');
    $this->actingAs($coord)->get(route('students.show', $a))->assertSuccessful();
    $this->actingAs($coord)->get(route('students.show', $b))->assertNotFound();
});

it('cannot reach another college\'s records by id', function () {
    ['ict' => $ict, 'b' => $b] = twoColleges();
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);

    $this->actingAs($coord)->get(route('students.edit', $b))->assertNotFound();
    $this->actingAs($coord)->delete(route('students.destroy', $b))->assertNotFound();
    $this->actingAs($coord)->post(route('completion.complete', $b))->assertNotFound();
    expect(Student::withoutGlobalScopes()->whereKey($b->id)->exists())->toBeTrue();
});

it('lets a coordinator add students only to programs of their own college', function () {
    ['ict' => $ict, 'bsit' => $bsit, 'beed' => $beed] = twoColleges();
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);
    $row = ['student_number' => 'X-1', 'first_name' => 'New', 'last_name' => 'One', 'required_hours' => 486];

    $this->actingAs($coord)->post(route('students.store'), $row + ['program_id' => $beed->id])->assertSessionHasErrors('program_id');
    $this->actingAs($coord)->post(route('students.store'), $row + ['program_id' => $bsit->id])->assertRedirect();
    expect(Student::withoutGlobalScopes()->where('student_number', 'X-1')->exists())->toBeTrue();
});

it('does not take a faculty supervisor from the student form (it follows the company)', function () {
    ['bsit' => $bsit, 'beed' => $beed] = twoColleges();
    $admin   = makeUser(UserRole::Administrator);
    $faculty = makeUser(UserRole::FacultySupervisor);
    $faculty->programs()->attach($bsit->id);
    $row = ['student_number' => 'X-2', 'first_name' => 'New', 'last_name' => 'Two', 'required_hours' => 486, 'faculty_id' => $faculty->id];

    $this->actingAs($admin)->post(route('students.store'), $row + ['program_id' => $bsit->id])->assertRedirect();
    expect(Student::withoutGlobalScopes()->where('student_number', 'X-2')->value('faculty_id'))->toBeNull();
});

it('leaves administrators and unassigned coordinators with the full view', function () {
    twoColleges();

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('students.index'))->assertSee('Ict')->assertSee('Teach');
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('students.index'))->assertSee('Ict')->assertSee('Teach');
});

it('hides other colleges\' uploaded files from a coordinator', function () {
    ['ict' => $ict, 'b' => $b] = twoColleges();
    \Illuminate\Support\Facades\Storage::fake('local');
    \Illuminate\Support\Facades\Storage::disk('local')->put('requirements/x.pdf', '%PDF-1.4');
    $req = \App\Models\Requirement::create(['name' => 'W', 'phase' => 'before', 'type' => 'document', 'recurrence' => 'none', 'is_required' => true]);
    $sub = \App\Models\RequirementSubmission::create(['requirement_id' => $req->id, 'student_id' => $b->id, 'period' => '', 'status' => 'submitted', 'file_path' => 'requirements/x.pdf', 'submitted_at' => now()]);

    $this->actingAs(makeUser(UserRole::Coordinator, ['college_id' => $ict->id]))->get(route('files.show', ['requirement', $sub->id]))->assertNotFound();
});

it('lets the administrator manage colleges and assign coordinators', function () {
    $admin = makeUser(UserRole::Administrator);
    $coord = makeUser(UserRole::Coordinator);

    $this->actingAs($admin)->post(route('admin.colleges.store'), [
        'code' => 'cict', 'name' => 'College of ICT', 'required_hours' => 500, 'is_active' => 1, 'staff' => [$coord->id],
    ])->assertSessionHas('status');

    $college = College::firstWhere('code', 'CICT');
    expect($college->required_hours)->toBe(500)->and($coord->fresh()->college_id)->toBe($college->id);

    $this->actingAs($admin)->get(route('admin.colleges.index'))->assertSuccessful()->assertSee('College of ICT');
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('admin.colleges.index'))->assertForbidden();
});

it('changes current students\' hours when the college hours change and the box is ticked', function () {
    ['ict' => $ict, 'a' => $a] = twoColleges();
    $a->update(['required_hours' => 486]);

    $this->actingAs(makeUser(UserRole::Administrator))->put(route('admin.colleges.update', $ict), [
        'code' => 'CICT', 'name' => $ict->name, 'required_hours' => 540, 'is_active' => 1, 'apply_to_students' => 1,
    ])->assertSessionHas('status');

    expect($a->fresh()->required_hours)->toBe(540);
});

it('keeps a college with programs from being deleted', function () {
    ['ict' => $ict] = twoColleges();

    $this->actingAs(makeUser(UserRole::Administrator))->delete(route('admin.colleges.destroy', $ict))->assertSessionHas('error');
    expect(College::whereKey($ict->id)->exists())->toBeTrue();
});

it('keeps the top-bar search inside the coordinator\'s college', function () {
    ['ict' => $ict] = twoColleges();
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);

    $this->actingAs($coord)->getJson(route('search', ['q' => 'Student']))->assertSuccessful()
        ->assertSee('Ict')->assertDontSee('Teach');
});
