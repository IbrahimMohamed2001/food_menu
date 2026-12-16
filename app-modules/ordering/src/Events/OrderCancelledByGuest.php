<?php

namespace Modules\Ordering\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Ordering\Models\Order;

/**
 * A guest cancelled their pending order from the room's tablet. Dispatched only after the
 * cancellation's transaction commits, so listeners always see the cancelled order.
 */
class OrderCancelledByGuest implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Order $order) {}
}
