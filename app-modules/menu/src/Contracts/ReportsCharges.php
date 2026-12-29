<?php

namespace Modules\Menu\Contracts;

/**
 * Tells the menu API what is charged on top of the menu prices, or included in them, without the
 * menu module knowing about orders. Rates are in basis points, and the fee in minor units.
 */
interface ReportsCharges
{
    public function serviceChargeRate(): int;

    public function taxRate(): int;

    public function deliveryFee(): int;

    public function pricesIncludeTax(): bool;
}
