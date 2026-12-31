<?php

namespace Modules\Menu\Models;

use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Modules\Menu\Observers\MenuListingObserver;

/**
 * An item's place in a category. A model of its own, because only then do attaching and detaching
 * fire the events the audit log listens to (M15).
 *
 * @property int $menu_category_id
 * @property int $menu_item_id
 * @property int $sort_order
 */
#[ObservedBy(MenuListingObserver::class)]
class MenuListing extends Pivot
{
    protected $table = 'menu_category_menu_item';

    public function itemName(): string
    {
        return (string) MenuItem::withTrashed()->whereKey($this->menu_item_id)->value('name');
    }

    public function categoryName(): string
    {
        return (string) MenuCategory::query()->whereKey($this->menu_category_id)->value('name');
    }
}
