<?php

namespace Modules\Ordering\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'menu_item_id' => null,
            'name_snapshot' => fake()->words(3, true),
            'unit_price_snapshot' => fake()->numberBetween(1000, 50000),
            'quantity' => fake()->numberBetween(1, 5),
            'line_total' => fn (array $attributes): int => $attributes['unit_price_snapshot'] * $attributes['quantity'],
            'notes' => null,
        ];
    }
}
