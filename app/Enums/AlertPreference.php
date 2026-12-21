<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * How the admin panel alerts a staff account that handles orders (M11).
 *
 * Every alert is on until the account switches it off under My preferences on the Settings page.
 * The value is the preference's key in `users.preferences`, which keeps only the alerts switched off.
 */
enum AlertPreference: string implements HasDescription, HasLabel
{
    case Sound = 'sound';
    case NewOrders = 'new_orders';
    case GuestCancellations = 'guest_cancellations';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sound => 'Sound',
            self::NewOrders => 'New orders',
            self::GuestCancellations => 'Guest cancellations',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Sound => 'A chime for each new order, while the panel is open.',
            self::NewOrders => 'A notification in the bell, and the chime, for each new order.',
            self::GuestCancellations => 'A notification in the bell when a guest cancels a pending order.',
        };
    }
}
