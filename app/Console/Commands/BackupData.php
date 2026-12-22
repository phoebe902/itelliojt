<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class BackupData extends Command
{
    protected $signature = 'ojt:backup {--auto : Mark as an automatic backup and keep only the latest 14}';

    protected $description = 'Save all OJT data to a compressed backup file in storage/app/backups';

    public function handle(): int
    {
        $name = Backup::create($this->option('auto') ? 'auto' : 'manual');
        if ($this->option('auto')) {
            Backup::prune(14);
        }
        $this->info("Backup saved: storage/app/backups/{$name}");

        return self::SUCCESS;
    }
}
