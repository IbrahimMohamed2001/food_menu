<?php

use App\Models\User;
use App\Support\WeeklyHours;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;
use Modules\Menu\Filament\Resources\MenuCategories\MenuCategoryResource;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\CreateMenuCategory;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\EditMenuCategory;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\ListMenuCategories;
use Modules\Menu\Filament\Resources\MenuCategories\RelationManagers\ItemsRelationManager;
use Modules\Menu\Filament\Resources\MenuItems\MenuItemResource;
use Modules\Menu\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use Modules\Menu\Filament\Resources\MenuItems\Pages\EditMenuItem;
use Modules\Menu\Filament\Resources\MenuItems\Pages\ListMenuItems;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;

it('returns 403 to order operators on the categories screen and the item forms', function () {
    $item = MenuItem::factory()->create();
    $this->actingAs(User::factory()->orderOperator()->create());

    $this->get(MenuCategoryResource::getUrl('index'))->assertForbidden();
    $this->get(MenuItemResource::getUrl('create'))->assertForbidden();
    $this->get(MenuItemResource::getUrl('edit', ['record' => $item]))->assertForbidden();
});

it('lets order operators open the items list', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    $this->get(MenuItemResource::getUrl('index'))->assertOk();
});

it('offers order operators no way to create, edit or archive items', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    $item = MenuItem::factory()->create();

    $page = Livewire::test(ListMenuItems::class);

    $page->assertCanSeeTableRecords([$item])
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($item))
        ->assertActionHidden(TestAction::make('delete')->table($item));
});

it('lets order operators mark an item sold out from the items list', function () {
    $this->actingAs(User::factory()->orderOperator()->create());
    $item = MenuItem::factory()->create(['is_available' => true]);

    Livewire::test(ListMenuItems::class)
        ->call('updateTableColumnState', 'is_available', (string) $item->getKey(), false);

    $this->assertDatabaseHas('menu_items', ['id' => $item->id, 'is_available' => false]);
});

it('lets menu managers and administrators open the menu screens', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create());

    $this->get(MenuCategoryResource::getUrl('index'))->assertOk();
    $this->get(MenuItemResource::getUrl('index'))->assertOk();
})->with(['menuManager', 'admin']);

it('appends a new category to the end of the order', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    MenuCategory::factory()->create(['sort_order' => 4]);

    Livewire::test(CreateMenuCategory::class)
        ->fillForm(['name' => 'Drinks', 'is_active' => true])
        ->assertSchemaStateSet(['name' => 'Drinks'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MenuCategory::where('name', 'Drinks')->sole()->sort_order)->toBe(5);
});

it('creates a category that is served all day unless hours are set', function () {
    $this->actingAs(User::factory()->menuManager()->create());

    Livewire::test(CreateMenuCategory::class)
        ->fillForm(['name' => 'Drinks'])
        ->assertSchemaStateSet(['serving_hours.mode' => 'all_day'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MenuCategory::where('name', 'Drinks')->sole()->weeklyHours()->isAllDay())->toBeTrue();
});

it('creates a category with its serving hours', function () {
    $this->actingAs(User::factory()->menuManager()->create());

    Livewire::test(CreateMenuCategory::class)
        ->fillForm([
            'name' => 'Breakfast',
            'serving_hours.mode' => 'set_hours',
            'serving_hours.slots' => [
                ['every_day' => false, 'days' => ['7', '1', '2', '3', '4'], 'opens_at' => '06:30', 'closes_at' => '10:30'],
                ['every_day' => false, 'days' => ['5', '6'], 'opens_at' => '07:00', 'closes_at' => '11:30'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MenuCategory::where('name', 'Breakfast')->sole()->weeklyHours()->describe())
        ->toBe(['Sun–Thu 06:30–10:30', 'Fri, Sat 07:00–11:30']);
});

it('shows a category\'s serving hours on its form and replaces them', function () {
    $undoRepeaterFake = Repeater::fake();
    $this->actingAs(User::factory()->menuManager()->create());
    $category = MenuCategory::factory()->create();
    $category->replaceHours(new WeeklyHours([['days' => [5, 6], 'opens_at' => '22:00', 'closes_at' => '02:00']]));

    Livewire::test(EditMenuCategory::class, ['record' => $category->getRouteKey()])
        ->assertSchemaStateSet([
            'serving_hours.mode' => 'set_hours',
            'serving_hours.slots' => [['every_day' => false, 'days' => ['5', '6'], 'opens_at' => '22:00', 'closes_at' => '02:00']],
        ])
        ->assertSee('On the next day.')
        ->fillForm(['serving_hours.slots' => [['every_day' => true, 'opens_at' => '21:00', 'closes_at' => '01:00']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->refresh()->weeklyHours()->describe())->toBe(['Every day 21:00–01:00']);
    $undoRepeaterFake();
});

it('removes a category\'s serving hours when it is set back to all day', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $category = MenuCategory::factory()->create();
    $category->replaceHours(new WeeklyHours([['days' => [5], 'opens_at' => '22:00', 'closes_at' => '02:00']]));

    Livewire::test(EditMenuCategory::class, ['record' => $category->getRouteKey()])
        ->fillForm(['serving_hours.mode' => 'all_day'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseEmpty('menu_category_hours');
});

it('refuses serving hours that say nothing', function (array $slots, array $errors) {
    $undoRepeaterFake = Repeater::fake();
    $this->actingAs(User::factory()->menuManager()->create());

    Livewire::test(CreateMenuCategory::class)
        ->fillForm(['name' => 'Breakfast', 'serving_hours.mode' => 'set_hours', 'serving_hours.slots' => $slots])
        ->call('create')
        ->assertHasFormErrors($errors);

    $this->assertDatabaseEmpty('menu_categories');
    $undoRepeaterFake();
})->with([
    'no time slot' => [[], ['serving_hours.slots' => 'min']],
    'no days' => [[['every_day' => false, 'days' => [], 'opens_at' => '06:30', 'closes_at' => '10:30']], ['serving_hours.slots.0.days' => 'required']],
    'no closing time' => [[['every_day' => true, 'opens_at' => '06:30', 'closes_at' => null]], ['serving_hours.slots.0.closes_at' => 'required']],
    'closing as it opens' => [[['every_day' => true, 'opens_at' => '06:30', 'closes_at' => '06:30']], ['serving_hours.slots.0.closes_at' => 'The closing time must differ from the opening time.']],
]);

it('lists each category\'s serving hours and whether it is open now', function () {
    config(['app.display_timezone' => 'UTC']);
    $this->actingAs(User::factory()->menuManager()->create());
    $breakfast = MenuCategory::factory()->create();
    $breakfast->replaceHours(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '06:30', 'closes_at' => '10:30']]));
    $drinks = MenuCategory::factory()->create();
    $kids = MenuCategory::factory()->inactive()->create();
    $this->travelTo('2026-11-23 12:00:00');

    Livewire::test(ListMenuCategories::class)
        ->assertTableColumnStateSet('serving_hours', ['Every day 06:30–10:30'], $breakfast)
        ->assertTableColumnStateSet('open_now', 'Closed', $breakfast)
        ->assertTableColumnStateSet('serving_hours', ['All day'], $drinks)
        ->assertTableColumnStateSet('open_now', 'Open', $drinks)
        ->assertTableColumnStateSet('open_now', 'Inactive', $kids);
});

it('stores the item price in minor units and shows it back as a decimal', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $category = MenuCategory::factory()->create();

    Livewire::test(CreateMenuItem::class)
        ->fillForm([
            'name' => 'Dessert Box',
            'price' => '125.50',
            'categories' => [$category->id],
            'is_available' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = MenuItem::where('name', 'Dessert Box')->sole();

    expect($item->price)->toBe(12550)
        ->and($item->categories->pluck('id')->all())->toBe([$category->id]);

    Livewire::test(EditMenuItem::class, ['record' => $item->getRouteKey()])
        ->assertSchemaStateSet(['price' => '125.50']);
});

it('attaches an item to a category from the category screen', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $category = MenuCategory::factory()->create();
    $item = MenuItem::factory()->create();

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $category,
        'pageClass' => EditMenuCategory::class,
    ])
        ->callAction(TestAction::make('attach')->table(), ['recordId' => [$item->id]])
        ->assertHasNoFormErrors();

    expect($category->items()->pluck('menu_items.id')->all())->toBe([$item->id]);
});

it('rejects attaching an item that is already in the category', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $item = MenuItem::factory()->create();
    $category = MenuCategory::factory()->hasAttached($item, [], 'items')->create();

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $category,
        'pageClass' => EditMenuCategory::class,
    ])
        ->callAction(TestAction::make('attach')->table(), ['recordId' => [$item->id]])
        ->assertHasFormErrors(['recordId.0']);

    expect($category->items()->count())->toBe(1);
});

it('archives and restores an item without deleting it', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $item = MenuItem::factory()->create();

    Livewire::test(EditMenuItem::class, ['record' => $item->getRouteKey()])
        ->callAction('delete');

    expect(MenuItem::find($item->id))->toBeNull()
        ->and(MenuItem::withTrashed()->find($item->id)->trashed())->toBeTrue();

    Livewire::test(EditMenuItem::class, ['record' => $item->getRouteKey()])
        ->callAction('restore');

    expect(MenuItem::find($item->id))->not->toBeNull();
});
