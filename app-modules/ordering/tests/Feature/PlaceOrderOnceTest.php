<?php

use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Actions\PlaceOrderOnce;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

const CHECKOUT_KEY = '0b9a3c2e-5f4d-4e8a-9c1b-7d6e5f4a3b2c';

/**
 * Sends POST /api/v1/orders from the tablet with the given Idempotency-Key.
 *
 * @param  array<string, mixed>  $body
 */
function checkout(Device $device, string $idempotencyKey, array $body): TestResponse
{
    // Sanctum caches the resolved tablet per request cycle in tests; each checkout authenticates afresh.
    app('auth')->forgetGuards();

    return test()->withToken($device->createToken('t')->plainTextToken)
        ->withHeaders(['Idempotency-Key' => $idempotencyKey])
        ->postJson(route('api.v1.orders.store'), $body);
}

function orderableItemForCheckout(): MenuItem
{
    return MenuItem::factory()
        ->hasAttached(MenuCategory::factory(), relationship: 'categories')
        ->create(['price' => 6000]);
}

it('returns the order the first attempt placed, with 200, when a checkout is retried with the same key', function () {
    $operator = User::factory()->orderOperator()->create();
    $device = Device::factory()->create();
    $body = ['items' => [['menu_item_id' => orderableItemForCheckout()->id, 'quantity' => 2]]];
    $firstAttempt = checkout($device, CHECKOUT_KEY, $body)->assertCreated();

    $retry = checkout($device, CHECKOUT_KEY, $body);

    $retry->assertOk()
        ->assertJsonPath('data.id', $firstAttempt->json('data.id'))
        ->assertJsonPath('data.total.amount', 12000);
    expect(Order::count())->toBe(1)
        ->and($operator->notifications)->toHaveCount(1);
});

it('returns the original order to a retry after the item sold out and ordering was paused', function () {
    $device = Device::factory()->create();
    $item = orderableItemForCheckout();
    $body = ['items' => [['menu_item_id' => $item->id, 'quantity' => 1]]];
    $firstAttempt = checkout($device, CHECKOUT_KEY, $body)->assertCreated();
    $item->update(['is_available' => false]);
    FoodOrderingSetting::current()->update(['is_enabled' => false]);

    $retry = checkout($device, CHECKOUT_KEY, $body);

    $retry->assertOk()->assertJsonPath('data.id', $firstAttempt->json('data.id'));
});

it('returns 422 when a key is reused for a different order', function () {
    $device = Device::factory()->create();
    $itemId = orderableItemForCheckout()->id;
    checkout($device, CHECKOUT_KEY, ['items' => [['menu_item_id' => $itemId, 'quantity' => 1]]])->assertCreated();

    $response = checkout($device, CHECKOUT_KEY, ['items' => [['menu_item_id' => $itemId, 'quantity' => 3]]]);

    $response->assertUnprocessable()
        ->assertJsonPath('errors.idempotency_key.0', 'This Idempotency-Key was already used for a different order.');
    expect(Order::count())->toBe(1);
});

it('places a separate order when another tablet sends the same key', function () {
    $body = ['items' => [['menu_item_id' => orderableItemForCheckout()->id, 'quantity' => 1]]];
    checkout(Device::factory()->create(), CHECKOUT_KEY, $body)->assertCreated();

    $response = checkout(Device::factory()->create(), CHECKOUT_KEY, $body);

    $response->assertCreated();
    expect(Order::count())->toBe(2);
});

it('returns 422 for an Idempotency-Key that is not a UUID', function () {
    $body = ['items' => [['menu_item_id' => orderableItemForCheckout()->id, 'quantity' => 1]]];

    $response = checkout(Device::factory()->create(), 'checkout-1', $body);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['idempotency_key' => 'The Idempotency-Key header must be a UUID.']);
    $this->assertDatabaseEmpty('orders');
});

it('answers an attempt that loses the race with another attempt for the same checkout with the order saved first', function () {
    $device = Device::factory()->create();
    $lines = [['menu_item_id' => orderableItemForCheckout()->id, 'quantity' => 1]];
    // The other attempt is saved after this request looked the key up and before it saves its own order,
    // as when two retries reach the server at the same moment.
    $otherAttemptSaved = false;
    DB::listen(function (QueryExecuted $query) use (&$otherAttemptSaved, $device, $lines): void {
        if (! $otherAttemptSaved && str_starts_with($query->sql, 'select') && str_contains($query->sql, 'idempotency_key')) {
            $otherAttemptSaved = true;
            app(PlaceOrderOnce::class)->execute($device, CHECKOUT_KEY, $lines, null);
        }
    });

    $response = checkout($device, CHECKOUT_KEY, ['items' => $lines]);

    $response->assertOk()->assertJsonPath('data.id', Order::sole()->public_id);
});
