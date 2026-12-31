<?php

namespace Modules\Ordering\Filament\Resources\Orders\Tables;

use App\Filament\Tables\DateRangeFilter;
use App\Support\Money;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Ordering\Filament\Resources\Orders\Actions\OrderStatusActions;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Ordering\Support\LateOrders;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        $lateOrders = new LateOrders;

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['room', 'items', 'latestStatusHistory']))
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
                    // A late order gets a second, red badge (M12). The status keeps its own color.
                    ->state(fn (Order $record): array => $lateOrders->isLate($record)
                        ? [$record->status, 'Late']
                        : [$record->status])
                    ->badge()
                    ->color(fn (mixed $state): ?string => $state === 'Late' ? 'danger' : null),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('room')
                    ->relationship('room', 'room_number')
                    ->searchable()
                    ->preload(),
                DateRangeFilter::make('created_at')
                    ->label('Placed'),
            ])
            ->poll('10s')
            ->recordActions(OrderStatusActions::forListRow());
    }
}
