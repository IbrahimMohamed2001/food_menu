<?php

use App\Models\User;
use Filament\Notifications\Notification;
use Livewire\Livewire;
use Modules\Ordering\Filament\Settings\OrderRemindersSection;
use Modules\Ordering\Models\FoodOrderingSetting;

it('returns 403 to order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(OrderRemindersSection::class)->assertForbidden();
});

it('starts with the agreed times', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(OrderRemindersSection::class)
        ->assertOk()
        ->assertSchemaStateSet([
            'default_preparation_minutes' => 15,
            'preparation_grace_minutes' => 5,
            'confirmed_reminder_minutes' => 15,
            'ready_reminder_minutes' => 10,
            'out_for_delivery_reminder_minutes' => 10,
            'reminder_repeat_minutes' => 5,
        ]);
});

it('saves the times and leaves the pause switch as it was', function () {
    FoodOrderingSetting::current()->update(['is_enabled' => false, 'paused_message' => 'Back at 7']);
    $this->actingAs(User::factory()->admin()->create());
    $times = [
        'default_preparation_minutes' => 20,
        'preparation_grace_minutes' => 0,
        'confirmed_reminder_minutes' => 30,
        'ready_reminder_minutes' => 8,
        'out_for_delivery_reminder_minutes' => 12,
        'reminder_repeat_minutes' => 3,
    ];

    Livewire::test(OrderRemindersSection::class)
        ->fillForm($times)
        ->call('save')
        ->assertHasNoFormErrors();

    Notification::assertNotified('Order reminders saved');
    expect(FoodOrderingSetting::current()->only(array_keys($times)))->toBe($times)
        ->and(FoodOrderingSetting::current()->only(['is_enabled', 'paused_message']))
        ->toBe(['is_enabled' => false, 'paused_message' => 'Back at 7']);
});

it('refuses times outside their limits', function (string $field, ?int $value, string $rule) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(OrderRemindersSection::class)
        ->fillForm([$field => $value])
        ->call('save')
        ->assertHasFormErrors([$field => $rule]);
})->with([
    'no usual preparation time' => ['default_preparation_minutes', null, 'required'],
    'a negative grace' => ['preparation_grace_minutes', -1, 'min'],
    'no time at all in Confirmed' => ['confirmed_reminder_minutes', 0, 'min'],
    'no time at all in Ready' => ['ready_reminder_minutes', 0, 'min'],
    'over 4 hours out for delivery' => ['out_for_delivery_reminder_minutes', 241, 'max'],
    'a repeat without a pause' => ['reminder_repeat_minutes', 0, 'min'],
    'a repeat over an hour' => ['reminder_repeat_minutes', 61, 'max'],
]);
