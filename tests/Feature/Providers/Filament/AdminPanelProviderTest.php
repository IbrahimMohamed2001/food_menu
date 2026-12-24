<?php

use App\Models\User;

it('redirects guests to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets every staff role open the admin dashboard', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())
        ->get('/admin')
        ->assertOk();
})->with(['admin', 'menuManager', 'orderOperator']);

it('does not offer public registration', function () {
    $this->get('/admin/register')->assertNotFound();
});

it('lists Settings in its own group at the bottom of the sidebar, for administrators and order operators', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $page = $this->get('/admin')->assertOk()->getContent();

    preg_match_all('/<span[^>]*class="fi-sidebar-group-label"[^>]*>\s*([^<]+?)\s*<\/span>/', $page, $groups);
    preg_match_all('/<span[^>]*class="fi-sidebar-item-label"[^>]*>\s*([^<]+?)\s*<\/span>/', $page, $items);

    expect(end($groups[1]))->toBe('Settings')
        ->and(end($items[1]))->toBe('Settings');
})->with(['admin', 'orderOperator']);

it('hides Settings from menu managers', function () {
    $this->actingAs(User::factory()->menuManager()->create());

    $this->get('/admin')->assertOk()->assertDontSee('/admin/settings');
});
