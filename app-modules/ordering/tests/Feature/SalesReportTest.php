<?php

use Carbon\CarbonImmutable;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Ordering\Support\SalesReport;

/**
 * An order placed at the first time and delivered at the second, both in UTC.
 */
function deliveredOrder(string $placedAt, string $deliveredAt, array $attributes = []): Order
{
    return Order::factory()
        ->withStatus(OrderStatus::Delivered)
        ->afterCreating(fn (Order $order) => $order->statusHistories()->forceCreate([
            'old_status' => OrderStatus::OutForDelivery,
            'new_status' => OrderStatus::Delivered,
            'created_at' => $deliveredAt,
        ]))
        ->create(['created_at' => $placedAt, ...$attributes]);
}

beforeEach(function () {
    // 14:00 in Cairo, whose day started at 22:00 UTC the day before.
    config(['app.display_timezone' => 'Africa/Cairo']);
    $this->travelTo(CarbonImmutable::parse('2026-12-31 12:00:00', 'UTC'));
});

it('counts every order placed since midnight on the hotel\'s clock, and the revenue of the delivered ones', function () {
    deliveredOrder('2026-12-30 21:59:59', '2026-12-30 22:20:00', ['subtotal' => 99900]);
    deliveredOrder('2026-12-30 22:00:00', '2026-12-30 22:20:00', ['subtotal' => 10000, 'delivery_fee' => 2000, 'tax_amount' => 1400]);
    deliveredOrder('2026-12-31 08:00:00', '2026-12-31 08:40:00', ['subtotal' => 5000]);
    Order::factory()->withStatus(OrderStatus::Cancelled)->create(['subtotal' => 7000]);
    Order::factory()->create(['subtotal' => 7000]);

    expect((new SalesReport)->summaryOfLastDays(1))
        ->orders->toBe(4)
        ->deliveredOrders->toBe(2)
        ->revenue->toBe(18400)
        ->averageDeliveryMinutes->toBe(30);
});

it('covers seven days, today included', function () {
    deliveredOrder('2026-12-24 21:59:59', '2026-12-24 22:30:00', ['subtotal' => 99900]);
    deliveredOrder('2026-12-24 22:00:00', '2026-12-24 22:30:00', ['subtotal' => 10000]);

    expect((new SalesReport)->summaryOfLastDays(7))
        ->orders->toBe(1)
        ->revenue->toBe(10000);
});

it('has no average delivery time, and leaves other currencies out of the revenue', function () {
    Order::factory()->withStatus(OrderStatus::Delivered)->create(['currency' => 'USD', 'subtotal' => 10000]);

    expect((new SalesReport)->summaryOfLastDays(1))
        ->revenue->toBe(0)
        ->averageDeliveryMinutes->toBeNull();
});

it('counts the orders in each status staff still work on', function () {
    Order::factory()->count(2)->create();
    Order::factory()->withStatus(OrderStatus::Preparing)->create(['created_at' => '2026-12-30 10:00:00']);
    Order::factory()->withStatus(OrderStatus::Delivered)->create();

    expect((new SalesReport)->activeOrdersByStatus())->toBe([
        'pending' => 2,
        'confirmed' => 0,
        'preparing' => 1,
        'ready' => 0,
        'out_for_delivery' => 0,
    ]);
});

it('counts an order delivered after midnight as delivered today, even when it was placed before', function () {
    deliveredOrder('2026-12-30 21:50:00', '2026-12-30 22:10:00');
    deliveredOrder('2026-12-30 21:00:00', '2026-12-30 21:30:00');

    expect((new SalesReport)->deliveredToday())->toBe(1);
});

it('counts orders by the hour they were placed in, on the hotel\'s clock', function () {
    Order::factory()->count(2)->create(['created_at' => '2026-12-31 05:59:00']);
    Order::factory()->create(['created_at' => '2026-12-30 22:15:00']);
    Order::factory()->create(['created_at' => '2026-12-01 21:59:00']);

    $ordersByHour = (new SalesReport)->ordersByHour(30);

    expect($ordersByHour)->toHaveCount(24)
        ->and(array_filter($ordersByHour))->toBe([0 => 1, 7 => 2]);
});

it('ranks the items sold most in delivered orders', function () {
    $delivered = deliveredOrder('2026-12-31 08:00:00', '2026-12-31 08:40:00');
    $cancelled = Order::factory()->withStatus(OrderStatus::Cancelled)->create();
    $sell = fn (Order $order, string $name, int $quantity) => OrderItem::factory()->for($order)
        ->create(['name_snapshot' => $name, 'unit_price_snapshot' => 1000, 'quantity' => $quantity]);
    $sell($delivered, 'Espresso', 2);
    $sell($delivered, 'Om Ali', 3);
    $sell($delivered, 'Espresso', 2);
    $sell($delivered, 'Still Water', 1);
    $sell($cancelled, 'Still Water', 50);

    expect((new SalesReport)->bestSellers(days: 30, limit: 2))->toBe([
        ['name' => 'Espresso', 'quantity' => 4, 'sales' => 4000],
        ['name' => 'Om Ali', 'quantity' => 3, 'sales' => 3000],
    ]);
});
