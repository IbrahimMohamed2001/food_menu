<?php

namespace Modules\Ordering\Providers;

use App\Models\User;
use Filament\Panel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Menu\Contracts\ReportsOrderingStatus;
use Modules\Ordering\Models\Order;
use Modules\Ordering\OrderingPlugin;
use Modules\Ordering\Policies\OrderPolicy;
use Modules\Ordering\Support\DatabaseOrderingStatus;

class OrderingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Replaces the menu module's always-open fallback with the real Pause ordering switch.
        $this->app->bind(ReportsOrderingStatus::class, DatabaseOrderingStatus::class);
    }

    public function boot(): void
    {
        RateLimiter::for('orders', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::define('pause-ordering', fn (User $user): bool => $user->canProcessOrders());

        Panel::configureUsing(function (Panel $panel) {
            if ($panel->getId() === 'admin') {
                $panel->plugin(OrderingPlugin::make());
            }
        });
    }
}
