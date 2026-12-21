<?php

namespace Modules\Hotel;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Modules\Hotel\Models\HotelProfile;

class HotelPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'hotel';
    }

    public function register(Panel $panel): void
    {
        $panel
            // The hotel's name and logo instead of the application's, on the login page too. The name
            // also titles the browser tab. Filament shows the logo instead of the name when there is one.
            ->brandName(fn (): string => HotelProfile::current()->name)
            ->brandLogo(fn (): ?Htmlable => $this->brandLogo())
            ->brandLogoHeight('2.5rem');
    }

    public function boot(Panel $panel): void {}

    /**
     * The logo at the panel's logo height, narrowed so a wide logo still fits the sidebar.
     */
    private function brandLogo(): ?Htmlable
    {
        $profile = HotelProfile::current();
        $logoUrl = $profile->logoUrl(request());

        if ($logoUrl === null) {
            return null;
        }

        return new HtmlString(sprintf(
            '<img src="%s" alt="%s" style="height: 100%%; width: auto; max-width: 14rem; object-fit: contain">',
            e($logoUrl),
            e(__('filament-panels::layout.logo.alt', ['name' => $profile->name])),
        ));
    }
}
