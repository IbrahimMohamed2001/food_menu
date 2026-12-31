<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * The first page after signing in (M15). The modules' plugins add the widgets, and each widget
 * decides who sees it. An account with none, such as a menu manager's, goes to the first page of
 * its menu instead of an empty one.
 */
class Dashboard extends BaseDashboard
{
    public function mount(): void
    {
        if (! self::hasVisibleWidgets()) {
            $this->redirect(Filament::getCurrentOrDefaultPanel()->getRedirectUrl());
        }
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::hasVisibleWidgets();
    }

    private static function hasVisibleWidgets(): bool
    {
        return collect(Filament::getWidgets())->contains(fn (string $widget): bool => $widget::canView());
    }
}
