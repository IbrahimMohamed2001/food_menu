<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Menu\Filament\Resources\MenuCategories\MenuCategoryResource;
use Modules\Menu\Filament\Resources\MenuCategories\Pages\CreateMenuCategory;
use Modules\Menu\Filament\Resources\MenuItems\MenuItemResource;
use Modules\Menu\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use Modules\Menu\Filament\Resources\MenuItems\Pages\EditMenuItem;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;

it('returns 403 to order operators on both menu screens', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    $this->get(MenuCategoryResource::getUrl('index'))->assertForbidden();
    $this->get(MenuItemResource::getUrl('index'))->assertForbidden();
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
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MenuCategory::where('name', 'Drinks')->sole()->sort_order)->toBe(5);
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
        ->assertFormSet(['price' => '125.50']);
});

it('archives and restores an item without deleting it', function () {
    $this->actingAs(User::factory()->menuManager()->create());
    $item = MenuItem::factory()->create();

    Livewire::test(EditMenuItem::class, ['record' => $item->getRouteKey()])
        ->callAction('delete');

    expect($item->fresh())->toBeNull()
        ->and(MenuItem::withTrashed()->find($item->id)->trashed())->toBeTrue();

    Livewire::test(EditMenuItem::class, ['record' => $item->getRouteKey()])
        ->callAction('restore');

    expect(MenuItem::find($item->id))->toBeNull()
        ->and(MenuItem::withTrashed()->find($item->id)->trashed())->toBeTrue();
});
