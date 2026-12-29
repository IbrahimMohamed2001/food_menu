<?php

use App\Models\User;
use Database\Seeders\DemoStaffSeeder;
use Illuminate\Support\Facades\Storage;
use Modules\Menu\Database\Seeders\DemoMenuSeeder;
use Modules\Menu\Models\MenuItem;
use Modules\Ordering\Database\Seeders\DemoOrderSeeder;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderStatusHistory;
use Modules\Rooms\Database\Seeders\DemoRoomSeeder;

it('dates each order and status change relative to now, then restores the clock', function () {
    Storage::fake('public');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);
    $this->travelTo('2026-11-20 12:00:00');

    $this->seed(DemoOrderSeeder::class);

    $oldestOrder = Order::query()->oldest('id')->first();
    expect($oldestOrder->created_at->toDateTimeString())->toBe('2026-11-17 12:00:00');
    expect($oldestOrder->statusHistories->map(fn (OrderStatusHistory $history): array => [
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
    expect($oldestOrder->expected_preparation_minutes)->toBe(MenuItem::query()->where('name', 'Full Breakfast')->sole()->preparation_minutes);
    expect(now()->toDateTimeString())->toBe('2026-11-20 12:00:00');
});

it('notifies staff of the pending orders only', function () {
    Storage::fake('public');
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class, DemoMenuSeeder::class]);

    $this->seed(DemoOrderSeeder::class);

    $pendingOrderIds = Order::query()->where('status', OrderStatus::Pending)->pluck('id');
    expect($pendingOrderIds)->toHaveCount(2);
    expect(User::query()->where('email', 'orders@example.com')->sole()->notifications->pluck('data.title')->all())
        ->toEqualCanonicalizing($pendingOrderIds->map(fn (int $id): string => "New order #{$id}")->all());
});

it('stops with a message naming the missing seeder when the demo menu is absent', function () {
    $this->seed([DemoStaffSeeder::class, DemoRoomSeeder::class]);

    expect(fn () => $this->artisan('db:seed', ['--class' => DemoOrderSeeder::class])->run())
        ->toThrow(RuntimeException::class, 'Run DemoMenuSeeder first.');

    $this->assertDatabaseEmpty('orders');
});
