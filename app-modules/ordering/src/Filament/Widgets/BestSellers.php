<?php

namespace Modules\Ordering\Filament\Widgets;

use App\Support\Money;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Support\SalesReport;

/**
 * The items guests order most (M15), for administrators.
 */
class BestSellers extends TableWidget
{
    private const int DAYS = 30;

    private const int LIMIT = 5;

    protected static ?int $sort = 40;

    public static function canView(): bool
    {
        return Gate::allows('view-reports');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Best-selling items')
            ->description('In delivered orders, over the last 30 days. Sales are before charges.')
            ->records(fn (): array => (new SalesReport)->bestSellers(self::DAYS, self::LIMIT))
            ->columns([
                TextColumn::make('name')
                    ->label('Item')
                    ->wrap(),
                TextColumn::make('quantity')
                    ->label('Sold')
                    ->alignment(Alignment::End),
                TextColumn::make('sales')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignment(Alignment::End),
            ])
            ->paginated(false)
            ->emptyStateHeading('No delivered orders yet');
    }
}
