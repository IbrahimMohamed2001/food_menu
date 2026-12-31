<?php

namespace Modules\Ordering\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Support\SalesReport;

/**
 * How many orders are in each status now, and how many were delivered today (M15), for everyone
 * who handles orders. Each figure opens its orders, and refreshes as often as the Orders list.
 */
class OrdersNow extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $pollingInterval = '10s';

    protected ?string $heading = 'Orders now';

    public static function canView(): bool
    {
        return Gate::allows('viewAny', Order::class);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $report = new SalesReport;

        $stats = [];

        foreach ($report->activeOrdersByStatus() as $status => $count) {
            $status = OrderStatus::from($status);

            $stats[] = Stat::make($status->getLabel(), $count)
                ->url(OrderResource::getUrl('index', ['tab' => $status === OrderStatus::Pending ? 'pending' : 'active']));
        }

        $stats[] = Stat::make('Delivered today', $report->deliveredToday())
            ->url(OrderResource::getUrl('index', ['tab' => 'delivered']));

        return $stats;
    }
}
