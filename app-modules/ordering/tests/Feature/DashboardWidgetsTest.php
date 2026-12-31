<?php

use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Support\Money;
use Livewire\Livewire;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Widgets\BestSellers;
use Modules\Ordering\Filament\Widgets\BusiestHours;
use Modules\Ordering\Filament\Widgets\OrdersNow;
use Modules\Ordering\Filament\Widgets\SalesOverview;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;

it('shows order operators the order counts only, and administrators the sales too', function (string $role, bool $seesSales) {
    $this->actingAs(User::factory()->{$role}()->create());

    $dashboard = Livewire::test(Dashboard::class)->assertOk()->assertSeeLivewire(OrdersNow::class);

    foreach ([SalesOverview::class, BusiestHours::class, BestSellers::class] as $widget) {
        $seesSales ? $dashboard->assertSeeLivewire($widget) : $dashboard->assertDontSeeLivewire($widget);
    }
})->with([
    'order operator' => ['orderOperator', false],
    'administrator' => ['admin', true],
]);

it('returns 403 to staff opening a widget that is not theirs', function (string $role, string $widget) {
    $this->actingAs(User::factory()->{$role}()->create());

    Livewire::test($widget)->assertForbidden();
})->with([
    'order counts for menu managers' => ['menuManager', OrdersNow::class],
    'sales for order operators' => ['orderOperator', SalesOverview::class],
    'busiest hours for order operators' => ['orderOperator', BusiestHours::class],
    'best sellers for order operators' => ['orderOperator', BestSellers::class],
]);

it('shows how many orders are in each status and how many were delivered today', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    Order::factory()->count(3)->create();
    Order::factory()->inStatusSince(OrderStatus::Delivered, now())->create();

    Livewire::test(OrdersNow::class)
        ->assertSeeTextInOrder(['Pending', '3', 'Confirmed', '0', 'Preparing', '0', 'Ready', '0', 'Out for delivery', '0', 'Delivered today', '1']);
});

it('shows administrators the sales, the busiest hours and the best sellers', function () {
    $this->travelTo('2026-12-31 12:00:00');
    $this->actingAs(User::factory()->admin()->create());
    $order = Order::factory()->withStatus(OrderStatus::Delivered)->create(['subtotal' => 12000]);
    OrderItem::factory()->for($order)->create(['name_snapshot' => 'Om Ali', 'unit_price_snapshot' => 6000, 'quantity' => 2]);

    Livewire::test(SalesOverview::class)
        ->assertSeeTextInOrder(['Orders today', '1', 'Revenue today', Money::format(12000), 'Revenue in the last 7 days', Money::format(12000)]);
    Livewire::test(BusiestHours::class)->assertSeeText('12:00: 1');
    Livewire::test(BestSellers::class)->assertSeeTextInOrder(['Om Ali', '2', Money::format(12000)]);
});
