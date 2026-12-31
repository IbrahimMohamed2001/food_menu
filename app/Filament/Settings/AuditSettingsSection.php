<?php

namespace App\Filament\Settings;

use App\Models\AuditSetting;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Gate;

/**
 * How long the audit log keeps its entries (M15). The entries themselves are on the Audit log screen.
 */
class AuditSettingsSection extends SettingsSection
{
    public static function canView(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-settings');
    }

    public static function getSort(): int
    {
        return 35;
    }

    public static function getHeading(): string
    {
        return 'Audit log';
    }

    protected function getDescription(): string
    {
        return 'For the whole hotel. The audit log lists what staff changed, and when.';
    }

    protected function getFields(): array
    {
        return [
            TextInput::make('retention_months')
                ->label('Keep entries for')
                ->integer()
                ->required()
                ->minValue(1)
                ->maxValue(120)
                ->suffix('months')
                ->helperText('Older entries are deleted for good every night, so a shorter time also deletes entries that are already there.'),
        ];
    }

    protected function getCurrentValues(): array
    {
        return AuditSetting::current()->only(['retention_months']);
    }

    protected function saveValues(array $values): void
    {
        AuditSetting::current()->update($values);
    }
}
