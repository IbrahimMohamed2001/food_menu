<?php

namespace Modules\Menu\Filament\Resources\MenuCategories\Pages;

use App\Filament\Forms\WeeklyHoursEditor;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Menu\Filament\Resources\MenuCategories\MenuCategoryResource;
use Modules\Menu\Models\MenuCategory;

class EditMenuCategory extends EditRecord
{
    protected static string $resource = MenuCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var MenuCategory $category */
        $category = $this->getRecord();

        return [...$data, 'serving_hours' => WeeklyHoursEditor::toState($category->weeklyHours())];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var MenuCategory $record */
        return DB::transaction(function () use ($record, $data): Model {
            $record->replaceHours(WeeklyHoursEditor::toHours($data['serving_hours']));

            return parent::handleRecordUpdate($record, Arr::except($data, 'serving_hours'));
        });
    }
}
