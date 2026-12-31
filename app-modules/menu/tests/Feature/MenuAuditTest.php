<?php

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use App\Support\Money;
use App\Support\WeeklyHours;
use Livewire\Livewire;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\EditMenuCategory;
use Modules\Menu\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use Modules\Menu\Filament\Resources\MenuItems\Pages\EditMenuItem;
use Modules\Menu\Filament\Resources\MenuItems\Pages\ListMenuItems;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;

it('records each changed field of an item, with the staff member', function () {
    $menuManager = User::factory()->menuManager()->create();
    $this->actingAs($menuManager);
    $item = MenuItem::factory()->create(['name' => 'Fruit Salad', 'price' => 6000, 'preparation_minutes' => null]);

    $trail = auditTrailOf(fn () => Livewire::test(EditMenuItem::class, ['record' => $item->getRouteKey()])
        ->fillForm(['name' => 'Fresh Fruit Salad', 'price' => '65', 'preparation_minutes' => 10])
        ->call('save')
        ->assertHasNoFormErrors());

    expect($trail)->toBe([
        'Renamed the item Fruit Salad to Fresh Fruit Salad',
        sprintf('Changed the price of Fresh Fruit Salad from %s to %s', Money::format(6000), Money::format(6500)),
        'Changed the preparation time of Fresh Fruit Salad from none to 10 min',
    ])->and(AuditEntry::query()->latest('id')->first())
        ->user_id->toBe($menuManager->id)
        ->area->toBe(AuditArea::Menu);
});

it('records an item marked sold out from the list, by an order operator', function () {
    $operator = User::factory()->orderOperator()->create();
    $this->actingAs($operator);
    $item = MenuItem::factory()->create(['name' => 'Om Ali', 'is_available' => true]);

    $trail = auditTrailOf(fn () => Livewire::test(ListMenuItems::class)
        ->call('updateTableColumnState', 'is_available', (string) $item->id, false));

    expect($trail)->toBe(['Marked Om Ali sold out'])
        ->and(AuditEntry::query()->latest('id')->first()->user_id)->toBe($operator->id);
});

it('records a new item and the categories it is added to', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $category = MenuCategory::factory()->create(['name' => 'Desserts']);

    $trail = auditTrailOf(fn () => Livewire::test(CreateMenuItem::class)
        ->fillForm(['name' => 'Om Ali', 'price' => '80', 'categories' => [$category->id]])
        ->call('create')
        ->assertHasNoFormErrors());

    expect($trail)->toBe([
        'Added the item Om Ali at '.Money::format(8000),
        'Added Om Ali to the category Desserts',
    ]);
});

it('records an item taken out of a category', function () {
    $item = MenuItem::factory()->create(['name' => 'Om Ali']);
    $category = MenuCategory::factory()->create(['name' => 'Desserts']);
    $category->items()->attach($item);

    expect(auditTrailOf(fn () => $category->items()->detach($item)))->toBe(['Removed Om Ali from the category Desserts']);
    $this->assertDatabaseEmpty('menu_category_menu_item');
});

it('tells archiving, restoring and deleting for good apart', function () {
    $item = MenuItem::factory()->create(['name' => 'Om Ali']);

    $trail = auditTrailOf(function () use ($item) {
        $item->delete();
        $item->restore();
        $item->forceDelete();
    });

    expect($trail)->toBe([
        'Archived the item Om Ali',
        'Restored the item Om Ali',
        'Deleted the item Om Ali for good',
    ]);
});

it('records a category\'s hours and its switch, but not hours saved unchanged', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $category = MenuCategory::factory()->create(['name' => 'Breakfast', 'is_active' => true]);
    $category->replaceHours(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '06:30', 'closes_at' => '10:30']]));

    $trailOfUnchangedHours = auditTrailOf(fn () => Livewire::test(EditMenuCategory::class, ['record' => $category->getRouteKey()])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors());
    $trailOfNewHours = auditTrailOf(fn () => $category->fresh()->replaceHours(new WeeklyHours([])));

    expect($trailOfUnchangedHours)->toBe(['Deactivated the category Breakfast'])
        ->and($trailOfNewHours)->toBe(['Changed the hours of the category Breakfast from Every day 06:30–10:30 to All day'])
        ->and($category->fresh()->weeklyHours()->isAllDay())->toBeTrue();
});
