<?php

namespace Modules\Ordering\Actions;

use App\Enums\AlertPreference;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationSender;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Support\LateOrders;

/**
 * Asks administrators and order operators, in the notification bell, whether a late order has
 * moved on (M12). Accounts that switched off order reminders are left out.
 *
 * Every open panel looks for late orders, so the order remembers the status it was last reminded
 * about: the first panel to find it notifies everyone, once for each status. A pending order gets
 * no second notification, because its new-order notification is already in the bell.
 */
final class RemindStaffOfLateOrder
{
    /**
     * Returns whether this call sent the reminder.
     */
    public function execute(Order $order, LateOrders $lateOrders): bool
    {
        if ($order->status === OrderStatus::Pending || $order->last_reminded_status === $order->status) {
            return false;
        }

        // A failure is reported instead of thrown, so the panel keeps checking for new orders. The
        // transaction undoes the claim with it, so the next check tries again.
        return rescue(fn (): bool => DB::transaction(function () use ($order, $lateOrders): bool {
            if (! $this->claim($order)) {
                return false;
            }

            $this->notifyStaff($order, $lateOrders);

            return true;
        }), false);
    }

    /**
     * Only one panel's update matches the row. It runs without Eloquent, because the tablet shows
     * updated_at and a reminder is no change to the order.
     */
    private function claim(Order $order): bool
    {
        return Order::query()
            ->whereKey($order->getKey())
            ->where('status', $order->status)
            ->where(fn ($query) => $query
                ->whereNull('last_reminded_status')
                ->orWhere('last_reminded_status', '!=', $order->status))
            ->toBase()
            ->update(['last_reminded_status' => $order->status->value]) === 1;
    }

    private function notifyStaff(Order $order, LateOrders $lateOrders): void
    {
        $recipients = User::query()->get()->filter(
            fn (User $user): bool => $user->canProcessOrders() && $user->prefers(AlertPreference::OrderReminders),
        );

        $duration = $this->formatMinutes((int) $order->inStatusSince()->diffInMinutes(now()));

        [$title, $question] = match ($order->status) {
            OrderStatus::Confirmed => ["was confirmed {$duration} ago", 'Has the kitchen started on it?'],
            OrderStatus::Preparing => [
                sprintf('has been preparing for %s (expected %d)', $duration, $lateOrders->expectedPreparationMinutes($order)),
                'Is it ready?',
            ],
            OrderStatus::Ready => ["has been ready for {$duration}", 'Has it gone out?'],
            OrderStatus::OutForDelivery => ["has been out for delivery for {$duration}", 'Was it delivered?'],
        };

        $notification = Notification::make()
            ->title("Order #{$order->id} {$title}")
            ->body("Room {$order->room->room_number} · {$question}")
            ->icon(Heroicon::OutlinedClock)
            ->iconColor('danger')
            ->actions([
                Action::make('view')
                    ->label('View order')
                    ->button()
                    // A relative link works whichever host name staff use to reach the panel.
                    ->url(OrderResource::getUrl('view', ['record' => $order], isAbsolute: false))
                    ->markAsRead(),
            ]);

        NotificationSender::sendNow($recipients, $notification->toDatabase());
    }

    /**
     * Such as "23 min", or "2 h 5 min" when nobody had the panel open for a while.
     */
    private function formatMinutes(int $minutes): string
    {
        return $minutes < 60
            ? "{$minutes} min"
            : sprintf('%d h %d min', intdiv($minutes, 60), $minutes % 60);
    }
}
