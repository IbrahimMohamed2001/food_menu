<?php

namespace Modules\Menu\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Menu\Database\Factories\MenuCategoryFactory;

#[Fillable(['name', 'description', 'image', 'sort_order', 'is_active'])]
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
            ->withPivot('sort_order')
            ->orderByPivot('sort_order')
            ->orderBy('menu_items.id');
    }

    /**
     * Only categories that are switched on.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
