<?php

namespace Modules\Menu\Filament\Resources\MenuCategories\Pages;

use App\Filament\Forms\WeeklyHoursEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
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

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var MenuCategory $category */
            $category = parent::handleRecordCreation(Arr::except($data, 'serving_hours'));

            $category->replaceHours(WeeklyHoursEditor::toHours($data['serving_hours']));

            return $category;
        });
    }
}
