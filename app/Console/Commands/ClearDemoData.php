<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ClearDemoData extends Command
{
    protected $signature = 'ojt:clear-demo {--force : Do not ask for confirmation}';

    protected $description = 'Remove every student, company, supervisor, log and evaluation. Keeps colleges, programs and OJT hours, requirements, settings, holidays and administrator accounts';

    /** Tables left untouched */
    private const KEEP = ['migrations', 'colleges', 'programs', 'program_requirement', 'requirements', 'settings', 'holidays'];

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This permanently deletes all students, companies, non-administrator accounts, attendance, evaluations and uploaded files. Colleges, programs, OJT hours, requirements, settings, holidays and administrators are kept. Continue?')) {
            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();

        try {
            foreach (Schema::getTableListing() as $table) {
                $table = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;

                if (in_array($table, self::KEEP, true) || $table === 'users') {
                    continue;
                }

                DB::table($table)->delete();
                $this->line("cleared {$table}");
            }

            // Administrators stay, so you can still sign in
            DB::table('users')->where('role', '!=', 'administrator')->delete();
            DB::table('users')->update(array_filter(['company_id' => null, 'student_number' => null], fn ($v, $k) => Schema::hasColumn('users', $k), ARRAY_FILTER_USE_BOTH));
            $this->line('cleared users (administrators kept)');
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Uploaded requirement files, evaluation PDFs and the like
        foreach (['local', 'public'] as $disk) {
            foreach (Storage::disk($disk)->directories() as $dir) {
                if ($dir !== 'backups') {
                    Storage::disk($disk)->deleteDirectory($dir);
                }
            }
        }

        Artisan::call('cache:clear');
        $this->info('Done. Colleges, programs, OJT hours and requirements were kept.');

        return self::SUCCESS;
    }
}
