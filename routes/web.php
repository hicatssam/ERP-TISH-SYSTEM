<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\LocationProductController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\PaymentCheckoutSettingsController;
use App\Http\Controllers\Inventory\DishRecipeController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Inventory\MaterialCountingController;
use App\Http\Controllers\Inventory\MenuDeductionController;
use App\Http\Controllers\Inventory\PreparedMaterialController;
use App\Http\Controllers\Inventory\StockEntryController;
use App\Http\Controllers\Inventory\StockMovementController;
use App\Http\Controllers\Inventory\StockCountController;
use App\Http\Controllers\Inventory\StockRequestController;
use App\Http\Controllers\Inventory\StockTransferController;
use App\Http\Controllers\Sales\CustomerController;
use App\Http\Controllers\Sales\OrderController;
use App\Http\Controllers\Sales\SpecialCakeOrderController;
use App\Http\Controllers\Sales\ShowroomCakeRequestController;
use App\Http\Controllers\Sales\BranchOrderBulkDeletionController;
use App\Http\Controllers\Sales\ShowroomCakeDailyReportController;
use App\Http\Controllers\Sales\ShowroomSweetsRequestController;
use App\Http\Controllers\Sales\BranchShipmentController;
use App\Http\Controllers\Finance\CustomerAccountController;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Controllers\Finance\IncomingBankTransferController;
use App\Http\Controllers\Finance\CashSessionController;
use App\Http\Controllers\Finance\DailyCashReconciliationController;
use App\Http\Controllers\Finance\ExpenseController;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Controllers\Finance\FinancialPeriodController;
use App\Http\Controllers\Finance\FinancialDashboardController;
use App\Http\Controllers\Finance\FinancialAuditController;
use App\Http\Controllers\Finance\AccountingLedgerController;
use App\Http\Controllers\Finance\EmployeePurchaseController;
use App\Http\Controllers\Finance\AccountingBooksController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Reports\NativeReportController;
use App\Http\Controllers\Reports\ReportScheduleController;
use App\Http\Controllers\Reports\ShowroomSweetsRequestsReportController;
use App\Http\Controllers\Reports\TomorrowPreparationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrdersAppController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\SalesChannelController;
use App\Http\Controllers\Inventory\StockReceivingInvoiceController;
use App\Http\Controllers\Inventory\ShowroomDailyReportController;
use App\Http\Controllers\Procurement\GoodsReceiptController;
use App\Http\Controllers\Procurement\ExchangeRateController;
use App\Http\Controllers\Procurement\ProcurementDashboardController;
use App\Http\Controllers\Procurement\ProcurementReportController;
use App\Http\Controllers\Procurement\PurchaseOrderController;
use App\Http\Controllers\Procurement\PurchaseReturnController;
use App\Http\Controllers\Procurement\SupplierController;
use App\Http\Controllers\Procurement\SupplierInvoiceController;
use App\Http\Controllers\Procurement\SupplierPaymentController;
use App\Http\Controllers\Admin\LocationPaymentAccountController;
use App\Http\Controllers\System\HealthController;
use App\Http\Controllers\System\HomeController;
use App\Http\Controllers\Assistant\AiAssistantController;
// Public customer-menu routes live only in routes/customer-ordering.php.
// Keeping one owner prevents duplicate URIs, duplicate names and controller drift.

// ─── Health ────────────────────────────────────────────────────────────────
Route::get('/up', [HealthController::class, 'show'])
    ->name('health.up');

// ─── Auth ──────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:5,1,tish-login:')
        ->name('login.post');
});


// The private staff link; see App\Support\StaffDoor.
Route::get('/staff/{key}', [\App\Http\Controllers\Admin\StaffDoorController::class, 'open'])
    ->where('key', '[A-Za-z0-9]{40}')
    ->middleware('throttle:20,1,tish-staff-door:')
    ->name('staff-door');

Route::get('/', HomeController::class)->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::view('/services', 'pages.services')->name('services');
Route::view('/details', 'pages.details')->name('details');
Route::view('/contact', 'pages.contact')->name('contact');

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Authenticated ─────────────────────────────────────────────────────────
Route::middleware(['auth', 'location.scope'])->group(function () {

    // Force password change
    Route::get('/change-password', [ChangePasswordController::class, 'show'])->name('auth.change-password');
    Route::post('/change-password', [ChangePasswordController::class, 'update'])->name('auth.change-password.post');

    // All routes below require password to be changed
    Route::middleware('password.changed')->group(function () {

        Route::get('/assistant', [AiAssistantController::class, 'index'])
            ->name('assistant.index');
        Route::get('/assistant/start', [AiAssistantController::class, 'start'])
            ->name('assistant.start');
        Route::post('/assistant/ask', [AiAssistantController::class, 'ask'])
            ->middleware('throttle:20,1,assistant:')
            ->name('assistant.ask');

      require __DIR__ . '/procurement.php';

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('can:dashboard.view')
            ->name('dashboard');

        // Profile
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.show');
        Route::get('/profile/image', [ProfileController::class, 'image'])->name('profile.image');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/password', [ChangePasswordController::class, 'updateFromProfile'])->name('password.change');

        // Standalone orders PWA; same authenticated user and existing notification scope.
        Route::get('/orders-app', [OrdersAppController::class, 'index'])->name('orders-app.index');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->middleware('background')->name('notifications.count');
        Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
        Route::get('/notifications/pending-order-alerts', [NotificationController::class, 'pendingOrderAlerts'])->name('notifications.pending-order-alerts');
        Route::get('/notifications/check-new', [NotificationController::class, 'checkNew'])->middleware('background')->name('notifications.check-new');
        Route::delete('/notifications/destroy-read', [NotificationController::class, 'destroyRead'])->name('notifications.destroy-read');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

        // ─── Locations ─────────────────────────────────────────────────────
        Route::middleware('can:locations.manage')->group(function () {
            Route::resource('locations', LocationController::class);
            Route::post('locations/{location}/toggle', [LocationController::class, 'toggleStatus'])->name('locations.toggle');
        });

        // ─── Employees ─────────────────────────────────────────────────────
        Route::get('employees/{employee}/image', [EmployeeController::class, 'image'])->name('employees.image');
        Route::middleware('can:employees.manage')->group(function () {
            Route::resource('employees', EmployeeController::class);
            Route::post('employees/{employee}/toggle', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle');
        });

        Route::post('employees/{employee}/create-user', [EmployeeController::class, 'createUser'])
            ->name('employees.create-user')->middleware('can:users.create');

        // ─── Users — every action is separately authorized ────────────────
        Route::middleware('can:users.view')->group(function () {
            Route::resource('users', UserController::class)->only(['index']);
            Route::get('users/{user}/image', [UserController::class, 'image'])->name('users.image');
        });
        Route::resource('users', UserController::class)->only(['create', 'store'])
            ->middleware('can:users.create');
        Route::resource('users', UserController::class)->only(['edit', 'update'])
            ->middleware('can:users.update');
        Route::resource('users', UserController::class)->only(['destroy'])
            ->middleware('can:users.delete');
        Route::post('users/{user}/toggle', [UserController::class, 'toggleStatus'])
            ->name('users.toggle')->middleware('can:users.toggle');
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password')->middleware('can:users.reset_password');
        Route::match(['POST', 'PATCH'], 'users/{user}/assign-role', [UserController::class, 'assignRole'])
            ->name('users.assign-role')->middleware('can:users.assign_role');

        // ─── Roles — separate list, audit, add, edit and deletion ─────────
        Route::get('roles/audit', [RoleController::class, 'audit'])
            ->name('roles.audit')->middleware('can:roles.audit');
        // Register /create before /{role}, otherwise the static URI would
        // be consumed by the model-bound show endpoint.
        Route::resource('roles', RoleController::class)->only(['create', 'store'])
            ->middleware('can:roles.create');
        Route::resource('roles', RoleController::class)->only(['index', 'show'])
            ->middleware('can:roles.view');
        Route::post('roles/discount-limits', \App\Http\Controllers\Admin\RoleDiscountLimitController::class)
            ->name('roles.discount-limits')->middleware('can:roles.update');
        Route::resource('roles', RoleController::class)->only(['edit', 'update'])
            ->middleware('can:roles.update');
        Route::resource('roles', RoleController::class)->only(['destroy'])
            ->middleware('can:roles.delete');

        // ─── Payment Methods ────────────────────────────────────────────────
Route::middleware('can:payment_methods.manage')->group(function () {
    Route::get('payment-methods/create', [PaymentMethodController::class, 'create'])->name('payment-methods.create');
    Route::post('payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::get('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'show'])->name('payment-methods.show');
    Route::get('payment-methods/{paymentMethod}/edit', [PaymentMethodController::class, 'edit'])->name('payment-methods.edit');
    Route::put('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::delete('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');
    Route::post('payment-methods/{paymentMethod}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
});

Route::middleware('can:payment_methods.view')->group(function () {
    Route::get('payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
});


Route::prefix('locations/{location}')
    ->name('locations.payment-accounts.')
    ->middleware('can:payment_methods.manage')
    ->group(function () {

        Route::get(
            '/payment-accounts',
            [LocationPaymentAccountController::class, 'index']
        )->name('index');

        Route::post(
            '/payment-accounts',
            [LocationPaymentAccountController::class, 'store']
        )->name('store');

        Route::put(
            '/payment-accounts/{account}',
            [LocationPaymentAccountController::class, 'update']
        )->name('update');

        Route::delete(
            '/payment-accounts/{account}',
            [LocationPaymentAccountController::class, 'destroy']
        )->name('destroy');
    });
    
        // ─── Categories & Products ─────────────────────────────────────────
        /*
         * IMPORTANT:
         * Static create routes must be registered before dynamic {category}/{product}
         * show routes. Otherwise "/categories/create" is captured by
         * "/categories/{category}" and implicit model binding returns 404.
         */

        // Catalog creation.
        Route::middleware('can:products.create')->group(function () {
            Route::resource('categories', CategoryController::class)
                ->only(['create', 'store']);

            Route::resource('products', ProductController::class)
                ->only(['create', 'store']);
        });

        // Read-only catalog access.
        Route::middleware('can:products.view')->group(function () {
            Route::resource('categories', CategoryController::class)
                ->only(['index', 'show']);

            Route::resource('products', ProductController::class)
                ->only(['index', 'show']);

            Route::resource('products.location-products', LocationProductController::class)
                ->only(['index'])
                ->shallow();
        });

        // Catalog changes, availability and branch-specific settings.
        Route::middleware('can:products.update')->group(function () {
            Route::resource('categories', CategoryController::class)
                ->only(['edit', 'update', 'destroy']);

            Route::post(
                'categories/{category}/toggle-status',
                [CategoryController::class, 'toggleStatus']
            )->name('categories.toggle-status');

            Route::resource('products', ProductController::class)
                ->only(['edit', 'update', 'destroy']);

            Route::post('products/{product}/gallery', [ProductController::class, 'updateGallery'])
                ->name('products.gallery.update');

            Route::post(
                'products/{product}/toggle-status',
                [ProductController::class, 'toggleStatus']
            )->name('products.toggle-status');

            Route::resource('products.location-products', LocationProductController::class)
                ->only(['store', 'update', 'destroy'])
                ->shallow();
        });

        // Product variants use the existing product permissions and branch access checks.
        Route::get('products/{product}/variants', [ProductVariantController::class, 'index'])
            ->middleware('can:products.view')
            ->name('products.variants.index');

        Route::middleware('can:products.update')->group(function () {
            Route::resource('products.variants', ProductVariantController::class)
                ->only(['create', 'store', 'edit', 'update']);
            Route::post('products/{product}/variants/{variant}/toggle', [ProductVariantController::class, 'toggle'])
                ->name('products.variants.toggle');
        });

        // ─── Inventory ─────────────────────────────────────────────────────
        Route::middleware('can:inventory.view')->group(function () {
            Route::get(
                'inventory',
                [InventoryController::class, 'index']
            )->name('inventory.index');

            Route::get(
                'inventory/movements',
                [StockMovementController::class, 'index']
            )->name('inventory.movements');

            Route::post(
                'inventory/adjust',
                [InventoryController::class, 'adjust']
            )
                ->middleware('can:inventory.adjust')
                ->name('inventory.adjust');

            Route::get('inventory/shopping', [InventoryController::class, 'shopping'])->name('inventory.shopping');
            Route::get('inventory/menu', [MenuDeductionController::class, 'index'])->name('inventory.menu');
            Route::get('inventory/usage', [MenuDeductionController::class, 'usage'])->name('inventory.usage');
            Route::get('inventory/prepared', [PreparedMaterialController::class, 'index'])->name('inventory.prepared');
            Route::post('inventory/prepared', [PreparedMaterialController::class, 'store'])->name('inventory.prepared.store');
            Route::get('inventory/prepared/{product}/recipe', [PreparedMaterialController::class, 'edit'])->whereNumber('product')->name('inventory.prepared.recipe');
            Route::put('inventory/prepared/{product}/recipe', [PreparedMaterialController::class, 'update'])->whereNumber('product')->name('inventory.prepared.recipe.save');
            Route::get('inventory/menu/{menuItem}/recipe', [DishRecipeController::class, 'edit'])->whereNumber('menuItem')->name('inventory.menu.recipe');
            Route::put('inventory/menu/{menuItem}/recipe', [DishRecipeController::class, 'update'])->whereNumber('menuItem')->name('inventory.menu.recipe.save');
            Route::patch('inventory/menu/{menuItem}', [MenuDeductionController::class, 'update'])
                ->whereNumber('menuItem')->name('inventory.menu.update');
            Route::get('inventory/items/{product}', [InventoryController::class, 'item'])
                ->whereNumber('product')->name('inventory.item');
            Route::post('inventory/items/{product}/minimum', [InventoryController::class, 'minimum'])
                ->whereNumber('product')->name('inventory.item.minimum');
            Route::put('inventory/items/{product}/pack', [MaterialCountingController::class, 'pack'])
                ->whereNumber('product')->name('inventory.item.pack');
            Route::put('inventory/items/{product}/daily', [MaterialCountingController::class, 'daily'])
                ->whereNumber('product')->name('inventory.item.daily');

            /*
             * مهم:
             * هذا route لازم يظل بعد inventory/movements
             * ومقيد برقم حتى لا يلتقط expiry أو أي route ثابت.
             */
            Route::get(
                'inventory/{location}',
                [InventoryController::class, 'show']
            )
                ->whereNumber('location')
                ->name('inventory.show');
        });

        Route::middleware('can:inventory.count')->group(function () {
            Route::get('inventory/entry', [StockEntryController::class, 'create'])->name('inventory.entry');
            Route::post('inventory/entry', [StockEntryController::class, 'store'])->name('inventory.entry.store');

            Route::resource(
                'stock-counts',
                StockCountController::class
            );

            Route::post(
                'stock-counts/{stockCount}/approve',
                [StockCountController::class, 'approve']
            )->name('stock-counts.approve');
        });

        // ─── Showroom Daily Report ─────────────────────────────────────────
        Route::get(
            'showroom-daily-reports',
            [ShowroomDailyReportController::class, 'index']
        )->name('showroom-daily-reports.index');

        Route::post(
            'showroom-daily-reports',
            [ShowroomDailyReportController::class, 'create']
        )->name('showroom-daily-reports.create');

        Route::put(
            'showroom-daily-reports/{showroomDailyReport}',
            [ShowroomDailyReportController::class, 'update']
        )->name('showroom-daily-reports.update');

        Route::post(
            'showroom-daily-reports/{showroomDailyReport}/submit',
            [ShowroomDailyReportController::class, 'submit']
        )->name('showroom-daily-reports.submit');

        Route::post(
            'showroom-daily-reports/{showroomDailyReport}/approve',
            [ShowroomDailyReportController::class, 'approve']
        )->name('showroom-daily-reports.approve');

        Route::post(
            'showroom-daily-reports/{showroomDailyReport}/return',
            [ShowroomDailyReportController::class, 'returnForCorrection']
        )->name('showroom-daily-reports.return');

        Route::post(
            'showroom-daily-reports/{showroomDailyReport}/reopen',
            [ShowroomDailyReportController::class, 'reopen']
        )->name('showroom-daily-reports.reopen');

        Route::get(
            'showroom-daily-reports/{showroomDailyReport}/print',
            [ShowroomDailyReportController::class, 'print']
        )->name('showroom-daily-reports.print');

        Route::get(
            'showroom-daily-reports/{showroomDailyReport}/pdf',
            [ShowroomDailyReportController::class, 'pdf']
        )->name('showroom-daily-reports.pdf');

        Route::get(
            'showroom-daily-reports/{showroomDailyReport}/excel',
            [ShowroomDailyReportController::class, 'excel']
        )->name('showroom-daily-reports.excel');


        // ─── Stock Requests ────────────────────────────────────────────────
        Route::middleware('can:stock_requests.create')->group(function () {
            Route::resource('stock-requests', StockRequestController::class);
            Route::post('stock-requests/{stockRequest}/submit', [StockRequestController::class, 'submit'])->name('stock-requests.submit');
            Route::post('stock-requests/{stockRequest}/review', [StockRequestController::class, 'review'])->name('stock-requests.review')->middleware('can:stock_requests.review');
        });

        // ─── Stock Transfers ───────────────────────────────────────────────
        Route::middleware('can:stock_transfers.view')->group(function () {
            Route::resource('stock-transfers', StockTransferController::class);
            Route::post('stock-transfers/{stockTransfer}/dispatch', [StockTransferController::class, 'dispatch'])
                ->name('stock-transfers.dispatch')
                ->middleware('can:stock_transfers.dispatch');
            Route::post('stock-transfers/{stockTransfer}/receive', [StockTransferController::class, 'receive'])
                ->name('stock-transfers.receive')
                ->middleware('can:stock_transfers.receive');
        });

        // ─── Branch Receiving Invoices ─────────────────────────────────────
        Route::middleware('can:stock_receiving_invoices.view')->group(function () {
            Route::get('stock-receiving-invoices/{stockReceivingInvoice}', [StockReceivingInvoiceController::class, 'show'])->name('stock-receiving-invoices.show');
            Route::get('stock-receiving-invoices/{stockReceivingInvoice}/print', [StockReceivingInvoiceController::class, 'print'])->name('stock-receiving-invoices.print');
            Route::get('stock-receiving-invoices/{stockReceivingInvoice}/pdf', [StockReceivingInvoiceController::class, 'pdf'])->name('stock-receiving-invoices.pdf');
Route::get("opening-stock", [\App\Http\Controllers\Inventory\OpeningStockController::class, "index"])->name("inventory.opening-stock.index");
Route::get("opening-stock/create", [\App\Http\Controllers\Inventory\OpeningStockController::class, "create"])->name("inventory.opening-stock.create");
Route::post("opening-stock", [\App\Http\Controllers\Inventory\OpeningStockController::class, "store"])->name("inventory.opening-stock.store");

Route::get('opening-stock/drafts', [\App\Http\Controllers\Inventory\OpeningStockDraftController::class, 'index'])
    ->middleware('auth')
    ->name('inventory.opening-stock.drafts.index');

Route::post('opening-stock/drafts', [\App\Http\Controllers\Inventory\OpeningStockDraftController::class, 'save'])
    ->middleware('auth')
    ->name('inventory.opening-stock.drafts.save');

Route::get('opening-stock/drafts/{token}', [\App\Http\Controllers\Inventory\OpeningStockDraftController::class, 'show'])
    ->middleware('auth')
    ->name('inventory.opening-stock.drafts.show');

Route::delete('opening-stock/drafts/{token}', [\App\Http\Controllers\Inventory\OpeningStockDraftController::class, 'destroy'])
    ->middleware('auth')
    ->name('inventory.opening-stock.drafts.destroy');



        });

        // ─── Customers ─────────────────────────────────────────────────────
       // ─── Customers ───────────────────────────────────────────────
Route::middleware('can:customers.view')->group(function () {

    // كشف حساب العميل
    Route::get(
        'customers/{customer}/statement',
        [CustomerAccountController::class, 'statement']
    )->name('customers.statement');

    // تحميل كشف الحساب PDF
    Route::get(
        'customers/{customer}/statement/pdf',
        [CustomerAccountController::class, 'pdf']
    )->name('customers.statement.pdf');

    Route::get(
        'customers/{customer}/statement/print',
        [CustomerAccountController::class, 'printStatement']
    )->name('customers.statement.print');



    // تسجيل دفعة على حساب العميل
    Route::post(
        'customers/{customer}/account-payments',
        [CustomerAccountController::class, 'storePayment']
    )->name('customers.account-payments.store')
        ->middleware('can:payments.record');

    // تأكيد / رفض دفعة حساب العميل
    Route::post(
        'customers/{customer}/account-payments/{customerPayment}/verify',
        [CustomerAccountController::class, 'verifyPayment']
    )->name('customers.account-payments.verify')
        ->middleware('can:payments.verify');

    // CRUD العملاء
    Route::resource(
        'customers',
        CustomerController::class
    );
});
        // ─── Orders ────────────────────────────────────────────────────────
        // ─── Orders ────────────────────────────────────────────────────────
        Route::middleware('can:orders.view')->group(function (): void {
            Route::get('/orders/live/list', [OrderController::class, 'liveList'])
                ->name('orders.live-list');
            Route::get('orders', [OrderController::class, 'index'])
                ->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])
                ->whereNumber('order')
                ->name('orders.show');
        });

        Route::middleware('can:orders.create')->group(function (): void {
            Route::get('orders/create', [OrderController::class, 'create'])
                ->name('orders.create');
            Route::post('orders', [OrderController::class, 'store'])
                ->name('orders.store');
        });

        // TISH-ORDER-CORRECTION-V39.8
        Route::match(
            ['get','post'],
            'orders/{order}/delivery-correction',
            [\App\Http\Controllers\Restaurant\OrderCorrectionController::class, 'handle']
        )
            ->whereNumber('order')
            ->middleware(['auth','throttle:60,1'])
            ->name('orders.delivery-correction');

        Route::middleware('can:orders.update')->group(function (): void {
            Route::get('orders/{order}/edit', [OrderController::class, 'edit'])
                ->whereNumber('order')
                ->name('orders.edit');
            Route::match(['put', 'patch'], 'orders/{order}', [OrderController::class, 'update'])
                ->whereNumber('order')
                ->name('orders.update');
        });

        Route::delete('orders/{order}', [OrderController::class, 'destroy'])
            ->whereNumber('order')
            ->middleware('can:orders.delete')
            ->name('orders.destroy');

        Route::post('orders/{order}/confirm', [OrderController::class, 'confirm'])
            ->whereNumber('order')
            ->middleware('can:orders.confirm')
            ->name('orders.confirm');

        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->whereNumber('order')
            ->middleware('can:orders.cancel')
            ->name('orders.cancel');

        Route::post('orders/{order}/complete', [OrderController::class, 'complete'])
            ->whereNumber('order')
            ->middleware('can:orders.complete')
            ->name('orders.complete');

// ─── Special Cake Orders ─────────────────────────────────────────
// العرض منفصل عن الإنشاء حتى يستطيع المصنع وموظفو خط الإنتاج فتح الطلبات
// حسب صلاحياتهم بدون الحاجة إلى صلاحية إنشاء طلب كيك.
Route::get('cake-orders', [SpecialCakeOrderController::class, 'index'])
    ->name('cake-orders.index')
    ->middleware('can:cake_orders.view');

Route::get('cake-orders/create', [SpecialCakeOrderController::class, 'create'])
    ->name('cake-orders.create')
    ->middleware('can:cake_orders.create');

Route::post('cake-orders', [SpecialCakeOrderController::class, 'store'])
    ->name('cake-orders.store')
    ->middleware('can:cake_orders.create');

Route::post(
    'cake-orders/customers/quick',
    [SpecialCakeOrderController::class, 'quickStoreCustomer']
)
    ->name('cake-orders.customers.quick-store')
    ->middleware('can:cake_orders.create');

Route::get('cake-orders/{cakeOrder}', [SpecialCakeOrderController::class, 'show'])
    ->name('cake-orders.show')
    ->middleware('can:cake_orders.view');

Route::get('cake-orders/{cakeOrder}/edit', [SpecialCakeOrderController::class, 'edit'])
    ->name('cake-orders.edit')
    ->middleware('can:cake_orders.edit');

Route::match(['put', 'patch'], 'cake-orders/{cakeOrder}', [SpecialCakeOrderController::class, 'update'])
    ->name('cake-orders.update')
    ->middleware('can:cake_orders.edit');

Route::post('cake-orders/{cakeOrder}/archive', [SpecialCakeOrderController::class, 'archive'])
    ->name('cake-orders.archive')
    ->middleware('can:cake_orders.archive');

Route::post('cake-orders/{cakeOrder}/restore-archive', [SpecialCakeOrderController::class, 'restoreArchive'])
    ->name('cake-orders.restore-archive')
    ->middleware('can:cake_orders.restore');

Route::delete('cake-orders/{cakeOrder}', [SpecialCakeOrderController::class, 'destroy'])
    ->name('cake-orders.destroy')
    ->middleware('can:cake_orders.delete');

// الصلاحية الدقيقة لتغيير الحالة يتم فحصها داخل SpecialCakeStatusTransitionService
// حسب الخطوة: مراجعة، قبول، تحضير، تزيين، جودة، إرسال، استلام، إكمال...
Route::post(
    'cake-orders/{cakeOrder}/transition',
    [SpecialCakeOrderController::class, 'transition']
)->name('cake-orders.transition')
    ->middleware('can:cake_orders.view');

Route::post(
    'cake-orders/{cakeOrder}/comment',
    [SpecialCakeOrderController::class, 'addComment']
)->name('cake-orders.comment')
    ->middleware('can:cake_orders.comment');

Route::post(
    'cake-orders/{cakeOrder}/attachment',
    [SpecialCakeOrderController::class, 'addAttachment']
)->name('cake-orders.attachment')
    ->middleware('can:cake_orders.attachment');
        Route::post('showroom-branch-requests/{type}/bulk-delete', BranchOrderBulkDeletionController::class)
            ->whereIn('type', ['cake', 'sweets'])
            ->name('showroom-branch-requests.bulk-delete');

        // ─── Showroom Cake Requests (طلبات كيك الفروع) ─────────────────────
        // The static /create route must be registered before /{showroomCakeRequest}.
        // Otherwise Laravel captures "create" as a model ID and returns 404.
        Route::resource('showroom-cake-requests', ShowroomCakeRequestController::class)
            ->only(['create', 'store'])->middleware('can:showroom_cake_requests.create');
        Route::resource('showroom-cake-requests', ShowroomCakeRequestController::class)
            ->only(['edit', 'update'])->middleware('can:showroom_cake_requests.edit');
        Route::patch(
            'showroom-cake-requests/{showroomCakeRequest}/items/{item}/reservation',
            [ShowroomCakeRequestController::class, 'updateItemReservation']
        )->name('showroom-cake-requests.items.reservation')
            ->middleware('can:showroom_cake_requests.reservations');

        Route::middleware('can:showroom_cake_requests.view')->group(function () {
            Route::resource(
                'showroom-cake-requests',
                ShowroomCakeRequestController::class
            )->only(['index', 'show']);
        });

        Route::patch(
            'showroom-cake-requests/{showroomCakeRequest}/status',
            [ShowroomCakeRequestController::class, 'updateStatus']
        )
            ->name('showroom-cake-requests.status')
            ->middleware('can:showroom_cake_requests.view');

        Route::patch(
            'showroom-cake-requests/{showroomCakeRequest}/cancel',
            [ShowroomCakeRequestController::class, 'cancel']
        )
            ->name('showroom-cake-requests.cancel')
            ->middleware('can:showroom_cake_requests.cancel');

        Route::delete(
            'showroom-cake-requests/{showroomCakeRequest}',
            [ShowroomCakeRequestController::class, 'destroy']
        )
            ->name('showroom-cake-requests.destroy')
            ->middleware('can:showroom_cake_requests.delete');

        // ─── Unified Branch Delivery & Receiving ───────────────────────────
        Route::post(
            'branch-shipments/source/{sourceType}/{sourceId}',
            [BranchShipmentController::class, 'create']
        )
            ->whereIn('sourceType', ['special-cake', 'showroom-cake', 'showroom-sweets'])
            ->whereNumber('sourceId')
            ->name('branch-shipments.create');

        Route::get('branch-shipments', [BranchShipmentController::class, 'index'])
            ->name('branch-shipments.index');

        Route::patch('branch-shipments/{branchShipment}/schedule', [BranchShipmentController::class, 'updateSchedule'])
            ->name('branch-shipments.schedule');

        Route::post('branch-shipments/{branchShipment}/close-short', [BranchShipmentController::class, 'closeShort'])
            ->name('branch-shipments.close-short');

        Route::post('branch-shipments/{branchShipment}/trips', [BranchShipmentController::class, 'loadTrip'])
            ->name('branch-shipments.trips.store');

        Route::post('branch-shipments/{branchShipment}/trips/{trip}/receive', [BranchShipmentController::class, 'receiveTrip'])
            ->name('branch-shipments.trips.receive');

        Route::get(
            'branch-shipments/{branchShipment}',
            [BranchShipmentController::class, 'show']
        )->name('branch-shipments.show');

        Route::post(
            'branch-shipments/{branchShipment}/loaded',
            [BranchShipmentController::class, 'markLoaded']
        )->name('branch-shipments.loaded');

        Route::post(
            'branch-shipments/{branchShipment}/dispatch',
            [BranchShipmentController::class, 'dispatch']
        )->name('branch-shipments.dispatch');

        Route::post(
            'branch-shipments/{branchShipment}/arrive',
            [BranchShipmentController::class, 'arrive']
        )->name('branch-shipments.arrive');

        Route::post(
            'branch-shipments/{branchShipment}/receive',
            [BranchShipmentController::class, 'receive']
        )->name('branch-shipments.receive');

        Route::get(
            'branch-receiving-invoices/{branchReceivingInvoice}',
            [BranchShipmentController::class, 'invoiceShow']
        )->name('branch-receiving-invoices.show');

        Route::get(
            'branch-receiving-invoices/{branchReceivingInvoice}/print',
            [BranchShipmentController::class, 'invoicePrint']
        )->name('branch-receiving-invoices.print');

        Route::get(
            'branch-receiving-invoices/{branchReceivingInvoice}/pdf',
            [BranchShipmentController::class, 'invoicePdf']
        )->name('branch-receiving-invoices.pdf');

        // ─── Showroom Cake Daily Report ────────────────────────────────────
        Route::get(
            'showroom-cake-daily-reports',
            [ShowroomCakeDailyReportController::class, 'index']
        )->name('showroom-cake-daily-reports.index');

        Route::post(
            'showroom-cake-daily-reports',
            [ShowroomCakeDailyReportController::class, 'create']
        )->name('showroom-cake-daily-reports.create');

        Route::put(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}',
            [ShowroomCakeDailyReportController::class, 'update']
        )->name('showroom-cake-daily-reports.update');

        Route::post(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}/submit',
            [ShowroomCakeDailyReportController::class, 'submit']
        )->name('showroom-cake-daily-reports.submit');

        Route::post(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}/approve',
            [ShowroomCakeDailyReportController::class, 'approve']
        )->name('showroom-cake-daily-reports.approve');

        Route::post(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}/return',
            [ShowroomCakeDailyReportController::class, 'returnForCorrection']
        )->name('showroom-cake-daily-reports.return');

        Route::post(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}/reopen',
            [ShowroomCakeDailyReportController::class, 'reopen']
        )->name('showroom-cake-daily-reports.reopen');

        Route::get(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}/print',
            [ShowroomCakeDailyReportController::class, 'print']
        )->name('showroom-cake-daily-reports.print');

        Route::get(
            'showroom-cake-daily-reports/{showroomCakeDailyReport}/pdf',
            [ShowroomCakeDailyReportController::class, 'pdf']
        )->name('showroom-cake-daily-reports.pdf');

        // ─── Factory next-day production preparation (read-only) ──────────
        Route::middleware('can:reports.view')->group(function () {
            Route::get('reports/tomorrow-preparation', [TomorrowPreparationController::class, 'index'])
                ->name('reports.tomorrow-preparation.index');
            Route::get('reports/tomorrow-preparation/print', [TomorrowPreparationController::class, 'print'])
                ->name('reports.tomorrow-preparation.print');
            Route::get('reports/tomorrow-preparation/pdf', [TomorrowPreparationController::class, 'pdf'])
                ->name('reports.tomorrow-preparation.pdf');
            Route::get('reports/tomorrow-preparation/excel', [TomorrowPreparationController::class, 'excel'])
                ->name('reports.tomorrow-preparation.excel');
        });

        // ─── Showroom Sweets Requests Report ─────────────────────────────
        Route::middleware('can:reports.view')->group(function () {
            Route::get(
                'reports/showroom-sweets-requests',
                [ShowroomSweetsRequestsReportController::class, 'index']
            )->name('reports.showroom-sweets-requests.index');

            Route::get(
                'reports/showroom-sweets-requests/print',
                [ShowroomSweetsRequestsReportController::class, 'print']
            )->name('reports.showroom-sweets-requests.print');

            Route::get(
                'reports/showroom-sweets-requests/pdf',
                [ShowroomSweetsRequestsReportController::class, 'pdf']
            )->name('reports.showroom-sweets-requests.pdf');
        });

        // ─── Showroom Sweets Requests (طلبات حلويات الفروع) ───────────────
        Route::get('showroom-sweets-requests', [ShowroomSweetsRequestController::class, 'index'])
            ->name('showroom-sweets-requests.index')
            ->middleware('can:showroom_sweets_requests.view');

        Route::get('showroom-sweets-requests/create', [ShowroomSweetsRequestController::class, 'create'])
            ->name('showroom-sweets-requests.create')
            ->middleware('can:showroom_sweets_requests.create');

        Route::get('showroom-sweets-requests/products', [ShowroomSweetsRequestController::class, 'products'])
            ->name('showroom-sweets-requests.products')
            ->middleware('can:showroom_sweets_requests.create');

        Route::post('showroom-sweets-requests', [ShowroomSweetsRequestController::class, 'store'])
            ->name('showroom-sweets-requests.store')
            ->middleware('can:showroom_sweets_requests.create');

        Route::get('showroom-sweets-requests/{showroomSweetsRequest}/edit', [ShowroomSweetsRequestController::class, 'edit'])
            ->name('showroom-sweets-requests.edit')
            ->middleware('can:showroom_sweets_requests.create');

        Route::match(['put', 'patch'], 'showroom-sweets-requests/{showroomSweetsRequest}', [ShowroomSweetsRequestController::class, 'update'])
            ->name('showroom-sweets-requests.update')
            ->middleware('can:showroom_sweets_requests.create');

        Route::get('showroom-sweets-requests/{showroomSweetsRequest}', [ShowroomSweetsRequestController::class, 'show'])
            ->name('showroom-sweets-requests.show')
            ->middleware('can:showroom_sweets_requests.view');

        Route::patch('showroom-sweets-requests/{showroomSweetsRequest}/status', [ShowroomSweetsRequestController::class, 'updateStatus'])
            ->name('showroom-sweets-requests.status')
            ->middleware('can:showroom_sweets_requests.view');

        Route::patch('showroom-sweets-requests/{showroomSweetsRequest}/cancel', [ShowroomSweetsRequestController::class, 'cancel'])
            ->name('showroom-sweets-requests.cancel')
            ->middleware('can:showroom_sweets_requests.view');

        Route::patch(
            'showroom-sweets-requests/{showroomSweetsRequest}/items/{item}/reservation',
            [ShowroomSweetsRequestController::class, 'updateItemReservation']
        )
            ->name('showroom-sweets-requests.items.reservation')
            ->middleware('can:showroom_sweets_requests.view');

        Route::delete('showroom-sweets-requests/{showroomSweetsRequest}', [ShowroomSweetsRequestController::class, 'destroy'])
            ->name('showroom-sweets-requests.destroy')
            ->middleware('can:showroom_sweets_requests.delete');

        // ─── Payments ──────────────────────────────────────────────────────
        Route::get('payments', [PaymentController::class, 'index'])
            ->name('payments.index');

        Route::get('payments/bank-sales', [PaymentController::class, 'bankSales'])
            ->name('payments.bank-sales');

        Route::get('incoming-bank-transfers', [IncomingBankTransferController::class, 'index'])
            ->name('incoming-bank-transfers.index');

        Route::get('incoming-bank-transfers/export/xlsx', [IncomingBankTransferController::class, 'exportXlsx'])
            ->name('incoming-bank-transfers.export.xlsx');

        Route::get('incoming-bank-transfers/export/pdf', [IncomingBankTransferController::class, 'exportPdf'])
            ->name('incoming-bank-transfers.export.pdf');

        Route::get('incoming-bank-transfers/print', [IncomingBankTransferController::class, 'printReport'])
            ->name('incoming-bank-transfers.print');

        Route::post('incoming-bank-transfers', [IncomingBankTransferController::class, 'store'])
            ->middleware('can:payments.record')
            ->name('incoming-bank-transfers.store');

        Route::get('incoming-bank-transfers/{incomingBankTransfer}/proof', [IncomingBankTransferController::class, 'proof'])
            ->name('incoming-bank-transfers.proof');

        Route::post('incoming-bank-transfers/{incomingBankTransfer}/verify', [IncomingBankTransferController::class, 'verify'])
            ->middleware('can:payments.verify')
            ->name('incoming-bank-transfers.verify');

        Route::delete('incoming-bank-transfers/{incomingBankTransfer}', [IncomingBankTransferController::class, 'destroy'])
            ->name('incoming-bank-transfers.destroy');

        Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])
            ->name('payments.proof');

        Route::post('payments', [PaymentController::class, 'store'])
            ->middleware('can:payments.record')
            ->name('payments.store');

        Route::post('payments/{payment}/verify', [PaymentController::class, 'verify'])
            ->middleware('can:payments.verify')
            ->name('payments.verify');

        Route::post('payments/{payment}/correct', [PaymentController::class, 'correct'])
            ->middleware('can:payments.correct')
            ->name('payments.correct');

        Route::post('payments/{payment}/refund', [PaymentController::class, 'refund'])
            ->middleware('can:payments.refund')
            ->name('payments.refund');

        // ─── Cash Sessions ─────────────────────────────────────────────────
        Route::middleware('can:cash_sessions.manage')->group(function () {
            Route::get('cash-sessions', [CashSessionController::class, 'index'])->name('cash-sessions.index');
            Route::post('cash-sessions', [CashSessionController::class, 'open'])->name('cash-sessions.open');
            Route::post('cash-sessions/{cashSession}/close', [CashSessionController::class, 'close'])->name('cash-sessions.close');
            Route::get('cash-sessions/{cashSession}/report', [CashSessionController::class, 'report'])->name('cash-sessions.report');
        });

        // Branch treasury reconciliation is separate from an employee's cashier shift.
        Route::get('financial/daily-cash', [DailyCashReconciliationController::class, 'index'])->name('daily-cash.index');
        Route::post('financial/daily-cash/movements', [DailyCashReconciliationController::class, 'storeMovement'])->name('daily-cash.movements.store');
        Route::post('financial/daily-cash/movements/{movement}/void', [DailyCashReconciliationController::class, 'voidMovement'])->name('daily-cash.movements.void');
        Route::post('financial/daily-cash/close', [DailyCashReconciliationController::class, 'close'])->name('daily-cash.close');
        Route::post('financial/daily-cash/{reconciliation}/reopen', [DailyCashReconciliationController::class, 'reopen'])->name('daily-cash.reopen');
        Route::post('financial/daily-cash/expenses/{expense}/classify', [ExpenseController::class, 'classifyPaymentMethod'])->name('daily-cash.expenses.classify');

        // ─── Invoices ──────────────────────────────────────────────────────
        Route::middleware('can:invoices.view')->group(function () {
            Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
            Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
            Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel')->middleware('can:invoices.cancel');
        });

        // ─── Financial ─────────────────────────────────────────────────────
        Route::middleware('can:financial.dashboard.view')->group(function () {
            Route::get('financial/dashboard', [FinancialDashboardController::class, 'index'])->name('financial.dashboard');
            Route::get('financial/dashboard/{location}', [FinancialDashboardController::class, 'branch'])->name('financial.dashboard.branch');
        });

        Route::get('financial/accounting/ledger/pdf', [AccountingLedgerController::class, 'pdf'])
            ->middleware('can:financial.reports.view')
            ->name('accounting.ledger.pdf');

        Route::get('financial/accounting/ledger', [AccountingLedgerController::class, 'index'])
            ->middleware('can:financial.reports.view')
            ->name('accounting.ledger.index');

        Route::get('financial/accounting/audit', [FinancialAuditController::class, 'index'])
            ->middleware('can:financial.reports.view')
            ->name('financial.audit.index');

        Route::prefix('financial/accounting/books')->name('accounting.books.')->group(function () {
            Route::get('/accounts', [AccountingBooksController::class, 'accounts'])->middleware('can:accounting.books.view')->name('accounts');
            Route::post('/accounts', [AccountingBooksController::class, 'storeAccount'])->middleware('can:accounting.accounts.manage')->name('accounts.store');
            Route::get('/vouchers', [AccountingBooksController::class, 'vouchers'])->middleware('can:accounting.books.view')->name('vouchers');
            Route::get('/vouchers/create', [AccountingBooksController::class, 'createVoucher'])->middleware('can:accounting.vouchers.create')->name('vouchers.create');
            Route::post('/vouchers', [AccountingBooksController::class, 'storeVoucher'])->middleware('can:accounting.vouchers.create')->name('vouchers.store');
            Route::get('/vouchers/{voucher}/proof', [AccountingBooksController::class, 'voucherProof'])->middleware('can:accounting.books.view')->name('vouchers.proof');
            Route::get('/vouchers/{voucher}/pdf', [AccountingBooksController::class, 'voucherPdf'])->middleware('can:accounting.books.view')->name('vouchers.pdf');
            Route::post('/vouchers/{voucher}/post', [AccountingBooksController::class, 'postVoucher'])->middleware('can:accounting.vouchers.post')->name('vouchers.post');
            Route::post('/vouchers/{voucher}/cancel', [AccountingBooksController::class, 'cancelVoucher'])->middleware('can:accounting.vouchers.create')->name('vouchers.cancel');
            Route::post('/vouchers/{voucher}/reverse', [AccountingBooksController::class, 'reverseVoucher'])->middleware('can:accounting.vouchers.reverse')->name('vouchers.reverse');
            Route::get('/vouchers/{voucher}', [AccountingBooksController::class, 'showVoucher'])->middleware('can:accounting.books.view')->name('vouchers.show');
            Route::get('/journals', [AccountingBooksController::class, 'journals'])->middleware('can:accounting.books.view')->name('journals');
            Route::get('/journals/create', [AccountingBooksController::class, 'createJournal'])->middleware('can:accounting.journals.post')->name('journals.create');
            Route::post('/journals', [AccountingBooksController::class, 'storeJournal'])->middleware('can:accounting.journals.post')->name('journals.store');
            Route::post('/journals/{journal}/reverse', [AccountingBooksController::class, 'reverseJournal'])->middleware('can:accounting.journals.post')->name('journals.reverse');
            Route::get('/journals/{journal}/pdf', [AccountingBooksController::class, 'journalPdf'])->middleware('can:accounting.books.view')->name('journals.pdf');
            Route::get('/journals/{journal}', [AccountingBooksController::class, 'showJournal'])->middleware('can:accounting.books.view')->name('journals.show');
            Route::get('/statements/pdf', [AccountingBooksController::class, 'statementsPdf'])->middleware('can:accounting.reports.view')->name('statements.pdf');
            Route::get('/statements', [AccountingBooksController::class, 'statements'])->middleware('can:accounting.reports.view')->name('statements');
        });

        Route::prefix('financial/accounting/employee-purchases')->name('accounting.employee-purchases.')->group(function () {
            Route::get('/', [EmployeePurchaseController::class, 'index'])->middleware('can:accounting.employee_accounts.view')->name('index');
            Route::get('/create', [EmployeePurchaseController::class, 'create'])->middleware('can:accounting.employee_accounts.create')->name('create');
            Route::get('/employees', [EmployeePurchaseController::class, 'employees'])->middleware('can:accounting.employee_accounts.create')->name('employees');
            Route::get('/products', [EmployeePurchaseController::class, 'products'])->middleware('can:accounting.employee_accounts.create')->name('products');
            Route::post('/', [EmployeePurchaseController::class, 'store'])->middleware('can:accounting.employee_accounts.create')->name('store');
            Route::get('/receipts/{receipt}/proof', [EmployeePurchaseController::class, 'proof'])->middleware('can:accounting.employee_accounts.view')->name('receipts.proof');
            Route::post('/receipts/{receipt}/verify', [EmployeePurchaseController::class, 'verify'])->middleware('can:accounting.employee_accounts.verify')->name('receipts.verify');
            Route::post('/receipts/{receipt}/reject', [EmployeePurchaseController::class, 'reject'])->middleware('can:accounting.employee_accounts.verify')->name('receipts.reject');
            Route::get('/{purchase}', [EmployeePurchaseController::class, 'show'])->middleware('can:accounting.employee_accounts.view')->name('show');
            Route::post('/{purchase}/receipts', [EmployeePurchaseController::class, 'receive'])->middleware('can:accounting.employee_accounts.receive')->name('receipts.store');
        });

      Route::middleware('can:financial.periods.view')->group(function () {

    Route::resource(
        'financial-periods',
        FinancialPeriodController::class
    );

    Route::post(
        'financial-periods/{financialPeriod}/open',
        [FinancialPeriodController::class, 'open']
    )
        ->name('financial-periods.open')
        ->middleware('can:financial.periods.open');

    Route::post(
        'financial-periods/{financialPeriod}/close',
        [FinancialPeriodController::class, 'close']
    )
        ->name('financial-periods.close')
        ->middleware('can:financial.periods.close');
});
        Route::get('reports/native/{report}/{format}', [NativeReportController::class, 'export'])
            ->middleware('can:reports.export')
            ->name('reports.native.export');

        // ─── Reports ───────────────────────────────────────────────────────
        Route::middleware('can:reports.view')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])
                ->name('reports.index');
            Route::get('reports/day', \App\Http\Controllers\Reports\DaySummaryController::class)
                ->name('reports.day');
            Route::get('reports/month', \App\Http\Controllers\Reports\MonthReportController::class)
                ->name('reports.month');
            Route::get('reports/{type}', [ReportController::class, 'show'])
                ->name('reports.show');
            Route::get('reports/{type}/count', [ReportController::class, 'count'])
                ->name('reports.count');
        });

        Route::middleware('can:reports.export')->group(function () {
            Route::get(
                'reports/{type}/export/pdf',
                [ReportController::class, 'exportPdf']
            )->name('reports.export.pdf');

            Route::get(
                'reports/{type}/export/xlsx',
                [ReportController::class, 'exportXlsx']
            )->name('reports.export.xlsx');

            Route::get(
                'reports/{type}/print',
                [ReportController::class, 'printReport']
            )->name('reports.print');
        });

        // ─── Report Schedules ──────────────────────────────────────────────
        // Scheduling and emailing reports is an export action, not read-only access.
        Route::middleware('can:reports.export')->group(function () {
            Route::resource('report-schedules', ReportScheduleController::class)
                ->except(['show']);
            Route::post('report-schedules/{reportSchedule}/toggle', [ReportScheduleController::class, 'toggleActive'])
                ->name('report-schedules.toggle');
            Route::post('report-schedules/{reportSchedule}/send-now', [ReportScheduleController::class, 'sendNow'])
                ->name('report-schedules.send-now');
            Route::post('report-schedules/test-send', [ReportScheduleController::class, 'testSend'])
                ->name('report-schedules.test-send');
        });

        // Ads stored in the banners table and shown in the public electronic menu.
        // Only users authorized to manage system settings may publish or edit them.
        Route::middleware('can:settings.manage')->group(function (): void {
            Route::resource('banners', \App\Http\Controllers\Admin\BannerController::class)
                ->only(['index', 'store', 'update', 'destroy']);
        });

        // ─── Settings ──────────────────────────────────────────────────────
        Route::middleware('can:settings.manage')->group(function () {
            Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
            Route::get('settings/payment-checkout', [PaymentCheckoutSettingsController::class, 'index'])
                ->name('settings.payment-checkout.index');
            Route::post('settings/payment-checkout', [PaymentCheckoutSettingsController::class, 'update'])
                ->name('settings.payment-checkout.update');
            Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::get('settings/staff-door', [\App\Http\Controllers\Admin\StaffDoorController::class, 'show'])->name('settings.staff-door');
            Route::post('settings/staff-door', [\App\Http\Controllers\Admin\StaffDoorController::class, 'update'])->name('settings.staff-door.update');
        });
    });
});




Route::middleware(['auth', 'location.scope', 'password.changed'])
    ->prefix('settings')
    ->name('settings.')
    ->group(function (): void {
        Route::get('sales-channels/report', [SalesChannelController::class, 'report'])
            ->name('sales-channels.report')
            ->middleware('can:sales_channels.reports');

        Route::post('sales-channels/{salesChannel}/toggle-status', [SalesChannelController::class, 'toggleStatus'])
            ->name('sales-channels.toggle-status')
            ->middleware('can:sales_channels.activate');

        Route::post('sales-channels/{salesChannel}/payments', [SalesChannelController::class, 'pay'])
            ->name('sales-channels.pay')
            ->middleware(['can:sales_channels.view', 'can:accounting.vouchers.create', 'can:accounting.vouchers.post']);

        Route::post('sales-channels/{salesChannel}/adjustments', [SalesChannelController::class, 'adjust'])
            ->name('sales-channels.adjust')
            ->middleware(['can:sales_channels.view', 'can:accounting.vouchers.create', 'can:accounting.vouchers.post']);

        Route::get('sales-channels/{salesChannel}/statement', [SalesChannelController::class, 'statement'])
            ->name('sales-channels.statement');

        Route::resource('sales-channels', SalesChannelController::class)
            ->parameters(['sales-channels' => 'salesChannel']);
    });



    
    // ─── Branch Chat Module ───────────────────────────────────────────────
require __DIR__ . '/chat.php';
require __DIR__ . '/modules.php';
require __DIR__ . '/product-catalog.php';
require __DIR__ . '/restaurant.php';
require __DIR__ . '/kitchen.php';
require __DIR__ . '/production.php';
require __DIR__ . '/costing.php';
require __DIR__ . '/payroll.php';
require __DIR__ . '/customer-display.php';
require __DIR__ . '/customer-ordering.php';
require __DIR__ . '/growth.php';
require __DIR__ . '/onboarding.php';
require __DIR__ . '/release-center.php';
require __DIR__ . '/attendance.php';
require __DIR__ . '/print-branding.php';
require __DIR__ . '/inventory-expiry.php';
require __DIR__ . '/system-currencies.php';
require __DIR__ . '/pwa.php';


// TISH-MODIFIER-ADMIN-V484

\Illuminate\Support\Facades\Route::post(
    'products/{product}/tish-addons',
    [
        \App\Http\Controllers\Admin\TishProductAddonController::class,
        'store'
    ]
)->middleware([
    'auth',
    'location.scope',
    'password.changed',
    'can:products.update',
    'throttle:30,1'
])->name('products.tish-addons.store');

Route::get('/product-addons', [\App\Http\Controllers\Admin\TishAddonCenterController::class,'index'])->middleware(['auth','location.scope','password.changed','can:products.update'])->name('products.addons.index');

Route::get('/product-addons/{modifier}/edit', [\App\Http\Controllers\Admin\TishAddonCenterController::class,'edit'])->middleware(['auth','location.scope','password.changed','can:products.update'])->name('products.addons.edit');


// TISH-CENTRAL-ADDON-LINKS-V3
\Illuminate\Support\Facades\Route::post('/product-addons/central-links',
    [\App\Http\Controllers\Admin\TishCentralAddonLinksController::class,'store'])
    ->middleware(['auth','location.scope','password.changed','can:products.update','throttle:10,1'])
    ->name('products.addons.central.store');


// TISH RAW MATERIAL IMAGE LIBRARY V1
\Illuminate\Support\Facades\Route::middleware(['auth','location.scope','password.changed','can:products.view','can:products.update'])
    ->prefix('raw-material-images')->name('products.raw-images.')->group(function(){
        \Illuminate\Support\Facades\Route::get('/',[\App\Http\Controllers\Admin\TishRawMaterialImageController::class,'index'])->name('index');
        \Illuminate\Support\Facades\Route::post('/bulk',[\App\Http\Controllers\Admin\TishRawMaterialImageController::class,'bulk'])->middleware('throttle:10,1,tish-raw-images:')->name('bulk');
        \Illuminate\Support\Facades\Route::post('/{product}',[\App\Http\Controllers\Admin\TishRawMaterialImageController::class,'update'])->whereNumber('product')->middleware('throttle:30,1,tish-raw-images-single:')->name('update');
    });


// TISH-SUPPLY-CENTER-V21

$tishSupplyAddonRoute =
    \Illuminate\Support\Facades\Route::getRoutes()->match(
        \Illuminate\Http\Request::create(
            'https://letstish.com/product-addons','GET'
        )
    );

$tishSupplyMiddleware = array_values(array_unique(
    array_merge(['auth'],$tishSupplyAddonRoute->gatherMiddleware())
));

\Illuminate\Support\Facades\Route::middleware($tishSupplyMiddleware)
    ->group(function () {

        \Illuminate\Support\Facades\Route::get(
            '/tish-supply-center',
            [\App\Http\Controllers\Admin\TishSupplyCenterController::class,'index']
        )->name('tish.supply-center.index');

        \Illuminate\Support\Facades\Route::post(
            '/tish-supply-center',
            [\App\Http\Controllers\Admin\TishSupplyCenterController::class,'save']
        )->name('tish.supply-center.save');

    });

// TISH-POS-GUEST-DETAILS-V5083
\Illuminate\Support\Facades\Route::post('/orders/{order}/delivery-correction/guest-details', [\App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::class,'store'])
    ->middleware(['web','auth','location.scope','password.changed','throttle:60,1'])->name('orders.guest-details.update');

// TISH Inventory Reconciliation V3.3.2
\Illuminate\Support\Facades\Route::middleware([
    'web',
    'auth',
    'location.scope',
    'password.changed',
    'can:inventory.count',
])->prefix('inventory/reconciliation')
  ->name('inventory.reconciliation.')
  ->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/',
        [\App\Http\Controllers\Inventory\InventoryReconciliationController::class, 'index']
    )->name('index');

    \Illuminate\Support\Facades\Route::post(
        '/',
        [\App\Http\Controllers\Inventory\InventoryReconciliationController::class, 'store']
    )->name('store');

    \Illuminate\Support\Facades\Route::put(
        '/items/{item}',
        [\App\Http\Controllers\Inventory\InventoryReconciliationController::class, 'update']
    )->whereNumber('item')->name('update');
});

// TISH V3.6 reconciliation batch drafts
\Illuminate\Support\Facades\Route::middleware([
    'web',
    'auth',
    'location.scope',
    'password.changed',
    'can:inventory.count',
])->prefix('inventory/reconciliation/items/{item}/batches')
  ->name('inventory.reconciliation.batches.')
  ->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/',
        [\App\Http\Controllers\Inventory\ReconciliationBatchController::class, 'show']
    )->name('show');

    \Illuminate\Support\Facades\Route::put(
        '/',
        [\App\Http\Controllers\Inventory\ReconciliationBatchController::class, 'update']
    )->name('update');
});

// TISH V3.8 reconciliation plan
\Illuminate\Support\Facades\Route::middleware([
    'web',
    'auth',
    'location.scope',
    'password.changed',
    'can:inventory.count',
])->get(
    'inventory/reconciliation/documents/{document}/plan',
    [
        \App\Http\Controllers\Inventory\ReconciliationPlanController::class,
        'show'
    ]
)->whereNumber('document')
 ->name('inventory.reconciliation.plan');


// TISH V401 APPROVAL ROUTE

\Illuminate\Support\Facades\Route::middleware([
    'web',
    'auth',
    'location.scope',
    'password.changed',
    'can:inventory.count',
])->post(
    'inventory/reconciliation/documents/{document}/approve',
    [
        \App\Http\Controllers\Inventory\ReconciliationApprovalController::class,
        'approve'
    ]
)->whereNumber('document')
  ->name('inventory.reconciliation.approve');

