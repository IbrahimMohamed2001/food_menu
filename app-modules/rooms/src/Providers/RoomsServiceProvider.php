<?php

namespace Modules\Rooms\Providers;

use Filament\Panel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Rooms\Livewire\PairingCodeStatus;
use Modules\Rooms\Models\Room;
use Modules\Rooms\Policies\RoomPolicy;
use Modules\Rooms\RoomsPlugin;

class RoomsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // In register(), not boot(): Filament builds the panels while its own provider boots, before this one.
        Panel::configureUsing(function (Panel $panel): void {
            if ($panel->getId() === 'admin') {
                $panel->plugin(RoomsPlugin::make());
            }
        });
    }

    public function boot(): void
    {
        Gate::policy(Room::class, RoomPolicy::class);

        // Registered by name, because Livewire only finds unregistered class components in app/Livewire.
        Livewire::addComponent(name: 'rooms.pairing-code-status', class: PairingCodeStatus::class);
    }
}
