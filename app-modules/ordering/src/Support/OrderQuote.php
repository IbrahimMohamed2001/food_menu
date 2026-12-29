<?php

namespace Modules\Ordering\Support;

use Modules\Rooms\Models\Room;

/**
 * What an order would be if the tablet placed it now: checked and priced, but not saved.
 */
final readonly class OrderQuote
{
    /**
     * @param  list<array{menu_item_id: int, name_snapshot: string, unit_price_snapshot: int, quantity: int, line_total: int, notes: string|null}>  $items
     */
    public function __construct(
        public Room $room,
        public array $items,
        public OrderTotals $totals,
        public int $expectedPreparationMinutes,
    ) {}
}
