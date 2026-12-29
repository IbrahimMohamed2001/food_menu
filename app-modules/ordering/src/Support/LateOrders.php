<?php

namespace Modules\Ordering\Support;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;

/**
 * Decides which orders have stayed in one status longer than they should (M12), for the reminders
 * and the Late badge. Reads the settings row once per instance.
 */
final class LateOrders
{
    private ?FoodOrderingSetting $settings = null;

    /**
     * Every order that is late now, with its room.
     *
     * @return Collection<int, Order>
     */
    public function get(): Collection
    {
        // Only a handful of orders are active at a time, so the times are compared in PHP, where
        // lateFrom() is the single place that decides them.
        return Order::query()
            ->whereIn('status', OrderStatus::active())
            ->with(['room', 'latestStatusHistory'])
            ->oldest('id')
            ->get()
            ->filter(fn (Order $order): bool => $this->isLate($order))
            ->values();
    }

    public function isLate(Order $order): bool
    {
        return $this->lateFrom($order)?->lessThanOrEqualTo(now()) ?? false;
    }

    /**
     * The moment the order becomes late in its current status, or null when it is finished.
     */
    public function lateFrom(Order $order): ?CarbonInterface
    {
        $minutes = match ($order->status) {
            OrderStatus::Pending => $this->settings()->reminder_repeat_minutes,
            OrderStatus::Confirmed => $this->settings()->confirmed_reminder_minutes,
            OrderStatus::Preparing => $this->expectedPreparationMinutes($order) + $this->settings()->preparation_grace_minutes,
            OrderStatus::Ready => $this->settings()->ready_reminder_minutes,
            OrderStatus::OutForDelivery => $this->settings()->out_for_delivery_reminder_minutes,
            OrderStatus::Delivered, OrderStatus::Rejected, OrderStatus::Cancelled => null,
        };

        return $minutes === null ? null : $order->inStatusSince()->addMinutes($minutes);
    }

    /**
     * Determine whether the order's reminder sounds after the first moment and no later than the
     * second. It sounds when the order becomes late, and again at every repeat until its status changes.
     */
    public function remindsBetween(Order $order, CarbonInterface $after, CarbonInterface $until): bool
    {
        $lateFrom = $this->lateFrom($order)?->getTimestamp();

        if ($lateFrom === null || $lateFrom > $until->getTimestamp()) {
            return false;
        }

        $repeatSeconds = $this->settings()->reminder_repeat_minutes * 60;
        $repeats = intdiv($until->getTimestamp() - $lateFrom, $repeatSeconds);

        return $lateFrom + $repeats * $repeatSeconds > $after->getTimestamp();
    }

    /**
     * Orders placed before M12 have no expected time of their own.
     */
    public function expectedPreparationMinutes(Order $order): int
    {
        return $order->expected_preparation_minutes ?? $this->settings()->default_preparation_minutes;
    }

    private function settings(): FoodOrderingSetting
    {
        return $this->settings ??= FoodOrderingSetting::current();
    }
}
