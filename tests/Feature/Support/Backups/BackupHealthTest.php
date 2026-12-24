<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Models\BackupSetting;
use App\Support\Backups\BackupHealth;
use App\Support\Backups\BackupWarning;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * The time on the hotel's clock in Cairo, where 03:00 is 01:00 UTC in December.
 */
function atHotelTime(string $time): void
{
    config(['app.display_timezone' => 'Africa/Cairo']);
    test()->travelTo(CarbonImmutable::parse($time, 'Africa/Cairo'));
}

/**
 * @return list<string>
 */
function warningTitles(): array
{
    return array_map(fn (BackupWarning $warning): string => $warning->title, app(BackupHealth::class)->warnings());
}

it('has nothing to report when last night\'s backup succeeded and the disk has room', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    expect(warningTitles())->toBe([]);
});

it('warns when last night\'s backup failed, with the reason', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00', BackupStatus::Failed, 'The database could not be copied.');

    $warnings = app(BackupHealth::class)->warnings();

    expect($warnings)->toHaveCount(1)
        ->and($warnings[0]->title)->toBe('The nightly backup failed')
        ->and($warnings[0]->body)->toBe('The database could not be copied.');
});

it('warns when last night\'s backup did not run', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');

    expect(warningTitles())->toBe(['The nightly backup did not run']);
});

it('waits an hour after the backup time before calling it missing', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 03:59');
    storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');

    expect(warningTitles())->toBe([]);
});

it('does not call a backup missing on an installation newer than the last backup time', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 15:00');
    storeBackup(BackupTrigger::Manual, '2026-12-20 10:00:00');

    expect(warningTitles())->toBe([]);
});

it('watches for the nightly backup at the time administrators set', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-19 10:00');
    BackupSetting::current()->update(['nightly_time' => '05:30']);
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    $warnings = app(BackupHealth::class)->warnings();

    expect($warnings)->toHaveCount(1)
        ->and($warnings[0]->title)->toBe('The nightly backup did not run')
        ->and($warnings[0]->body)->toStartWith('No backup was taken at 05:30.');
});

it('does not call a backup missing that was due at a new time before an administrator chose it', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 14:30');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    BackupSetting::current()->update(['nightly_time' => '13:00']);

    expect(warningTitles())->toBe([]);
});

it('calls a backup missing that was due at the new time after an administrator chose it', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    atHotelTime('2026-12-20 12:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    BackupSetting::current()->update(['nightly_time' => '13:00']);
    $this->travelTo(CarbonImmutable::parse('2026-12-20 14:30', 'Africa/Cairo'));

    expect(warningTitles())->toBe(['The nightly backup did not run']);
});

it('warns once the disk is 80% full and has less than 10 GB free', function (float $totalGigabytes, float $freeGigabytes, array $titles) {
    Storage::fake('backups');
    fakeDisk(totalBytes: gigabytes($totalGigabytes), freeBytes: gigabytes($freeGigabytes));
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    expect(warningTitles())->toBe($titles);
})->with([
    'a small disk under 80% full' => [32, 6.5, []],
    'a small disk 80% full' => [32, 6.3, ['The server\'s disk is 80% full']],
    'a large disk 80% full with 400 GB free' => [2048, 409.6, []],
    'a large disk with exactly 10 GB free' => [2048, 10, []],
    'a large disk with under 10 GB free' => [2048, 9.9, ['The server\'s disk is 99% full']],
]);

it('warns at the disk levels administrators set', function (float $totalGigabytes, float $freeGigabytes, array $titles) {
    Storage::fake('backups');
    fakeDisk(totalBytes: gigabytes($totalGigabytes), freeBytes: gigabytes($freeGigabytes));
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    BackupSetting::current()->update(['disk_warning_percent' => 90, 'disk_warning_free_gigabytes' => 150]);

    expect(warningTitles())->toBe($titles);
})->with([
    'a small disk 81% full, under the new 90%' => [32, 6, []],
    'a large disk 90% full, with less than the new 150 GB free' => [1000, 100, ['The server\'s disk is 90% full']],
]);

it('tells administrators how much space is free', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: gigabytes(32), freeBytes: gigabytes(6.3));
    atHotelTime('2026-12-20 09:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    expect(app(BackupHealth::class)->warnings()[0]->body)->toStartWith('Only 6.3 GB is free.');
});
