<?php

use App\Http\Controllers\Api\V1\Media\MediaController;
use Illuminate\Support\Facades\Route;

// Médiathèque : vidéos (/mediatheque/videos du site) et « Cinéma d'Ivoire » (/cinema-d-ivoire).
Route::get('video-categories', [MediaController::class, 'videoCategories'])->name('video-categories.index');
Route::get('videos', [MediaController::class, 'videos'])->name('videos.index');
Route::get('videos/{slug}', [MediaController::class, 'video'])->name('videos.show');
Route::post('videos/{slug}/vue', [MediaController::class, 'videoView'])->middleware('throttle:60,1,video-views')->name('videos.view');
Route::get('film-filters', [MediaController::class, 'filmFilters'])->name('film-filters.index');
Route::get('films', [MediaController::class, 'films'])->name('films.index');
Route::get('films/{slug}', [MediaController::class, 'film'])->name('films.show');

// « Les Astuces de Mian » : bandes dessinées lues planche par planche (/astuces-de-mian du site).
Route::get('comics', [\App\Http\Controllers\Api\V1\Media\ComicController::class, 'index'])->name('comics.index');
Route::get('comics/{slug}', [\App\Http\Controllers\Api\V1\Media\ComicController::class, 'show'])->name('comics.show');
