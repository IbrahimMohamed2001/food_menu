<?php

use App\Filament\Settings\BackupSettingsSection;
use App\Models\BackupSetting;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Support\Facades\FilamentTimezone;
use Livewire\Livewire;

it('returns 403 to order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(BackupSettingsSection::class)->assertForbidden();
});

it('refuses to save once the account is no longer an administrator', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $section = Livewire::test(BackupSettingsSection::class)->fillForm(['disk_warning_percent' => 90]);
    $admin->update(['role' => 'order_operator']);

    $section->call('save')->assertForbidden();

    expect(BackupSetting::current()->disk_warning_percent)->toBe(80);
});

it('starts with the nightly backup at 03:00 and the warning at 80% full with less than 10 GB free', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BackupSettingsSection::class)
        ->assertOk()
        ->assertSchemaStateSet([
            'nightly_time' => '03:00',
            'disk_warning_percent' => 80,
            'disk_warning_free_gigabytes' => 10,
        ]);
});

it('saves the nightly time as typed on the hotel\'s clock, and the disk levels', function () {
    FilamentTimezone::set('Africa/Cairo');
    $this->actingAs(User::factory()->admin()->create());
    $this->travelTo('2026-12-20 10:00:00');

    $trail = auditTrailOf(fn () => Livewire::test(BackupSettingsSection::class)
        ->fillForm([
            'nightly_time' => '02:00',
            'disk_warning_percent' => 90,
            'disk_warning_free_gigabytes' => 50,
        ])
        ->call('save')
        ->assertHasNoFormErrors());

    Notification::assertNotified('Backup settings saved');
    expect(BackupSetting::current())
        ->nightly_time->toBe('02:00')
        ->nightly_time_changed_at->toDateTimeString()->toBe('2026-12-20 10:00:00')
        ->disk_warning_percent->toBe(90)
        ->disk_warning_free_gigabytes->toBe(50)
        ->and($trail)->toBe([
            'Changed the time of the nightly backup from 03:00 to 02:00',
            'Changed the disk warning from 80% to 90% full',
            'Changed the disk warning from less than 10 GB to less than 50 GB free',
        ]);
});

it('keeps the time the nightly time changed when only the disk levels change', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->travelTo('2026-12-19 10:00:00');
    BackupSetting::current()->update(['nightly_time' => '02:00']);
    $this->travelTo('2026-12-20 10:00:00');

    Livewire::test(BackupSettingsSection::class)
        ->fillForm(['disk_warning_percent' => 85])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(BackupSetting::current()->nightly_time_changed_at->toDateTimeString())->toBe('2026-12-19 10:00:00');
});

it('refuses disk levels outside their limits', function (string $field, int $value, string $rule) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BackupSettingsSection::class)
        ->fillForm([$field => $value])
        ->call('save')
        ->assertHasFormErrors([$field => $rule]);

    expect(BackupSetting::current()->{$field})->toBe($field === 'disk_warning_percent' ? 80 : 10);
})->with([
    'a disk under half full' => ['disk_warning_percent', 49, 'min'],
    'a completely full disk' => ['disk_warning_percent', 100, 'max'],
    'free space no more than the 2 GB a backup must leave' => ['disk_warning_free_gigabytes', 2, 'min'],
]);

it('requires the nightly time', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(BackupSettingsSection::class)
        ->fillForm(['nightly_time' => null])
        ->call('save')
        ->assertHasFormErrors(['nightly_time' => 'required']);
});
