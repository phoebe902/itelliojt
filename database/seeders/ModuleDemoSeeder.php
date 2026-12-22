<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AttendanceLog;
use App\Models\Company;
use App\Models\Student;
use App\Models\TaskEntry;
use App\Models\User;
use App\Models\WeeklyTask;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data for the student and company-supervisor modules.
 * Sign in with any account below, password: "password".
 */
class ModuleDemoSeeder extends Seeder
{
    private const DETAILS = [
        ['Makati City', 'Hybrid', 'Build thoughtful digital products alongside an experienced engineering team.', ['Web Development', 'UI/UX', 'Quality Assurance']],
        ['Quezon City', 'On-site', 'Join a campaign team that plans, launches and measures marketing for growing brands.', ['Content Strategy', 'Analytics', 'Social Media']],
        ['Taguig City', 'Hybrid', 'Work with the platform team that keeps customer workloads online.', ['Cloud Operations', 'DevOps', 'Networking']],
        ['Remote', 'Remote', 'A distributed design studio crafting brand identities and interfaces.', ['Graphic Design', 'UI/UX', 'Motion Graphics']],
        ['Pasig City', 'Hybrid', 'Turn raw data into dashboards and insights for sustainability clients.', ['Data Analysis', 'Dashboards', 'Reporting']],
    ];

    private const TITLES = [
        'Development environment & codebase orientation',
        'Build reusable interface components',
        'Implement the account settings screen',
        'Integrate the profile update workflow',
        'Accessibility and responsive audit',
        'Final feature demo and handover',
    ];

    public function run(): void
    {
        // ---- Coordinator account ----
        User::updateOrCreate(['email' => 'coordinator@example.com'], [
            'username'   => 'coordinator',
            'first_name' => 'OJT',
            'last_name'  => 'Coordinator',
            'password'   => Hash::make('password'),
            'role'       => UserRole::Coordinator,
            'status'     => 'active',
        ]);

        // ---- Company details + one supervisor account per company ----
        $companies = Company::orderBy('id')->get();
        foreach ($companies as $i => $company) {
            // CompanySeeder already describes its companies; this only fills in a company that has no details yet
            if (! $company->city) {
                [$city, $mode, $about, $focus] = self::DETAILS[$i % count(self::DETAILS)];
                $company->update(['city' => $city, 'work_mode' => $mode, 'about' => $about, 'focus' => $focus]);
            }

            $name  = $company->supervisor_name ?: 'Supervisor ' . ($i + 1);
            $parts = explode(' ', $name, 2);

            User::updateOrCreate(['email' => 'supervisor' . ($i + 1) . '@company.test'], [
                'username'   => 'supervisor' . ($i + 1),
                'first_name' => $parts[0],
                'last_name'  => $parts[1] ?? 'Supervisor',
                'password'   => Hash::make('password'),
                'role'       => UserRole::CompanySupervisor,
                'status'     => 'active',
                'company_id' => $company->id,
            ]);
        }

        // ---- Intern accounts for the first few students ----
        Student::orderBy('id')->take(3)->get()->each(function (Student $s) {
            User::updateOrCreate(['email' => Str::lower($s->first_name) . '@student.test'], [
                'username'       => Str::lower($s->first_name),
                'first_name'     => $s->first_name,
                'last_name'      => $s->last_name,
                'password'       => Hash::make('password'),
                'role'           => UserRole::Student,
                'status'         => 'active',
                'student_number' => $s->student_number,
            ]);
        });

        // Show the demo logins in the terminal after seeding
        if ($this->command) {
            $users = User::whereIn('role', [
                UserRole::Administrator->value, UserRole::Coordinator->value, UserRole::FacultySupervisor->value,
                UserRole::CompanySupervisor->value, UserRole::Student->value,
            ])->orderBy('role')->orderBy('email')->get(['id', 'role', 'email', 'username']);

            // There is one company supervisor per company: list three, the rest follow the same pattern
            $supervisors = $users->where('role', UserRole::CompanySupervisor)->sortBy('id')->values();   // supervisor1, 2, 3 (creation order, not alphabetical)
            $shownIds    = $supervisors->take(3)->pluck('id');
            $shown       = $users->reject(fn ($u) => $u->role === UserRole::CompanySupervisor && ! $shownIds->contains($u->id));

            $this->command->table(['Role', 'Email', 'Username', 'Password'], $shown->map(
                fn ($u) => [$u->role->label(), $u->email, $u->username, $u->role === UserRole::Administrator ? 'password123' : 'password']
            )->all());

            if ($supervisors->count() > 3) {
                $this->command->line('...and ' . ($supervisors->count() - 3) . ' more company supervisors (supervisor4@company.test to supervisor' . $supervisors->count() . '@company.test, password "password"). The administrator can see every account under Users.');
            }
        }

        // ---- Time in / out on existing attendance logs ----
        AttendanceLog::whereNull('time_in')->each(function (AttendanceLog $log) {
            $late = $log->id % 7 === 0;
            $in   = $late ? '08:' . (20 + $log->id % 30) . ':00' : '07:5' . ($log->id % 10) . ':00';
            $log->update(['time_in' => $in, 'time_out' => '17:0' . ($log->id % 6) . ':00', 'status' => $late ? 'late' : 'present']);
        });

        // ---- Weekly tasks for placed students ----
        $statuses = ['approved', 'approved', 'submitted', 'revision', 'in_progress', 'upcoming'];

        Student::whereNotNull('company_id')->orderBy('id')->get()->each(function (Student $s) use ($statuses) {
            if ($s->weeklyTasks()->exists()) {
                return;
            }

            $supervisor = User::where('company_id', $s->company_id)->where('role', UserRole::CompanySupervisor->value)->first();
            $start = now()->startOfWeek()->subWeeks(count($statuses) - 2);

            foreach ($statuses as $n => $status) {
                $starts = $start->copy()->addWeeks($n);
                $task = WeeklyTask::create([
                    'student_id'   => $s->id,
                    'assigned_by'  => $supervisor?->id,
                    'week_no'      => $n + 1,
                    'title'        => self::TITLES[$n],
                    'body'         => 'Work with your supervisor on this week\'s objectives and document what you did.',
                    'starts_on'    => $starts,
                    'due_on'       => $starts->copy()->addDays(6),
                    'status'       => $status,
                    'proof_type'   => 'file_or_link',
                    'proof_link'   => in_array($status, ['approved', 'submitted', 'revision'], true) ? 'https://example.com/proof/week-' . ($n + 1) : null,
                    'submitted_at' => in_array($status, ['approved', 'submitted', 'revision'], true) ? $starts->copy()->addDays(5) : null,
                    'approved_at'  => $status === 'approved' ? $starts->copy()->addDays(7) : null,
                    'feedback'     => $status === 'revision' ? 'Please add the error state to your demo and resubmit.' : null,
                ]);

                if ($status === 'approved') {
                    foreach (range(0, 4) as $d) {
                        TaskEntry::create([
                            'weekly_task_id' => $task->id,
                            'entry_date'     => $starts->copy()->addDays($d),
                            'body'           => 'Worked on "' . $task->title . '" and recorded progress for the day.',
                            'hours'          => 8,
                        ]);
                    }
                }
            }
        });

        // ---- A few pending applications from unplaced students ----
        $company = $companies->first();
        if ($company) {
            Student::whereNull('company_id')->take(3)->get()->each(fn (Student $s) => Application::firstOrCreate(
                ['student_id' => $s->id, 'company_id' => $company->id],
                ['status' => 'pending', 'message' => 'I would like to learn from your team and contribute to real projects.'],
            ));
        }
    }
}
