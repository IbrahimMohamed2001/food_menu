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
use Modules\Ordering\Events\OrderPlaced;
use Modules\Ordering\Filament\Resources\Orders\OrderResource;
use Modules\Ordering\Models\Order;

/**
 * Puts every new order in the notification bell of administrators and order operators, except the
 * accounts that switched off new-order alerts (M11).
 *
 * Notifications are written immediately rather than queued, so they arrive even when
 * no queue worker is running.
 */
class NotifyStaffOfNewOrder
{
    public function handle(OrderPlaced $event): void
    {
        // The order is already saved. Reporting a failure here, instead of throwing it,
        // keeps the tablet from showing an error and the guest from ordering twice.
        // The transaction is a savepoint when one is already open: PostgreSQL refuses every
        // later query in a transaction after a failed statement, so a failure is rolled back
        // to the savepoint and any enclosing transaction stays usable.
        rescue(fn () => DB::transaction(fn () => $this->notifyStaff($event->order)));
    }

    private function notifyStaff(Order $order): void
    {
        $order->loadMissing(['room', 'items']);

        // A hotel has only a handful of staff accounts. Filtering in PHP keeps
        // canProcessOrders() the single place that decides who handles orders, and
        // prefers() the one that applies the hotel's defaults to each account.
        $recipients = User::query()->get()->filter(
            fn (User $user): bool => $user->canProcessOrders() && $user->prefers(AlertPreference::NewOrders),
        );

        $itemCount = $order->items->sum('quantity');

        $notification = Notification::make()
            ->title("New order #{$order->id}")
            ->body(sprintf(
                'Room %s · %d %s · %s',
                $order->room->room_number,
                $itemCount,
                Str::plural('item', $itemCount),
                Money::format($order->total, $order->currency),
            ))
            ->icon(Heroicon::OutlinedShoppingBag)
            ->iconColor('warning')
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
