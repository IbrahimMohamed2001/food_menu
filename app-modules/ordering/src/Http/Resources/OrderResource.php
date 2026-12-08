<?php

namespace Modules\Ordering\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;

/**
 * The order payload for tablets. Expects the items and room relations to be loaded.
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
            'placed_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
