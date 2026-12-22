<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SecurityCheck extends Command
{
    protected $signature   = 'ojt:security-check';
    protected $description = 'Check the server settings that protect accounts and data (run it after deploying)';

    public function handle(): int
    {
        $rows = \App\Support\SecurityCheck::run();

        $this->table(['Check', 'Result', 'Note'], array_map(fn ($r) => [
            $r['label'],
            ['ok' => 'OK', 'warn' => 'WARN', 'fail' => 'FAIL'][$r['status']],
            $r['status'] === 'ok' ? '' : $r['detail'],
        ], $rows));

        $fails = count(array_filter($rows, fn ($r) => $r['status'] === 'fail'));
        $warns = count(array_filter($rows, fn ($r) => $r['status'] === 'warn'));

        $fails ? $this->error("{$fails} problem(s) to fix" . ($warns ? " and {$warns} warning(s)." : '.'))
               : $this->info($warns ? "No failures, {$warns} warning(s)." : 'All checks passed.');

        return $fails ? self::FAILURE : self::SUCCESS;
    }
}
