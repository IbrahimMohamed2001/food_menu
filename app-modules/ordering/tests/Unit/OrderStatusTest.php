<?php

use Modules\Ordering\Enums\OrderStatus;

/**
 * Every (from, to) pair, with whether the agreed workflow (PLAN.md §5.6) allows it.
 */
dataset('status transitions', function (): Generator {
    $allowed = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['preparing', 'ready', 'out_for_delivery', 'delivered', 'cancelled'],
        'preparing' => ['ready', 'out_for_delivery', 'delivered', 'cancelled'],
        'ready' => ['out_for_delivery', 'delivered', 'cancelled'],
        'out_for_delivery' => ['delivered', 'cancelled'],
        'delivered' => [],
        'rejected' => [],
        'cancelled' => [],
    ];

    foreach (OrderStatus::cases() as $from) {
        foreach (OrderStatus::cases() as $to) {
            yield "{$from->value} to {$to->value}" => [$from, $to, in_array($to->value, $allowed[$from->value], true)];
        }
    }
});

test('only the agreed status transitions are allowed', function (OrderStatus $from, OrderStatus $to, bool $isAllowed) {
    expect($from->canTransitionTo($to))->toBe($isAllowed);
})->with('status transitions');

test('every status that is not final counts as active', function () {
    expect(OrderStatus::active())->toBe([
        OrderStatus::Pending,
        OrderStatus::Confirmed,
        OrderStatus::Preparing,
        OrderStatus::Ready,
        OrderStatus::OutForDelivery,
    ]);
});

test('only rejecting and cancelling require a reason', function (OrderStatus $status) {
    expect($status->requiresReason())->toBe(in_array($status, [OrderStatus::Rejected, OrderStatus::Cancelled], true));
})->with(OrderStatus::cases());
