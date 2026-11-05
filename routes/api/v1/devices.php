<?php

use App\Http\Controllers\Api\V1\DeviceController;
use Illuminate\Support\Facades\Route;

// Jetons de notification push (jeton Sanctum facultatif).
Route::middleware('throttle:30,1,devices')->group(function () {
    Route::put('devices', [DeviceController::class, 'upsert'])->name('devices.upsert');
    Route::post('devices/unregister', [DeviceController::class, 'unregister'])->name('devices.unregister');
});
