<?php

use Illuminate\Support\Facades\Route;
use Modules\Menu\Http\Controllers\Api\V1\MenuController;
use Modules\Rooms\Http\Middleware\EnsureDeviceIsActive;

Route::middleware('api')
    ->prefix('api/v1')
    ->name('api.v1.')
    ->group(function () {
        Route::middleware(['auth:sanctum', EnsureDeviceIsActive::class, 'throttle:120,1'])
            ->group(function () {
                // The ETag lets a tablet check for changes cheaply: sending it back in If-None-Match
                // gets an empty 304 while the menu is unchanged. no-cache makes every cache ask first.
                Route::get('/menu', [MenuController::class, 'show'])
                    ->middleware('cache.headers:private;no_cache;etag')
                    ->name('menu.show');
            });
    });
