<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AttendanceLog;
use App\Models\Company;
use App\Models\Placement;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use App\Models\WeeklyTask;
use App\Support\ProgressForecast;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DEMO / TEST ONLY: three interns of the same program (BSIT) at the same company, started on the same day,
 * with weekly tasks assigned for their WHOLE OJT. One is on track, one is at risk (medium), one is at HIGH risk, so you can test whether the
 * prediction rearranges the at-risk intern's tasks and whether the company supervisor's agreement is needed.
 *
 *     php artisan db:seed --class=RiskDemoSeeder          (safe to run again; it rebuilds these two interns)
 *
 * Logins (password "password"):
 *   ontrack@student.test   Olivia Ontrack   - on track
 *   atrisk@student.test    Andrei Atrisk    - at risk (fewer days attended, late arrivals, overdue and returned weeks)
 *   highrisk@student.test  Hana Highrisk    - HIGH risk (attends about 2 days a week, often late, overdue and returned weeks)
 *   riskdemo.supervisor@company.test   company supervisor of both (agrees to the at-risk intern's plan)
 *   riskdemo.faculty@example.test      faculty supervisor of both
 *
 * Both are 8 weeks into a 13-week OJT, so the dates move with today's date and stay realistic.
 */
class RiskDemoSeeder extends Seeder
{
    private const TITLES = [
        'Orientation and environment setup', 'Requirements gathering', 'System analysis and design', 'Database design',
        'Core module development', 'Interface development', 'Integration and API work', 'Testing and debugging',
        'Documentation', 'User acceptance testing', 'Deployment and handover', 'Performance review and fixes', 'Final report and presentation',
    ];

    /** Weekdays attended per week (Mon first), for the 8 weeks so far */
    private const ATTENDED = ['ontrack' => [5, 5, 5, 5, 5, 5, 5, 5], 'atrisk' => [5, 5, 5, 5, 4, 4, 4, 5], 'highrisk' => [3, 2, 2, 2, 2, 1, 2, 2]];

    /** Status of each of the 13 weeks */
    private const WEEKS = [
        'ontrack' => ['approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'approved', 'in_progress', 'upcoming', 'upcoming', 'upcoming', 'upcoming', 'upcoming'],
        'atrisk'  => ['approved', 'approved', 'approved', 'approved', 'revision', 'in_progress', 'in_progress', 'in_progress', 'upcoming', 'upcoming', 'upcoming', 'upcoming', 'upcoming'],
        'highrisk' => ['approved', 'approved', 'revision', 'in_progress', 'in_progress', 'in_progress', 'in_progress', 'in_progress', 'upcoming', 'upcoming', 'upcoming', 'upcoming', 'upcoming'],
    ];

    public function run(): void
    {
        $program = Program::where('code', 'BSIT')->first() ?? Program::first();
        $company = Company::whereHas('colleges', fn ($q) => $q->whereKey($program?->college_id))->orderBy('id')->first()
            ?? Company::orderBy('id')->first();

        if (! $program || ! $company) {
            $this->command?->error('Run the program and company seeders first (php artisan db:seed --class=ProgramSeeder / CompanySeeder).');

            return;
        }

        $supervisor = $this->user('riskdemo.supervisor@company.test', 'riskdemo.supervisor', 'Rina', 'Supervisor', UserRole::CompanySupervisor, ['company_id' => $company->id]);
        $faculty    = $this->user('riskdemo.faculty@example.test', 'riskdemo.faculty', 'Felix', 'Faculty', UserRole::FacultySupervisor, ['college_id' => $program->college_id]);
        $company->update(['supervisor_name' => $company->supervisor_name ?: $supervisor->first_name . ' ' . $supervisor->last_name]);

        $start = now()->startOfWeek()->subWeeks(7)->startOfDay();   // this week is week 8

        foreach (['ontrack' => ['Olivia', 'Ontrack', 'BSIT-DEMO-0001'], 'atrisk' => ['Andrei', 'Atrisk', 'BSIT-DEMO-0002'], 'highrisk' => ['Hana', 'Highrisk', 'BSIT-DEMO-0003']] as $kind => [$first, $last, $number]) {
            $student = Student::withoutGlobalScopes()->updateOrCreate(['student_number' => $number], [
                'first_name' => $first, 'last_name' => $last, 'company_id' => $company->id, 'program_id' => $program->id,
                'faculty_id' => $faculty->id, 'required_hours' => $program->hours, 'carried_hours' => 40, 'rendered_hours' => 0,
                'risk_level' => 'on_track',
            ]);

            $this->user(strtolower($kind) . '@student.test', strtolower($kind), $first, $last, UserRole::Student, ['student_number' => $number]);

            // Rebuild from scratch so running it again gives the same picture
            $student->weeklyTasks()->delete();
            AttendanceLog::where('student_id', $student->id)->delete();
            \App\Models\CatchupPlan::where('student_id', $student->id)->delete();
            Placement::where('student_id', $student->id)->delete();

            $weeks = (int) ceil($student->required_hours / 40);
            Placement::create([
                'student_id' => $student->id, 'company_id' => $company->id, 'status' => 'active',
                'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addWeeks($weeks)->subDays(3)->toDateString(),
                'awaiting_start' => false, 'logs_activated_at' => $start, 'activated_by' => $supervisor->id,
            ]);

            $this->attendance($student, $kind, $start);
            $this->tasks($student, $kind, $start, $weeks, $supervisor);

            app(ProgressForecast::class)->refresh($student->fresh());
        }

        $this->command?->info('Seeded Olivia Ontrack (on track), Andrei Atrisk (at risk) and Hana Highrisk (high risk). Log in as atrisk@student.test / password, open My progress, choose a catch-up plan; then riskdemo.supervisor@company.test / password > Due date requests to agree.');
    }

    private function attendance(Student $student, string $kind, $start): void
    {
        $n = 0;
        foreach (self::ATTENDED[$kind] as $w => $days) {
            for ($d = 0; $d < $days; $d++) {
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
    }

    private function tasks(Student $student, string $kind, $start, int $weeks, User $supervisor): void
    {
        for ($i = 0; $i < $weeks; $i++) {
            $status = self::WEEKS[$kind][$i] ?? 'upcoming';
            $starts = $start->copy()->addWeeks($i);
            $due    = $starts->copy()->addDays(6);
            $handed = in_array($status, ['approved', 'revision'], true);
            // the at-risk intern hands things in a few days late
            $late   = $kind === 'atrisk' ? 3 : ($kind === 'highrisk' ? 4 : 0);

            WeeklyTask::create([
                'student_id' => $student->id, 'assigned_by' => $supervisor->id, 'week_no' => $i + 1,
                'title' => self::TITLES[$i % count(self::TITLES)], 'body' => 'Work on this week\'s objectives with your supervisor and document what you did.',
                'starts_on' => $starts, 'due_on' => $due, 'hours' => $i === $weeks - 1 ? $student->required_hours - 40 * ($weeks - 1) : 40,
                'status' => $status, 'proof_type' => 'file_or_link',
                'proof_link' => $handed ? 'https://example.com/proof/week-' . ($i + 1) : null,
                'submitted_at' => $handed ? $due->copy()->subDay()->addDays($late) : null,
                'approved_at' => $status === 'approved' ? $due->copy()->addDays($late + 1) : null,
                'feedback' => $status === 'revision' ? 'Please add the missing test results and resubmit.' : null,
            ]);
        }
    }

    private function user(string $email, string $username, string $first, string $last, UserRole $role, array $extra = []): User
    {
        return User::updateOrCreate(['email' => $email], [
            'username' => $username, 'first_name' => $first, 'last_name' => $last,
            'password' => Hash::make('password'), 'role' => $role, 'status' => 'active',
        ] + $extra);
    }
}
