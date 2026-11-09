<?php

use App\Http\Controllers\Api\V1\BundleController;
use Illuminate\Support\Facades\Route;

// Offres groupées (/offres-groupees du site) et demandes de réservation du membre.
Route::get('bundles', [BundleController::class, 'index'])->name('bundles.index');
Route::get('bundles/{slug}', [BundleController::class, 'show'])->name('bundles.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('bundles/{slug}/requests', [BundleController::class, 'request'])->middleware('throttle:10,1,booking-requests')->name('bundles.requests.store');
    Route::get('booking-requests', [BundleController::class, 'requests'])->name('booking-requests.index');
    Route::get('booking-requests/{id}', [BundleController::class, 'showRequest'])->whereNumber('id')->name('booking-requests.show');
    Route::post('booking-requests/{id}/cancel', [BundleController::class, 'cancel'])->whereNumber('id')->middleware('throttle:10,1,booking-requests')->name('booking-requests.cancel');
    Route::post('booking-requests/{id}/pay', [BundleController::class, 'pay'])->whereNumber('id')->middleware('throttle:10,1,booking-requests')->name('booking-requests.pay');
    Route::post('booking-requests/{id}/payment/verify', [BundleController::class, 'verify'])->whereNumber('id')->middleware('throttle:30,1,booking-request-verify')->name('booking-requests.payment.verify');
});
