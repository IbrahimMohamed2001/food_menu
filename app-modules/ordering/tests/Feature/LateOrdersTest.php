<?php

use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Support\LateOrders;

beforeEach(function () {
    $this->freezeSecond();
});

it('counts an order as late once it has been too long in its status', function (OrderStatus $status, int $minutes) {
    $orderOnTime = Order::factory()->inStatusSince($status, now()->subMinutes($minutes)->addSecond())->create(['expected_preparation_minutes' => 20]);
    $lateOrder = Order::factory()->inStatusSince($status, now()->subMinutes($minutes))->create(['expected_preparation_minutes' => 20]);

    $lateOrders = (new LateOrders)->get();

    expect($lateOrders->modelKeys())->toBe([$lateOrder->id])->not->toContain($orderOnTime->id);
})->with([
    'pending after 5 minutes' => [OrderStatus::Pending, 5],
    'confirmed after 15 minutes' => [OrderStatus::Confirmed, 15],
    'preparing 5 minutes past the expected 20' => [OrderStatus::Preparing, 25],
    'ready after 10 minutes' => [OrderStatus::Ready, 10],
    'out for delivery after 10 minutes' => [OrderStatus::OutForDelivery, 10],
]);

it('follows the times administrators set', function (OrderStatus $status, array $settings, int $minutes) {
    FoodOrderingSetting::current()->update($settings);
    $orderOnTime = Order::factory()->inStatusSince($status, now()->subMinutes($minutes - 1))->create(['expected_preparation_minutes' => 20]);
    $lateOrder = Order::factory()->inStatusSince($status, now()->subMinutes($minutes))->create(['expected_preparation_minutes' => 20]);

    expect((new LateOrders)->isLate($orderOnTime))->toBeFalse()
        ->and((new LateOrders)->isLate($lateOrder))->toBeTrue();
})->with([
    'pending' => [OrderStatus::Pending, ['reminder_repeat_minutes' => 3], 3],
    'confirmed' => [OrderStatus::Confirmed, ['confirmed_reminder_minutes' => 25], 25],
    'preparing' => [OrderStatus::Preparing, ['preparation_grace_minutes' => 0], 20],
    'ready' => [OrderStatus::Ready, ['ready_reminder_minutes' => 2], 2],
    'out for delivery' => [OrderStatus::OutForDelivery, ['out_for_delivery_reminder_minutes' => 30], 30],
]);

it('never counts finished orders as late', function (OrderStatus $status) {
    Order::factory()->inStatusSince($status, now()->subDay())->create();

    expect((new LateOrders)->get())->toBeEmpty();
})->with([OrderStatus::Delivered, OrderStatus::Rejected, OrderStatus::Cancelled]);

it('counts the time from the last status change, not from when the order was placed', function () {
    $order = Order::factory()->inStatusSince(OrderStatus::Pending, now()->subHour())->create();
    $order->update(['status' => OrderStatus::Ready]);
    $order->statusHistories()->create(['old_status' => OrderStatus::Pending, 'new_status' => OrderStatus::Ready]);

    expect((new LateOrders)->get())->toBeEmpty();
});

it('uses the hotel\'s usual preparation time for orders placed without an expected one', function () {
    FoodOrderingSetting::current()->update(['default_preparation_minutes' => 30]);
    $order = Order::factory()
        ->inStatusSince(OrderStatus::Preparing, now()->subMinutes(34))
        ->create(['expected_preparation_minutes' => null]);

    expect((new LateOrders)->isLate($order))->toBeFalse();
    $this->travel(1)->minutes();
    expect((new LateOrders)->isLate($order))->toBeTrue();
});

it('sounds one reminder for the repeats that were missed between two checks', function () {
    $order = Order::factory()->inStatusSince(OrderStatus::Ready, now())->create();
    $lateOrders = new LateOrders;
    $lateFrom = now()->addMinutes(10);

    expect($lateOrders->remindsBetween($order, $lateFrom->copy()->subSecond(), $lateFrom))->toBeTrue()
        ->and($lateOrders->remindsBetween($order, $lateFrom, $lateFrom->copy()->addMinutes(4)))->toBeFalse()
        ->and($lateOrders->remindsBetween($order, $lateFrom, $lateFrom->copy()->addMinutes(12)))->toBeTrue()
        ->and($lateOrders->remindsBetween($order, $lateFrom->copy()->addMinutes(12), $lateFrom->copy()->addMinutes(14)))->toBeFalse();
});
