<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Support\Backups\BackupRepository;
use Illuminate\Support\Facades\Storage;

it('lists the backups newest first', function () {
    Storage::fake('backups');
    storeBackup(BackupTrigger::Nightly, '2026-12-18 01:00:00');
    storeBackup(BackupTrigger::Manual, '2026-12-20 09:30:00');
    storeBackup(BackupTrigger::Update, '2026-12-19 14:00:00');

    $ids = app(BackupRepository::class)->all()->pluck('id')->all();

    expect($ids)->toBe(['20261220-093000-manual', '20261219-140000-update', '20261218-010000-nightly']);
});

it('reports a backup that is still running after an hour as not finished', function () {
    Storage::fake('backups');
    $this->travelTo('2026-12-20 03:00:00');
    $backup = app(BackupRepository::class)->start(BackupTrigger::Nightly);
    $this->travelTo('2026-12-20 04:01:00');

    $found = app(BackupRepository::class)->find($backup->id);

    expect($found->status)->toBe(BackupStatus::Failed)
        ->and($found->failureReason)->toBe('The backup did not finish.');
});

it('numbers a second backup started in the same second', function () {
    Storage::fake('backups');
    $this->freezeTime();
    $repository = app(BackupRepository::class);
    $first = $repository->start(BackupTrigger::Manual);

    $second = $repository->start(BackupTrigger::Manual);

    expect($second->id)->toBe("{$first->id}-2");
});

it('finds only backup IDs, so a crafted ID cannot reach other files', function (string $id) {
    Storage::fake('backups');
    Storage::disk('backups')->put('notes.json', '{}');

    expect(app(BackupRepository::class)->find($id))->toBeNull();
})->with([
    'a path out of the disk' => '../../.env',
    'another file on the disk' => 'notes',
    'a valid ID with a path in front' => 'x/20261220-030000-nightly',
]);

it('protects the newest successful backup, even when a newer backup failed', function () {
    Storage::fake('backups');
    $older = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    $newestSuccessful = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    $failed = storeBackup(BackupTrigger::Manual, '2026-12-20 08:00:00', BackupStatus::Failed, 'Skipped');
    $repository = app(BackupRepository::class);

    expect($repository->isProtected($newestSuccessful))->toBeTrue()
        ->and($repository->isProtected($older))->toBeFalse()
        ->and($repository->isProtected($failed))->toBeFalse()
        ->and(fn () => $repository->delete($newestSuccessful))->toThrow(LogicException::class);
});

it('deletes a backup together with its archive', function () {
    Storage::fake('backups');
    $older = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    app(BackupRepository::class)->delete($older);

    Storage::disk('backups')->assertMissing([$older->archiveFileName(), $older->manifestFileName()]);
});
