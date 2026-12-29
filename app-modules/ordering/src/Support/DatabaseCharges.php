<?php

namespace Modules\Ordering\Support;

use Modules\Menu\Contracts\ReportsCharges;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Reports the hotel's charges to the menu API (M13). Reads the settings row once per instance.
 */
final class DatabaseCharges implements ReportsCharges
{
    private ?FoodOrderingSetting $settings = null;

    public function serviceChargeRate(): int
    {
        return $this->settings()->service_charge_rate;
    }

    public function taxRate(): int
    {
        return $this->settings()->tax_rate;
    }

    public function deliveryFee(): int
    {
        return $this->settings()->delivery_fee;
    }

    public function pricesIncludeTax(): bool
    {
        return $this->settings()->prices_include_tax;
    }

    private function settings(): FoodOrderingSetting
    {
        return $this->settings ??= FoodOrderingSetting::current();
    }
}
