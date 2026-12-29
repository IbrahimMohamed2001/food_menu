<?php

namespace Modules\Hotel\Filament\Settings;

use App\Filament\Settings\SettingsSection;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Modules\Hotel\Models\HotelProfile;

/**
 * The hotel's name and logo (M11), shown on the tablets and in the admin panel.
 */
class HotelProfileSection extends SettingsSection
{
    public static function canView(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-settings');
    }

    public static function getSort(): int
    {
        return 20;
    }

    public static function getHeading(): string
    {
        return 'Hotel profile';
    }

    protected function getDescription(): string
    {
        return 'For the whole hotel. The tablets and the admin panel show the name and the logo.';
    }

    protected function getFields(): array
    {
        return [
            TextInput::make('name')
                ->label('Hotel name')
                ->required()
                ->maxLength(100)
                ->helperText('The admin panel shows it while there is no logo.'),
            // No SVG: the panel and the tablets show the logo from this server, and an SVG file can carry scripts.
            FileUpload::make('logo')
                ->image()
                ->disk('public')
                ->directory('hotel')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(2048)
                ->helperText('The admin panel shows it instead of the name. PNG, JPEG or WebP, up to 2 MB. A wide logo on a transparent background fits best.'),
        ];
    }

    protected function getCurrentValues(): array
    {
        return HotelProfile::current()->only(['name', 'logo']);
    }

    protected function saveValues(array $values): void
    {
        HotelProfile::current()->update($values);
    }

    /**
     * The page is not reloaded, so the other sections keep their unsaved changes. The top bar
     * shows the new name and logo from the next page on.
     */
    protected function getSavedNotification(): Notification
    {
        return parent::getSavedNotification()
            ->body('The top bar shows the new name and logo on the next page you open.');
    }
}
