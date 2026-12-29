<?php

namespace Modules\Ordering\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Menu\Models\MenuItem;

/**
 * The installation's single row of food-ordering settings: the Pause ordering switch, and the times
 * of the order reminders (M12), which administrators change under Order reminders on the Settings page.
 *
 * @property bool $is_enabled
 * @property ?string $paused_message
 * @property int $default_preparation_minutes
 * @property int $preparation_grace_minutes
 * @property int $confirmed_reminder_minutes
 * @property int $ready_reminder_minutes
 * @property int $out_for_delivery_reminder_minutes
 * @property int $reminder_repeat_minutes
 */
#[Fillable([
    'is_enabled', 'paused_message', 'default_preparation_minutes', 'preparation_grace_minutes',
    'confirmed_reminder_minutes', 'ready_reminder_minutes', 'out_for_delivery_reminder_minutes', 'reminder_repeat_minutes',
])]
class FoodOrderingSetting extends Model
{
    /**
     * Mirrors the column defaults, so a row created by current() has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled' => true,
        'default_preparation_minutes' => 15,
        'preparation_grace_minutes' => 5,
        'confirmed_reminder_minutes' => 15,
        'ready_reminder_minutes' => 10,
        'out_for_delivery_reminder_minutes' => 10,
        'reminder_repeat_minutes' => 5,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'default_preparation_minutes' => 'integer',
            'preparation_grace_minutes' => 'integer',
            'confirmed_reminder_minutes' => 'integer',
            'ready_reminder_minutes' => 'integer',
            'out_for_delivery_reminder_minutes' => 'integer',
            'reminder_repeat_minutes' => 'integer',
        ];
    }

    /**
     * The settings row, created with the defaults on first use.
     */
    public static function current(): self
    {
        return static::query()->oldest('id')->firstOrCreate();
    }

    /**
     * How long the kitchen needs for these items: the longest preparation time among them, because
     * they are cooked in parallel. An item without one counts as the hotel's default.
     *
     * @param  Collection<array-key, MenuItem>  $menuItems
     */
    public function expectedPreparationMinutes(Collection $menuItems): int
    {
        return (int) $menuItems->max(
            fn (MenuItem $menuItem): int => $menuItem->preparation_minutes ?? $this->default_preparation_minutes,
        );
    }
}
