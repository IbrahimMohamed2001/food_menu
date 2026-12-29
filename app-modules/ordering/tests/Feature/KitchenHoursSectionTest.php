<?php

use App\Models\User;
use App\Support\WeeklyHours;
use Filament\Notifications\Notification;
use Livewire\Livewire;
use Modules\Ordering\Filament\Settings\KitchenHoursSection;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;

it('returns 403 to order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(KitchenHoursSection::class)->assertForbidden();
});

it('replaces the kitchen hours and the message for guests', function () {
    KitchenHour::replaceWith(new WeeklyHours([['days' => [1], 'opens_at' => '09:00', 'closes_at' => '17:00']]));
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(KitchenHoursSection::class)
        ->fillForm([
            'hours.mode' => 'set_hours',
            'hours.slots' => [
                ['every_day' => true, 'opens_at' => '07:00', 'closes_at' => '23:00'],
                ['every_day' => false, 'days' => ['5', '6'], 'opens_at' => '23:00', 'closes_at' => '01:30'],
            ],
            'kitchen_closed_message' => 'The kitchen opens at 7 AM',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    Notification::assertNotified('Kitchen hours saved');
    expect(KitchenHour::weeklyHours()->slots)->toBe([
        ['days' => [1, 2, 3, 4, 5, 6, 7], 'opens_at' => '07:00', 'closes_at' => '23:00'],
        ['days' => [5, 6], 'opens_at' => '23:00', 'closes_at' => '01:30'],
    ]);
    expect(FoodOrderingSetting::current()->kitchen_closed_message)->toBe('The kitchen opens at 7 AM');
});

it('removes the hours when the kitchen is open all day, and keeps the message for later', function () {
    KitchenHour::replaceWith(new WeeklyHours([['days' => [1], 'opens_at' => '09:00', 'closes_at' => '17:00']]));
    FoodOrderingSetting::current()->update(['kitchen_closed_message' => 'The kitchen opens at 9 AM']);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(KitchenHoursSection::class)
        ->assertSchemaStateSet(['hours.mode' => 'set_hours', 'kitchen_closed_message' => 'The kitchen opens at 9 AM'])
        ->fillForm(['hours.mode' => 'all_day'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseEmpty('kitchen_hours');
    expect(FoodOrderingSetting::current()->kitchen_closed_message)->toBe('The kitchen opens at 9 AM');
});
