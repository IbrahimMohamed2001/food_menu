<?php

namespace Modules\Ordering\Database\Factories;

use App\Support\Money;
use Carbon\CarbonInterface;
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
            'service_charge_rate' => 0,
            'tax_rate' => 0,
            'prices_include_tax' => false,
            'total' => fn (array $attributes): int => $attributes['subtotal']
                + $attributes['service_charge'] + $attributes['delivery_fee']
                + ($attributes['prices_include_tax'] ? 0 : $attributes['tax_amount']),
            'notes' => null,
            'expected_preparation_minutes' => 15,
        ];
    }

    public function withStatus(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    /**
     * An order that reached the status at the given time, as its history records.
     */
    public function inStatusSince(OrderStatus $status, CarbonInterface $since): static
    {
        return $this->withStatus($status)
            ->state(['created_at' => $since])
            ->afterCreating(fn (Order $order) => $order->statusHistories()->forceCreate([
                'new_status' => $status,
                'created_at' => $since,
            ]));
    }
}
