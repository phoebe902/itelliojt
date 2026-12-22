<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Program;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('lets the administrator upload the university logo, and nobody else', function () {
    $admin = makeUser(UserRole::Administrator);
    $coord = makeUser(UserRole::Coordinator);
    $file  = fn () => ['logo' => UploadedFile::fake()->image('unm.png', 200, 200)];

    $this->actingAs($coord)->post(route('admin.settings.school-logo.store'), $file())->assertForbidden();

    $this->actingAs($admin)->post(route('admin.settings.school-logo.store'), $file())->assertSessionHas('status');
    expect(Setting::get('school_logo_path'))->not->toBeNull();
    $this->actingAs($admin)->get(route('branding.school-logo'))->assertOk();

    $this->actingAs($admin)->post(route('admin.settings.school-logo.store'), ['logo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('logo');

    $this->actingAs($admin)->delete(route('admin.settings.school-logo.destroy'));
    $this->actingAs($admin)->get(route('branding.school-logo'))->assertNotFound();
});

it('lets a coordinator upload the logo of their own college only', function () {
    $college = College::create(['code' => 'CICT', 'name' => 'College of Information and Communication Technology', 'required_hours' => 486]);
    $coord   = makeUser(UserRole::Coordinator, ['college_id' => $college->id]);

    $this->actingAs($coord)->get(route('college.profile'))->assertSuccessful()->assertSee('College logo');
    $this->actingAs($coord)->post(route('college.profile.logo.store'), ['logo' => UploadedFile::fake()->image('cict.png', 200, 200)])->assertSessionHas('status');

    expect($college->fresh()->logo_path)->not->toBeNull();
    $this->actingAs($coord)->get(route('branding.college-logo', $college))->assertOk();

    $this->actingAs(makeUser(UserRole::Administrator))->post(route('college.profile.logo.store'), ['logo' => UploadedFile::fake()->image('a.png')])->assertForbidden();
});

it('shows both logos and the intern\'s own college on the accomplishment report', function () {
    $college = College::create(['code' => 'CICT', 'name' => 'College of Information and Communication Technology', 'required_hours' => 486]);
    $program = Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'college_id' => $college->id, 'is_active' => true]);
    $admin   = makeUser(UserRole::Administrator);
    $coord   = makeUser(UserRole::Coordinator, ['college_id' => $college->id]);
    [$user]  = makeIntern(['program_id' => $program->id]);

    $this->actingAs($admin)->post(route('admin.settings.school-logo.store'), ['logo' => UploadedFile::fake()->image('unm.png', 100, 100)]);
    $this->actingAs($coord)->post(route('college.profile.logo.store'), ['logo' => UploadedFile::fake()->image('cict.png', 100, 100)]);

    $this->actingAs($user)->get(route('student.accomplishment.index'))->assertSuccessful()
        ->assertSee(route('branding.school-logo'), false)
        ->assertSee(route('branding.college-logo', $college), false)
        ->assertSee('COLLEGE OF INFORMATION AND COMMUNICATION TECHNOLOGY');
});
