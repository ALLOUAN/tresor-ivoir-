<?php

use App\Http\Controllers\Api\V1\QrController;
use Illuminate\Support\Facades\Route;

// QR codes de Trésors d'Ivoire scannés avec l'application.
Route::get('qr/{code}', [QrController::class, 'show'])->where('code', '[A-Za-z0-9]{4,16}')->middleware('throttle:60,1,qr')->name('qr.show');
