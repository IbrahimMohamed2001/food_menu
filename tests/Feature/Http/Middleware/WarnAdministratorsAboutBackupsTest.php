<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Last night's backup failed, at a hotel in Cairo, the morning after.
 */
function failedNightlyBackup(): void
{
    config(['app.display_timezone' => 'Africa/Cairo']);
    test()->travelTo(CarbonImmutable::parse('2026-12-20 09:00', 'Africa/Cairo'));
    storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00', BackupStatus::Failed, 'The database could not be copied.');
}

it('shows administrators a toast when the nightly backup failed', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    failedNightlyBackup();
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin')->assertOk();

    Notification::assertNotified('The nightly backup failed');
});

it('shows administrators a toast when the disk is nearly full', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 150);
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin')->assertOk();

    Notification::assertNotified('The server\'s disk is 85% full');
});

it('shows each warning once per session', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    failedNightlyBackup();
    $this->actingAs(User::factory()->admin()->create());
    $this->get('/admin');
    Notification::assertNotified('The nightly backup failed');

    $this->get('/admin/orders')->assertOk();

    Notification::assertNotNotified('The nightly backup failed');
});

it('does not warn staff who cannot manage backups', function (string $role) {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 100);
    failedNightlyBackup();
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get('/admin/profile')->assertOk();

    Notification::assertNotNotified();
})->with(['menuManager', 'orderOperator']);
