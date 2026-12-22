<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class RestoreData extends Command
{
    protected $signature = 'ojt:restore {file : Backup file name from storage/app/backups}';

    protected $description = 'Replace the current data with a backup (a safety backup is taken first)';

    public function handle(): int
    {
        if (! $this->confirm("This replaces ALL current data with {$this->argument('file')}. Continue?")) {
            return self::FAILURE;
        }

        try {
            Backup::restore($this->argument('file'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Restore complete.');

        return self::SUCCESS;
    }
}
