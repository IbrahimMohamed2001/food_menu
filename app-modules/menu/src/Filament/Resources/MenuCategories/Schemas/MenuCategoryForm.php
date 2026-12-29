<?php

namespace Modules\Menu\Filament\Resources\MenuCategories\Schemas;

use App\Filament\Forms\WeeklyHoursEditor;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->rows(3),
                FileUpload::make('image')
                    ->image()
                    ->disk('public')
                    ->directory('menu-categories')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Inactive categories are hidden from tablets, and so are items that only belong to them.')
                    ->default(true),
                Section::make('Serving hours')
                    ->description('Outside these hours the category is hidden from tablets, like an inactive one. An item in several categories stays on the menu while any of them is open.')
                    ->schema([WeeklyHoursEditor::make('serving_hours')])
                    ->columnSpanFull(),
            ]);
    }
}
