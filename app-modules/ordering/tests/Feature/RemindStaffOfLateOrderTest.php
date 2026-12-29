<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Ordering\Actions\RemindStaffOfLateOrder;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Support\LateOrders;
use Modules\Rooms\Models\Room;

beforeEach(function () {
    $this->freezeSecond();
});

it('asks staff whether a late order has moved on, with a link to it', function (OrderStatus $status, int $minutes, string $title, string $question) {
    $operator = User::factory()->orderOperator()->create();
    $order = Order::factory()
        ->for(Room::factory()->state(['room_number' => '305']))
        ->inStatusSince($status, now()->subMinutes($minutes))
        ->create();

    $wasReminded = (new RemindStaffOfLateOrder)->execute($order, new LateOrders);

    expect($wasReminded)->toBeTrue();
    expect($operator->notifications->sole()->data)
        ->title->toBe("Order #{$order->id} {$title}")
        ->body->toBe("Room 305 · {$question}")
        ->and($operator->notifications->sole()->data['actions'][0]['url'])->toBe("/admin/orders/{$order->id}");
})->with([
    'confirmed' => [OrderStatus::Confirmed, 15, 'was confirmed 15 min ago', 'Has the kitchen started on it?'],
    'preparing' => [OrderStatus::Preparing, 23, 'has been preparing for 23 min (expected 15)', 'Is it ready?'],
    'ready' => [OrderStatus::Ready, 10, 'has been ready for 10 min', 'Has it gone out?'],
    'out for delivery, for over an hour' => [OrderStatus::OutForDelivery, 125, 'has been out for delivery for 2 h 5 min', 'Was it delivered?'],
]);

it('reminds administrators and order operators, except accounts that switched reminders off', function () {
    $admin = User::factory()->admin()->create();
    $operator = User::factory()->orderOperator()->create();
    $switchedOff = User::factory()->orderOperator()->create(['preferences' => ['order_reminders' => false]]);
    $menuManager = User::factory()->menuManager()->create();
    $order = Order::factory()->inStatusSince(OrderStatus::Ready, now()->subMinutes(10))->create();

    (new RemindStaffOfLateOrder)->execute($order, new LateOrders);

    expect($admin->notifications)->toHaveCount(1)
        ->and($operator->notifications)->toHaveCount(1)
        ->and($switchedOff->notifications)->toHaveCount(0)
        ->and($menuManager->notifications)->toHaveCount(0);
});

it('reminds once for each status, also when two panels find the late order at the same moment', function () {
    $operator = User::factory()->orderOperator()->create();
    $order = Order::factory()->inStatusSince(OrderStatus::Ready, now()->subMinutes(10))->create();
    $copyInAnotherPanel = Order::find($order->id);
    (new RemindStaffOfLateOrder)->execute($order, new LateOrders);

    expect((new RemindStaffOfLateOrder)->execute($copyInAnotherPanel, new LateOrders))->toBeFalse();
    expect($operator->notifications()->count())->toBe(1);

    $order->update(['status' => OrderStatus::OutForDelivery]);
    expect((new RemindStaffOfLateOrder)->execute($order->fresh(), new LateOrders))->toBeTrue();
    expect($operator->notifications()->count())->toBe(2);
});

it('adds nothing to the bell for a pending order, which has its new-order notification', function () {
    $operator = User::factory()->orderOperator()->create();
    $order = Order::factory()->inStatusSince(OrderStatus::Pending, now()->subMinutes(5))->create();

    expect((new RemindStaffOfLateOrder)->execute($order, new LateOrders))->toBeFalse();
    expect($operator->notifications)->toHaveCount(0);
});

it('leaves the update time that the tablet shows unchanged', function () {
    $order = Order::factory()->inStatusSince(OrderStatus::Ready, now()->subMinutes(10))
        ->create(['updated_at' => now()->subMinutes(10)]);

    (new RemindStaffOfLateOrder)->execute($order, new LateOrders);

    expect($order->fresh()->updated_at->equalTo(now()->subMinutes(10)))->toBeTrue();
});

it('reports a failed reminder and leaves it for the next check', function () {
    User::factory()->orderOperator()->create();
    $order = Order::factory()->inStatusSince(OrderStatus::Ready, now()->subMinutes(10))->create();
    Schema::rename('notifications', 'notifications_away');
    Exceptions::fake();

    $wasReminded = (new RemindStaffOfLateOrder)->execute($order, new LateOrders);

    expect($wasReminded)->toBeFalse();
    Exceptions::assertReported(QueryException::class);
    Schema::rename('notifications_away', 'notifications');
    expect((new RemindStaffOfLateOrder)->execute($order->fresh(), new LateOrders))->toBeTrue();
});
