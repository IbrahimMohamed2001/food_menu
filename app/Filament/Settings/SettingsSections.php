<?php

namespace App\Filament\Settings;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * The sections of the Settings page (M11). Core and each module add theirs from a service
 * provider, so the page never changes when a module brings a setting.
 */
final class SettingsSections
{
    /**
     * @var list<class-string<SettingsSection>>
     */
    private array $sections = [];

    /**
     * @param  class-string<SettingsSection>  $section
     */
    public function add(string $section): void
    {
        $this->sections[] = $section;

        // Registered by name, because Livewire only finds unregistered class components in app/Livewire.
        Livewire::addComponent(name: self::livewireName($section), class: $section);
    }

    /**
     * The Livewire names of the sections the account may use, in their order on the page.
     *
     * @return list<string>
     */
    public function visibleTo(User $user): array
    {
        return collect($this->sections)
            ->filter(fn (string $section): bool => $section::canView($user))
            ->sortBy(fn (string $section): int => $section::getSort())
            ->map(fn (string $section): string => self::livewireName($section))
            ->values()
            ->all();
    }

    /**
     * Such as `modules.hotel.filament.settings.hotel-profile-section`.
     *
     * @param  class-string<SettingsSection>  $section
     */
    private static function livewireName(string $section): string
    {
        return collect(explode('\\', $section))
            ->map(fn (string $part): string => Str::kebab($part))
            ->implode('.');
    }
}
