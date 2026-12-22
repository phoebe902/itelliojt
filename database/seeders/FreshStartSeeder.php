<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Program;
use App\Models\User;
use App\Support\Files;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Puts the system in the state of a newly implemented one, for testing from scratch.
 *
 * KEEPS (what a university sets up once): the administrator account, colleges and programs with their OJT hours,
 * the requirement list, holidays, settings (incl. the evaluation form), and the partner company profiles with their
 * college links.
 *
 * REMOVES (everything that happens during an internship, and every demo person): all other accounts, students,
 * applications, placements, attendance, requirements submissions, evaluations, tasks, schedule, monitoring reports,
 * action plans, risk and analytics data, this semester's ratings, audit logs, sessions and notifications' read state, and every uploaded file.
 * Companies keep a starting 5 intern slots each (so you can test), and lose their supervisor names: enter the real ones in the UI.
 * Last, RiskDemoSeeder adds three test interns (on track, at risk, HIGH risk) with the company supervisor and faculty supervisor they need,
 * and CompletedDemoSeeder adds one intern whose OJT is already completed (hours, tasks, requirements and evaluation all done).
 * ProgramDemoSeeder then adds five interns to every other program of every college (on track, at risk, completed and some
 * unplaced), with one faculty supervisor per college and a company supervisor for each company that hosts them.
 * They then get HISTORICAL ratings from the previous two batches (see HistoricalRatingSeeder), so interns of this semester
 * can already see what earlier interns said. Those belong to no student account.
 *
 * Run it on an empty database or on one that holds the demo data:
 *
 *     php artisan migrate:fresh && php artisan db:seed --class=FreshStartSeeder
 *     php artisan db:seed --class=FreshStartSeeder              (wipes the activity data in place)
 *
 * It refuses to run in production unless OJT_ALLOW_RESET=true is set. Use a separate test database.
 */
class FreshStartSeeder extends Seeder
{
    /** Tables that are emptied completely */
    private const WIPE = [
        // people and their records
        'students', 'applications', 'placements',
        'attendance_logs', 'attendance_corrections', 'rest_day_requests',
        'requirement_submissions',
        'evaluations', 'company_ratings',
        'weekly_tasks', 'task_entries', 'task_reschedule_requests',
        'schedule_events', 'monitoring_reports', 'progress_notes',
        'action_plans', 'action_plan_items', 'catchup_plans',
        // analytics, risk and forecasts (demo numbers or computed from the records above)
        'risk_snapshots', 'risk_signals', 'risk_signal_student', 'forecast_snapshots', 'metric_snapshots',
        'interventions', 'competencies', 'competency_student',
        // links between demo faculty and programs
        'program_user',
        // trail, sessions and queues
        'audit_logs', 'sessions', 'password_reset_tokens', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
    ];

    /** Tables that stay as they are (users is trimmed to the administrators; companies is cleaned below) */
    private const KEEP = [
        'migrations', 'users', 'colleges', 'programs', 'program_requirement', 'requirements',
        'settings', 'holidays', 'companies', 'college_company', 'sqlite_sequence',
    ];

    public function run(): void
    {
        if (app()->environment('production') && ! filter_var(env('OJT_ALLOW_RESET'), FILTER_VALIDATE_BOOL)) {
            $this->command?->error('Refusing to wipe a production database. Set OJT_ALLOW_RESET=true if you really mean it.');

            return;
        }

        $this->command?->warn('Fresh start on database "' . DB::connection()->getDatabaseName() . '".');

        Schema::disableForeignKeyConstraints();

        $this->wipeActivity();
        $this->trimUsers();
        $this->wipeFiles();

        Schema::enableForeignKeyConstraints();

        // Setup data. All of these can be run again without duplicating anything.
        $this->call([ProgramSeeder::class, CompanySeeder::class, RequirementSeeder::class]);
        if (! User::where('role', UserRole::Administrator->value)->exists()) {
            $this->call(UserSeeder::class);
        }

        $this->cleanCompanies();
        $this->call(HistoricalRatingSeeder::class);
        $this->call(RiskDemoSeeder::class);        // the on-track / at-risk / high-risk test interns (see RiskDemoSeeder)
        $this->call(CompletedDemoSeeder::class);   // an intern whose OJT is already completed
        $this->call(ProgramDemoSeeder::class);     // five interns in every other program: on track, at risk, completed, unplaced
        Program::where('code', 'BSCS')->update(['name' => 'BS Computer Science']);

        $this->report();
    }

    private function wipeActivity(): void
    {
        foreach (self::WIPE as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    }

    /** Only administrator accounts survive; everyone else is recreated through the UI (that tests FR-01) */
    private function trimUsers(): void
    {
        User::where('role', '!=', UserRole::Administrator->value)->delete();
        User::query()->update(['college_id' => null]);
    }

    /** Uploaded documents, evaluation signatures and the like. Both disks, everything except .gitignore files */
    private function wipeFiles(): void
    {
        foreach ([Files::DISK, 'public'] as $disk) {
            $storage = Storage::disk($disk);
            foreach ($storage->directories() as $dir) {
                $storage->deleteDirectory($dir);
            }
            foreach ($storage->files() as $file) {
                if (! str_starts_with(basename($file), '.')) {
                    $storage->delete($file);
                }
            }
        }
    }

    /** Intern slots every company starts with, so placements and applications can be tried straight away. Company supervisors change their own. */
    public const STARTING_SLOTS = 5;

    /** The organisations are real; the supervisor names and the demo ratings were invented, and the slots are a starting value */
    private function cleanCompanies(): void
    {
        Company::query()->update(['capacity' => self::STARTING_SLOTS, 'supervisor_name' => null, 'rating' => null]);
    }

    private function report(): void
    {
        $command = $this->command;
        if (! $command) {
            return;
        }

        $command->info('Kept:    ' . User::where('role', UserRole::Administrator->value)->count() . ' administrator, ' . DB::table('colleges')->count() . ' colleges, ' . DB::table('programs')->count() . ' programs, '
            . DB::table('requirements')->count() . ' requirements, ' . DB::table('holidays')->count() . ' holidays, ' . DB::table('companies')->count() . ' companies (' . self::STARTING_SLOTS . ' intern slots each).');
        $command->info('Seeded:  ' . DB::table('company_ratings')->count() . ' historical company ratings from ' . implode(' and ', HistoricalRatingSeeder::batches()) . '.');
        $command->info('Removed: every other account, student, record, snapshot, audit entry and uploaded file.');
        $command->info('Demo interns (password "password"): ontrack@student.test, atrisk@student.test, highrisk@student.test, completed@student.test (OJT completed).');
        $command->info('Program interns (password "password"): <program>.<1-5>@student.test, e.g. bsis.1@student.test; faculty.<college>@example.test per college.');
        $command->info('Demo supervisors: riskdemo.supervisor@company.test (company), riskdemo.faculty@example.test (faculty).');

        $known   = array_merge(self::WIPE, self::KEEP);
        $unknown = collect(Schema::getTableListing())->map(fn ($t) => str($t)->afterLast('.')->toString())->reject(fn ($t) => in_array($t, $known, true))->values();
        if ($unknown->isNotEmpty()) {
            $command->warn('Not classified, left untouched: ' . $unknown->implode(', ') . '. Add them to WIPE or KEEP in FreshStartSeeder.');
        }

        $command->newLine();
        $command->line('Next: sign in as ' . User::where('role', UserRole::Administrator->value)->value('email') . ', then create the coordinator, faculty and company supervisors under Users.');
        $command->line('Then: set each college\'s real OJT hours (Colleges) and the requirement deadlines. Company supervisors set their own open slots and contacts.');
    }
}
