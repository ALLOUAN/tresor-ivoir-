<?php

use App\Http\Controllers\Api\V1\Art\ArtController;
use Illuminate\Support\Facades\Route;

// Art & Créations : œuvres d'artistes (/art-creations du site) et vérification des certificats d'authenticité.
Route::get('artwork-filters', [ArtController::class, 'filters'])->name('artwork-filters.index');
Route::get('artworks', [ArtController::class, 'index'])->name('artworks.index');
Route::get('artworks/{slug}', [ArtController::class, 'show'])->name('artworks.show');
Route::get('art-certificates/{order}/{code}', [ArtController::class, 'certificate'])
    ->whereNumber('order')->middleware('throttle:30,1,art-certificates')->name('art-certificates.show');
