<?php

use App\Http\Controllers\Api\V1\AudioGuideController;
use Illuminate\Support\Facades\Route;

// Audioguides : enregistrements audio des éléments culturels.
Route::get('audio-guides', [AudioGuideController::class, 'index'])->middleware('throttle:60,1,audio-guides')->name('audio-guides.index');
