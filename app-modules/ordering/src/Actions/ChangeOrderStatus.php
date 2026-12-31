<?php

namespace Modules\Ordering\Actions;

use App\Enums\AuditArea;
use App\Models\User;
use App\Support\AuditLog;
use Illuminate\Support\Facades\DB;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Exceptions\InvalidStatusTransitionException;
use Modules\Ordering\Exceptions\StatusReasonRequiredException;
use Modules\Ordering\Models\Order;

/**
 * Moves an order to a new status on behalf of a staff member, and records the change in the order's
 * own history and in the audit log.
 *
 * The order row is locked and the transition re-checked inside the transaction,
 * so two staff members cannot apply conflicting changes at the same moment.
 * Authorizing the staff member is the caller's job.
 */
final class ChangeOrderStatus
{
    public function __construct(private readonly AuditLog $auditLog = new AuditLog) {}

    /**
     * @param  string|null  $reason  Required to reject or cancel; it is shown to the guest and kept in the history.
     *                               Other status changes carry no text, so a reason given for them is ignored.
     *
     * @throws StatusReasonRequiredException
     * @throws InvalidStatusTransitionException
     */
    public function execute(Order $order, OrderStatus $status, User $changedBy, ?string $reason = null): Order
    {
        $reason = $status->requiresReason() && filled($reason) ? trim($reason) : null;

        if ($status->requiresReason() && $reason === null) {
            throw new StatusReasonRequiredException($status);
        }

        return DB::transaction(function () use ($order, $status, $changedBy, $reason): Order {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $previousStatus = $lockedOrder->status;

            if (! $previousStatus->canTransitionTo($status)) {
                throw new InvalidStatusTransitionException($previousStatus, $status);
            }

            $lockedOrder->update([
                'status' => $status,
                'status_reason' => $reason,
            ]);

            $lockedOrder->statusHistories()->create([
                'old_status' => $previousStatus,
                'new_status' => $status,
                'changed_by_user_id' => $changedBy->id,
                'note' => $reason,
            ]);

            $this->auditLog->record(AuditArea::Orders, $reason === null
                ? "Changed order #{$lockedOrder->id} from {$previousStatus->getLabel()} to {$status->getLabel()}"
                : "{$status->getLabel()} order #{$lockedOrder->id}, telling the guest “{$reason}”", $changedBy);

            return $lockedOrder;
        });
    }
}
