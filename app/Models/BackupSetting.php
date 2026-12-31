<?php

namespace App\Models;

use App\Observers\BackupSettingObserver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * The installation's single row of backup settings (M11): the time of the nightly backup on the
 * hotel's clock, and the two disk levels that warn administrators once both are reached.
 * Administrators change them under Backup settings on the Settings page.
 *
 * @property string $nightly_time
 * @property ?CarbonImmutable $nightly_time_changed_at
 * @property int $disk_warning_percent
 * @property int $disk_warning_free_gigabytes
 */
#[Fillable(['nightly_time', 'disk_warning_percent', 'disk_warning_free_gigabytes'])]
#[ObservedBy(BackupSettingObserver::class)]
class BackupSetting extends Model
{
    /**
     * Mirrors the column defaults, so a row created by current() has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'nightly_time' => '03:00',
        'disk_warning_percent' => 80,
        'disk_warning_free_gigabytes' => 10,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nightly_time_changed_at' => 'immutable_datetime',
            'disk_warning_percent' => 'integer',
            'disk_warning_free_gigabytes' => 'integer',
        ];
    }

    /**
     * Remembers when the nightly time changed, so a backup that was due at the new time before the
     * change is not reported as missing.
     */
    protected static function booted(): void
    {
        static::updating(function (BackupSetting $setting): void {
            if ($setting->isDirty('nightly_time')) {
                $setting->nightly_time_changed_at = now();
            }
        });
    }

    /**
     * The settings row, created with the defaults at first use.
     */
    public static function current(): self
    {
        return static::query()->oldest('id')->firstOrCreate();
    }

    /**
     * Whether the nightly backup is due in the current minute, on the hotel's clock.
     */
    public function isNightlyBackupDue(): bool
    {
        return now(config('app.display_timezone'))->format('H:i') === $this->nightly_time;
    }
}
