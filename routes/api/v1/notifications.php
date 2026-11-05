<?php

use App\Http\Controllers\Api\V1\NotificationController;
use Illuminate\Support\Facades\Route;

// Centre de notifications et réglages par type d'alerte (membre connecté).
Route::middleware(['auth:sanctum', 'throttle:60,1,notifications'])->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
    Route::get('notification-settings', [NotificationController::class, 'settings'])->name('notification-settings.show');
    Route::put('notification-settings', [NotificationController::class, 'updateSettings'])->name('notification-settings.update');
});
