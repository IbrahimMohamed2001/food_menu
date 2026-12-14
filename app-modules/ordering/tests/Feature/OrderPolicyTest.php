<?php

use App\Models\User;
use Modules\Ordering\Models\Order;

test('only administrators and order operators handle orders and pause ordering', function (string $role, bool $isAllowed) {
    $user = User::factory()->{$role}()->create();
    $order = Order::factory()->create();

    expect($user->can('viewAny', Order::class))->toBe($isAllowed)
        ->and($user->can('view', $order))->toBe($isAllowed)
        ->and($user->can('changeStatus', $order))->toBe($isAllowed)
        ->and($user->can('pause-ordering'))->toBe($isAllowed);
})->with([
    'administrator' => ['admin', true],
    'menu manager' => ['menuManager', false],
    'order operator' => ['orderOperator', true],
]);

test('no staff member creates, edits or deletes orders', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $order = Order::factory()->create();

    expect($user->can('create', Order::class))->toBeFalse()
        ->and($user->can('update', $order))->toBeFalse()
        ->and($user->can('delete', $order))->toBeFalse();
})->with([
    'administrator' => 'admin',
    'menu manager' => 'menuManager',
    'order operator' => 'orderOperator',
]);
