<?php

use Illuminate\Support\Facades\Route;
use Modules\Ordering\Http\Controllers\Api\V1\CancelOrderController;
use Modules\Ordering\Http\Controllers\Api\V1\OrderController;
use Modules\Rooms\Http\Middleware\EnsureDeviceIsActive;

Route::middleware('api')
    ->prefix('api/v1')
    ->name('api.v1.')
    ->group(function () {
        // Authenticated device routes (120 req/min per device).
        Route::middleware(['auth:sanctum', EnsureDeviceIsActive::class, 'throttle:120,1'])
            ->group(function () {
                Route::get('/orders', [OrderController::class, 'index'])
                    ->name('orders.index');

                // Placing orders is further limited to 10 a minute per tablet.
                Route::post('/orders', [OrderController::class, 'store'])
                    ->middleware('throttle:orders')
                    ->name('orders.store');

                Route::get('/orders/{publicId}', [OrderController::class, 'show'])
                    ->name('orders.show');

                // The guest cancels the room's order while it is still pending.
                Route::post('/orders/{publicId}/cancel', CancelOrderController::class)
                    ->name('orders.cancel');
            });
    });
