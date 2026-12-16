<?php

namespace Modules\Ordering\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed, self::Preparing => 'info',
            self::Ready, self::OutForDelivery => 'primary',
            self::Delivered => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'gray',
        };
    }

    /**
     * The statuses of orders staff still have to handle: every status that is not final.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $status): bool => ! $status->isFinal(),
        ));
    }

    /**
     * Delivered, rejected and cancelled orders are finished: their status never changes again.
     */
    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /**
     * The status that usually comes next, in the order the kitchen works. The Orders list offers it
     * as a one-click button on each row. Final statuses have none.
     */
    public function nextStep(): ?self
    {
        return match ($this) {
            self::Pending => self::Confirmed,
            self::Confirmed => self::Preparing,
            self::Preparing => self::Ready,
            self::Ready => self::OutForDelivery,
            self::OutForDelivery => self::Delivered,
            self::Delivered, self::Rejected, self::Cancelled => null,
        };
    }

    /**
     * The statuses staff may move an order to from this one.
     *
     * Confirmation is always explicit; after that, staff may skip intermediate steps.
     * Reject is only possible while pending, and cancel from any non-terminal status.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Rejected, self::Cancelled],
            self::Confirmed => [self::Preparing, self::Ready, self::OutForDelivery, self::Delivered, self::Cancelled],
            self::Preparing => [self::Ready, self::OutForDelivery, self::Delivered, self::Cancelled],
            self::Ready => [self::OutForDelivery, self::Delivered, self::Cancelled],
            self::OutForDelivery => [self::Delivered, self::Cancelled],
            self::Delivered, self::Rejected, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Rejecting or cancelling an order requires a reason, which is shown to the guest.
     */
    public function requiresReason(): bool
    {
        return in_array($this, [self::Rejected, self::Cancelled], true);
    }
}
