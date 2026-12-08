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
                Route::get('/menu', [MenuController::class, 'show'])->name('menu.show');
            });
    });
