<?php

namespace Modules\Hotel\Providers;

use App\Filament\Settings\SettingsSections;
use Filament\Panel;
use Illuminate\Support\ServiceProvider;
use Modules\Hotel\Filament\Settings\HotelProfileSection;
use Modules\Hotel\HotelPlugin;

class HotelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // In register(), not boot(): Filament builds the panels while its own provider boots, before this one.
        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->plugin(HotelPlugin::make());
            }
        });
    }

    public function boot(): void
    {
        app(SettingsSections::class)->add(HotelProfileSection::class);
    }
}
