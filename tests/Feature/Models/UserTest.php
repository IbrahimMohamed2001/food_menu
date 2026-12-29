<?php

use App\Enums\AlertPreference;
use App\Models\User;

it('keeps every alert on until the account switches it off', function () {
    $user = User::factory()->orderOperator()->create(['preferences' => ['sound' => false]]);

    expect($user->prefers(AlertPreference::Sound))->toBeFalse()
        ->and($user->prefers(AlertPreference::NewOrders))->toBeTrue()
        ->and($user->prefers(AlertPreference::GuestCancellations))->toBeTrue()
        ->and($user->prefers(AlertPreference::OrderReminders))->toBeTrue();
});

it('stores only the alerts switched off', function () {
    $user = User::factory()->orderOperator()->create(['preferences' => ['new_orders' => false]]);

    $user->choosePreferences(['sound' => false, 'new_orders' => true, 'guest_cancellations' => true]);

    expect($user->preferences)->toBe(['sound' => false]);
});

it('stores nothing once every alert is back on', function () {
    $user = User::factory()->orderOperator()->create(['preferences' => ['sound' => false]]);

    $user->choosePreferences(['sound' => true, 'new_orders' => true, 'guest_cancellations' => true]);

    expect($user->preferences)->toBeNull();
});

it('keeps the preferences that the choices leave out', function () {
    $user = User::factory()->orderOperator()->create(['preferences' => ['guest_cancellations' => false]]);

    $user->choosePreferences(['sound' => false]);

    expect($user->preferences)->toBe(['guest_cancellations' => false, 'sound' => false]);
});
