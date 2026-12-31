<?php

namespace Modules\Ordering\Actions;

use App\Enums\AuditArea;
use App\Support\AuditLog;
use Illuminate\Support\Facades\DB;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Events\OrderCancelledByGuest;
use Modules\Ordering\Exceptions\OrderNotCancellableException;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;

/**
 * Cancels an order on behalf of the guest, from the room's tablet, while it is still pending.
 *
 * The order row is locked and its status re-checked inside the transaction, so a guest cancelling
 * and staff confirming at the same moment cannot both succeed. The guest gives no reason, and the
 * history and the audit log name the tablet instead of a staff member. Checking that the order belongs to the
 * tablet's room is the caller's job.
 */
final class CancelOrderFromTablet
{
    public function __construct(private readonly AuditLog $auditLog = new AuditLog) {}

    /**
     * @throws OrderNotCancellableException
     */
    public function execute(Order $order, Device $device): Order
    {
        return DB::transaction(function () use ($order, $device): Order {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== OrderStatus::Pending) {
                throw new OrderNotCancellableException;
            }

            $lockedOrder->update([
                'status' => OrderStatus::Cancelled,
                'status_reason' => null,
            ]);

            $lockedOrder->statusHistories()->create([
                'old_status' => OrderStatus::Pending,
                'new_status' => OrderStatus::Cancelled,
                'changed_by_device_id' => $device->id,
            ]);

            $this->auditLog->record(AuditArea::Orders, "Cancelled order #{$lockedOrder->id}", by: "Tablet of room {$device->room->room_number}");

            OrderCancelledByGuest::dispatch($lockedOrder);

            return $lockedOrder;
        });
    }
}
