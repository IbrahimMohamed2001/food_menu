<?php

use App\Models\AuditEntry;
use App\Models\AuditSetting;

it('is deleted by the nightly cleanup once it is older than the time administrators chose', function (?int $months, string $deletedAt, string $keptAt) {
    $this->travelTo('2026-12-31 02:00:00');
    if ($months !== null) {
        AuditSetting::current()->update(['retention_months' => $months]);
    }
    $oldEntry = AuditEntry::factory()->create(['created_at' => $deletedAt]);
    $recentEntry = AuditEntry::factory()->create(['created_at' => $keptAt]);

    $this->artisan('model:prune', ['--model' => [AuditEntry::class]])->assertSuccessful();

    $this->assertModelMissing($oldEntry);
    $this->assertModelExists($recentEntry);
})->with([
    'six months until changed' => [null, '2026-06-30 01:59:59', '2026-06-30 02:00:00'],
    'a year' => [12, '2025-12-31 01:59:59', '2025-12-31 02:00:00'],
]);
