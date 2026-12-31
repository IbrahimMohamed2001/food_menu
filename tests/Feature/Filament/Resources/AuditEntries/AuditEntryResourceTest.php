<?php

use App\Enums\AuditArea;
use App\Filament\Resources\AuditEntries\AuditEntryResource;
use App\Filament\Resources\AuditEntries\Pages\ListAuditEntries;
use App\Models\AuditEntry;
use App\Models\User;
use Livewire\Livewire;

it('returns 403 to staff who are not administrators', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(AuditEntryResource::getUrl())->assertForbidden();
})->with(['menuManager', 'orderOperator']);

it('lists who changed what, the newest first', function () {
    $admin = User::factory()->admin()->create(['name' => 'Mona']);
    AuditEntry::query()->delete();
    $older = AuditEntry::factory()->create(['description' => 'Added room 305']);
    $newer = AuditEntry::factory()->by($admin)->create(['description' => 'Deleted room 305']);
    $this->actingAs($admin);

    Livewire::test(ListAuditEntries::class)
        ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
        ->assertSeeTextInOrder(['Entries are kept for 6 months', 'Mona', 'Deleted room 305', 'On the server', 'Added room 305']);
});

it('filters by staff member', function () {
    $admin = User::factory()->admin()->create();
    $matching = AuditEntry::factory()->by($admin)->create();
    $other = AuditEntry::factory()->by(User::factory()->create())->create();
    $this->actingAs($admin);

    Livewire::test(ListAuditEntries::class)
        ->filterTable('user_id', $admin->id)
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$other]);
});

it('filters by area', function () {
    $this->actingAs(User::factory()->admin()->create());
    $matching = AuditEntry::factory()->create(['area' => AuditArea::Rooms]);
    $other = AuditEntry::factory()->create(['area' => AuditArea::Menu]);

    Livewire::test(ListAuditEntries::class)
        ->filterTable('area', AuditArea::Rooms->value)
        ->assertCanSeeTableRecords([$matching])
        ->assertCanNotSeeTableRecords([$other]);
});

it('separates the orders from the other changes', function (string $tab, array $expectedAreas) {
    $this->actingAs(User::factory()->admin()->create());
    AuditEntry::query()->delete();
    $entries = collect([AuditArea::Orders, AuditArea::Menu, AuditArea::Ordering])
        ->mapWithKeys(fn (AuditArea $area): array => [$area->value => AuditEntry::factory()->create(['area' => $area])]);

    Livewire::test(ListAuditEntries::class)
        ->set('activeTab', $tab)
        ->assertCanSeeTableRecords($entries->only($expectedAreas))
        ->assertCanNotSeeTableRecords($entries->except($expectedAreas));
})->with([
    'all' => ['all', ['orders', 'menu', 'ordering']],
    'orders' => ['orders', ['orders']],
    'other changes' => ['other', ['menu', 'ordering']],
]);

it('filters by date on the hotel\'s clock, both dates included', function (array $dates, array $expectedTimes) {
    config(['app.display_timezone' => 'Africa/Cairo']);
    $this->actingAs(User::factory()->admin()->create());
    AuditEntry::query()->delete();
    // Midnight in Cairo is 22:00 UTC the day before.
    $entries = collect(['2026-12-19 21:59:59', '2026-12-19 22:00:00', '2026-12-20 21:59:59', '2026-12-20 22:00:00'])
        ->mapWithKeys(fn (string $time): array => [$time => AuditEntry::factory()->create(['created_at' => $time])]);

    Livewire::test(ListAuditEntries::class)
        ->filterTable('created_at', $dates)
        ->assertCanSeeTableRecords($entries->only($expectedTimes))
        ->assertCanNotSeeTableRecords($entries->except($expectedTimes));
})->with([
    'one day' => [['from' => '2026-12-20', 'until' => '2026-12-20'], ['2026-12-19 22:00:00', '2026-12-20 21:59:59']],
    'from a day' => [['from' => '2026-12-21', 'until' => null], ['2026-12-20 22:00:00']],
    'until a day' => [['from' => null, 'until' => '2026-12-19'], ['2026-12-19 21:59:59']],
]);

it('ignores a date in the address that is not a date', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(AuditEntryResource::getUrl().'?filters[created_at][from]=nonsense')->assertOk();
});
