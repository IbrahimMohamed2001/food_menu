<?php

use App\Filament\Pages\Settings;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('lets only administrators change the hotel-wide settings', function (string $role, bool $allowed) {
    $user = User::factory()->{$role}()->create();

    expect(Gate::forUser($user)->allows('manage-settings'))->toBe($allowed);
})->with([
    'administrator' => ['admin', true],
    'menu manager' => ['menuManager', false],
    'order operator' => ['orderOperator', false],
]);

it('shows administrators their preferences, the hotel profile, the order reminders and the backup settings, in that order', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(Settings::getUrl())
        ->assertOk()
        ->assertSeeLivewire('app.filament.settings.my-preferences-section')
        ->assertSeeLivewire('modules.hotel.filament.settings.hotel-profile-section')
        ->assertSeeLivewire('modules.ordering.filament.settings.order-reminders-section')
        ->assertSeeLivewire('app.filament.settings.backup-settings-section')
        ->assertSeeTextInOrder(['My preferences', 'Only for your account', 'Hotel profile', 'For the whole hotel', 'Order reminders', 'For the whole hotel', 'Backup settings', 'For the whole hotel']);
});

it('shows order operators only their own preferences', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    $this->get(Settings::getUrl())
        ->assertOk()
        ->assertSeeLivewire('app.filament.settings.my-preferences-section')
        ->assertDontSeeLivewire('modules.hotel.filament.settings.hotel-profile-section')
        ->assertDontSeeLivewire('modules.ordering.filament.settings.order-reminders-section')
        ->assertDontSeeLivewire('app.filament.settings.backup-settings-section');
});

it('returns 403 to menu managers, who have nothing to set', function () {
    $this->actingAs(User::factory()->menuManager()->create());

    $this->get(Settings::getUrl())->assertForbidden();
});
