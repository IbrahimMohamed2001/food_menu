<?php

namespace Modules\Menu\Providers;

use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Menu\Contracts\ReportsCharges;
use Modules\Menu\Contracts\ReportsOrderingStatus;
use Modules\Menu\MenuPlugin;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Menu\Policies\MenuCategoryPolicy;
use Modules\Menu\Policies\MenuItemPolicy;
use Modules\Menu\Support\AlwaysOpenOrderingStatus;
use Modules\Menu\Support\NoCharges;

class MenuServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The ordering module overrides these bindings with the real Pause ordering switch and charges.
        $this->app->bindIf(ReportsOrderingStatus::class, AlwaysOpenOrderingStatus::class);
        $this->app->bindIf(ReportsCharges::class, NoCharges::class);

        // In register(), not boot(): Filament builds the panels while its own provider boots, before this one.
        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->plugin(MenuPlugin::make());
            }
        });
    }

    public function boot(): void
    {
        Gate::policy(MenuCategory::class, MenuCategoryPolicy::class);
        Gate::policy(MenuItem::class, MenuItemPolicy::class);
    }
}
