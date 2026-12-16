<?php

namespace Modules\Ordering\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlaceOrderRequest extends FormRequest
{
    /**
     * Any paired tablet may order; the route middleware has already authenticated it.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only these fields reach the order. Any room, price or total in the body is ignored, except a
     * line's unit_price: the price the guest saw, which PlaceOrder compares with the current one.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.menu_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.menu_item_id' => 'item',
            'items.*.quantity' => 'quantity',
            'items.*.notes' => 'item note',
            'items.*.unit_price' => 'price',
            'notes' => 'order note',
        ];
    }
}
