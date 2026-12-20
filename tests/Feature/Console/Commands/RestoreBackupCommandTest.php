<?php

use App\Actions\Backups\RestoreBackup;
use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Support\Backups\Backup;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

use function Pest\Laravel\mock;

it('restores the chosen backup after confirmation', function () {
    Storage::fake('backups');
    storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    $chosen = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    mock(RestoreBackup::class, function (MockInterface $mock) use ($chosen) {
        $mock->shouldReceive('handle')->once()->withArgs(fn (Backup $backup): bool => $backup->id === $chosen->id);
    });

    $this->artisan('app:restore-backup')
        ->expectsQuestion('Which backup should be restored?', $chosen->id)
        ->expectsConfirmation('Replace all current data with the backup from 20 Dec 2026 01:00?', 'yes')
        ->expectsOutputToContain("Backup [{$chosen->id}] restored.")
        ->assertSuccessful();
});

it('restores nothing when the confirmation is declined', function () {
    Storage::fake('backups');
    $backup = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    mock(RestoreBackup::class)->shouldNotReceive('handle');

    $this->artisan('app:restore-backup', ['backup' => $backup->id])
        ->expectsConfirmation('Replace all current data with the backup from 20 Dec 2026 01:00?', 'no')
        ->assertFailed();
});

it('restores the given backup without asking when forced', function () {
    Storage::fake('backups');
    $backup = storeBackup(BackupTrigger::Update, '2026-12-20 01:00:00');
    mock(RestoreBackup::class)->shouldReceive('handle')->once();

    $this->artisan('app:restore-backup', ['backup' => $backup->id, '--force' => true])->assertSuccessful();
});

it('refuses a backup that did not succeed', function () {
    Storage::fake('backups');
    storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    $failed = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00', BackupStatus::Failed, 'Skipped');
    mock(RestoreBackup::class)->shouldNotReceive('handle');

    $this->artisan('app:restore-backup', ['backup' => $failed->id, '--force' => true])
        ->expectsOutputToContain("There is no successful backup [{$failed->id}].")
        ->assertFailed();
});

it('fails when there is no backup to restore', function () {
    Storage::fake('backups');

    $this->artisan('app:restore-backup', ['--force' => true])
        ->expectsOutputToContain('There is no backup to restore.')
        ->assertFailed();
});
