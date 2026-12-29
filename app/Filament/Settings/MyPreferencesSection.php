<?php

namespace App\Filament\Settings;

use App\Enums\AlertPreference;
use App\Models\User;
use Filament\Forms\Components\Toggle;

/**
 * The signed-in account's own alerts (M11), for administrators and order operators, the staff
 * who get alerts. Every alert is on until the account switches it off.
 */
class MyPreferencesSection extends SettingsSection
{
    public static function canView(User $user): bool
    {
        return $user->canProcessOrders();
    }

    public static function getSort(): int
    {
        return 10;
    }

    public static function getHeading(): string
    {
        return 'My preferences';
    }

    protected function getDescription(): string
    {
        return 'Only for your account, wherever it signs in.';
    }

    protected function getFields(): array
    {
        return array_map(
            fn (AlertPreference $preference): Toggle => Toggle::make($preference->value)
                ->label($preference->getLabel())
                ->helperText($preference->getDescription()),
            AlertPreference::cases(),
        );
    }

    protected function getCurrentValues(): array
    {
        $user = $this->getUser();

        return collect(AlertPreference::cases())
            ->mapWithKeys(fn (AlertPreference $preference): array => [$preference->value => $user->prefers($preference)])
            ->all();
    }

    protected function saveValues(array $values): void
    {
        $user = $this->getUser();

        $user->choosePreferences($values);
        $user->save();
    }
}
