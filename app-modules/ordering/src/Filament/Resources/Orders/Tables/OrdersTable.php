<?php

namespace Modules\Ordering\Filament\Resources\Orders\Tables;

use App\Support\Money;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Ordering\Filament\Resources\Orders\Actions\OrderStatusActions;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['room', 'items']))
            ->columns([
                TextColumn::make('id')
                    ->label('Order')
                    ->formatStateUsing(fn (int $state): string => "#{$state}")
                    ->sortable(),
                TextColumn::make('room.room_number')
                    ->label('Room')
                    ->weight(FontWeight::Bold)
                    ->size(TextSize::Large)
                    ->searchable(),
                TextColumn::make('items_summary')
                    ->label('Items')
                    ->state(fn (Order $record): array => $record->items
                        ->map(fn (OrderItem $item): string => "{$item->quantity} × {$item->name_snapshot}")
                        ->all())
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList(),
                TextColumn::make('total')
                    ->formatStateUsing(fn (int $state, Order $record): string => Money::format($state, $record->currency))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->recordActions([
                ActionGroup::make(OrderStatusActions::all())
                    ->label('Status')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->button(),
            ]);
    }
}
