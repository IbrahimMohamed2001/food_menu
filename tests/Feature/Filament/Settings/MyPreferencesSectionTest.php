<?php

use App\Filament\Settings\MyPreferencesSection;
use App\Models\User;
use Filament\Notifications\Notification;
use Livewire\Livewire;

it('starts with the account\'s alerts, every one on until switched off', function () {
    $this->actingAs(User::factory()->orderOperator()->create(['preferences' => ['sound' => false]]));

    Livewire::test(MyPreferencesSection::class)
        ->assertOk()
        ->assertSchemaStateSet(['sound' => false, 'new_orders' => true, 'guest_cancellations' => true, 'order_reminders' => true]);
});

it('saves only the alerts the account switched off', function () {
    $user = User::factory()->orderOperator()->create(['preferences' => ['sound' => false]]);
    $this->actingAs($user);

    Livewire::test(MyPreferencesSection::class)
        ->fillForm(['sound' => true, 'guest_cancellations' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    Notification::assertNotified('My preferences saved');
    expect($user->refresh()->preferences)->toBe(['guest_cancellations' => false]);
});

it('returns 403 to menu managers, who get no alerts', function () {
    $this->actingAs(User::factory()->menuManager()->create());

    Livewire::test(MyPreferencesSection::class)->assertForbidden();
});
