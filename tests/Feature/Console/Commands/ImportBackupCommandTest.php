<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Support\Backups\BackupRepository;
use Illuminate\Support\Facades\Storage;

/**
 * A zip like the ones the Backups page downloads, written outside the backups disk.
 * Fake the `local` disk first.
 *
 * @param  array<string, string>  $files
 */
function downloadedBackup(array $files): string
{
    $path = Storage::disk('local')->path('downloaded-backup.zip');
    $archive = new ZipArchive;
    $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    foreach ($files as $name => $contents) {
        $archive->addFromString($name, $contents);
    }

    $archive->close();

    return $path;
}

function manifestFor(string $id): string
{
    return json_encode(['id' => $id, 'trigger' => 'nightly', 'status' => 'running', 'started_at' => '2026-12-20T01:00:00Z', 'app_version' => '1.0.0']);
}

it('adds a downloaded backup to the server, ready to restore', function () {
    Storage::fake('backups');
    Storage::fake('local');
    $file = downloadedBackup(['backup.json' => manifestFor('20261220-010000-nightly'), 'database.dump' => 'database dump']);

    $this->artisan('app:import-backup', ['file' => $file])
        ->expectsOutputToContain('Backup [20261220-010000-nightly] imported.')
        ->assertSuccessful();

    $backup = app(BackupRepository::class)->find('20261220-010000-nightly');
    expect($backup->status)->toBe(BackupStatus::Succeeded)
        ->and($backup->trigger)->toBe(BackupTrigger::Nightly)
        ->and($backup->sizeInBytes)->toBe(filesize($file));
    Storage::disk('backups')->assertExists('20261220-010000-nightly.zip');
});

it('refuses a file that is not a backup', function (array $files) {
    Storage::fake('backups');
    Storage::fake('local');
    $file = downloadedBackup($files);

    $this->artisan('app:import-backup', ['file' => $file])
        ->expectsOutputToContain('is not a backup downloaded from the Backups page.')
        ->assertFailed();

    expect(Storage::disk('backups')->allFiles())->toBeEmpty();
})->with([
    'a zip without a database' => [['backup.json' => manifestFor('20261220-010000-nightly')]],
    'a zip without a manifest' => [['database.dump' => 'database dump']],
    'a manifest whose ID is a path' => [['backup.json' => manifestFor('../../../.env'), 'database.dump' => 'database dump']],
]);

it('refuses a backup the server already has', function () {
    Storage::fake('backups');
    Storage::fake('local');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    $file = downloadedBackup(['backup.json' => manifestFor('20261220-010000-nightly'), 'database.dump' => 'database dump']);

    $this->artisan('app:import-backup', ['file' => $file])
        ->expectsOutputToContain('This server already has backup [20261220-010000-nightly].')
        ->assertFailed();
});
