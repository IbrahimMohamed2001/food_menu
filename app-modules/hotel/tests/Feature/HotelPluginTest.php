<?php

use App\Models\User;
use Modules\Hotel\Models\HotelProfile;

it('shows the hotel\'s name in the panel instead of the application\'s, on the login page too', function () {
    config(['app.name' => 'Food Menu']);
    HotelProfile::current()->update(['name' => 'Nile Hotel']);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSeeInOrder(['<title>', 'Login', 'Nile Hotel', '</title>'], escape: false)
        ->assertDontSee('Food Menu');
});

it('shows the hotel\'s logo instead of its name once it has one', function () {
    HotelProfile::current()->update(['name' => 'Nile Hotel', 'logo' => 'hotel/nile-hotel.png']);
    $this->actingAs(User::factory()->orderOperator()->create());

    $this->get('http://192.168.1.10/admin')
        ->assertOk()
        ->assertSee('<img src="http://192.168.1.10/storage/hotel/nile-hotel.png" alt="Nile Hotel logo"', escape: false);
});

it('escapes the hotel\'s name in the logo', function () {
    HotelProfile::current()->update(['name' => 'Nile "Hotel" <b>', 'logo' => 'hotel/nile-hotel.png']);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('alt="Nile &quot;Hotel&quot; &lt;b&gt; logo"', escape: false);
});
