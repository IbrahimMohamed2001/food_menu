<?php

use App\Filament\Settings\AuditSettingsSection;
use App\Models\AuditSetting;
use App\Models\User;
use Filament\Notifications\Notification;
use Livewire\Livewire;

it('returns 403 to order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(AuditSettingsSection::class)->assertForbidden();
});

it('keeps entries for 6 months until an administrator changes it, and records the change', function () {
    $this->actingAs(User::factory()->admin()->create());
    $section = Livewire::test(AuditSettingsSection::class)->assertSchemaStateSet(['retention_months' => 6]);

    $trail = auditTrailOf(fn () => $section->fillForm(['retention_months' => 12])->call('save')->assertHasNoFormErrors());

    Notification::assertNotified('Audit log saved');
    expect(AuditSetting::current()->retention_months)->toBe(12)
        ->and($trail)->toBe(['Changed how long the audit log is kept from 6 to 12 months']);
});

it('refuses a time outside 1 to 120 months', function (?int $months, string $rule) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(AuditSettingsSection::class)
        ->fillForm(['retention_months' => $months])
        ->call('save')
        ->assertHasFormErrors(['retention_months' => $rule]);
})->with([
    'nothing' => [null, 'required'],
    'none' => [0, 'min'],
    'over ten years' => [121, 'max'],
]);
