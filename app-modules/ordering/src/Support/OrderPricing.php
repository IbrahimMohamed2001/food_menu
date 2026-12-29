<?php

namespace Modules\Ordering\Support;

use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Computes every charge of an order from the hotel's settings (PLAN.md §6.2).
 *
 * Each charge is rounded once, half up, to the minor unit, with integers only.
 */
final class OrderPricing
{
    /**
     * Basis points in a whole: 10000 means 100%.
     */
    private const int WHOLE = 10_000;

    public function __construct(private readonly FoodOrderingSetting $settings) {}

    public function totals(int $subtotal): OrderTotals
    {
        $settings = $this->settings;

        $serviceCharge = $this->divide($subtotal * $settings->service_charge_rate, self::WHOLE);

        $taxable = $subtotal
            + ($settings->is_service_charge_taxed ? $serviceCharge : 0)
            + ($settings->is_delivery_fee_taxed ? $settings->delivery_fee : 0);

        // A price that includes 14% tax is 114% of the price without it.
        $taxAmount = $this->divide(
            $taxable * $settings->tax_rate,
            $settings->prices_include_tax ? self::WHOLE + $settings->tax_rate : self::WHOLE,
        );

        return new OrderTotals(
            subtotal: $subtotal,
            serviceCharge: $serviceCharge,
            deliveryFee: $settings->delivery_fee,
            taxAmount: $taxAmount,
            total: $subtotal + $serviceCharge + $settings->delivery_fee + ($settings->prices_include_tax ? 0 : $taxAmount),
            serviceChargeRate: $settings->service_charge_rate,
            taxRate: $settings->tax_rate,
            pricesIncludeTax: $settings->prices_include_tax,
        );
    }

    /**
     * Divide two positive integers, rounding half up.
     */
    private function divide(int $dividend, int $divisor): int
    {
        return intdiv(2 * $dividend + $divisor, 2 * $divisor);
    }
}
