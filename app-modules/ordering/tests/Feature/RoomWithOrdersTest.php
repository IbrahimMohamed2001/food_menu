<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Filament\Resources\Rooms\Pages\EditRoom;
use Modules\Rooms\Models\Room;

/*
 * The Rooms screen belongs to the rooms module, which does not know about orders.
 * These tests live here because only the ordering module creates rooms that cannot be deleted.
 */

it('keeps a room that has orders and tells staff to deactivate it instead', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create(['room_number' => '305']);
    Order::factory()->for($room)->create();

    Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->callAction('delete')
        ->assertNotified("Room 305 can't be deleted");

    $this->assertModelExists($room);
});
