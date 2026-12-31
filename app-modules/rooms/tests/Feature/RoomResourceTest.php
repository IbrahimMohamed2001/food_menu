<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Rooms\Actions\PairDevice;
use Modules\Rooms\Filament\Resources\Rooms\Actions\GeneratePairingCodeAction;
use Modules\Rooms\Filament\Resources\Rooms\Actions\ShowPairingCodeAction;
use Modules\Rooms\Filament\Resources\Rooms\Actions\UnpairTabletAction;
use Modules\Rooms\Filament\Resources\Rooms\Pages\CreateRoom;
use Modules\Rooms\Filament\Resources\Rooms\Pages\EditRoom;
use Modules\Rooms\Filament\Resources\Rooms\Pages\ListRooms;
use Modules\Rooms\Filament\Resources\Rooms\RoomResource;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

it('returns 403 to non-administrators opening room management', function () {
    $this->actingAs(User::factory()->menuManager()->create())
        ->get(RoomResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->orderOperator()->create())
        ->get(RoomResource::getUrl('index'))
        ->assertForbidden();
});

it('lists rooms for administrators', function () {
    $this->actingAs(User::factory()->admin()->create());
    $rooms = Room::factory()->count(3)->create();

    Livewire::test(ListRooms::class)
        ->assertOk()
        ->assertCanSeeTableRecords($rooms);
});

/**
 * Three rooms: one whose tablet was seen 2 minutes ago, one whose tablet was last seen an hour ago,
 * and one without a tablet.
 *
 * @return array{online: Room, offline: Room, notPaired: Room}
 */
function roomsByTabletStatus(): array
{
    $online = Room::factory()->create();
    Device::factory()->for($online)->create(['last_seen_at' => now()->subMinutes(2), 'app_version' => '1.2.0']);
    $offline = Room::factory()->create();
    Device::factory()->for($offline)->create(['last_seen_at' => now()->subHour(), 'app_version' => '1.1.0']);

    return ['online' => $online, 'offline' => $offline, 'notPaired' => Room::factory()->create()];
}

it('shows each room\'s tablet as online or offline, with its app version', function () {
    $this->actingAs(User::factory()->admin()->create());
    $rooms = roomsByTabletStatus();

    $page = Livewire::test(ListRooms::class);

    $page->assertTableColumnStateSet('tablet_status', 'Online', $rooms['online'])
        ->assertTableColumnStateSet('tablet_status', 'Offline', $rooms['offline'])
        ->assertTableColumnStateSet('tablet_status', null, $rooms['notPaired'])
        ->assertTableColumnStateSet('activeDevice.app_version', '1.2.0', $rooms['online'])
        ->assertTableColumnStateSet('activeDevice.app_version', '1.1.0', $rooms['offline']);
});

it('filters rooms by the state of their tablet', function (string $filter, string $listedRoom) {
    $this->actingAs(User::factory()->admin()->create());
    $rooms = roomsByTabletStatus();

    $page = Livewire::test(ListRooms::class)->filterTable('tablet', $filter);

    $page->assertCanSeeTableRecords([$rooms[$listedRoom]])
        ->assertCanNotSeeTableRecords(array_values(array_diff_key($rooms, [$listedRoom => true])));
})->with([
    'online' => ['online', 'online'],
    'offline' => ['offline', 'offline'],
    'not paired' => ['not_paired', 'notPaired'],
]);

it('creates a room', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateRoom::class)
        ->fillForm([
            'room_number' => '101',
            'floor' => '1',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $room = Room::where('room_number', '101')->sole();
    expect($room->floor)->toBe('1')
        ->and($room->is_active)->toBeTrue();
});

it('rejects duplicate room number', function () {
    $this->actingAs(User::factory()->admin()->create());
    Room::factory()->create(['room_number' => '102']);

    Livewire::test(CreateRoom::class)
        ->fillForm([
            'room_number' => '102',
            'floor' => '1',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['room_number' => 'unique']);
});

it('opens a dialog showing a code that pairs a tablet to the room', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create(['room_number' => '105']);

    $page = Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->callAction(GeneratePairingCodeAction::class);

    $code = $page->get('mountedActions.0.arguments.code');
    $page->assertHasNoErrors()
        ->assertActionMounted(ShowPairingCodeAction::getDefaultName())
        ->assertMountedActionModalSee(['Pair a tablet with room 105', $code]);
    expect(app(PairDevice::class)->execute($code, 'Room 105 tablet', null)->room_id)->toBe($room->id);
});

it('does not allow deleting a room with an active paired device', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $room = Room::factory()->create();
    Device::factory()->create(['room_id' => $room->id]);

    Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->assertActionDisabled('delete');
});

it('unpairs the tablet from the edit page', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create();
    $device = Device::factory()->create(['room_id' => $room->id]);
    $device->createToken('t');

    Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->callAction(UnpairTabletAction::class)
        ->assertNotified();

    expect($device->fresh()->isActive())->toBeFalse()
        ->and($device->tokens()->count())->toBe(0);
});

it('hides the unpair action when no tablet is paired', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create();

    Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->assertActionHidden(UnpairTabletAction::class);
});

it('deletes a room that nothing else refers to', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create();

    Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->callAction('delete')
        ->assertNotified();

    $this->assertModelMissing($room);
});

it('allows deleting a room once its tablet is unpaired', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create();
    Device::factory()->create(['room_id' => $room->id])->revoke();

    Livewire::test(EditRoom::class, ['record' => $room->getRouteKey()])
        ->assertActionEnabled('delete');
});
