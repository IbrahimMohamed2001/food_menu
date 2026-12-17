<?php

use Modules\Rooms\Models\Device;

test('a tablet is online until 15 minutes pass without contact', function (?string $lastSeenAt, bool $isOnline) {
    $this->travelTo('2026-12-16 12:00:00');
    $device = Device::factory()->create(['last_seen_at' => $lastSeenAt]);

    expect($device->isOnline())->toBe($isOnline)
        ->and(Device::online()->whereKey($device->id)->exists())->toBe($isOnline)
        ->and(Device::offline()->whereKey($device->id)->exists())->toBe(! $isOnline);
})->with([
    'seen 14 minutes ago' => ['2026-12-16 11:46:00', true],
    'seen exactly 15 minutes ago' => ['2026-12-16 11:45:00', false],
    'never seen since pairing' => [null, false],
]);
