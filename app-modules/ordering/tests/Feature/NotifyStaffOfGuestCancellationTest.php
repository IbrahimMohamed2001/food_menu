<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Ordering\Actions\CancelOrderFromTablet;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

it('notifies administrators and order operators that the guest cancelled, with a link to the order', function () {
    $admin = User::factory()->admin()->create();
    $operator = User::factory()->orderOperator()->create();
    $menuManager = User::factory()->menuManager()->create();
    $device = Device::factory()->for(Room::factory()->state(['room_number' => '305']))->create();
    $order = Order::factory()->for($device->room)->create(['device_id' => $device->id, 'subtotal' => 25100]);
    OrderItem::factory()->for($order)->create(['quantity' => 2]);

    (new CancelOrderFromTablet)->execute($order, $device);

    expect($admin->notifications)->toHaveCount(1)
        ->and($operator->notifications)->toHaveCount(1)
        ->and($menuManager->notifications)->toHaveCount(0);
    expect($operator->notifications->sole()->data)
        ->title->toBe("Order #{$order->id} cancelled by the guest")
        ->body->toBe("Room 305 · 2 items · EGP\u{00A0}251.00")
        ->and($operator->notifications->sole()->data['actions'][0]['url'])->toBe("/admin/orders/{$order->id}");
});

it('leaves out accounts that switched guest-cancellation alerts off', function () {
    $switchedOff = User::factory()->orderOperator()->create(['preferences' => ['guest_cancellations' => false]]);
    $alertsOn = User::factory()->orderOperator()->create();
    $device = Device::factory()->create();
    $order = Order::factory()->for($device->room)->create(['device_id' => $device->id]);

    (new CancelOrderFromTablet)->execute($order, $device);

    expect($switchedOff->notifications)->toHaveCount(0)
        ->and($alertsOn->notifications)->toHaveCount(1);
});

it('still cancels the order when staff cannot be notified', function () {
    User::factory()->orderOperator()->create();
    $device = Device::factory()->create();
    $order = Order::factory()->for($device->room)->create(['device_id' => $device->id]);
    Schema::drop('notifications');
    Exceptions::fake();

    (new CancelOrderFromTablet)->execute($order, $device);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'cancelled']);
    Exceptions::assertReported(QueryException::class);
});
