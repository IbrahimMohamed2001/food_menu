<?php

namespace Modules\Ordering\Filament\Widgets;

use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Support\SalesReport;

/**
 * Orders, revenue and delivery times of today and the last 7 days (M15), for administrators.
 *
 * No widget description: Filament does not wrap it here, so a long one makes the cards wider than a phone.
 */
class SalesOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 20;

    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Sales';

    public static function canView(): bool
    {
        return Gate::allows('view-reports');
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        return [
            ...$this->statsOfLastDays(1, 'today'),
            ...$this->statsOfLastDays(7, 'in the last 7 days'),
        ];
    }

    /**
     * @return array<Stat>
     */
    private function statsOfLastDays(int $days, string $period): array
    {
        $summary = (new SalesReport)->summaryOfLastDays($days);

        return [
            Stat::make("Orders {$period}", $summary->orders)
                ->description("{$summary->deliveredOrders} of them delivered"),
            Stat::make("Revenue {$period}", Money::format($summary->revenue))
                ->description('Delivered orders, with charges and tax'),
            Stat::make("Average delivery time {$period}", $summary->averageDeliveryMinutes === null ? '—' : "{$summary->averageDeliveryMinutes} min")
                ->description('From order to delivery'),
        ];
    }
}
