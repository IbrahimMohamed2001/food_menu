<?php

namespace Modules\Ordering\Models;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use App\Support\WeeklyHours;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * One time slot in which the kitchen takes orders (M14), on the hotel's clock. Administrators set
 * them on the Settings page.
 *
 * @property list<int> $days
 * @property string $opens_at
 * @property string $closes_at
 */
#[Fillable(['days', 'opens_at', 'closes_at'])]
class KitchenHour extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days' => 'array',
        ];
    }

    /**
     * The kitchen's hours, all its time slots together.
     */
    public static function weeklyHours(): WeeklyHours
    {
        return new WeeklyHours(static::query()->oldest('id')->get(['days', 'opens_at', 'closes_at'])->toArray());
    }

    public static function replaceWith(WeeklyHours $hours): void
    {
        $previousHours = static::weeklyHours();

        // The Kitchen hours section saves the hours every time, changed or not.
        if ($hours->slots === $previousHours->slots) {
            return;
        }

        DB::transaction(function () use ($hours, $previousHours): void {
            static::query()->delete();

            foreach ($hours->slots as $slot) {
                static::query()->create($slot);
            }

            app(AuditLog::class)->record(AuditArea::Settings, sprintf(
                'Changed the kitchen hours from %s to %s',
                implode(', ', $previousHours->describe()),
                implode(', ', $hours->describe()),
            ));
        });
    }
}
