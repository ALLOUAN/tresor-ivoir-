<?php

use App\Http\Controllers\Api\V1\Culture\CultureController;
use Illuminate\Support\Facades\Route;

// Cultures : les peuples (par zone), la page d'un peuple, les domaines culturels, les éléments culturels et leur page
// (pages /cultures et /elements-culturels du site).
Route::get('cultural-domains', [CultureController::class, 'domains'])->name('cultural-domains.index');
Route::get('cultural-peoples', [CultureController::class, 'peoples'])->name('cultural-peoples.index');
Route::get('cultural-peoples/{slug}', [CultureController::class, 'people'])->name('cultural-peoples.show');
Route::get('cultural-elements', [CultureController::class, 'elements'])->name('cultural-elements.index');
Route::get('cultural-elements/{slug}', [CultureController::class, 'element'])->name('cultural-elements.show');
