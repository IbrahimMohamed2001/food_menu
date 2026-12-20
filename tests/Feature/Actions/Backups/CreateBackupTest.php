<?php

use App\Actions\Backups\CreateBackup;
use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Exceptions\BackupAlreadyRunningException;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

it('backs up the database and the uploaded images into one archive', function () {
    Storage::fake('backups');
    Storage::fake('public');
    Storage::disk('public')->put('menu-items/lentil-soup.webp', 'soup photo');
    Storage::disk('public')->put('.gitignore', '*');
    fakePgDump();
    fakeDisk(totalBytes: gigabytes(100), freeBytes: gigabytes(50));

    $backup = app(CreateBackup::class)->handle(BackupTrigger::Nightly);

    expect($backup->status)->toBe(BackupStatus::Succeeded)
        ->and($backup->sizeInBytes)->toBe(Storage::disk('backups')->size($backup->archiveFileName()));
    $archive = new ZipArchive;
    $archive->open(Storage::disk('backups')->path($backup->archiveFileName()));
    expect($archive->getFromName('database.dump'))->toBe('database dump')
        ->and($archive->getFromName('images/menu-items/lentil-soup.webp'))->toBe('soup photo')
        ->and($archive->locateName('images/.gitignore'))->toBeFalse()
        ->and(json_decode($archive->getFromName('backup.json'), true)['trigger'])->toBe('nightly');
    expect(json_decode(Storage::disk('backups')->get($backup->manifestFileName()), true)['status'])->toBe('succeeded');
    Storage::disk('backups')->assertMissing("{$backup->id}.dump");
    Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'pg_dump' && in_array('--format=custom', $process->command, true));
});

it('leaves the cache out of the backup, so a restore brings back no lock', function () {
    Storage::fake('backups');
    Storage::fake('public');
    fakePgDump();
    fakeDisk(totalBytes: gigabytes(100), freeBytes: gigabytes(50));

    app(CreateBackup::class)->handle(BackupTrigger::Nightly);

    Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'pg_dump'
        && in_array('--exclude-table-data=cache', $process->command, true)
        && in_array('--exclude-table-data=cache_locks', $process->command, true));
});

it('records the failure when the database cannot be copied', function () {
    Storage::fake('backups');
    Storage::fake('public');
    Exceptions::fake();
    Process::fake(['*pg_dump*' => Process::result(errorOutput: 'connection refused', exitCode: 1)]);
    fakeDisk(totalBytes: gigabytes(100), freeBytes: gigabytes(50));

    $backup = app(CreateBackup::class)->handle(BackupTrigger::Nightly);

    expect($backup->status)->toBe(BackupStatus::Failed)
        ->and($backup->failureReason)->toBe('The database could not be copied. The server log has the details.');
    expect(json_decode(Storage::disk('backups')->get($backup->manifestFileName()), true)['status'])->toBe('failed');
    Storage::disk('backups')->assertMissing([$backup->archiveFileName(), "{$backup->id}.dump"]);
    Exceptions::assertReported(ProcessFailedException::class);
});

it('skips the backup when it would leave less than 2 GB free', function () {
    Storage::fake('backups');
    Storage::fake('public');
    Storage::disk('public')->put('menu-items/lentil-soup.webp', str_repeat('x', 20));
    Process::fake();
    fakeDisk(totalBytes: gigabytes(32), freeBytes: gigabytes(2) + 49);
    fakeDatabaseSize(30);

    $backup = app(CreateBackup::class)->handle(BackupTrigger::Nightly);

    expect($backup->status)->toBe(BackupStatus::Failed)
        ->and($backup->failureReason)->toStartWith('Skipped because the disk is too full');
    Process::assertNothingRan();
});

it('takes the backup when exactly 2 GB stays free, however large the disk', function () {
    Storage::fake('backups');
    Storage::fake('public');
    Storage::disk('public')->put('menu-items/lentil-soup.webp', str_repeat('x', 20));
    fakePgDump();
    fakeDisk(totalBytes: gigabytes(2048), freeBytes: gigabytes(2) + 50);
    fakeDatabaseSize(30);

    $backup = app(CreateBackup::class)->handle(BackupTrigger::Nightly);

    expect($backup->status)->toBe(BackupStatus::Succeeded);
});

it('refuses to start while another backup is running', function () {
    Storage::fake('backups');
    Process::fake();
    Cache::lock('backups.create', 60)->get();

    expect(fn () => app(CreateBackup::class)->handle(BackupTrigger::Manual))->toThrow(BackupAlreadyRunningException::class);

    expect(Storage::disk('backups')->allFiles())->toBeEmpty();
    Process::assertNothingRan();
});
