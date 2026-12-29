<?php

namespace Modules\Menu\Filament\Resources\MenuCategories\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Menu\Models\MenuCategory;

class MenuCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('hours'))
            ->columns([
                ImageColumn::make('image')
                    ->disk('public')
                    ->square(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->counts('items'),
                TextColumn::make('serving_hours')
                    ->label('Serving hours')
                    ->state(fn (MenuCategory $record): array => $record->weeklyHours()->describe())
                    ->listWithLineBreaks(),
                TextColumn::make('open_now')
                    ->label('Now')
                    ->state(fn (MenuCategory $record): string => match (true) {
                        ! $record->is_active => 'Inactive',
                        $record->weeklyHours()->isOpenNow() => 'Open',
                        default => 'Closed',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Open' => 'success',
                        'Closed' => 'warning',
                        default => 'gray',
                    }),
                ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
