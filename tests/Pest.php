<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Student;
use App\Models\User;

/** A signed-in-able user with the given role */
function makeUser(UserRole $role, array $attrs = []): User
{
    static $n = 0;
    $n++;

    return User::create(array_merge([
        'username'   => "user{$n}",
        'email'      => "user{$n}@test.local",
        'first_name' => 'Test',
        'last_name'  => "User{$n}",
        'password'   => 'password',
        'role'       => $role,
        'status'     => 'active',
    ], $attrs));
}

function makeCompany(array $attrs = []): Company
{
    static $n = 0;
    $n++;

    return Company::create(array_merge(['name' => "Company {$n}", 'industry' => 'Software', 'capacity' => 5, 'is_active' => true], $attrs));
}

function makeStudent(array $attrs = []): Student
{
    static $n = 0;
    $n++;

    return Student::create(array_merge([
        'student_number' => 'BSIT-2025-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
        'first_name'     => "Student{$n}",
        'last_name'      => 'Tester',
        'required_hours' => 100,
        'rendered_hours' => 0,
        'risk_level'     => 'on_track',
    ], $attrs));
}

/** A student record plus the intern account that belongs to it */
function makeIntern(array $studentAttrs = []): array
{
    $student = makeStudent($studentAttrs);
    $user    = makeUser(UserRole::Student, ['student_number' => $student->student_number]);

    return [$user, $student];
}
