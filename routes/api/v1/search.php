<?php

use App\Http\Controllers\Api\V1\SearchController;
use Illuminate\Support\Facades\Route;

// Recherche globale : suggestions à chaque frappe (quota large), résultats complets.
Route::get('search/suggestions', [SearchController::class, 'suggestions'])->middleware('throttle:120,1,search-suggestions')->name('search.suggestions');
Route::get('search', [SearchController::class, 'index'])->middleware('throttle:60,1,search')->name('search.index');
