<?php

namespace Modules\Ordering\Livewire;

use App\Enums\AlertPreference;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Modules\Ordering\Actions\RemindStaffOfLateOrder;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Support\LateOrders;

/**
 * Plays a short sound in the admin panel when a new order arrives, or when an order has stayed too
 * long in one status (M12), on whatever page staff have open.
 *
 * It sits in the top bar of every page for administrators and order operators, and checks for new
 * orders every 10 seconds, even while the tab is in the background. The last order it chimed for is
 * kept in the staff member's session, so an order that arrives while they move to another page still
 * chimes, and two open tabs chime only once.
 *
 * The same check finds the late orders, so reminders need no process of their own. The time of the
 * session's last check decides whether a reminder sounded already, across pages and tabs.
 *
 * Accounts hear only the alerts they left on, and see no Enable sound button when nothing would
 * chime (M11). The component still follows the orders for them, so switching the sound back on
 * does not chime for what happened meanwhile, and the poll checks the preferences again, so a
 * change on the Settings page silences an open tab at once.
 */
class NewOrderAlert extends Component
{
    private const LAST_ALERTED_ORDER_SESSION_KEY = 'ordering.new_order_alert.last_order_id';

    private const LAST_REMINDER_CHECK_SESSION_KEY = 'ordering.new_order_alert.last_reminder_check';

    public function mount(): void
    {
        $this->authorize('viewAny', Order::class);

        // Orders that were there before staff opened the panel are not new to them.
        if (! session()->has(self::LAST_ALERTED_ORDER_SESSION_KEY)) {
            session()->put(self::LAST_ALERTED_ORDER_SESSION_KEY, $this->latestOrderId());
        }

        if (! session()->has(self::LAST_REMINDER_CHECK_SESSION_KEY)) {
            session()->put(self::LAST_REMINDER_CHECK_SESSION_KEY, now()->getTimestamp());
        }
    }

    /**
     * Called by the poll. Reminds staff of late orders, and tells the browser to play the sound, once,
     * when an order arrived or a reminder came due since the last check.
     * Nothing on screen changes, so the component is not rendered again.
     */
    #[Renderless]
    public function checkForNewOrders(RemindStaffOfLateOrder $remindStaffOfLateOrder): void
    {
        $this->authorize('viewAny', Order::class);

        $hasNewOrder = $this->hasNewOrder();
        $hasReminder = $this->hasReminder($remindStaffOfLateOrder);

        if ($hasNewOrder && $this->hears(AlertPreference::NewOrders)) {
            $this->dispatch('new-order-arrived');
        } elseif ($hasReminder && $this->hears(AlertPreference::OrderReminders)) {
            $this->dispatch('order-reminder-due');
        }
    }

    public function render(): View
    {
        return view('ordering::livewire.new-order-alert', [
            'hearsSound' => $this->hears(AlertPreference::NewOrders) || $this->hears(AlertPreference::OrderReminders),
        ]);
    }

    /**
     * Determine whether an order arrived since the session's last chime.
     */
    private function hasNewOrder(): bool
    {
        $latestOrderId = $this->latestOrderId();

        if ($latestOrderId <= session(self::LAST_ALERTED_ORDER_SESSION_KEY, $latestOrderId)) {
            return false;
        }

        session()->put(self::LAST_ALERTED_ORDER_SESSION_KEY, $latestOrderId);

        return true;
    }

    /**
     * Notify staff of orders that became late, and determine whether any reminder sounds now.
     */
    private function hasReminder(RemindStaffOfLateOrder $remindStaffOfLateOrder): bool
    {
        $checkedAt = now()->toImmutable();
        $lastCheckedAt = CarbonImmutable::createFromTimestamp(
            session(self::LAST_REMINDER_CHECK_SESSION_KEY, $checkedAt->getTimestamp()),
        );

        session()->put(self::LAST_REMINDER_CHECK_SESSION_KEY, $checkedAt->getTimestamp());

        $lateOrders = new LateOrders;
        $hasReminder = false;

        foreach ($lateOrders->get() as $order) {
            $wasReminded = $remindStaffOfLateOrder->execute($order, $lateOrders);

            if ($wasReminded || $lateOrders->remindsBetween($order, $lastCheckedAt, $checkedAt)) {
                $hasReminder = true;
            }
        }

        return $hasReminder;
    }

    /**
     * Determine whether the account hears the chime for this alert: it wants both the alert and sound.
     */
    private function hears(AlertPreference $alert): bool
    {
        /** @var User $user */
        $user = auth()->user();

        return $user->prefers($alert) && $user->prefers(AlertPreference::Sound);
    }

    private function latestOrderId(): int
    {
        return (int) Order::query()->max('id');
    }
}
