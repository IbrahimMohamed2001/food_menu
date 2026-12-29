<?php

namespace Modules\Ordering\Http\Resources;

use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Ordering\Models\OrderStatusHistory;

/**
 * The order payload for tablets. Expects the items and room relations to be loaded.
 *
 * status_history appears only when the statusHistories relation is loaded, so the
 * order list can leave it out. It exposes each status and when it was set, never
 * the staff member or the history note: the guest reads the reason in status_reason.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'number' => (string) $this->id,
            'status' => $this->status->value,
            'status_reason' => $this->status_reason,
            'room' => ['number' => $this->room->room_number],
            'items' => $this->items->map(fn (OrderItem $item): array => [
                'menu_item_id' => $item->menu_item_id,
                'name' => $item->name_snapshot,
                'quantity' => $item->quantity,
                'unit_price' => Money::toArray($item->unit_price_snapshot, $this->currency),
                'line_total' => Money::toArray($item->line_total, $this->currency),
                'notes' => $item->notes,
            ])->all(),
            'notes' => $this->notes,
            'subtotal' => Money::toArray($this->subtotal, $this->currency),
            'tax_amount' => Money::toArray($this->tax_amount, $this->currency),
            'service_charge' => Money::toArray($this->service_charge, $this->currency),
            'delivery_fee' => Money::toArray($this->delivery_fee, $this->currency),
            'total' => Money::toArray($this->total, $this->currency),
            'prices_include_tax' => $this->prices_include_tax,
            'placed_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'status_history' => $this->whenLoaded(
                'statusHistories',
                fn (Collection $statusHistories): array => $statusHistories->map(
                    fn (OrderStatusHistory $entry): array => [
                        'status' => $entry->new_status->value,
                        'changed_at' => $entry->created_at->toIso8601String(),
                    ],
                )->all(),
            ),
        ];
    }
}
