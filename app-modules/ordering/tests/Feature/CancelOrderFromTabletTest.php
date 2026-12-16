<?php

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Modules\Ordering\Actions\CancelOrderFromTablet;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Events\OrderCancelledByGuest;
use Modules\Ordering\Exceptions\OrderNotCancellableException;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

it('cancels a pending order without a reason, records the tablet and tells listeners', function () {
    $device = Device::factory()->create();
    $order = Order::factory()->for($device->room)->create(['device_id' => $device->id]);
    Event::fake([OrderCancelledByGuest::class]);

    (new CancelOrderFromTablet)->execute($order, $device);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'cancelled', 'status_reason' => null]);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => 'pending',
        'new_status' => 'cancelled',
        'changed_by_user_id' => null,
        'changed_by_device_id' => $device->id,
        'note' => null,
    ]);
    Event::assertDispatchedTimes(OrderCancelledByGuest::class, 1);
});

it('refuses to cancel an order that is no longer pending and leaves it unchanged', function (OrderStatus $status) {
    $device = Device::factory()->create();
    $order = Order::factory()->for($device->room)->withStatus($status)->create(['device_id' => $device->id]);
    Event::fake([OrderCancelledByGuest::class]);

    expect(fn () => (new CancelOrderFromTablet)->execute($order, $device))
        ->toThrow(OrderNotCancellableException::class);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $status->value]);
    $this->assertDatabaseEmpty('order_status_histories');
    Event::assertNotDispatched(OrderCancelledByGuest::class);
})->with(array_filter(OrderStatus::cases(), fn (OrderStatus $status): bool => $status !== OrderStatus::Pending));

it('checks the stored status, not a stale copy, so staff confirming first wins', function () {
    $device = Device::factory()->create();
    $order = Order::factory()->for($device->room)->create(['device_id' => $device->id]);
    $staleCopy = Order::find($order->id);
    (new ChangeOrderStatus)->execute($order, OrderStatus::Confirmed, User::factory()->orderOperator()->create());

    expect(fn () => (new CancelOrderFromTablet)->execute($staleCopy, $device))
        ->toThrow(OrderNotCancellableException::class);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
});
