<?php

namespace Modules\Ordering\Actions;

use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Events\OrderPlaced;
use Modules\Ordering\Exceptions\MenuItemsUnavailableException;
use Modules\Ordering\Exceptions\OrderingPausedException;
use Modules\Ordering\Exceptions\RoomInactiveException;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

/**
 * Places a guest order from a paired tablet.
 *
 * The room comes from the tablet and every price from the database; nothing the
 * tablet sends about rooms, prices or totals is used.
 */
final class PlaceOrder
{
    /**
     * @param  array<int, array{menu_item_id: int|string, quantity: int|string, notes?: string|null}>  $lines
     *
     * @throws OrderingPausedException
     * @throws RoomInactiveException
     * @throws MenuItemsUnavailableException
     */
    public function execute(Device $device, array $lines, ?string $notes): Order
    {
        $settings = FoodOrderingSetting::current();

        if (! $settings->is_enabled) {
            throw new OrderingPausedException($settings->paused_message);
        }

        $room = $device->room;

        if (! $room->is_active) {
            throw new RoomInactiveException;
        }

        $menuItems = MenuItem::query()
            ->orderable()
            ->whereKey(array_column($lines, 'menu_item_id'))
            ->get()
            ->keyBy('id');

        $unavailableLineIndexes = [];

        foreach ($lines as $lineIndex => $line) {
            if (! $menuItems->has((int) $line['menu_item_id'])) {
                $unavailableLineIndexes[] = $lineIndex;
            }
        }

        if ($unavailableLineIndexes !== []) {
            throw new MenuItemsUnavailableException($unavailableLineIndexes);
        }

        $orderItems = array_map(function (array $line) use ($menuItems): array {
            $menuItem = $menuItems->get((int) $line['menu_item_id']);
            $quantity = (int) $line['quantity'];

            return [
                'menu_item_id' => $menuItem->id,
                'name_snapshot' => $menuItem->name,
                'unit_price_snapshot' => $menuItem->price,
                'quantity' => $quantity,
                'line_total' => $menuItem->price * $quantity,
                'notes' => $line['notes'] ?? null,
            ];
        }, $lines);

        $subtotal = array_sum(array_column($orderItems, 'line_total'));

        return DB::transaction(function () use ($device, $room, $orderItems, $subtotal, $notes): Order {
            $order = Order::create([
                'room_id' => $room->id,
                'device_id' => $device->id,
                'status' => OrderStatus::Pending,
                'currency' => Money::currency(),
                'subtotal' => $subtotal,
                'tax_amount' => 0,
                'service_charge' => 0,
                'delivery_fee' => 0,
                'total' => $subtotal,
                'notes' => $notes,
            ]);

            $order->items()->createMany($orderItems);

            $order->statusHistories()->create([
                'old_status' => null,
                'new_status' => OrderStatus::Pending,
            ]);

            OrderPlaced::dispatch($order);

            return $order;
        });
    }
}
