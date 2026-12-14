<?php

namespace Modules\Menu\Filament\Resources\MenuItems\Schemas;

use App\Support\Money;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuItemForm
{
    private const MAX_MINOR_UNITS = 4_294_967_295;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->rows(3),
                Select::make('categories')
                    ->relationship('categories', 'name')
                    ->multiple()
                    ->preload()
                    ->helperText('An item that is in no active category is hidden from tablets.'),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue((float) Money::toDecimal(self::MAX_MINOR_UNITS))
                    ->step(1 / Money::factor())
                    ->prefix(Money::currency())
                    ->formatStateUsing(fn (mixed $state): ?string => $state === null ? null : Money::toDecimal((int) $state))
                    ->dehydrateStateUsing(fn (mixed $state): int => Money::toMinor($state)),
                TextInput::make('preparation_minutes')
                    ->label('Preparation time (minutes)')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(65535),
                FileUpload::make('image')
                    ->image()
                    ->disk('public')
                    ->directory('menu-items')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048),
                Toggle::make('is_available')
                    ->label('Available')
                    ->helperText('Switch off to mark the item as sold out. It stays listed but cannot be ordered.')
                    ->default(true),
            ]);
    }
}
