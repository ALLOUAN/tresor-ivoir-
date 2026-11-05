<?php

use App\Http\Controllers\Api\V1\FavoriteController;
use Illuminate\Support\Facades\Route;

// Favoris du membre (établissements, articles, événements) : les mêmes que le cœur des cartes du site.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::get('favorites/ids', [FavoriteController::class, 'ids'])->name('favorites.ids');
    Route::post('favorites', [FavoriteController::class, 'store'])->middleware('throttle:60,1,favorites')->name('favorites.store');
    Route::delete('favorites/{type}/{id}', [FavoriteController::class, 'destroy'])->whereNumber('id')->middleware('throttle:60,1,favorites')->name('favorites.destroy');
});
