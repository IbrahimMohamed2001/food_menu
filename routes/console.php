<?php

use App\Models\AuditEntry;
use App\Models\BackupSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The nightly backup (M10). The scheduler in the installation package checks every minute whether
// it is the time administrators set on the Settings page, on the hotel's clock (M11).
// The setting is read when the minute comes, so a new time applies without a restart, and no other
// Artisan command reads the database here.
Schedule::command('app:backup', ['--trigger' => 'nightly'])
    ->everyMinute()
    ->when(fn (): bool => BackupSetting::current()->isNightlyBackupDue())
    ->description('The nightly backup, at the time set on the Settings page');

// Deletes audit entries older than the time administrators set on the Settings page (M15).
Schedule::command('model:prune', ['--model' => [AuditEntry::class]])
    ->dailyAt('04:00')
    ->timezone(config('app.display_timezone'))
    ->description('Delete old audit entries');
