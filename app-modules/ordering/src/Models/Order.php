<?php

namespace Modules\Ordering\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Ordering\Database\Factories\OrderFactory;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

/**
 * A guest order. The integer id is the order number staff and guests see (#1042);
 * the API identifies orders only by their ULID public_id.
 */
#[Fillable([
    'room_id', 'device_id', 'status', 'status_reason', 'currency',
    'subtotal', 'tax_amount', 'service_charge', 'delivery_fee', 'total', 'notes',
    'service_charge_rate', 'tax_rate', 'prices_include_tax',
    'expected_preparation_minutes',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUlids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'integer',
            'tax_amount' => 'integer',
            'service_charge' => 'integer',
            'delivery_fee' => 'integer',
            'total' => 'integer',
            'service_charge_rate' => 'integer',
            'tax_rate' => 'integer',
            'prices_include_tax' => 'boolean',
            'expected_preparation_minutes' => 'integer',
            'last_reminded_status' => OrderStatus::class,
        ];
    }

    /**
     * Only public_id receives a ULID; id stays an auto-incrementing integer.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /**
     * The room the order is delivered to.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * The tablet that placed the order (null once the device row is deleted).
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * The ordered lines, in the order the guest added them.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * Every status change, oldest first.
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /**
     * The change that brought the order to its current status.
     */
    public function latestStatusHistory(): HasOne
    {
        return $this->hasOne(OrderStatusHistory::class)->latestOfMany();
    }

    /**
     * The change that marked the order delivered, if it was.
     */
    public function deliveredStatusHistory(): HasOne
    {
        return $this->hasOne(OrderStatusHistory::class)->where('new_status', OrderStatus::Delivered);
    }

    /**
     * When the order reached its current status.
     */
    public function inStatusSince(): CarbonImmutable
    {
        return ($this->latestStatusHistory?->created_at ?? $this->created_at)->toImmutable();
    }

    /**
     * Orders a room's tablet may see: that room's orders from the last 24 hours.
     */
    #[Scope]
    protected function visibleToRoom(Builder $query, Room $room): void
    {
        $query->whereBelongsTo($room)->where('created_at', '>=', now()->subDay());
    }
}
