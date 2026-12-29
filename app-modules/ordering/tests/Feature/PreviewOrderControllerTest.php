<?php

use Illuminate\Support\Facades\Event;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Events\OrderPlaced;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

beforeEach(function () {
    $this->withToken(Device::factory()->create()->createToken('t')->plainTextToken);
    $this->menuItem = MenuItem::factory()
        ->hasAttached(MenuCategory::factory(), relationship: 'categories')
        ->create(['price' => 12550]);
});

it('returns the totals of the cart with the hotel\'s charges, without placing an order', function () {
    FoodOrderingSetting::current()->update([
        'service_charge_rate' => 1200,
        'tax_rate' => 1400,
        'delivery_fee' => 2000,
        'prices_include_tax' => false,
        'is_service_charge_taxed' => true,
    ]);
    Event::fake([OrderPlaced::class]);

    $response = $this->postJson(route('api.v1.orders.preview'), [
        'items' => [['menu_item_id' => $this->menuItem->id, 'quantity' => 2]],
    ]);

    $response->assertOk()->assertExactJson(['data' => [
        'subtotal' => ['amount' => 25100, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}251.00"],
        'tax_amount' => ['amount' => 3936, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}39.36"],
        'service_charge' => ['amount' => 3012, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}30.12"],
        'delivery_fee' => ['amount' => 2000, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}20.00"],
        'total' => ['amount' => 34048, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}340.48"],
        'prices_include_tax' => false,
    ]]);
    $this->assertDatabaseEmpty('orders');
    Event::assertNotDispatched(OrderPlaced::class);
});

it('shows the total that the order then has', function () {
    FoodOrderingSetting::current()->update(['service_charge_rate' => 1250, 'tax_rate' => 1400, 'prices_include_tax' => true]);
    $cart = ['items' => [['menu_item_id' => $this->menuItem->id, 'quantity' => 3]]];

    $previewedTotals = $this->postJson(route('api.v1.orders.preview'), $cart)->assertOk()->json('data');
    $placedOrder = $this->postJson(route('api.v1.orders.store'), $cart)->assertCreated()->json('data');

    expect($previewedTotals)->toEqual(array_intersect_key($placedOrder, $previewedTotals));
});

it('returns 422 for a cart that could not be ordered', function (Closure $arrange, array $line, string $errorKey) {
    $arrange($this->menuItem);

    $response = $this->postJson(route('api.v1.orders.preview'), [
        'items' => [['menu_item_id' => $this->menuItem->id, 'quantity' => 1, ...$line]],
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors([$errorKey]);
})->with([
    'a sold-out item' => [fn (MenuItem $menuItem) => $menuItem->update(['is_available' => false]), [], 'items.0.menu_item_id'],
    'a changed price' => [fn (MenuItem $menuItem) => $menuItem->update(['price' => 13000]), ['unit_price' => 12550], 'items.0.unit_price'],
    'ordering paused' => [fn () => FoodOrderingSetting::current()->update(['is_enabled' => false]), [], 'ordering'],
    'an invalid quantity' => [fn () => null, ['quantity' => 0], 'items.0.quantity'],
]);

it('does not use up the tablet\'s order attempts', function () {
    $cart = ['items' => [['menu_item_id' => $this->menuItem->id, 'quantity' => 1]]];

    foreach (range(1, 11) as $attempt) {
        $this->postJson(route('api.v1.orders.preview'), $cart)->assertOk();
    }

    $this->postJson(route('api.v1.orders.store'), $cart)->assertCreated();
    expect(Order::query()->count())->toBe(1);
});
