<?php

use App\Models\User;
use Filament\Notifications\Notification;
use Livewire\Livewire;
use Modules\Ordering\Filament\Settings\ChargesSection;
use Modules\Ordering\Models\FoodOrderingSetting;

it('returns 403 to order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(ChargesSection::class)->assertForbidden();
});

it('shows the stored charges as percentages and an amount', function () {
    FoodOrderingSetting::current()->update(['service_charge_rate' => 1250, 'delivery_fee' => 2050]);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ChargesSection::class)
        ->assertOk()
        ->assertSchemaStateSet([
            'service_charge_rate' => '12.5',
            'tax_rate' => '0',
            'delivery_fee' => '20.50',
            'prices_include_tax' => true,
            'is_service_charge_taxed' => false,
            'is_delivery_fee_taxed' => false,
        ]);
});

it('saves the rates in basis points and the fee in minor units, and leaves the other settings as they were', function () {
    FoodOrderingSetting::current()->update(['is_enabled' => false, 'ready_reminder_minutes' => 8]);
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ChargesSection::class)
        ->fillForm([
            'service_charge_rate' => '12',
            'tax_rate' => '14.25',
            'delivery_fee' => '20.5',
            'prices_include_tax' => false,
            'is_service_charge_taxed' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    Notification::assertNotified('Charges saved');
    expect(FoodOrderingSetting::current())
        ->service_charge_rate->toBe(1200)
        ->tax_rate->toBe(1425)
        ->delivery_fee->toBe(2050)
        ->prices_include_tax->toBeFalse()
        ->is_service_charge_taxed->toBeTrue()
        ->is_delivery_fee_taxed->toBeFalse()
        ->is_enabled->toBeFalse()
        ->ready_reminder_minutes->toBe(8);
});

it('refuses charges outside their limits', function (string $field, ?string $value, string $rule) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ChargesSection::class)
        ->fillForm([$field => $value])
        ->call('save')
        ->assertHasFormErrors([$field => $rule]);
})->with([
    'an empty service charge' => ['service_charge_rate', null, 'required'],
    'a negative service charge' => ['service_charge_rate', '-1', 'min'],
    'tax over 100%' => ['tax_rate', '100.01', 'max'],
    'tax with three decimals' => ['tax_rate', '14.125', 'decimal'],
    'a negative delivery fee' => ['delivery_fee', '-0.01', 'min'],
]);
