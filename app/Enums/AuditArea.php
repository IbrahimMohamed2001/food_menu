<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The part of the system an audit entry is about (M15), to filter the audit log by.
 */
enum AuditArea: string implements HasLabel
{
    case Orders = 'orders';
    case Menu = 'menu';
    case Ordering = 'ordering';
    case Rooms = 'rooms';
    case Staff = 'staff';
    case Backups = 'backups';
    case Settings = 'settings';

    public function getLabel(): string
    {
        return match ($this) {
            self::Orders => 'Orders',
            self::Menu => 'Menu',
            self::Ordering => 'Pause ordering',
            self::Rooms => 'Rooms and tablets',
            self::Staff => 'Staff',
            self::Backups => 'Backups',
            self::Settings => 'Settings',
        };
    }
}
