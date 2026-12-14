<?php

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Models\Order;

it('seeds a staff account for every role, rooms without tablets, and orders in every status', function () {
    Storage::fake('public');

    $this->seed();

    $staff = User::query()->orderBy('role')->get();
    expect($staff->pluck('role')->all())->toBe([StaffRole::Admin, StaffRole::MenuManager, StaffRole::OrderOperator])
        ->and($staff->every(fn (User $staffMember): bool => Hash::check('password', $staffMember->password)))->toBeTrue();
    $this->assertDatabaseEmpty('devices');
    expect(Order::query()->distinct()->orderBy('status')->pluck('status')->all())->toBe([
        OrderStatus::Cancelled,
        OrderStatus::Confirmed,
        OrderStatus::Delivered,
        OrderStatus::OutForDelivery,
        OrderStatus::Pending,
        OrderStatus::Preparing,
        OrderStatus::Ready,
        OrderStatus::Rejected,
    ]);
});

it('refuses to seed in production, even with --force', function () {
    $this->app['env'] = 'production';

    expect(fn () => $this->artisan('db:seed', ['--force' => true])->run())
        ->toThrow(RuntimeException::class, 'Demo data is never seeded in production.');

    $this->assertDatabaseEmpty('users');
});
