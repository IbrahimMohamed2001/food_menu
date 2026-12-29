<?php

namespace Modules\Menu\Support;

use Modules\Menu\Contracts\ReportsCharges;

final class NoCharges implements ReportsCharges
{
    public function serviceChargeRate(): int
    {
        return 0;
    }

    public function taxRate(): int
    {
        return 0;
    }

    public function deliveryFee(): int
    {
        return 0;
    }

    public function pricesIncludeTax(): bool
    {
        return false;
    }
}
