<?php

namespace Modules\Ordering\Support;

/**
 * An order's amounts in minor units, with the rates (in basis points) and the tax mode behind them.
 *
 * When prices include tax, the tax amount is the tax already contained in the total.
 */
final readonly class OrderTotals
{
    public function __construct(
        public int $subtotal,
        public int $serviceCharge,
        public int $deliveryFee,
        public int $taxAmount,
        public int $total,
        public int $serviceChargeRate,
        public int $taxRate,
        public bool $pricesIncludeTax,
    ) {}

    /**
     * The amounts as an order's columns.
     *
     * @return array<string, int|bool>
     */
    public function toOrderAttributes(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'service_charge' => $this->serviceCharge,
            'delivery_fee' => $this->deliveryFee,
            'tax_amount' => $this->taxAmount,
            'total' => $this->total,
            'service_charge_rate' => $this->serviceChargeRate,
            'tax_rate' => $this->taxRate,
            'prices_include_tax' => $this->pricesIncludeTax,
        ];
    }
}
