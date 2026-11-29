<?php

namespace Modules\Menu\Filament\Resources\MenuCategories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Menu\Filament\Resources\MenuCategories\MenuCategoryResource;
use Modules\Menu\Models\MenuCategory;

class CreateMenuCategory extends CreateRecord
{
    protected static string $resource = MenuCategoryResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sort_order'] = ((int) MenuCategory::query()->max('sort_order')) + 1;

        return $data;
    }
}
