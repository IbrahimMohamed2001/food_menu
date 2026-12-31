<?php

use Modules\Hotel\Models\HotelProfile;

it('records a new name and logo', function () {
    $profile = HotelProfile::current();
    $profile->update(['name' => 'Nile Hotel']);

    $trail = auditTrailOf(function () use ($profile) {
        $profile->update(['name' => 'Nile Palace', 'logo' => 'hotel/logo.png']);
        $profile->update(['logo' => null]);
    });

    expect($trail)->toBe([
        "Changed the hotel's name from Nile Hotel to Nile Palace",
        "Changed the hotel's logo",
        "Removed the hotel's logo",
    ]);
});
