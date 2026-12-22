<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('ojt:backup --auto')->dailyAt('01:00');
Schedule::command('ojt:forecast')->dailyAt('00:00');
Schedule::command('ojt:snapshot')->weeklyOn(1, '00:05');
Schedule::command('ojt:send-reminders')->dailyAt('07:30');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
