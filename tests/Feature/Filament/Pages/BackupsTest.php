<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Filament\Pages\Backups;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('lets only administrators manage backups', function (string $role, bool $allowed) {
    $user = User::factory()->{$role}()->create();

    expect(Gate::forUser($user)->allows('manage-backups'))->toBe($allowed);
})->with([
    'administrator' => ['admin', true],
    'menu manager' => ['menuManager', false],
    'order operator' => ['orderOperator', false],
]);

it('returns 403 to non-administrators opening the Backups page', function () {
    Storage::fake('backups');
    $this->actingAs(User::factory()->orderOperator()->create());

    $this->get(Backups::getUrl())->assertForbidden();
});

it('lists the backups for administrators, with failures and their reasons', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    $this->actingAs(User::factory()->admin()->create());
    $succeeded = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    $failed = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00', BackupStatus::Failed, 'The database could not be copied.');

    Livewire::test(Backups::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$succeeded->id, $failed->id])
        ->assertSee('The database could not be copied.')
        ->assertSee('The server&#039;s disk is 50% full', escape: false);
});

it('takes a backup when an administrator chooses Back up now', function () {
    Storage::fake('backups');
    Storage::fake('public');
    fakePgDump();
    fakeDisk(totalBytes: gigabytes(100), freeBytes: gigabytes(50));
    $this->actingAs(User::factory()->admin()->create());
    $this->travelTo('2026-12-20 09:30:00');

    Livewire::test(Backups::class)->callAction('backUpNow');

    Notification::assertNotified('Backup created');
    Storage::disk('backups')->assertExists('20261220-093000-manual.zip');
});

it('deletes an older backup', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    $this->actingAs(User::factory()->admin()->create());
    $older = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    $trail = auditTrailOf(fn () => Livewire::test(Backups::class)->callAction(TestAction::make('delete')->table($older->id)));

    Storage::disk('backups')->assertMissing([$older->archiveFileName(), $older->manifestFileName()]);
    expect($trail)->toBe(['Deleted the backup of 19 Dec 2026, 01:00']);
});

it('offers no delete for the newest successful backup', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    $this->actingAs(User::factory()->admin()->create());
    $newest = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    Livewire::test(Backups::class)->assertActionHidden(TestAction::make('delete')->table($newest->id));
});

it('keeps the newest successful backup when it is among the selected backups', function () {
    Storage::fake('backups');
    fakeDisk(totalBytes: 1000, freeBytes: 500);
    $this->actingAs(User::factory()->admin()->create());
    $older = storeBackup(BackupTrigger::Nightly, '2026-12-19 01:00:00');
    $newest = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    Livewire::test(Backups::class)
        ->selectTableRecords([$older->id, $newest->id])
        ->callAction(TestAction::make('deleteSelected')->table()->bulk());

    Storage::disk('backups')->assertMissing($older->manifestFileName());
    Storage::disk('backups')->assertExists([$newest->archiveFileName(), $newest->manifestFileName()]);
    Notification::assertNotified('Deleted 1 backup');
});
