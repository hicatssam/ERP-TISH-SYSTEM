<?php

use App\Http\Controllers\Restaurant\RestaurantDashboardController;
use App\Http\Controllers\Restaurant\RestaurantMenuController;
use App\Http\Controllers\Restaurant\RestaurantPosController;
use App\Http\Controllers\Restaurant\RestaurantTableController;
use App\Http\Controllers\Restaurant\RestaurantDiningGroupController;
use App\Http\Controllers\Restaurant\TakeawayDailyReportController;
use App\Http\Middleware\EnsureModuleEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    'location.scope',
    'password.changed',
    EnsureModuleEnabled::class . ':restaurant',
    'can:restaurant.view',
])
    ->prefix('restaurant')
    ->name('restaurant.')
    ->group(function (): void {
        Route::get(
            '/',
            [RestaurantDashboardController::class, 'index']
        )->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | Restaurant Menu
        |--------------------------------------------------------------------------
        |
        | This is the sales-facing menu layer.
        | Products remain the inventory/accounting catalog.
        |
        */
        Route::middleware('can:restaurant_menu.view')
            ->prefix('menu')
            ->name('menu.')
            ->group(function (): void {
                Route::get(
                    '/',
                    [RestaurantMenuController::class, 'index']
                )->name('index');

                Route::get('/meal-schedules', [\App\Http\Controllers\Restaurant\MealScheduleController::class, 'index'])
                    ->name('meal-schedules.index')->middleware('can:restaurant_menu.manage');
                Route::post('/meal-schedules', [\App\Http\Controllers\Restaurant\MealScheduleController::class, 'update'])
                    ->name('meal-schedules.update')->middleware('can:restaurant_menu.manage');
                Route::post('/hours', \App\Http\Controllers\Restaurant\MenuHoursController::class)
                    ->name('hours.update')->middleware('can:restaurant_menu.manage');

                // TISH NOTIFICATION CENTER
                Route::get('/notifications', [
                    \App\Http\Controllers\Restaurant\MealPushAdminController::class,
                    'index'
                ])->name('notifications.index')
                  ->middleware('can:restaurant_menu.manage');

                Route::post('/notifications', [
                    \App\Http\Controllers\Restaurant\MealPushAdminController::class,
                    'update'
                ])->name('notifications.update')
                  ->middleware('can:restaurant_menu.manage');

                Route::post('/new-items', \App\Http\Controllers\Restaurant\MenuNewItemsController::class)
                    ->name('new-items')->middleware('can:restaurant_menu.manage');

                Route::controller(\App\Http\Controllers\Restaurant\MenuSeasonController::class)
                    ->prefix('season')->name('season.')->middleware('can:restaurant_menu.manage')
                    ->group(function (): void {
                        Route::get('/', 'index')->name('index');
                        Route::post('/', 'update')->name('update');
                        Route::post('/original', 'original')->name('original');
                    });

                Route::controller(\App\Http\Controllers\Restaurant\OrderFeedbackController::class)
                    ->prefix('feedback')->name('feedback.')->middleware('can:restaurant_menu.manage')
                    ->group(function (): void {
                        Route::get('/', 'index')->name('index');
                        Route::post('/', 'update')->name('update');
                    });

                Route::controller(\App\Http\Controllers\Restaurant\OfferCampaignController::class)
                    ->prefix('notifications/offers')->name('offers.')->middleware('can:restaurant_menu.manage')
                    ->group(function (): void {
                        Route::post('/', 'store')->name('store');
                        Route::post('/{offer}', 'update')->name('update')->whereNumber('offer');
                        Route::post('/{offer}/test', 'test')->name('test')->whereNumber('offer')->middleware('throttle:10,1,menu-offer-test:');
                    });


                Route::post(
                    '/',
                    [RestaurantMenuController::class, 'store']
                )
                    ->name('store')
                    ->middleware('can:restaurant_menu.manage');

                Route::put(
                    '/{menuItem}',
                    [RestaurantMenuController::class, 'update']
                )
                    ->name('update')
                    ->middleware('can:restaurant_menu.manage');

                Route::post(
                    '/{menuItem}/toggle-availability',
                    [RestaurantMenuController::class, 'toggleAvailability']
                )
                    ->name('toggle-availability')
                    ->middleware('can:restaurant_menu.manage');

                Route::post(
                    '/{menuItem}/toggle-status',
                    [RestaurantMenuController::class, 'toggleStatus']
                )
                    ->name('toggle-status')
                    ->middleware('can:restaurant_menu.manage');

                // TISH-MENU-CENTER-V51051
                Route::post(
                    '/{menuItem}/manage-visibility',
                    [RestaurantMenuController::class,'manageVisibility']
                )->name('manage-visibility')
                 ->middleware('can:restaurant_menu.manage');

                // TISH-MENU-LIFECYCLE-V51052
                Route::post(
                    '/{menuItem}/manage-lifecycle',
                    [RestaurantMenuController::class,'manageLifecycle']
                )->name('manage-lifecycle')
                 ->middleware('can:restaurant_menu.manage');

                // TISH-MENU-BULK-V51053
                Route::post(
                    '/bulk-manage',
                    [RestaurantMenuController::class,'bulkManage']
                )->name('bulk-manage')
                 ->middleware('can:restaurant_menu.manage');



            });

        Route::middleware('can:restaurant_menu.view')
            ->get('/takeaway-report', [TakeawayDailyReportController::class, 'index'])
            ->name('takeaway-report.index');

        Route::middleware('can:restaurant_menu.view')
            ->prefix('menu/banners')
            ->name('menu.banners.')
            ->group(function (): void {
                Route::get('/', [\App\Http\Controllers\Restaurant\MenuBannerController::class, 'index'])
                    ->name('index');

                Route::post('/', [\App\Http\Controllers\Restaurant\MenuBannerController::class, 'store'])
                    ->name('store')
                    ->middleware('can:restaurant_menu.manage');

                Route::post('/{banner}', [\App\Http\Controllers\Restaurant\MenuBannerController::class, 'update'])
                    ->name('update')
                    ->middleware('can:restaurant_menu.manage');

                Route::post('/{banner}/toggle-active', [\App\Http\Controllers\Restaurant\MenuBannerController::class, 'toggleActive'])
                    ->name('toggle-active')
                    ->middleware('can:restaurant_menu.manage');

                Route::delete('/{banner}', [\App\Http\Controllers\Restaurant\MenuBannerController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('can:restaurant_menu.manage');
            });

        Route::middleware([
            EnsureModuleEnabled::class . ':restaurant_pos',
            'can:restaurant_pos.use',
        ])->group(function (): void {
            Route::get(
                '/pos',
                [RestaurantPosController::class, 'index']
            )->name('pos.index');

            Route::get('/pos/customer-screen', [\App\Http\Controllers\Restaurant\PosCustomerScreenController::class, 'show'])
                ->name('pos.customer-screen');
            Route::get('/pos/customer-screen/playlist', [\App\Http\Controllers\Restaurant\PosCustomerScreenController::class, 'playlist'])
                ->name('pos.customer-screen.playlist');
            Route::get('/pos/customer-screen/media/{mediaId}', [\App\Http\Controllers\Restaurant\PosCustomerScreenController::class, 'media'])
                ->whereUuid('mediaId')->name('pos.customer-screen.media');
            Route::get('/pos/customer-screen/settings', [\App\Http\Controllers\Restaurant\PosCustomerScreenController::class, 'settings'])
                ->name('pos.customer-screen.settings');
            Route::post('/pos/customer-screen/settings', [\App\Http\Controllers\Restaurant\PosCustomerScreenController::class, 'update'])
                ->name('pos.customer-screen.update');

            Route::get(
                '/pos/catalog',
                [RestaurantPosController::class, 'catalog']
            )->name('pos.catalog');

            // The screen's background reads, together. Each part checks its own permission.
            Route::get('/pos/pulse', \App\Http\Controllers\Restaurant\PosPulseController::class)
                ->name('pos.pulse');

            // Attendance and the cash shift from the cashier screen.
            Route::get('/pos/shift', [\App\Http\Controllers\Restaurant\PosShiftController::class, 'show'])
                ->name('pos.shift');
            Route::post('/pos/shift/start', [\App\Http\Controllers\Restaurant\PosShiftController::class, 'start'])
                ->middleware('throttle:20,1,pos-shift')->name('pos.shift.start');
            Route::post('/pos/shift/end', [\App\Http\Controllers\Restaurant\PosShiftController::class, 'end'])
                ->middleware('throttle:20,1,pos-shift')->name('pos.shift.end');
            Route::post('/pos/shift/expense', [\App\Http\Controllers\Restaurant\PosShiftController::class, 'expense'])
                ->middleware('throttle:20,1,pos-shift')->name('pos.shift.expense');

            Route::get('/pos/sale-status/{token}', [RestaurantPosController::class, 'saleStatus'])
                ->whereUuid('token')->name('pos.sale-status');

            Route::get('/pos/cart-availability', [RestaurantPosController::class, 'cartAvailability'])
                ->name('pos.cart-availability');
            Route::get('/pos/menu-availability', [RestaurantPosController::class, 'menuAvailability'])
                ->name('pos.menu-availability');
            Route::post('/pos/menu-availability', [RestaurantPosController::class, 'setMenuAvailability'])
                ->name('pos.menu-availability.set');
            Route::get('/pos/receipt-search', [RestaurantPosController::class, 'receiptSearch'])
                ->name('pos.receipt-search');

            // TISH-UNIFIED-EDIT-ROUTES-V1

            Route::get(
                '/pos/orders/{order}/unified-edit',
                [RestaurantPosController::class, 'unifiedEditSnapshot']
            )->name('pos.orders.unified-edit.snapshot');

            Route::post(
                '/pos/orders/{order}/unified-edit',
                [RestaurantPosController::class, 'unifiedEditSave']
            )->name('pos.orders.unified-edit.save');

            Route::post(
                '/pos/orders/{order}/unified-edit/details',
                [RestaurantPosController::class, 'unifiedEditDetails']
            )->name('pos.orders.unified-edit.details');

            Route::post('/pos/orders/{order}/sales-channel', \App\Http\Controllers\Restaurant\OrderSalesChannelController::class)
                ->name('pos.orders.channel');

            // A manager corrects an invoice that was already paid.
            Route::get('/pos/orders/{order}/correction', [\App\Http\Controllers\Restaurant\PaidInvoiceCorrectionController::class, 'show'])
                ->name('pos.orders.correction');
            Route::post('/pos/orders/{order}/correction', [\App\Http\Controllers\Restaurant\PaidInvoiceCorrectionController::class, 'store'])
                ->middleware('throttle:120,1,pos-correction')->name('pos.orders.correction.store');

            Route::get('/pos/orders/{order}/queued-lines', [RestaurantPosController::class, 'queuedKitchenLines'])
                ->name('pos.orders.queued-lines');
            Route::post('/pos/orders/{order}/cancel-queued-line', [RestaurantPosController::class, 'cancelQueuedKitchenLine'])
                ->name('pos.orders.cancel-queued-line');


            // TISH-HOSPITALITY-RECOVERY-ROUTE-V1

            Route::match(
                ['get', 'post'],
                '/pos/orders/{order}/hospitality-recovery',
                [RestaurantPosController::class, 'recoverHospitality']
            )->name('pos.orders.hospitality-recovery')
             ->middleware('can:orders.create');

            // TISH-HOSPITALITY-V1
            Route::post(
                '/pos/orders/{order}/hospitality',
                [RestaurantPosController::class, 'applyHospitality']
            )->name('pos.orders.hospitality')
             ->middleware('can:orders.create');

            // TISH-APPEND-V36
            Route::match(
                ['get','post'],
                '/pos/orders/{order}/append-item',
                [RestaurantPosController::class,'appendPosItem']
            )->name('pos.orders.append-item')
             ->middleware('can:orders.create');

            Route::get('/pos/customers', [RestaurantPosController::class, 'customers'])
                ->name('pos.customers.index');
            Route::post('/pos/customers/quick', [RestaurantPosController::class, 'quickStoreCustomer'])
                ->name('pos.customers.quick-store')
                ->middleware('can:customers.create');

            Route::controller(\App\Http\Controllers\Restaurant\PosCustomerDetailsController::class)
                ->prefix('/pos/customers/{customer}')->whereNumber('customer')->name('pos.customers.')
                ->middleware('can:customers.update')
                ->group(function (): void {
                    Route::get('/details', 'show')->name('details');
                    Route::patch('/details', 'update')->name('details.update');
                });

            Route::get('/pos/tables/{restaurantTable}/account', [RestaurantPosController::class, 'tableAccount'])
                ->name('pos.tables.account');


            // TISH-TABLE-SETTLEMENT-V510570

            Route::get(
                '/pos/table-settlement/{order}',
                [\App\Http\Controllers\Restaurant\TishTableSettlementController::class,'show']
            )->name('pos.tables.settlement.show');

            Route::post(
                '/pos/table-settlement/{order}',
                [\App\Http\Controllers\Restaurant\TishTableSettlementController::class,'store']
            )->name('pos.tables.settlement.store');

            // TISH-TABLE-CENTER-V40.3.2

            Route::get(
                '/pos/table-center/feed',
                [\App\Http\Controllers\Restaurant\PosTableCenterController::class,'feed']
            )->name('pos.tables.center.feed');

            Route::post(
                '/pos/table-center/{restaurantTable}/close',
                [\App\Http\Controllers\Restaurant\PosTableCenterController::class,'close']
            )->name('pos.tables.center.close')
                ->middleware('can:restaurant_tables.close_session');


            Route::get('/pos/dining-groups/{restaurantDiningGroup}/account', [RestaurantPosController::class, 'diningGroupAccount'])
                ->name('pos.groups.account');

            // TISH-POS-FOLLOWUP-V29123
            Route::get('/pos/followup-orders', [RestaurantPosController::class, 'followupOrders'])->name('pos.followup-orders')->middleware('can:orders.view');

            // TISH-KITCHEN-READY-FEED-V1
            Route::get(
                '/pos/kitchen-ready-orders',
                [
                    RestaurantPosController::class,
                    'kitchenReadyOrders'
                ]
            )->name('pos.kitchen-ready-orders')
             ->middleware('can:orders.view');

            Route::get('/pos/qr-orders', [RestaurantPosController::class, 'qrOrders'])
                ->name('pos.qr-orders');

            // TISH POS V2 UNIFIED ORDER CENTER
            Route::get(
                '/pos/order-center',
                [\App\Http\Controllers\Restaurant\PosOrderCenterController::class,'index']
            )->name('pos.order-center');

            Route::get(
                '/pos/finance-center',
                [\App\Http\Controllers\Restaurant\PosFinanceCenterController::class,'index']
            )->name('pos.finance-center');

            Route::get(
                '/pos/operations-center',
                [\App\Http\Controllers\Restaurant\PosOperationsCenterController::class,'index']
            )->name('pos.operations-center');

            Route::get(
                '/pos/report-center',
                [\App\Http\Controllers\Restaurant\PosReportCenterController::class,'index']
            )->name('pos.report-center');

            Route::get(
                '/pos/refunds/{payment}/status',
                [\App\Http\Controllers\Restaurant\PosRefundStatusController::class,'show']
            )->middleware('throttle:60,1')
              ->name('pos.refund-status');

            // TISH-QR-HISTORY-V29127391
            Route::get('/pos/qr-history',
                [\App\Http\Controllers\Restaurant\PosQrHistoryController::class,'index'])
                ->name('pos.qr-history');

            Route::get('/pos/qr-history/pdf',
                [\App\Http\Controllers\Restaurant\PosQrHistoryController::class,'pdf'])
                ->middleware('throttle:10,1')
                ->name('pos.qr-history.pdf');

            Route::get('/pos/drafts', [RestaurantPosController::class, 'draftOrders'])
                ->name('pos.drafts');
            Route::patch('/pos/drafts/{order}/items', [RestaurantPosController::class, 'updateDraftItems'])
                ->name('pos.drafts.items.update');
            Route::post('/pos/drafts/{order}/cancel', [RestaurantPosController::class, 'cancelDraft'])
                ->name('pos.drafts.cancel');

            Route::post('/pos/orders/{order}/transfer-table', [RestaurantPosController::class, 'transferTable'])
                ->name('pos.orders.transfer-table');


            Route::match(['get','post'],
                '/pos/orders/{order}/collect-transfer',
                [RestaurantPosController::class, 'collectTransfer'])
                ->name('pos.orders.collect-transfer')
                ->middleware('can:payments.record');

            Route::post('/pos/orders/{order}/status', [RestaurantPosController::class, 'orderStatus'])
                ->name('pos.orders.status');

            Route::get('/pos/orders/{order}/invoice-print', [RestaurantPosController::class, 'printInvoice'])
                ->name('pos.orders.invoice-print');

            // TISH-POS-FOLLOWUP-NOTES-V29127311
            Route::get('/pos/orders/{order}/notes',
                [\App\Http\Controllers\Restaurant\PosOrderFollowupNoteController::class, 'index'])
                ->name('pos.orders.notes.index');

            Route::post('/pos/orders/{order}/notes',
                [\App\Http\Controllers\Restaurant\PosOrderFollowupNoteController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('pos.orders.notes.store');

            Route::get('/pos/orders/{order}/kitchen-print', [RestaurantPosController::class, 'printKitchen'])
                ->name('pos.orders.kitchen-print');

            Route::post(
                '/pos/orders',
                [RestaurantPosController::class, 'store']
            )
                ->name('pos.orders.store')
                ->middleware('can:orders.create');
        });

        Route::middleware([
            EnsureModuleEnabled::class . ':restaurant_tables',
            'can:restaurant_tables.view',
        ])
            ->prefix('tables')
            ->name('tables.')
            ->group(function (): void {
                Route::get(
                    '/',
                    [RestaurantTableController::class, 'index']
                )->name('index');

                Route::get(
                    '/status-feed',
                    [RestaurantTableController::class, 'statusFeed']
                )->name('status-feed');
                Route::post('/groups', [RestaurantDiningGroupController::class, 'store'])
                    ->name('groups.store')
                    ->middleware('can:restaurant_tables.open_session');

                Route::get('/groups/{restaurantDiningGroup}', [RestaurantDiningGroupController::class, 'show'])
                    ->name('groups.show');


                Route::post(
                    '/areas',
                    [RestaurantTableController::class, 'storeArea']
                )
                    ->name('areas.store')
                    ->middleware('can:restaurant_tables.manage');

                Route::post(
                    '/',
                    [RestaurantTableController::class, 'storeTable']
                )
                    ->name('store')
                    ->middleware('can:restaurant_tables.manage');

                Route::get('/{restaurantTable}/qr/print',
                    [\App\Http\Controllers\Restaurant\RestaurantTableQrController::class, 'print'])
                    ->name('qr.print')
                    ->middleware('can:restaurant_tables.manage');

                Route::get('/{restaurantTable}/qr/png',
                    [\App\Http\Controllers\Restaurant\RestaurantTableQrController::class, 'png'])
                    ->name('qr.png')
                    ->middleware('can:restaurant_tables.manage');

                // TISH-TABLE-EDIT-V39
                Route::put(
                    '/{restaurantTable}',
                    [RestaurantTableController::class, 'updateTable']
                )
                    ->name('update')
                    ->middleware('can:restaurant_tables.manage');

                // TISH-TABLE-DELETE-V39.4

                Route::delete(
                    '/{restaurantTable}',
                    [RestaurantTableController::class, 'destroyTable']
                )
                    ->name('destroy')
                    ->middleware('can:restaurant_tables.manage');

                Route::post(
                    '/{restaurantTable}/toggle',
                    [RestaurantTableController::class, 'toggleTable']
                )
                    ->name('toggle')
                    ->middleware('can:restaurant_tables.manage');

                Route::post(
                    '/{restaurantTable}/open',
                    [RestaurantTableController::class, 'openSession']
                )
                    ->name('open')
                    ->middleware('can:restaurant_tables.open_session');

                Route::get(
                    '/{restaurantTable}/account',
                    [RestaurantTableController::class, 'account']
                )->name('account');

                Route::post(
                    '/{restaurantTable}/close',
                    [RestaurantTableController::class, 'closeSession']
                )
                    ->name('close')
                    ->middleware('can:restaurant_tables.close_session');
            });
    });
