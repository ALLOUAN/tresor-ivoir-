<?php

use App\Http\Controllers\Api\V1\PreferencesController;
use Illuminate\Support\Facades\Route;

// Personnalisation « Pour vous » : choix du questionnaire, préférences du compte, consultations, effacement.
Route::get('preferences/options', [PreferencesController::class, 'options'])->name('preferences.options');
Route::delete('preferences', [PreferencesController::class, 'destroy'])->name('preferences.destroy');
Route::post('interactions', [PreferencesController::class, 'view'])->name('interactions.store');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('preferences', [PreferencesController::class, 'show'])->name('preferences.show');
    Route::put('preferences', [PreferencesController::class, 'update'])->name('preferences.update');
});
