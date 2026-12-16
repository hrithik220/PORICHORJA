<?php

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
    // Device endpoints are added in the device API phase.
});
