<?php

namespace App\Filament\Pages;

use App\Filament\Settings\SettingsSections;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Every setting on one page (M11), as sections that each save on their own. Administrators see
 * them all, order operators only their own preferences, and menu managers do not see the page.
 *
 * It is the last item of the Hotel group, the last group, so it sits at the bottom of the
 * sidebar: Filament lists items without a group at the top.
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?int $navigationSort = 90;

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

        return $schema->components(array_map(
            fn (string $section): Livewire => Livewire::make($section),
            app(SettingsSections::class)->visibleTo($user),
        ));
    }
}
