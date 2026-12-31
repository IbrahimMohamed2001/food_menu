<?php

namespace Modules\Ordering\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Observers\FoodOrderingSettingObserver;

/**
 * The installation's single row of food-ordering settings: the Pause ordering switch, the times of the
 * order reminders (M12), the charges (M13) and the message outside the kitchen hours (M14, KitchenHour).
 * Administrators change all but the switch on the Settings page.
 *
 * Rates are in basis points (1400 means 14%), and the delivery fee in minor units.
 *
 * @property bool $is_enabled
 * @property ?string $paused_message
 * @property ?string $kitchen_closed_message
 * @property int $default_preparation_minutes
 * @property int $preparation_grace_minutes
 * @property int $confirmed_reminder_minutes
 * @property int $ready_reminder_minutes
 * @property int $out_for_delivery_reminder_minutes
 * @property int $reminder_repeat_minutes
 * @property int $service_charge_rate
 * @property int $tax_rate
 * @property int $delivery_fee
 * @property bool $prices_include_tax
 * @property bool $is_service_charge_taxed
 * @property bool $is_delivery_fee_taxed
 */
#[Fillable([
    'is_enabled', 'paused_message', 'kitchen_closed_message', 'default_preparation_minutes', 'preparation_grace_minutes',
    'confirmed_reminder_minutes', 'ready_reminder_minutes', 'out_for_delivery_reminder_minutes', 'reminder_repeat_minutes',
    'service_charge_rate', 'tax_rate', 'delivery_fee', 'prices_include_tax', 'is_service_charge_taxed', 'is_delivery_fee_taxed',
])]
#[ObservedBy(FoodOrderingSettingObserver::class)]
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
        'service_charge_rate' => 0,
        'tax_rate' => 0,
        'delivery_fee' => 0,
        'prices_include_tax' => true,
        'is_service_charge_taxed' => false,
        'is_delivery_fee_taxed' => false,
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
            'service_charge_rate' => 'integer',
            'tax_rate' => 'integer',
            'delivery_fee' => 'integer',
            'prices_include_tax' => 'boolean',
            'is_service_charge_taxed' => 'boolean',
            'is_delivery_fee_taxed' => 'boolean',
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
