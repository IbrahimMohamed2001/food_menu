<?php

namespace Modules\Menu;

use Filament\Contracts\Plugin;
use Filament\Panel;

class MenuPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'menu';
    }

    public function register(Panel $panel): void
    {
        $panel->discoverResources(
            in: __DIR__ . '/Filament/Resources',
            for: 'Modules\\Menu\\Filament\\Resources',
        );
    }

    public function boot(Panel $panel): void {}
}
