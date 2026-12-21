<?php

namespace Modules\Ordering\Livewire;

use App\Enums\AlertPreference;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Modules\Ordering\Models\Order;

/**
 * Plays a short sound in the admin panel when a new order arrives, on whatever page staff have open.
 *
 * It sits in the top bar of every page for administrators and order operators, and checks for new
 * orders every 10 seconds, even while the tab is in the background. The last order it chimed for is
 * kept in the staff member's session, so an order that arrives while they move to another page still
 * chimes, and two open tabs chime only once.
 *
 * Accounts that switched off the sound or new-order alerts hear nothing and see no Enable sound
 * button (M11). The component still follows the orders for them, so switching the sound back on
 * does not chime for orders that arrived meanwhile, and the poll checks the preferences again, so a
 * change on the profile page silences an open tab at once.
 */
class NewOrderAlert extends Component
{
    private const LAST_ALERTED_ORDER_SESSION_KEY = 'ordering.new_order_alert.last_order_id';

    public function mount(): void
    {
        $this->authorize('viewAny', Order::class);

        // Orders that were there before staff opened the panel are not new to them.
        if (! session()->has(self::LAST_ALERTED_ORDER_SESSION_KEY)) {
            session()->put(self::LAST_ALERTED_ORDER_SESSION_KEY, $this->latestOrderId());
        }
    }

    /**
     * Called by the poll. Tells the browser to play the sound when an order arrived since the last chime.
     * Nothing on screen changes, so the component is not rendered again.
     */
    #[Renderless]
    public function checkForNewOrders(): void
    {
        $this->authorize('viewAny', Order::class);

        $latestOrderId = $this->latestOrderId();

        if ($latestOrderId > session(self::LAST_ALERTED_ORDER_SESSION_KEY, $latestOrderId)) {
            session()->put(self::LAST_ALERTED_ORDER_SESSION_KEY, $latestOrderId);

            if ($this->chimes()) {
                $this->dispatch('new-order-arrived');
            }
        }
    }

    public function render(): View
    {
        return view('ordering::livewire.new-order-alert', [
            'chimes' => $this->chimes(),
        ]);
    }

    /**
     * Determine whether the account hears the chime: it wants both new-order alerts and sound.
     */
    private function chimes(): bool
    {
        /** @var User $user */
        $user = auth()->user();

        return $user->prefers(AlertPreference::NewOrders) && $user->prefers(AlertPreference::Sound);
    }

    private function latestOrderId(): int
    {
        return (int) Order::query()->max('id');
    }
}
