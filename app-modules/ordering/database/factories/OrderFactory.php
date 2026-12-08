<?php

namespace Modules\Ordering\Database\Factories;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Room;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'device_id' => null,
            'status' => OrderStatus::Pending,
            'status_reason' => null,
            'currency' => Money::currency(),
            'subtotal' => fake()->numberBetween(1000, 50000),
            'tax_amount' => 0,
            'service_charge' => 0,
            'delivery_fee' => 0,
            'total' => fn (array $attributes): int => $attributes['subtotal']
                + $attributes['tax_amount'] + $attributes['service_charge'] + $attributes['delivery_fee'],
            'notes' => null,
        ];
    }

    public function withStatus(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
