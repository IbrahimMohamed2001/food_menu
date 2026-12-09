<?php

namespace Modules\Ordering\Actions;

use Modules\Ordering\Models\FoodOrderingSetting;

/**
 * Lets tablets place orders again.
 *
 * The pause message is kept so the next pause can reuse it. Guests never see it
 * while ordering is enabled.
 */
final class ResumeOrdering
{
    public function execute(): FoodOrderingSetting
    {
        $settings = FoodOrderingSetting::current();

        $settings->update(['is_enabled' => true]);

        return $settings;
    }
}
