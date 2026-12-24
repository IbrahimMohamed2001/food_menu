<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Actions\PlaceOrder;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

it('notifies administrators and order operators about a new order, with a link to it', function () {
    $admin = User::factory()->admin()->create();
    $operator = User::factory()->orderOperator()->create();
    $menuManager = User::factory()->menuManager()->create();
    $device = Device::factory()->for(Room::factory()->state(['room_number' => '305']))->create();
    $dessertBox = MenuItem::factory()
        ->hasAttached(MenuCategory::factory(), relationship: 'categories')
        ->create(['price' => 12550]);

    $order = (new PlaceOrder)->execute($device, [['menu_item_id' => $dessertBox->id, 'quantity' => 2]], null);

    expect($admin->notifications)->toHaveCount(1)
        ->and($operator->notifications)->toHaveCount(1)
        ->and($menuManager->notifications)->toHaveCount(0);
    expect($operator->notifications->sole()->data)
        ->title->toBe("New order #{$order->id}")
        ->body->toBe("Room 305 · 2 items · EGP\u{00A0}251.00")
        ->and($operator->notifications->sole()->data['actions'][0]['url'])->toBe("/admin/orders/{$order->id}");
});

it('leaves out accounts that switched new-order alerts off', function () {
    $switchedOff = User::factory()->orderOperator()->create(['preferences' => ['new_orders' => false]]);
    $alertsOn = User::factory()->orderOperator()->create();
    $device = Device::factory()->create();
    $menuItem = MenuItem::factory()
        ->hasAttached(MenuCategory::factory(), relationship: 'categories')
        ->create();

    (new PlaceOrder)->execute($device, [['menu_item_id' => $menuItem->id, 'quantity' => 1]], null);

    expect($switchedOff->notifications)->toHaveCount(0)
        ->and($alertsOn->notifications)->toHaveCount(1);
});

it('still places the order when staff cannot be notified', function () {
    User::factory()->orderOperator()->create();
    $device = Device::factory()->create();
    $menuItem = MenuItem::factory()
        ->hasAttached(MenuCategory::factory(), relationship: 'categories')
        ->create();
    Schema::drop('notifications');
    Exceptions::fake();

    $order = (new PlaceOrder)->execute($device, [['menu_item_id' => $menuItem->id, 'quantity' => 1]], null);

    expect(Order::sole()->is($order))->toBeTrue();
    Exceptions::assertReported(QueryException::class);
});
