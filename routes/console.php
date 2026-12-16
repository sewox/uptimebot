<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('monitors:dispatch')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('heartbeats:check')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('maintenance:notify')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('checks:decide')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('incidents:remind')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('checks:prune')
    ->daily()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('app:check-updates')
    ->cron(config('uptime.updates.check_interval', '0 23 * * 0'))
    ->withoutOverlapping()
    ->onOneServer();
