<?php

namespace Modules\Ordering\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Menu\Contracts\ReportsOrderingStatus;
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
    }
}
