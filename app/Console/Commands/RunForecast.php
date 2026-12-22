<?php

namespace App\Console\Commands;

use App\Support\ProgressForecast;
use Illuminate\Console\Command;

class RunForecast extends Command
{
    protected $signature = 'ojt:forecast';

    protected $description = 'Credit approved task hours, then update every placed student\'s risk level, risk signals and the cohort forecast';

    public function handle(ProgressForecast $forecast): int
    {
        $r = $forecast->run();
        $this->info($r['students'] ? "Forecast updated for {$r['students']} students ({$r['on_track']} on track)." : 'No students with weekly tasks yet.');

        return self::SUCCESS;
    }
}
