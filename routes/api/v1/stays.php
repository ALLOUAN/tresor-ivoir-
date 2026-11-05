<?php

use App\Http\Controllers\Api\V1\StayController;
use Illuminate\Support\Facades\Route;

// Réservation d'un hébergement : disponibilité d'une chambre et devis (mêmes limites que la page de l'hébergement).
Route::get('stays/{slug}/availability', [StayController::class, 'availability'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:60,1,stay-availability')->name('stays.availability');
Route::get('stays/{slug}/quote', [StayController::class, 'quote'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:60,1,stay-quote')->name('stays.quote');

// Réserver et payer l'acompte (membre connecté) ; la confirmation du paiement est toujours faite par le serveur.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('stays/{slug}/bookings', [\App\Http\Controllers\Api\V1\StayBookingController::class, 'store'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:10,1,bookings')->name('stays.bookings.store');
    Route::get('bookings', [\App\Http\Controllers\Api\V1\StayBookingController::class, 'index'])->name('bookings.index');
    Route::post('bookings/{id}/cancel', [\App\Http\Controllers\Api\V1\StayBookingController::class, 'cancel'])->whereNumber('id')->middleware('throttle:10,1,booking-cancel')->name('bookings.cancel');
    Route::get('bookings/{id}', [\App\Http\Controllers\Api\V1\StayBookingController::class, 'show'])->whereNumber('id')->name('bookings.show');
    Route::post('bookings/{id}/payment/verify', [\App\Http\Controllers\Api\V1\StayBookingController::class, 'verify'])->whereNumber('id')->middleware('throttle:30,1,booking-verify')->name('bookings.payment.verify');
});
