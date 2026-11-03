<?php

use App\Http\Controllers\Api\V1\NearbyController;
use Illuminate\Support\Facades\Route;

// « Autour de moi » : lieux proches (position, rayon, catégorie, ouvert maintenant) et villes de repli.
Route::get('nearby', [NearbyController::class, 'index'])->name('nearby.index');
Route::get('cities', [NearbyController::class, 'cities'])->name('cities.index');
