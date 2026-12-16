<?php

use App\Http\Controllers\Api\DeviceApiController;
use App\Http\Middleware\AuthenticateDevice;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
|
| The device-facing API lives under /api/v1 and is authenticated with a
| per-device token. It is intentionally stateless (no session cookie) so the
| ESP32 can post readings over plain HTTPS.
|
*/

Route::prefix('v1')->group(function () {
    Route::middleware(AuthenticateDevice::class)->group(function () {
        Route::post('/device/session', [DeviceApiController::class, 'startSession'])
            ->name('api.device.session.start');

        Route::post('/device/readings', [DeviceApiController::class, 'uploadReadings'])
            ->name('api.device.readings');

        Route::post('/device/heartbeat', [DeviceApiController::class, 'heartbeat'])
            ->name('api.device.heartbeat');
    });
});
