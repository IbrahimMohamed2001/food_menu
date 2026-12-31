<?php

use App\Enums\BackupStatus;
use App\Enums\BackupTrigger;
use App\Models\AuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('downloads a backup for administrators, named after the hotel and its local time', function () {
    Storage::fake('backups');
    config(['app.name' => 'Nile Hotel', 'app.display_timezone' => 'Africa/Cairo']);
    $backup = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $response = $this->get(route('filament.admin.backups.download', ['backup' => $backup->id]));

    $response->assertOk()->assertDownload('nile-hotel-backup-2026-12-20-0300.zip');
    expect($response->streamedContent())->toBe('archive contents')
        ->and(AuditEntry::query()->latest('id')->first())
        ->user_id->toBe($admin->id)
        ->description->toBe('Downloaded the backup of 20 Dec 2026, 03:00');
});

it('returns 403 to staff who cannot manage backups', function () {
    Storage::fake('backups');
    $backup = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');
    $this->actingAs(User::factory()->menuManager()->create());

    $this->get(route('filament.admin.backups.download', ['backup' => $backup->id]))->assertForbidden();
});

it('sends guests to the login page', function () {
    Storage::fake('backups');
    $backup = storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00');

    $this->get(route('filament.admin.backups.download', ['backup' => $backup->id]))->assertRedirect('/admin/login');
});

it('returns 404 for a backup without an archive', function (string $id) {
    Storage::fake('backups');
    storeBackup(BackupTrigger::Nightly, '2026-12-20 01:00:00', BackupStatus::Failed, 'Skipped');
    $this->actingAs(User::factory()->admin()->create());

    $this->get("/admin/backups/{$id}/download")->assertNotFound();
})->with([
    'a failed backup' => '20261220-010000-nightly',
    'an unknown backup' => '20261221-010000-nightly',
    'a path out of the disk' => '..%2F..%2F.env',
]);
