<?php

namespace Modules\Menu\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One time slot in which a category is served (M14), on the hotel's clock.
 *
 * @property list<int> $days
 * @property string $opens_at
 * @property string $closes_at
 */
#[Fillable(['days', 'opens_at', 'closes_at'])]
class MenuCategoryHour extends Model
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
}
