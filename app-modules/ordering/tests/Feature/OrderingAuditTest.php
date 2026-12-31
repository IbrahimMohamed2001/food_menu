<?php

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use App\Support\Money;
use App\Support\WeeklyHours;
use Modules\Ordering\Actions\PauseOrdering;
use Modules\Ordering\Actions\ResumeOrdering;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\KitchenHour;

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
