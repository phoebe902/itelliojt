<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\College;
use App\Models\ProgressNote;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Faculty supervisors for every college, each linked to their college and the programs they handle, so the
 * coordinator's "Faculty supervisors" page and the faculty scoping work for any college. All sign in with the
 * password "password" and an email of the form first.last@faculty.test (the terminal lists them after seeding).
 *
 * The demo students are CICT students, so they are shared out among the CICT faculty.
 */
class FacultySeeder extends Seeder
{
    /** College code => faculty supervisors [first name, last name]. The CICT three keep the logins the demo always had. */
    private const ROSTER = [
        'CICT'  => [['Maria', 'Reyes'], ['Daniel', 'Cruz'], ['Liza', 'Bautista']],
        'COE'   => [['Rosario', 'Villanueva'], ['Eduardo', 'Navarro']],
        'CAES'  => [['Teresita', 'Mercado'], ['Alfredo', 'Domingo']],
        'CET'   => [['Ricardo', 'Salazar'], ['Imelda', 'Pascual']],
        'CBM'  => [['Josefina', 'Aguilar'], ['Benjamin', 'Castillo']],
        'CMNS'  => [['Corazon', 'Fernandez'], ['Gregorio', 'Lopez']],
        'CAHSS' => [['Luzviminda', 'Ocampo'], ['Fernando', 'Tolentino']],
    ];

    public function run(): void
    {
        $colleges  = College::with('programs:id,college_id')->get()->keyBy('code');
        $byCollege = [];   // college id => faculty accounts

        foreach (self::ROSTER as $code => $people) {
            $college = $colleges->get($code);
            if (! $college) {
                continue;   // that college has not been created
            }

            foreach ($people as [$first, $last]) {
                $user = User::updateOrCreate(
                    ['email' => strtolower("{$first}.{$last}") . '@faculty.test'],
                    [
                        'username'   => strtolower($first[0] . $last),
                        'first_name' => $first,
                        'last_name'  => $last,
                        'password'   => Hash::make('password'),
                        'role'       => UserRole::FacultySupervisor,
                        'status'     => 'active',
                        'college_id' => $college->id,
                        'department' => $college->name,
                    ],
                );
                $user->programs()->sync($college->programs->pluck('id')->all());

                $byCollege[$college->id][] = $user;
            }
        }

        // Faculty are assigned per partner company: each college's partner companies are shared out in turn
        // among its supervisors, and an intern follows the supervisor of the company they are placed at.
        // Demo students without a program yet count as CICT (DatabaseSeeder gives them BSIT afterwards).
        $cictId = $colleges->get('CICT')?->id;
        $owner  = [];   // college id => company id => faculty user id

        foreach ($byCollege as $collegeId => $pool) {
            $companyIds = $colleges->first(fn ($c) => $c->id === $collegeId)->companies()->orderBy('companies.id')->pluck('companies.id');

            foreach ($pool as $user) {
                $user->companies()->sync([]);
            }
            foreach ($companyIds as $i => $companyId) {
                $faculty = $pool[$i % count($pool)];
                $faculty->companies()->attach($companyId);
                $owner[$collegeId][$companyId] = $faculty->id;
            }
        }

        $students = Student::with('program:id,college_id')->orderBy('id')->get();

        foreach ($students as $student) {
            $collegeId = $student->program?->college_id ?? $cictId;
            $student->update(['faculty_id' => $student->company_id ? ($owner[$collegeId][$student->company_id] ?? null) : null]);
        }

        ProgressNote::query()->delete();

        $samples = [
            ['Good communication with the HTE supervisor. Keep logging hours daily.', false],
            ['Missed two weekly reports. Reminded the student to submit on Wednesdays.', true],
            ['Adjusting well to the team. No concerns.', false],
        ];

        foreach ($students->take(9) as $i => $student) {
            if (! $student->faculty_id) {
                continue;
            }

            [$body, $flag] = $samples[$i % 3];

            ProgressNote::create([
                'student_id' => $student->id,
                'author_id'  => $student->faculty_id,
                'body'       => $body,
                'is_flagged' => $flag,
            ]);
        }
    }
}
