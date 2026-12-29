<?php

namespace Modules\Ordering\Support;

use Modules\Menu\Contracts\ReportsOrderingStatus;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;

/**
 * Reports the Pause ordering switch and the kitchen hours (M14) to the menu API. Reads them once
 * per instance.
 */
final class DatabaseOrderingStatus implements ReportsOrderingStatus
{
    private ?FoodOrderingSetting $settings = null;

    private ?bool $isKitchenOpen = null;

    public function isEnabled(): bool
    {
        return $this->settings()->is_enabled && $this->isKitchenOpen();
    }

    /**
     * Why guests cannot order: the pause message, or outside the kitchen hours the kitchen-closed
     * message. Null while ordering is open, and while staff have not written that message.
     */
    public function message(): ?string
    {
        return match (true) {
            ! $this->settings()->is_enabled => $this->settings()->paused_message,
            ! $this->isKitchenOpen() => $this->settings()->kitchen_closed_message,
            default => null,
        };
    }

    private function settings(): FoodOrderingSetting
    {
        return $this->settings ??= FoodOrderingSetting::current();
    }

    private function isKitchenOpen(): bool
    {
        return $this->isKitchenOpen ??= KitchenHour::weeklyHours()->isOpenNow();
    }
}
