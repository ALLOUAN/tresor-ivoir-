<?php

use App\Http\Controllers\Api\V1\AssistantController;
use Illuminate\Support\Facades\Route;

// Assistant : mêmes limites que le widget du site (20 questions et 30 avis par minute). Chaque limite a son
// propre compteur (préfixe) : sans lui, Laravel partage le compteur entre toutes les routes « throttle:N,1 ».
Route::post('assistant/messages', [AssistantController::class, 'ask'])->middleware('throttle:20,1,assistant')->name('assistant.ask');
Route::post('assistant/messages/{id}/feedback', [AssistantController::class, 'feedback'])->whereNumber('id')->middleware('throttle:30,1,assistant-feedback')->name('assistant.feedback');
