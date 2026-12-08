<?php

namespace Modules\Ordering\Support;

use Modules\Menu\Contracts\ReportsOrderingStatus;
use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Reports the Pause ordering switch to the menu API. Reads the settings row once per instance.
 */
final class DatabaseOrderingStatus implements ReportsOrderingStatus
{
    private ?FoodOrderingSetting $settings = null;

    public function isEnabled(): bool
    {
        return $this->settings()->is_enabled;
    }

    /**
     * The pause message for guests, or null while ordering is enabled.
     */
    public function message(): ?string
    {
        return $this->isEnabled() ? null : $this->settings()->paused_message;
    }

    private function settings(): FoodOrderingSetting
    {
        return $this->settings ??= FoodOrderingSetting::current();
    }
}
