<?php

use App\Http\Controllers\Api\V1\TripController;
use Illuminate\Support\Facades\Route;

// « Mon séjour » : formulaire du planificateur (mêmes règles que la page /mon-sejour du site).
Route::get('trips/options', [TripController::class, 'options'])->name('trips.options');
