<?php

namespace Modules\Ordering\Database\Seeders;

use App\Enums\StaffRole;
use App\Models\User;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Actions\ChangeOrderStatus;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\FoodOrderingSetting;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Support\OrderPricing;
use Modules\Rooms\Models\Room;
use RuntimeException;

/**
 * The demo hotel at work: its staff, rooms and menu as they are at the time on the clock, and what
 * staff and guests do with them.
 *
 * Changes go through the application's own actions and model observers, so every history and audit
 * entry is one the application could have produced.
 */
final class DemoHotel
{
    private const string ADMIN = 'admin@example.com';

    private const string MENU_MANAGER = 'menu@example.com';

    /** Works nights, and covers for the others. */
    private const string NIGHT_OPERATOR = 'orders@example.com';

    private const string MORNING_OPERATOR = 'emily@example.com';

    private const string EVENING_OPERATOR = 'james@example.com';

    /** @var Collection<string, User> */
    private Collection $staff;

    /** @var Collection<string, Room> */
    private Collection $rooms;

    /** @var Collection<string, MenuItem> */
    private Collection $menuItems;

    public function __construct(private readonly ChangeOrderStatus $changeOrderStatus)
    {
        $this->staff = User::query()->get()->keyBy('email');
        $this->rooms = Room::query()->orderBy('id')->get()->keyBy('room_number');
        $this->menuItems = MenuItem::withTrashed()->get()->keyBy('name');
    }

    public function admin(): User
    {
        return $this->staffMember(self::ADMIN);
    }

    public function menuManager(): User
    {
        return $this->staffMember(self::MENU_MANAGER);
    }

    public function eveningOperator(): User
    {
        return $this->staffMember(self::EVENING_OPERATOR);
    }

    /**
     * Emily works from 7:00 to 15:00 except on Tuesdays, and James from 15:00 to 23:00 except on Wednesdays.
     */
    public function operatorOnShift(): User
    {
        $now = now(config('app.display_timezone'));

        $operator = $this->staffMember(match (true) {
            $now->hour >= 7 && $now->hour < 15 && ! $now->isTuesday() => self::MORNING_OPERATOR,
            $now->hour >= 15 && $now->hour < 23 && ! $now->isWednesday() => self::EVENING_OPERATOR,
            default => self::NIGHT_OPERATOR,
        });

        return $operator->role === StaffRole::OrderOperator ? $operator : $this->staffMember(self::NIGHT_OPERATOR);
    }

    public function room(string $roomNumber): Room
    {
        return $this->rooms->get($roomNumber)
            ?? throw new RuntimeException("The demo orders need room {$roomNumber}. Run DemoRoomSeeder first.");
    }

    /**
     * @return list<Room>
     */
    public function activeRooms(): array
    {
        return $this->rooms->where('is_active', true)->values()->all();
    }

    public function item(string $name): MenuItem
    {
        return $this->menuItems->get($name)
            ?? throw new RuntimeException("The demo orders need the menu item [{$name}]. Run DemoMenuSeeder first.");
    }

    public function isOrderable(string $itemName): bool
    {
        $item = $this->item($itemName);

        return $item->is_available && ! $item->trashed();
    }

    /**
     * Makes a change as this staff member, so the audit log records it under their name.
     *
     * @param  Closure(): mixed  $change
     */
    public function as(User $staffMember, Closure $change): void
    {
        $guard = Auth::guard('web');
        $previousUser = $guard->hasUser() ? $guard->user() : null;

        $guard->setUser($staffMember);

        try {
            $change();
        } finally {
            $previousUser === null ? $guard->forgetUser() : $guard->setUser($previousUser);
        }
    }

    /**
     * Saves an order the way PlaceOrder does, but without a tablet, because no demo room has one.
     *
     * @param  list<array{0: string, 1: int, 2?: string}>  $lines  item name, quantity and note
     */
    public function placeOrder(Room $room, array $lines, ?string $notes = null): Order
    {
        $settings = FoodOrderingSetting::current();

        $orderItems = array_map(function (array $line): array {
            $menuItem = $this->item($line[0]);

            return [
                'menu_item_id' => $menuItem->id,
                'name_snapshot' => $menuItem->name,
                'unit_price_snapshot' => $menuItem->price,
                'quantity' => $line[1],
                'line_total' => $menuItem->price * $line[1],
                'notes' => $line[2] ?? null,
            ];
        }, $lines);

        $order = Order::query()->create([
            'room_id' => $room->id,
            'status' => OrderStatus::Pending,
            'currency' => Money::currency(),
            ...(new OrderPricing($settings))->totals(array_sum(array_column($orderItems, 'line_total')))->toOrderAttributes(),
            'notes' => $notes,
            'expected_preparation_minutes' => $settings->expectedPreparationMinutes(
                $this->menuItems->toBase()->only(array_column($lines, 0)),
            ),
        ]);

        $order->items()->createMany($orderItems);

        $order->statusHistories()->create([
            'old_status' => null,
            'new_status' => OrderStatus::Pending,
        ]);

        return $order;
    }

    public function moveOrder(Order $order, OrderStatus $status, ?string $reason = null): void
    {
        $this->changeOrderStatus->execute($order, $status, $this->operatorOnShift(), $reason);
    }

    private function staffMember(string $email): User
    {
        return $this->staff->get($email)
            ?? throw new RuntimeException("The demo orders need the staff account {$email}. Run DemoStaffSeeder first.");
    }
}
