<?php

use App\Support\WeeklyHours;
use Modules\Menu\Models\MenuCategory;
use Modules\Menu\Models\MenuItem;
use Modules\Rooms\Models\Device;

function menuToken(): string
{
    return Device::factory()->create()->createToken('t')->plainTextToken;
}

it('returns ordering status, currency, categories and items', function () {
    $category = MenuCategory::factory()->create(['name' => 'Desserts']);
    $item = MenuItem::factory()->create(['name' => 'Dessert Box', 'price' => 12550, 'preparation_minutes' => 10]);
    $category->items()->attach($item);

    $this->withToken(menuToken())->getJson(route('api.v1.menu.show'))
        ->assertOk()
        ->assertJsonPath('data.ordering', ['enabled' => true, 'message' => null])
        ->assertJsonPath('data.currency', 'EGP')
        ->assertJsonPath('data.categories.0.name', 'Desserts')
        ->assertJsonPath('data.categories.0.item_ids', [$item->id])
        ->assertJsonPath('data.items.0.price.amount', 12550)
        ->assertJsonPath('data.items.0.price.formatted', "EGP\u{00A0}125.50")
        ->assertJsonPath('data.items.0.is_available', true)
        ->assertJsonPath('data.items.0.preparation_minutes', 10);
});

it('lists an item once even when it belongs to several categories, in each category\'s own order', function () {
    $desserts = MenuCategory::factory()->create(['sort_order' => 1]);
    $kids = MenuCategory::factory()->create(['sort_order' => 2]);
    $box = MenuItem::factory()->create();
    $salad = MenuItem::factory()->create();

    $desserts->items()->attach([$box->id => ['sort_order' => 1], $salad->id => ['sort_order' => 2]]);
    $kids->items()->attach([$box->id => ['sort_order' => 2], $salad->id => ['sort_order' => 1]]);

    $this->withToken(menuToken())->getJson(route('api.v1.menu.show'))
        ->assertOk()
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.categories.0.item_ids', [$box->id, $salad->id])
        ->assertJsonPath('data.categories.1.item_ids', [$salad->id, $box->id]);
});

it('links photos on the address the tablet used, not on APP_URL', function () {
    config(['app.url' => 'http://localhost', 'filesystems.disks.public.url' => 'http://localhost/storage']);
    $category = MenuCategory::factory()->create(['image' => 'menu-categories/desserts.webp']);
    $withPhoto = MenuItem::factory()->create(['image' => 'menu-items/dessert-box.webp']);
    $withoutPhoto = MenuItem::factory()->create(['image' => null]);
    $category->items()->attach([$withPhoto->id => ['sort_order' => 1], $withoutPhoto->id => ['sort_order' => 2]]);

    $response = $this->withToken(menuToken())
        ->getJson('https://192.168.1.20'.route('api.v1.menu.show', absolute: false));

    $response->assertOk()
        ->assertJsonPath('data.categories.0.image_url', 'https://192.168.1.20/storage/menu-categories/desserts.webp')
        ->assertJsonPath('data.items.0.image_url', 'https://192.168.1.20/storage/menu-items/dessert-box.webp')
        ->assertJsonPath('data.items.1.image_url', null);
});

it('orders categories by sort_order', function () {
    $second = MenuCategory::factory()->create(['sort_order' => 2]);
    $first = MenuCategory::factory()->create(['sort_order' => 1]);

    $this->withToken(menuToken())->getJson(route('api.v1.menu.show'))
        ->assertJsonPath('data.categories.0.id', $first->id)
        ->assertJsonPath('data.categories.1.id', $second->id);
});

it('hides inactive categories, archived items and items only in inactive categories, but shows sold-out items', function () {
    $active = MenuCategory::factory()->create();
    $inactive = MenuCategory::factory()->inactive()->create();

    $visible = MenuItem::factory()->create();
    $soldOut = MenuItem::factory()->soldOut()->create();
    $archived = MenuItem::factory()->create();
    $onlyInactive = MenuItem::factory()->create();

    $active->items()->attach([$visible->id, $soldOut->id, $archived->id]);
    $inactive->items()->attach([$onlyInactive->id]);
    $archived->delete();

    $response = $this->withToken(menuToken())->getJson(route('api.v1.menu.show'))->assertOk();

    expect($response->json('data.categories'))->toHaveCount(1)
        ->and(collect($response->json('data.items'))->pluck('id')->sort()->values()->all())
        ->toBe(collect([$visible->id, $soldOut->id])->sort()->values()->all())
        ->and(collect($response->json('data.items'))->firstWhere('id', $soldOut->id)['is_available'])->toBeFalse();
});

it('hides a category outside its serving hours, with the items that no open category lists', function (string $time, array $categoryNames, array $itemNames) {
    config(['app.display_timezone' => 'UTC']);
    $breakfast = MenuCategory::factory()->create(['name' => 'Breakfast', 'sort_order' => 1]);
    $drinks = MenuCategory::factory()->create(['name' => 'Drinks', 'sort_order' => 2]);
    $breakfast->replaceHours(new WeeklyHours([['days' => WeeklyHours::EVERY_DAY, 'opens_at' => '06:30', 'closes_at' => '10:30']]));
    $pancakes = MenuItem::factory()->create(['name' => 'Pancakes']);
    $juice = MenuItem::factory()->create(['name' => 'Orange Juice']);
    $breakfast->items()->attach([$pancakes->id => ['sort_order' => 1], $juice->id => ['sort_order' => 2]]);
    $drinks->items()->attach($juice);
    $this->travelTo("2026-11-23 {$time}");

    $response = $this->withToken(menuToken())->getJson(route('api.v1.menu.show'))->assertOk();

    expect($response->json('data.categories.*.name'))->toBe($categoryNames);
    expect($response->json('data.items.*.name'))->toBe($itemNames);
})->with([
    'during breakfast' => ['08:00', ['Breakfast', 'Drinks'], ['Pancakes', 'Orange Juice']],
    'after breakfast' => ['12:00', ['Drinks'], ['Orange Juice']],
]);

it('answers an unchanged menu with an empty 304 Not Modified when the tablet sends its ETag back', function () {
    $token = menuToken();
    MenuCategory::factory()->create()->items()->attach(MenuItem::factory()->create());
    $etag = $this->withToken($token)->getJson(route('api.v1.menu.show'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-cache, private')
        ->headers->get('ETag');

    $response = $this->withToken($token)
        ->withHeaders(['If-None-Match' => $etag])
        ->getJson(route('api.v1.menu.show'));

    $response->assertNotModified()
        ->assertHeader('ETag', $etag)
        ->assertContent('');
});

it('sends the whole menu with a new ETag once something on it changed', function () {
    $token = menuToken();
    $item = MenuItem::factory()->create(['price' => 6000]);
    MenuCategory::factory()->create()->items()->attach($item);
    $oldEtag = $this->withToken($token)->getJson(route('api.v1.menu.show'))->headers->get('ETag');
    $item->update(['price' => 6500]);

    $response = $this->withToken($token)
        ->withHeaders(['If-None-Match' => $oldEtag])
        ->getJson(route('api.v1.menu.show'));

    $response->assertOk()
        ->assertJsonPath('data.items.0.price.amount', 6500);
    expect($response->headers->get('ETag'))->not->toBeEmpty()->not->toBe($oldEtag);
});

it('requires a device token', function () {
    $this->getJson(route('api.v1.menu.show'))->assertUnauthorized();
});

it('refuses a revoked device', function () {
    $device = Device::factory()->create();
    $device->revoke();

    $this->withToken($device->createToken('late')->plainTextToken)
        ->getJson(route('api.v1.menu.show'))
        ->assertForbidden();
});
