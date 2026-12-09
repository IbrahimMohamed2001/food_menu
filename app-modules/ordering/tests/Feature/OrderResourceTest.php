<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\Actions\PauseOrderingAction;
use Modules\Ordering\Filament\Resources\Orders\Actions\ResumeOrderingAction;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Ordering\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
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

    it('confirms a pending order from the list and records who did it', function () {
        $operator = User::factory()->orderOperator()->create();
        $this->actingAs($operator);
        $order = Order::factory()->create();

        Livewire::test(ListOrders::class)
            ->callAction(TestAction::make('confirm')->table($order))
            ->assertHasNoFormErrors()
            ->assertNotified("Order #{$order->id} is now Confirmed");

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'confirmed', 'status_reason' => null]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'old_status' => 'pending',
            'new_status' => 'confirmed',
            'changed_by_user_id' => $operator->id,
            'note' => null,
        ]);
    });
});

describe('order details', function () {
    it('shows the room, items, totals and full status history', function () {
        $operator = User::factory()->orderOperator()->create(['name' => 'Nour Hassan']);
        $this->actingAs($operator);
        $order = Order::factory()
            ->for(Room::factory()->state(['room_number' => '305']))
            ->withStatus(OrderStatus::Confirmed)
            ->create(['subtotal' => 25100, 'notes' => 'Please knock softly']);
        OrderItem::factory()->for($order)->create([
            'name_snapshot' => 'Oriental Dessert Box',
            'unit_price_snapshot' => 12550,
            'quantity' => 2,
            'notes' => 'No nuts',
        ]);
        $order->statusHistories()->create(['old_status' => null, 'new_status' => OrderStatus::Pending]);
        $order->statusHistories()->create([
            'old_status' => OrderStatus::Pending,
            'new_status' => OrderStatus::Confirmed,
            'changed_by_user_id' => $operator->id,
            'note' => 'Called the room to check allergies',
        ]);

        $response = $this->get(OrderResource::getUrl('view', ['record' => $order]));

        $response->assertOk()
            ->assertSee('305')
            ->assertSee('Please knock softly')
            ->assertSee('Oriental Dessert Box')
            ->assertSee('No nuts')
            ->assertSee("EGP\u{00A0}125.50")
            ->assertSee("EGP\u{00A0}251.00")
            ->assertSee('Room tablet')
            ->assertSee('Nour Hassan')
            ->assertSee('Called the room to check allergies');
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
