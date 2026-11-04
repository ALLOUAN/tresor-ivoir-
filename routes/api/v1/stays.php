<?php

use App\Http\Controllers\Api\V1\StayController;
use Illuminate\Support\Facades\Route;

// Réservation d'un hébergement : disponibilité d'une chambre et devis (mêmes limites que la page de l'hébergement).
Route::get('stays/{slug}/availability', [StayController::class, 'availability'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:60,1,stay-availability')->name('stays.availability');
Route::get('stays/{slug}/quote', [StayController::class, 'quote'])->where('slug', '[A-Za-z0-9_-]+')->middleware('throttle:60,1,stay-quote')->name('stays.quote');
