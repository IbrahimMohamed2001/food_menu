<?php

use App\Models\User;
use App\Support\WeeklyHours;
use Illuminate\Support\Facades\Event;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Events\OrderPlaced;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

function tabletToken(Device $device): string
{
    return $device->createToken('t')->plainTextToken;
}

/**
 * A menu item a guest can order: available and listed in an active category.
 *
 * @param  array<string, mixed>  $attributes
 */
function orderableMenuItem(array $attributes = []): MenuItem
{
    return MenuItem::factory()
        ->hasAttached(MenuCategory::factory(), relationship: 'categories')
        ->create($attributes);
}

dataset('order routes', [
    'GET /orders' => ['getJson', 'api.v1.orders.index', []],
    'POST /orders' => ['postJson', 'api.v1.orders.store', []],
    'POST /orders/preview' => ['postJson', 'api.v1.orders.preview', []],
    'GET /orders/{id}' => ['getJson', 'api.v1.orders.show', ['publicId' => '01jdq8m3w9k2v7x4c5b6n8p0r1']],
]);

it('returns 401 without a tablet token', function (string $method, string $routeName, array $parameters) {
    $this->{$method}(route($routeName, $parameters))->assertUnauthorized();
})->with('order routes');

it('returns 403 for a revoked tablet', function (string $method, string $routeName, array $parameters) {
    $device = Device::factory()->create();
    $device->revoke();

    $this->withToken(tabletToken($device))->{$method}(route($routeName, $parameters))->assertForbidden();
})->with('order routes');

describe('POST /api/v1/orders', function () {
    it('places a pending order priced from the menu, with snapshots and the first history entry', function () {
        $this->travelTo('2026-11-23 10:20:00');
        $room = Room::factory()->create(['room_number' => '305']);
        $device = Device::factory()->for($room)->create();
        $dessertBox = orderableMenuItem(['name' => 'Oriental Dessert Box', 'price' => 12550]);
        $fruitSalad = orderableMenuItem(['name' => 'Fruit Salad', 'price' => 6000]);
        Event::fake([OrderPlaced::class]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [
                ['menu_item_id' => $dessertBox->id, 'quantity' => 2, 'notes' => 'No nuts'],
                ['menu_item_id' => $fruitSalad->id, 'quantity' => 1],
            ],
            'notes' => 'Please deliver as soon as possible',
        ]);

        $order = Order::sole();
        $response->assertCreated()->assertExactJson(['data' => [
            'id' => $order->public_id,
            'number' => (string) $order->id,
            'status' => 'pending',
            'status_reason' => null,
            'room' => ['number' => '305'],
            'items' => [
                [
                    'menu_item_id' => $dessertBox->id,
                    'name' => 'Oriental Dessert Box',
                    'quantity' => 2,
                    'unit_price' => ['amount' => 12550, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}125.50"],
                    'line_total' => ['amount' => 25100, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}251.00"],
                    'notes' => 'No nuts',
                ],
                [
                    'menu_item_id' => $fruitSalad->id,
                    'name' => 'Fruit Salad',
                    'quantity' => 1,
                    'unit_price' => ['amount' => 6000, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}60.00"],
                    'line_total' => ['amount' => 6000, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}60.00"],
                    'notes' => null,
                ],
            ],
            'notes' => 'Please deliver as soon as possible',
            'subtotal' => ['amount' => 31100, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}311.00"],
            'tax_amount' => ['amount' => 0, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}0.00"],
            'service_charge' => ['amount' => 0, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}0.00"],
            'delivery_fee' => ['amount' => 0, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}0.00"],
            'total' => ['amount' => 31100, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}311.00"],
            'prices_include_tax' => true,
            'placed_at' => '2026-11-23T10:20:00+00:00',
            'updated_at' => '2026-11-23T10:20:00+00:00',
            'status_history' => [
                ['status' => 'pending', 'changed_at' => '2026-11-23T10:20:00+00:00'],
            ],
        ]]);

        expect($order->public_id)->toBeString()->toHaveLength(26);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'room_id' => $room->id,
            'device_id' => $device->id,
            'status' => 'pending',
            'currency' => 'EGP',
            'subtotal' => 31100,
            'total' => 31100,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'menu_item_id' => $dessertBox->id,
            'name_snapshot' => 'Oriental Dessert Box',
            'unit_price_snapshot' => 12550,
            'quantity' => 2,
            'line_total' => 25100,
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'old_status' => null,
            'new_status' => 'pending',
            'changed_by_user_id' => null,
        ]);
        Event::assertDispatched(OrderPlaced::class, fn (OrderPlaced $event): bool => $event->order->is($order));
    });

    it('saves the longest preparation time among the items, counting items without one as the hotel\'s usual time', function (array $preparationTimes, int $expectedMinutes) {
        FoodOrderingSetting::current()->update(['default_preparation_minutes' => 15]);
        $lines = array_map(fn (?int $minutes): array => [
            'menu_item_id' => orderableMenuItem(['preparation_minutes' => $minutes])->id,
            'quantity' => 1,
        ], $preparationTimes);

        $this->withToken(tabletToken(Device::factory()->create()))
            ->postJson(route('api.v1.orders.store'), ['items' => $lines])
            ->assertCreated();

        expect(Order::sole()->expected_preparation_minutes)->toBe($expectedMinutes);
    })->with([
        'the longest of two' => [[10, 25], 25],
        'the usual time is the longest' => [[5, null], 15],
        'an item over the usual time' => [[null, 20], 20],
    ]);

    it('saves the hotel\'s charges with the rates behind them, which later changes leave alone', function () {
        FoodOrderingSetting::current()->update(['service_charge_rate' => 1200, 'tax_rate' => 1400, 'delivery_fee' => 2000, 'prices_include_tax' => false]);
        $menuItem = orderableMenuItem(['price' => 10000]);

        $this->withToken(tabletToken(Device::factory()->create()))
            ->postJson(route('api.v1.orders.store'), ['items' => [['menu_item_id' => $menuItem->id, 'quantity' => 1]]])
            ->assertCreated()
            ->assertJsonPath('data.total.amount', 14600);
        FoodOrderingSetting::current()->update(['service_charge_rate' => 0, 'tax_rate' => 2000, 'prices_include_tax' => true]);

        expect(Order::sole())
            ->subtotal->toBe(10000)
            ->service_charge->toBe(1200)
            ->tax_amount->toBe(1400)
            ->delivery_fee->toBe(2000)
            ->total->toBe(14600)
            ->service_charge_rate->toBe(1200)
            ->tax_rate->toBe(1400)
            ->prices_include_tax->toBeFalse();
    });

    it('ignores a room, prices and totals sent by the tablet', function () {
        $room = Room::factory()->create();
        $otherRoom = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        $item = orderableMenuItem(['price' => 5000]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'room_id' => $otherRoom->id,
            'subtotal' => 1,
            'total' => 1,
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2, 'price' => 1, 'line_total' => 1]],
        ]);

        $response->assertCreated()->assertJsonPath('data.total.amount', 10000);
        $this->assertDatabaseHas('orders', ['room_id' => $room->id, 'subtotal' => 10000, 'total' => 10000]);
        $this->assertDatabaseHas('order_items', ['unit_price_snapshot' => 5000, 'line_total' => 10000]);
    });

    it('returns 422 naming the line whose item cannot be ordered', function (int $unorderableItemId) {
        $device = Device::factory()->create();
        $orderableItem = orderableMenuItem();
        Event::fake([OrderPlaced::class]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [
                ['menu_item_id' => $orderableItem->id, 'quantity' => 1],
                ['menu_item_id' => $unorderableItemId, 'quantity' => 1],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['items.1.menu_item_id' => 'This item is no longer available.'])
            ->assertJsonMissingValidationErrors(['items.0.menu_item_id']);
        $this->assertDatabaseEmpty('orders');
        Event::assertNotDispatched(OrderPlaced::class);
    })->with([
        'sold out' => fn (): int => MenuItem::factory()->soldOut()
            ->hasAttached(MenuCategory::factory(), relationship: 'categories')->create()->id,
        'archived' => fn (): int => tap(orderableMenuItem())->delete()->id,
        'only in inactive categories' => fn (): int => MenuItem::factory()
            ->hasAttached(MenuCategory::factory()->inactive(), relationship: 'categories')->create()->id,
        'in no category' => fn (): int => MenuItem::factory()->create()->id,
        'unknown' => fn (): int => 999999,
    ]);

    it('places the order when every price the guest saw is still the current one', function () {
        $device = Device::factory()->create();
        $item = orderableMenuItem(['price' => 6000]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2, 'unit_price' => 6000]],
        ]);

        $response->assertCreated()->assertJsonPath('data.total.amount', 12000);
    });

    it('returns 422 naming the line whose price changed since the guest saw it', function () {
        $device = Device::factory()->create();
        $dessertBox = orderableMenuItem(['price' => 12550]);
        $fruitSalad = orderableMenuItem(['name' => 'Fruit Salad', 'price' => 6500]);
        Event::fake([OrderPlaced::class]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [
                ['menu_item_id' => $dessertBox->id, 'quantity' => 1, 'unit_price' => 12550],
                ['menu_item_id' => $fruitSalad->id, 'quantity' => 1, 'unit_price' => 6000],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['items.1.unit_price' => "The price of Fruit Salad is now EGP\u{00A0}65.00."])
            ->assertJsonMissingValidationErrors(['items.0.unit_price']);
        $this->assertDatabaseEmpty('orders');
        Event::assertNotDispatched(OrderPlaced::class);
    });

    it('returns 422 with the pause message while ordering is paused', function (?string $pausedMessage, string $expectedMessage) {
        FoodOrderingSetting::current()->update(['is_enabled' => false, 'paused_message' => $pausedMessage]);
        $device = Device::factory()->create();
        $item = orderableMenuItem();
        Event::fake([OrderPlaced::class]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['ordering' => $expectedMessage]);
        $this->assertDatabaseEmpty('orders');
        Event::assertNotDispatched(OrderPlaced::class);
    })->with([
        'staff message' => ['Kitchen closed until 7 AM', 'Kitchen closed until 7 AM'],
        'no message' => [null, 'Ordering is paused at the moment. Please try again later.'],
    ]);

    it('returns 422 with the kitchen-closed message outside the kitchen hours', function (?string $closedMessage, string $expectedMessage) {
        config(['app.display_timezone' => 'UTC']);
        KitchenHour::replaceWith(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '07:00', 'closes_at' => '23:00']]));
        FoodOrderingSetting::current()->update(['kitchen_closed_message' => $closedMessage]);
        $device = Device::factory()->create();
        $menuItem = orderableMenuItem();
        $this->travelTo('2026-11-23 23:00:00');

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [['menu_item_id' => $menuItem->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()->assertExactJson([
            'message' => $expectedMessage,
            'errors' => ['ordering' => [$expectedMessage]],
        ]);
        $this->assertDatabaseEmpty('orders');
    })->with([
        'staff message' => ['The kitchen opens at 7 AM', 'The kitchen opens at 7 AM'],
        'no message' => [null, 'The kitchen is closed at the moment. Please try again later.'],
    ]);

    it('takes an item only while one of its categories is open', function (string $time, bool $isAlsoInDrinks, bool $isTaken) {
        config(['app.display_timezone' => 'UTC']);
        $breakfast = MenuCategory::factory()->create();
        $breakfast->replaceHours(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '06:30', 'closes_at' => '10:30']]));
        $menuItem = MenuItem::factory()->create();
        $menuItem->categories()->attach($isAlsoInDrinks ? [$breakfast->id, MenuCategory::factory()->create()->id] : $breakfast);
        $this->travelTo("2026-11-23 {$time}");

        $response = $this->withToken(tabletToken(Device::factory()->create()))->postJson(route('api.v1.orders.store'), [
            'items' => [['menu_item_id' => $menuItem->id, 'quantity' => 1]],
        ]);

        $isTaken
            ? $response->assertCreated()
            : $response->assertUnprocessable()->assertOnlyJsonValidationErrors(['items.0.menu_item_id']);
        $this->assertDatabaseCount('orders', $isTaken ? 1 : 0);
    })->with([
        'during breakfast' => ['08:00', false, true],
        'after breakfast' => ['12:00', false, false],
        'after breakfast, also in an all-day category' => ['12:00', true, true],
    ]);

    it('returns 422 when the room is inactive', function () {
        $device = Device::factory()->for(Room::factory()->inactive())->create();
        $item = orderableMenuItem();
        Event::fake([OrderPlaced::class]);

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), [
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['room' => 'This room cannot place orders at the moment.']);
        $this->assertDatabaseEmpty('orders');
        Event::assertNotDispatched(OrderPlaced::class);
    });

    it('returns 422 for an invalid order', function (array $payload, string $field, string $message) {
        $device = Device::factory()->create();

        $response = $this->withToken(tabletToken($device))->postJson(route('api.v1.orders.store'), $payload);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseEmpty('orders');
    })->with([
        'no lines' => [['items' => []], 'items', 'The items field is required.'],
        'more than 50 lines' => [
            ['items' => array_fill(0, 51, ['menu_item_id' => 1, 'quantity' => 1])],
            'items', 'The items field must not have more than 50 items.',
        ],
        'line without an item' => [['items' => [['quantity' => 1]]], 'items.0.menu_item_id', 'The item field is required.'],
        'quantity below 1' => [
            ['items' => [['menu_item_id' => 1, 'quantity' => 0]]],
            'items.0.quantity', 'The quantity field must be at least 1.',
        ],
        'quantity above 50' => [
            ['items' => [['menu_item_id' => 1, 'quantity' => 51]]],
            'items.0.quantity', 'The quantity field must not be greater than 50.',
        ],
        'negative price' => [
            ['items' => [['menu_item_id' => 1, 'quantity' => 1, 'unit_price' => -1]]],
            'items.0.unit_price', 'The price field must be at least 0.',
        ],
        'item note over 255 characters' => [
            ['items' => [['menu_item_id' => 1, 'quantity' => 1, 'notes' => str_repeat('a', 256)]]],
            'items.0.notes', 'The item note field must not be greater than 255 characters.',
        ],
        'order note over 500 characters' => [
            ['items' => [['menu_item_id' => 1, 'quantity' => 1]], 'notes' => str_repeat('a', 501)],
            'notes', 'The order note field must not be greater than 500 characters.',
        ],
    ]);

    it('returns 429 after 10 order attempts a minute from one tablet, without limiting other tablets', function () {
        $token = tabletToken(Device::factory()->create());
        $otherTabletToken = tabletToken(Device::factory()->create());

        foreach (range(1, 10) as $attempt) {
            $this->withToken($token)->postJson(route('api.v1.orders.store'))->assertUnprocessable();
        }

        $this->withToken($token)->postJson(route('api.v1.orders.store'))->assertTooManyRequests();

        // Sanctum caches the resolved user per request cycle in tests.
        $this->app['auth']->forgetGuards();

        $this->withToken($otherTabletToken)->postJson(route('api.v1.orders.store'))->assertUnprocessable();
    });
});

describe('GET /api/v1/orders', function () {
    it('lists only the room\'s orders from the last 24 hours, newest first', function () {
        $this->travelTo('2026-11-23 12:00:00');
        $room = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        $older = Order::factory()->for($room)->create(['created_at' => now()->subHours(23)]);
        $newer = Order::factory()->for($room)->create(['created_at' => now()->subHour()]);
        Order::factory()->for($room)->create(['created_at' => now()->subHours(24)->subMinute()]);
        Order::factory()->create(['created_at' => now()->subHour()]);

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.index'));

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->public_id)
            ->assertJsonPath('data.1.id', $older->public_id);
    });

    it('returns 20 orders per page', function () {
        $room = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        Order::factory()->count(21)->for($room)->create();

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.index'));

        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 21);
    });

    it('leaves the status history out of each listed order', function () {
        $room = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        $order = Order::factory()->for($room)->create();
        $order->statusHistories()->create(['new_status' => OrderStatus::Pending]);

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.index'));

        $response->assertOk()
            ->assertJsonPath('data.0.id', $order->public_id)
            ->assertJsonMissingPath('data.0.status_history');
    });
});

describe('GET /api/v1/orders/{id}', function () {
    it('returns the order with the item names and prices from when it was placed', function () {
        $room = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        $menuItem = MenuItem::factory()->create(['name' => 'Renamed Salad', 'price' => 9900]);
        $order = Order::factory()->for($room)->create();
        OrderItem::factory()->for($order)->create([
            'menu_item_id' => $menuItem->id,
            'name_snapshot' => 'Fruit Salad',
            'unit_price_snapshot' => 6000,
            'quantity' => 1,
        ]);

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.show', $order->public_id));

        $response->assertOk()
            ->assertJsonPath('data.id', $order->public_id)
            ->assertJsonPath('data.items.0.name', 'Fruit Salad')
            ->assertJsonPath('data.items.0.unit_price.amount', 6000);
    });

    it('returns the status timeline oldest first, without skipped statuses or who made each change', function () {
        $this->travelTo('2026-11-23 10:20:00');
        $room = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        $staff = User::factory()->orderOperator()->create();
        $order = Order::factory()->for($room)->create();
        $order->statusHistories()->create(['new_status' => OrderStatus::Pending]);
        $this->travelTo('2026-11-23 10:25:00');
        (new ChangeOrderStatus)->execute($order, OrderStatus::Confirmed, $staff);
        $this->travelTo('2026-11-23 10:50:00');
        (new ChangeOrderStatus)->execute($order, OrderStatus::Delivered, $staff);

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.show', $order->public_id));

        $response->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.status_history', [
                ['status' => 'pending', 'changed_at' => '2026-11-23T10:20:00+00:00'],
                ['status' => 'confirmed', 'changed_at' => '2026-11-23T10:25:00+00:00'],
                ['status' => 'delivered', 'changed_at' => '2026-11-23T10:50:00+00:00'],
            ]);
    });

    it('returns 404 for an order from another room', function () {
        $device = Device::factory()->create();
        $otherRoomsOrder = Order::factory()->create();

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.show', $otherRoomsOrder->public_id));

        $response->assertNotFound()->assertExactJson(['message' => 'Not found.']);
    });

    it('returns 404 for an order placed more than 24 hours ago', function () {
        $this->travelTo('2026-11-23 12:00:00');
        $room = Room::factory()->create();
        $device = Device::factory()->for($room)->create();
        $oldOrder = Order::factory()->for($room)->create(['created_at' => now()->subHours(24)->subMinute()]);

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.show', $oldOrder->public_id));

        $response->assertNotFound()->assertExactJson(['message' => 'Not found.']);
    });

    it('returns 404 for an unknown order id', function () {
        $device = Device::factory()->create();

        $response = $this->withToken(tabletToken($device))->getJson(route('api.v1.orders.show', 'not-an-order'));

        $response->assertNotFound()->assertExactJson(['message' => 'Not found.']);
    });
});
