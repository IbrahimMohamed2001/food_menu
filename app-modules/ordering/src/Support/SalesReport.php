<?php

namespace Modules\Ordering\Support;

use App\Support\HotelDay;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\JoinClause;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Ordering\Models\OrderStatusHistory;
use stdClass;

/**
 * The dashboard's figures (M15).
 *
 * Revenue is the full total of delivered orders, charges and tax included, on the day they were
 * placed, so it matches a CSV export of the delivered orders for the same dates. Orders in another
 * currency, from before APP_CURRENCY changed, are left out of amounts, because they cannot be added up.
 *
 * Times are converted and averaged in PHP, because SQLite and PostgreSQL do it differently.
 */
final class SalesReport
{
    public function summaryOfLastDays(int $days): SalesSummary
    {
        $since = HotelDay::startOfLastDays($days);

        $delivered = Order::query()
            ->where('status', OrderStatus::Delivered)
            ->where('created_at', '>=', $since);

        return new SalesSummary(
            orders: Order::query()->where('created_at', '>=', $since)->count(),
            deliveredOrders: (clone $delivered)->count(),
            revenue: (int) (clone $delivered)->where('currency', Money::currency())->sum('total'),
            averageDeliveryMinutes: $this->averageDeliveryMinutes($since),
        );
    }

    /**
     * How many orders are in each status staff still work on, in the order of the workflow.
     *
     * @return array<string, int> keyed by OrderStatus value, zeros included
     */
    public function activeOrdersByStatus(): array
    {
        $counts = Order::query()
            ->whereIn('status', OrderStatus::active())
            ->toBase()
            ->selectRaw('status, count(*) as orders')
            ->groupBy('status')
            ->pluck('orders', 'status');

        return collect(OrderStatus::active())
            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => (int) $counts->get($status->value, 0)])
            ->all();
    }

    /**
     * Orders that reached the guest today, including any placed just before midnight.
     */
    public function deliveredToday(): int
    {
        return OrderStatusHistory::query()
            ->where('new_status', OrderStatus::Delivered)
            ->where('created_at', '>=', HotelDay::startOfLastDays(1))
            ->count();
    }

    /**
     * How many orders were placed in each hour of the day, on the hotel's clock.
     *
     * @return array<int, int> keyed by hour, 0 to 23
     */
    public function ordersByHour(int $days): array
    {
        $ordersByHour = array_fill(0, 24, 0);

        Order::query()
            ->where('created_at', '>=', HotelDay::startOfLastDays($days))
            ->toBase()
            ->pluck('created_at')
            ->each(function (string $placedAt) use (&$ordersByHour): void {
                $ordersByHour[CarbonImmutable::parse($placedAt, 'UTC')->setTimezone(config('app.display_timezone'))->hour]++;
            });

        return $ordersByHour;
    }

    /**
     * The items sold most in delivered orders, by the name they were sold under.
     *
     * @return list<array{name: string, quantity: int, sales: int}> sales in minor units, before charges
     */
    public function bestSellers(int $days, int $limit): array
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::Delivered)
            ->where('orders.currency', Money::currency())
            ->where('orders.created_at', '>=', HotelDay::startOfLastDays($days))
            ->toBase()
            ->selectRaw('order_items.name_snapshot as name, sum(order_items.quantity) as quantity, sum(order_items.line_total) as sales')
            ->groupBy('order_items.name_snapshot')
            ->orderByDesc('quantity')
            ->orderByDesc('sales')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (stdClass $row): array => ['name' => $row->name, 'quantity' => (int) $row->quantity, 'sales' => (int) $row->sales])
            ->all();
    }

    private function averageDeliveryMinutes(CarbonImmutable $since): ?int
    {
        $averageSeconds = Order::query()
            ->join('order_status_histories', fn (JoinClause $join) => $join
                ->on('order_status_histories.order_id', '=', 'orders.id')
                ->where('order_status_histories.new_status', OrderStatus::Delivered->value))
            ->where('orders.created_at', '>=', $since)
            ->toBase()
            ->get(['orders.created_at as placed_at', 'order_status_histories.created_at as delivered_at'])
            ->avg(fn (stdClass $row): float => CarbonImmutable::parse($row->placed_at)->diffInSeconds(CarbonImmutable::parse($row->delivered_at)));

        return $averageSeconds === null ? null : (int) round($averageSeconds / 60);
    }
}
