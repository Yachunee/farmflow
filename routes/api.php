<?php

use App\Http\Controllers\Api\DeviceCommandController;
use App\Http\Controllers\Api\DeviceReadingController;
use Illuminate\Support\Facades\Route;

/*
| ESP32 controller API. Authenticated by the device bearer token, not a user session.
*/
// AuthenticateDevice throttles failed tokens per IP itself; throttle:device then limits each authenticated device.
Route::prefix('v1/device')->name('api.device.')->middleware(['device', 'throttle:device'])->group(function () {
    Route::post('readings', [DeviceReadingController::class, 'store'])->name('readings.store');
    Route::get('commands', [DeviceCommandController::class, 'index'])->name('commands.index');
    Route::post('commands/{command}/ack', [DeviceCommandController::class, 'acknowledge'])->name('commands.ack');
});
