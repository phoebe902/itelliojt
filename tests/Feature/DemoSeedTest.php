<?php

use App\Enums\UserRole;
use App\Models\College;
use App\Models\Company;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\CompanySeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\ProgramSeeder;
use Database\Seeders\StudentSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// ---- partner companies -------------------------------------------------------------------------------

it('seeds partner companies for every college', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);

    expect(College::count())->toBe(7);

    foreach (College::withCount('companies')->get() as $college) {
        expect($college->companies_count)->toBeGreaterThanOrEqual(5, "{$college->code} has too few partner companies");
    }

    // every company is described and belongs to at least one college
    foreach (Company::with('colleges')->get() as $c) {
        expect($c->city)->not->toBeEmpty("{$c->name} has no city")
            ->and($c->industry)->not->toBeEmpty()
            ->and($c->supervisor_name)->not->toBeEmpty()
            ->and($c->capacity)->toBeGreaterThan(0)
            ->and($c->is_active)->toBeTrue()
            ->and($c->colleges)->not->toBeEmpty("{$c->name} is nobody's partner");
    }

    // real organisations: the old made-up names are gone
    expect(Company::where('name', 'TechCore Solutions')->exists())->toBeFalse()
        ->and(Company::whereIn('name', ['Globe Telecom, Inc.', 'Del Monte Philippines, Inc.', 'Philippine Statistics Authority'])->count())->toBe(3);
});

it('does not invent contact details, agreements or ratings for real organisations', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);

    expect(Company::whereNotNull('rating')->count())->toBe(0)
        ->and(Company::whereNotNull('contact_email')->count())->toBe(0)
        ->and(Company::whereNotNull('contact_phone')->count())->toBe(0)
        ->and(Company::whereNotNull('agreement_type')->count())->toBe(0);
});

it('can be seeded twice without duplicating companies or partner links', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);
    $companies = Company::count();
    $links     = DB::table('college_company')->count();

    $this->seed(CompanySeeder::class);

    expect(Company::count())->toBe($companies)->and(DB::table('college_company')->count())->toBe($links);
});

it('gives the demo students enough partner slots', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);

    $slots = College::where('code', 'CICT')->first()->companies()->sum('capacity');

    expect((int) $slots)->toBeGreaterThanOrEqual(123);   // 3 named students + 120 generated ones
});

// ---- students ----------------------------------------------------------------------------------------

it('places the demo students only at their college\'s partner companies and within capacity', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);
    $this->seed(StudentSeeder::class);

    $cictCompanies = College::where('code', 'CICT')->first()->companies()->pluck('companies.id');

    expect(Student::count())->toBe(123)
        ->and(Student::whereNull('company_id')->count())->toBe(0)
        ->and(Student::whereNotIn('company_id', $cictCompanies)->count())->toBe(0);

    foreach (Company::withCount('students')->get() as $c) {
        expect($c->students_count)->toBeLessThanOrEqual($c->capacity, "{$c->name} has more interns than slots");
    }

    // the three students from the design sit at the first three CICT companies
    $first = College::where('code', 'CICT')->first()->companies()->orderBy('companies.id')->limit(3)->pluck('companies.id')->all();
    expect(Student::whereIn('student_number', ['BSIT-2025-0142', 'BSCS-2025-0089', 'BSIT-2025-0118'])->orderBy('id')->pluck('company_id')->all())->toBe($first);
});

// ---- faculty supervisors -----------------------------------------------------------------------------

it('seeds active faculty supervisors for every college, tied to that college and its programs', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(FacultySeeder::class);

    foreach (College::all() as $college) {
        $faculty = User::where('role', UserRole::FacultySupervisor->value)->where('college_id', $college->id)->get();

        expect($faculty->count())->toBeGreaterThanOrEqual(2, "{$college->code} has too few faculty supervisors");

        foreach ($faculty as $f) {
            expect($f->status)->toBe('active')
                ->and($f->department)->toBe($college->name)
                ->and(Hash::check('password', $f->password))->toBeTrue()
                ->and($f->programs)->not->toBeEmpty()
                ->and($f->programs->every(fn ($p) => $p->college_id === $college->id))->toBeTrue("{$f->email} handles another college's programs");
        }
    }

    // the CICT logins the demo always had are still there
    expect(User::whereIn('email', ['maria.reyes@faculty.test', 'daniel.cruz@faculty.test', 'liza.bautista@faculty.test'])->count())->toBe(3);
});

it('can seed the faculty twice without duplicating accounts', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(FacultySeeder::class);
    $n = User::where('role', UserRole::FacultySupervisor->value)->count();

    $this->seed(FacultySeeder::class);

    expect(User::where('role', UserRole::FacultySupervisor->value)->count())->toBe($n)->and($n)->toBe(15);
});

it('gives each placed student the faculty supervisor of their company', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);
    $this->seed(StudentSeeder::class);
    $this->seed(FacultySeeder::class);

    $cict = College::where('code', 'CICT')->first();
    $byFaculty = Student::whereNotNull('faculty_id')->get()->groupBy('faculty_id');

    expect(Student::whereNull('faculty_id')->whereNotNull('company_id')->count())->toBe(0)   // placed students all have one
        ->and(Student::whereNull('company_id')->whereNotNull('faculty_id')->count())->toBe(0);

    foreach ($byFaculty as $facultyId => $students) {
        expect(User::find($facultyId)->college_id)->toBe($cict->id);   // the demo students are CICT students
    }

    // every CICT faculty supervisor follows some companies, and a company has one supervisor
    $cictFaculty = User::where('role', UserRole::FacultySupervisor->value)->where('college_id', $cict->id)->withCount('companies')->get();
    expect($cictFaculty->every(fn ($f) => $f->companies_count > 0))->toBeTrue()
        ->and(\Illuminate\Support\Facades\DB::table('company_user')->whereIn('user_id', $cictFaculty->pluck('id'))->count())
        ->toBe(\Illuminate\Support\Facades\DB::table('company_user')->whereIn('user_id', $cictFaculty->pluck('id'))->distinct()->count('company_id'));
});

// ---- the whole demo ----------------------------------------------------------------------------------

it('seeds the complete demo consistently and lists every login', function () {
    $this->artisan('db:seed')
        ->expectsOutputToContain('admin@example.com')
        ->expectsOutputToContain('maria.reyes@faculty.test')
        ->expectsOutputToContain('coordinator@example.com')
        ->expectsOutputToContain('supervisor1@company.test')
        ->expectsOutputToContain('joshua@student.test')
        ->assertExitCode(0);

    // faculty belong to their own college only
    foreach (User::where('role', UserRole::FacultySupervisor->value)->with('programs')->get() as $f) {
        expect($f->college_id)->not->toBeNull()
            ->and($f->programs->every(fn ($p) => $p->college_id === $f->college_id))->toBeTrue("{$f->email} handles another college's programs");
    }

    // every placed student sits at a partner company of their own college, and no company is over its slots
    foreach (Student::whereNotNull('company_id')->with('program')->get() as $s) {
        expect($s->program)->not->toBeNull()
            ->and(Company::find($s->company_id)->colleges->contains('id', $s->program->college_id))->toBeTrue("{$s->student_number} is placed at a company that is not a partner of their college");
    }
    foreach (Company::withCount('students')->get() as $c) {
        expect($c->students_count)->toBeLessThanOrEqual($c->capacity);
    }

    // a student's faculty supervisor follows the student's company
    foreach (Student::whereNotNull('faculty_id')->get() as $s) {
        expect(User::find($s->faculty_id)->companies->contains('id', $s->company_id))->toBeTrue("{$s->student_number} has a faculty supervisor who does not follow their company");
    }
});

it('shows the CICT coordinator the CICT faculty and their partner companies', function () {
    $this->artisan('db:seed')->assertExitCode(0);
    $coordinator = User::where('email', 'coordinator@example.com')->first();

    $this->actingAs($coordinator)->get(route('college.faculty.index'))->assertSuccessful()
        ->assertSee('Maria Reyes')->assertSee('Liza Bautista')
        ->assertDontSee('Rosario Villanueva')->assertDontSee('Ricardo Salazar');

    $partners = $this->actingAs($coordinator)->get(route('companies.index'))->assertSuccessful();
    $partners->assertSee('Globe Telecom, Inc.')->assertSee('PLDT Inc.');
});

it('shows each user their own company instead of the old placeholder text', function () {
    $this->artisan('db:seed')->assertExitCode(0);

    // Joshua is placed at the first CICT partner; supervisor1 is that company's demo supervisor
    $company = Student::where('student_number', 'BSIT-2025-0142')->first()->company;
    $joshua  = User::where('email', 'joshua@student.test')->first();
    $sup     = User::where('email', 'supervisor1@company.test')->first();

    $this->actingAs($joshua)->get(route('student.progress.index'))->assertSuccessful()
        ->assertSee($company->name)->assertSee($company->supervisor_name)->assertDontSee('TechCore Solutions');

    $this->actingAs($sup)->get(route('supervisor.attendance.index'))->assertSuccessful()
        ->assertSee($sup->company->name)->assertDontSee('TechCore Solutions');
});

it('shows a dash instead of a zero rating when no company has a rating', function () {
    $this->seed(ProgramSeeder::class);
    $this->seed(CompanySeeder::class);

    $this->actingAs(makeUser(UserRole::Administrator))->get(route('companies.index'))->assertSuccessful()->assertSee('No ratings entered yet');
});

it('seeds company ratings and keeps each company average in step', function () {
    $this->artisan('db:seed')->assertExitCode(0);

    expect(\App\Models\CompanyRating::count())->toBeGreaterThan(50);

    $company = \App\Models\Company::whereHas('ratings')->first();
    expect((float) $company->rating)->toBe(round((float) $company->ratings()->avg('score'), 1));

    // running the seeder again does not pile up duplicates
    $before = \App\Models\CompanyRating::count();
    $this->artisan('db:seed', ['--class' => 'CompanyRatingSeeder'])->assertExitCode(0);
    expect(\App\Models\CompanyRating::count())->toBe($before);
});
