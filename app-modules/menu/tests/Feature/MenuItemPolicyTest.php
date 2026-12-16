<?php

use App\Models\User;
use Modules\Menu\Models\MenuItem;

test('every staff role lists the items and marks them sold out, but only administrators and menu managers change them', function (string $role, bool $managesMenu) {
    $user = User::factory()->{$role}()->create();
    $item = MenuItem::factory()->create();

    expect($user->can('viewAny', MenuItem::class))->toBeTrue()
        ->and($user->can('changeAvailability', $item))->toBeTrue()
        ->and($user->can('view', $item))->toBe($managesMenu)
        ->and($user->can('create', MenuItem::class))->toBe($managesMenu)
        ->and($user->can('update', $item))->toBe($managesMenu)
        ->and($user->can('delete', $item))->toBe($managesMenu)
        ->and($user->can('restore', $item))->toBe($managesMenu)
        ->and($user->can('forceDelete', $item))->toBeFalse();
})->with([
    'administrator' => ['admin', true],
    'menu manager' => ['menuManager', true],
    'order operator' => ['orderOperator', false],
]);
