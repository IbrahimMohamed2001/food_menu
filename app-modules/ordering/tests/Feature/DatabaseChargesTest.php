<?php

use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Rooms\Models\Device;

it('reports the hotel\'s charges in the menu', function () {
    FoodOrderingSetting::current()->update([
        'service_charge_rate' => 1250,
        'tax_rate' => 1400,
        'delivery_fee' => 2000,
        'prices_include_tax' => false,
    ]);
    $token = Device::factory()->create()->createToken('t')->plainTextToken;

    $response = $this->withToken($token)->getJson(route('api.v1.menu.show'));

    $response->assertOk()->assertJsonPath('data.charges', [
        'service_charge' => ['basis_points' => 1250, 'formatted' => '12.5%'],
        'tax' => ['basis_points' => 1400, 'formatted' => '14%'],
        'delivery_fee' => ['amount' => 2000, 'currency' => 'EGP', 'formatted' => "EGP\u{00A0}20.00"],
        'prices_include_tax' => false,
    ]);
});
