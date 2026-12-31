<?php

namespace App\Providers;

use App\Filament\Settings\AuditSettingsSection;
use App\Filament\Settings\BackupSettingsSection;
use App\Filament\Settings\MyPreferencesSection;
use App\Filament\Settings\SettingsSections;
use App\Models\User;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Core and the modules add their sections to the Settings page (M11).
        $this->app->singleton(SettingsSections::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        FilamentTimezone::set(config('app.display_timezone'));

        // Backups hold all of the hotel's data, including staff accounts (M10).
        Gate::define('manage-backups', fn (User $user): bool => $user->isAdmin());

        // The hotel-wide sections of the Settings page, from core and from the modules (M11).
        Gate::define('manage-settings', fn (User $user): bool => $user->isAdmin());

        app(SettingsSections::class)->add(MyPreferencesSection::class);
        app(SettingsSections::class)->add(BackupSettingsSection::class);
        app(SettingsSections::class)->add(AuditSettingsSection::class);
    }
}
