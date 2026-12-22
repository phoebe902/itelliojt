<?php

namespace Database\Seeders;

use App\Enums\EvaluationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AttendanceLog;
use App\Models\College;
use App\Models\Company;
use App\Models\CompanyRating;
use App\Models\Evaluation;
use App\Models\Placement;
use App\Models\Program;
use App\Models\Requirement;
use App\Models\RequirementSubmission;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Support\ProgressForecast;
use App\Support\RequirementSchedule;
use App\Support\WorkCalendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DEMO / TEST ONLY: five interns in EVERY program of every college, so each college's dashboard, the administrator's
 * charts and the coordinator, faculty and company views have something to show.
 *
 *     php artisan db:seed --class=ProgramDemoSeeder          (safe to run again; it rebuilds these interns)
 *
 * The five interns of a program are a mix, and the mix rotates from program to program:
 *   A  on track, on track, at risk, completed, unplaced
 *   B  on track, at risk, HIGH risk, completed, unplaced
 *   C  on track, at risk, completed, unplaced, unplaced
 * "Unplaced" interns have no company yet (the first one in each program also has a pending application).
 * BSIT is skipped: RiskDemoSeeder and CompletedDemoSeeder already seed it.
 *
 * Logins (password "password"):
 *   <program>.<1-5>@student.test     for example bsis.1@student.test, bsindtech-auto.3@student.test
 *   faculty.<college>@example.test   one faculty supervisor per college (cict, coe, caes, cet, cbm, cmns, cahss)
 *   supervisor.<id>@company.test     one company supervisor per partner company that hosts these interns
 *
 * Run it after ProgramSeeder, CompanySeeder and RequirementSeeder (FreshStartSeeder does).
 */
class ProgramDemoSeeder extends Seeder
{
    private const TITLES = [
        'Orientation and workplace induction', 'Observation and shadowing', 'Assisted tasks with the team', 'Guided project work',
        'Core duties with supervision', 'Documentation of work done', 'Independent tasks', 'Mid-way review and fixes',
        'Project work with the team', 'Quality checks and corrections', 'Reporting to the supervisor', 'Handover and wrap-up',
        'Performance review and fixes', 'Final report and presentation', 'Final presentation of outputs',
    ];

    /** The five interns of a program, by pattern */
    private const PATTERNS = [
        ['ontrack', 'ontrack', 'atrisk', 'completed', 'unplaced'],
        ['ontrack', 'atrisk', 'highrisk', 'completed', 'unplaced'],
        ['ontrack', 'atrisk', 'completed', 'unplaced', 'unplaced'],
    ];

    /** Weekdays attended in each week of the OJT so far (Monday first); the list repeats */
    private const ATTENDED = ['ontrack' => [5], 'atrisk' => [5, 5, 5, 5, 4, 4, 4, 5], 'highrisk' => [3, 2, 2, 2, 2, 1, 2, 2]];

    /** The level each kind is meant to show on the dashboards */
    private const LEVEL = ['ontrack' => 'on_track', 'atrisk' => 'medium', 'highrisk' => 'high'];

    private const FIRST = [
        'Juan', 'Maria', 'Jose', 'Ana', 'Mark', 'Angel', 'John', 'Grace', 'Paul', 'Joy', 'Kevin', 'Jasmine', 'Ryan', 'Bea', 'Carlo',
        'Mikaela', 'Dennis', 'Trisha', 'Joshua', 'Nicole', 'Daniel', 'Kristine', 'Vincent', 'Rhea', 'Allan', 'Cherry', 'Jerome', 'Lovely',
        'Rey', 'Shane', 'Noel', 'Aira', 'Jomar', 'Princess', 'Lloyd', 'Faith', 'Bryan', 'Hazel', 'Ian', 'Rose',
    ];

    private const LAST = [
        'Dela Cruz', 'Santos', 'Reyes', 'Garcia', 'Mendoza', 'Bautista', 'Villanueva', 'Ramos', 'Aquino', 'Castillo', 'Flores', 'Navarro',
        'Gonzales', 'Torres', 'Pascual', 'Salazar', 'Domingo', 'Cabrera', 'Fernandez', 'Lopez', 'Alvarez', 'Tan', 'Ocampo', 'Valdez',
        'Soriano', 'Padilla', 'Mercado', 'Lim', 'Rivera', 'Magsaysay', 'Pacquiao', 'Enriquez', 'Tolentino', 'Cortez', 'Abella', 'Lacson',
        'Bustamante', 'Maglinao', 'Panganiban', 'Evangelista',
    ];

    /** @var array<int, User> faculty supervisor per college id */
    private array $faculty = [];

    /** @var array<int, User> company supervisor per company id */
    private array $supervisors = [];

    /** @var array<int, int> how many interns of a college have been placed so far (spreads them over its partner companies) */
    private array $picked = [];

    private int $counter = 0;

    public function run(): void
    {
        $programs = Program::with('college')->where('code', '!=', 'BSIT')->orderBy('college_id')->orderBy('id')->get();
        if ($programs->isEmpty() || Company::count() === 0) {
            $this->command?->error('Run the program and company seeders first.');

            return;
        }

        $requirements = Requirement::with('programs')->get();
        $companyIds   = [];

        foreach ($programs->values() as $index => $program) {
            $pattern = self::PATTERNS[$index % count(self::PATTERNS)];
            $slug    = strtolower($program->code);
            $pending = false;   // the first unplaced intern of a program also has a pending application

            foreach ($pattern as $n => $kind) {
                $this->counter++;
                $first  = self::FIRST[($this->counter * 7) % count(self::FIRST)];
                $last   = self::LAST[($this->counter * 11 + 3) % count(self::LAST)];
                $number = strtoupper($program->code) . '-DEMO-' . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);

                $faculty = $this->faculty($program->college);
                $company = $kind === 'unplaced' ? null : $this->company($program->college);
                if ($company) {
                    $companyIds[$company->id] = true;
                }

                $student = Student::withoutGlobalScopes()->updateOrCreate(['student_number' => $number], [
                    'first_name' => $first, 'last_name' => $last, 'company_id' => $company?->id, 'program_id' => $program->id,
                    'faculty_id' => $faculty->id, 'required_hours' => $program->hours, 'carried_hours' => $kind === 'unplaced' ? 0 : 40,
                    'rendered_hours' => 0, 'risk_level' => 'on_track',
                ]);
                $student->forceFill(['completed_at' => null, 'completed_by' => null])->save();

                $this->user($slug . '.' . ($n + 1) . '@student.test', str_replace('-', '', $slug) . ($n + 1), $first, $last, UserRole::Student, ['student_number' => $number]);
                $this->reset($student);

                if ($kind === 'unplaced') {
                    $this->unplaced($student, $program, $requirements, ! $pending);
                    $pending = true;

                    continue;
                }

                $supervisor = $this->supervisor($company);
                if ($kind === 'completed') {
                    $this->completed($student, $program, $company, $supervisor, $requirements, $n);
                } else {
                    $this->active($student, $kind, $company, $supervisor, $requirements);
                }
            }
        }

        // Every partner company that hosts these interns has room for them
        foreach (array_keys($companyIds) as $id) {
            $company = Company::find($id);
            $company->update(['capacity' => max((int) $company->capacity, $company->students()->count())]);
        }

        $this->command?->info('Seeded 5 interns in each of ' . $programs->count() . ' programs (on track, at risk, completed and unplaced): <program>.<1-5>@student.test / password.');
    }

    // ------------------------------------------------------------------ the three kinds

    /** No company yet: some submitted their before-OJT documents, the first one has applied to a company */
    private function unplaced(Student $student, Program $program, $requirements, bool $applies): void
    {
        if ($applies && ($company = $this->company($program->college, false))) {
            Application::withoutGlobalScopes()->create([
                'student_id' => $student->id, 'company_id' => $company->id, 'status' => 'pending',
                'message' => 'I would like to do my OJT with your company.',
            ]);

            foreach ($this->beforeRequirements($requirements, $student) as $req) {
                RequirementSubmission::withoutGlobalScopes()->create([
                    'requirement_id' => $req->id, 'student_id' => $student->id, 'period' => '', 'status' => 'submitted',
                    'submitted_at' => now()->subDays(2),
                ]);
            }
        }
    }

    /** Placed and part of the way through the OJT: on track, at risk or high risk */
    private function active(Student $student, string $kind, Company $company, User $supervisor, $requirements): void
    {
        $required = (int) $student->required_hours;
        $weeks    = (int) ceil($required / 40);
        $elapsed  = max(3, min($weeks - 2, (int) round($weeks * 0.6)));   // this week is week $elapsed
        $start    = now()->startOfWeek()->subWeeks($elapsed - 1)->startOfDay();

        Placement::create([
            'student_id' => $student->id, 'company_id' => $company->id, 'status' => 'active',
            'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addWeeks($weeks)->subDays(3)->toDateString(),
            'awaiting_start' => false, 'logs_activated_at' => $start, 'activated_by' => $supervisor->id,
        ]);

        // They were placed after handing in their before-OJT documents
        foreach ($this->beforeRequirements($requirements, $student) as $req) {
            RequirementSubmission::withoutGlobalScopes()->create([
                'requirement_id' => $req->id, 'student_id' => $student->id, 'period' => '', 'status' => 'approved',
                'submitted_at' => $start->copy()->subDays(10), 'reviewed_at' => $start->copy()->subDays(8),
            ]);
        }

        // Attendance
        $pattern = self::ATTENDED[$kind];
        $n       = 0;
        for ($w = 0; $w < $elapsed; $w++) {
            for ($d = 0; $d < $pattern[$w % count($pattern)]; $d++) {
                $date = $start->copy()->addWeeks($w)->addDays($d);
                if ($date->gte(today())) {
                    break;
                }
                $n++;
                $late = ($kind === 'atrisk' && $n % 4 === 0) || ($kind === 'highrisk' && $n % 2 === 0);
                AttendanceLog::create([
                    'student_id' => $student->id, 'log_date' => $date->toDateString(),
                    'time_in' => $late ? '08:25:00' : '07:55:00', 'time_out' => $late ? '17:25:00' : '16:55:00',
                    'hours' => 8, 'status' => $late ? 'late' : 'present',
                    'verified_at' => $date->lt(today()->subDay()) ? $date->copy()->addDay() : null,   // yesterday and today wait for the supervisor
                ]);
            }
        }

        // Weekly tasks for the whole OJT; the at-risk interns hand in late and have weeks sent back
        $late = $kind === 'atrisk' ? 3 : ($kind === 'highrisk' ? 4 : 0);
        for ($i = 0; $i < $weeks; $i++) {
            $status = $this->weekStatus($kind, $i, $elapsed);
            $starts = $start->copy()->addWeeks($i);
            $due    = $starts->copy()->addDays(6);
            $handed = in_array($status, ['approved', 'revision'], true);

            WeeklyTask::create([
                'student_id' => $student->id, 'assigned_by' => $supervisor->id, 'week_no' => $i + 1,
                'title' => self::TITLES[$i % count(self::TITLES)], 'body' => 'Work on this week\'s objectives with your supervisor and document what you did.',
                'starts_on' => $starts, 'due_on' => $due, 'hours' => $i === $weeks - 1 ? max(0, $required - 40 * ($weeks - 1)) : 40,
                'status' => $status, 'proof_type' => 'file_or_link',
                'proof_link' => $handed ? 'https://example.com/proof/week-' . ($i + 1) : null,
                'submitted_at' => $handed ? $due->copy()->subDay()->addDays($late) : null,
                'approved_at' => $status === 'approved' ? $due->copy()->addDays($late + 1) : null,
                'feedback' => $status === 'revision' ? 'Please add the missing details and resubmit.' : null,
            ]);
        }

        $this->settle($student, $kind);
    }

    /** OJT finished: every hour verified, every task and requirement approved, evaluated and rated */
    private function completed(Student $student, Program $program, Company $company, User $supervisor, $requirements, int $n): void
    {
        $required = (int) $student->required_hours;
        $carried  = 40;
        $weeks    = (int) ceil($required / 40);
        $finished = today()->subDays(5 + $n * 6);   // finished at different times
        $start    = $finished->copy()->startOfWeek()->subWeeks($weeks + 1)->startOfDay();

        Placement::create([
            'student_id' => $student->id, 'company_id' => $company->id, 'status' => 'completed',
            'start_date' => $start->toDateString(), 'end_date' => $finished->toDateString(),
            'awaiting_start' => false, 'logs_activated_at' => $start, 'activated_by' => $supervisor->id,
        ]);

        $needed = max(0, $required - $carried);
        $date   = $start->copy();
        while ($needed > 0 && $date->lt($finished)) {
            if (WorkCalendar::isWorkday($date)) {
                $hours = min(8, $needed);
                AttendanceLog::create([
                    'student_id' => $student->id, 'log_date' => $date->toDateString(),
                    'time_in' => '07:55:00', 'time_out' => $hours >= 8 ? '16:55:00' : sprintf('%02d:55:00', 7 + $hours),
                    'hours' => $hours, 'status' => 'present', 'verified_at' => $date->copy()->addDay(), 'verified_by' => $supervisor->id,
                ]);
                $needed -= $hours;
            }
            $date->addDay();
        }

        for ($i = 0; $i < $weeks; $i++) {
            $starts = $start->copy()->addWeeks($i);
            $due    = $starts->copy()->addDays(6);
            WeeklyTask::create([
                'student_id' => $student->id, 'assigned_by' => $supervisor->id, 'week_no' => $i + 1,
                'title' => self::TITLES[$i % count(self::TITLES)], 'body' => 'Work on this week\'s objectives with your supervisor and document what you did.',
                'starts_on' => $starts, 'due_on' => $due, 'hours' => $i === $weeks - 1 ? max(0, $required - 40 * ($weeks - 1)) : 40,
                'status' => 'approved', 'proof_type' => 'file_or_link', 'proof_link' => 'https://example.com/proof/week-' . ($i + 1),
                'submitted_at' => $due->copy()->subDay(), 'approved_at' => $due->copy()->addDay(),
            ]);
        }

        // Requirements: everything that applies to the program is approved (before, during and after OJT)
        $requirements->filter(fn (Requirement $r) => $r->appliesTo($student))->each(function (Requirement $req) use ($student, $start, $finished) {
            $periods = $req->recurrence === 'none' ? [''] : RequirementSchedule::periods($req, $start, $finished->copy()->addMonths(2));
            foreach ($periods ?: [''] as $period) {
                RequirementSubmission::withoutGlobalScopes()->create([
                    'requirement_id' => $req->id, 'student_id' => $student->id, 'period' => $period, 'status' => 'approved',
                    'submitted_at' => $start->copy()->subDays(3), 'reviewed_at' => $start->copy()->subDays(2),
                ]);
            }
        });

        Evaluation::withoutGlobalScopes()->create([
            'student_id' => $student->id, 'term' => 'midterm', 'evaluator_name' => $supervisor->first_name . ' ' . $supervisor->last_name,
            'status' => EvaluationStatus::Reviewed, 'score' => [4.2, 4.5, 4.7, 4.9][$n % 4], 'submitted_on' => $finished->copy()->subDays(2), 'due_on' => $finished->copy()->subDays(2),
            'comment' => 'Dependable and eager to learn. Completed the assigned work on time.',
            'recommendation' => 'Recommended',
        ]);

        CompanyRating::updateOrCreate(['company_id' => $company->id, 'student_id' => $student->id], [
            'score' => [4, 5, 5, 3][$n % 4], 'comment' => 'Helpful mentors and real work to do.', 'batch' => $finished->format('Y'),
        ]);

        app(ProgressForecast::class)->syncHours($student->fresh());
        $student->forceFill(['risk_level' => 'on_track', 'completed_at' => $finished, 'completed_by' => null])->save();
    }

    // ------------------------------------------------------------------ helpers

    /** Hours and risk level come from the data above; if the forecast lands elsewhere the level is pinned, so every kind shows what it says */
    private function settle(Student $student, string $kind): void
    {
        $forecast = app(ProgressForecast::class);
        $forecast->refresh($student->fresh());

        $student = $student->fresh();
        $want    = self::LEVEL[$kind];
        if ((string) ($student->risk_level->value ?? $student->risk_level) !== $want) {
            $student->forceFill([
                'risk_override_level' => $want, 'risk_override_until' => today()->addDays(90)->toDateString(), 'risk_override_by' => $student->faculty_id,
            ])->save();
            $forecast->refresh($student->fresh());
        }
    }

    private function weekStatus(string $kind, int $i, int $elapsed): string
    {
        if ($i >= $elapsed) {
            return 'upcoming';
        }

        return match ($kind) {
            'ontrack'  => $i < $elapsed - 1 ? 'approved' : 'in_progress',
            'atrisk'   => $i < $elapsed - 4 ? 'approved' : ($i === $elapsed - 4 ? 'revision' : 'in_progress'),
            default    => $i < 2 ? 'approved' : ($i === 2 ? 'revision' : 'in_progress'),
        };
    }

    /** One-time requirements to hand in before the OJT starts that apply to this intern's program */
    private function beforeRequirements($requirements, Student $student)
    {
        return $requirements->filter(fn (Requirement $r) => $r->phase === 'before' && $r->recurrence === 'none' && $r->is_required && $r->appliesTo($student));
    }

    /** Wipe what an earlier run left, so running again gives the same picture */
    private function reset(Student $student): void
    {
        $student->weeklyTasks()->delete();
        AttendanceLog::where('student_id', $student->id)->delete();
        Placement::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        RequirementSubmission::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        Evaluation::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        Application::withoutGlobalScopes()->where('student_id', $student->id)->delete();
        CompanyRating::where('student_id', $student->id)->delete();
        \App\Models\CatchupPlan::where('student_id', $student->id)->delete();
    }

    /** A partner company of the college; placed interns are spread over its companies in turn */
    private function company(College $college, bool $rotate = true): ?Company
    {
        $companies = Company::whereHas('colleges', fn ($q) => $q->where('colleges.id', $college->id))->orderBy('id')->get();
        if ($companies->isEmpty()) {
            $companies = Company::orderBy('id')->get();
        }
        if ($companies->isEmpty()) {
            return null;
        }

        $i = $this->picked[$college->id] ?? 0;
        if ($rotate) {
            $this->picked[$college->id] = $i + 1;
        }

        return $companies[$i % $companies->count()];
    }

    private function faculty(College $college): User
    {
        return $this->faculty[$college->id] ??= $this->user(
            'faculty.' . strtolower($college->code) . '@example.test', 'faculty.' . strtolower($college->code),
            'Faculty', $college->code, UserRole::FacultySupervisor, ['college_id' => $college->id],
        );
    }

    private function supervisor(Company $company): User
    {
        if (! isset($this->supervisors[$company->id])) {
            $existing = User::where('role', UserRole::CompanySupervisor->value)->where('company_id', $company->id)->first();
            $this->supervisors[$company->id] = $existing ?? $this->user(
                'supervisor.' . $company->id . '@company.test', 'supervisor.' . $company->id,
                'Demo', 'Supervisor', UserRole::CompanySupervisor, ['company_id' => $company->id],
            );
            if (! $company->supervisor_name) {
                $company->update(['supervisor_name' => $this->supervisors[$company->id]->first_name . ' ' . $this->supervisors[$company->id]->last_name]);
            }
        }

        return $this->supervisors[$company->id];
    }

    private function user(string $email, string $username, string $first, string $last, UserRole $role, array $extra = []): User
    {
        return User::updateOrCreate(['email' => $email], [
            'username' => $username, 'first_name' => $first, 'last_name' => $last,
            'password' => Hash::make('password'), 'role' => $role, 'status' => 'active',
        ] + $extra);
    }
}
