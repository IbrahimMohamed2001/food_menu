<?php

namespace Modules\Menu\Filament\Resources\MenuCategories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Menu\Filament\Resources\MenuCategories\MenuCategoryResource;

class CreateMenuCategory extends CreateRecord
{
    protected static string $resource = MenuCategoryResource::class;
}
