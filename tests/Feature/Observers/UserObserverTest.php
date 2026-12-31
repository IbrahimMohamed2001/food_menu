<?php

use App\Enums\StaffRole;
use App\Models\AuditEntry;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('records staff accounts that are added, changed and deleted', function () {
    $this->actingAs(User::factory()->admin()->create());

    $trail = auditTrailOf(function () {
        $user = User::factory()->orderOperator()->create(['name' => 'Omar', 'email' => 'omar@example.com']);
        $user->update(['name' => 'Omar Ali', 'email' => 'ali@example.com', 'role' => StaffRole::MenuManager]);
        $user->delete();
    });

    expect($trail)->toBe([
        'Added the staff account Omar (omar@example.com) as Order operator',
        'Renamed the staff account Omar to Omar Ali',
        'Changed the email of Omar Ali from omar@example.com to ali@example.com',
        'Changed the role of Omar Ali from Order operator to Menu manager',
        'Deleted the staff account Omar Ali (ali@example.com)',
    ]);
});

it('records that a password changed, without the password or its hash', function () {
    $this->actingAs(User::factory()->admin()->create());
    $user = User::factory()->create(['name' => 'Omar']);

    $trail = auditTrailOf(fn () => $user->update(['password' => 'a-new-secret']));

    expect($trail)->toBe(['Changed the password of Omar']);
});

it('records nothing when signing in only strengthens the stored hash', function () {
    $user = User::factory()->create();
    User::query()->whereKey($user)->toBase()->update(['password' => Hash::make('password', ['rounds' => 5])]);
    $storedHash = $user->fresh()->password;

    $trail = auditTrailOf(fn () => auth()->attempt(['email' => $user->email, 'password' => 'password']));

    expect($trail)->toBe([])
        ->and($user->fresh()->password)->not->toBe($storedHash);
});

it('records nothing for personal alert preferences', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    expect(auditTrailOf(fn () => $user->update(['preferences' => ['sound' => false]])))->toBe([]);
});

it('records an administrator created on the server without a staff member', function () {
    $this->artisan('app:create-admin', ['email' => 'owner@example.com', '--name' => 'Owner'])
        ->expectsQuestion('Password', 'password')
        ->assertSuccessful();

    expect(AuditEntry::query()->sole())
        ->user_name->toBeNull()
        ->description->toBe('Added the staff account Owner (owner@example.com) as Administrator');
});
