<?php

namespace Modules\Ordering\Database\Seeders;

use App\Enums\StaffRole;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Modules\Ordering\Actions\PauseOrdering;
use Modules\Ordering\Actions\ResumeOrdering;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Room;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The past weeks of the demo hotel: finished orders at realistic hours, and the changes staff made
 * meanwhile, which the orders follow. A price change applies from then on, a sold-out item is not
 * ordered until it is back, and nobody orders while ordering is paused.
 *
 * The random numbers have a fixed seed, so seeding twice at the same moment gives the same hotel.
 * The hotel starts as it was back then and ends as the other demo seeders left it, apart from the charges.
 */
final class DemoHistory
{
    /**
     * The newest orders are in DemoOrderSeeder. These stop early enough to be finished by now.
     */
    private const int LAST_ORDER_MINUTES_AGO = 90;

    /**
     * Items run out on every third day, up to the days of the orders in DemoOrderSeeder.
     */
    private const int LAST_SELL_OUT_DAYS_AGO = 6;

    /**
     * When guests order, on the hotel's clock, and what. The weights are relative within one list.
     *
     * @var array<string, array{weight: int, from: string, until: string, dishes: array<string, int>, extras: array<string, int>, drinks: array<string, int>}>
     */
    private const array MEALS = [
        'breakfast' => [
            'weight' => 30, 'from' => '07:00', 'until' => '11:00',
            'dishes' => ['Full Breakfast' => 6, 'Foul Medames' => 4, 'Pancakes' => 4, 'Feteer Meshaltet' => 2],
            'extras' => ['Butter Croissant' => 1],
            'drinks' => ['Espresso' => 6, 'Fresh Orange Juice' => 5, 'Still Water' => 2],
        ],
        'lunch' => [
            'weight' => 27, 'from' => '12:00', 'until' => '16:00',
            'dishes' => ['Club Sandwich' => 6, 'Chicken Burger' => 6, 'Margherita Pizza' => 5, 'Veggie Wrap' => 3, 'Spaghetti Bolognese' => 3, 'Fish & Chips' => 3, 'Lentil Soup' => 2],
            'extras' => ['French Fries' => 5, 'Caesar Salad' => 3, 'Greek Salad' => 2],
            'drinks' => ['Mint Lemonade' => 5, 'Still Water' => 5, 'Mango Juice' => 3],
        ],
        'afternoon' => [
            'weight' => 9, 'from' => '15:30', 'until' => '18:30',
            'dishes' => ['Om Ali' => 3, 'Chocolate Fondant' => 4, 'Butter Croissant' => 2, 'Club Sandwich' => 1],
            'extras' => ['Butter Croissant' => 1],
            'drinks' => ['Espresso' => 6, 'Mint Lemonade' => 3, 'Fresh Orange Juice' => 2],
        ],
        'dinner' => [
            'weight' => 34, 'from' => '18:00', 'until' => '23:00',
            'dishes' => ['Margherita Pizza' => 7, 'Pepperoni Pizza' => 5, 'Grilled Salmon' => 5, 'Beef Lasagna' => 4, 'Four Cheese Pizza' => 3, 'Spaghetti Bolognese' => 4, 'Chicken Burger' => 4],
            'extras' => ['Garlic Bread' => 4, 'Caesar Salad' => 4, 'French Fries' => 3, 'Chocolate Fondant' => 3, 'Om Ali' => 2],
            'drinks' => ['Still Water' => 6, 'Mint Lemonade' => 3, 'Mango Juice' => 3],
        ],
    ];

    private const array RUNS_OUT_AT_DINNER = ['Grilled Salmon', 'Beef Lasagna', 'Chocolate Fondant', 'Four Cheese Pizza', 'Om Ali'];

    private const array CANCEL_REASONS = [
        'The guest called to cancel the order.',
        'The guest ordered twice by mistake.',
        'The guest left the hotel before the order was ready.',
    ];

    private const array ORDER_NOTES = [
        'Please knock, do not ring the bell.',
        'Please bring extra napkins.',
        'Please call the room before delivery.',
        'Cutlery for two, please.',
    ];

    private readonly Randomizer $random;

    private readonly CarbonImmutable $now;

    public function __construct(
        private readonly DemoHotel $hotel,
        private readonly DemoTimeline $timeline,
    ) {
        $this->random = new Randomizer(new Mt19937(2026));
        $this->now = CarbonImmutable::now(config('app.display_timezone'));
    }

    public function schedule(int $days): void
    {
        // The lists of staff and rooms show when each was added.
        User::query()->update(['created_at' => $this->time($days + 1, '10:00')->utc()]);
        Room::query()->update(['created_at' => $this->time($days + 1, '12:00')->utc()]);

        $this->scheduleSetup($days);
        $this->scheduleStaffChanges($days);

        for ($daysAgo = $days; $daysAgo >= 0; $daysAgo--) {
            $this->scheduleOrders($daysAgo);

            if ($daysAgo >= self::LAST_SELL_OUT_DAYS_AGO && $daysAgo % 3 === 0) {
                $this->scheduleSellOut($daysAgo, $this->oneOf(self::RUNS_OUT_AT_DINNER), isBackNextMorning: true);
            }

            if ($this->time($daysAgo, '12:00')->isFriday() && $daysAgo >= 7 && intdiv($daysAgo, 7) % 3 === 1) {
                $this->schedulePause($daysAgo);
            }
        }
    }

    /**
     * On the first morning an administrator sets the charges, which the demo hotel keeps.
     */
    private function scheduleSetup(int $days): void
    {
        $this->timeline->at($this->time($days, '06:00'), fn () => $this->hotel->as(
            $this->hotel->admin(),
            fn () => FoodOrderingSetting::current()->update([
                'service_charge_rate' => 1200,
                'tax_rate' => 1400,
                'prices_include_tax' => false,
                'is_service_charge_taxed' => true,
            ]),
        ));
    }

    private function scheduleStaffChanges(int $days): void
    {
        $admin = $this->hotel->admin();
        $menuManager = $this->hotel->menuManager();
        $eveningOperator = $this->hotel->eveningOperator();
        $price = fn (string $itemName, string $change): array => [
            'price' => $this->hotel->item($itemName)->price + Money::toMinor($change),
        ];

        // Days ago, time, who, what, and the values from before the change.
        $changes = [
            [52, '09:40', $admin, $eveningOperator, ['role' => StaffRole::MenuManager]],
            [44, '10:15', $menuManager, $this->hotel->item('Club Sandwich'), $price('Club Sandwich', '-10')],
            [44, '10:17', $menuManager, $this->hotel->item('Chicken Burger'), $price('Chicken Burger', '-10')],
            [33, '14:20', $menuManager, $this->hotel->item('Beef Lasagna'), ['preparation_minutes' => 20]],
            [30, '11:05', $admin, FoodOrderingSetting::current(), ['ready_reminder_minutes' => 15]],
            [25, '10:30', $menuManager, $this->hotel->item('Greek Salad'), ['description' => 'Tomato, cucumber and feta.']],
            [18, '09:50', $menuManager, $this->hotel->item('Grilled Salmon'), $price('Grilled Salmon', '-15')],
            [18, '09:52', $menuManager, $this->hotel->item('Fresh Orange Juice'), $price('Fresh Orange Juice', '-5')],
            [11, '10:10', $menuManager, $this->hotel->item('Pancakes'), $price('Pancakes', '5')],
            [2, '11:30', $admin, $this->hotel->room('105'), ['is_active' => true]],
        ];

        foreach ($changes as [$daysAgo, $time, $staffMember, $model, $before]) {
            if ($daysAgo <= $days) {
                $after = $this->rewind($model, $before);
                $this->timeline->at($this->time($daysAgo, $time), fn () => $this->hotel->as($staffMember, fn () => $model->update($after)));
            }
        }

        if ($days >= 40) {
            $room = $this->hotel->room('203');
            $this->timeline->at($this->time(40, '13:10'), fn () => $this->hotel->as($admin, fn () => $room->update(['is_active' => false])));
            $this->timeline->at($this->time(38, '16:45'), fn () => $this->hotel->as($admin, fn () => $room->update(['is_active' => true])));
        }

        if ($days >= 21) {
            // The same password as before, but nobody reading the audit log can tell.
            $this->timeline->at($this->time(21, '15:05'), fn () => $this->hotel->as($admin, fn () => $eveningOperator->update(['password' => 'password'])));
        }

        $this->scheduleUnavailableItems($days);
    }

    /**
     * The items the demo menu lists as archived or sold out became so in the last days.
     */
    private function scheduleUnavailableItems(int $days): void
    {
        if ($days >= 4) {
            $this->rewind($this->hotel->item('Fish & Chips'), ['is_available' => true]);
            $this->scheduleSellOut(4, 'Fish & Chips');

            $feteer = $this->hotel->item('Feteer Meshaltet');
            $this->rewind($feteer, ['is_available' => true]);
            $this->timeline->at($this->time(2, '10:20'), fn () => $this->hotel->as($this->hotel->operatorOnShift(), fn () => $feteer->update(['is_available' => false])));

            $mangoJuice = $this->hotel->item('Mango Juice');
            $mangoJuice->restoreQuietly();
            $this->timeline->at($this->time(1, '10:00'), fn () => $this->hotel->as($this->hotel->menuManager(), fn () => $mangoJuice->delete()));
        }

        // The rejected order in DemoOrderSeeder is the one that finds out.
        $fondant = $this->hotel->item('Chocolate Fondant');
        $this->rewind($fondant, ['is_available' => true]);
        $this->timeline->at($this->now->subMinutes(DemoOrderSeeder::FONDANT_SOLD_OUT_MINUTES_AGO), fn () => $this->hotel->as($this->hotel->operatorOnShift(), fn () => $fondant->update(['is_available' => false])));
    }

    private function schedulePause(int $daysAgo): void
    {
        $this->timeline->at($this->time($daysAgo, '20:30'), fn () => $this->hotel->as(
            $this->hotel->operatorOnShift(),
            fn () => app(PauseOrdering::class)->execute('The kitchen is very busy. Please order again from 9:15 PM.'),
        ));

        $this->timeline->at($this->time($daysAgo, '21:15'), fn () => $this->hotel->as(
            $this->hotel->operatorOnShift(),
            fn () => app(ResumeOrdering::class)->execute(),
        ));
    }

    /**
     * An order is rejected because the kitchen ran out, and the operator marks the item sold out.
     */
    private function scheduleSellOut(int $daysAgo, string $itemName, bool $isBackNextMorning = false): void
    {
        $placedAt = $this->time($daysAgo, '19:30')->addMinutes($this->random->getInt(0, 50));

        $this->timeline->at($placedAt, function () use ($placedAt, $daysAgo, $itemName, $isBackNextMorning): void {
            $item = $this->hotel->item($itemName);
            $order = $this->hotel->placeOrder($this->oneOf($this->hotel->activeRooms()), [[$itemName, $this->random->getInt(1, 2)], ['Still Water', 1]]);
            $rejectedAt = $placedAt->addMinutes($this->random->getInt(1, 3));

            $this->timeline->at($rejectedAt, fn () => $this->hotel->moveOrder($order, OrderStatus::Rejected, "Sorry, we have just run out of {$itemName}."));
            $this->timeline->at($rejectedAt->addMinute(), fn () => $this->hotel->as($this->hotel->operatorOnShift(), fn () => $item->update(['is_available' => false])));

            if ($isBackNextMorning) {
                $this->timeline->at(
                    $this->time($daysAgo - 1, '06:40')->addMinutes($this->random->getInt(0, 45)),
                    fn () => $this->hotel->as($this->hotel->operatorOnShift(), fn () => $item->update(['is_available' => true])),
                );
            }
        });
    }

    /**
     * Friday and Saturday, the weekend in Egypt, are the busiest days.
     */
    private function scheduleOrders(int $daysAgo): void
    {
        $isWeekend = in_array($this->time($daysAgo, '12:00')->dayOfWeek, [CarbonImmutable::FRIDAY, CarbonImmutable::SATURDAY], true);
        $orderCount = $isWeekend ? $this->random->getInt(12, 16) : $this->random->getInt(7, 11);

        for ($number = 0; $number < $orderCount; $number++) {
            $meal = self::MEALS[$this->weighted(array_map(fn (array $meal): int => $meal['weight'], self::MEALS))];
            $from = $this->time($daysAgo, $meal['from']);
            $minutes = (int) $from->diffInMinutes($this->time($daysAgo, $meal['until']));
            // The average of two random times, so most orders arrive in the middle of a meal.
            $placedAt = $from->addSeconds(intdiv($this->random->getInt(0, $minutes * 60) + $this->random->getInt(0, $minutes * 60), 2));

            if ($placedAt->lessThanOrEqualTo($this->now->subMinutes(self::LAST_ORDER_MINUTES_AGO))) {
                $this->timeline->at($placedAt, fn () => $this->placeOrder($placedAt, $meal));
            }
        }
    }

    /**
     * @param  array{dishes: array<string, int>, extras: array<string, int>, drinks: array<string, int>}  $meal
     */
    private function placeOrder(CarbonImmutable $placedAt, array $meal): void
    {
        if (! FoodOrderingSetting::current()->is_enabled) {
            return;
        }

        $order = $this->hotel->placeOrder(
            $this->oneOf($this->hotel->activeRooms()),
            $this->pickLines($meal),
            $this->chance(8) ? $this->oneOf(self::ORDER_NOTES) : null,
        );

        $this->scheduleHandling($order, $placedAt);
    }

    /**
     * One or two dishes, often with an extra and something to drink.
     *
     * @param  array{dishes: array<string, int>, extras: array<string, int>, drinks: array<string, int>}  $meal
     * @return list<array{0: string, 1: int}>
     */
    private function pickLines(array $meal): array
    {
        $guests = $this->chance(45) ? 2 : 1;
        $picks = array_fill(0, $guests, 'dishes');

        if ($this->chance(50)) {
            $picks[] = 'extras';
        }

        if ($this->chance(70)) {
            array_push($picks, ...array_fill(0, $guests, 'drinks'));
        }

        $quantities = [];

        foreach ($picks as $list) {
            $orderable = array_filter($meal[$list], $this->hotel->isOrderable(...), ARRAY_FILTER_USE_KEY);
            $itemName = $this->weighted($orderable);
            $quantities[$itemName] = ($quantities[$itemName] ?? 0) + 1;
        }

        return array_map(null, array_keys($quantities), array_values($quantities));
    }

    /**
     * Staff confirm and prepare the order, sometimes skip a step, and deliver it. A few are cancelled.
     */
    private function scheduleHandling(Order $order, CarbonImmutable $placedAt): void
    {
        $confirmedAt = $placedAt->addSeconds($this->random->getInt(40, 240));
        $this->move($order, OrderStatus::Confirmed, $confirmedAt);

        if ($this->chance(5)) {
            $this->move($order, OrderStatus::Cancelled, $confirmedAt->addSeconds($this->random->getInt(60, 480)), $this->oneOf(self::CANCEL_REASONS));

            return;
        }

        $preparingAt = $confirmedAt->addSeconds($this->random->getInt(30, 240));
        $readyAt = $preparingAt->addSeconds($order->expected_preparation_minutes * 60 + $this->random->getInt(-180, 420));
        $outForDeliveryAt = $readyAt->addSeconds($this->random->getInt(30, 240));

        $this->move($order, OrderStatus::Preparing, $preparingAt);

        if (! $this->chance(15)) {
            $this->move($order, OrderStatus::Ready, $readyAt);
        }

        if (! $this->chance(15)) {
            $this->move($order, OrderStatus::OutForDelivery, $outForDeliveryAt);
        }

        $this->move($order, OrderStatus::Delivered, $outForDeliveryAt->addSeconds($this->random->getInt(120, 420)));
    }

    private function move(Order $order, OrderStatus $status, CarbonImmutable $at, ?string $reason = null): void
    {
        $this->timeline->at($at, fn () => $this->hotel->moveOrder($order, $status, $reason));
    }

    /**
     * Puts the values from before a change back, unrecorded, and returns the current ones.
     *
     * @param  array<string, mixed>  $before
     * @return array<string, mixed>
     */
    private function rewind(Model $model, array $before): array
    {
        $after = $model->only(array_keys($before));

        $model->updateQuietly($before);

        return $after;
    }

    /**
     * A time on the hotel's clock.
     */
    private function time(int $daysAgo, string $time): CarbonImmutable
    {
        return $this->now->subDays($daysAgo)->setTimeFromTimeString($time);
    }

    private function chance(int $percent): bool
    {
        return $this->random->getInt(1, 100) <= $percent;
    }

    /**
     * @template T
     *
     * @param  non-empty-list<T>  $options
     * @return T
     */
    private function oneOf(array $options): mixed
    {
        return $options[$this->random->getInt(0, count($options) - 1)];
    }

    /**
     * @param  non-empty-array<string, int>  $weights
     */
    private function weighted(array $weights): string
    {
        $remaining = $this->random->getInt(1, array_sum($weights));

        foreach ($weights as $option => $weight) {
            $remaining -= $weight;

            if ($remaining <= 0) {
                break;
            }
        }

        return $option;
    }
}
