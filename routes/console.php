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

// Offers to customers who agreed to receive them.
Schedule::command('tish:dispatch-offers --send')
    ->everyMinute()
    ->withoutOverlapping(10);

// "How was your order?", only for a branch that turned the question on.
Schedule::command('tish:dispatch-feedback --send')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);
