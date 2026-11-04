<?php

use App\Http\Controllers\Api\V1\DirectoryController;
use Illuminate\Support\Facades\Route;

// Annuaire : les 7 secteurs et leurs établissements (mêmes listes que les pages du site).
Route::get('sectors', [DirectoryController::class, 'sectors'])->name('sectors.index');
Route::get('sectors/{slug}/establishments', [DirectoryController::class, 'establishments'])->where('slug', '[a-z0-9-]+')->name('sectors.establishments');
Route::get('sectors/{slug}/filters', [DirectoryController::class, 'filters'])->where('slug', '[a-z0-9-]+')->name('sectors.filters');
Route::get('sectors/{slug}/establishments/{establishment}', [DirectoryController::class, 'show'])->where(['slug' => '[a-z0-9-]+', 'establishment' => '[A-Za-z0-9_-]+'])->name('sectors.establishments.show');
Route::get('sectors/{slug}/establishments/{establishment}/reviews', [DirectoryController::class, 'reviews'])->where(['slug' => '[a-z0-9-]+', 'establishment' => '[A-Za-z0-9_-]+'])->name('sectors.establishments.reviews');
Route::get('sectors/{slug}/establishments/{establishment}/offers', [DirectoryController::class, 'offers'])->where(['slug' => '[a-z0-9-]+', 'establishment' => '[A-Za-z0-9_-]+'])->name('sectors.establishments.offers');
