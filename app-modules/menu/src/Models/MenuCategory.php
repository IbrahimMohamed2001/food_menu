<?php

namespace Modules\Menu\Models;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use App\Support\WeeklyHours;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Modules\Menu\Database\Factories\MenuCategoryFactory;
use Modules\Menu\Observers\MenuCategoryObserver;

#[Fillable(['name', 'description', 'image', 'sort_order', 'is_active'])]
#[ObservedBy(MenuCategoryObserver::class)]
class MenuCategory extends Model
{
    /** @use HasFactory<MenuCategoryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The items in this category, in this category's own display order.
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'menu_category_menu_item')
            ->using(MenuListing::class)
            ->withPivot('sort_order')
            ->orderByPivot('sort_order')
            ->orderBy('menu_items.id');
    }

    /**
     * The time slots in which this category is served (M14). Without any, it is served all day.
     */
    public function hours(): HasMany
    {
        return $this->hasMany(MenuCategoryHour::class)->orderBy('id');
    }

    /**
     * The category's serving hours, all its time slots together.
     */
    public function weeklyHours(): WeeklyHours
    {
        return new WeeklyHours($this->hours->map->only(['days', 'opens_at', 'closes_at']));
    }

    public function replaceHours(WeeklyHours $hours): void
    {
        $previousHours = $this->weeklyHours();

        // The category form saves the hours every time, changed or not.
        if ($hours->slots === $previousHours->slots) {
            return;
        }

        DB::transaction(function () use ($hours, $previousHours): void {
            $this->hours()->delete();
            $this->hours()->createMany($hours->slots);

            app(AuditLog::class)->record(AuditArea::Menu, sprintf(
                'Changed the hours of the category %s from %s to %s',
                $this->name,
                implode(', ', $previousHours->describe()),
                implode(', ', $hours->describe()),
            ));
        });

        $this->unsetRelation('hours');
    }

    /**
     * Only categories that are switched on.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Only categories guests see now: switched on, and inside their serving hours if they have any.
     *
     * Looks up the few categories with hours first, so WeeklyHours alone decides what is open.
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $closedCategories = self::query()
            ->active()
            ->has('hours')
            ->with('hours')
            ->get()
            ->reject(fn (self $category): bool => $category->weeklyHours()->isOpenNow());

        $query->active()->whereKeyNot($closedCategories->modelKeys());
    }
}
