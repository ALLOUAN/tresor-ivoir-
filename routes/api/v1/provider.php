<?php

use App\Http\Controllers\Api\V1\Provider\ProviderInboxController;
use Illuminate\Support\Facades\Route;

// Espace prestataire : réservations et demandes reçues, confirmation ou refus.
Route::middleware('auth:sanctum')->prefix('provider')->name('provider.')->group(function () {
    Route::get('stats', [\App\Http\Controllers\Api\V1\Provider\ProviderStatsController::class, 'show'])->name('stats.show');
    Route::get('reservations', [ProviderInboxController::class, 'reservations'])->name('reservations.index');
    Route::get('reservations/{id}', [ProviderInboxController::class, 'reservation'])->whereNumber('id')->name('reservations.show');
    Route::post('reservations/{id}/status', [ProviderInboxController::class, 'reservationStatus'])->whereNumber('id')->middleware('throttle:30,1,provider-actions')->name('reservations.status');
    Route::get('booking-requests', [ProviderInboxController::class, 'requests'])->name('booking-requests.index');
    Route::get('booking-requests/{id}', [ProviderInboxController::class, 'request'])->whereNumber('id')->name('booking-requests.show');
    Route::post('booking-requests/{id}/respond', [ProviderInboxController::class, 'respond'])->whereNumber('id')->middleware('throttle:30,1,provider-actions')->name('booking-requests.respond');
});
