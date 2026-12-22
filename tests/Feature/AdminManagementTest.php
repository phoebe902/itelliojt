<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Program;
use App\Models\User;

function adminTestColleges(): array
{
    $ict = College::create(['code' => 'CICT', 'name' => 'College of ICT', 'required_hours' => 486]);
    $cte = College::create(['code' => 'CTE', 'name' => 'College of Teacher Education', 'required_hours' => 600]);

    return [$ict, $cte];
}

it('filters the programs list by college', function () {
    [$ict, $cte] = adminTestColleges();
    Program::create(['code' => 'BSIT', 'name' => 'BS Information Technology', 'college_id' => $ict->id]);
    Program::create(['code' => 'BEED', 'name' => 'BEEd Elementary', 'college_id' => $cte->id]);
    $admin = makeUser(UserRole::Administrator);

    $this->actingAs($admin)->get(route('admin.programs.index'))->assertSee('BS Information Technology')->assertSee('BEEd Elementary');
    $this->actingAs($admin)->get(route('admin.programs.index', ['college' => $ict->id]))
        ->assertSee('BS Information Technology')->assertDontSee('BEEd Elementary');
    // an unknown college id just shows everything
    $this->actingAs($admin)->get(route('admin.programs.index', ['college' => 9999]))->assertSee('BEEd Elementary');
});

it('requires a college when the administrator creates a coordinator or faculty supervisor', function (UserRole $role) {
    [$ict] = adminTestColleges();
    $admin = makeUser(UserRole::Administrator);
    $base = ['first_name' => 'Ana', 'last_name' => 'Reyes', 'email' => 'ana@test.local', 'role' => $role->value, 'password' => 'password123'];

    $this->actingAs($admin)->post(route('admin.users.store'), $base)->assertSessionHasErrorsIn('createUser', 'college_id');
    expect(User::where('email', 'ana@test.local')->exists())->toBeFalse();

    $this->actingAs($admin)->post(route('admin.users.store'), $base + ['college_id' => $ict->id])->assertSessionHasNoErrors();
    $user = User::where('email', 'ana@test.local')->first();
    expect($user->college_id)->toBe($ict->id)->and($user->department)->toBe('College of ICT');
})->with([UserRole::Coordinator, UserRole::FacultySupervisor]);

it('does not ask other roles for a college', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->post(route('admin.users.store'), [
        'first_name' => 'Cy', 'last_name' => 'Cruz', 'email' => 'cy@test.local', 'role' => 'company_supervisor', 'password' => 'password123',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'cy@test.local')->value('college_id'))->toBeNull();
});

it('lets the administrator edit an existing account', function () {
    [$ict, $cte] = adminTestColleges();
    $admin = makeUser(UserRole::Administrator);
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id, 'department' => $ict->name]);

    $this->actingAs($admin)->put(route('admin.users.save', $coord), [
        'first_name' => 'Renamed', 'last_name' => 'Person', 'email' => 'new@test.local', 'college_id' => $cte->id, 'password' => 'brandnewpass1',
    ])->assertSessionHasNoErrors();

    $coord->refresh();
    expect($coord->first_name)->toBe('Renamed')->and($coord->email)->toBe('new@test.local')
        ->and($coord->college_id)->toBe($cte->id)->and($coord->department)->toBe($cte->name)
        ->and(Hash::check('brandnewpass1', $coord->password))->toBeTrue();
});

it('keeps the password when the edit form leaves it blank, and blocks a taken email', function () {
    [$ict] = adminTestColleges();
    $admin = makeUser(UserRole::Administrator);
    $other = makeUser(UserRole::Administrator);
    $coord = makeUser(UserRole::Coordinator, ['college_id' => $ict->id]);
    $before = $coord->password;

    $this->actingAs($admin)->put(route('admin.users.save', $coord), [
        'first_name' => 'Same', 'last_name' => 'Pass', 'email' => $coord->email, 'college_id' => $ict->id, 'password' => '',
    ])->assertSessionHasNoErrors();
    expect($coord->fresh()->password)->toBe($before);

    $this->actingAs($admin)->put(route('admin.users.save', $coord), [
        'first_name' => 'X', 'last_name' => 'Y', 'email' => $other->email, 'college_id' => $ict->id,
    ])->assertSessionHasErrorsIn('editUser', 'email');
});

it('unassigns a faculty supervisor\'s programs when they move college', function () {
    [$ict, $cte] = adminTestColleges();
    $prog = Program::create(['code' => 'BSIT', 'name' => 'BS IT', 'college_id' => $ict->id]);
    $faculty = makeUser(UserRole::FacultySupervisor, ['college_id' => $ict->id]);
    $faculty->programs()->attach($prog->id);

    $this->actingAs(makeUser(UserRole::Administrator))->put(route('admin.users.save', $faculty), [
        'first_name' => 'F', 'last_name' => 'S', 'email' => $faculty->email, 'college_id' => $cte->id,
    ])->assertSessionHasNoErrors();

    expect($faculty->programs()->count())->toBe(0);
});

it('only lets administrators edit accounts', function () {
    $coord = makeUser(UserRole::Coordinator);
    $this->actingAs($coord)->put(route('admin.users.save', $coord), ['first_name' => 'a', 'last_name' => 'b', 'email' => 'a@b.co'])->assertForbidden();
});

it('shows the import button on the students page for the administrator only, and the sidebar no longer has an Import tab', function () {
    $this->actingAs(makeUser(UserRole::Administrator))->get(route('students.index'))
        ->assertSee('Import students')->assertSee(route('admin.students.import.store'), false);
    $this->actingAs(makeUser(UserRole::Coordinator))->get(route('students.index'))->assertDontSee(route('admin.students.import.store'), false);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('admin.users.index'))->assertDontSee(route('admin.students.import'), false);
});
