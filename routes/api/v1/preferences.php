<?php

use App\Http\Controllers\Api\V1\PreferencesController;
use Illuminate\Support\Facades\Route;

// Questionnaire « Pour vous » : choix proposés (centres d'intérêt, budget, type de voyage).
Route::get('preferences/options', [PreferencesController::class, 'options'])->name('preferences.options');
