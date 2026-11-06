<?php

use App\Http\Controllers\Admin\QrLinkManagementController;
use App\Http\Controllers\QrOpenController;
use App\Http\Controllers\WellKnownController;
use App\Http\Middleware\LogAdminActions;
use Illuminate\Support\Facades\Route;

/*
| Liens de l'application mobile, chargés par bootstrap/app.php avec les routes web :
| - QR codes imprimés (tâche M7) : lien court public et gestion par l'administration ;
| - Android App Links (tâche M8) : les liens du site s'ouvrent dans l'application installée.
*/

Route::get('/.well-known/assetlinks.json', [WellKnownController::class, 'assetLinks'])->name('well-known.assetlinks');

Route::get('/q/{code}', QrOpenController::class)->where('code', '[A-Za-z0-9]{4,16}')->middleware('throttle:120,1')->name('qr.open');

Route::middleware(['auth', 'role:admin', LogAdminActions::class])
    ->prefix('admin/qr-codes')
    ->name('admin.qr-codes.')
    ->group(function () {
        Route::get('/', [QrLinkManagementController::class, 'index'])->name('index');
        Route::get('/creer', [QrLinkManagementController::class, 'create'])->name('create');
        Route::get('/contenus', [QrLinkManagementController::class, 'search'])->name('search');
        Route::post('/', [QrLinkManagementController::class, 'store'])->name('store');
        Route::get('/{qrCode}', [QrLinkManagementController::class, 'show'])->name('show');
        Route::get('/{qrCode}/image', [QrLinkManagementController::class, 'png'])->name('png');
        Route::patch('/{qrCode}/statut', [QrLinkManagementController::class, 'toggle'])->name('toggle');
        Route::delete('/{qrCode}', [QrLinkManagementController::class, 'destroy'])->name('destroy');
    });
