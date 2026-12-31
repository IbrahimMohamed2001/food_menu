<?php

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Support\Facades\Storage;
use Modules\Menu\Database\Seeders\DemoMenuSeeder;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Database\Seeders\DemoOrderSeeder;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Ordering\Models\OrderStatusHistory;
use Modules\Rooms\Database\Seeders\DemoRoomSeeder;
use Modules\Rooms\Models\Room;

/**
 * Seeds the demo orders with fewer days of history than the full demo, to keep the tests fast.
 */
function seedDemoOrders(int $days): void
{
    app(DemoOrderSeeder::class)->setContainer(app())(['days' => $days]);
}

it('dates each order and status change relative to now, then restores the clock', function () {
    Storage::fake('public');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);
    $this->travelTo('2026-11-20 12:00:00');

    seedDemoOrders(days: 1);

    $order = Order::query()->whereRelation('room', 'room_number', '105')->where('created_at', '2026-11-17 12:00:00')->sole();
    expect($order->statusHistories->map(fn (OrderStatusHistory $history): array => [
        $history->new_status,
        $history->created_at->toDateTimeString(),
        $history->changedByUser?->email,
    ])->all())->toBe([
        [OrderStatus::Pending, '2026-11-17 12:00:00', null],
        [OrderStatus::Confirmed, '2026-11-17 12:03:00', 'orders@example.com'],
        [OrderStatus::Preparing, '2026-11-17 12:08:00', 'orders@example.com'],
        [OrderStatus::OutForDelivery, '2026-11-17 12:24:00', 'orders@example.com'],
        [OrderStatus::Delivered, '2026-11-17 12:30:00', 'orders@example.com'],
    ]);
    expect($order->expected_preparation_minutes)->toBe(MenuItem::query()->where('name', 'Full Breakfast')->sole()->preparation_minutes);
    expect(now()->toDateTimeString())->toBe('2026-11-20 12:00:00');
});

it('notifies staff of the pending orders only', function () {
    Storage::fake('public');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);

    seedDemoOrders(days: 1);

    $pendingOrderIds = Order::query()->where('status', OrderStatus::Pending)->pluck('id');
    expect($pendingOrderIds)->toHaveCount(2);
    expect(User::query()->where('email', 'orders@example.com')->sole()->notifications->pluck('data.title')->all())
        ->toEqualCanonicalizing($pendingOrderIds->map(fn (int $id): string => "New order #{$id}")->all());
});

it('numbers the orders and the audit entries in the order they happened', function () {
    Storage::fake('public');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);

    seedDemoOrders(days: 4);

    foreach ([Order::class, AuditEntry::class] as $model) {
        $times = $model::query()->oldest('id')->toBase()->pluck('created_at');
        expect($times->count())->toBeGreaterThan(20)
            ->and($times->all())->toBe($times->sort()->values()->all());
    }

    expect(AuditEntry::query()->whereNull('user_id')->exists())->toBeFalse();
});

it('orders nothing that the audit log says was sold out, paused or priced differently', function () {
    Storage::fake('public');
    $this->travelTo('2026-11-20 12:00:00');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);

    seedDemoOrders(days: 20);

    // Replays the audit log and checks each order against what it says up to then.
    $entries = AuditEntry::query()->whereNot('area', AuditArea::Orders)->oldest('id')->get();
    $soldOut = [];
    $isPaused = false;
    $salmonPrice = 22500;
    $soldOutCount = 0;

    foreach (OrderItem::query()->with('order')->oldest('id')->get() as $line) {
        while ($entries->isNotEmpty() && $entries->first()->created_at->lessThanOrEqualTo($line->order->created_at)) {
            $description = $entries->shift()->description;

            if (preg_match('/^Marked (.+) (sold out|available)$/', $description, $match)) {
                $soldOut[$match[1]] = $match[2] === 'sold out';
                $soldOutCount += $soldOut[$match[1]] ? 1 : 0;
            }

            $isPaused = match (true) {
                str_starts_with($description, 'Paused ordering') => true,
                $description === 'Resumed ordering' => false,
                default => $isPaused,
            };

            if (str_starts_with($description, 'Changed the price of Grilled Salmon')) {
                $salmonPrice = 24000;
            }
        }

        expect($soldOut[$line->name_snapshot] ?? false)->toBeFalse("{$line->name_snapshot} was sold out for order #{$line->order_id}")
            ->and($isPaused)->toBeFalse("Ordering was paused for order #{$line->order_id}");

        if ($line->name_snapshot === 'Grilled Salmon') {
            expect($line->unit_price_snapshot)->toBe($salmonPrice);
        }
    }

    expect($soldOutCount)->toBeGreaterThan(5)
        ->and($salmonPrice)->toBe(24000)
        ->and(AuditEntry::query()->where('description', 'Resumed ordering')->exists())->toBeTrue();
});

it('leaves the menu, the rooms and the staff as the other demo seeders made them', function () {
    Storage::fake('public');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);
    $snapshot = fn (): array => [
        MenuItem::withTrashed()->orderBy('id')->get()->map(fn (MenuItem $item): array => [
            ...$item->only(['name', 'price', 'is_available', 'preparation_minutes', 'description']), $item->trashed(),
        ])->all(),
        Room::query()->orderBy('id')->get(['room_number', 'is_active'])->toArray(),
        User::query()->orderBy('id')->get(['email', 'role'])->toArray(),
    ];
    $before = $snapshot();

    seedDemoOrders(days: 60);

    expect($snapshot())->toBe($before);
});

it('stops with a message naming the missing seeder when the demo menu is absent', function () {
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class]);

    expect(fn () => $this->artisan('db:seed', ['--class' => DemoOrderSeeder::class])->run())
        ->toThrow(RuntimeException::class, 'Run DemoMenuSeeder first.');

    $this->assertDatabaseEmpty('orders');
});
