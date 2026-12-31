<?php

namespace Modules\Ordering\Providers;

use App\Filament\Settings\SettingsSections;
use App\Models\User;
use Filament\Panel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Menu\Contracts\ReportsCharges;
use Modules\Menu\Contracts\ReportsOrderingStatus;
use Modules\Ordering\Filament\Settings\ChargesSection;
use Modules\Ordering\Filament\Settings\KitchenHoursSection;
use Modules\Ordering\Filament\Settings\OrderRemindersSection;
use Modules\Ordering\Livewire\NewOrderAlert;
use Modules\Ordering\Models\Order;
use Modules\Ordering\OrderingPlugin;
use Modules\Ordering\Policies\OrderPolicy;
use Modules\Ordering\Support\DatabaseCharges;
use Modules\Ordering\Support\DatabaseOrderingStatus;

class OrderingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Replaces the menu module's fallbacks with the real Pause ordering switch, kitchen hours and charges.
        $this->app->bind(ReportsOrderingStatus::class, DatabaseOrderingStatus::class);
        $this->app->bind(ReportsCharges::class, DatabaseCharges::class);

        // In register(), not boot(): Filament builds the panels while its own provider boots, before this one.
        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->plugin(OrderingPlugin::make());
            }
        });
    }

    public function boot(): void
    {
        RateLimiter::for('orders', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::define('pause-ordering', fn (User $user): bool => $user->canProcessOrders());

        // Revenue on the dashboard, and the CSV export of orders (M15).
        Gate::define('view-reports', fn (User $user): bool => $user->isAdmin());

        // Registered by name, because Livewire only finds unregistered class components in app/Livewire.
        Livewire::addComponent(name: 'ordering.new-order-alert', class: NewOrderAlert::class);

        app(SettingsSections::class)->add(KitchenHoursSection::class);
        app(SettingsSections::class)->add(ChargesSection::class);
        app(SettingsSections::class)->add(OrderRemindersSection::class);
    }
}
