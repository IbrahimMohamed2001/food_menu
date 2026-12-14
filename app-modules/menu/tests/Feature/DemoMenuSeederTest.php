<?php

use Illuminate\Support\Facades\Storage;
use Modules\Menu\Database\Seeders\DemoMenuSeeder;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;

it('keeps the order of the demo file and creates an item listed in several categories once', function () {
    Storage::fake('public');

    $this->seed(DemoMenuSeeder::class);

    expect(MenuCategory::query()->orderBy('sort_order')->limit(3)->pluck('name')->all())
        ->toBe(['Mains', 'Breakfast', 'Pizza']);
    expect(MenuCategory::query()->where('name', 'Pizza')->sole()->items->pluck('name')->all())
        ->toBe(['Margherita Pizza', 'Pepperoni Pizza', 'Four Cheese Pizza']);
    expect(MenuItem::query()->where('name', 'Margherita Pizza')->sole()->categories->pluck('name')->sort()->values()->all())
        ->toBe(['Mains', 'Pizza']);
});

it('stores prices in minor units and copies each photo to the public disk', function () {
    Storage::fake('public');

    $this->seed(DemoMenuSeeder::class);

    expect(MenuItem::query()->where('name', 'Fish & Chips')->sole())
        ->price->toBe(19500)
        ->image->toBe('menu-items/demo-fish_chips.jpg');
    expect(MenuItem::query()->where('name', 'Still Water')->sole()->image)->toBeNull();
    expect(MenuCategory::query()->where('name', 'Baked goods')->sole()->image)->toBe('menu-categories/demo-baked_goods.jpg');
    Storage::disk('public')->assertExists(['menu-items/demo-fish_chips.jpg', 'menu-categories/demo-baked_goods.jpg']);
});

it('marks the inactive category, the sold-out items and the archived item of the demo file', function () {
    Storage::fake('public');

    $this->seed(DemoMenuSeeder::class);

    expect(MenuCategory::query()->where('is_active', false)->pluck('name')->all())->toBe(['Kids']);
    expect(MenuItem::query()->where('is_available', false)->orderBy('name')->pluck('name')->all())
        ->toBe(['Chocolate Fondant', 'Feteer Meshaltet', 'Fish & Chips']);
    expect(MenuItem::onlyTrashed()->pluck('name')->all())->toBe(['Mango Juice']);
});

it('warns when the installation uses a different currency from the demo prices', function () {
    Storage::fake('public');
    config(['app.currency' => 'USD']);

    $this->artisan('db:seed', ['--class' => DemoMenuSeeder::class])
        ->expectsOutputToContain('The demo prices are in EGP but are seeded as amounts in USD')
        ->assertSuccessful();
});
