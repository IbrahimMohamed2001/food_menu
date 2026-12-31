<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Livewire\NewOrderAlert;
use Modules\Ordering\Models\Order;

it('chimes when an order arrives while staff have the panel open', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    Order::factory()->create();
    $alert = Livewire::test(NewOrderAlert::class);
    Order::factory()->create();

    $alert->call('checkForNewOrders');

    $alert->assertDispatched('new-order-arrived');
});

it('does not chime for orders that were there before staff opened the panel', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    Order::factory()->count(2)->create();
    $alert = Livewire::test(NewOrderAlert::class);

    $alert->call('checkForNewOrders');

    $alert->assertNotDispatched('new-order-arrived');
});

it('chimes for an order that arrived while staff moved to another page', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    Livewire::test(NewOrderAlert::class);
    Order::factory()->create();
    $alertOnTheNextPage = Livewire::test(NewOrderAlert::class);

    $alertOnTheNextPage->call('checkForNewOrders');

    $alertOnTheNextPage->assertDispatched('new-order-arrived');
});

it('chimes only once for a new order, even with the panel open in two tabs', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    $firstTab = Livewire::test(NewOrderAlert::class);
    $secondTab = Livewire::test(NewOrderAlert::class);
    Order::factory()->create();
    $firstTab->call('checkForNewOrders')->assertDispatched('new-order-arrived');

    $secondTab->call('checkForNewOrders');

    $secondTab->assertNotDispatched('new-order-arrived');
});

it('does not chime for a new order when the account has the sound or new-order alerts off', function (array $preferences) {
    $this->actingAs(User::factory()->orderOperator()->create(['preferences' => $preferences]));
    $alert = Livewire::test(NewOrderAlert::class);
    Order::factory()->create();

    $alert->call('checkForNewOrders');

    $alert->assertNotDispatched('new-order-arrived');
})->with([
    'sound off' => [['sound' => false]],
    'new orders off' => [['new_orders' => false]],
]);

it('offers Enable sound only to accounts that have something to hear', function (array $preferences, bool $isOffered) {
    $this->actingAs(User::factory()->orderOperator()->create(['preferences' => $preferences]));

    $alert = Livewire::test(NewOrderAlert::class);

    $isOffered ? $alert->assertSee('Enable sound') : $alert->assertDontSee('Enable sound');
})->with([
    'sound off' => [['sound' => false], false],
    'new orders and reminders off' => [['new_orders' => false, 'order_reminders' => false], false],
    'only new orders off' => [['new_orders' => false], true],
    'only reminders off' => [['order_reminders' => false], true],
]);

it('does not chime for orders that arrived while the sound was off, once it is back on', function () {
    $user = User::factory()->orderOperator()->create(['preferences' => ['sound' => false]]);
    $this->actingAs($user);
    $silentTab = Livewire::test(NewOrderAlert::class);
    Order::factory()->create();
    $silentTab->call('checkForNewOrders');
    $user->update(['preferences' => null]);
    $alertOnTheNextPage = Livewire::test(NewOrderAlert::class);

    $alertOnTheNextPage->call('checkForNewOrders');

    $alertOnTheNextPage->assertNotDispatched('new-order-arrived')->assertSee('Enable sound');
});

it('chimes when an order becomes late, and again every 5 minutes until its status changes', function () {
    $this->freezeSecond();
    $this->actingAs(User::factory()->orderOperator()->create());
    $order = Order::factory()->inStatusSince(OrderStatus::Ready, now())->create();
    $alert = Livewire::test(NewOrderAlert::class);

    $this->travel(9)->minutes();
    $alert->call('checkForNewOrders')->assertNotDispatched('order-reminder-due');
    $this->travel(1)->minutes();
    $alert->call('checkForNewOrders')->assertDispatched('order-reminder-due');
    $this->travel(4)->minutes();
    $alert->call('checkForNewOrders')->assertNotDispatched('order-reminder-due');
    $this->travel(1)->minutes();
    $alert->call('checkForNewOrders')->assertDispatched('order-reminder-due');
    $order->update(['status' => OrderStatus::Delivered]);
    $this->travel(5)->minutes();
    $alert->call('checkForNewOrders')->assertNotDispatched('order-reminder-due');
});

it('chimes again for a new order that nobody confirms for 5 minutes', function () {
    $this->freezeSecond();
    $this->actingAs(User::factory()->orderOperator()->create());
    Order::factory()->inStatusSince(OrderStatus::Pending, now())->create();
    $alert = Livewire::test(NewOrderAlert::class);
    $this->travel(5)->minutes();

    $alert->call('checkForNewOrders');

    $alert->assertDispatched('order-reminder-due');
});

it('chimes only once for a reminder, even with the panel open in two tabs', function () {
    $this->freezeSecond();
    $this->actingAs(User::factory()->orderOperator()->create());
    Order::factory()->inStatusSince(OrderStatus::Ready, now())->create();
    $firstTab = Livewire::test(NewOrderAlert::class);
    $secondTab = Livewire::test(NewOrderAlert::class);
    $this->travel(10)->minutes();
    $firstTab->call('checkForNewOrders')->assertDispatched('order-reminder-due');

    $secondTab->call('checkForNewOrders');

    $secondTab->assertNotDispatched('order-reminder-due');
});

it('chimes for a reminder that came due while staff moved to another page', function () {
    $this->freezeSecond();
    $this->actingAs(User::factory()->orderOperator()->create());
    Order::factory()->inStatusSince(OrderStatus::Pending, now())->create();
    Livewire::test(NewOrderAlert::class);
    $this->travel(5)->minutes();
    $alertOnTheNextPage = Livewire::test(NewOrderAlert::class);

    $alertOnTheNextPage->call('checkForNewOrders');

    $alertOnTheNextPage->assertDispatched('order-reminder-due');
});

it('notifies the staff who want reminders, without a chime for an account that switched them off', function (array $preferences) {
    $this->freezeSecond();
    $colleague = User::factory()->orderOperator()->create();
    $this->actingAs(User::factory()->orderOperator()->create(['preferences' => $preferences]));
    Order::factory()->inStatusSince(OrderStatus::Ready, now())->create();
    $alert = Livewire::test(NewOrderAlert::class);
    $this->travel(10)->minutes();

    $alert->call('checkForNewOrders');

    $alert->assertNotDispatched('order-reminder-due');
    expect($colleague->notifications)->toHaveCount(1);
})->with([
    'sound off' => [['sound' => false]],
    'reminders off' => [['order_reminders' => false]],
]);

it('sits on every panel page for staff who handle orders', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $response = $this->get('/admin');

    $response->assertOk()->assertSeeLivewire('ordering.new-order-alert');
})->with(['admin', 'orderOperator']);

it('stays on the page for an account with the sound off, so it keeps up with the orders', function () {
    $this->actingAs(User::factory()->orderOperator()->create(['preferences' => ['sound' => false]]));

    $response = $this->get('/admin');

    $response->assertOk()->assertSeeLivewire('ordering.new-order-alert');
});

it('is left out for menu managers, who do not handle orders', function () {
    $this->actingAs(User::factory()->menuManager()->create());

    $this->get('/admin/profile')->assertOk()->assertDontSeeLivewire('ordering.new-order-alert');
    Livewire::test(NewOrderAlert::class)->assertForbidden();
});
