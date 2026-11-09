<?php

use App\Http\Controllers\Api\V1\Art\ArtController;
use App\Http\Controllers\Api\V1\Art\ArtOrderController;
use Illuminate\Support\Facades\Route;

// Art & Créations : œuvres d'artistes (/art-creations du site) et vérification des certificats d'authenticité.
Route::get('artwork-filters', [ArtController::class, 'filters'])->name('artwork-filters.index');
Route::get('artworks', [ArtController::class, 'index'])->name('artworks.index');
Route::get('artworks/{slug}', [ArtController::class, 'show'])->name('artworks.show');
Route::get('art-certificates/{order}/{code}', [ArtController::class, 'certificate'])
    ->whereNumber('order')->middleware('throttle:30,1,art-certificates')->name('art-certificates.show');

// Achat d'une œuvre : devis (public ; offre acceptée lisible par son auteur connecté), commande et paiement (membre).
Route::get('artworks/{slug}/quote', [ArtOrderController::class, 'quote'])->middleware('throttle:60,1,art-quote')->name('artworks.quote');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('artworks/{slug}/orders', [ArtOrderController::class, 'store'])->middleware('throttle:10,1,art-orders')->name('artworks.orders.store');
    Route::get('art-orders', [ArtOrderController::class, 'index'])->name('art-orders.index');
    Route::get('art-orders/{id}', [ArtOrderController::class, 'show'])->whereNumber('id')->name('art-orders.show');
    Route::post('art-orders/{id}/pay', [ArtOrderController::class, 'pay'])->whereNumber('id')->middleware('throttle:10,1,art-orders')->name('art-orders.pay');
    Route::post('art-orders/{id}/payment/verify', [ArtOrderController::class, 'verify'])->whereNumber('id')->middleware('throttle:30,1,art-verify')->name('art-orders.payment.verify');
});
