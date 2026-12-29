<?php

use App\Support\WeeklyHours;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;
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

it('reports ordering outside the kitchen hours as closed, with the kitchen-closed message', function (string $time, array $ordering) {
    config(['app.display_timezone' => 'UTC']);
    KitchenHour::replaceWith(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '07:00', 'closes_at' => '23:00']]));
    FoodOrderingSetting::current()->update(['kitchen_closed_message' => 'The kitchen opens at 7 AM']);
    $token = Device::factory()->create()->createToken('t')->plainTextToken;
    $this->travelTo("2026-11-23 {$time}");

    $response = $this->withToken($token)->getJson(route('api.v1.menu.show'));

    $response->assertOk()->assertJsonPath('data.ordering', $ordering);
})->with([
    'inside the hours' => ['22:59', ['enabled' => true, 'message' => null]],
    'outside the hours' => ['23:00', ['enabled' => false, 'message' => 'The kitchen opens at 7 AM']],
]);

it('reports the pause message when ordering is paused outside the kitchen hours', function () {
    config(['app.display_timezone' => 'UTC']);
    KitchenHour::replaceWith(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '07:00', 'closes_at' => '23:00']]));
    FoodOrderingSetting::current()->update([
        'is_enabled' => false,
        'paused_message' => 'The kitchen is being repaired',
        'kitchen_closed_message' => 'The kitchen opens at 7 AM',
    ]);
    $token = Device::factory()->create()->createToken('t')->plainTextToken;
    $this->travelTo('2026-11-23 23:30:00');

    $response = $this->withToken($token)->getJson(route('api.v1.menu.show'));

    $response->assertOk()->assertJsonPath('data.ordering', ['enabled' => false, 'message' => 'The kitchen is being repaired']);
});
