<?php

namespace Modules\Menu\Database\Seeders;

use App\Support\Money;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\File as Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;

/**
 * Builds the demo menu from demo/data.json and the photos in demo/categories and demo/items.
 *
 * The file lists categories in display order, each with its items in display order. An item
 * listed in several categories shares its id in the file and is created once. A photo is
 * found by the snake_case name of its category or item (Fish & Chips → fish_chips.jpg).
 */
class DemoMenuSeeder extends Seeder
{
    use WithoutModelEvents;

    private const DEMO_DIRECTORY = __DIR__.'/demo';

    public function run(): void
    {
        /** @var array{currency: string, categories: list<array{name: string, active?: bool, items: list<array<string, mixed>>}>} $menu */
        $menu = json_decode(Filesystem::get(self::DEMO_DIRECTORY.'/data.json'), true, flags: JSON_THROW_ON_ERROR);

        $currency = Money::currency();

        if ($menu['currency'] !== $currency) {
            $this->command?->warn("The demo prices are in {$menu['currency']} but are seeded as amounts in {$currency}, the installation's currency.");
        }

        /** @var array<int, MenuItem> $itemsByDemoId */
        $itemsByDemoId = [];

        foreach ($menu['categories'] as $categoryPosition => $categoryData) {
            $category = MenuCategory::query()->create([
                'name' => $categoryData['name'],
                'image' => $this->storeImage('categories', 'menu-categories', $categoryData['name']),
                'sort_order' => $categoryPosition + 1,
                'is_active' => $categoryData['active'] ?? true,
            ]);

            foreach ($categoryData['items'] as $itemPosition => $itemData) {
                $item = $itemsByDemoId[$itemData['id']] ??= $this->createItem($itemData);

                $category->items()->attach($item, ['sort_order' => $itemPosition + 1]);
            }
        }
    }

    /**
     * @param  array{name: string, description: string|null, price: int|float, preparation_minutes: int|null, available: bool, archived?: bool}  $itemData
     */
    private function createItem(array $itemData): MenuItem
    {
        $item = MenuItem::query()->create([
            'name' => $itemData['name'],
            'description' => $itemData['description'],
            'image' => $this->storeImage('items', 'menu-items', $itemData['name']),
            'price' => Money::toMinor((string) $itemData['price']),
            'is_available' => $itemData['available'],
            'preparation_minutes' => $itemData['preparation_minutes'],
        ]);

        if ($itemData['archived'] ?? false) {
            $item->delete();
        }

        return $item;
    }

    /**
     * Copies a demo photo to the public disk, where the admin panel stores uploads.
     *
     * The stored name is fixed, so seeding again overwrites the photo instead of adding a copy.
     */
    private function storeImage(string $demoFolder, string $diskDirectory, string $name): ?string
    {
        $photoName = Str::slug($name, '_').'.jpg';
        $source = self::DEMO_DIRECTORY."/{$demoFolder}/{$photoName}";

        if (! Filesystem::exists($source)) {
            return null;
        }

        return Storage::disk('public')->putFileAs($diskDirectory, new File($source), "demo-{$photoName}") ?: null;
    }
}
