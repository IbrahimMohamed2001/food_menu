<?php

use Modules\Hotel\Models\HotelProfile;

it('returns the hotel\'s name and logo without a token, with the logo on the address the tablet used', function () {
    config(['app.url' => 'http://localhost']);
    HotelProfile::current()->update(['name' => 'Nile Hotel', 'logo' => 'hotel/nile-hotel.png']);

    $response = $this->getJson('http://192.168.1.10'.route('api.v1.hotel.show', absolute: false));

    $response->assertOk()->assertExactJson([
        'data' => [
            'name' => 'Nile Hotel',
            'logo_url' => 'http://192.168.1.10/storage/hotel/nile-hotel.png',
        ],
    ]);
});

it('returns 200 with no logo link to the first request, while the hotel has no logo', function () {
    $this->getJson(route('api.v1.hotel.show'))
        ->assertOk()
        ->assertJsonPath('data.logo_url', null);
});

it('starts with the hotel name typed at installation', function () {
    config(['app.name' => 'Nile Hotel']);

    $this->getJson(route('api.v1.hotel.show'))
        ->assertOk()
        ->assertJsonPath('data.name', 'Nile Hotel');
});

it('answers an unchanged profile with an empty 304 Not Modified when the tablet sends its ETag back', function () {
    $etag = $this->getJson(route('api.v1.hotel.show'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-cache, public')
        ->headers->get('ETag');

    $response = $this->withHeaders(['If-None-Match' => $etag])->getJson(route('api.v1.hotel.show'));

    $response->assertNotModified()->assertContent('');
});

it('sends the new logo with a new ETag once it changed', function () {
    $oldEtag = $this->getJson(route('api.v1.hotel.show'))->headers->get('ETag');
    HotelProfile::current()->update(['logo' => 'hotel/new-logo.png']);

    $response = $this->withHeaders(['If-None-Match' => $oldEtag])
        ->getJson('http://192.168.1.10'.route('api.v1.hotel.show', absolute: false));

    $response->assertOk()->assertJsonPath('data.logo_url', 'http://192.168.1.10/storage/hotel/new-logo.png');
});
