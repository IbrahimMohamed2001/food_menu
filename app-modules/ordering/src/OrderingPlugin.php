<?php

namespace Modules\Ordering;

use Filament\Contracts\Plugin;
use Filament\Panel;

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
    }

    public function boot(Panel $panel): void {}
}
