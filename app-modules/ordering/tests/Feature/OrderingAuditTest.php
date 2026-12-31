<?php

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use App\Support\Money;
use App\Support\WeeklyHours;
use Modules\Ordering\Actions\CancelOrderFromTablet;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Actions\PauseOrdering;
use Modules\Ordering\Actions\ResumeOrdering;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Exceptions\InvalidStatusTransitionException;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Device;
use Modules\Rooms\Models\Room;

it('records pausing, with the message for guests, and resuming', function () {
    $operator = User::factory()->orderOperator()->create();
    $this->actingAs($operator);

    $trail = auditTrailOf(function () {
        app(PauseOrdering::class)->execute('Back at 7 AM');
        app(ResumeOrdering::class)->execute();
        app(PauseOrdering::class)->execute(null);
    });

    expect($trail)->toBe(['Paused ordering, telling guests “Back at 7 AM”', 'Resumed ordering', 'Paused ordering'])
        ->and(AuditEntry::query()->latest('id')->first())
        ->user_id->toBe($operator->id)
        ->area->toBe(AuditArea::Ordering);
});

it('records changed charges, reminder times and messages', function () {
    $settings = FoodOrderingSetting::current();

    $trail = auditTrailOf(fn () => $settings->update([
        'service_charge_rate' => 1250,
        'tax_rate' => 0,
        'delivery_fee' => 2000,
        'prices_include_tax' => false,
        'ready_reminder_minutes' => 8,
        'kitchen_closed_message' => 'Open at 7 AM',
    ]));

    expect($trail)->toBe([
        'Changed the service charge from 0% to 12.5%',
        sprintf('Changed the delivery fee from %s to %s', Money::format(0), Money::format(2000)),
        'Switched off “Menu prices include tax”',
        'Changed the reminder for Ready orders from 10 to 8 min',
        'Changed the message for guests while the kitchen is closed to “Open at 7 AM”',
    ]);
});

it('records changed kitchen hours, but not hours saved unchanged', function () {
    $hours = new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '07:00', 'closes_at' => '23:00']]);

    $trail = auditTrailOf(function () use ($hours) {
        KitchenHour::replaceWith($hours);
        KitchenHour::replaceWith($hours);
    });

    expect($trail)->toBe(['Changed the kitchen hours from All day to Every day 07:00–23:00'])
        ->and(KitchenHour::weeklyHours()->slots)->toBe($hours->slots);
});

it('records each status change of an order under the staff member who made it', function () {
    $operator = User::factory()->orderOperator()->create();
    [$delivered, $rejected] = Order::factory()->count(2)->create();

    $trail = auditTrailOf(function () use ($operator, $delivered, $rejected) {
        app(ChangeOrderStatus::class)->execute($delivered, OrderStatus::Confirmed, $operator);
        app(ChangeOrderStatus::class)->execute($delivered, OrderStatus::OutForDelivery, $operator);
        app(ChangeOrderStatus::class)->execute($rejected, OrderStatus::Rejected, $operator, 'We ran out of salmon.');
    });

    expect($trail)->toBe([
        "Changed order #{$delivered->id} from Pending to Confirmed",
        "Changed order #{$delivered->id} from Confirmed to Out for delivery",
        "Rejected order #{$rejected->id}, telling the guest “We ran out of salmon.”",
    ])->and(AuditEntry::query()->latest('id')->first())
        ->user_id->toBe($operator->id)
        ->user_name->toBe($operator->name)
        ->area->toBe(AuditArea::Orders);
});

it('records nothing for a status change that was refused', function () {
    $order = Order::factory()->withStatus(OrderStatus::Delivered)->create();
    $operator = User::factory()->orderOperator()->create();

    $trail = auditTrailOf(function () use ($order, $operator) {
        expect(fn () => app(ChangeOrderStatus::class)->execute($order, OrderStatus::Preparing, $operator))
            ->toThrow(InvalidStatusTransitionException::class);
    });

    expect($trail)->toBe([]);
});

it('records a guest\'s cancellation under the tablet of the room', function () {
    $room = Room::factory()->create(['room_number' => '305']);
    $device = Device::factory()->for($room)->create();
    $order = Order::factory()->for($room)->create();

    $trail = auditTrailOf(fn () => app(CancelOrderFromTablet::class)->execute($order, $device));

    expect($trail)->toBe(["Cancelled order #{$order->id}"])
        ->and(AuditEntry::query()->latest('id')->first())
        ->user_id->toBeNull()
        ->user_name->toBe('Tablet of room 305');
});
