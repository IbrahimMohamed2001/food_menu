<?php

namespace App\Filament\Settings;

use App\Models\BackupSetting;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\Gate;

/**
 * When the nightly backup runs, and when administrators are warned that the disk is filling up
 * (M11). The backups themselves are on the Backups page.
 */
class BackupSettingsSection extends SettingsSection
{
    public static function canView(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-settings');
    }

    public static function getSort(): int
    {
        return 30;
    }

    public static function getHeading(): string
    {
        return 'Backup settings';
    }

    protected function getDescription(): string
    {
        return 'For the whole hotel.';
    }

    protected function getFields(): array
    {
        $minimumFreeGigabytes = (int) config('backups.minimum_free_gigabytes');

        return [
            TimePicker::make('nightly_time')
                ->label('Nightly backup')
                ->seconds(false)
                // The time is kept as typed, on the hotel's clock, rather than converted to UTC.
                ->timezone(config('app.timezone'))
                ->required()
                ->helperText(sprintf(
                    'On the hotel\'s clock (%s). The next backup runs at the new time, without a restart. Administrators are warned when it failed, or had not run an hour later.',
                    config('app.display_timezone'),
                )),
            Grid::make(2)->schema([
                TextInput::make('disk_warning_percent')
                    ->label('Warn when the disk is this full')
                    ->integer()
                    ->required()
                    ->minValue(50)
                    ->maxValue(99)
                    ->suffix('%'),
                TextInput::make('disk_warning_free_gigabytes')
                    ->label('and has less free than')
                    ->integer()
                    ->required()
                    // Below the backups' own minimum, the warning would come only after backups had stopped.
                    ->minValue($minimumFreeGigabytes + 1)
                    ->maxValue(100_000)
                    ->suffix('GB')
                    ->helperText(sprintf('Both levels count, because a large disk that is mostly full can still hold many backups. A backup that would leave less than %d GB free is always skipped.', $minimumFreeGigabytes)),
            ]),
        ];
    }

    protected function getCurrentValues(): array
    {
        return BackupSetting::current()->only(['nightly_time', 'disk_warning_percent', 'disk_warning_free_gigabytes']);
    }

    protected function saveValues(array $values): void
    {
        BackupSetting::current()->update($values);
    }
}
