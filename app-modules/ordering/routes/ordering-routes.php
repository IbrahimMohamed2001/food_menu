<?php

use Illuminate\Support\Facades\Route;
use Modules\Ordering\Http\Controllers\Api\V1\CancelOrderController;
use Modules\Ordering\Http\Controllers\Api\V1\OrderController;
use Modules\Ordering\Http\Controllers\Api\V1\PreviewOrderController;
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

                // The cart's totals. It saves nothing, so it does not count towards the limit on orders.
                Route::post('/orders/preview', PreviewOrderController::class)
                    ->name('orders.preview');

                Route::get('/orders/{publicId}', [OrderController::class, 'show'])
                    ->name('orders.show');

                // The guest cancels the room's order while it is still pending.
                Route::post('/orders/{publicId}/cancel', CancelOrderController::class)
                    ->name('orders.cancel');
            });
    });
