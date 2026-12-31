<?php

namespace Modules\Ordering;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Models\Order;

class OrderingPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'ordering';
    }

    public function register(Panel $panel): void
    {
        $panel->discoverResources(
            in: __DIR__.'/Filament/Resources',
            for: 'Modules\\Ordering\\Filament\\Resources',
        );

        // The dashboard's widgets (M15).
        $panel->discoverWidgets(
            in: __DIR__.'/Filament/Widgets',
            for: 'Modules\\Ordering\\Filament\\Widgets',
        );

        // The sound for new orders and reminders, next to the notification bell on every page, for staff who handle orders.
        $panel->renderHook(
            PanelsRenderHook::USER_MENU_BEFORE,
            fn (): string => Gate::allows('viewAny', Order::class)
                ? Blade::render("@livewire('ordering.new-order-alert')")
                : '',
        );
    }

    public function boot(Panel $panel): void {}
}
