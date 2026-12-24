<?php

use Illuminate\Support\Facades\Route;
use Modules\Hotel\Http\Controllers\Api\V1\HotelController;

Route::middleware('api')
    ->prefix('api/v1')
    ->name('api.v1.')
    ->group(function () {
        // Public: the hotel's name and logo, before the tablet is paired. The general api limiter
        // applies (120/min per IP). The ETag lets the tablet check for a new logo cheaply.
        Route::get('/hotel', [HotelController::class, 'show'])
            ->middleware('cache.headers:public;no_cache;etag')
            ->name('hotel.show');
    });
