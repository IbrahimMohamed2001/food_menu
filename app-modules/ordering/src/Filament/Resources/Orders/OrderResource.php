<?php

namespace Modules\Ordering\Filament\Resources\Orders;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Ordering\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Ordering\Filament\Resources\Orders\Schemas\OrderInfolist;
use Modules\Ordering\Filament\Resources\Orders\Tables\OrdersTable;
use Modules\Ordering\Models\Order;
use UnitEnum;

/**
 * The staff Orders screen. Orders only come from tablets, so there are no create or edit pages.
 */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'orders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Orders';

    protected static ?string $navigationLabel = 'Orders';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'order';

    protected static ?string $pluralModelLabel = 'orders';

    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    /**
     * Orders are known by their number, e.g. "Order #1042".
     */
    public static function getRecordTitle(?Model $record): ?string
    {
        return $record === null ? null : "Order #{$record->getKey()}";
    }

    /**
     * The number of pending orders, or no badge when there are none.
     */
    public static function getNavigationBadge(): ?string
    {
        $pendingCount = Order::query()->where('status', OrderStatus::Pending)->count();

        return $pendingCount > 0 ? (string) $pendingCount : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Pending orders';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
