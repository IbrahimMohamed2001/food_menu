<?php

namespace Modules\Ordering\Actions;

use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Exceptions\KitchenClosedException;
use Modules\Ordering\Exceptions\MenuItemsUnavailableException;
use Modules\Ordering\Exceptions\MenuPricesChangedException;
use Modules\Ordering\Exceptions\OrderingPausedException;
use Modules\Ordering\Exceptions\RoomInactiveException;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;
use Modules\Ordering\Support\OrderPricing;
use Modules\Ordering\Support\OrderQuote;
use Modules\Rooms\Models\Device;

/**
 * Checks and prices an order from a paired tablet without saving it. PlaceOrder saves exactly this
 * quote, so the total the cart shows before ordering is the total of the order (M13).
 *
 * The room comes from the tablet and every price from the database; nothing the
 * tablet sends about rooms, prices or totals is used. A line may carry the unit_price
 * the guest saw, and the order is refused when it is no longer the current price.
 */
final class QuoteOrder
{
    /**
     * @param  array<int, array{menu_item_id: int|string, quantity: int|string, notes?: string|null, unit_price?: int|string|null}>  $lines
     *
     * @throws OrderingPausedException
     * @throws KitchenClosedException
     * @throws RoomInactiveException
     * @throws MenuItemsUnavailableException
     * @throws MenuPricesChangedException
     */
    public function execute(Device $device, array $lines): OrderQuote
    {
        $settings = FoodOrderingSetting::current();

        if (! $settings->is_enabled) {
            throw new OrderingPausedException($settings->paused_message);
        }

        if (! KitchenHour::weeklyHours()->isOpenNow()) {
            throw new KitchenClosedException($settings->kitchen_closed_message);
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

        $changedPriceItemsByLine = [];

        foreach ($lines as $lineIndex => $line) {
            $menuItem = $menuItems->get((int) $line['menu_item_id']);

            if (isset($line['unit_price']) && (int) $line['unit_price'] !== $menuItem->price) {
                $changedPriceItemsByLine[$lineIndex] = $menuItem;
            }
        }

        if ($changedPriceItemsByLine !== []) {
            throw new MenuPricesChangedException($changedPriceItemsByLine);
        }

        $items = array_map(function (array $line) use ($menuItems): array {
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
        }, array_values($lines));

        return new OrderQuote(
            room: $room,
            items: $items,
            totals: (new OrderPricing($settings))->totals(array_sum(array_column($items, 'line_total'))),
            expectedPreparationMinutes: $settings->expectedPreparationMinutes($menuItems),
        );
    }
}
