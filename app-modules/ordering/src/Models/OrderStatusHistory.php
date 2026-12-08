<?php

namespace Modules\Ordering\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Ordering\Enums\OrderStatus;

/**
 * One entry in an order's audit trail. Entries are never updated, so there is no updated_at.
 */
#[Fillable(['order_id', 'old_status', 'new_status', 'changed_by_user_id', 'note'])]
class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_status' => OrderStatus::class,
            'new_status' => OrderStatus::class,
        ];
    }

    /**
     * The order whose status changed.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The staff member who made the change (null for the entry created with the order).
     */
    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
