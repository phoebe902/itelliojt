<?php

use App\Enums\UserRole;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function csvUpload(string $body): UploadedFile
{
    return UploadedFile::fake()->createWithContent('students.csv', $body);
}

it('lets only the administrator import eligible students', function () {
    $csv = "student_number,first_name,last_name\n2024-1,Ana,Reyes\n";

    $this->actingAs(makeUser(UserRole::Coordinator))->post(route('admin.students.import.store'), ['file' => csvUpload($csv)])->assertForbidden();
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.students.import'))->assertRedirect(route('students.index'));
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.students.import.template'))->assertSuccessful();
});

it('imports valid rows, skips known students and reports bad rows', function () {
    Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'required_hours' => 300, 'is_active' => true]);
    makeStudent(['student_number' => '2024-0002']);

    $csv = "\xEF\xBB\xBFStudent Number,First Name,Last Name,Program,Required Hours\n"
         . "2024-0001,Ana,Reyes,BSIT,\n"
         . "2024-0002,Already,There,,\n"
         . "2024-0003,,NoFirst,,\n"
         . "2024-0004,Bad,Program,XYZ,\n"
         . "2024-0001,Dup,InFile,,\n"
         . "2024-0005,Hours,Custom,BSIT,120\n";

    $this->actingAs(makeUser(UserRole::Administrator))
        ->post(route('admin.students.import.store'), ['file' => csvUpload($csv)])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 2 && $r['skipped'] === 1 && count($r['errors']) === 3);

    $ana = Student::where('student_number', '2024-0001')->first();
    expect($ana->required_hours)->toBe(300)->and($ana->program?->code)->toBe('BSIT')
        ->and(Student::where('student_number', '2024-0005')->value('required_hours'))->toBe(120);
});

it('needs a program on every row, because it decides the college and hours', function () {
    $csv = "student_number,first_name,last_name,program\n2024-0007,No,Program,\n";

    $this->actingAs(makeUser(UserRole::Administrator))
        ->post(route('admin.students.import.store'), ['file' => csvUpload($csv)])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 0 && count($r['errors']) === 1);
});

it('rejects a file without the required columns', function () {
    $this->actingAs(makeUser(UserRole::Administrator))
        ->post(route('admin.students.import.store'), ['file' => csvUpload("name,id\nAna,1\n")])
        ->assertSessionHasErrors('file');
});

function signUp(array $over = []): \Illuminate\Testing\TestResponse
{
    return test()->post(route('register.store'), array_merge([
        'role' => 'student', 'username' => 'newintern', 'email' => 'intern@test.local',
        'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9', 'accept_privacy' => '1',
    ], $over));
}

it('creates a student account only when name and student number match the eligible list', function () {
    $student = makeStudent(['student_number' => '2024-0100', 'first_name' => 'José', 'last_name' => 'De la Cruz']);

    // Wrong name, unknown number: same generic error
    signUp(['first_name' => 'Jose', 'last_name' => 'Santos', 'student_number' => '2024-0100'])->assertSessionHasErrors('student_number');
    signUp(['first_name' => 'Jose', 'last_name' => 'De la Cruz', 'student_number' => '2024-9999'])->assertSessionHasErrors('student_number');
    expect(User::where('username', 'newintern')->exists())->toBeFalse();

    // Case, accents and spacing do not matter
    signUp(['first_name' => ' jose ', 'last_name' => 'DE  LA CRUZ', 'student_number' => '2024-0100'])->assertSessionHasNoErrors();

    $user = User::where('username', 'newintern')->first();
    expect($user->student_number)->toBe('2024-0100')
        ->and($user->first_name)->toBe('José')
        ->and($user->student?->is($student))->toBeTrue();
});

it('allows only one account per student number', function () {
    $student = makeStudent();
    $form = ['first_name' => $student->first_name, 'last_name' => $student->last_name, 'student_number' => $student->student_number];

    signUp($form)->assertSessionHasNoErrors();
    auth()->logout();
    signUp($form + ['username' => 'second', 'email' => 'second@test.local'])->assertSessionHasErrors('student_number');
    expect(User::where('student_number', $student->student_number)->count())->toBe(1);
});

// ---- Excel template and .xlsx upload ----------------------------------------------------------

function xlsxFile(string $bytes, string $name = 'students.xlsx'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $bytes);
}

it('hands out an Excel template with ten sample students that can be imported as it is', function () {
    Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'required_hours' => 300, 'is_active' => true]);
    Program::create(['code' => 'BSIS', 'name' => 'BS Information Systems', 'required_hours' => 300, 'is_active' => true]);
    $admin = makeUser(UserRole::Administrator);

    $res = $this->actingAs($admin)->get(route('admin.students.import.template'))->assertSuccessful();
    expect($res->headers->get('Content-Disposition'))->toContain('eligible-students-template.xlsx');

    $bytes = $res->streamedContent() ?: $res->getContent();
    $path  = tempnam(sys_get_temp_dir(), 'tpl');
    file_put_contents($path, $bytes);
    $rows = \App\Support\SimpleXlsx::read($path);
    @unlink($path);

    expect($rows)->toHaveCount(11)
        ->and($rows[0])->toBe(['student_number', 'first_name', 'last_name', 'program', 'required_hours'])
        ->and(collect($rows)->slice(1)->pluck(3)->unique()->sort()->values()->all())->toBe(['BSIS', 'BSIT']);

    $this->actingAs($admin)->post(route('admin.students.import.store'), ['file' => xlsxFile($bytes)])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 10 && $r['errors'] === []);
    expect(Student::count())->toBe(10)->and(Student::where('student_number', '2024-00101')->value('required_hours'))->toBe(486);
});

it('imports an Excel sheet, skipping known students and naming the bad rows by their row number', function () {
    Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'required_hours' => 300, 'is_active' => true]);
    makeStudent(['student_number' => '2024-0002']);

    $bytes = \App\Support\SimpleXlsx::write(['Students' => [
        ['Student Number', 'First Name', 'Last Name', 'Program', 'Required Hours'],
        ['2024-0001', 'Ana', 'Reyes', 'BSIT', ''],
        ['2024-0002', 'Already', 'There', 'BSIT', ''],
        ['2024-0003', 'Bad', 'Program', 'XYZ', ''],
    ]]);

    $this->actingAs(makeUser(UserRole::Administrator))->post(route('admin.students.import.store'), ['file' => xlsxFile($bytes)])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 1 && $r['skipped'] === 1 && count($r['errors']) === 1 && str_contains($r['errors'][0], 'Line 4'));
});

it('still reads CSV files', function () {
    Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'required_hours' => 300, 'is_active' => true]);

    $this->actingAs(makeUser(UserRole::Administrator))
        ->post(route('admin.students.import.store'), ['file' => csvUpload("student_number,first_name,last_name,program\n2024-0009,Csv,Person,BSIT\n")])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 1);
});


it('finds the program by college and program code, and asks for it when two colleges share a code', function () {
    $cict = \App\Models\College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $coe  = \App\Models\College::create(['code' => 'COE', 'name' => 'College of Engineering', 'required_hours' => 400]);
    Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'college_id' => $cict->id, 'is_active' => true]);
    Program::create(['code' => 'BSX', 'name' => 'BS Something', 'college_id' => $cict->id, 'is_active' => true]);
    Program::create(['code' => 'BSX', 'name' => 'BS Something Else', 'college_id' => $coe->id, 'is_active' => true]);

    $csv = "student_number,first_name,last_name,program\n"
         . "2024-1,Ana,Reyes,CICT-BSIT\n"
         . "2024-2,Ben,Cruz,BSIT\n"
         . "2024-3,Cy,Lim,COE-BSX\n"
         . "2024-4,Di,Tan,BSX\n";

    $this->actingAs(makeUser(UserRole::Administrator))
        ->post(route('admin.students.import.store'), ['file' => csvUpload($csv)])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 3 && count($r['errors']) === 1);

    expect(Student::where('student_number', '2024-3')->first()->program->full_code)->toBe('COE-BSX');
});

it('reads the college and program from separate columns, even when two colleges share a program code', function () {
    $cict = \App\Models\College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $coe  = \App\Models\College::create(['code' => 'COE', 'name' => 'College of Engineering', 'required_hours' => 400]);
    Program::create(['code' => 'BSX', 'name' => 'BS Something', 'college_id' => $cict->id, 'is_active' => true]);
    Program::create(['code' => 'BSX', 'name' => 'BS Something Else', 'college_id' => $coe->id, 'is_active' => true]);

    $csv = "student_number,first_name,last_name,college,program\n"
         . "2024-1,Ana,Reyes,CICT,BSX\n"
         . "2024-2,Ben,Cruz,COE,BSX\n"
         . "2024-3,Cy,Lim,NOPE,BSX\n"
         . "2024-4,Di,Tan,COE,BSIT\n";

    $this->actingAs(makeUser(UserRole::Administrator))
        ->post(route('admin.students.import.store'), ['file' => csvUpload($csv)])
        ->assertSessionHas('import', fn ($r) => $r['created'] === 2 && count($r['errors']) === 2);

    expect(Student::where('student_number', '2024-2')->first()->program->college->code)->toBe('COE');
});
