<?php

use App\Http\Controllers\Api\V1\InformationController;
use Illuminate\Support\Facades\Route;

// Centre d'information (FAQ, guide, pages légales) et formulaire de contact.
Route::get('information-pages', [InformationController::class, 'index'])->name('information-pages.index');
Route::get('information-pages/{slug}', [InformationController::class, 'show'])->name('information-pages.show');
Route::post('contact', [InformationController::class, 'contact'])->middleware('throttle:8,1,contact')->name('contact.store');
