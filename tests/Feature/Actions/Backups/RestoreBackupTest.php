<?php

use App\Actions\Backups\RestoreBackup;
use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Support\Backups\Backup;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * A successful backup whose archive holds a dump and one image, as CreateBackup writes it.
 */
function backupWithImage(string $imagePath, string $imageContents): Backup
{
    $backup = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    $archive = new ZipArchive;
    $archive->open(Storage::disk('backups')->path($backup->archiveFileName()), ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $archive->addFromString('database.dump', 'database dump');
    $archive->addFromString("images/{$imagePath}", $imageContents);
    $archive->close();

    return $backup;
}

it('replaces the database and the uploaded images with the backup', function () {
    Storage::fake('backups');
    Storage::fake('public');
    $backup = backupWithImage('menu-items/lentil-soup.webp', 'soup photo');
    Storage::disk('public')->put('menu-items/new-dessert.webp', 'dessert photo');
    Storage::disk('public')->put('.gitignore', '*');
    Cache::put('menu.etag', 'from before the restore');
    Process::fake();

    app(RestoreBackup::class)->handle($backup);

    Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'pg_restore'
        && end($process->command) === Storage::disk('backups')->path("restore-{$backup->id}/database.dump"));
    Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'psql'
        && in_array('--single-transaction', $process->command, true)
        && in_array('--command=DROP SCHEMA public CASCADE; CREATE SCHEMA public;', $process->command, true));
    expect(Storage::disk('public')->get('menu-items/lentil-soup.webp'))->toBe('soup photo');
    Storage::disk('public')->assertMissing('menu-items/new-dessert.webp');
    Storage::disk('public')->assertExists('.gitignore');
    Storage::disk('backups')->assertMissing("restore-{$backup->id}");
    expect(Cache::has('menu.etag'))->toBeFalse();
});

it('keeps the current images when the database cannot be restored', function () {
    Storage::fake('backups');
    Storage::fake('public');
    $backup = backupWithImage('menu-items/lentil-soup.webp', 'soup photo');
    Storage::disk('public')->put('menu-items/new-dessert.webp', 'dessert photo');
    Process::fake(['*psql*' => Process::result(errorOutput: 'syntax error', exitCode: 3)]);

    expect(fn () => app(RestoreBackup::class)->handle($backup))->toThrow(ProcessFailedException::class);

    Storage::disk('public')->assertExists('menu-items/new-dessert.webp');
    Storage::disk('public')->assertMissing('menu-items/lentil-soup.webp');
    Storage::disk('backups')->assertMissing("restore-{$backup->id}");
});

it('refuses a backup that did not succeed', function () {
    Storage::fake('backups');
    $backup = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00', BackupStatus::Failed, 'Skipped');
    Process::fake();

    expect(fn () => app(RestoreBackup::class)->handle($backup))->toThrow(InvalidArgumentException::class);

    Process::assertNothingRan();
});
