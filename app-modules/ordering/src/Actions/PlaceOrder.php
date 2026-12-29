<?php

namespace Modules\Ordering\Actions;

use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Events\OrderPlaced;
use Modules\Ordering\Exceptions\OrderNotPlacedException;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

/**
 * Places a guest order from a paired tablet, as QuoteOrder checked and priced it.
 */
final class PlaceOrder
{
    public function __construct(private readonly QuoteOrder $quoteOrder = new QuoteOrder) {}

    /**
     * @param  array<int, array{menu_item_id: int|string, quantity: int|string, notes?: string|null, unit_price?: int|string|null}>  $lines
     *
     * @throws OrderNotPlacedException
     */
    public function execute(Device $device, array $lines, ?string $notes): Order
    {
        $quote = $this->quoteOrder->execute($device, $lines);

        return DB::transaction(function () use ($device, $quote, $notes): Order {
            $order = Order::create([
                'room_id' => $quote->room->id,
                'device_id' => $device->id,
                'status' => OrderStatus::Pending,
                'currency' => Money::currency(),
                ...$quote->totals->toOrderAttributes(),
                'notes' => $notes,
                // Saved with the order, so a later menu change does not move the time staff are reminded (M12).
                'expected_preparation_minutes' => $quote->expectedPreparationMinutes,
            ]);

            $order->items()->createMany($quote->items);

            $order->statusHistories()->create([
                'old_status' => null,
                'new_status' => OrderStatus::Pending,
            ]);

            OrderPlaced::dispatch($order);

            return $order;
        });
    }
}
