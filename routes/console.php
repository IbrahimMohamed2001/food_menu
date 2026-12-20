<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The nightly backup (M10). The scheduler in the installation package runs it, at the time set in
// config/backups.php in the hotel's display time zone.
Schedule::command('app:backup', ['--trigger' => 'nightly'])
    ->dailyAt(config('backups.nightly_time'))
    ->timezone(config('app.display_timezone'));
