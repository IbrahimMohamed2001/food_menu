<?php

namespace App\Models;

use App\Observers\AuditSettingObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The installation's single row of audit log settings (M15). Administrators change it under Audit
 * log on the Settings page.
 *
 * @property int $retention_months
 */
#[Fillable(['retention_months'])]
#[ObservedBy(AuditSettingObserver::class)]
class AuditSetting extends Model
{
    /**
     * Mirrors the column defaults, so a row created by current() has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'retention_months' => 6,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retention_months' => 'integer',
        ];
    }

    /**
     * The settings row, created with the defaults at first use.
     */
    public static function current(): self
    {
        return static::query()->oldest('id')->firstOrCreate();
    }
}
