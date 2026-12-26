<?php

use App\Http\Controllers\Inventory\InventoryExpiryController;
use App\Http\Controllers\Inventory\MaterialDatesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sprint 14 — Inventory Batch & Expiry
|--------------------------------------------------------------------------
|
| Route file واحد فقط للصلاحية.
| لا تعيد تعريف هذه المسارات داخل routes/web.php.
|
*/

Route::middleware([
    'auth',
    'location.scope',
    'password.changed',
    'can:inventory.view',
])
    ->prefix('inventory/expiry')
    ->name('inventory.expiry.')
    ->group(function (): void {

        Route::get(
            '/',
            [InventoryExpiryController::class, 'index']
        )->name('index');

        Route::get(
            '/print',
            [InventoryExpiryController::class, 'print']
        )->name('print');

        // Which materials have a date at all.
        Route::get('/materials', [MaterialDatesController::class, 'index'])->name('materials');
        Route::put('/materials', [MaterialDatesController::class, 'update'])->name('materials.update');
        Route::put('/materials/{product}', [MaterialDatesController::class, 'item'])
            ->whereNumber('product')->name('materials.item');

        Route::post(
            '/scan',
            [InventoryExpiryController::class, 'scan']
        )
            ->name('scan')
            ->middleware('can:inventory.expiry-alerts.run');
    });
