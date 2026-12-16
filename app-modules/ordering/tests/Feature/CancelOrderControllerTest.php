<?php

use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

/**
 * A pending order placed from the given tablet, with the history entry created with every order.
 *
 * @param  array<string, mixed>  $attributes
 */
function pendingOrderFrom(Device $device, array $attributes = []): Order
{
    $order = Order::factory()->for($device->room)->create(['device_id' => $device->id, ...$attributes]);
    $order->statusHistories()->create(['old_status' => null, 'new_status' => OrderStatus::Pending]);

    return $order;
}

it('returns 401 without a tablet token', function () {
    $this->postJson(route('api.v1.orders.cancel', '01jdq8m3w9k2v7x4c5b6n8p0r1'))->assertUnauthorized();
});

it('returns 403 for a revoked tablet', function () {
    $device = Device::factory()->create();
    $order = pendingOrderFrom($device);
    $device->revoke();

    $this->withToken($device->createToken('late')->plainTextToken)->postJson(route('api.v1.orders.cancel', $order->public_id))->assertForbidden();
});

it('cancels the room\'s pending order and returns it with its timeline', function () {
    $this->travelTo('2026-12-16 10:20:00');
    $device = Device::factory()->create();
    $order = pendingOrderFrom($device);
    $this->travelTo('2026-12-16 10:22:00');

    $response = $this->withToken($device->createToken('t')->plainTextToken)
        ->postJson(route('api.v1.orders.cancel', $order->public_id));

    $response->assertOk()
        ->assertJsonPath('data.id', $order->public_id)
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.status_reason', null)
        ->assertJsonPath('data.status_history', [
            ['status' => 'pending', 'changed_at' => '2026-12-16T10:20:00+00:00'],
            ['status' => 'cancelled', 'changed_at' => '2026-12-16T10:22:00+00:00'],
        ]);
});

it('returns 422 with the error key status once staff have confirmed the order', function () {
    $device = Device::factory()->create();
    $order = pendingOrderFrom($device, ['status' => OrderStatus::Confirmed]);

    $response = $this->withToken($device->createToken('t')->plainTextToken)
        ->postJson(route('api.v1.orders.cancel', $order->public_id));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['status' => 'This order can no longer be cancelled from the tablet. Please call us to cancel it.']);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
});

it('returns 404 for an order the tablet cannot see', function (Closure $makeOrder) {
    $device = Device::factory()->create();
    $order = $makeOrder($device);

    $response = $this->withToken($device->createToken('t')->plainTextToken)
        ->postJson(route('api.v1.orders.cancel', $order->public_id));

    $response->assertNotFound()->assertExactJson(['message' => 'Not found.']);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
})->with([
    'another room\'s order' => [fn (Device $device): Order => pendingOrderFrom(Device::factory()->create())],
    'placed more than 24 hours ago' => [fn (Device $device): Order => pendingOrderFrom($device, ['created_at' => now()->subDay()->subMinute()])],
]);
