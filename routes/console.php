<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Requires the normal Laravel schedule:run cron every minute.
Schedule::command('tish:dispatch-push')->everyMinute()->withoutOverlapping();

// TISH MEAL PUSH SCHEDULER
Schedule::command('tish:dispatch-meal-push --send')
    ->everyMinute()
    ->withoutOverlapping();
