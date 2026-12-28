<?php

use App\Http\Controllers\CustomerOrdering\CustomerMenuAssetController;
use App\Http\Controllers\CustomerOrdering\CustomerMenuController;
use App\Http\Controllers\CustomerOrdering\TishPushSubscriptionController;
use App\Http\Controllers\Sales\OrderController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;

use Illuminate\Support\Facades\Route;

Route::get('menu-assets/{path}', [CustomerMenuAssetController::class, 'show'])
    ->where('path', '.*')
    ->name('customer-menu.assets.show');

// Each limit below has its own counter name. Without one, all of them share a
// single counter per address, and the background checks of a few phones on the
// restaurant's Wi-Fi use up the limit for sending an order.
// TISH-QR-NO-CACHE-V5074
Route::prefix('menu')->name('customer-menu.')
    ->middleware(\App\Http\Middleware\TishMenuContextNoCache::class)
    ->group(function (): void {
    Route::get('/', [CustomerMenuController::class, 'index'])->name('index');
    Route::get('manifest.webmanifest', [\App\Http\Controllers\PwaController::class, 'customerMenuManifest'])->name('manifest');

    Route::get('track/{token}', [CustomerMenuController::class, 'track'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')->name('track');

    Route::post('track/{token}/payment-proof', [CustomerMenuController::class, 'uploadPaymentProof'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')->name('payment-proof')->middleware('throttle:10,1,menu-proof:');

    Route::post('track/{token}/payment-retry', [CustomerMenuController::class, 'retryPayment'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')
        ->middleware('throttle:5,1,menu-retry:')
        ->name('payment-retry');

    Route::get('track/{token}/status', [CustomerMenuController::class, 'status'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')->name('status');

    Route::post('track/{token}/feedback', \App\Http\Controllers\CustomerOrdering\TishOrderFeedbackController::class)
        ->where('token', '[A-Za-z0-9_-]{20,80}')->middleware('throttle:8,1,menu-feedback:')->name('feedback');

    // Public tokens scope subscriptions to the customer's own order.
    Route::get('push/public-key', [TishPushSubscriptionController::class, 'key'])
        ->middleware('throttle:30,1,menu-push-key:')->name('push.public-key');
    Route::post('track/{token}/push-subscription', [TishPushSubscriptionController::class, 'save'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')->middleware('throttle:8,1,menu-push:')->name('push.save');
    Route::delete('track/{token}/push-subscription', [TishPushSubscriptionController::class, 'delete'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')->middleware('throttle:8,1,menu-push:')->name('push.delete');

    // Paying the order from a wallet. Few tries: each one sends a message to somebody's phone.
    Route::controller(\App\Http\Controllers\CustomerOrdering\WalletPaymentController::class)
        ->prefix('track/{token}/pay')->where(['token' => '[A-Za-z0-9_-]{20,80}'])->name('wallet-pay')
        ->group(function (): void {
            Route::get('/', 'show');
            Route::get('status', 'status')->middleware('throttle:60,1,menu-wallet-status:')->name('.status');
            Route::post('code', 'sendCode')->middleware('throttle:6,1,menu-wallet-code:')->name('.code');
            Route::post('charge', 'charge')->middleware('throttle:10,1,menu-wallet-charge:')->name('.charge');
            Route::post('on-pickup', 'payOnPickup')->middleware('throttle:6,1,menu-wallet-pickup:')->name('.on-pickup');
        });

    Route::get('track/{token}/invoice', [CustomerMenuController::class, 'invoice'])
        ->where('token', '[A-Za-z0-9_-]{20,80}')->name('invoice');

    // Before the branch addresses, so "offer" is never read as a branch code.
    Route::get('offer/{token}', \App\Http\Controllers\CustomerOrdering\TishOfferController::class)
        ->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1,menu-offer:')->name('offer');

    // Every one of these lives under {location:code}/... so none of them
    // can ever collide with the single-segment catch-all "show" route
    // further down, regardless of registration order.
    Route::get('{location:code}/my-orders', [CustomerMenuController::class, 'myOrders'])->name('my-orders');
    Route::get('{location:code}/tables', [CustomerMenuController::class, 'tables'])->name('tables');
    Route::get('{location:code}/queue-status', [CustomerMenuController::class, 'queueStatus'])->name('queue-status');
    Route::get('{location:code}/payment-options', [CustomerMenuController::class, 'paymentOptions'])->name('payment-options');

    Route::get('{location:code}/meal-schedules', [\App\Http\Controllers\CustomerOrdering\MealScheduleStatusController::class, 'show'])
        ->middleware('throttle:300,1,menu-meals:')->name('meal-schedules');

    
    Route::get(
        '{location:code}/product-availability',
        \App\Http\Controllers\CustomerOrdering\MenuAvailabilityController::class
    )->middleware('throttle:300,1,menu-stock:')->name('product-availability');

    Route::get('{location:code}/products', [CustomerMenuController::class, 'products'])->name('products');
    Route::get('{location:code}/product/{product}', [CustomerMenuController::class, 'productShow'])
        ->whereNumber('product')->name('product.show');
    Route::get('{location:code}/favorites', [CustomerMenuController::class, 'favorites'])->name('favorites');

    Route::get('{location:code}/cart', [CartController::class, 'index'])->name('cart');
    Route::get('{location:code}/checkout', [CheckoutController::class, 'index'])->name('checkout');

    Route::post('{location:code}/orders', [CustomerMenuController::class, 'store'])
        ->middleware('throttle:20,1,menu-order:')->name('orders.store');

    // The single-segment catch-all must stay last in the group: it would
    // otherwise swallow every route above it (e.g. GET /menu/cart would
    // have matched here with "cart" bound as the location code).
    Route::get('{location:code}', [CustomerMenuController::class, 'show'])->name('show');
});

Route::post('orders/{order}/customer-message', [OrderController::class, 'updateCustomerMessage'])
    ->whereNumber('order')
    ->middleware(['auth', 'location.scope', 'password.changed', 'can:orders.update'])
    ->name('orders.customer-message');


// TISH-MEAL-PUSH-API-V1
Route::post(
    'menu/track/{token}/meal-push-subscription',
    [\App\Http\Controllers\CustomerOrdering\TishMealPushController::class, 'save']
)->where('token', '[A-Za-z0-9_-]{20,80}')
  ->middleware('throttle:8,1,menu-meal-push:')
  ->name('customer-menu.meal-push.save');

Route::delete(
    'menu/meal-push-subscription',
    [\App\Http\Controllers\CustomerOrdering\TishMealPushController::class, 'unsubscribe']
)->middleware('throttle:8,1,menu-meal-push:')
  ->name('customer-menu.meal-push.unsubscribe');



// TISH-VISITOR-PUSH-V1
Route::post(
    'menu/{location:code}/visitor-push',
    [\App\Http\Controllers\CustomerOrdering\TishVisitorPushController::class, 'save']
)->middleware('throttle:10,1,menu-visitor:')
  ->name('customer-menu.visitor-push.save');

Route::post(
    'menu/{location:code}/visitor-push/status',
    [\App\Http\Controllers\CustomerOrdering\TishVisitorPushController::class, 'status']
)->middleware('throttle:30,1,menu-visitor-status:')
  ->name('customer-menu.visitor-push.status');

