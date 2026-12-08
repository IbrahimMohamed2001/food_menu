<?php

use App\Models\User;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Exceptions\InvalidStatusTransitionException;
use Modules\Ordering\Exceptions\StatusReasonRequiredException;
use Modules\Ordering\Models\Order;

it('moves an order to an allowed status and records who changed it', function () {
    $staff = User::factory()->orderOperator()->create();
    $order = Order::factory()->create();

    $changedOrder = (new ChangeOrderStatus)->execute($order, OrderStatus::Confirmed, $staff);

    expect($changedOrder->status)->toBe(OrderStatus::Confirmed);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed', 'status_reason' => null]);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'old_status' => 'pending',
        'new_status' => 'confirmed',
        'changed_by_user_id' => $staff->id,
        'note' => null,
    ]);
});

it('shows the trimmed reason to the guest when an order is rejected', function () {
    $staff = User::factory()->orderOperator()->create();
    $order = Order::factory()->create();

    (new ChangeOrderStatus)->execute($order, OrderStatus::Rejected, $staff, '  The kitchen is closed  ');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'rejected',
        'status_reason' => 'The kitchen is closed',
    ]);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'new_status' => 'rejected',
        'note' => 'The kitchen is closed',
    ]);
});

it('keeps a note on other changes in the history without showing it to the guest', function () {
    $staff = User::factory()->orderOperator()->create();
    $order = Order::factory()->withStatus(OrderStatus::Confirmed)->create();

    (new ChangeOrderStatus)->execute($order, OrderStatus::Preparing, $staff, 'Started at 10:05');

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'preparing', 'status_reason' => null]);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id' => $order->id,
        'new_status' => 'preparing',
        'note' => 'Started at 10:05',
    ]);
});

it('refuses to reject or cancel without a reason', function (OrderStatus $status) {
    $staff = User::factory()->orderOperator()->create();
    $order = Order::factory()->create();

    expect(fn () => (new ChangeOrderStatus)->execute($order, $status, $staff, '   '))
        ->toThrow(StatusReasonRequiredException::class);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
    $this->assertDatabaseEmpty('order_status_histories');
})->with([OrderStatus::Rejected, OrderStatus::Cancelled]);

it('refuses a change the workflow does not allow and leaves the order unchanged', function () {
    $staff = User::factory()->orderOperator()->create();
    $order = Order::factory()->withStatus(OrderStatus::Delivered)->create();

    expect(fn () => (new ChangeOrderStatus)->execute($order, OrderStatus::Cancelled, $staff, 'Guest changed their mind'))
        ->toThrow(InvalidStatusTransitionException::class, 'An order cannot move from Delivered to Cancelled.');

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'delivered', 'status_reason' => null]);
    $this->assertDatabaseEmpty('order_status_histories');
});

it('checks the transition against the stored status, not a stale copy of the order', function () {
    $staff = User::factory()->orderOperator()->create();
    $order = Order::factory()->create();
    $staleCopy = Order::find($order->id);
    (new ChangeOrderStatus)->execute($order, OrderStatus::Rejected, $staff, 'Out of stock');

    expect(fn () => (new ChangeOrderStatus)->execute($staleCopy, OrderStatus::Confirmed, $staff))
        ->toThrow(InvalidStatusTransitionException::class);

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'rejected']);
});
