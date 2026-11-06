<?php

use App\Http\Controllers\Api\V1\Tourism\TourismController;
use Illuminate\Support\Facades\Route;

// Tourisme : les villes touristiques, la page d'une ville avec ses sites, la fiche d'un site (pages /tourisme du site).
Route::get('tourist-categories', [TourismController::class, 'categories'])->name('tourist-categories.index');
Route::get('tourist-cities', [TourismController::class, 'cities'])->name('tourist-cities.index');
Route::get('tourist-cities/{slug}', [TourismController::class, 'city'])->name('tourist-cities.show');
Route::get('tourist-sites/{slug}', [TourismController::class, 'site'])->name('tourist-sites.show');
