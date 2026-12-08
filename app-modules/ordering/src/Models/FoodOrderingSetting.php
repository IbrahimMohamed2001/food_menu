<?php

namespace Modules\Ordering\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The installation's single row of food-ordering settings: the Pause ordering switch.
 */
#[Fillable(['is_enabled', 'paused_message'])]
class FoodOrderingSetting extends Model
{
    /**
     * Mirrors the column default, so a row created by current() reports ordering as enabled.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled' => true,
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
        ];
    }

    /**
     * The settings row, created with ordering enabled on first use.
     */
    public static function current(): self
    {
        return static::query()->oldest('id')->firstOrCreate();
    }
}
