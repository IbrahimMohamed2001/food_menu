<?php

use App\Models\User;
use Livewire\Livewire;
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

it('does not chime, or offer Enable sound, for an account with the sound or new-order alerts off', function (array $preferences) {
    $this->actingAs(User::factory()->orderOperator()->create(['preferences' => $preferences]));
    $alert = Livewire::test(NewOrderAlert::class);
    Order::factory()->create();

    $alert->call('checkForNewOrders');

    $alert->assertNotDispatched('new-order-arrived')->assertDontSee('Enable sound');
})->with([
    'sound off' => [['sound' => false]],
    'new orders off' => [['new_orders' => false]],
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

    $this->get('/admin')->assertOk()->assertDontSeeLivewire('ordering.new-order-alert');
    Livewire::test(NewOrderAlert::class)->assertForbidden();
});
