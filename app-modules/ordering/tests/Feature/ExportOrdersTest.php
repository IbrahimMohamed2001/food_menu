<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Ordering\Enums\OrderStatus;
use Modules\Ordering\Filament\Resources\Orders\Actions\ExportOrdersAction;
use Modules\Ordering\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Ordering\Models\Order;
use Modules\Ordering\Models\OrderItem;
use Modules\Rooms\Models\Room;

/**
 * The rows of the downloaded file, without the byte order mark.
 *
 * @return list<list<string>>
 */
function exportedRows(Testable $page): array
{
    $content = base64_decode($page->effects['download']['content']);

    expect($content)->toStartWith("\u{FEFF}");

    return array_map(
        fn (string $line): array => str_getcsv($line, escape: ''),
        explode("\n", trim(substr($content, 3))),
    );
}

it('filters the list by room and by the date the order was placed', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    $room = Room::factory()->create();
    $matching = Order::factory()->for($room)->create(['created_at' => '2026-12-20 10:00:00']);
    $anotherDay = Order::factory()->for($room)->create(['created_at' => '2026-12-21 10:00:00']);
    $anotherRoom = Order::factory()->create(['created_at' => '2026-12-20 10:00:00']);

    Livewire::test(ListOrders::class)
        ->filterTable('room', $room->id)
        ->filterTable('created_at', ['from' => '2026-12-20', 'until' => '2026-12-20'])
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$anotherDay, $anotherRoom]);
});

it('hides the export from order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(ListOrders::class)->assertActionHidden(TestAction::make(ExportOrdersAction::class));
});

it('exports an order with its items, charges and times on the hotel\'s clock', function () {
    config(['app.name' => 'Nile Hotel', 'app.display_timezone' => 'Africa/Cairo']);
    $this->travelTo('2026-12-31 12:05:00');
    $this->actingAs(User::factory()->admin()->create());
    $order = Order::factory()
        ->for(Room::factory()->create(['room_number' => '305']))
        ->inStatusSince(OrderStatus::Delivered, now()->subHours(15))
        ->create([
            'subtotal' => 10050, 'service_charge' => 1206, 'service_charge_rate' => 1200, 'delivery_fee' => 2000,
            'tax_amount' => 1407, 'tax_rate' => 1400,
        ]);
    OrderItem::factory()->for($order)->create(['name_snapshot' => 'أم علي', 'quantity' => 2]);
    OrderItem::factory()->for($order)->create(['name_snapshot' => 'Club "Royal" Sandwich, large', 'quantity' => 1]);

    $page = Livewire::test(ListOrders::class)
        ->set('activeTab', 'delivered')
        ->callAction(ExportOrdersAction::class)
        ->assertFileDownloaded('nile-hotel-orders-2026-12-31-1405.csv');

    expect(exportedRows($page))->toBe([
        ['Order', 'Placed', 'Room', 'Status', 'Items', 'Subtotal', 'Service charge', 'Delivery fee', 'Tax', 'Tax included in prices', 'Total', 'Currency', 'Delivered', 'Reason'],
        [(string) $order->id, '2026-12-30 23:05', '305', 'Delivered', '2 × أم علي; 1 × Club "Royal" Sandwich, large', '100.50', '12.06', '20.00', '14.07', 'No', '146.63', 'EGP', '2026-12-30 23:05', ''],
    ]);
});

it('exports only the orders of the open tab that match the filters, oldest first', function () {
    $this->actingAs(User::factory()->admin()->create());
    $room = Room::factory()->create();
    $first = Order::factory()->for($room)->create();
    $second = Order::factory()->for($room)->create();
    Order::factory()->for($room)->withStatus(OrderStatus::Confirmed)->create();
    Order::factory()->create();

    $page = Livewire::test(ListOrders::class)
        ->set('activeTab', 'pending')
        ->filterTable('room', $room->id)
        ->callAction(ExportOrdersAction::class);

    expect(array_column(exportedRows($page), 0))->toBe(['Order', (string) $first->id, (string) $second->id]);
});

it('keeps a spreadsheet from running text as a formula', function () {
    $this->actingAs(User::factory()->admin()->create());
    Order::factory()->withStatus(OrderStatus::Cancelled)->create(['status_reason' => '=HYPERLINK("http://example.com")']);

    $page = Livewire::test(ListOrders::class)->set('activeTab', 'all')->callAction(ExportOrdersAction::class);

    expect(exportedRows($page)[1][13])->toBe('\'=HYPERLINK("http://example.com")');
});
