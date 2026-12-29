<?php

namespace App\Filament\Pages;

use App\Filament\Settings\SettingsSections;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Every setting on one page (M11), as sections that each save on their own, one to a tab (M13).
 * Administrators see them all, order operators only their own preferences, without tabs, and menu
 * managers do not see the page.
 *
 * It has a Settings group of its own, the last group, so it sits at the bottom of the sidebar:
 * Filament lists items without a group at the top.
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $title = 'Settings';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && app(SettingsSections::class)->visibleTo($user) !== [];
    }

    public function content(Schema $schema): Schema
    {
        /** @var User $user */
        $user = Filament::auth()->user();

        $sections = app(SettingsSections::class)->visibleTo($user);

        if (count($sections) === 1) {
            return $schema->components([Livewire::make(array_key_first($sections))]);
        }

        // Every tab stays on the page, so unsaved changes survive a look at another tab.
        return $schema->components([
            Tabs::make('Settings')
                ->tabs(collect($sections)
                    ->map(fn (string $heading, string $section): Tab => Tab::make($heading)->schema([Livewire::make($section)]))
                    ->values()
                    ->all())
                ->contained(false)
                ->persistTabInQueryString(),
        ]);
    }
}
