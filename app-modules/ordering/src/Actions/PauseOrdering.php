<?php

namespace Modules\Ordering\Actions;

use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Stops tablets from placing new orders until ordering is resumed.
 * Orders that were already placed are not affected.
 */
final class PauseOrdering
{
    /**
     * @param  string|null  $message  Shown to guests on the tablet, e.g. "Kitchen closed until 7 AM".
     */
    public function execute(?string $message): FoodOrderingSetting
    {
        $settings = FoodOrderingSetting::current();

        $settings->update([
            'is_enabled' => false,
            'paused_message' => filled($message) ? trim($message) : null,
        ]);

        return $settings;
    }
}
