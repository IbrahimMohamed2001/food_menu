<?php

use App\Models\User;
use App\Support\WeeklyHours;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\Actions\PauseOrderingAction;
use Modules\Ordering\Filament\Resources\Orders\Actions\ResumeOrderingAction;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Ordering\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

it('returns 403 to menu managers opening the Orders screen', function () {
    $order = Order::factory()->create();
    $this->actingAs(User::factory()->menuManager()->create());

    $this->get(OrderResource::getUrl('index'))->assertForbidden();
    $this->get(OrderResource::getUrl('view', ['record' => $order]))->assertForbidden();
});

describe('order list', function () {
    it('opens on the Active tab', function () {
        $this->actingAs(User::factory()->orderOperator()->create());

        Livewire::test(ListOrders::class)->assertSet('activeTab', 'active');
    });

    it('lists only the orders of the selected tab', function (string $tab, array $listedStatuses) {
        $this->actingAs(User::factory()->orderOperator()->create());
        $ordersByStatus = collect(OrderStatus::cases())
            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => Order::factory()->withStatus($status)->create()]);

        $page = Livewire::test(ListOrders::class)->set('activeTab', $tab);

        $page->assertCanSeeTableRecords($ordersByStatus->only($listedStatuses))
            ->assertCanNotSeeTableRecords($ordersByStatus->except($listedStatuses));
    })->with([
        'Active' => ['active', ['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery']],
        'Pending' => ['pending', ['pending']],
        'Delivered' => ['delivered', ['delivered']],
        'Rejected/Cancelled' => ['rejected_cancelled', ['rejected', 'cancelled']],
        'All' => ['all', ['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'rejected', 'cancelled']],
    ]);

    it('shows the number of pending orders in the navigation badge', function () {
        Order::factory()->count(2)->create();
        Order::factory()->withStatus(OrderStatus::Confirmed)->create();

        expect(OrderResource::getNavigationBadge())->toBe('2');
    });

    it('lists the oldest orders first on the Active and Pending tabs, and the newest first on the others', function (string $tab, OrderStatus $status, bool $isOldestFirst) {
        $this->actingAs(User::factory()->orderOperator()->create());
        $olderOrder = Order::factory()->withStatus($status)->create(['created_at' => '2026-12-16 08:00:00']);
        $newerOrder = Order::factory()->withStatus($status)->create(['created_at' => '2026-12-16 08:05:00']);

        $page = Livewire::test(ListOrders::class)->set('activeTab', $tab);

        $page->assertCanSeeTableRecords($isOldestFirst ? [$olderOrder, $newerOrder] : [$newerOrder, $olderOrder], inOrder: true);
    })->with([
        'Active' => ['active', OrderStatus::Preparing, true],
        'Pending' => ['pending', OrderStatus::Pending, true],
        'Delivered' => ['delivered', OrderStatus::Delivered, false],
        'Rejected/Cancelled' => ['rejected_cancelled', OrderStatus::Cancelled, false],
        'All' => ['all', OrderStatus::Pending, false],
    ]);

    it('marks an order that stays too long in its status as Late', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $lateOrder = Order::factory()->inStatusSince(OrderStatus::Ready, now()->subMinutes(10))->create();
        $orderOnTime = Order::factory()->inStatusSince(OrderStatus::Ready, now()->subMinutes(5))->create();

        Livewire::test(ListOrders::class)
            ->assertTableColumnStateSet('status', [OrderStatus::Ready, 'Late'], record: $lateOrder)
            ->assertTableColumnStateSet('status', [OrderStatus::Ready], record: $orderOnTime)
            ->assertSeeText('Late');
    });

    it('offers the usual next step as the row button and the other allowed statuses in the menu', function (OrderStatus $status, array $visibleActions) {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->withStatus($status)->create();
        $rowActions = [
            'confirm', 'start_preparing', 'mark_ready', 'send_out', 'mark_delivered',
            'skip_to_ready', 'skip_to_out_for_delivery', 'skip_to_delivered', 'reject', 'cancel_order',
        ];

        $page = Livewire::test(ListOrders::class)->set('activeTab', 'all');

        foreach ($rowActions as $action) {
            in_array($action, $visibleActions, true)
                ? $page->assertActionVisible(TestAction::make($action)->table($order))
                : $page->assertActionHidden(TestAction::make($action)->table($order));
        }
    })->with([
        'pending' => [OrderStatus::Pending, ['confirm', 'reject', 'cancel_order']],
        'confirmed' => [OrderStatus::Confirmed, ['start_preparing', 'skip_to_ready', 'skip_to_out_for_delivery', 'skip_to_delivered', 'cancel_order']],
        'preparing' => [OrderStatus::Preparing, ['mark_ready', 'skip_to_out_for_delivery', 'skip_to_delivered', 'cancel_order']],
        'ready' => [OrderStatus::Ready, ['send_out', 'skip_to_delivered', 'cancel_order']],
        'out for delivery' => [OrderStatus::OutForDelivery, ['mark_delivered', 'cancel_order']],
        'delivered' => [OrderStatus::Delivered, []],
        'rejected' => [OrderStatus::Rejected, []],
        'cancelled' => [OrderStatus::Cancelled, []],
    ]);

    it('moves an order forward in one click and records who did it', function (OrderStatus $from, string $action, OrderStatus $to) {
        $operator = User::factory()->orderOperator()->create();
        $this->actingAs($operator);
        $order = Order::factory()->withStatus($from)->create();

        Livewire::test(ListOrders::class)
            ->mountAction(TestAction::make($action)->table($order))
            ->assertActionNotMounted()
            ->assertNotified("Order #{$order->id} is now {$to->getLabel()}");

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $to->value, 'status_reason' => null]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'old_status' => $from->value,
            'new_status' => $to->value,
            'changed_by_user_id' => $operator->id,
            'note' => null,
        ]);
    })->with([
        'confirm' => [OrderStatus::Pending, 'confirm', OrderStatus::Confirmed],
        'start preparing' => [OrderStatus::Confirmed, 'start_preparing', OrderStatus::Preparing],
        'mark ready' => [OrderStatus::Preparing, 'mark_ready', OrderStatus::Ready],
        'out for delivery' => [OrderStatus::Ready, 'send_out', OrderStatus::OutForDelivery],
        'skip ahead from the menu' => [OrderStatus::Confirmed, 'skip_to_out_for_delivery', OrderStatus::OutForDelivery],
    ]);

    it('asks for confirmation before marking an order delivered', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->withStatus(OrderStatus::OutForDelivery)->create();

        $page = Livewire::test(ListOrders::class)
            ->mountAction(TestAction::make('mark_delivered')->table($order));

        $page->assertActionMounted(TestAction::make('mark_delivered')->table($order));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'out_for_delivery']);

        $page->callMountedAction()
            ->assertNotified("Order #{$order->id} is now Delivered");

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'delivered']);
    });

    it('does not move an order on when another staff member already took the step its button shows', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->create();
        $page = Livewire::test(ListOrders::class);
        $order->update(['status' => OrderStatus::Confirmed]);

        $page->mountAction(TestAction::make('confirm')->table($order));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed']);
        $this->assertDatabaseEmpty('order_status_histories');
    });
});

describe('order details', function () {
    it('shows the room, items, totals and full status history', function () {
        $operator = User::factory()->orderOperator()->create(['name' => 'Nour Hassan']);
        $this->actingAs($operator);
        $order = Order::factory()
            ->for(Room::factory()->state(['room_number' => '305']))
            ->withStatus(OrderStatus::Rejected)
            ->create(['subtotal' => 25100, 'notes' => 'Please knock softly', 'status_reason' => 'The kitchen is closed']);
        OrderItem::factory()->for($order)->create([
            'name_snapshot' => 'Oriental Dessert Box',
            'unit_price_snapshot' => 12550,
            'quantity' => 2,
            'notes' => 'No nuts',
        ]);
        $order->statusHistories()->create(['old_status' => null, 'new_status' => OrderStatus::Pending]);
        $order->statusHistories()->create([
            'old_status' => OrderStatus::Pending,
            'new_status' => OrderStatus::Rejected,
            'changed_by_user_id' => $operator->id,
            'note' => 'The kitchen is closed',
        ]);

        $response = $this->get(OrderResource::getUrl('view', ['record' => $order]));

        $response->assertOk()
            ->assertSee('305')
            ->assertSee('Please knock softly')
            ->assertSee('Oriental Dessert Box')
            ->assertSee('No nuts')
            ->assertSee("EGP\u{00A0}125.50")
            ->assertSee("EGP\u{00A0}251.00")
            ->assertSeeInOrder(['Status history', 'Room tablet', 'Nour Hassan', 'The kitchen is closed']);
    });

    it('lists the charges with their rates before the total when tax is added to it', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->create([
            'subtotal' => 10000,
            'service_charge' => 1200, 'service_charge_rate' => 1200,
            'tax_amount' => 1568, 'tax_rate' => 1400,
        ]);

        $this->get(OrderResource::getUrl('view', ['record' => $order]))
            ->assertOk()
            ->assertSeeTextInOrder(['Subtotal', 'Service charge (12%)', 'Tax (14%)', 'Total', "EGP\u{00A0}127.68"])
            ->assertDontSeeText('Delivery fee')
            ->assertDontSeeText('Includes VAT');
    });

    it('says how much of the total is tax when prices include it', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->create([
            'subtotal' => 12000,
            'tax_amount' => 2000, 'tax_rate' => 2000, 'prices_include_tax' => true,
        ]);

        $this->get(OrderResource::getUrl('view', ['record' => $order]))
            ->assertOk()
            ->assertSeeTextInOrder(['Total', "EGP\u{00A0}120.00", 'Includes VAT (20%)', "EGP\u{00A0}20.00"])
            ->assertDontSeeText('Tax (20%)')
            ->assertDontSeeText('Subtotal');
    });

    it('shows a change made from the room tablet as made by the room tablet', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $device = Device::factory()->create();
        $order = Order::factory()->for($device->room)->withStatus(OrderStatus::Cancelled)->create(['device_id' => $device->id]);
        $order->statusHistories()->create(['old_status' => null, 'new_status' => OrderStatus::Pending]);
        $order->statusHistories()->create([
            'old_status' => OrderStatus::Pending,
            'new_status' => OrderStatus::Cancelled,
            'changed_by_device_id' => $device->id,
        ]);

        $response = $this->get(OrderResource::getUrl('view', ['record' => $order]));

        $response->assertOk()
            ->assertSeeInOrder(['Status history', 'Room tablet', 'Room tablet'])
            ->assertDontSee('Deleted staff account');
    });

    it('offers only the statuses the workflow allows next', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->withStatus(OrderStatus::Ready)->create();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('send_out')
            ->assertActionVisible('mark_delivered')
            ->assertActionVisible('cancel_order')
            ->assertActionHidden('confirm')
            ->assertActionHidden('start_preparing')
            ->assertActionHidden('mark_ready')
            ->assertActionHidden('reject');
    });

    it('rejects a pending order with a reason the guest sees', function () {
        $operator = User::factory()->orderOperator()->create();
        $this->actingAs($operator);
        $order = Order::factory()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('reject', data: ['reason' => 'The kitchen is closed'])
            ->assertHasNoFormErrors()
            ->assertNotified("Order #{$order->id} is now Rejected");

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'rejected', 'status_reason' => 'The kitchen is closed']);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'new_status' => 'rejected',
            'changed_by_user_id' => $operator->id,
            'note' => 'The kitchen is closed',
        ]);
    });

    it('refuses to reject an order without a valid reason', function (string $reason, string $rule) {
        $this->actingAs(User::factory()->orderOperator()->create());
        $order = Order::factory()->create();

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('reject', data: ['reason' => $reason])
            ->assertHasFormErrors(['reason' => $rule]);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseEmpty('order_status_histories');
    })->with([
        'missing' => ['', 'required'],
        'longer than 255 characters' => [str_repeat('a', 256), 'max'],
    ]);
});

describe('pause switch', function () {
    it('pauses ordering with a trimmed message for guests', function () {
        $this->actingAs(User::factory()->orderOperator()->create());

        Livewire::test(ListOrders::class)
            ->callAction(PauseOrderingAction::class, data: ['paused_message' => '  Kitchen closed until 7 AM  '])
            ->assertHasNoFormErrors()
            ->assertNotified('Ordering paused');

        $settings = FoodOrderingSetting::current();
        expect($settings->is_enabled)->toBeFalse()
            ->and($settings->paused_message)->toBe('Kitchen closed until 7 AM');
    });

    it('says so outside the kitchen hours, and still offers Pause', function () {
        config(['app.display_timezone' => 'UTC']);
        KitchenHour::replaceWith(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '07:00', 'closes_at' => '23:00']]));
        FoodOrderingSetting::current()->update(['kitchen_closed_message' => 'The kitchen opens at 7 AM']);
        $this->actingAs(User::factory()->orderOperator()->create());
        $this->travelTo('2026-11-23 23:30:00');

        Livewire::test(ListOrders::class)
            ->assertSee('Outside the kitchen hours. Guests see: “The kitchen opens at 7 AM”')
            ->assertActionVisible(PauseOrderingAction::class);
    });

    it('offers Resume instead of Pause and says so while ordering is paused', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        FoodOrderingSetting::current()->update(['is_enabled' => false, 'paused_message' => 'Kitchen closed until 7 AM']);

        Livewire::test(ListOrders::class)
            ->assertActionHidden(PauseOrderingAction::class)
            ->assertActionVisible(ResumeOrderingAction::class)
            ->assertSee('Ordering is paused. Guests see: “Kitchen closed until 7 AM”');
    });

    it('resumes ordering and keeps the message for the next pause', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        FoodOrderingSetting::current()->update(['is_enabled' => false, 'paused_message' => 'Kitchen closed until 7 AM']);

        Livewire::test(ListOrders::class)
            ->callAction(ResumeOrderingAction::class)
            ->assertNotified('Ordering resumed');

        $settings = FoodOrderingSetting::current();
        expect($settings->is_enabled)->toBeTrue()
            ->and($settings->paused_message)->toBe('Kitchen closed until 7 AM');
    });

    it('offers the last pause message again when pausing', function () {
        $this->actingAs(User::factory()->orderOperator()->create());
        FoodOrderingSetting::current()->update(['is_enabled' => true, 'paused_message' => 'Kitchen closed until 7 AM']);

        Livewire::test(ListOrders::class)
            ->mountAction(PauseOrderingAction::class)
            ->assertSchemaStateSet(['paused_message' => 'Kitchen closed until 7 AM']);
    });
});
