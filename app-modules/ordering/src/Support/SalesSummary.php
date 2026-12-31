<?php

namespace Modules\Ordering\Support;

/**
 * The orders placed in a period, for the dashboard (M15).
 */
final readonly class SalesSummary
{
    /**
     * @param  int  $orders  every order placed, whatever became of it
     * @param  int  $deliveredOrders  the ones delivered so far
     * @param  int  $revenue  the totals of the delivered ones, in minor units
     * @param  int|null  $averageDeliveryMinutes  from order to delivery, or null when none was delivered
     */
    public function __construct(
        public int $orders,
        public int $deliveredOrders,
        public int $revenue,
        public ?int $averageDeliveryMinutes,
    ) {}
}
