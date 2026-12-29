<?php

namespace Modules\Ordering\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Ordering\Support\OrderTotals;

/**
 * An order's amounts before it is placed, with the same fields as in the order payload.
 *
 * @mixin OrderTotals
 */
class OrderTotalsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'subtotal' => Money::toArray($this->subtotal),
            'tax_amount' => Money::toArray($this->taxAmount),
            'service_charge' => Money::toArray($this->serviceCharge),
            'delivery_fee' => Money::toArray($this->deliveryFee),
            'total' => Money::toArray($this->total),
            'prices_include_tax' => $this->pricesIncludeTax,
        ];
    }
}
