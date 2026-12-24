<?php

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Modules\Hotel\Filament\Settings\HotelProfileSection;
use Modules\Hotel\Models\HotelProfile;

it('returns 403 to order operators', function () {
    $this->actingAs(User::factory()->orderOperator()->create());

    Livewire::test(HotelProfileSection::class)->assertForbidden();
});

it('saves the hotel\'s name and logo without reloading the page', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(HotelProfileSection::class)
        ->fillForm([
            'name' => 'Nile Hotel',
            'logo' => UploadedFile::fake()->image('logo.png', 400, 100),
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNoRedirect();

    Notification::assertNotified('Hotel profile saved');
    $profile = HotelProfile::current();
    expect($profile->name)->toBe('Nile Hotel')
        ->and($profile->logo)->toStartWith('hotel/');
    Storage::disk('public')->assertExists($profile->logo);
});

it('deletes the old logo from the disk when it is replaced or removed', function (?string $newLogo) {
    Storage::fake('public');
    Storage::disk('public')->put('hotel/old-logo.png', 'old logo');
    HotelProfile::current()->update(['logo' => 'hotel/old-logo.png']);

    HotelProfile::current()->update(['logo' => $newLogo]);

    Storage::disk('public')->assertMissing('hotel/old-logo.png');
})->with([
    'replaced' => ['hotel/new-logo.png'],
    'removed' => [null],
]);

it('keeps the logo on the disk when only the name changes', function () {
    Storage::fake('public');
    Storage::disk('public')->put('hotel/logo.png', 'logo');
    HotelProfile::current()->update(['logo' => 'hotel/logo.png']);

    HotelProfile::current()->update(['name' => 'Nile Hotel & Spa']);

    Storage::disk('public')->assertExists('hotel/logo.png');
});

it('requires a name of at most 100 characters', function (?string $name, string $rule) {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(HotelProfileSection::class)
        ->fillForm(['name' => $name])
        ->call('save')
        ->assertHasFormErrors(['name' => $rule]);
})->with([
    'no name' => [null, 'required'],
    'a name over 100 characters' => [str_repeat('a', 101), 'max'],
]);

it('refuses an SVG logo, which could carry scripts', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(HotelProfileSection::class)
        ->fillForm(['logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')])
        ->call('save')
        ->assertHasFormErrors(['logo']);

    expect(HotelProfile::current()->logo)->toBeNull();
});
