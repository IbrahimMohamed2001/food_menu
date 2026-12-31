<?php

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use Modules\Rooms\Actions\GeneratePairingCode;
use Modules\Rooms\Actions\RevokeDevice;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

it('records rooms that are added, changed and deleted', function () {
    $trail = auditTrailOf(function () {
        $room = Room::factory()->create(['room_number' => '305', 'floor' => '3', 'is_active' => true]);
        $room->update(['room_number' => '306', 'floor' => null, 'is_active' => false]);
        $room->delete();
    });

    expect($trail)->toBe([
        'Added room 305',
        'Changed the number of room 305 to 306',
        'Changed the floor of room 306 from 3 to none',
        'Deactivated room 306',
        'Deleted room 306',
    ]);
});

it('records a paired tablet under whoever issued the code', function () {
    $admin = User::factory()->admin()->create();
    $room = Room::factory()->create(['room_number' => '305']);
    $generate = new GeneratePairingCode;
    $pair = function () use ($generate, $room, $admin): void {
        $generate->execute($room, $admin->id);
        $this->postJson('/api/v1/devices/pair', ['code' => $generate->plainCode(), 'device_name' => 'Tablet'])->assertCreated();
    };

    $trail = auditTrailOf(function () use ($pair) {
        $pair();
        $pair();
    });

    expect($trail)->toBe([
        'Paired a tablet to room 305',
        'Paired a tablet to room 305, replacing the one before',
    ])->and(AuditEntry::query()->latest('id')->first())
        ->user_id->toBe($admin->id)
        ->area->toBe(AuditArea::Rooms);
});

it('records an unpaired tablet with the room it was in', function () {
    $device = Device::factory()->for(Room::factory()->create(['room_number' => '305']))->create();

    expect(auditTrailOf(fn () => app(RevokeDevice::class)->execute($device)))->toBe(['Unpaired the tablet of room 305'])
        ->and($device->fresh()->isActive())->toBeFalse();
});
