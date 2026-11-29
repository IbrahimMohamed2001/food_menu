<?php

namespace Modules\Menu\Filament\Resources\MenuCategories;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\CreateMenuCategory;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\EditMenuCategory;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\ListMenuCategories;
use Modules\Menu\Filament\Resources\MenuCategories\RelationManagers\ItemsRelationManager;
use Modules\Menu\Filament\Resources\MenuCategories\Schemas\MenuCategoryForm;
use Modules\Menu\Filament\Resources\MenuCategories\Tables\MenuCategoriesTable;
use Modules\Menu\Models\MenuCategory;
use UnitEnum;

class MenuCategoryResource extends Resource
{
    protected static ?string $model = MenuCategory::class;

    protected static ?string $slug = 'menu-categories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Menu';

    protected static ?string $navigationLabel = 'Categories';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'category';

    protected static ?string $pluralModelLabel = 'categories';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return MenuCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MenuCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenuCategories::route('/'),
            'create' => CreateMenuCategory::route('/create'),
            'edit' => EditMenuCategory::route('/{record}/edit'),
        ];
    }
}
