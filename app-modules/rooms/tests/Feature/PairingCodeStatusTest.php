<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Rooms\Actions\GeneratePairingCode;
use Modules\Rooms\Actions\PairDevice;
use Modules\Rooms\Livewire\PairingCodeStatus;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\DevicePairingCode;
use Modules\Rooms\Models\Room;

it('hands the exact code to the Copy button as a JavaScript string', function () {
    $room = Room::factory()->create();
    $pairingCode = DevicePairingCode::factory()->for($room)->create();

    Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $pairingCode->id, 'code' => 'K7Q2-XM4P'])
        ->assertSeeHtml("code: 'K7Q2-XM4P'")
        ->assertSee('Copy code');
});

it('shows the code with its expiry time in the display time zone, and keeps checking for the tablet', function () {
    $this->travelTo('2026-12-14 10:00:00');
    config(['app.display_timezone' => 'Africa/Cairo']);
    $room = Room::factory()->create();
    $pairingCode = DevicePairingCode::factory()->for($room)->create(['code_hash' => hash('sha256', 'K7Q2XM4P')]);

    Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $pairingCode->id, 'code' => 'K7Q2-XM4P'])
        ->assertSee('K7Q2-XM4P')
        ->assertSee('Valid until 12:15')
        ->assertSee('Waiting for the tablet')
        ->assertSeeHtml('wire:poll.3s')
        ->assertDontSee('This room already has a tablet');
});

it('warns that a new tablet disconnects the room\'s current one', function () {
    $room = Room::factory()->create();
    Device::factory()->for($room)->create(['name' => 'Old tablet', 'paired_at' => '2026-12-12 09:00:00']);
    $pairingCode = DevicePairingCode::factory()->for($room)->create();

    Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $pairingCode->id, 'code' => 'K7Q2-XM4P'])
        ->assertSee('This room already has a tablet')
        ->assertSee('the current one (“Old tablet”), paired on 12 Dec 2026, is disconnected.');
});

it('switches to "Tablet paired" and stops checking once a tablet uses the code', function () {
    $this->travelTo('2026-12-14 10:00:00');
    $room = Room::factory()->create(['room_number' => '305']);
    $pairingCode = DevicePairingCode::factory()->for($room)->create(['code_hash' => hash('sha256', 'K7Q2XM4P')]);
    $dialog = Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $pairingCode->id, 'code' => 'K7Q2-XM4P']);
    $this->travelTo('2026-12-14 10:04:00');
    app(PairDevice::class)->execute('k7q2xm4p', 'Room 305 tablet', null);

    $dialog->call('$refresh');

    $dialog->assertSee('Tablet paired')
        ->assertSee('Room 305 is now connected to “Room 305 tablet”, paired at 10:04.')
        ->assertDontSee('K7Q2-XM4P')
        ->assertDontSeeHtml('wire:poll');
});

it('says the code has expired once 15 minutes pass without a tablet using it', function () {
    $room = Room::factory()->create();
    $pairingCode = DevicePairingCode::factory()->for($room)->create();
    $dialog = Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $pairingCode->id, 'code' => 'K7Q2-XM4P']);
    $this->travel(16)->minutes();

    $dialog->call('$refresh');

    $dialog->assertSee('This code has expired')
        ->assertDontSee('K7Q2-XM4P')
        ->assertDontSeeHtml('wire:poll');
});

it('says the code no longer works once a newer code is issued for the room', function () {
    $room = Room::factory()->create();
    $pairingCode = DevicePairingCode::factory()->for($room)->create();
    $dialog = Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $pairingCode->id, 'code' => 'K7Q2-XM4P']);
    (new GeneratePairingCode)->execute($room, createdByUserId: User::factory()->admin()->create()->id);

    $dialog->call('$refresh');

    $dialog->assertSee('This code no longer works')
        ->assertDontSee('K7Q2-XM4P')
        ->assertDontSeeHtml('wire:poll');
});

it('does not report on a code issued for another room', function () {
    $room = Room::factory()->create();
    $otherRoomsCode = DevicePairingCode::factory()->used()->create([
        'device_id' => Device::factory()->create(['name' => 'Other room tablet'])->id,
    ]);

    Livewire::test(PairingCodeStatus::class, ['room' => $room, 'pairingCodeId' => $otherRoomsCode->id, 'code' => 'K7Q2-XM4P'])
        ->assertSee('This code no longer works')
        ->assertDontSee('Other room tablet');
});
