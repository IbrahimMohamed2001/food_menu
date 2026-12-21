<?php

namespace Modules\Ordering\Listeners;

use App\Enums\AlertPreference;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationSender;
use Illuminate\Support\Str;
use Modules\Ordering\Events\OrderCancelledByGuest;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Models\Order;

/**
 * Tells administrators and order operators, in the notification bell, that a guest cancelled
 * their pending order, so the kitchen does not start on it. Accounts that switched off
 * guest-cancellation alerts are left out (M11).
 *
 * Like the new-order notification, it is written immediately rather than queued, and a failure
 * is reported instead of thrown, because the cancellation is already saved.
 */
class NotifyStaffOfGuestCancellation
{
    public function handle(OrderCancelledByGuest $event): void
    {
        // A savepoint when a transaction is already open, so a failed statement on PostgreSQL
        // does not leave the enclosing transaction unusable (see NotifyStaffOfNewOrder).
        rescue(fn () => DB::transaction(fn () => $this->notifyStaff($event->order)));
    }

    private function notifyStaff(Order $order): void
    {
        $order->loadMissing(['room', 'items']);

        $recipients = User::query()->get()->filter(
            fn (User $user): bool => $user->canProcessOrders() && $user->prefers(AlertPreference::GuestCancellations),
        );

        $itemCount = $order->items->sum('quantity');

        $notification = Notification::make()
            ->title("Order #{$order->id} cancelled by the guest")
            ->body(sprintf(
                'Room %s · %d %s · %s',
                $order->room->room_number,
                $itemCount,
                Str::plural('item', $itemCount),
                Money::format($order->total, $order->currency),
            ))
            ->icon(Heroicon::OutlinedXCircle)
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
}
