<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What took a backup.
 */
enum BackupTrigger: string implements HasLabel
{
    case Nightly = 'nightly';
    case Update = 'update';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return match ($this) {
            self::Nightly => 'Nightly',
            self::Update => 'Before an update',
            self::Manual => 'Manual',
        };
    }
}
