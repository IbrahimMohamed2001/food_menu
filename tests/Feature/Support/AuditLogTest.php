<?php

use App\Enums\AuditArea;
use App\Models\AuditEntry;
use App\Models\User;
use App\Support\AuditLog;

it('records the signed-in staff member, whose name stays after the account is deleted', function () {
    $menuManager = User::factory()->menuManager()->create(['name' => 'Sara']);
    $this->actingAs($menuManager);

    $entry = app(AuditLog::class)->record(AuditArea::Menu, 'Changed something');
    $menuManager->delete();

    expect($entry->fresh())
        ->user_id->toBe($menuManager->id)
        ->user_name->toBe('Sara')
        ->area->toBe(AuditArea::Menu)
        ->description->toBe('Changed something');
});

it('names nobody when the change was made on the server', function () {
    $entry = app(AuditLog::class)->record(AuditArea::Staff, 'Changed something');

    expect($entry->fresh())
        ->user_id->toBeNull()
        ->user_name->toBeNull();
});

it('lists everyone in the log once, under their latest name', function () {
    $sara = User::factory()->create();
    $omar = User::factory()->create(['name' => 'Omar']);
    AuditEntry::factory()->by($sara)->create(['user_name' => 'Sara']);
    AuditEntry::factory()->by($sara)->create(['user_name' => 'Sara Ali']);
    AuditEntry::factory()->by($omar)->create();
    $omar->delete();

    expect(AuditEntry::staffNames())->toBe([$omar->id => 'Omar', $sara->id => 'Sara Ali']);
});
