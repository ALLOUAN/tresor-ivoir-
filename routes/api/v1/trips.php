<?php

use App\Http\Controllers\Api\V1\TripController;
use Illuminate\Support\Facades\Route;

// « Mon séjour » : formulaire du planificateur (mêmes règles que la page /mon-sejour du site).
Route::get('trips/options', [TripController::class, 'options'])->name('trips.options');
// Calcul du séjour : même limite que le formulaire du site (10 par minute), le calcul et la rédaction étant coûteux.
Route::post('trips', [TripController::class, 'store'])->middleware('throttle:10,1,trips')->name('trips.store');
Route::get('trips/{uuid}', [TripController::class, 'show'])->whereUuid('uuid')->name('trips.show');

// Séjours du compte (« Mes derniers séjours » du site).
Route::middleware('auth:sanctum')->group(function () {
    Route::get('trips', [TripController::class, 'index'])->name('trips.index');
    Route::post('trips/{uuid}/save', [TripController::class, 'save'])->whereUuid('uuid')->name('trips.save');
    Route::delete('trips/{uuid}/save', [TripController::class, 'unsave'])->whereUuid('uuid')->name('trips.unsave');
});
