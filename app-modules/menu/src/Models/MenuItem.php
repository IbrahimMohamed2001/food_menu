<?php

namespace Modules\Menu\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Menu\Database\Factories\MenuItemFactory;
use Modules\Menu\Observers\MenuItemObserver;

#[Fillable(['name', 'description', 'image', 'price', 'is_available', 'preparation_minutes'])]
#[ObservedBy(MenuItemObserver::class)]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_available' => 'boolean',
            'preparation_minutes' => 'integer',
        ];
    }

    /**
     * The categories this item is listed in.
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(MenuCategory::class, 'menu_category_menu_item')
            ->using(MenuListing::class)
            ->withPivot('sort_order');
    }

    /**
     * Items in at least one category that is open now (archived items are excluded by soft deletes).
     */
    #[Scope]
    protected function inOpenCategory(Builder $query): void
    {
        $query->whereHas('categories', fn (Builder $categories) => $categories->open());
    }

    /**
     * Items a guest can order: available, not archived, and in a category that is open now.
     */
    #[Scope]
    protected function orderable(Builder $query): void
    {
        $query->where('is_available', true)->inOpenCategory();
    }
}
