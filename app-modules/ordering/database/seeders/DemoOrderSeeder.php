<?php

namespace Modules\Ordering\Database\Seeders;

use App\Enums\StaffRole;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Events\OrderPlaced;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Rooms\Models\Room;
use RuntimeException;

/**
 * Creates orders in every status, so each tab of the Orders screen has rows.
 *
 * Times are relative to now, so the demo looks current whenever it is seeded. Orders older
 * than a day appear on the Orders screen but never on a room's tablet.
 *
 * Each status change goes through ChangeOrderStatus with the clock set to the time of the
 * change, so every history is one the application could have produced. Only the pending
 * orders notify staff, because the others have already been dealt with.
 *
 * Needs the demo staff, rooms and menu.
 */
class DemoOrderSeeder extends Seeder
{
    /**
     * Oldest first, so order numbers rise with time.
     * A line is [item name, quantity, note]; a change is [status, minutes ago, reason].
     *
     * @var list<array{room: string, placed_minutes_ago: int, notes?: string, lines: list<array{0: string, 1: int, 2?: string}>, changes: list<array{0: OrderStatus, 1: int, 2?: string}>}>
     */
    private const ORDERS = [
        [
            'room' => '105',
            'placed_minutes_ago' => 4320,
            'lines' => [['Full Breakfast', 2], ['Fresh Orange Juice', 2]],
            'changes' => [[OrderStatus::Confirmed, 4317], [OrderStatus::Preparing, 4312], [OrderStatus::OutForDelivery, 4296], [OrderStatus::Delivered, 4290]],
        ],
        [
            'room' => '201',
            'placed_minutes_ago' => 2900,
            'lines' => [['Margherita Pizza', 1], ['Pepperoni Pizza', 1], ['Mango Juice', 2]],
            'changes' => [[OrderStatus::Confirmed, 2897], [OrderStatus::Preparing, 2894], [OrderStatus::Ready, 2872], [OrderStatus::Delivered, 2865]],
        ],
        [
            'room' => '104',
            'placed_minutes_ago' => 2830,
            'lines' => [['Club Sandwich', 1], ['French Fries', 1]],
            'changes' => [[OrderStatus::Cancelled, 2822, 'The guest checked out before the order was confirmed.']],
        ],
        [
            'room' => '102',
            'placed_minutes_ago' => 1800,
            'lines' => [['Spaghetti Bolognese', 1], ['Greek Salad', 1], ['Still Water', 2]],
            'changes' => [[OrderStatus::Confirmed, 1797], [OrderStatus::Preparing, 1794], [OrderStatus::Delivered, 1768]],
        ],
        [
            'room' => '101',
            'placed_minutes_ago' => 300,
            'lines' => [['Pancakes', 2, 'Extra syrup, please.'], ['Espresso', 2], ['Butter Croissant', 2]],
            'changes' => [[OrderStatus::Confirmed, 298], [OrderStatus::Preparing, 295], [OrderStatus::Ready, 284], [OrderStatus::OutForDelivery, 282], [OrderStatus::Delivered, 276]],
        ],
        [
            'room' => '202',
            'placed_minutes_ago' => 180,
            'lines' => [['Chocolate Fondant', 2], ['Espresso', 1]],
            'changes' => [[OrderStatus::Rejected, 178, 'Sorry, we have just run out of Chocolate Fondant.']],
        ],
        [
            'room' => '203',
            'placed_minutes_ago' => 120,
            'lines' => [['Grilled Salmon', 1], ['Lentil Soup', 1]],
            'changes' => [[OrderStatus::Confirmed, 118], [OrderStatus::Cancelled, 109, 'The guest called to cancel the order.']],
        ],
        [
            'room' => '301',
            'placed_minutes_ago' => 90,
            'lines' => [['Mint Lemonade', 3], ['French Fries', 1]],
            'changes' => [[OrderStatus::Confirmed, 88], [OrderStatus::Delivered, 76]],
        ],
        [
            'room' => '104',
            'placed_minutes_ago' => 45,
            'notes' => 'Please call the room before delivery.',
            'lines' => [['Chicken Burger', 1, 'No pickles.'], ['French Fries', 1]],
            'changes' => [[OrderStatus::Confirmed, 43], [OrderStatus::Ready, 14], [OrderStatus::OutForDelivery, 4]],
        ],
        [
            'room' => '204',
            'placed_minutes_ago' => 30,
            'lines' => [['Beef Lasagna', 1], ['Caesar Salad', 1, 'Dressing on the side.']],
            'changes' => [[OrderStatus::Confirmed, 28], [OrderStatus::Preparing, 25], [OrderStatus::Ready, 3]],
        ],
        [
            'room' => '205',
            'placed_minutes_ago' => 20,
            'lines' => [['Club Sandwich', 2], ['Garlic Bread', 1]],
            'changes' => [[OrderStatus::Confirmed, 18], [OrderStatus::Preparing, 15]],
        ],
        [
            'room' => '102',
            'placed_minutes_ago' => 12,
            'lines' => [['Veggie Wrap', 1], ['Om Ali', 1]],
            'changes' => [[OrderStatus::Confirmed, 10]],
        ],
        [
            'room' => '103',
            'placed_minutes_ago' => 6,
            'notes' => 'Please bring extra napkins.',
            'lines' => [['Margherita Pizza', 1], ['Four Cheese Pizza', 1], ['Still Water', 2]],
            'changes' => [],
        ],
        [
            'room' => '201',
            'placed_minutes_ago' => 2,
            'lines' => [['Foul Medames', 2], ['Butter Croissant', 1, 'Warmed, please.']],
            'changes' => [],
        ],
    ];

    public function run(ChangeOrderStatus $changeOrderStatus): void
    {
        $rooms = Room::query()->get()->keyBy('room_number');
        $menuItems = MenuItem::withTrashed()->get()->keyBy('name');
        $orderOperator = User::query()->where('role', StaffRole::OrderOperator)->first()
            ?? throw new RuntimeException('The demo orders need an order operator. Run DemoStaffSeeder first.');

        $previousTestNow = Carbon::getTestNow();
        $now = Carbon::now();

        try {
            foreach (self::ORDERS as $orderData) {
                $room = $rooms->get($orderData['room'])
                    ?? throw new RuntimeException("The demo orders need room {$orderData['room']}. Run DemoRoomSeeder first.");

                Carbon::setTestNow($now->copy()->subMinutes($orderData['placed_minutes_ago']));

                $order = $this->placeOrder($room, $orderData['lines'], $orderData['notes'] ?? null, $menuItems);

                if ($orderData['changes'] === []) {
                    OrderPlaced::dispatch($order);
                }

                foreach ($orderData['changes'] as $change) {
                    [$status, $minutesAgo, $reason] = $change + [2 => null];

                    Carbon::setTestNow($now->copy()->subMinutes($minutesAgo));

                    $changeOrderStatus->execute($order, $status, $orderOperator, $reason);
                }
            }
        } finally {
            Carbon::setTestNow($previousTestNow);
        }
    }

    /**
     * Saves an order the way PlaceOrder does, but without a tablet, because no demo room has one.
     *
     * @param  list<array{0: string, 1: int, 2?: string}>  $lines
     * @param  Collection<string, MenuItem>  $menuItems
     */
    private function placeOrder(Room $room, array $lines, ?string $notes, Collection $menuItems): Order
    {
        $orderItems = array_map(function (array $line) use ($menuItems): array {
            [$itemName, $quantity] = $line;

            $menuItem = $menuItems->get($itemName)
                ?? throw new RuntimeException("The demo orders need the menu item [{$itemName}]. Run DemoMenuSeeder first.");

            return [
                'menu_item_id' => $menuItem->id,
                'name_snapshot' => $menuItem->name,
                'unit_price_snapshot' => $menuItem->price,
                'quantity' => $quantity,
                'line_total' => $menuItem->price * $quantity,
                'notes' => $line[2] ?? null,
            ];
        }, $lines);

        $subtotal = array_sum(array_column($orderItems, 'line_total'));

        $order = Order::query()->create([
            'room_id' => $room->id,
            'status' => OrderStatus::Pending,
            'currency' => Money::currency(),
            'subtotal' => $subtotal,
            'tax_amount' => 0,
            'service_charge' => 0,
            'delivery_fee' => 0,
            'total' => $subtotal,
            'notes' => $notes,
            'expected_preparation_minutes' => FoodOrderingSetting::current()
                ->expectedPreparationMinutes($menuItems->toBase()->only(array_column($lines, 0))),
        ]);

        $order->items()->createMany($orderItems);

        $order->statusHistories()->create([
            'old_status' => null,
            'new_status' => OrderStatus::Pending,
        ]);

        return $order;
    }
}
