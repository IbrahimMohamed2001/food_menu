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
     * Only these fields reach the order. Any room, price or total in the body is ignored.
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
            'notes' => 'order note',
        ];
    }
}
