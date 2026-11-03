<?php

use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\RecommendationController;
use Illuminate\Support\Facades\Route;

// Accueil de l'application (un seul appel) et sélection « Pour vous » ; jeton de connexion facultatif.
Route::get('home', HomeController::class)->name('home');
Route::get('recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
