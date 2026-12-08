<?php

use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Rooms\Models\Device;

it('reports paused ordering and the pause message in the menu', function () {
    FoodOrderingSetting::current()->update(['is_enabled' => false, 'paused_message' => 'Kitchen closed until 7 AM']);
    $token = Device::factory()->create()->createToken('t')->plainTextToken;

    $response = $this->withToken($token)->getJson(route('api.v1.menu.show'));

    $response->assertOk()->assertJsonPath('data.ordering', ['enabled' => false, 'message' => 'Kitchen closed until 7 AM']);
});

it('does not show a leftover pause message while ordering is enabled', function () {
    FoodOrderingSetting::current()->update(['is_enabled' => true, 'paused_message' => 'Kitchen closed until 7 AM']);
    $token = Device::factory()->create()->createToken('t')->plainTextToken;

    $response = $this->withToken($token)->getJson(route('api.v1.menu.show'));

    $response->assertOk()->assertJsonPath('data.ordering', ['enabled' => true, 'message' => null]);
});
