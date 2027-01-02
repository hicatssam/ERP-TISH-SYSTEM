@extends('layouts.app')

@section('title', 'نقطة البيع')
@section('page-title', 'نقطة البيع')

@section('content')
<script src="{{ asset('assets/js/restaurant/pos-pulse.js') }}?v=1"
    data-endpoint="{{ route('restaurant.pos.pulse', [], false) }}"
    data-parts="{{ json_encode([
        'alerts' => route('restaurant.pos.qr-orders', [], false),
        'ready' => route('restaurant.pos.kitchen-ready-orders', [], false),
        'catalog' => route('restaurant.pos.catalog', [], false),
        'chat' => route('chat.unread-count', [], false),
        'notifications' => route('notifications.check-new', [], false),
    ]) }}"></script>

{{-- TISH-POS-UI-PERMISSIONS-V2912718 --}}
@php
    $tishPosActor = auth()->user();

    // One-tap kitchen notes. A branch may replace them in config/tish_pos.php.
    $kitchenNotePresets = array_values((array) config('tish_pos.kitchen_note_presets', [
        'بدون بصل', 'بدون مخلل', 'بدون صوص', 'صوص زيادة', 'حار', 'بدون جبنة', 'تغليف منفصل',
    ]));

    // TISH-POS-SECURITY-V29127293
    $tishPosLocalPermissions = [];

    foreach ([
        'drafts.save_local',
        'drafts.restore_local',
        'drafts.delete_local',
        'cart.remove_items',
        'cart.clear',
        'orders.recent',
    ] as $localPermission) {
        $tishPosLocalPermissions[$localPermission] =
            \App\Support\PosPermissions::allows(
                $tishPosActor, $localPermission
            );
    }


    $tishPosAllowed = fn (string $action): bool =>
        \App\Support\PosPermissions::allows(
            $tishPosActor, $action
        );

    $tishCanCreate = $tishPosAllowed('orders.create');
    $tishCanCash = $tishCanCreate && $tishPosAllowed('payments.cash');
    $tishCanElectronic = $tishCanCreate && $tishPosAllowed('payments.electronic');
    $tishCanPartial = $tishCanCreate && $tishPosAllowed('payments.partial');
    $tishCanPickup = $tishCanCreate && $tishPosAllowed('payments.pickup');
    $tishCanCredit = $tishCanCreate && $tishPosAllowed('payments.credit');

    $tishCanCheckout = $tishCanCreate && (
        $tishCanCash || $tishCanElectronic ||
        $tishCanPickup || $tishCanCredit ||
        ($tishCanPartial && ($tishCanCash || $tishCanElectronic))
    );

    $tishCanPrintSale = $tishCanCreate
        && $tishPosAllowed('invoice.print')
        && ($tishCanCash || $tishCanElectronic);

    $tishCanKot = $tishCanCreate
        && $tishPosAllowed('kitchen.dispatch')
        && $tishPosAllowed('kitchen.print');

    $tishCanDiscount = $tishCanCreate && (
        $tishPosAllowed('discount.percentage')
        || $tishPosAllowed('discount.fixed')
    );

    $tishHiddenSelectors = [];

    $tishPosUiRules = [
        // TISH-POS-PERMISSION-BINDING-V29127292

        '#rbCustomerScreenBtn' =>
            $tishPosAllowed('customer_screen.view'),

        '#rbV6OrdersBtn' =>
            $tishPosAllowed('orders.recent'),

        '#rbRefreshRecentOrders' =>
            $tishPosAllowed('orders.recent'),

        '#rbSaveDraftBtn' =>
            $tishCanCreate && $tishPosAllowed('drafts.save_local'),

        '#tishRecoveryOpen' =>
            $tishPosAllowed('drafts.restore_local'),

        '.rb-draft-restore' =>
            $tishPosAllowed('drafts.restore_local'),

        '.rb-draft-delete' =>
            $tishPosAllowed('drafts.delete_local'),

        '#tishCartUndoButton' =>
            $tishPosAllowed('cart.remove_items'),

        '#rbNewOrderBtn' => $tishCanCreate,
        '#rbConfirmNewOrderButton' => $tishCanCreate,
        '#rbTableOrderBtn' => $tishCanCreate,

        '#rbQrOrdersBtn' => $tishPosAllowed('qr.view'),
        '#rbDraftListBtn' => $tishPosAllowed('drafts.view'),
        '#tishFollowupBtn' => $tishPosAllowed('followup.view'),
        '#rbReceiptsBtn' => $tishPosAllowed('receipts.search'),
        '#rbPaidReceiptsBtn' => $tishPosAllowed('receipts.search'),

        '#tishFastCashAction' => $tishCanCash,
        '#rbQuickCashBtn' => $tishCanCash,
        '#rbMixedShortcut' => $tishCanCash && $tishCanElectronic && $tishPosAllowed('payments.split'),
        '[data-quick-method]' => $tishCanElectronic && $tishCanPrintSale,
        '#rbCancelCartBtn' => $tishPosAllowed('cart.clear'),
        '#rbKotPrintBtn' => $tishCanKot,
        '#rbBillPaymentBtn' => $tishCanCheckout,
        '#rbMobileCheckoutBtn' => $tishCanCheckout,
        '#rbBillPrintBtn' => $tishCanPrintSale,

        '#rbQuickCustomerOpen' => $tishPosAllowed('customers.create'),
        '#rbNewCustomerBtn' => $tishPosAllowed('customers.create'),
        '#rbQuickCustomerSave' => $tishPosAllowed('customers.create'),

        '#rbSplitTenderOption' => $tishCanCreate
            && $tishPosAllowed('payments.split'),

        '[data-tish-checkout-focus="rbDiscountType"]' => $tishCanDiscount,

        '#rbDraftPreviewCancel' => $tishPosAllowed('drafts.cancel'),
        '#rbDraftPreviewSave' => $tishPosAllowed('drafts.update'),
        '#rbQueuedCancelConfirm' => $tishPosAllowed('kitchen.cancel_line'),
        '#rbTransferConfirm' => $tishPosAllowed('tables.transfer'),
    ];

    // The same rule as the server's: menuAvailability().
    $tishCanControlMenu = $tishPosAllowed('availability.manage')
        && (\App\Support\PosPermissions::granular($tishPosActor) || $tishPosActor->can('restaurant_menu.manage'));

    foreach ($tishPosUiRules as $selector => $allowed) {
        if (! $allowed) {
            $tishHiddenSelectors[] = $selector;
        }
    }
@endphp

@if(count($tishHiddenSelectors))
<style>

/* TISH POS V2 — compact checkout controls */

.tish-v2-hospitality-action{
    background:#fff3e7!important;
    color:#8b4a15!important;
    border:1px solid #e9cbaa!important;
}

.tish-v2-hospitality-action svg{
    fill:none;
    stroke:currentColor;
    stroke-width:1.7;
    width:18px;
    height:18px;
}

@@media(min-width:1000px){

    .rb-order-actions{
        position:sticky;
        bottom:0;
        z-index:3;
        gap:6px!important;
        padding-top:6px;
    }

    .rb-order-actions .rb-action{
        min-height:40px!important;
        padding:8px!important;
    }

    .rb-order-actions .rb-action-subtitle{
        display:none!important;
    }

    .rb-order-actions .tish-v2-hospitality-action{
        grid-column:1/-1;
    }

}


    {!! implode(",\n", $tishHiddenSelectors) !!} {
        display: none !important;
        pointer-events: none !important;
    }
</style>
@endif

<script>
(function () {
    const restricted = @json($tishHiddenSelectors);

    window.tishPosLocalPermissions =
        @json($tishPosLocalPermissions);


    
@php
    // TISH-POS-JSON-HOTFIX-V29127181
    $tishPosJsPermissions = [
        'recent' => $tishPosAllowed('orders.recent'),
        'saveLocal' => $tishPosAllowed('drafts.save_local'),
        'restoreLocal' => $tishPosAllowed('drafts.restore_local'),
        'deleteLocal' => $tishPosAllowed('drafts.delete_local'),
        'removeCartItems' => $tishPosAllowed('cart.remove_items'),
        'clearCart' => $tishPosAllowed('cart.clear'),
        'customerScreen' => $tishPosAllowed('customer_screen.view'),
        'orderDetails' => $tishPosAllowed('orders.details'),
        'paymentProofs' => $tishPosAllowed('payments.proofs.view'),
        'approveDiscount' => $tishPosAllowed('discount.approve'),

        'create' => $tishCanCreate,
        'cash' => $tishCanCash,
        'electronic' => $tishCanElectronic,
        'checkout' => $tishCanCheckout,
        'print' => $tishCanPrintSale,
        'kot' => $tishCanKot,
        'discount' => $tishCanDiscount,
        'percentage' => $tishPosAllowed('discount.percentage'),
        'fixed' => $tishPosAllowed('discount.fixed'),
        'partial' => $tishCanPartial,
        'pickup' => $tishCanPickup,
        'credit' => $tishCanCredit,
        'split' => $tishPosAllowed('payments.split'),
    ];
@endphp
    const permissions = @json($tishPosJsPermissions);

    // Keep DOM elements available to the existing POS runtime.
    if (!restricted.length &&
        Object.values(permissions).every(Boolean)) return;

    function deny(event) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) return;

        if (restricted.some(selector => event.target.closest(selector))) {
            deny(event);
        }
    }, true);

    document.addEventListener('keydown', function (event) {
        const denied = {

            F3: !permissions.recent,
            F4: !permissions.create || !permissions.saveLocal,
            F6: !permissions.create,
            F8: !permissions.checkout,
            F9: !permissions.print
        };

        if (denied[event.key]) deny(event);
    }, true);

    function init() {
        const discount = document.getElementById('rbDiscountType');

        if (discount) {
            Array.from(discount.options).forEach(option => {
                const denied =
                    (option.value === 'percentage' && !permissions.percentage) ||
                    (option.value === 'fixed' && !permissions.fixed);

                if (denied) {
                    option.disabled = true;
                    option.hidden = true;
                }
            });

            if (discount.selectedOptions[0]?.disabled) {
                discount.value = 'none';
            }
        }

        const arrangement =
            document.getElementById('rbPaymentArrangement');

        if (arrangement) {
            const rules = {
                pay_now: permissions.cash || permissions.electronic,
                deposit: permissions.partial,
                partial_payment: permissions.partial,
                pay_on_pickup: permissions.pickup,
                on_account: permissions.credit
            };

            Array.from(arrangement.options).forEach(option => {
                if (rules[option.value] === false) {
                    option.disabled = true;
                    option.hidden = true;
                }
            });

            if (arrangement.selectedOptions[0]?.disabled) {
                arrangement.value = Array.from(arrangement.options)
                    .find(option => !option.disabled)?.value || '';
            }
        }

        document.querySelectorAll(
            '#rbPaymentMethod, [data-split-method]'
        ).forEach(select => {
            Array.from(select.options).forEach(option => {
                if (!option.value || !option.dataset.type) return;

                const allowed = option.dataset.type === 'cash'
                    ? permissions.cash
                    : permissions.electronic;

                if (!allowed) {
                    option.disabled = true;
                    option.hidden = true;
                }
            });

            if (select.selectedOptions[0]?.disabled) {
                select.value = '';
            }
        });

        const split = document.getElementById('rbSplitTenderToggle');

        if (split && !permissions.split) {
            split.checked = false;
            split.disabled = true;
        }

        restricted.forEach(selector => {
            document.querySelectorAll(selector).forEach(element => {
                element.setAttribute('aria-hidden', 'true');
                element.setAttribute('tabindex', '-1');
            });
        });

        console.info('TISH POS UI PERMISSIONS V29.12.7.18 ACTIVE');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>

@php
    $selectedTableId = (int) old('restaurant_table_id', request('table_id', 0));

    // Use the same configured branding sources as layouts.app; do not hardcode TISH assets.
    $posBrandLogoUrl = \App\Models\SystemSetting::assetUrl('brand_logo')
        ?: \App\Models\SystemSetting::assetUrl('brand_logo_small')
        ?: (is_file(public_path('assets/images/logo.png')) ? asset('assets/images/logo.png') : null);
    $posBrandName = trim((string) \App\Models\SystemSetting::get('system_name', ''))
        ?: trim((string) \App\Models\SystemSetting::get('system_name_en', ''))
        ?: 'نظام الإدارة';

    $cashierName =
        auth()->user()?->employee?->full_name
        ?? auth()->user()?->display_name
        ?? 'المستخدم';
    $cashierCanApproveDiscount = \App\Support\PosManagerDiscountGuard::isManager(auth()->user());
    $cashierDiscountLimit = \App\Support\PosManagerDiscountGuard::limitsFor(auth()->user());

    $oldServiceType = old('service_type', $selectedTableId ? 'dine_in' : 'takeaway');
    $allowedArrangementCodes = collect($paymentArrangements)->map(fn ($arrangement) => $arrangement->value)->all();
    $preferredArrangement = $selectedTableId ? 'pay_on_pickup' : 'pay_now';
    $defaultArrangement = in_array($preferredArrangement, $allowedArrangementCodes, true)
        ? $preferredArrangement
        : ($allowedArrangementCodes[0] ?? '');
    $oldPaymentArrangement = old('payment_arrangement', $defaultArrangement);
    if (! in_array($oldPaymentArrangement, $allowedArrangementCodes, true)) {
        $oldPaymentArrangement = $defaultArrangement;
    }

    $defaultSalesChannelId = $salesChannels->first()?->id;
    $activeSessionAccountUrls = $tables->filter(fn ($table) => $table->activeSession !== null)->mapWithKeys(
        fn ($table) => [(string) $table->id => route('restaurant.pos.tables.account', [
            'restaurantTable' => $table,
            'location_id' => $location->id,
        ])]
    );
@endphp

<div class="rb-pos" id="rbPosRoot">
    <main class="rb-pos-workspace">
    {{-- =====================================================
         PAGE HEADER — same composition as the reference UI
    ====================================================== --}}
    {{-- Client branding is sourced from the same settings as the ERP layout. --}}
    <div class="rb-pos-header">
        <div class="rb-pos-brand">
            @if($posBrandLogoUrl)
                <img class="rb-pos-brand-logo" src="{{ $posBrandLogoUrl }}" alt="{{ $posBrandName }}">
            @else
                <span class="rb-pos-brand-fallback">{{ $posBrandName }}</span>
            @endif
        </div>
        <div class="rb-pos-heading">
            <h1>نقطة البيع</h1>
            <div class="rb-pos-breadcrumb">
                <span>واجهة الكاشير</span>
                <span>•</span>
                <span>{{ $location->name }}</span>
                <span>•</span>
                <span>{{ $cashierName }}</span>
            </div>
        </div>

        <div class="rb-pos-live-context">
            <span class="rb-pos-context-dot" aria-hidden="true"></span>
            <div><strong>{{ $location->name }}</strong><small>{{ $cashierName }}</small></div>
        </div>
    </div>
    <nav class="rb-pos-quickbar" aria-label="اختصارات الكاشير">
        <div class="rb-pos-header-actions">
            @if(\App\Support\TishCashierMode::applies(auth()->user()))
            <form method="POST" action="{{ route('logout') }}" class="tish-cashier-logout">
                @csrf
                <button type="submit" class="rb-btn rb-btn-light" title="تسجيل الخروج من حساب الكاشير">تسجيل الخروج</button>
            </form>
            @else
            <a
                href="{{ route('restaurant.dashboard', ['location_id' => $location->id]) }}"
                class="rb-btn rb-btn-light rb-back-system"
                title="العودة إلى النظام"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M15 18l-6-6 6-6"></path>
                    <path d="M9 12h10"></path>
                </svg>
                العودة إلى النظام
            </a>
            @endif
            <button type="button" class="rb-btn rb-btn-primary" id="rbNewOrderBtn" title="طلب جديد — F6" aria-keyshortcuts="F6">
                <span class="rb-btn-icon">+</span>
                طلب جديد
            </button>

            @include('restaurant.pos.partials.shift')
@include('restaurant.pos.partials.command-center')
<button type="button" class="rb-btn rb-btn-light" id="rbV6OrdersBtn" title="آخر الطلبات — F3" aria-keyshortcuts="F3">الطلبات</button>
            

{{-- TISH-POS-KITCHEN-V23 --}}
    @include('restaurant.pos.partials.kitchen-orders')

    <button type="button" class="rb-btn rb-btn-light" id="rbQrOrdersBtn">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1"></rect>
                    <path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 19h2M19 14h2"></path>
                </svg>
                طلبات QR
            </button>

            <button type="button" class="rb-btn rb-btn-light" id="rbDraftListBtn">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 3h11l3 3v15H5z"></path>
                    <path d="M8 8h8M8 12h8M8 16h5"></path>
                </svg>
                المسودات
            </button>


            

            <button
                type="button"
                class="rb-btn rb-btn-light"
                id="rbTableOrderBtn"
                @disabled($tables->isEmpty())
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 9h16M7 9V6h10v3M6 9l-1 11M18 9l1 11"></path>
                </svg>
                طلب طاولة
            </button>
            @include('restaurant.pos.partials.table-picker')

            @can('customers.create')
                <button type="button" class="rb-btn rb-btn-light" id="rbNewCustomerBtn" title="إضافة عميل في أي وقت، حتى والسلة فارغة">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"></circle><path d="M2 21v-1a7 7 0 0 1 14 0v1M19 8v6M16 11h6"></path></svg>
                    عميل جديد
                </button>
            @endcan

            
            {{-- TISH-POS-FOLLOWUP-V29123 --}}
            @can('viewAny', \App\Models\Order::class)
                <button type="button" class="rb-btn rb-btn-light" id="tishFollowupBtn" data-endpoint="{{ route('restaurant.pos.followup-orders', ['location_id'=>$location->id], false) }}" title="طلبات تحتاج مراجعة">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5H5v16h14V5h-4M9 3h6v5H9zM8 12h8M8 16h8"/></svg>
                    متابعة الطلبات <span id="tishFollowupCount" hidden></span>
                </button>
            @endcan

            <style id="tish-more-tools-portal-css">
  #rbPosMoreTools > summary.rb-btn-light { list-style: none; cursor: pointer; }
  #rbPosMoreTools > summary.rb-btn-light::-webkit-details-marker { display: none; }
  .tish-more-tools-portal {
    position: fixed !important;
    z-index: 2147483647 !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 6px !important;
    min-width: 235px !important;
    max-height: calc(100vh - 96px) !important;
    overflow-y: auto !important;
    padding: 8px !important;
    background: #ffffff !important;
    color: #0f172a !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 12px !important;
    box-shadow: 0 20px 44px rgba(15, 23, 42, 0.30) !important;
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
  }
  .tish-more-tools-portal .rb-btn {
    width: 100% !important;
    justify-content: flex-start !important;
    text-align: right !important;
    color: #0f172a !important;
    background: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    display: inline-flex !important;
  }
  .tish-more-tools-portal .rb-btn:hover {
    background: #fee2e2 !important;
    border-color: #fca5a5 !important;
  }
</style>
<details class="rb-pos-more-tools" id="rbPosMoreTools">
                <summary class="rb-btn rb-btn-light">المزيد <span aria-hidden="true">⌄</span></summary>
                <div class="rb-pos-more-tools-items">
            {{-- TISH-POS-V2-QUICK-HOSPITALITY-V29127431 --}}
            @if(
                \App\Support\PosComplimentaryGuard::allows(auth()->user())
                && \App\Support\PosPermissions::allows(auth()->user(),'orders.create')
                && \App\Support\PosPermissions::allows(auth()->user(),'invoice.print')
                && \App\Support\PosPermissions::allows(auth()->user(),'invoice.combined_print')
            )
                <button type="button" class="rb-btn rb-btn-light" id="tishV2QuickHospitality"
                    title="فتح طلب ضيافة — Alt+G" aria-keyshortcuts="Alt+G">ضيافة سريعة</button>
            @endif
            <button type="button" class="rb-btn rb-btn-light" id="rbCustomerScreenBtn">شاشة الزبون</button>
            {{-- TISH-POS-FINAL-DEPENDENCIES-V29127295 --}}
            @if(
                $tishPosActor->isAdmin() ||
                (
                    \App\Support\PosPermissions::granular($tishPosActor)
                    ? (
                        $tishPosAllowed('customer_screen.settings') ||
                        $tishPosAllowed('customer_screen.media')
                    )
                    : $tishPosActor->can('settings.manage')
                )
            )
                <a class="rb-btn rb-btn-light" target="_blank" rel="noopener" href="{{ route('restaurant.pos.customer-screen.settings', ['location_id' => $location->id]) }}">إعلانات الشاشة</a>
            @endif
<button type="button" class="rb-btn rb-btn-light"
    id="rbRefreshPageBtn" title="تحديث صفحة الكاشير">
    <svg viewBox="0 0 24 24" fill="none"
        stroke="currentColor" stroke-width="2"
        aria-hidden="true">
        <path d="M20 11a8 8 0 1 0-2 6"/>
        <path d="M20 4v7h-7"/>
    </svg>
    تحديث
</button>
            <button type="button" class="rb-btn rb-btn-light" id="tishPosThemeToggle" aria-pressed="false" aria-label="الوضع الليلي" title="الوضع الليلي">
                <svg data-theme-moon viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13.35A9 9 0 0 1 10.65 3.1 9 9 0 1 0 20.9 13.35Z"/></svg>
                <svg data-theme-sun viewBox="0 0 24 24" aria-hidden="true" hidden><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
                <span>الوضع الليلي</span>
            </button>
                    <button type="button" class="rb-btn rb-btn-light" id="tishPosUiSoundTest">اختبار صوت الكاشير</button>
                    <button type="button" class="rb-btn rb-btn-light" id="tishPosUiSoundToggle" aria-pressed="true" title="أصوات إضافة وحذف الأصناف ونجاح الطلب، مستقلة عن صوت QR">أصوات الكاشير: تشغيل</button>
                    
                    <button type="button" class="rb-btn rb-btn-light" id="rbReceiptsBtn">فواتير سابقة</button>
                    <button type="button" class="rb-btn rb-btn-light" id="rbPaidReceiptsBtn">الفواتير المدفوعة</button>
                    <button type="button" class="rb-btn rb-btn-light" id="rbFullscreenBtn" aria-pressed="false" hidden>ملء الشاشة</button>
                </div>
            </details>
<script>
// The operations centre opens every screen, so it belongs with the side tools.
document.querySelector('#rbPosMoreTools .rb-pos-more-tools-items')?.prepend(document.getElementById('tishV2Launcher') || '');
</script>
<script id="tish-more-tools-portal-js">
(function(){
  if (window.__tishMoreToolsPortalInit) return;
  window.__tishMoreToolsPortalInit = true;

  var details = document.getElementById("rbPosMoreTools");
  if (!details) return;
  var summary = details.querySelector("summary");
  var menu = details.querySelector(".rb-pos-more-tools-items");
  if (!summary || !menu) return;

  var homeParent = menu.parentNode;
  var homeNext = menu.nextSibling;
  var isOpen = false;

  function positionPortal() {
    if (!isOpen) return;
    var r = summary.getBoundingClientRect();
    var top = Math.max(8, Math.round(r.bottom + 8));
    menu.style.setProperty("top", top + "px", "important");
    menu.style.setProperty("right", "auto", "important");
    menu.style.setProperty("max-height", Math.max(180, window.innerHeight - top - 16) + "px", "important");
    var mW = Math.max(menu.getBoundingClientRect().width || menu.offsetWidth || 235, 235);
    var isRtl = getComputedStyle(details).direction === "rtl" || document.dir === "rtl";
    var left = isRtl ? Math.round(r.right - mW) : Math.round(r.left);
    left = Math.max(8, Math.min(left, window.innerWidth - mW - 8));
    menu.style.setProperty("left", left + "px", "important");
  }

  function openPortal() {
    if (isOpen) return;
    isOpen = true;
    details.setAttribute("open", "");
    if (menu.parentNode !== document.body) {
      document.body.appendChild(menu);
    }
    menu.classList.add("tish-more-tools-portal");
    positionPortal();
    requestAnimationFrame(positionPortal);
  }

  function closePortal() {
    if (!isOpen) return;
    isOpen = false;
    details.removeAttribute("open");
    menu.classList.remove("tish-more-tools-portal");
    ["top","left","right","max-height"].forEach(function(p){ menu.style.removeProperty(p); });
    if (homeParent) {
      if (homeNext && homeNext.parentNode === homeParent) homeParent.insertBefore(menu, homeNext);
      else homeParent.appendChild(menu);
    }
  }

  summary.addEventListener("click", function(e){
    e.preventDefault();
    e.stopPropagation();
    if (isOpen) closePortal(); else openPortal();
  }, true);

  menu.addEventListener("click", function(e){
    var btn = e.target.closest("button,a");
    if (btn) setTimeout(closePortal, 80);
  });

  document.addEventListener("click", function(e){
    if (!isOpen) return;
    if (!details.contains(e.target) && !menu.contains(e.target)) closePortal();
  });

  document.addEventListener("keydown", function(e){
    if (e.key === "Escape" && isOpen) closePortal();
  });

  window.addEventListener("resize", positionPortal, { passive: true });
  window.addEventListener("scroll", positionPortal, { passive: true, capture: true });
})();
</script>
        </div>
    </nav>
    <div class="rb-v6-shortcuts" aria-label="اختصارات لوحة المفاتيح">
        <span><kbd>F2</kbd> البحث</span>
        <span><kbd>F3</kbd> الطلبات</span>
        <span><kbd>F4</kbd> مسودة</span>
        <span><kbd>F6</kbd> طلب جديد</span>
        <span><kbd>F8</kbd> الدفع</span>
        <span><kbd>F9</kbd> إتمام وطباعة</span>
    </div>
    @include('restaurant.pos.partials.table-strip-v1')

    @if(request()->filled('order_created'))
        <div class="rb-pos-alert" role="status">تم حفظ الطلب {{ request('order_created') }}. يمكنك فتحه من الطلبات الأخيرة حسب صلاحياتك.</div>
    @endif

    @if($errors->any())
        <div class="rb-pos-alert" role="alert">
            <strong>تعذر تنفيذ الطلب.</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('restaurant.pos.orders.store') }}"
        enctype="multipart/form-data"
        id="restaurantPosForm"
        novalidate
    >
        @csrf
        <input type="hidden" name="location_id" value="{{ $location->id }}">
        <input type="hidden" name="pos_action" id="rbPosAction" value="bill_payment">
        <input type="hidden" name="pos_request_token" id="rbPosRequestToken">

        <div class="rb-pos-shell">
            {{-- =====================================================
                 PRODUCTS PANEL
            ====================================================== --}}
            <section class="rb-products-panel">
                <div class="rb-menu-panel-head">
                    <div class="rb-menu-view-switch" aria-label="طريقة عرض المنتجات" role="group">
                        <button type="button" id="rbGridViewBtn" class="rb-menu-view-btn is-active" aria-pressed="true" aria-label="عرض شبكة" title="عرض شبكة">▦</button>
                        <button type="button" id="rbCompactViewBtn" class="rb-menu-view-btn" aria-pressed="false" aria-label="عرض مختصر" title="عرض مختصر">▤</button>
                        <button type="button" id="rbListViewBtn" class="rb-menu-view-btn" aria-pressed="false" aria-label="عرض قائمة" title="عرض قائمة">☷</button>
                    </div>
                    <div>
                        <span class="rb-menu-kicker">منيو الكاشير</span>
                        <h2>اختر المنتجات</h2>
                        <p>اضغط على أي صنف لإضافته مباشرة إلى الطلب الحالي.</p>
                    </div>

                    @if($tishCanControlMenu)
                        <button type="button" id="rbManageAvailabilityBtn">التحكم في المنيو</button>
                    @endif

                    <div class="rb-menu-location-pill">
                        <span class="rb-menu-location-dot"></span>
                        {{ $location->name }}
                    </div>
                </div>

                <div class="rb-products-toolbar">
                    <label class="rb-search rb-search-products">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.4-3.4"></path>
                        </svg>
                        <input
                            type="search"
                            id="rbProductSearch"
                            placeholder="ابحث بالاسم أو الرمز أو الباركود — F2"
                            aria-label="البحث في منتجات المنيو"
                            maxlength="150"
                            autocomplete="off"
                        >
                    </label>

                    <select class="rb-control rb-toolbar-select" id="rbCategorySelect" aria-label="اختيار الفئة">
                        <option value="__all__">كل الفئات</option>
                    </select>

                    <select class="rb-control rb-toolbar-select" id="rbBrandSelect" aria-label="اختيار العلامة">
                        <option value="__all__">كل العلامات</option>
                    </select>
                </div>

                <div class="rb-category-tabs" id="rbCategoryTabs"></div>

                <div class="rb-catalog-scroll" tabindex="0" role="region" aria-label="قائمة المنتجات">
                    <div class="rb-product-grid" id="rbProductGrid" aria-live="polite"></div>
                    <button type="button" class="rb-load-more" id="rbLoadMore" hidden>عرض المزيد من المنتجات</button>
                </div>

                <div class="rb-products-footer">
                    <span><b id="rbVisibleProductCount">0</b> من <b id="rbMatchingProductCount">0</b> منتج مطابق</span>
                    <span>{{ $location->name }}</span>
                    <button type="button" id="rbRefreshCatalog" class="rb-menu-management-link" title="تحديث المنتجات والأسعار والتوفر من السيرفر" aria-label="تحديث المنتجات"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5M5 9a8 8 0 0 1 14-3l1 6M4 12l1 6a8 8 0 0 0 14-3"/></svg></button>
                    @if($tishCanControlMenu && auth()->user()->can('restaurant_menu.view') && \App\Support\TishCashierMode::opens(auth()->user(), 'restaurant.menu.index'))
                        <a href="{{ route('restaurant.menu.index', ['location_id' => $location->id]) }}"
                           id="tishPosMenuManage" class="rb-menu-management-link" title="راجع إتاحة الأصناف للفرع، الصور والأسعار">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="8" cy="7" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="10" cy="17" r="2"/></svg> إدارة المنيو
                        </a>
                    @endif
                </div>
            </section>

            {{-- =====================================================
                 CURRENT ORDER PANEL
            ====================================================== --}}
            <aside class="rb-order-panel">
                <div class="rb-order-top-controls">
                    <label class="rb-search rb-existing-search">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.4-3.4"></path>
                        </svg>
                        <input
                            type="search"
                            id="rbExistingOrderSearch"
                            placeholder="ابحث في الطلبات الحالية"
                            autocomplete="off"
                        >
                    </label>

                    <div class="rb-order-selects">
                        <select
                            class="rb-control"
                            name="service_type"
                            id="rbServiceType"
                            aria-label="نوع الطلب"
                            required
                        >
                            @foreach($serviceTypes as $type)
                                <option
                                    value="{{ $type->value }}"
                                    @selected($oldServiceType === $type->value)
                                >
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>

                        <select
                            class="rb-control"
                            name="restaurant_table_id"
                            id="rbTableSelect"
                            aria-label="الطاولة"
                        >
                            <option value="">اختر الطاولة</option>
                            @foreach($tables as $table)
                                <option
                                    value="{{ $table->id }}"
                                    data-occupied="{{ $table->activeSession ? '1' : '0' }}"
                                    data-tish-table-name="{{ $table->displayName() }}"
                                    data-tish-capacity="{{ $table->capacity }}"
                                    @selected($selectedTableId === (int) $table->id)
                                >
                                    {{ $table->area?->name ? $table->area->name . ' — ' : '' }}
                                    {{ $table->displayName() }}
                                    {{ $table->activeSession ? ' — مشغولة' : '' }}
                                    {{ $table->activeSession?->diningGroup ? ' — مجموعة ' . $table->activeSession->diningGroup->name : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <small id="rbTableChoiceHint" class="rb-table-choice-hint">اختَر الطاولة مرة واحدة لهذا الطلب؛ للتصحيح بعد حفظه استخدم «نقل الطلب».</small>
                    <a id="rbTableSessionAccountLink" class="rb-btn rb-btn-light" href="#" target="_blank" rel="noopener" hidden>كشف حساب الجلسة الحالية</a>
                </div>

                <div class="rb-order-card">
                    <div class="rb-order-title-row">
                        <div class="rb-order-title">
                            <span class="rb-order-bag">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M5 8h14l-1 13H6z"></path>
                                    <path d="M9 8V6a3 3 0 0 1 6 0v2"></path>
                                </svg>
                            </span>
                            <div class="rb-order-title-copy">
                                <small>السلة الحالية</small>
                                <strong>الطلب الحالي</strong>
                            </div>
                        </div>

                        <div class="rb-order-status-pill">
                            <span id="rbCartCount">0</span> عناصر
                        </div>
                    </div>

                    <div class="rb-cart-scroll" id="rbCartScroll">
                        <div class="rb-cart-empty" id="rbCartEmpty">
                            <div class="rb-cart-empty-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M6 6h15l-1.5 8h-11z"></path>
                                    <path d="M6 6 5 3H2"></path>
                                    <circle cx="9" cy="19" r="1.4"></circle>
                                    <circle cx="18" cy="19" r="1.4"></circle>
                                </svg>
                            </div>
                            <strong>لم تضف منتجات بعد</strong>
                            <span>اضغط على أي منتج لإضافته للطلب.</span>
                        </div>

                        <div id="rbCartItems"></div>
                    </div>

                    <div id="tishCartUndo" class="tish-cart-undo" hidden>
                        <span id="tishCartUndoMessage" role="status" aria-live="polite"></span>
                        <button type="button" id="tishCartUndoButton">تراجع</button>
                    </div>
                    <div class="tish-recovery-line">
                        <span id="tishRecoveryStatus" role="status" aria-live="polite"></span>
                        <button type="button" id="tishRecoveryOpen" hidden>استرجاع السلة المحفوظة</button>
                    </div>
                    <div id="rbHiddenItems"></div>

                    
                    @if($salesChannels->count() > 1)
                        <div class="tish-channel-row" id="tishChannelRow">
                            <select name="sales_channel_id" id="tishSalesChannel" class="rb-control" aria-label="قناة البيع" autocomplete="off">
                                @foreach($salesChannels as $channel)
                                    <option value="{{ $channel->id }}" @if($channel->type !== \App\Enums\SalesChannelType::Direct) data-external data-collected-by="{{ $channel->collected_by->value }}" @endif @selected($channel->id === $defaultSalesChannelId)>{{ $channel->name }}</option>
                                @endforeach
                            </select>
                            <input name="sales_channel_reference" id="tishChannelReference" class="rb-control" maxlength="60" autocomplete="off"
                                placeholder="رقم الطلب" aria-label="رقم طلب القناة" hidden>
                        </div>
                        <label class="tish-channel-collected" id="tishChannelCollectedRow" hidden>
                            <input type="checkbox" name="collected_by_channel" id="tishChannelCollected" value="1" autocomplete="off">
                            <span>مدفوع بالتطبيق</span>
                        </label>
                    @else
                        <input type="hidden" name="sales_channel_id" value="{{ $defaultSalesChannelId }}">
                    @endif
                    <div class="tish-checkout-shortcuts" id="tishCheckoutShortcuts">
                        <button type="button" data-tish-checkout-focus="rbCustomerSelect" title="اختيار العميل">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
                            <span data-tish-customer-label>العميل</span>
                        </button>
                        <button type="button" data-tish-checkout-focus="rbDiscountType" title="إضافة أو تعديل الخصم">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 19 14-14"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/></svg>
                            الخصم
                        </button>
                        <button type="button" data-tish-checkout-focus="notes" title="ملاحظات الطلب العامة">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v13H9l-5 4zM8 9h8M8 13h6"/></svg>
                            ملاحظات
                        </button>
                    </div>

                    <div class="rb-summary">
                        <div class="rb-summary-row">
                            <span>الإجمالي الفرعي:</span>
                            <strong id="rbSubtotal">₪0.00</strong>
                        </div>
                        <div class="rb-summary-row">
                            <span>خصم الطلب:</span>
                            <strong id="rbDiscountAmount">₪0.00</strong>
                        </div>
                        <div class="rb-summary-row">
                            <span>خصم القناة:</span>
                            <strong id="rbChannelDiscount">₪0.00</strong>
                        </div>
                        <div class="rb-summary-total">
                            <span>الإجمالي: <em class="tish-channel-paid">مدفوع بالتطبيق</em></span>
                            <strong id="rbGrandTotal">₪0.00</strong>
                        </div>
                    </div>

                    <div class="rb-order-actions">
                        <button type="button" class="rb-action rb-action-payment tish-channel-sale" id="tishChannelSale" disabled
                            title="المبلغ على حساب القناة، لا يدخل الصندوق">
                            <span class="rb-action-title">اعتماد وطباعة</span>
                        </button>

                        <button type="button" class="rb-action tish-fast-cash-action" id="tishFastCashAction" hidden title="فتح التحصيل النقدي مباشرة">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="12" cy="12" r="3"/><path d="M6 9h1m10 6h1"/></svg>
                            <span class="rb-action-title">نقدي سريع</span>
                            <small class="tish-fast-cash-total" id="tishFastCashTotal">₪0.00</small>
                        </button>
                        @foreach($quickPaymentMethods as $method)
                            <button type="button" class="rb-action tish-quick-method" data-quick-method="{{ $method->id }}" disabled
                                title="فتح التحصيل عبر {{ $method->name_ar ?: $method->name }} مباشرة">
                                <span class="rb-action-title">{{ $method->name_ar ?: $method->name }}</span>
                            </button>
                        @endforeach
                        
                        <button type="button" class="rb-action rb-action-kot" id="rbKotPrintBtn"
                                title="تأكيد الطلب وإرساله للمطبخ وطباعة تذكرة التحضير دون تحصيل المبلغ">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11V7l8-4 8 4v4M5 11v10h14V11M8 15h8"/></svg>
                            <span class="rb-action-title">إرسال للمطبخ</span>
                            <small class="rb-action-subtitle">بدون دفع</small>
                        </button>

                        <button type="button" class="rb-action rb-action-draft" id="rbSaveDraftBtn"
                            title="حفظ المنتجات مؤقتًا على هذا الجهاز دون إنشاء طلب أو خصم مخزون — F4" aria-keyshortcuts="F4">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13l3 3v15H4zM8 3v7h8V3M8 21v-8h8v8"/></svg>
                            <span class="rb-action-title">حفظ مسودة</span>
                            <small class="rb-action-subtitle">استكمال لاحقًا</small>
                        </button>

                        <button type="button" class="rb-action rb-action-cancel" id="rbCancelCartBtn" disabled
                            title="إفراغ السلة والبدء من جديد بعد التأكيد. لا يؤثر على الطلبات المحفوظة">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6m4-6v6"/></svg>
                            <span class="rb-action-title">إلغاء السلة</span>
                        </button>

                        <button type="button" class="rb-action rb-action-payment" id="rbBillPaymentBtn"
                            title="فتح شاشة التحصيل نقدًا أو بطاقة أو دفع مختلط؛ مع دعم الدفع اللاحق حسب إعدادات الفرع — F8" aria-keyshortcuts="F8">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="6" width="18" height="15" rx="2"/><path d="M3 10h18M16 15h3"/></svg>
                            <span class="rb-action-title">تحصيل الدفع</span>
                            <small class="rb-action-subtitle">نقدي / بطاقة / مختلط</small>
                        </button>

                        <button type="button" class="rb-action rb-action-print @if($tishCanCheckout) tish-open-order-only @endif" id="rbBillPrintBtn"
                            title="تحصيل المبلغ كاملًا ثم إصدار وطباعة فاتورة العميل — F9" aria-keyshortcuts="F9">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8V3h12v5M6 17H4V9h16v8h-2M6 14h12v7H6zM16 11h2"/></svg>
                            <span class="rb-action-title">إتمام وطباعة</span>
                            <small class="rb-action-subtitle">بعد التحقق من الدفع</small>
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        {{-- On small touchscreens, show cart total and checkout without
             scrolling through the entire product catalogue. --}}
        <div class="rb-mobile-cart-bar" id="rbMobileCartBar" aria-label="ملخص السلة السريع">
            <button type="button" id="rbMobileCartOpen" class="rb-mobile-cart-open">
                <span><strong id="rbMobileCartCount">0</strong> عناصر في السلة</span>
                <strong id="rbMobileCartTotal">₪0.00</strong>
                <small>عرض السلة</small>
            </button>
            <button type="button" id="rbMobileCheckoutBtn" class="rb-mobile-checkout">تحصيل الدفع</button>
        </div>

        {{-- =====================================================
             CHECKOUT / ORDER DETAILS MODAL
        ====================================================== --}}
        <div class="rb-modal" id="rbCheckoutModal" hidden aria-hidden="true">
            <div class="rb-modal-backdrop" data-close-checkout></div>

            <div class="rb-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="rbCheckoutTitle">
                <div class="rb-modal-head">
                    <div>
                        <h2 id="rbCheckoutTitle">تفاصيل الطلب والدفع</h2>
                        <p id="rbCheckoutHint">كل الحقول هنا مرتبطة بطلب الكاشير الحالي.</p>
                        <button type="button" id="rbQuickCashBtn" class="rb-quick-cash-btn">دفع نقدي سريع</button>
                        <button type="button" id="rbMixedShortcut" class="rb-quick-cash-btn" aria-pressed="false" hidden>نقدي + بنكي</button>
                        <button type="button" id="rbQuickCashExpand" class="rb-quick-cash-expand" hidden>عرض بقية التفاصيل</button>
                    </div>
                    <button type="button" class="rb-modal-close" data-close-checkout aria-label="إغلاق الدفع">×</button>
                </div>

                <div class="rb-checkout-overview" aria-label="ملخص الطلب">
                    <span>عدد القطع <strong id="rbCheckoutItemCount">0</strong></span>
                    <span>الخصومات <strong id="rbCheckoutDiscountTotal">₪0.00</strong></span>
                    <span>المستحق <strong id="rbCheckoutOverviewTotal">₪0.00</strong></span>
                </div>
                <div class="rb-modal-body">
                    <div class="rb-modal-grid">
                        <button type="button" class="rb-checkout-more rb-field-wide" id="rbCheckoutMore" aria-expanded="false">
                            <span>العميل والخصم والملاحظات</span>
                        </button>
                        <div class="rb-checkout-section rb-field-wide" data-checkout-detail>بيانات الطلب</div>
                        <div class="rb-field" data-checkout-detail>
                            <div class="rb-customer-field-head">
                                <label for="rbCustomerSelect">العميل</label>
                                @can('customers.create')
                                    <button type="button" id="rbQuickCustomerOpen" class="rb-btn rb-btn-light rb-quick-customer-button">+ عميل جديد</button>
                                @endcan
                            </div>
                            <div id="tishPosCustomerSearch" class="tish-customer-search" hidden>
                                <label for="tishPosCustomerQuery">البحث عن عميل</label>
                                <input id="tishPosCustomerQuery" type="search" class="rb-control" placeholder="ابحث بالاسم أو رقم الجوال..." autocomplete="off" maxlength="100" aria-controls="tishPosCustomerResults">
                                <small id="tishPosCustomerCount" role="status" aria-live="polite"></small>
                                <div id="tishPosCustomerResults" class="tish-customer-results" role="group" aria-label="نتائج البحث عن العملاء" hidden></div>
                            </div>
                            <select id="rbCustomerSelect" name="customer_id" class="rb-control">
                                <option value="">عميل نقدي</option>
                                @foreach($customers as $customer)
                                    <option
                                        value="{{ $customer->id }}"
                                        @selected((string) old('customer_id') === (string) $customer->id)
                                    >
                                        {{ $customer->name }}{{ $customer->phone ? ' — ' . $customer->phone : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @can('customers.update')
                                <button type="button" id="rbCustomerEdit" class="rb-btn rb-btn-light rb-customer-edit" hidden>تعديل بيانات العميل</button>
                            @endcan
                        </div>

                        <div class="rb-field" id="rbGuestCountGroup" data-checkout-detail>
                            <label>عدد الضيوف</label>
                            <input
                                type="number"
                                name="guest_count"
                                min="1"
                                max="100"
                                value="{{ old('guest_count', 2) }}"
                                class="rb-control"
                            >
                        </div>

                        <div class="rb-checkout-section rb-field-wide" id="rbCheckoutPayHead">التحصيل وطريقة الدفع</div>
                        <div class="rb-field">
                            <label for="rbPaymentArrangement">ترتيب الدفع *</label>
                            <select
                                name="payment_arrangement"
                                id="rbPaymentArrangement"
                                class="rb-control"
                                required
                            >
                                @foreach($paymentArrangements as $arrangement)
                                    @continue($arrangement->value === 'pending_verification')
                                    @continue(
                                        $arrangement->value === 'complimentary'
                                        && !\App\Support\PosComplimentaryGuard::allows(auth()->user())
                                    )
                                    <option
                                        value="{{ $arrangement->value }}"
                                        @selected($oldPaymentArrangement === $arrangement->value)
                                    >
                                        {{ $arrangement->label() }}
                                    </option>
                                @endforeach

                                @if(
                                    \App\Support\PosComplimentaryGuard::allows(auth()->user())
                                    && !in_array('complimentary',$allowedArrangementCodes,true)
                                )
                                    <option value="complimentary">
                                        ضيافة
                                    </option>
                                @endif

                            </select>
                        </div>


                        {{-- TISH-COMPLIMENTARY-UI-V29127404 --}}

                        <div class="rb-field rb-field-wide"
                            id="tishComplimentaryFields" hidden>

                            <div style="border:1px solid #a3124055;
                                border-radius:10px;padding:14px;
                                background:#a3124009">

                                <strong style="color:#a31240">
                                    طلب ضيافة
                                </strong>

                                <p style="font-size:12px;line-height:1.8">
                                    يتم إعفاء العميل من كامل قيمة الطلب.
                                    لا يتم تسجيل أي تحصيل مالي.
                                </p>

                                <label for="tishComplimentaryReason">
                                    سبب الضيافة *
                                </label>

                                <textarea
                                    class="rb-control"
                                    id="tishComplimentaryReason"
                                    name="complimentary_reason"
                                    maxlength="300"
                                    rows="2"
                                    placeholder="مثال: ضيافة من الإدارة"
                                    disabled></textarea>

                                <div style="margin-top:10px">
                                    قيمة الأصناف:
                                    <strong id="tishComplimentaryOriginal">
                                        0.00
                                    </strong>
                                </div>

                                <div style="margin-top:5px">
                                    المطلوب تحصيله:
                                    <strong style="color:#168653">
                                        0.00 ₪
                                    </strong>
                                </div>

                            </div>

                        </div>

                        <div class="rb-field" id="rbPaymentMethodGroup">
                            <label for="rbPaymentMethod">نوع طريقة الدفع</label>
                            <select
                                name="payment_method_id"
                                id="rbPaymentMethod"
                                class="rb-control"
                            >
                                <option value="">اختر طريقة الدفع</option>
                                @foreach($paymentMethods as $method)
                                    <option
                                        value="{{ $method->id }}"
                                        data-type="{{ $method->type }}"
                                        data-reference="{{ $method->requiresPosReference() ? '1' : '0' }}"
                                        data-verification="{{ $method->requires_verification ? '1' : '0' }}"
                                        @selected((string) old('payment_method_id') === (string) $method->id)
                                    >
                                        {{ $method->name_ar ?: $method->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if($paymentMethods->isEmpty())
                            <div class="rb-field rb-field-wide rb-payment-method-warning" role="alert">
                                لا توجد طرق دفع نشطة ومتاحة لفرع {{ $location->name }}. يجب تفعيل طريقة دفع وربطها بالفرع قبل التحصيل.
                                @if(auth()->user()->can('payment_methods.view') && \App\Support\TishCashierMode::opens(auth()->user(), 'payment-methods.index'))
                                    <a href="{{ route('payment-methods.index') }}" target="_blank" rel="noopener">إدارة طرق الدفع</a>
                                @endif
                            </div>
                        @endif

                        {{-- Two-tender immediate checkout: both amounts are posted atomically. --}}
                        @php
                            $eligibleSplitMethods = $paymentMethods;
                            $splitTenderAvailable = $eligibleSplitMethods->count() >= 2;
                        @endphp
                        <div class="rb-field rb-field-wide" id="rbSplitTenderOption">
                            <label class="rb-split-toggle" for="rbSplitTenderToggle">
                                <input type="checkbox" id="rbSplitTenderToggle" @disabled(! $splitTenderAvailable)
                                    aria-describedby="rbSplitTenderHelp">
                                <span>تقسيم الدفع بين أي طريقتين متاحتين</span>
                            </label>
                            @if(! $splitTenderAvailable)
                                <div id="rbSplitTenderHelp" class="rb-payment-method-warning" role="status">
                                    الدفع المختلط غير متاح لهذا الفرع حاليًا: تحتاج إلى طريقتي دفع نشطتين ومتاحَتين للفرع
                                    ويمكن تأكيد كل دفعة بحسب سياسة التحقق الخاصة بها. المتاح الآن: {{ $eligibleSplitMethods->count() }}.
                                    @if(auth()->user()->can('payment_methods.view') && \App\Support\TishCashierMode::opens(auth()->user(), 'payment-methods.index'))
                                        <a href="{{ route('payment-methods.index') }}" target="_blank" rel="noopener">فتح إدارة طرق الدفع</a>
                                    @endif
                                </div>
                            @else
                                <small id="rbSplitTenderHelp" class="rb-split-hint">فعّل الخيار لتوزيع إجمالي الطلب على طريقتين مختلفتين.</small>
                            @endif
                        </div>
                        <div class="rb-field rb-field-wide rb-split-tenders" id="rbSplitTenderPanel" hidden>
                            <strong>الدفع المختلط — مجموع الدفعتين يجب أن يساوي إجمالي الطلب</strong>
                            @if($eligibleSplitMethods->count() < 2)
                                <p class="rb-payment-method-warning" role="alert">
                                    الدفع المختلط غير متاح: يلزم تفعيل طريقتين مختلفتين على الأقل في هذا الفرع.
                                    @if(auth()->user()->can('payment_methods.view') && \App\Support\TishCashierMode::opens(auth()->user(), 'payment-methods.index'))
                                        <a href="{{ route('payment-methods.index') }}" target="_blank" rel="noopener">مراجعة طرق الدفع</a>
                                    @endif
                                </p>
                            @endif
                            <div id="rbMixedChangeBox" class="pos-change-box" hidden>
                                <label>النقد المستلم (₪)
                                    <input id="rbMixedTendered" autocomplete="off" placeholder="0.00" class="rb-control" type="number" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" dir="ltr" disabled>
                                </label>
                                <label>الفكّة المُرجعة (₪)
                                    <input id="rbMixedReturned" autocomplete="off" placeholder="0.00" class="rb-control" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" dir="ltr" disabled>
                                </label>
                                <strong id="rbMixedNet" role="status"></strong>
                            </div>
                            <div class="rb-split-grid">
                                @for($i=0;$i<2;$i++)
                                    <fieldset class="rb-split-part">
                                        <legend>الدفعة {{ $i + 1 }}</legend>
                                        <label for="rbSplitMethod{{ $i }}"><span class="rb-standard-method">طريقة الدفع</span><span class="rb-mixed-method">{{ $i === 0 ? 'طريقة النقد' : 'البنك أو المحفظة' }}</span></label>
                                        <select id="rbSplitMethod{{ $i }}" data-split-method
                                                name="split_payments[{{ $i }}][payment_method_id]" class="rb-control" disabled>
                                            <option value="">اختر الطريقة</option>
                                            @foreach($eligibleSplitMethods as $method)
                                                     <option value="{{ $method->id }}"
                                                            data-type="{{ $method->type }}"
                                                            data-verification="{{ $method->requires_verification ? '1':'0' }}"
                                                            data-reference="{{ $method->requiresPosReference() ? '1':'0' }}">
                                                        {{ $method->name_ar ?: $method->name }}
                                                    </option>
                                            @endforeach
                                        </select>
                                        <label for="rbSplitAmount{{ $i }}">المبلغ (₪)</label>
                                        <input id="rbSplitAmount{{ $i }}" data-split-amount type="number" min="0.01" step="0.01"
                                               name="split_payments[{{ $i }}][amount]" class="rb-control" disabled>
                                        <label for="rbSplitRef{{ $i }}">رقم العملية</label>
                                        <input id="rbSplitRef{{ $i }}" data-split-reference type="text" maxlength="100"
                                               name="split_payments[{{ $i }}][reference_number]" class="rb-control" disabled>
                                        <label hidden>اسم المحوّل (اختياري)
                                            <input data-split-sender name="split_payments[{{ $i }}][sender_name]" class="rb-control" maxlength="150" autocomplete="off" disabled>
                                        </label>
                                        <label class="rb-split-confirm"><input data-split-confirm type="checkbox" value="1"
                                               name="split_payments[{{ $i }}][payment_received_confirmed]" disabled>
                                            تم التأكد من وصول الدفعة غير النقدية
                                        </label>
                                    </fieldset>
                                @endfor
                            </div>
                            <p class="rb-payment-method-warning" role="status">يمكنك اختيار أي طريقتين متاحتين للفرع. للحوالة أو المحفظة أكّد وصول المبلغ، وتبقى الدفعة بانتظار التحقق إذا كانت طريقتها تتطلب ذلك.</p>
                            <strong id="rbSplitTenderBalance" aria-live="polite"></strong>
                        </div>

                        
                        <div id="tishCashCalculator" class="tish-cash-calculator rb-field-wide" hidden>
                            <div class="tish-cash-numbers">
                                <div><small>المستحق</small><strong id="tishCashDue">₪0.00</strong></div>
                                <div><small id="tishCashChangeLabel">الباقي للزبون</small><strong id="tishCashChange">₪0.00</strong></div>
                            </div>
                            <label for="tishCashTendered">النقد المستلم من الزبون (اختياري)</label>
                            <input id="tishCashTendered" type="number" class="rb-control" min="0" step="0.01" inputmode="decimal" autocomplete="off" placeholder="أدخل المبلغ المستلم">
                            <div id="tishCashPresets" class="tish-cash-presets" aria-label="مبالغ جاهزة"></div>
                            <small id="tishCashCalcHint" role="status" aria-live="polite">المبلغ المستلم للحساب فقط؛ تسجّل الفاتورة صافي المستحق.</small>
                        </div>

                        <div class="rb-field" id="rbPaidAmountGroup" hidden>
                            <label>المبلغ المدفوع</label>
                            <input
                                type="number"
                                name="paid_amount"
                                step="0.01"
                                min="0"
                                value="{{ old('paid_amount') }}"
                                class="rb-control"
                            >
                        </div>

                        <div class="rb-checkout-section rb-field-wide" data-quick-cash-optional data-checkout-detail>الخصومات</div>
                        <div class="rb-field" data-quick-cash-optional data-checkout-detail>
                            <label for="rbDiscountType">نوع الخصم</label>
                            <select name="discount_type" id="rbDiscountType" class="rb-control">
                                <option value="none">بدون خصم</option>
                                <option value="percentage" @selected(old('discount_type') === 'percentage')>نسبة %</option>
                                <option value="fixed" @selected(old('discount_type') === 'fixed')>قيمة ثابتة</option>
                            </select>
                        </div>

                        <div class="rb-field" data-quick-cash-optional data-checkout-detail>
                            <label for="rbDiscountValue">قيمة الخصم</label>
                            <input
                                type="number"
                                name="discount_value"
                                id="rbDiscountValue"
                                step="0.01"
                                min="0"
                                value="{{ old('discount_value', 0) }}"
                                class="rb-control"
                            >
                        </div>

                        <div class="rb-field rb-field-wide" id="rbDiscountReasonGroup" data-checkout-detail hidden>
                            <label for="rbDiscountReason">سبب الخصم اليدوي *</label>
                            <textarea name="discount_reason" id="rbDiscountReason" class="rb-control"
                                      maxlength="300" minlength="8" rows="2"
                                      placeholder="مثال: تعويض الزبون عن تأخر تجهيز الطلب">{{ old('discount_reason') }}</textarea>
                            <small>يُسجل السبب باسم الموظف ورقم الطلب ضمن سجل العمليات.</small>
                            <small id="rbSensitiveDiscountNotice" hidden role="alert"
                                   style="color:#a51f17;font-weight:850">
                                هذا الخصم يحتاج تنفيذ الطلب من حساب مدير مخوّل.
                                حدك الحالي {{ $cashierDiscountLimit['percentage'] }}% أو
                                ₪{{ $cashierDiscountLimit['fixed'] }} للخصم الثابت.
                            </small>
                        </div>

                        {{-- TISH-POS-REFERENCE-REMOVED-V1 --}}
<div id="rbReferenceGroup" hidden style="display:none!important">
    <input type="hidden" name="reference_number" value="">
</div>

                        {{-- POS transfers are recorded against this order and cashier.
                             Sender details and proof uploads are intentionally not part of the
                             cashier screen: the cashier only confirms that the money arrived. --}}
                        <div class="rb-field rb-field-wide" id="rbProofGroup" hidden style="display:none!important">
                            <input type="file" name="payment_proof" disabled hidden aria-hidden="true" tabindex="-1">
                        </div>

                        <div class="rb-field rb-field-wide" id="rbManualReceiptGroup" hidden>
                            <label hidden>اسم المحوّل (اختياري)
                                <input id="rbTransferSender" name="sender_name" maxlength="150" class="rb-control" autocomplete="off" disabled>
                            </label>
                            <label style="display:flex;gap:.6rem;align-items:flex-start">
                                <input type="checkbox" name="payment_received_confirmed" value="1" id="rbManualReceipt">
                                <span>أؤكد وصول مبلغ الحوالة إلى حساب المحل.</span>
                            </label>
                            <small class="rb-field-hint">يُسجَّل الدفع باسم مستخدم الكاشير ويرتبط بالطلب الحالي. طرق الدفع التي تتطلب تحققًا مستقلًا تظل بانتظار المراجعة.</small>
                        </div>

                        <div class="rb-field rb-field-wide" data-quick-cash-optional data-checkout-detail>
                            <label>ملاحظات عامة على الطلب</label>
                            <textarea
                                name="notes"
                                rows="3"
                                class="rb-control rb-textarea"
                                placeholder="مثال: تجهيز سريع، العميل ينتظر..."
                            >{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="rb-modal-foot">
                    <div class="rb-modal-total">
                        <span>الإجمالي</span>
                        <strong id="rbCheckoutTotal">₪0.00</strong>
                    </div>
                    <button type="button" class="rb-btn rb-btn-light" data-close-checkout>إلغاء</button>
                    <button type="button" class="rb-btn rb-btn-primary" id="rbCheckoutContinueBtn">متابعة</button>
                </div>
            </div>
        </div>
    </form>



{{-- TISH-TRANSFER-MODAL-V193 --}}


<style>
.tt-order-balance{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:6px;
    padding:10px 6px!important;
    margin:6px 0;
    background:var(--rb-surface,#f7f6f3);
    border:1px solid var(--rb-border,#ddd);
    border-radius:10px;
    text-align:center;
}
.tt-order-balance div{
    min-width:0;
}
.tt-order-balance small{
    display:block;
    font-size:10px;
    margin-bottom:5px;
}
.tt-order-balance strong{
    display:block;
    font-size:14px;
    font-weight:800;
}
[data-tish-transfer][hidden]{
    display:none!important;
}
[data-tish-transfer]{
    min-height:40px;
}
</style>

@include('restaurant.pos.partials.ask-dialog')

<dialog id="tishTransferModal" dir="rtl">
    <header class="tt-head">
        <div>
            <strong>إضافة دفعة للطلب</strong>
            <small id="ttOrderNumber"></small>
        </div>
        <button type="button" id="ttClose">×</button>
    </header>

    <!-- TISH-CASH-COLLECTION-V33.1 -->

    <div id="ttTenderSwitch"
         style="display:flex;gap:6px;margin:12px 0">

        <button type="button"
                id="ttChooseCash"
                class="tt-tender-choice"
                aria-pressed="false">
            نقدًا
        </button>

        <button type="button"
                id="ttChooseTransfer"
                class="tt-tender-choice"
                aria-pressed="true">
            حوالة مالية
        </button>
        <button type="button" id="ttChooseMixed" class="tt-tender-choice" aria-pressed="false" hidden>نقدي + بنكي</button>

    </div>


    <div class="tt-summary">
        <div>الإجمالي<strong id="ttTotal">—</strong></div>
        <div>المدفوع<strong id="ttPaid">—</strong></div>
        <div>المتبقي للتحصيل<strong id="ttRemaining">—</strong></div>
    </div>

    <p id="ttPending"></p>

    <form id="ttForm">
        <div id="ttMixedChangeBox" class="pos-change-box" hidden>
            <label>النقد المستلم (₪)
                <input id="ttMixedTendered" autocomplete="off" placeholder="0.00" class="rb-control" type="number" min="0.01" max="99999999.99" step="0.01" inputmode="decimal" dir="ltr" disabled>
            </label>
            <label>الفكّة المُرجعة (₪)
                <input id="ttMixedReturned" autocomplete="off" placeholder="0.00" class="rb-control" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" dir="ltr" disabled>
            </label>
            <strong id="ttMixedNet" role="status"></strong>
        </div>
        <label for="ttMethod">طريقة الدفع</label>
        <select id="ttMethod" required></select>

        <label for="ttAccount">حساب الاستلام</label>
        <select id="ttAccount" required></select>

        <label id="ttAmountLabel" for="ttAmount">المبلغ (₪)</label>
        <div class="tt-amount">
            <input id="ttAmount" type="number"
                min="0.01" step="0.01" required>
            <button type="button" id="ttFull">كامل المتبقي</button>
        </div>

        <label for="ttSender">اسم المحوّل <small>اختياري</small></label>
        <input id="ttSender" maxlength="150" autocomplete="off">
        <label for="ttReference">رقم الحوالة <small>اختياري</small></label>
        <input id="ttReference" maxlength="100"
            placeholder="رقم العملية" dir="ltr">

        <label for="ttPhone">موبايل المحوّل <small>اختياري</small></label>
        <input id="ttPhone" type="tel"
            maxlength="50" placeholder="05XXXXXXXX" dir="ltr">

        <label class="tt-confirm">
            <input id="ttConfirmed" type="checkbox" required>
            <span id="ttConfirmText">أؤكد وصول مبلغ الحوالة فعليًا</span>
        </label>

        <p id="ttFeedback" role="status"></p>

        <button id="ttSave" type="submit">
            تسجيل الحوالة
        </button>
    </form>

    <div id="ttCashPanel" hidden>

        <div style="background:#f6f7f9;padding:12px;border-radius:12px;margin:10px 0">
            <strong>الدفع نقدًا</strong>
            <div style="font-size:12px;margin-top:5px">
                تسجيل الدفعة النقدية على الطلب الحالي.
            </div>
        </div>

        <label for="ttCashAmount">
            المبلغ المستلم بالشيكل
        </label>

        <input type="number"
               id="ttCashAmount"
               min="0.01"
               step="0.01"
               inputmode="decimal"
               style="width:100%;padding:12px;box-sizing:border-box;border:1px solid #ddd;border-radius:10px;margin:8px 0">

        <label style="display:flex;gap:8px;align-items:center;margin:12px 0">

            <input type="checkbox"
                   id="ttCashReceived">

            أؤكد استلام المبلغ نقدًا

        </label>

        <button type="button"
                id="ttCashSave"
                disabled
                style="width:100%;border:0;border-radius:10px;background:#861537;color:white;padding:13px;font-weight:700">
            حفظ الدفعة النقدية
        </button>

        <p id="ttCashFeedback"
           role="status"
           aria-live="polite"
           style="font-size:13px;margin:10px 0">
        </p>

    </div>

</dialog>

{{-- TISH-APPEND-V36 --}}

{{-- TISH-APPEND-UI-V36.2 --}}

<dialog id="ta36Dialog" dir="rtl">

    <header class="ta36-header">

        <div class="ta36-heading">
            <div class="ta36-logo">＋</div>

            <div>
                <strong>إضافة صنف للفاتورة</strong>
                <small>تعديل الطلب الحالي</small>
            </div>
        </div>

        <button type="button"
                id="ta36Close"
                aria-label="إغلاق">
            ×
        </button>

    </header>

    <div id="ta36Order" class="ta36-summary"></div>

    <div class="ta36-body">

        <section class="ta36-section">

            <div class="ta36-section-title">
                اختيار الصنف
            </div>

            <select id="ta36Product"
                    aria-label="اختيار الصنف">
            </select>

            <div class="ta36-product-options">

                <div id="ta36VariantBox" hidden>
                    <label for="ta36Variant">الحجم</label>
                    <select id="ta36Variant"></select>
                </div>

                <div>
                    <label for="ta36Qty">الكمية</label>

                    <input type="number"
                           id="ta36Qty"
                           min="0.001"
                           max="10000"
                           step="0.001"
                           inputmode="decimal"
                           value="1">
                </div>

            </div>

        </section>

        <div id="ta36Modifiers"></div>

        <section class="ta36-section">
            <label for="ta36Notes">
                ملاحظات للمطبخ
                <small>اختياري</small>
            </label>

            <textarea id="ta36Notes"
                      maxlength="500"
                      rows="2"
                      placeholder="مثلاً: بدون بصل..."></textarea>
        </section>

    </div>

    <footer class="ta36-footer">

        <p id="ta36Feedback"
           role="status"
           aria-live="polite"></p>

        <div class="ta36-footer-row">

            <div id="ta36Price"
                 class="ta36-price">
            </div>

            <button type="button"
                    id="ta36Save"
                    disabled>
                إضافة الصنف وتحديث الفاتورة
            </button>

        </div>

        <a id="ta36Print"
           data-pos-print
           hidden>
            إعادة طباعة الفاتورة المحدثة
        </a>

    </footer>

</dialog>

<style>

/* TISH-APPEND-UI-V36.2 */

#ta36Dialog {
    --ta-primary:#861537;
    --ta-border:#e9e4e6;
    --ta-muted:#81777b;

    position:fixed!important;
    inset:0!important;
    margin:auto!important;

    width:min(720px,calc(100vw - 28px))!important;
    max-width:calc(100vw - 28px)!important;

    height:auto!important;
    max-height:min(88dvh,820px)!important;

    padding:0!important;
    border:0!important;
    border-radius:20px!important;

    background:#fff!important;
    color:#231f20!important;

    overflow:hidden!important;

    box-shadow:0 25px 80px rgba(0,0,0,.24)!important;
    text-align:right;
}

#ta36Dialog[open] {
    display:flex!important;
    flex-direction:column;
}

#ta36Dialog:not([open]) {
    display:none!important;
}

#ta36Dialog::backdrop {
    background:rgba(20,10,15,.58);
    backdrop-filter:blur(3px);
}

#ta36Dialog * {
    box-sizing:border-box;
}

#ta36Dialog [hidden] {
    display:none!important;
}

#ta36Dialog .ta36-header {
    position:static!important;

    display:flex;
    justify-content:space-between;
    align-items:center;

    padding:16px 20px;

    background:#fff;
    border-bottom:1px solid var(--ta-border);
    flex-shrink:0;
}

#ta36Dialog .ta36-heading {
    display:flex;
    align-items:center;
    gap:12px;
}

#ta36Dialog .ta36-heading strong {
    display:block;
    font-size:18px;
    font-weight:800;
}

#ta36Dialog small {
    color:var(--ta-muted);
    font-size:12px;
}

#ta36Dialog .ta36-logo {
    background:var(--ta-primary);
    color:white;
    width:42px;
    height:42px;

    display:grid;
    place-items:center;

    border-radius:12px;
    font-size:24px;
}

#ta36Close {
    border:0!important;
    border-radius:10px!important;
    background:#f5f2f3!important;
    color:#50464a!important;

    width:36px!important;
    height:36px!important;

    font-size:24px!important;
    cursor:pointer;
}

#ta36Order {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:8px;

    padding:12px 20px;
    margin:0!important;

    background:#fff;
    flex-shrink:0;
    border-bottom:1px solid var(--ta-border);
}

#ta36Order .ta36-number {
    grid-column:1/-1;
    font-size:12px;
    font-weight:700;
    color:var(--ta-muted);
    direction:ltr;
    text-align:right;
}

#ta36Order .ta36-stat {
    padding:10px 12px;
    background:#f8f6f7;
    border-radius:10px;
    min-width:0;
}

#ta36Order .ta36-stat small {
    display:block;
    margin-bottom:4px;
}

#ta36Order .ta36-stat strong {
    display:block;
    font-size:17px;
    direction:ltr;
    text-align:right;
    white-space:nowrap;
}

#ta36Order .ta36-stat.paid strong {
    color:#15803d;
}

#ta36Order .ta36-stat.remaining strong {
    color:var(--ta-primary);
}

#ta36Dialog .ta36-body {
    flex:1 1 auto;
    min-height:0;

    overflow-y:auto;
    overscroll-behavior:contain;

    padding:16px 20px;
    background:#faf9fa;

    scrollbar-width:thin;
    scrollbar-color:#cfc2c7 transparent;
}

#ta36Dialog .ta36-section {
    background:white;
    border:1px solid var(--ta-border);
    border-radius:13px;

    padding:12px;
    margin-bottom:12px;
}

#ta36Dialog .ta36-section-title {
    font-size:14px;
    font-weight:800;
    margin-bottom:8px;
}

#ta36Dialog label {
    display:block;
    font-size:13px;
    font-weight:700;
    margin-bottom:5px;
}

#ta36Dialog select,
#ta36Dialog textarea,
#ta36Dialog input {
    color:#231f20!important;
    background:#fff!important;

    border:1px solid var(--ta-border)!important;
    border-radius:9px!important;

    padding:10px!important;
    width:100%;
    margin:0!important;

    font-size:14px!important;
    min-height:40px;
}

#ta36Dialog select:focus,
#ta36Dialog input:focus,
#ta36Dialog textarea:focus {
    outline:2px solid rgba(134,21,55,.15);
    border-color:var(--ta-primary)!important;
}

#ta36Dialog textarea {
    resize:vertical;
}

#ta36Dialog .ta36-product-options {
    display:flex;
    gap:12px;
    margin-top:12px;
    align-items:end;
}

#ta36VariantBox {
    flex:1;
    min-width:0;
}

#ta36Dialog fieldset {
    background:white;
    padding:10px 12px 12px;

    border:1px solid var(--ta-border);
    border-radius:13px;
    margin:0 0 14px!important;
    min-width:0;
}

#ta36Dialog legend {
    font-size:13px;
    font-weight:800;
    color:var(--ta-primary);
    padding:0 7px;
}

#ta36Dialog .ta36-mod {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;

    padding:9px 10px;
    margin:5px 0;

    border:1px solid transparent;
    background:#f8f6f7;
    border-radius:10px;
}

#ta36Dialog .ta36-mod.is-selected {
    border-color:#861537;
    background:#fff3f6;
}

#ta36Dialog .ta36-mod-info {
    flex:1;
    min-width:0;
}

#ta36Dialog .ta36-mod-name {
    display:block;
    font-size:13px;
    font-weight:700;
}

#ta36Dialog .ta36-mod-price {
    color:var(--ta-primary);
    font-size:12px;
    display:block;
    margin-top:3px;
}

#ta36Dialog .ta36-stepper {
    display:flex;
    align-items:center;
    gap:4px;
    direction:ltr;
    flex-shrink:0;
}

#ta36Dialog .ta36-stepper input {
    width:52px!important;
    height:34px!important;
    min-height:34px!important;
    padding:3px!important;

    text-align:center!important;
    font-weight:800;

    appearance:textfield;
    -moz-appearance:textfield;
}

#ta36Dialog .ta36-stepper input::-webkit-inner-spin-button,
#ta36Dialog .ta36-stepper input::-webkit-outer-spin-button {
    -webkit-appearance:none;
    margin:0;
}

#ta36Dialog .ta36-step-btn {
    width:34px;
    height:34px;
    padding:0;

    display:grid;
    place-items:center;

    border:1px solid #e5d8dd;
    border-radius:8px;

    background:white;
    color:var(--ta-primary);

    font-size:20px;
    font-weight:700;

    cursor:pointer;
    transition:background .15s,color .15s;
}

#ta36Dialog .ta36-step-btn:hover {
    background:var(--ta-primary);
    color:white;
}

#ta36Dialog .ta36-stepper:has(input:disabled)
.ta36-step-btn {
    opacity:.45;
    pointer-events:none;
}

#ta36Dialog .ta36-footer {
    position:static!important;

    padding:12px 20px 16px;
    background:white;

    border-top:1px solid var(--ta-border);
    box-shadow:0 -5px 18px rgba(0,0,0,.04);

    flex-shrink:0;
}

#ta36Dialog .ta36-footer-row {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
}

#ta36Price {
    margin:0!important;
    padding:0!important;
    background:transparent!important;
}

#ta36Price small {
    display:block;
}

#ta36Price strong {
    display:block;
    color:var(--ta-primary);
    font-size:25px;
    font-weight:850;
    margin-top:3px;
}

#ta36Save {
    flex:1;
    max-width:330px;

    min-height:48px;
    padding:12px;

    background:var(--ta-primary)!important;
    color:white!important;
    border:0!important;
    border-radius:10px!important;

    font-size:14px;
    font-weight:800;
    cursor:pointer;
}

#ta36Save:disabled {
    opacity:.5;
    cursor:not-allowed;
}

#ta36Feedback {
    font-size:12px;
    line-height:1.6;
    margin:0 0 8px;
}

#ta36Feedback:empty {
    display:none;
}

#ta36Print {
    display:block;
    text-align:center;
    color:var(--ta-primary);
    font-weight:700;
    padding:10px;
    margin-top:8px;
}

@media(max-width:480px) {

    #ta36Dialog {
        width:calc(100vw - 14px)!important;
        max-height:94dvh!important;
        border-radius:15px!important;
    }

    #ta36Dialog .ta36-header,
    #ta36Dialog .ta36-body,
    #ta36Dialog .ta36-footer,
    #ta36Order {
        padding-left:12px;
        padding-right:12px;
    }

    #ta36Order .ta36-stat {
        padding:8px;
    }

    #ta36Order .ta36-stat strong {
        font-size:14px;
    }

    #ta36Dialog .ta36-heading strong {
        font-size:16px;
    }

    #ta36Dialog .ta36-footer-row {
        gap:8px;
    }

    #ta36Price strong {
        font-size:20px;
    }

    #ta36Save {
        font-size:12px;
    }
}

</style>

<script src="{{ asset('assets/js/tish-pos-append-v127.js') }}?v=110" defer></script>



<style>
#tishTransferModal .tt-tender-choice[hidden], .pos-change-box[hidden],
.rb-pos #rbMixedShortcut[hidden], #ttFull[hidden]{display:none!important}
.pos-change-box{
    display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;
    background:#f9f1f4;border:1px solid #ead1d9;padding:10px;border-radius:12px;
}
.pos-change-box input{width:100%;min-width:0;box-sizing:border-box;margin-top:4px}
.pos-change-box strong{grid-column:1/-1;font-size:14px;color:#167044}
.pos-change-box strong[data-error]{color:#a51f17}
#rbMixedShortcut{margin-inline-start:5px}
.rb-pos #rbMixedShortcut[aria-pressed="true"]{background:#861537;color:white}
#ttForm .tt-amount input{min-width:0}
#tishTransferModal[data-tish-cash-mode="mixed"]{padding:14px;box-sizing:border-box}
#tishTransferModal[data-tish-cash-mode="mixed"] .tt-head{margin-bottom:6px}
#tishTransferModal[data-tish-cash-mode="mixed"] .tt-summary div{padding:6px 2px}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttPending:empty{margin:8px 0}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttForm{
    grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 9px;
    grid-template-areas:"cash cash" "methodLabel accountLabel" "method account"
        "refLabel phoneLabel" "ref phone" "confirm confirm" "feedback feedback" "save save";
}
#ttMixedChangeBox{grid-area:cash}
.pos-change-box strong:not([data-error]){background:#e6f7ec;border-radius:9px;padding:9px;text-align:center;font-size:17px}
#tishTransferModal[data-tish-cash-mode="mixed"] .tt-confirm,
#rbSplitTenderPanel.rb-change-active .rb-split-confirm,
#rbSplitTenderPanel.rb-change-active legend,
#rbSplitTenderPanel.rb-change-active.single-cash .rb-split-part:first-child,
#rbCheckoutModal.fast-payment #rbSplitTenderOption,
#rbCheckoutModal.fast-payment #rbCheckoutHint{display:none!important}
#rbSplitTenderPanel.rb-change-active.single-cash .rb-split-part:last-child{grid-column:1/-1}
#rbCheckoutModal.fast-payment #rbSplitTenderPanel{order:-2}
#rbCheckoutModal.fast-payment #rbCheckoutContinueBtn{background:#92153a;white-space:normal;line-height:1.45}
#rbSplitTenderPanel:not(.rb-change-active) .rb-mixed-method,
#rbCheckoutModal.fast-payment .rb-standard-method,
#rbCheckoutModal.fast-payment #rbCheckoutPayHead,
#rbCheckoutModal.fast-payment .rb-field:has(> #rbPaymentArrangement),
#rbCheckoutModal.fast-payment .rb-modal-total{display:none!important}
#rbCheckoutModal.fast-payment .rb-modal-dialog{max-height:calc(100dvh - 24px);height:auto}
#rbPosRoot #rbCheckoutModal.fast-payment .rb-modal-head{padding:8px 16px;min-height:0}
#rbCheckoutModal.fast-payment .rb-modal-head>div{display:flex;align-items:center;flex-wrap:wrap;gap:6px;flex:1}
#rbCheckoutModal.fast-payment #rbCheckoutTitle{margin:0;margin-inline-end:auto;font-size:17px}
#rbCheckoutModal.fast-payment :is(#rbQuickCashBtn,#rbMixedShortcut){margin:0;min-height:42px;padding:6px 12px}
#rbCheckoutModal.fast-payment .rb-checkout-overview{padding:8px 16px;align-items:center}
#rbCheckoutModal.fast-payment .rb-checkout-overview>span{flex-direction:row;align-items:center;gap:6px;flex-wrap:wrap}
#rbPosRoot #rbCheckoutModal.fast-payment .rb-modal-body{min-height:0;max-height:none;overflow-y:auto;padding:12px 16px;overscroll-behavior:contain}
#rbCheckoutModal.fast-payment #rbSplitTenderPanel,
#rbCheckoutModal.fast-payment .rb-split-part{padding:0;margin:0;border:0;background:none;box-shadow:none}
#rbCheckoutModal.fast-payment #rbMixedChangeBox{background:var(--rb-soft-2,#faf6f7);border-color:var(--rb-border);padding:10px 12px}
#rbCheckoutModal.fast-payment #rbMixedChangeBox label{min-width:0;font-size:14px;font-weight:750}
#rbCheckoutModal.fast-payment #rbMixedChangeBox input{appearance:textfield;font-size:20px;text-align:center;font-weight:800}
#rbCheckoutModal.fast-payment #rbMixedChangeBox input::-webkit-inner-spin-button{appearance:none}
#rbCheckoutModal.fast-payment #rbMixedNet{padding:7px;text-align:center;line-height:1.5;font-size:15px;text-wrap:balance}
#rbCheckoutModal.fast-payment #rbMixedNet:not([data-error]){color:#11663d}
#rbCheckoutModal.fast-payment .rb-split-part{gap:6px}
#rbCheckoutModal.fast-payment .rb-split-part label{font-size:14px}
#rbCheckoutModal.fast-payment .rb-pc391-grid{grid-template-columns:repeat(auto-fit,minmax(min(145px,100%),1fr));gap:7px}
#rbCheckoutModal.fast-payment .rb-pc391-card{flex-direction:row;min-height:46px;padding:8px 16px;font-size:14px;overflow-wrap:anywhere}
#rbCheckoutModal.fast-payment [data-split-sender]{margin-top:4px;width:100%}
#rbPosRoot #rbCheckoutModal.fast-payment .rb-modal-foot{display:flex;padding:9px 16px;gap:8px;flex-wrap:nowrap}
#rbCheckoutModal.fast-payment .rb-modal-foot [data-close-checkout]{flex:0 0 auto;width:auto}
@media(max-width:600px){
    #rbCheckoutModal.fast-payment #rbCheckoutTitle{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
    #rbPosRoot #rbCheckoutModal.fast-payment :is(.rb-modal-head,.rb-modal-body,.rb-modal-foot,.rb-checkout-overview){padding:8px}
    #rbCheckoutModal.fast-payment :is(#rbQuickCashBtn,#rbMixedShortcut){font-size:12px;padding:5px 7px}
    #rbCheckoutModal.fast-payment .rb-checkout-overview>span{flex-direction:column;gap:0}
    #rbCheckoutModal.fast-payment .rb-pc391-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    #rbCheckoutModal.fast-payment .rb-pc391-card{padding:6px 10px;font-size:13px}
    #rbCheckoutModal.fast-payment #rbMixedChangeBox label{font-size:12px}
    #rbCheckoutModal.fast-payment #rbMixedNet{font-size:14px;padding:7px 3px}
}

#ttForm label[for="ttMethod"]{grid-area:methodLabel}
#ttMethod{grid-area:method}
#ttForm label[for="ttAccount"]{grid-area:accountLabel}
#ttAccount{grid-area:account}
#ttForm label[for="ttSender"]{grid-area:refLabel}
#ttSender{grid-area:ref}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttReference,
#tishTransferModal[data-tish-cash-mode="mixed"] label[for="ttReference"],
#rbCheckoutModal label:has([data-split-sender]:disabled),
#rbCheckoutModal label:has(#rbTransferSender:disabled){display:none!important}
#ttForm label[for="ttPhone"]{grid-area:phoneLabel}
#ttPhone{grid-area:phone}
#ttForm .tt-confirm{grid-area:confirm}
#ttFeedback{grid-area:feedback}
#ttSave{grid-area:save}
#tishTransferModal:not([data-tish-cash-mode="mixed"]) #ttForm > *{grid-area:auto}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttForm > *{min-width:0}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttAmountLabel,
#tishTransferModal[data-tish-cash-mode="mixed"] .tt-amount{display:none}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttSave{background:#861537;cursor:pointer}
#tishTransferModal[data-tish-cash-mode="mixed"] #ttForm input:disabled{opacity:.8}
#tishTransferModal .tt-tender-choice {
    flex:1;min-width:0;padding:5px;
    min-height:46px;
    background:#f5f5f5;
    border:1px solid #dedede;
    border-radius:12px;
    font-weight:700;
    cursor:pointer;
}

#tishTransferModal .tt-tender-choice[aria-pressed="true"] {
    background:#861537;
    color:white;
    border-color:#861537;
}

#ttCashPanel[hidden] {
    display:none!important;
}

#tishTransferModal[data-tish-cash-mode="cash"]
    > :not(header):not(.tt-summary):not(#ttTenderSwitch):not(#ttCashPanel) {
    display:none!important;
}

#ttCashSave:disabled {
    opacity:.5;
    cursor:not-allowed;
}
</style>

<script>
// Convert each input separately to minor units before subtracting change.
window.tishChangeSplit = function (prefix, dueCents) {
    const field = key => document.getElementById(prefix + key);
    const read = input => {
        if (!/^\d+(?:\.\d{1,2})?$/.test(input.value) || !input.checkValidity()) return null;
        const cents = Math.round(Number(input.value) * 100);
        return Number.isSafeInteger(cents) ? cents : null;
    };
    const received = read(field('Tendered'));
    const change = field('Returned');
    // Empty change means zero. Browsers also expose an empty value for invalid number input.
    const returned = change.value === '' && change.checkValidity() ? 0 : read(change);
    const net = received - returned;
    const bank = dueCents - net;
    const message = field('Net');
    let error = '';
    if (received === null || returned === null) error = 'أدخل النقد المستلم والفكّة إن وجدت.';
    else if (net > dueCents && prefix === 'rbMixed') {
        error = 'أدخل الفكّة التي أرجعتها لحساب الحوالة. للدفع نقدًا فقط، الفكّة ' + ((received-dueCents)/100).toFixed(2) + ' ₪.';
    } else if (net > dueCents) error = 'الفكّة للدفع النقدي ' + ((received-dueCents)/100).toFixed(2) + ' ₪. أدخل ما أرجعته فعليًا أو اختر نقدي.';
    else if (net <= 0) error = 'الفكّة يجب أن تكون أقل من المستلم.';
    else if (!Number.isSafeInteger(bank) || bank === 0) error = 'النقد يغطي المبلغ كاملًا. اختر الدفع النقدي.';
    message.toggleAttribute('data-error', Boolean(error));
    message.textContent = error || (returned ? 'صافي النقد ' + (net/100).toFixed(2) + ' ₪  ·  ' : '')
        + 'المطلوب حوالة ' + (bank/100).toFixed(2) + ' ₪';
    return error ? null : {net, bank, received, returned};
};
</script>

<!-- TISH-POS-COLLECTION-IDEMPOTENCY-V72 -->
<script>
window.tishCollectionV72 = (() => {

    // TISH-COLLECTION-ACTOR-SCOPE-V31
    const actorId = Number(@json((int) auth()->id()));
    const prefix = 'tish-pos-collection-v72:';

    if (!Number.isSafeInteger(actorId) || actorId <= 0) {
        throw new Error('تعذر تحديد مستخدم التحصيل.');
    }

    function storageKey(endpoint, location) {

        const url = new URL(
            endpoint,
            window.location.href
        );

        if (url.origin !== window.location.origin) {
            throw new Error('مسار التحصيل غير صالح.');
        }

        return prefix
            + url.pathname
            + ':'
            + Number(location)
            + ':actor:' + actorId;
    }

    function read(key) {

        const raw = sessionStorage.getItem(key);

        return raw ? JSON.parse(raw) : null;
    }

    function clear(key, token) {

        const attempt = read(key);

        if (attempt?.request_token === token) {
            sessionStorage.removeItem(key);
        }
    }

    async function submit(endpoint, options) {

        const proposed = JSON.parse(options.body);

        const key = storageKey(
            endpoint,
            proposed.location_id
        );

        let attempt = read(key);

        // TISH-LEGACY-COLLECTION-SAFETY-V34
        const legacyKey = key.replace(/:actor:[0-9]+$/, '');

        if (legacyKey !== key && sessionStorage.getItem(legacyKey)) {
            throw new Error(
                'توجد محاولة تحصيل قديمة غير محسومة. '
                + 'يجب التحقق من الدفعة السابقة قبل تسجيل دفعة جديدة.'
            );
        }

        const recovering = Boolean(attempt);

        if (attempt) {

            if (
                Number(attempt.location_id)
                    !== Number(proposed.location_id)
            ) {
                throw new Error(
                    'بيانات محاولة التحصيل السابقة غير صالحة.'
                );
            }

            if (!await window.tishPosAsk(
                'توجد محاولة تحصيل سابقة غير محسومة. '
                + 'المبلغ السابق: '
                + Number(attempt.amount ?? attempt.expected_remaining).toFixed(2)
                + (attempt.cash_method_id ? ' ₪ (نقدي + بنكي، الحوالة ' + Number(attempt.transfer_amount).toFixed(2) + ' ₪)' : ' ₪')
                + ' — هل تريد استعادة المحاولة السابقة؟'
            )) {
                throw new Error(
                    'يجب تسوية محاولة التحصيل السابقة أولاً.'
                );
            }

        } else {

            if (!window.crypto?.randomUUID) {
                throw new Error(
                    'يتطلب التحصيل الآمن اتصال HTTPS.'
                );
            }

            attempt = {
                ...proposed,
                request_token: window.crypto.randomUUID()
            };

            sessionStorage.setItem(
                key,
                JSON.stringify(attempt)
            );
        }

        // TISH-COLLECTION-JSON-CONTRACT-V30
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');

        const response = await fetch(endpoint, {
            ...options,
            headers,
            credentials: 'same-origin',
            redirect: 'error',
            body: JSON.stringify(attempt)
        });

        let data;

        try {
            data = await response.clone().json();
        } catch (_) {
            return response;
        }

        if (
            response.ok
            && data.ok === true
            && Number(data.payment_id) > 0
            && data.balance
        ) {

            clear(key, attempt.request_token);

        } else if (
            response.status === 422
            && data.errors
            // Under the order lock the server looks for this token before it
            // checks the amount. An amount error therefore proves that the
            // earlier attempt was never recorded, and the cashier may retry.
            && (!recovering || (data.errors.amount && !data.errors.request_token))
        ) {

            clear(key, attempt.request_token);
        }

        return response;
    }

    function pending(endpoint, location) {
        const attempt = read(storageKey(endpoint, location));

        if (!attempt) return null;

        return {
            amount: Number(attempt.amount ?? attempt.expected_remaining),
            request_token: attempt.request_token
        };
    }

    async function recover(endpoint, location, csrf) {
        const key = storageKey(endpoint, location);
        const attempt = read(key);

        if (!attempt) return null;

        if (!csrf) {
            throw new Error('تعذر التحقق من جلسة التحصيل.');
        }

        return submit(endpoint, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(attempt)
        });
    }

    return {submit, pending, recover};

})();

</script>
<script>

(function () {

    // TISH-CASH-COLLECTION-V33.1

    const modal=document.getElementById('tishTransferModal');

    if(!modal) return;

    const el=id=>document.getElementById(id);

    const cashBtn=el('ttChooseCash');
    const transferBtn=el('ttChooseTransfer');
    const panel=el('ttCashPanel');
    const amount=el('ttCashAmount');
    const received=el('ttCashReceived');
    const save=el('ttCashSave');
    const feedback=el('ttCashFeedback');

    let trigger=null;
    let state=null;
    let busy=false;
    let completed=false;
    let generation=0;

    function money(value) {
        return '₪'+Number(value||0).toFixed(2);
    }

    function message(text,error=false) {
        feedback.textContent=text;
        feedback.style.color=error?'#b91c1c':'#168044';
    }

    function validate() {

        // TISH-CASH-AMOUNT-LOCK-V1
        // The loaded balance fills the amount, so nothing may be typed or
        // confirmed before it arrives: it would be replaced silently.
        const locked=busy || completed || !state;

        amount.disabled=locked;
        received.disabled=locked;

        const value=Number(amount.value);

        save.disabled=
            busy || completed ||
            !state ||
            !received.checked ||
            !Number.isFinite(value) ||
            !amount.checkValidity() ||
            value<=0 ||
            Math.round(value*100)>
                Math.round(Number(state.balance.remaining)*100);
    }

    function setMode(mode) {

        modal.dataset.tishCashMode=mode;

        cashBtn.setAttribute(
            'aria-pressed',String(mode==='cash')
        );

        transferBtn.setAttribute(
            'aria-pressed',String(mode==='transfer')
        );

        el('ttChooseMixed').setAttribute('aria-pressed', String(mode==='mixed'));
        panel.hidden=mode!=='cash';
    }

    function reset() {

        generation++;

        state=null;
        completed=false;
        received.checked=false;
        amount.value='';
        message('');

        transferBtn.disabled=false;
        el('ttChooseMixed').disabled=false;

        setMode('transfer');
        validate();
    }

    function endpoint(button) {

        const url=new URL(
            button.dataset.tishTransfer,
            window.location.href
        );

        if(url.origin!==window.location.origin){
            throw new Error('مسار دفع غير صالح.');
        }

        if(button.dataset.location){
            url.searchParams.set(
                'location_id',button.dataset.location
            );
        }

        return url;
    }

    document.addEventListener('click',event=>{

        const button=event.target.closest(
            '[data-tish-transfer]'
        );

        if(!button || busy) return;

        trigger=button;

        reset();

    },true);

    transferBtn.addEventListener('click',()=>{

        if(busy || completed) return;

        generation++;
        setMode('transfer');

    });

    el('ttChooseMixed').addEventListener('click',()=>{
        if (busy || completed) return;
        generation++;
        setMode('mixed');
    });

    cashBtn.addEventListener('click',async()=>{

        if(!trigger || busy || completed) return;

        const current=++generation;

        setMode('cash');

        state=null;

        received.checked=false;
        amount.value='';

        validate();

        message('جاري تحميل المبلغ المتبقي...');

        try {

            const response=await fetch(
                endpoint(trigger),
                {
                    credentials:'same-origin',
                    headers:{'Accept':'application/json'},
                    cache:'no-store'
                }
            );

            if(current!==generation) return;

            if(!response.ok){
                throw new Error('تعذر تحميل بيانات الدفع.');
            }

            const data=await response.json();

            if(current!==generation) return;

            if(!data.cash_method ||
                data.cash_method.type!=='cash'){
                throw new Error(
                    'طريقة الدفع النقدي غير مفعلة لهذا الفرع.'
                );
            }

            state=data;

            amount.max=Number(data.balance.remaining).toFixed(2);
            amount.value=amount.max;

            el('ttTotal').textContent=money(data.balance.total);
            el('ttPaid').textContent=money(data.balance.paid);
            el('ttRemaining').textContent=money(data.balance.remaining);

            message(
                Number(data.balance.remaining)>0
                    ? 'المتبقي: '+money(data.balance.remaining)
                    : 'لا يوجد مبلغ متبقٍ للتحصيل.'
            );

            validate();

        }catch(error){

            if(current===generation){
                message(error.message,true);
            }
        }
    });

    amount.addEventListener('input',validate);
    received.addEventListener('change',validate);

    save.addEventListener('click',async()=>{

        validate();

        if(save.disabled || !trigger) return;

        const currentTrigger=trigger;
        const currentState=state;

        const csrf=
            document.querySelector('meta[name="csrf-token"]')?.content ||
            document.querySelector('input[name="_token"]')?.value;

        if(!csrf){
            message('تعذر قراءة جلسة الحماية. حدّث الصفحة.',true);
            return;
        }

        busy=true;

        cashBtn.disabled=true;
        transferBtn.disabled=true;
        el('ttChooseMixed').disabled=true;

        validate();

        message('جاري تسجيل الدفعة...');

        try {

            const recovering = window.tishCollectionV72.pending(endpoint(currentTrigger), currentTrigger.dataset.location);
            const response=await window.tishCollectionV72.submit(
                endpoint(currentTrigger),
                {
                    method:'POST',
                    credentials:'same-origin',
                    headers:{
                        'Accept':'application/json',
                        'Content-Type':'application/json',
                        'X-CSRF-TOKEN':csrf
                    },
                    body:JSON.stringify({

                        location_id:Number(
                            currentTrigger.dataset.location
                        ),

                        payment_method_id:Number(
                            currentState.cash_method.id
                        ),

                        amount:Number(amount.value),

                        expected_remaining:Number(
                            currentState.balance.remaining
                        ),

                        payment_received_confirmed:true

                    })
                }
            );

            const data=await response.json();

            if(!response.ok || !data.ok){

                throw new Error(
                    Object.values(data.errors||{}).flat()[0] ||
                    data.message ||
                    'تعذر تسجيل الدفعة.'
                );
            }

            completed=true;
            // Told once this window is free again.
            setTimeout(() => window.dispatchEvent(new CustomEvent('tish:order-collected', {detail: {
                trigger: currentTrigger,
                settled: data.status !== 'pending_verification' && Number(data.balance.remaining) <= 0
            }})));

            el('ttTotal').textContent=money(data.balance.total);
            el('ttPaid').textContent=money(data.balance.paid);
            el('ttRemaining').textContent=money(data.balance.remaining);

            if(Number(data.balance.remaining)<=0){

                currentTrigger.hidden=true;

            }else{

                currentTrigger.textContent=
                    '+ إضافة دفعة — '+money(data.balance.remaining);
            }

            message(
                data.status==='pending_verification'
                    ? 'تم التسجيل وبانتظار التحقق المالي.'
                    : (recovering ? 'تم استرجاع الدفعة السابقة بنجاح. المتبقي ' : 'تم تسجيل الدفعة النقدية بنجاح. المتبقي: ')+
                      money(data.balance.remaining)
            );

            received.checked=false;

        }catch(error){

            // Reload the balance before another submission,
            // particularly after an uncertain network response.

            state=null;

            message(
                error.message+
                ' أعد اختيار نقدًا لتحديث الرصيد قبل المحاولة.',
                true
            );

        }finally{

            busy=false;

            cashBtn.disabled=completed;
            transferBtn.disabled=completed;
            el('ttChooseMixed').disabled=completed;

            validate();
        }
    });

    modal.addEventListener('cancel',event=>{

        if(busy) event.preventDefault();

    });

    el('ttClose')?.addEventListener('click',event=>{

        if(busy){
            event.preventDefault();
            event.stopImmediatePropagation();
        }

    },true);

    modal.addEventListener('close',()=>{

        if(!busy){
            cashBtn.disabled=false;
            reset();
        }

    });

})();

</script>

<style>
#tishTransferModal{
    width:min(460px,calc(100vw - 24px));
    max-height:90dvh;
    overflow:auto;
    border:1px solid #ddd;
    border-radius:20px;
    background:#fff;
    color:#252525;
    padding:20px;
    box-shadow:0 24px 80px #0004;
}
#tishTransferModal::backdrop{background:#15151599}
#tishTransferModal .tt-head{
    display:flex;align-items:center;
    justify-content:space-between;
    margin-bottom:18px;
}
#tishTransferModal .tt-head strong{font-size:19px}
#ttOrderNumber{display:block;color:#888;margin-top:4px}
#ttClose{
    border:0;background:#f3f3f3;
    width:34px;height:34px;border-radius:50%;
    font-size:22px;cursor:pointer;
}
.tt-summary{
    display:grid;grid-template-columns:repeat(3,1fr);
    gap:7px;text-align:center;
}
.tt-summary div{
    padding:12px 3px;background:#f7f6f3;
    border-radius:12px;font-size:11px;
}
.tt-summary strong{
    display:block;font-size:19px;margin-top:7px;
}
#ttPaid{color:#168044}
#ttRemaining{color:#ad211a}
#ttForm{display:grid;gap:8px}
#ttForm label{font-weight:700;font-size:13px}
#ttForm label small{
    font-size:11px;color:#888;font-weight:400;
}
#ttForm input:not([type=checkbox]),#ttForm select{
    width:100%;min-height:42px;box-sizing:border-box;
    border:1px solid #ddd;border-radius:9px;
    background:#fff;padding:10px;color:#222;
}
.tt-amount{display:flex;gap:7px}
#ttFull{
    white-space:nowrap;border:0;background:#f1ede7;
    border-radius:9px;padding:8px;cursor:pointer;
}
.tt-confirm{
    display:flex;align-items:center;gap:8px;
    background:#f6f6f6;padding:12px;border-radius:9px;
    margin-top:6px;
}
#ttSave{
    background:#a51f17;color:white;
    border:0;border-radius:10px;
    padding:13px;font-weight:800;cursor:pointer;
}
#ttSave:disabled{opacity:.5;cursor:wait}
#ttFeedback{font-size:12px;color:#a51f17;margin:0}
#ttPending{font-size:12px;color:#986411}
[data-tish-transfer-summary]{
    font-size:12px;padding:5px;
}
</style>

<script>
(function(){

    const modal = document.getElementById('tishTransferModal');
    const $ = id => document.getElementById(id);
    const form = $('ttForm');
    const mixedButton = $('ttChooseMixed');
    const changeInputs = [$('ttMixedTendered'), $('ttMixedReturned')];
    let mixed = false, cashMethodId = null;

    function updateMixed() {
        if (!mixed || !balance || balance.remaining<=0) return null;
        const parts = window.tishChangeSplit('ttMixed', Math.round(balance.remaining * 100));
        $('ttAmount').value = parts ? (parts.bank/100).toFixed(2) : '';
        $('ttSave').disabled = busy || !parts || !$('ttMethod').value || !$('ttAccount').value;
        $('ttSave').textContent = parts ? 'أؤكد وصول ' + money(parts.bank/100) + ' وأسجّل الدفعتين' : 'تأكيد استلام الدفعتين';
        return parts;
    }

    function chooseMixed(enabled) {
        mixed = enabled;
        $('ttMixedChangeBox').hidden = !mixed;
        changeInputs.forEach(input => {
            input.disabled = !mixed;
            input.value = '';
        });
        $('ttFull').hidden = mixed;
        $('ttAmount').readOnly = mixed;
        $('ttReference').disabled = mixed;
        $('ttConfirmed').checked = false;
        $('ttConfirmed').required = !mixed;
        $('ttConfirmText').textContent = mixed ? 'أؤكد استلام صافي النقد ووصول الحوالة فعليًا' : 'أؤكد وصول مبلغ الحوالة فعليًا';
        $('ttSave').textContent = mixed ? 'تسجيل الدفعتين' : 'تسجيل الحوالة';
        if (!balance) return;
        $('ttFeedback').textContent = '';
        renderBalance(balance);
        if (mixed) {
            updateMixed();
        }
    }

    mixedButton.addEventListener('click', () => {
        if (!busy && !mixed && cashMethodId && !mixedButton.disabled) chooseMixed(true);
    });
    for (const id of ['ttChooseTransfer', 'ttChooseCash']) {
        $(id).addEventListener('click', () => {
            if (!busy && mixed && !$(id).disabled) chooseMixed(false);
        });
    }
    for (const input of [...changeInputs, $('ttAccount'), $('ttMethod'), $('ttSender'), $('ttReference'), $('ttPhone')]) {
        input.addEventListener('input', () => {
            $('ttConfirmed').checked = false;
            if (!mixed) return;
            updateMixed();
        });
    }
    // A reference typed with a scanner may end in Enter. Require a deliberate button press.
    form.addEventListener('keydown', event => {
        if (mixed && event.key === 'Enter' && event.target.tagName === 'INPUT') event.preventDefault();
    });

    let endpoint,location,trigger,current;
    let accounts = [],balance = null;
    let busy = false;

    const money = n => Number(n || 0).toFixed(2)+' ₪';

    function renderBalance(b){
        balance=b;
        $('ttTotal').textContent=money(b.total);
        $('ttPaid').textContent=money(b.paid);
        $('ttRemaining').textContent=money(b.remaining);
        $('ttPending').textContent=b.pending>0
            ? 'دفعات بانتظار التحقق: '+money(b.pending)
            : '';
        $('ttAmount').max=b.remaining;
        $('ttAmount').value=Number(b.remaining).toFixed(2);
        $('ttAmount').disabled=false;
        $('ttConfirmed').disabled=false;
        $('ttSave').disabled=b.remaining<=0;
    }

    function syncAccounts(){
        const list=accounts.filter(a=>
            String(a.payment_method_id)===$('ttMethod').value
        );

        $('ttAccount').replaceChildren(
            new Option('اختر حساب الاستلام','')
        );

        list.forEach(a=>{
            $('ttAccount').add(
                new Option(a.name,a.id)
            );
        });

        if(list.length===1){
            $('ttAccount').value=String(list[0].id);
        }
    }

    async function request(url,options={}){
        const response=await fetch(url,{
            credentials:'same-origin',
            ...options,
            headers:{
                'Accept':'application/json',
                ...(options.headers||{})
            }
        });

        const data=await response.json();

        if(!response.ok){
            throw new Error(
                Object.values(data.errors||{}).flat()[0]
                || data.message || 'تعذر تنفيذ العملية'
            );
        }

        return data;
    }

    document.addEventListener('click',async event=>{
        const btn=event.target.closest('[data-tish-transfer]');
        if(!btn || busy)return;

        event.preventDefault();

        const attempt={};
        current=attempt;
        trigger=btn;
        endpoint=btn.dataset.tishTransfer;
        location=btn.dataset.location;

        form.reset();
        balance=null;
        mixedButton.hidden=true;
        cashMethodId=null;
        chooseMixed(false);
        // Locked until renderBalance(): it replaces the amount.
        $('ttAmount').disabled=true;
        $('ttConfirmed').disabled=true;
        $('ttSave').disabled=true;
        $('ttFeedback').textContent='جارٍ تحميل بيانات الطلب...';

        ['ttTotal','ttPaid','ttRemaining'].forEach(
            id=>$(id).textContent='—'
        );

        $('ttPending').textContent='';
        $('ttOrderNumber').textContent='';
        $('ttMethod').replaceChildren();
        $('ttAccount').replaceChildren();

        if(!modal.open)modal.showModal();

        try{
            const data=await request(
                endpoint+'?location_id='+encodeURIComponent(location)
            );

            if(current!==attempt || !modal.open)return;

            $('ttOrderNumber').textContent=data.number;
            accounts=data.accounts;
            cashMethodId=data.cash_method?.id;
            mixedButton.hidden=!(data.can_split && cashMethodId && data.balance.remaining>0 && accounts.length);

            $('ttMethod').add(new Option('اختر الطريقة',''));

            data.methods.forEach(m=>
                $('ttMethod').add(new Option(m.name,m.id))
            );

            if(data.methods.length===1){
                $('ttMethod').value=String(data.methods[0].id);
            }

            syncAccounts();
            renderBalance(data.balance);
            $('ttFeedback').textContent='';

        }catch(error){
            $('ttFeedback').textContent=error.message;
        }
    });

    $('ttMethod').addEventListener('change',syncAccounts);

    $('ttFull').addEventListener('click',()=>{
        if(balance && !mixed)$('ttAmount').value=
            Number(balance.remaining).toFixed(2);
    });

    $('ttClose').addEventListener('click',()=>{
        if(!busy){
            current=null;
            modal.close();
        }
    });

    modal.addEventListener('cancel',event=>{
        if(busy)event.preventDefault();
        else current=null;
    });

    form.addEventListener('submit',async event=>{
        event.preventDefault();

        if(busy || !balance || modal.dataset.tishCashMode==='cash')return;

        const displayedAmount = $('ttAmount').value;
        const parts=updateMixed();
        if(mixed && (displayedAmount !== $('ttAmount').value || !parts || !cashMethodId || $('ttSave').disabled || event.submitter !== $('ttSave')))return;
        const amount=Number($('ttAmount').value);

        if(amount<=0 || amount>balance.remaining){
            $('ttFeedback').textContent=
                'المبلغ يتجاوز المتبقي القابل للتحصيل.';
            return;
        }

        busy=true;
        const controls = Array.from(form.elements).filter(field => !field.disabled);
        for (const field of controls) field.disabled=true;
        for (const id of ['ttChooseCash','ttChooseTransfer','ttChooseMixed']) $(id).disabled=true;
        $('ttSave').disabled=true;
        $('ttSave').textContent='جارٍ التسجيل...';
        $('ttFeedback').textContent='';

        try{
            const csrf=document.querySelector(
                'meta[name="csrf-token"]'
            )?.content || document.querySelector(
                'input[name="_token"]'
            )?.value;

            const recovering = window.tishCollectionV72.pending(endpoint, location);
            const collectionResponse=
                await window.tishCollectionV72.submit(endpoint,{
                method:'POST',
                headers:{
                    'Content-Type':'application/json',
                    'X-CSRF-TOKEN':csrf
                },
                body:JSON.stringify({
                    location_id:Number(location),
                    payment_method_id:$('ttMethod').value,
                    location_payment_account_id:$('ttAccount').value,
                    ...(mixed ? {
                        cash_method_id:cashMethodId,
                        cash_received:parts.received/100,
                        change_returned:parts.returned/100,
                        transfer_amount:parts.bank/100
                    } : {amount}),
                    expected_remaining:balance.remaining,
                    sender_name:$('ttSender').value.trim() || null,
                    reference_number:mixed ? null : $('ttReference').value || null,
                    sender_phone:$('ttPhone').value || null,
                    payment_received_confirmed:mixed || $('ttConfirmed').checked
                })
            });

            const data = await collectionResponse.json();

            if (!collectionResponse.ok || data.ok !== true) {
                throw new Error(
                    Object.values(data.errors || {}).flat()[0]
                    || data.message
                    || 'تعذر تسجيل الدفعة.'
                );
            }

            renderBalance(data.balance);
            setTimeout(() => window.dispatchEvent(new CustomEvent('tish:order-collected', {detail: {
                trigger: trigger,
                settled: data.status !== 'pending_verification' && Number(data.balance.remaining) <= 0
            }})));

            const wrapper=trigger.closest('.rb-server-order-wrapper');

            const summary=wrapper?.querySelector(
                '[data-tish-transfer-summary]'
            );

            if(summary){
                summary.textContent=
                    'المدفوع: '+money(data.balance.paid)+
                    ' | المعلق: '+money(data.balance.pending)+
                    ' | المتبقي للتحصيل: '+money(data.balance.remaining);
            }

            if(data.balance.remaining<=0){
                trigger.hidden=true;
            }else{
                trigger.textContent=
                    '+ إضافة دفعة — '+money(data.balance.remaining);
            }

            $('ttFeedback').textContent=
                data.status==='pending_verification'
                ? 'تم تسجيل الحوالة وهي بانتظار التحقق المالي.'
                : recovering ? 'تم استرجاع الدفعة السابقة. راجع الرصيد قبل أي دفعة أخرى.'
                : mixed ? 'تم تسجيل النقد والحوالة على نفس الطلب.' : 'تم تسجيل الحوالة بنجاح.';

            $('ttFeedback').style.color='#168044';

            $('ttConfirmed').checked=false;
            $('ttSender').value='';
            $('ttReference').value='';
            $('ttPhone').value='';

        }catch(error){
            $('ttFeedback').style.color='#a51f17';
            $('ttFeedback').textContent=error.message;

        }finally{
            busy=false;
            const settled = balance && balance.remaining<=0;
            for (const field of controls) field.disabled=false;
            for (const id of ['ttChooseCash','ttChooseTransfer','ttChooseMixed']) $(id).disabled=settled;
            $('ttSave').disabled=!balance || settled;
            if (mixed && !settled) updateMixed();
            if (settled) {
                $('ttConfirmed').disabled=true;
                if (mixed) {
                    $('ttAmount').value=amount.toFixed(2);
                    changeInputs.forEach(field => field.disabled=true);
                }
            }
            if (!mixed) $('ttSave').textContent='تسجيل الحوالة';
            else if (settled) $('ttSave').textContent='تم التسجيل';
        }
    });

})();
</script>


    @can('customers.create')
    <div class="rb-modal" id="rbQuickCustomerModal" hidden aria-hidden="true">
        <div class="rb-modal-backdrop" data-close-quick-customer></div>
        <div class="rb-modal-dialog rb-quick-customer-dialog" role="dialog" aria-modal="true" aria-labelledby="rbQuickCustomerTitle">
            <div class="rb-modal-head">
                <div>
                    <h2 id="rbQuickCustomerTitle">إضافة عميل جديد</h2>
                    <p>النوع الافتراضي فرد. يتم حفظ البيانات واختيار العميل تلقائيًا في الطلب.</p>
                </div>
                <button type="button" class="rb-modal-close" data-close-quick-customer aria-label="إغلاق">×</button>
            </div>
            <div class="rb-modal-body">
                <div class="rb-quick-customer-fields">
                    <div class="rb-field">
                        <label for="rbQuickCustomerType">نوع العميل *</label>
                        <select id="rbQuickCustomerType" class="rb-control">
                            <option value="individual" selected>فرد</option>
                            <option value="institution">مؤسسة</option>
                            <option value="company">شركة</option>
                            <option value="government">جهة / قطاع</option>
                        </select>
                    </div>
                    <div class="rb-field">
                        <label for="rbQuickCustomerName">اسم العميل / الجهة *</label>
                        <input id="rbQuickCustomerName" class="rb-control" maxlength="150" autocomplete="name" required>
                    </div>
                    <div class="rb-field">
                        <label for="rbQuickCustomerPhone">رقم الجوال (اختياري)</label>
                        <input id="rbQuickCustomerPhone" class="rb-control" type="tel" maxlength="20" autocomplete="tel">
                    </div>
                    <div class="rb-field">
                        <label for="rbQuickCustomerSecondaryPhone">هاتف بديل</label>
                        <input id="rbQuickCustomerSecondaryPhone" class="rb-control" type="tel" maxlength="20">
                    </div>
                    <div class="rb-field" data-quick-institution hidden>
                        <label for="rbQuickCustomerContactPerson">الشخص المسؤول</label>
                        <input id="rbQuickCustomerContactPerson" class="rb-control" maxlength="150">
                    </div>
                    <div class="rb-field" data-quick-institution hidden>
                        <label for="rbQuickCustomerTaxNumber">الرقم الضريبي / التعريفي</label>
                        <input id="rbQuickCustomerTaxNumber" class="rb-control" maxlength="100">
                    </div>
                    <div class="rb-field rb-quick-wide">
                        <label for="rbQuickCustomerAddress">العنوان</label>
                        <input id="rbQuickCustomerAddress" class="rb-control" maxlength="500">
                    </div>
                    @if(auth()->user()->isAdmin() || auth()->user()->can('customers.view_all') || auth()->user()->can('financial.global.view'))
                    <div class="rb-field" data-quick-institution hidden>
                        <label for="rbQuickCustomerScope">نطاق العميل</label>
                        <select id="rbQuickCustomerScope" class="rb-control">
                            <option value="branch">الفرع الحالي فقط</option>
                            <option value="selected">فروع محددة</option>
                            <option value="global">جميع الفروع</option>
                        </select>
                    </div>
                    <div class="rb-field rb-quick-wide" id="rbQuickCustomerLocations" hidden>
                        <label>الفروع المسموح بالسحب منها</label>
                        <div class="rb-quick-branch-options">
                            @foreach($locations as $quickLocation)
                            <label><input type="checkbox" value="{{ $quickLocation->id }}" data-quick-location> {{ $quickLocation->name }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="rb-field rb-quick-wide" data-quick-institution hidden>
                        <label><input type="checkbox" id="rbQuickCustomerAllowCredit"> السماح بالبيع على الحساب</label>
                        <small>تفعيل المديونية يحتاج صلاحية إدارية؛ لا يتم احتساب هذا الطلب كمدفوع تلقائيًا.</small>
                    </div>
                    <div class="rb-quick-credit-fields rb-quick-wide" id="rbQuickCustomerCreditFields" hidden>
                        <div class="rb-field"><label for="rbQuickCustomerCreditLimit">الحد الائتماني (₪)</label><input id="rbQuickCustomerCreditLimit" type="number" min="0" step="0.01" class="rb-control"></div>
                        <div class="rb-field"><label for="rbQuickCustomerBillingCycle">دورة الفوترة</label><select id="rbQuickCustomerBillingCycle" class="rb-control"><option value="immediate">فوري</option><option value="weekly">أسبوعي</option><option value="monthly">شهري</option></select></div>
                        <div class="rb-field"><label for="rbQuickCustomerPaymentTerms">مهلة السداد بالأيام</label><input id="rbQuickCustomerPaymentTerms" type="number" min="0" max="365" value="0" class="rb-control"></div>
                    </div>
                    @endif
                    <div class="rb-field rb-quick-wide">
                        <label for="rbQuickCustomerNotes">ملاحظات</label>
                        <textarea id="rbQuickCustomerNotes" class="rb-control" rows="2"></textarea>
                    </div>
                </div>
                <p class="rb-quick-customer-error" id="rbQuickCustomerError" role="alert" hidden></p>
            </div>
            <div class="rb-modal-foot">
                <button type="button" class="rb-btn rb-btn-light" data-close-quick-customer>إلغاء</button>
                <button type="button" class="rb-btn rb-btn-primary" id="rbQuickCustomerSave">حفظ العميل</button>
            </div>
        </div>
    </div>
    @endcan

    <div class="rb-modal" id="rbProductOptionsModal" hidden aria-hidden="true">
        <div class="rb-modal-backdrop" data-close-product-options></div>
        <div class="rb-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="rbProductOptionsTitle">
            <div class="rb-modal-head">
                <div>
                    <h2 id="rbProductOptionsTitle">خيارات المنتج</h2>
                    <p>اختر الحجم والإضافات قبل إضافة المنتج للطلب.</p>
                </div>
                <button type="button" class="rb-modal-close" data-close-product-options aria-label="إغلاق">×</button>
            </div>
            <div class="rb-modal-body" id="rbProductOptionsBody"></div>
            <div class="rb-modal-foot">
                <div class="rb-modal-total">
                    <span>سعر القطعة</span>
                    <strong id="rbProductOptionsPrice">₪0.00</strong>
                </div>
                <button type="button" class="rb-btn rb-btn-light" data-close-product-options>إلغاء</button>
                <button type="button" class="rb-btn rb-btn-primary" id="rbAddConfiguredProduct">إضافة للطلب</button>
            </div>
        </div>
    </div>

    {{-- Separate POS confirmation: the fullscreen cashier UI sits above the
         ERP shell, so the shell's global confirm overlay cannot be reused. --}}
    <div class="rb-modal" id="rbNewOrderConfirm" hidden aria-hidden="true">
        <div class="rb-modal-backdrop" data-cancel-new-order></div>
        <div class="rb-modal-dialog rb-confirm-dialog" role="dialog" aria-modal="true"
             aria-labelledby="rbNewOrderConfirmTitle" aria-describedby="rbNewOrderConfirmText">
            <div class="rb-modal-head">
                <h2 id="rbNewOrderConfirmTitle">بدء طلب جديد</h2>
                <button type="button" class="rb-modal-close" data-cancel-new-order aria-label="إغلاق">×</button>
            </div>
            <div class="rb-modal-body">
                <p id="rbNewOrderConfirmText">الطلب الحالي يحتوي على منتجات. بدء طلب جديد سيمسح المنتجات غير المحفوظة. هل تريد المتابعة؟</p>
            </div>
            <div class="rb-modal-foot">
                <button type="button" class="rb-btn rb-btn-light" data-cancel-new-order>رجوع للطلب</button>
                <button type="button" class="rb-btn rb-btn-primary" id="rbConfirmNewOrderButton">بدء طلب جديد</button>
            </div>
        </div>
    </div>
    </main>
@if($tishCanControlMenu)
<div class="rb-modal" id="rbMenuAvailabilityModal" hidden aria-hidden="true">
    <div class="rb-modal-backdrop" data-close-menu-availability></div>
    <div class="rb-modal-dialog rb-draft-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="rbMenuAvailabilityTitle">
        <div class="rb-modal-head">
            <h2 id="rbMenuAvailabilityTitle">التحكم في المنيو</h2>
            <button type="button" class="rb-modal-close" data-close-menu-availability aria-label="إغلاق">×</button>
        </div>
        <div class="rb-modal-body">
            <p><b>للبيع:</b> إيقافه يوقف الصنف عند الكاشير والزبون. <b>في المنيو:</b> إيقافه يخفيه عن الزبون فقط. لا يتغير المخزون.</p>
            <input id="rbMenuAvailabilitySearch" type="search" class="rb-control" maxlength="100" placeholder="ابحث عن صنف" aria-label="البحث عن صنف">
            <div class="rb-availability-filters" id="rbMenuAvailabilityFilters" role="group" aria-label="عرض الأصناف">
                <button type="button" data-show="all" aria-pressed="true">الكل</button>
                <button type="button" data-show="stopped" aria-pressed="false">موقوف</button>
                <button type="button" data-show="hidden" aria-pressed="false">مخفي عن الزبون</button>
            </div>
            <p id="rbMenuAvailabilityError" role="alert" hidden></p>
            <div id="rbMenuAvailabilityResults"></div>
        </div>
        <div class="rb-modal-foot">
            <button type="button" class="rb-btn rb-btn-light" data-close-menu-availability>إغلاق</button>
        </div>
    </div>
</div>
@endif
<div class="rb-modal" id="rbQueuedCancelModal" hidden aria-hidden="true">
    <div class="rb-modal-backdrop" data-close-queued-cancel></div>
    <div class="rb-modal-dialog rb-draft-preview-dialog" role="dialog" aria-modal="true"
         aria-labelledby="rbQueuedCancelTitle">
        <div class="rb-modal-head">
            <h2 id="rbQueuedCancelTitle">إلغاء عنصر قبل التحضير</h2>
            <button type="button" class="rb-modal-close" data-close-queued-cancel aria-label="إغلاق">×</button>
        </div>
        <div class="rb-modal-body">
            <p>هذه العملية متاحة للمدير المخوّل فقط، قبل بدء تحضير العنصر ومن دون تحصيل سابق.
               تُحدّث فاتورة الطلب وتذكرة المطبخ والمخزون ضمن عملية واحدة.</p>
            <label for="rbQueuedCancelItem">اختر العنصر</label>
            <select id="rbQueuedCancelItem" class="rb-control"></select>
            <label for="rbQueuedCancelReason">سبب الإلغاء (إلزامي)</label>
            <textarea id="rbQueuedCancelReason" class="rb-control" rows="2"
                      minlength="8" maxlength="500" placeholder="مثل: الزبون ألغى هذا العنصر قبل تحضيره"></textarea>
            <p id="rbQueuedCancelError" role="alert" hidden></p>
        </div>
        <div class="rb-modal-foot">
            <button type="button" class="rb-btn rb-btn-light" data-close-queued-cancel>رجوع</button>
            <button type="button" class="rb-btn rb-btn-primary" id="rbQueuedCancelConfirm">إلغاء العنصر</button>
        </div>
    </div>
</div>
<div class="rb-modal" id="rbTableTransferModal" hidden aria-hidden="true">
    <div class="rb-modal-backdrop" data-close-table-transfer></div>
    <div class="rb-modal-dialog rb-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="rbTableTransferTitle">
        <div class="rb-modal-head">
            <h2 id="rbTableTransferTitle">نقل الطلب إلى طاولة أخرى</h2>
            <button type="button" class="rb-modal-close" data-close-table-transfer aria-label="إغلاق">×</button>
        </div>
        <div class="rb-modal-body">
            <p id="rbTableTransferContext"></p>
            <div class="rb-field">
                <label for="rbTransferTableSelect">الطاولة الصحيحة</label>
                <select id="rbTransferTableSelect" class="rb-control" required>
                    <option value="">اختر الطاولة</option>
                    @foreach($tables as $table)
                        <option value="{{ $table->id }}" data-occupied="{{ $table->activeSession ? '1' : '0' }}"
                                    data-tish-table-name="{{ $table->displayName() }}"
                                    data-tish-capacity="{{ $table->capacity }}">
                            {{ $table->displayName() }}{{ $table->activeSession ? ' — مشغولة' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="rb-field">
                <label for="rbTransferReason">سبب النقل</label>
                <textarea id="rbTransferReason" class="rb-control" rows="2" minlength="8" maxlength="300"
                    placeholder="مثلًا: تم اختيار طاولة 3 بدل طاولة 4 بالخطأ"></textarea>
            </div>
            <label class="rb-transfer-occupied">
                <input type="checkbox" id="rbTransferOccupied">
                تأكيد ضم الطلب إلى جلسة الطاولة المشغولة (إن كانت مشغولة)
            </label>
            <p class="rb-transfer-advice">لن يُعاد إرسال الطلب للمطبخ، ولن تُسجل دفعة جديدة. سيتم توثيق النقل باسم الكاشير.</p>
            <p id="rbTransferError" class="rb-transfer-error" role="alert" hidden></p>
        </div>
        <div class="rb-modal-foot">
            <button type="button" class="rb-btn rb-btn-light" data-close-table-transfer>رجوع</button>
            <button type="button" class="rb-btn rb-btn-primary" id="rbTransferConfirm">تأكيد نقل الطلب</button>
        </div>
    </div>
</div>

<div class="rb-modal" id="rbDraftPreviewModal" hidden aria-hidden="true">
    <div class="rb-modal-backdrop" data-close-draft-preview></div>
    <div class="rb-modal-dialog rb-draft-preview-dialog" role="dialog" aria-modal="true"
         aria-labelledby="rbDraftPreviewTitle">
        <div class="rb-modal-head">
            <h2 id="rbDraftPreviewTitle">تفاصيل المسودة</h2>
            <button type="button" class="rb-modal-close" data-close-draft-preview aria-label="إغلاق">×</button>
        </div>
        <div class="rb-modal-body" id="rbDraftPreviewBody"></div>
        <p id="rbDraftEditError" role="alert" hidden style="color:#b42318;font-weight:750;padding:0 15px"></p>
        <div id="rbDraftCancelReasonGroup" hidden style="padding:8px 16px">
            <label for="rbDraftCancelReason">سبب إلغاء المسودة (إلزامي)</label>
            <textarea id="rbDraftCancelReason" class="rb-control" rows="2" maxlength="500" placeholder="اكتب سبب الإلغاء بوضوح"></textarea>
        </div>
        <div class="rb-modal-foot">
            <button type="button" class="rb-btn rb-btn-light" data-close-draft-preview>إغلاق</button>
            <button type="button" class="rb-btn rb-btn-primary" id="rbDraftPreviewRestore" hidden>استكمال المسودة</button>
            <button type="button" class="rb-btn rb-btn-primary" id="rbDraftPreviewSave" hidden>حفظ تعديلات المسودة</button>
            <button type="button" class="rb-btn rb-btn-light" id="rbDraftPreviewCancel" hidden>إلغاء الطلب</button>
            <a class="rb-btn rb-btn-primary" id="rbDraftPreviewOpen" href="#" hidden>فتح الطلب المسجل</a>
        </div>
    </div>
</div>

</div>

{{-- =========================================================
     ORDERS / DRAFTS DRAWER
========================================================= --}}

<style>
/* TISH-POS-QR-ADDONS-V2 */

.tish-qr-addon-list {
    display:grid;
    gap:7px;
    margin:8px 0 12px;
    padding:10px;
    background:rgba(136,19,55,.045);
    border-inline-start:2px solid #881337;
    border-radius:7px;
}

.tish-qr-addon-row {
    display:flex;
    justify-content:space-between;
    align-items:baseline;
    gap:8px;
    font-size:.79rem;
    line-height:1.5;
    overflow-wrap:anywhere;
}

.tish-qr-addon-row small {
    white-space:nowrap;
    flex-shrink:0;
    font-weight:700;
}

.tish-qr-addon-total {
    border-top:1px solid rgba(136,19,55,.15);
    padding-top:7px;
    margin-top:3px;
    font-size:.76rem;
    font-weight:700;
    color:#881337;
}

</style>

<style>
/* TISH-ORDER-RECEIPT-V7 */

.tish-v7-qr-product {
    list-style:none;
    padding:8px 0;
    min-width:0;
}

.tish-v7-qr-main {
    display:flex;
    justify-content:space-between;
    gap:8px;
    padding:8px 0;
    font-size:.88rem;
    border-bottom:1px solid rgba(136,19,55,.12);
}

.tish-v7-qr-addon {
    display:grid;
    grid-template-columns:minmax(0,1fr) 28px 74px;
    align-items:center;
    gap:6px;
    padding:7px 0;
    border-bottom:1px solid rgba(136,19,55,.07);
    font-size:.78rem;
    line-height:1.6;
}

.tish-v7-qr-addon > span:first-child {
    overflow-wrap:anywhere;
    min-width:0;
}

.tish-v7-qr-addon > span:nth-child(2) {
    text-align:center;
}

.tish-v7-qr-addon strong {
    white-space:nowrap;
    text-align:center;
    color:#881337;
}

</style>
<div class="rb-drawer-backdrop" id="rbDrawerBackdrop" hidden></div>
<aside class="rb-drawer" id="rbOrdersDrawer" aria-hidden="true">
    <div class="rb-drawer-head">
        <div>
            <h3 id="rbDrawerTitle">الطلبات</h3>
            <p id="rbDrawerSubtitle">{{ $location->name }}</p>
        </div>
        <button type="button" id="rbCloseDrawer">×</button>
    </div>

    <div class="rb-drawer-search">
        <label class="rb-search">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m20 20-3.4-3.4"></path>
            </svg>
            <input type="search" id="rbDrawerSearchInput" placeholder="ابحث برقم الطلب أو العميل...">
        </label>
    </div>

    {{-- TISH-DRAWER-SCROLL-V39.5 --}}
<div id="rbDrawerScrollV395" class="rb-drawer-scroll-v395" tabindex="0" role="region" aria-label="قائمة الطلبات والمسودات">
<div class="rb-drawer-section" id="rbLocalDraftSection" hidden>
        <div class="rb-drawer-section-title">المسودة المحلية</div>
        <div id="rbLocalDraftContainer"></div>
    </div>

    <div class="rb-drawer-section">
        <div class="rb-drawer-section-title" id="rbServerOrdersTitle">آخر الطلبات المسجلة</div>
        <div id="rbReceiptFilters" class="rb-receipt-filters" hidden>
            <div role="group" aria-label="الفترة">
                @foreach(['today' => 'اليوم', 'yesterday' => 'أمس', 'week' => '7 أيام', 'all' => 'كل الأيام'] as $value => $label)
                    <button type="button" data-receipt-filter="period:{{ $value }}">{{ $label }}</button>
                @endforeach
            </div>
            <div role="group" aria-label="حالة الفاتورة" id="rbReceiptStates">
                @foreach(['all' => 'الكل', 'open' => 'عليها باقي', 'paid' => 'مدفوعة', 'refunded' => 'مستردة', 'cancelled' => 'ملغاة'] as $value => $label)
                    <button type="button" data-receipt-filter="state:{{ $value }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <div id="rbReceiptSummary" class="rb-receipt-summary" hidden></div>
        <button type="button" id="rbRefreshRecentOrders" class="rb-load-more" hidden>تحديث الطلبات والحالات</button>
        @include('restaurant.pos.partials.recent-orders')
@include('restaurant.pos.partials.refund-window')
@include('restaurant.pos.partials.invoice-correction')
    </div>

</div>
</aside>


<style>

/* TISH-DRAWER-SCROLL-V39.5 */

#rbOrdersDrawer{

    display:flex!important;
    flex-direction:column!important;

    height:100vh!important;
    height:100dvh!important;

    max-height:100dvh!important;
    min-height:0!important;

    overflow:hidden!important;

    box-sizing:border-box!important;
}

/* Fixed drawer title and search area */

#rbOrdersDrawer > .rb-drawer-head,
#rbOrdersDrawer > .rb-drawer-search{

    flex:0 0 auto!important;
    flex-shrink:0!important;

    position:relative;

    z-index:2;
}

/* Unified vertical scrolling */

#rbDrawerScrollV395{

    flex:1 1 0%!important;

    width:100%!important;

    min-height:0!important;
    min-width:0!important;

    height:auto!important;

    overflow-y:scroll!important;
    overflow-x:hidden!important;

    overscroll-behavior-y:contain;

    -webkit-overflow-scrolling:touch;

    touch-action:pan-y pinch-zoom;

    scrollbar-width:thin;

    scrollbar-color:
        #98143c
        rgba(152,20,60,.06);

    scrollbar-gutter:stable;

    padding-bottom:
        max(24px,env(safe-area-inset-bottom));

    box-sizing:border-box!important;

    direction:rtl;

    scroll-behavior:auto;
}

/* Disable nested scroll containers */

#rbDrawerScrollV395 > .rb-drawer-section{

    display:block;

    flex:none!important;

    height:auto!important;
    max-height:none!important;
    min-height:0!important;

    overflow:visible!important;
}

/* Respect the existing drawer modes */

#rbDrawerScrollV395 > .rb-drawer-section[hidden]{

    display:none!important;
}

#rbDrawerScrollV395
#rbLocalDraftContainer{

    height:auto!important;
    max-height:none!important;

    overflow:visible!important;
}

/* Visible scrollbar */

#rbDrawerScrollV395::-webkit-scrollbar{

    width:7px;
}

#rbDrawerScrollV395::-webkit-scrollbar-track{

    background:rgba(152,20,60,.05);

    border-radius:10px;
}

#rbDrawerScrollV395::-webkit-scrollbar-thumb{

    background:#b64d70;

    border-radius:10px;

    border:1px solid transparent;
}

#rbDrawerScrollV395::-webkit-scrollbar-thumb:hover{

    background:#98143c;
}

#rbDrawerScrollV395:focus-visible{

    outline:2px solid #98143c;
    outline-offset:-2px;
}

/* Keep action buttons reachable */

#rbDrawerScrollV395
.rb-local-draft-actions{

    flex-wrap:wrap!important;
}

@media(max-width:600px){

    #rbOrdersDrawer{

        max-width:100vw!important;
    }

    #rbDrawerScrollV395{

        padding-bottom:
            max(32px,env(safe-area-inset-bottom));
    }
}

</style>





<style>
.rb-draft-preview-dialog{width:min(660px,96vw)}
.rb-draft-preview-items{list-style:none;padding:0;margin:12px 0;display:grid;gap:8px}
.rb-draft-preview-items li{padding:10px;border:1px solid var(--rb-border);border-radius:8px}
.rb-draft-preview-dialog .rb-modal-body{max-height:65dvh;overflow:auto}
.rb-draft-preview-dialog [hidden]{display:none!important}
.rb-pos .rb-payment-method-warning{padding:10px 12px;border:1px solid #e0ad87;border-radius:8px;background:#fff6e9;color:#793916;font-size:12px;line-height:1.7}
.rb-pos .rb-payment-method-warning a{font-weight:800;text-decoration:underline}
.rb-pos-status-actions{display:grid;gap:5px}.rb-pos-status-actions button{min-height:44px;border:1px solid #286747;border-radius:8px;background:#eaf5ee;color:#235b3e;font-weight:800;cursor:pointer}.rb-pos-status-actions button:disabled{opacity:.6;cursor:wait}.rb-pos-status-actions small{color:var(--rb-text);font-weight:700}.rb-pos-status-actions small:empty{display:none}
.rb-drawer .rb-reprint-link{display:flex;align-items:center;justify-content:center;gap:8px;min-height:44px;margin:5px 0 10px;padding:8px 12px;border:1px solid var(--rb-border);border-radius:8px;background:var(--rb-soft);color:var(--rb-text);font-weight:800;text-decoration:none}
.rb-drawer .rb-reprint-link:hover{color:var(--rb-orange);border-color:var(--rb-orange)}
.rb-drawer .rb-queued-cancel-trigger{display:block;width:100%;min-height:44px;margin:5px 0 10px;padding:9px 12px;border:1px solid var(--rb-border);border-radius:8px;background:var(--rb-soft);color:var(--rb-text);font-weight:800;text-align:center;cursor:pointer}
.rb-drawer .rb-queued-cancel-trigger:hover{border-color:var(--rb-orange);color:var(--rb-orange)}
.rb-pos #rbQueuedCancelModal .rb-modal-body{display:grid;gap:10px}
.rb-pos #rbQueuedCancelModal #rbQueuedCancelError{color:var(--rb-danger);font-weight:800}
.rb-pos #rbQueuedCancelModal #rbQueuedCancelError[hidden]{display:none!important}
.rb-pos #rbMenuAvailabilityModal .rb-modal-body{display:grid;gap:10px;max-height:65dvh;overflow:auto}
.rb-pos #rbMenuAvailabilityResults{display:grid;gap:8px}
.rb-pos #rbMenuAvailabilityError{color:var(--rb-danger);font-weight:800}
.rb-pos #rbMenuAvailabilityError[hidden]{display:none!important}
/* POS split-payment controls: readable and touch-friendly at checkout. */
.rb-pos .rb-split-toggle,.rb-pos .rb-split-confirm{display:flex;align-items:center;gap:10px;line-height:1.5;cursor:pointer}
.rb-pos .rb-split-toggle input,.rb-pos .rb-split-confirm input{width:19px;height:19px;accent-color:#ad201c;flex-shrink:0}
.rb-pos .rb-split-tenders{padding:14px;border:1px solid #d1b7a2;background:#fff8f0;border-radius:12px;display:block}
.rb-pos .rb-split-tenders[hidden]{display:none!important}
.rb-pos .rb-split-tenders>strong{display:block;margin:0 0 12px;color:#67251c}
.rb-pos .rb-change-active > strong,
.rb-pos .rb-change-active > .rb-payment-method-warning,
.rb-pos .rb-change-active .rb-split-part > label[for^="rbSplitAmount"],
.rb-pos .rb-change-active .rb-split-part > [data-split-amount]{display:none!important}
.rb-pos .rb-change-active .rb-split-grid{margin-top:8px}
.rb-pos .rb-change-active .rb-split-part{align-content:start}
.rb-pos .rb-split-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.rb-pos .rb-split-part{min-width:0;border:1px solid #e2cec0;background:white;border-radius:10px;padding:12px;display:grid;gap:7px}
.rb-pos .rb-split-part legend{font-weight:900;color:#8d261c;padding:0 5px}
.rb-pos .rb-split-part label{font-weight:750;font-size:12px}
.rb-pos #rbSplitTenderBalance{font-weight:900;margin-top:12px}
@media(max-width:680px){.rb-pos .rb-split-grid{grid-template-columns:minmax(0,1fr)}}
@media(prefers-reduced-motion:reduce){.rb-pos .rb-split-part{transition:none}}

/* =========================================================
   RestroBit-inspired Restaurant POS
   Scope is fully isolated under .rb-pos to avoid breaking ERP UI.
========================================================= */
.rb-pos,
.rb-pos * {
    box-sizing: border-box;
}

html.rb-pos-mode,
body.rb-pos-mode {
    overflow: hidden !important;
}

.rb-pos {
    /* POS inherits the live system theme */
    --rb-orange: var(--theme-accent, var(--gold, #C98516));
    --rb-orange-hover: color-mix(in srgb, var(--rb-orange) 86%, #000);
    --rb-orange-soft: color-mix(in srgb, var(--rb-orange) 12%, var(--theme-surface, #fff));
    --rb-green: var(--theme-success, var(--success, #197438));
    --rb-navy: var(--theme-primary, var(--navy, #0A2948));
    --rb-text: var(--theme-text, var(--text-main, #172435));
    --rb-muted: var(--theme-text-muted, var(--text-muted, #687482));
    --rb-border: var(--theme-border, var(--border, #DDE2E7));
    --rb-border-2: color-mix(in srgb, var(--rb-border) 80%, var(--rb-text) 20%);
    --rb-bg: var(--theme-bg, var(--bg, #F5F6F8));
    --rb-white: var(--theme-surface, var(--card-bg, #FFFFFF));
    --rb-soft: color-mix(in srgb, var(--rb-white) 88%, var(--rb-bg) 12%);
    --rb-soft-2: color-mix(in srgb, var(--rb-white) 94%, var(--rb-bg) 6%);
    --rb-sidebar-bg: var(--theme-sidebar-bg, var(--rb-white));
    --rb-sidebar-text: var(--theme-sidebar-text, var(--rb-text));
    --rb-sidebar-active: var(--theme-sidebar-active, var(--rb-orange));
    --rb-danger: var(--theme-danger, var(--error, #E22929));
    --rb-radius: var(--theme-radius, 10px);
    --rb-shadow: 0 2px 10px color-mix(in srgb, var(--rb-text) 6%, transparent);

    position: fixed;
    inset: 0;
    z-index: 2147482000;
    width: 100vw;
    height: 100dvh;
    min-width: 0;
    display: grid;
    grid-template-columns: 1fr;
    overflow: hidden;
    direction: ltr;
    color: var(--rb-text);
    background: var(--rb-bg);
    font-family: inherit;
}

.rb-pos-workspace {
    min-width: 0;
    height: 100dvh;
    overflow: auto;
    padding: 25px 22px 20px;
    background: var(--rb-bg);
    scrollbar-width: thin;
}

.rb-pos-sidebar {
    position: relative;
    z-index: 2;
    min-width: 0;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: var(--rb-sidebar-bg);
    color: var(--rb-sidebar-text);
    border-right: 1px solid color-mix(in srgb, var(--rb-sidebar-text) 12%, transparent);
    box-shadow: 4px 0 18px rgba(16, 24, 39, .025);
}

.rb-side-brand {
    height: 72px;
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 0 14px;
    border-bottom: 1px solid color-mix(in srgb, var(--rb-sidebar-text) 10%, transparent);
    color: var(--rb-sidebar-text);
}

.rb-side-brand-mark {
    width: 26px;
    height: 26px;
    display: grid;
    place-items: center;
    color: #fff;
    background: var(--rb-sidebar-active);
    border-radius: 7px;
}

.rb-side-brand-mark svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rb-side-brand strong {
    font-size: 12px;
    font-weight: 900;
    letter-spacing: -.2px;
}

.rb-side-user {
    display: grid;
    grid-template-columns: 30px minmax(0, 1fr);
    gap: 7px;
    align-items: center;
    padding: 13px 11px 12px;
}

.rb-side-avatar {
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    color: #fff;
    background: color-mix(in srgb, var(--rb-sidebar-text) 18%, var(--rb-sidebar-bg));
    font-size: 10px;
    font-weight: 900;
}

.rb-side-user strong,
.rb-side-user span {
    display: block;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.rb-side-user strong {
    color: var(--rb-sidebar-text);
    font-size: 9px;
    font-weight: 900;
}

.rb-side-user span {
    margin-top: 2px;
    color: color-mix(in srgb, var(--rb-sidebar-text) 58%, transparent);
    font-size: 7.5px;
}

.rb-side-nav {
    min-height: 0;
    flex: 1;
    overflow: auto;
    padding: 4px 9px 10px;
    scrollbar-width: none;
}

.rb-side-nav::-webkit-scrollbar {
    display: none;
}

.rb-side-link {
    min-height: 38px;
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 2px 0;
    padding: 0 9px;
    border-radius: 5px;
    color: color-mix(in srgb, var(--rb-sidebar-text) 78%, transparent);
    font-size: 8.5px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
    transition: .14s ease;
}

.rb-side-link:hover {
    color: var(--rb-sidebar-text);
    background: color-mix(in srgb, var(--rb-sidebar-text) 8%, transparent);
}

.rb-side-link.active {
    color: var(--rb-sidebar-active);
    background: color-mix(in srgb, var(--rb-sidebar-active) 12%, transparent);
    box-shadow: inset 2px 0 0 var(--rb-sidebar-active);
}

.rb-side-link svg {
    width: 15px;
    height: 15px;
    flex: 0 0 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.65;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rb-side-section {
    padding: 12px 9px 4px;
    color: color-mix(in srgb, var(--rb-sidebar-text) 48%, transparent);
    font-size: 7px;
    font-weight: 700;
    text-transform: uppercase;
}

.rb-side-footer {
    padding: 8px 9px 11px;
    border-top: 1px solid color-mix(in srgb, var(--rb-sidebar-text) 10%, transparent);
}

.rb-pos button,
.rb-pos input,
.rb-pos select,
.rb-pos textarea {
    font: inherit;
}

.rb-pos-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 14px;
}

.rb-pos-heading {
    direction: rtl;
    text-align: left;
}

.rb-pos-heading h1 {
    margin: 0;
    color: var(--rb-text);
    font-size: 17px;
    font-weight: 900;
    line-height: 1.35;
}

.rb-pos-breadcrumb {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
    color: var(--rb-muted);
    font-size: 10px;
    font-weight: 600;
}

.rb-pos-header-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex-wrap: wrap;
}

.rb-back-system {
    margin-inline-end: 5px;
    color: var(--rb-text);
    background: var(--rb-white);
}

.rb-back-system svg {
    transform: scaleX(-1);
}

.rb-btn {
    min-height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 0 13px;
    border: 1px solid var(--rb-border);
    border-radius: 6px;
    background: var(--rb-white);
    color: var(--rb-text);
    font-size: 10px;
    font-weight: 800;
    line-height: 1;
    text-decoration: none;
    white-space: nowrap;
    cursor: pointer;
    transition: .15s ease;
    direction: rtl;
}

.rb-btn:hover:not(:disabled) {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--rb-orange) 30%, var(--rb-border));
    box-shadow: 0 4px 10px rgba(16, 24, 39, .055);
}

.rb-btn:disabled {
    opacity: .45;
    cursor: not-allowed;
}

.rb-btn svg {
    width: 14px;
    height: 14px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rb-btn-primary {
    color: #fff;
    background: var(--rb-orange);
    border-color: var(--rb-orange);
}

.rb-btn-primary:hover:not(:disabled) {
    background: var(--rb-orange-hover);
    border-color: var(--rb-orange-hover);
}

.rb-btn-icon {
    font-size: 16px;
    font-weight: 400;
    line-height: 1;
}

.rb-pos-alert {
    margin-bottom: 12px;
    padding: 10px 14px;
    direction: rtl;
    text-align: right;
    color: var(--rb-danger);
    background: color-mix(in srgb, var(--rb-danger) 8%, var(--rb-white));
    border: 1px solid color-mix(in srgb, var(--rb-danger) 28%, var(--rb-border));
    border-radius: 8px;
    font-size: 11px;
}

.rb-pos-alert ul {
    margin: 5px 0 0;
    padding-right: 18px;
}

.rb-pos-shell {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 392px;
    gap: 15px;
    align-items: start;
}

.rb-products-panel,
.rb-order-panel {
    min-width: 0;
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: var(--rb-radius);
    box-shadow: var(--rb-shadow);
}

.rb-products-panel {
    min-height: calc(100dvh - 118px);
    padding: 14px;
}

.rb-products-toolbar {
    display: grid;
    grid-template-columns: minmax(220px, 1fr) 150px 150px;
    gap: 9px;
    align-items: center;
    margin-bottom: 11px;
}

.rb-search {
    height: 37px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 10px;
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 6px;
    transition: .15s ease;
}

.rb-search:focus-within {
    border-color: color-mix(in srgb, var(--rb-orange) 55%, var(--rb-border));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--rb-orange) 10%, transparent);
}

.rb-search svg {
    width: 15px;
    height: 15px;
    flex: 0 0 15px;
    fill: none;
    stroke: var(--rb-muted);
    stroke-width: 1.7;
    stroke-linecap: round;
}

.rb-search input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--rb-text);
    font-size: 12px;
    direction: rtl;
}

.rb-search input::placeholder {
    color: var(--rb-muted);
}

.rb-control {
    width: 100%;
    height: 37px;
    min-width: 0;
    padding: 0 10px;
    color: var(--rb-text);
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 6px;
    outline: none;
    font-size: 11px;
    font-weight: 650;
    direction: rtl;
    transition: .15s ease;
}

.rb-control:focus {
    border-color: color-mix(in srgb, var(--rb-orange) 55%, var(--rb-border));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--rb-orange) 10%, transparent);
}

.rb-category-tabs {
    display: flex;
    align-items: center;
    gap: 4px;
    overflow-x: auto;
    padding: 1px 0 10px;
    scrollbar-width: thin;
}

.rb-category-tab {
    flex: 0 0 auto;
    min-height: 25px;
    padding: 0 9px;
    color: var(--rb-muted);
    background: transparent;
    border: 0;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 750;
    cursor: pointer;
    direction: rtl;
}

.rb-category-tab:hover {
    color: var(--rb-orange);
    background: var(--rb-orange-soft);
}

.rb-category-tab.active {
    color: #fff;
    background: var(--rb-orange);
}

.rb-product-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.rb-product-card {
    position: relative;
    min-width: 0;
    min-height: 236px;
    overflow: hidden;
    padding: 0;
    color: var(--rb-text);
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 12px;
    box-shadow: 0 1px 4px color-mix(in srgb, var(--rb-text) 4%, transparent);
    text-align: right;
    cursor: pointer;
    transition: .14s ease;
}

.rb-product-card:hover {
    transform: translateY(-2px);
    border-color: color-mix(in srgb, var(--rb-orange) 38%, var(--rb-border));
    box-shadow: 0 7px 16px color-mix(in srgb, var(--rb-text) 8%, transparent);
}

.rb-product-card:focus-visible,
.rb-load-more:focus-visible {
    outline: 3px solid var(--rb-orange);
    outline-offset: 2px;
}

.rb-product-image {
    height: 145px;
    display: grid;
    place-items: center;
    overflow: hidden;
    padding: 12px;
    background: color-mix(in srgb, var(--rb-orange) 5%, var(--rb-white));
    border-bottom: 1px solid color-mix(in srgb, var(--rb-orange) 9%, var(--rb-border));
}

.rb-product-image img {
    width: 100%;
    height: 100%;
    max-width: 100%;
    margin: auto;
    object-fit: contain;
    object-position: center;
    display: block;
    background: transparent;
    filter: drop-shadow(0 7px 8px rgba(15, 23, 42, .10));
}

.rb-product-placeholder {
    display: flex;
    align-items: center;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    color: var(--rb-muted);
    font-size: 10px;
}

.rb-product-placeholder[hidden] { display: none; }

.rb-product-placeholder svg {
    width: 36px;
    height: 36px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.4;
}

.rb-product-info {
    padding: 10px 12px 12px;
    direction: rtl;
    text-align: right;
}

.rb-product-meta-line {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 5px;
    min-width: 0;
    color: var(--rb-muted);
    font-size: 10px;
}

.rb-product-sku {
    overflow: hidden;
    max-width: 48%;
    direction: ltr;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.rb-product-name {
    display: block;
    overflow: hidden;
    color: var(--rb-text);
    font-size: 13px;
    font-weight: 800;
    line-height: 1.5;
    min-height: 36px;
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.rb-product-description {
    display: block;
    overflow: hidden;
    color: var(--rb-muted);
    font-size: 10px;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.rb-product-options-label {
    color: var(--rb-orange);
    font-size: 10px;
    font-weight: 800;
}

.rb-product-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-top: 9px;
    padding-top: 8px;
    border-top: 1px solid var(--rb-border);
    direction: rtl;
}

.rb-product-price {
    color: var(--rb-orange);
    font-size: 14px;
    font-weight: 900;
    direction: ltr;
}

.rb-product-plus {
    width: 18px;
    height: 18px;
    display: grid;
    place-items: center;
    flex: 0 0 18px;
    color: #fff;
    background: var(--rb-orange);
    border-radius: 50%;
    font-size: 13px;
    font-weight: 500;
    line-height: 1;
}

.rb-product-qty-badge {
    position: absolute;
    top: 7px;
    right: 7px;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    display: grid;
    place-items: center;
    color: #fff;
    background: var(--rb-orange);
    border: 2px solid #fff;
    border-radius: 999px;
    box-shadow: 0 2px 7px rgba(0, 0, 0, .12);
    font-size: 9px;
    font-weight: 900;
}

.rb-product-qty-badge[hidden] {
    display: none;
}

.rb-products-empty {
    grid-column: 1 / -1;
    min-height: 260px;
    display: grid;
    place-items: center;
    color: var(--rb-muted);
    font-size: 13px;
    direction: rtl;
    text-align: center;
    line-height: 1.8;
}

.rb-products-empty button {
    display: block;
    margin: 10px auto 0;
    padding: 7px 14px;
    color: var(--rb-orange);
    background: var(--rb-orange-soft);
    border: 1px solid var(--rb-orange);
    border-radius: 6px;
    cursor: pointer;
}

.rb-load-more {
    display: block;
    margin: 14px auto 0;
    padding: 9px 18px;
    color: var(--rb-orange);
    background: var(--rb-orange-soft);
    border: 1px solid var(--rb-orange);
    border-radius: 7px;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
}

.rb-load-more[hidden] { display: none; }

.rb-option-group { margin-bottom: 18px; }
.rb-option-group h3 { margin: 0 0 8px; font-size: 12px; }
.rb-option-group p { margin: 0 0 8px; color: var(--rb-muted); font-size: 10px; }
.rb-option-choice {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 9px 10px;
    border: 1px solid var(--rb-border);
    border-radius: 7px;
    margin-bottom: 5px;
    cursor: pointer;
    font-size: 12px;
}
.rb-option-choice:has(input:checked) { border-color: var(--rb-orange); background: var(--rb-orange-soft); }
.rb-option-choice span { flex: 1; }
.rb-option-choice small { color: var(--rb-orange); font-size: 11px; }
.rb-option-choice select { width: 65px; height: 29px; }
.rb-options-error { color: var(--rb-danger); font-size: 11px; font-weight: 700; margin-bottom: 10px; }

.rb-products-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 12px;
    padding-top: 10px;
    color: var(--rb-muted);
    border-top: 1px solid var(--rb-border);
    font-size: 9px;
    direction: rtl;
}

.rb-products-footer b {
    color: var(--rb-text);
}

.rb-order-panel {
    position: sticky;
    top: 76px;
    overflow: hidden;
}

.rb-order-top-controls {
    padding: 12px 12px 10px;
    border-bottom: 1px solid var(--rb-border);
}

.rb-existing-search {
    margin-bottom: 8px;
}

.rb-order-selects {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 7px;
}

.rb-order-card {
    background: var(--rb-white);
}

.rb-order-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 11px 12px 8px;
}

.rb-order-title {
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--rb-text);
    font-size: 10px;
    direction: rtl;
}

.rb-order-bag {
    width: 22px;
    height: 22px;
    display: grid;
    place-items: center;
    color: var(--rb-text);
}

.rb-order-bag svg {
    width: 17px;
    height: 17px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rb-order-status-pill {
    padding: 3px 7px;
    color: var(--rb-muted);
    background: var(--rb-soft);
    border-radius: 999px;
    font-size: 8.5px;
    font-weight: 750;
    direction: rtl;
}

.rb-cart-scroll {
    min-height: 240px;
    max-height: 380px;
    overflow-y: auto;
    padding: 0 12px;
    scrollbar-width: thin;
}

.rb-cart-empty {
    min-height: 230px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--rb-muted);
    text-align: center;
    direction: rtl;
}

/* Important: author CSS can override the browser [hidden] rule. */
.rb-cart-empty[hidden] {
    display: none !important;
}

.rb-cart-empty-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    margin-bottom: 7px;
    color: color-mix(in srgb, var(--rb-muted) 60%, transparent);
    background: var(--rb-soft);
    border-radius: 50%;
}

.rb-cart-empty-icon svg {
    width: 21px;
    height: 21px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.6;
    stroke-linecap: round;
}

.rb-cart-empty strong {
    color: var(--rb-text);
    font-size: 10px;
}

.rb-cart-empty span {
    margin-top: 3px;
    font-size: 8.5px;
}

.rb-cart-item {
    padding: 9px 0;
    border-top: 1px solid var(--rb-border);
}

.rb-cart-item:first-child {
    border-top: 0;
}

.rb-cart-item-head {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 8px;
    align-items: start;
}

.rb-cart-item-name {
    min-width: 0;
    direction: rtl;
    text-align: left;
}

.rb-cart-item-name strong {
    display: block;
    overflow: hidden;
    color: var(--rb-text);
    font-size: 9.5px;
    font-weight: 850;
    white-space: nowrap;
    text-overflow: ellipsis;
}

.rb-cart-options {
    display: block;
    margin-top: 3px;
    color: var(--rb-muted);
    font-size: 10px;
}

.rb-cart-item-price-line {
    display: flex;
    align-items: center;
    gap: 3px;
    margin-top: 5px;
    color: var(--rb-orange);
    font-size: 8.5px;
    font-weight: 800;
    direction: ltr;
}

.rb-cart-remove {
    width: 23px;
    height: 23px;
    display: grid;
    place-items: center;
    padding: 0;
    color: var(--rb-danger);
    background: var(--rb-white);
    border: 1px solid color-mix(in srgb, var(--rb-danger) 25%, var(--rb-border));
    border-radius: 50%;
    cursor: pointer;
}

.rb-cart-remove svg {
    width: 11px;
    height: 11px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
}

.rb-cart-item-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 7px;
}

.rb-qty-control {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    direction: ltr;
}

.rb-qty-btn {
    width: 19px;
    height: 19px;
    display: grid;
    place-items: center;
    padding: 0;
    color: var(--rb-muted);
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 50%;
    font-size: 11px;
    font-weight: 800;
    line-height: 1;
    cursor: pointer;
}

.rb-qty-btn:hover {
    color: var(--rb-orange);
    border-color: color-mix(in srgb, var(--rb-orange) 38%, var(--rb-border));
}

.rb-qty-value {
    min-width: 19px;
    text-align: center;
    color: var(--rb-text);
    font-size: 9px;
    font-weight: 850;
}

.rb-add-note {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 6px;
    color: var(--rb-muted);
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 4px;
    font-size: 7.8px;
    font-weight: 750;
    cursor: pointer;
    direction: rtl;
}

.rb-add-note svg {
    width: 10px;
    height: 10px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
}

.rb-item-note-wrap {
    margin-top: 7px;
}

.rb-item-note-wrap[hidden] {
    display: none;
}

.rb-item-note {
    width: 100%;
    height: 32px;
    padding: 0 8px;
    color: var(--rb-text);
    background: var(--rb-soft-2);
    border: 1px solid var(--rb-border);
    border-radius: 5px;
    outline: none;
    font-size: 8.5px;
    direction: rtl;
}

.rb-more-details {
    width: calc(100% - 24px);
    min-height: 34px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin: 4px 12px 0;
    padding: 0 9px;
    color: var(--rb-muted);
    background: var(--rb-soft-2);
    border: 1px solid var(--rb-border);
    border-radius: 5px;
    font-size: 8.7px;
    font-weight: 750;
    cursor: pointer;
    direction: rtl;
}

.rb-more-details > span:first-child {
    display: flex;
    align-items: center;
    gap: 6px;
}

.rb-more-details svg {
    width: 12px;
    height: 12px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.7;
}

.rb-summary {
    padding: 11px 12px 9px;
    border-top: 1px solid var(--rb-border);
    margin-top: 10px;
}

.rb-summary-row,
.rb-summary-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    direction: rtl;
}

.rb-summary-row {
    margin-bottom: 6px;
    color: var(--rb-muted);
    font-size: 8.7px;
}

.rb-summary-row strong {
    color: var(--rb-text);
    font-weight: 800;
    direction: ltr;
}

.rb-summary-total {
    padding-top: 7px;
    color: var(--rb-text);
    border-top: 1px dashed var(--rb-border);
    font-size: 10px;
    font-weight: 900;
}

.rb-summary-total strong {
    font-size: 12px;
    direction: ltr;
}

.rb-order-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 7px;
    padding: 10px 12px 12px;
    border-top: 1px solid var(--rb-border);
}

.rb-action {
    min-height: 72px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 9px 7px;
    border: 1px solid transparent;
    border-radius: 10px;
    font-size: 11px;
    line-height: 1.35;
    text-align: center;
    font-weight: 850;
    cursor: pointer;
    transition: .14s ease;
}

.rb-action:hover {
    filter: brightness(.97);
    transform: translateY(-1px);
}

.rb-action svg {
    width: 19px;
    height: 19px;
    flex: 0 0 19px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.rb-action-title {font-weight:900;font-size:12px}
.rb-action-subtitle {font-size:10px;font-weight:650;opacity:.85}
.rb-action:focus-visible {outline:2px solid var(--rb-orange);outline-offset:2px}

.rb-action-kot {
    color: var(--rb-text);
    background: var(--rb-white);
    border-color: var(--rb-border);
}

.rb-action-draft {
    color: var(--rb-text);
    background: var(--rb-white);
    border-color: var(--rb-border);
}

.rb-action-payment {
    color: #fff;
    background: var(--rb-orange);
    border-color: var(--rb-orange);
}

.rb-action-print {
    color: #fff;
    background: var(--rb-green);
    border-color: var(--rb-green);
}

/* POS customer quick-add, scoped to the existing checkout modal */
.rb-customer-field-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:7px}
.rb-customer-field-head label{margin:0}
.rb-customer-edit{display:block;width:100%;min-height:42px;margin-top:7px;font-size:.85rem}
.rb-customer-edit[hidden]{display:none!important}
.rb-quick-customer-button{font-size:.8rem;min-height:36px;padding:6px 12px;flex:0 0 auto}
.rb-modal.rb-quick-customer-visible{z-index:10060}
.rb-quick-customer-dialog{width:min(760px,96vw);max-height:90dvh;overflow-y:auto}.rb-quick-customer-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.rb-quick-customer-dialog [hidden]{display:none!important}.rb-quick-wide{grid-column:1/-1}.rb-quick-credit-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.rb-quick-branch-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.rb-quick-branch-options label{display:flex;gap:6px;align-items:center}@media(max-width:600px){.rb-quick-customer-fields,.rb-quick-credit-fields,.rb-quick-branch-options{grid-template-columns:1fr}.rb-quick-wide{grid-column:1}}
.rb-quick-customer-error{margin:12px 0 0;color:#b42318;font-weight:800;font-size:.85rem;line-height:1.5}
@media(max-width:390px){.rb-customer-field-head{align-items:flex-start}.rb-quick-customer-button{font-size:.72rem;padding:6px 9px}}
#rbTableSessionAccountLink{margin-top:9px;max-width:max-content}
#rbTableSessionAccountLink[hidden]{display:none!important}
/* Modal */
.rb-modal {
    position: fixed;
    inset: 0;
    z-index: 10050;
    display: grid;
    place-items: center;
    padding: 20px;
    direction: rtl;
}

.rb-modal[hidden] {
    display: none;
}

.rb-modal-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, .38);
    backdrop-filter: blur(2px);
}

.rb-modal-dialog {
    position: relative;
    z-index: 1;
    width: min(720px, 96vw);
    max-height: min(90dvh, 900px);
    overflow: auto;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 10px;
    box-shadow: 0 24px 70px rgba(16, 24, 39, .2);
}

.rb-modal-head,
.rb-modal-foot {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 14px 16px;
}

.rb-modal-head {
    justify-content: space-between;
    border-bottom: 1px solid var(--rb-border);
}

.rb-modal-head h2 {
    margin: 0;
    color: var(--rb-text);
    font-size: 14px;
    font-weight: 900;
}

.rb-modal-head p {
    margin: 3px 0 0;
    color: var(--rb-muted);
    font-size: 9px;
}

.rb-modal-close {
    width: 44px;
    height: 44px;
    display: grid;
    place-items: center;
    padding: 0;
    color: var(--rb-muted);
    background: var(--rb-soft);
    border: 0;
    border-radius: 6px;
    font-size: 18px;
    cursor: pointer;
}

.rb-modal-body {
    padding: 15px 16px;
    min-width: 0;
    overflow-wrap: anywhere;
}

.rb-confirm-dialog {
    width: min(430px, 96vw);
}

.rb-confirm-dialog .rb-modal-body {
    font-size: .91rem;
    line-height: 1.85;
}

.rb-modal :focus-visible {
    outline: 2px solid var(--rb-orange);
    outline-offset: 2px;
}

/* Payment first; customer, discount and notes fold below it. */
#rbCheckoutModal .rb-modal-grid > * {order:1}
#rbCheckoutModal .rb-modal-grid > #rbCheckoutPayHead {order:-1}
#rbCheckoutModal .rb-modal-grid > #rbPaymentMethodGroup {order:0;grid-column:1/-1}
#rbCheckoutModal .rb-modal-grid > .rb-checkout-more {order:2}
#rbCheckoutModal .rb-modal-grid > [data-checkout-detail] {order:3}
#rbCheckoutModal:not([data-tish-mini]):not(.rb-checkout-details-open) .rb-modal-grid > [data-checkout-detail] {display:none!important}
#rbCheckoutModal[data-tish-mini] .rb-checkout-more,
#rbCheckoutModal.rb-quick-cash .rb-checkout-more {display:none!important}
.rb-checkout-more {
    display:flex;
    align-items:center;
    justify-content:space-between;
    min-height:44px;
    padding:8px 14px;
    border:1px dashed var(--rb-border,#dfd4d9);
    border-radius:10px;
    background:transparent;
    color:inherit;
    font:inherit;
    font-weight:800;
    cursor:pointer;
}
.rb-checkout-more::after {
    content:"";
    width:8px;
    height:8px;
    border:solid currentColor;
    border-width:0 2px 2px 0;
    transform:rotate(45deg);
}
.rb-checkout-more[aria-expanded="true"]::after {transform:rotate(-135deg)}
#rbPosRoot .rb-note-presets {
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    margin-top:6px;
}
#rbPosRoot .rb-note-presets button {
    min-height:36px;
    padding:4px 11px;
    border:1px solid var(--rb-border,#dfd4d9);
    border-radius:999px;
    background:transparent;
    color:inherit;
    font:inherit;
    font-size:12px;
    font-weight:700;
    cursor:pointer;
}
#rbPosRoot .rb-note-presets button[aria-pressed="true"] {
    border-color:#15803d;
    background:#15803d;
    color:#fff;
}
@media (max-width:1180px) {
    #rbPosRoot .rb-pos-quickbar .rb-pos-header-actions {gap:4px!important}
    #rbPosRoot .rb-pos-quickbar .rb-pos-header-actions .rb-btn {padding-inline:7px!important;min-width:0!important;font-size:11px!important}
    #rbPosRoot .rb-pos-quickbar .rb-pos-header-actions .rb-btn > svg {display:none}
    #rbPosRoot .rb-pos-quickbar .rb-pos-header-actions [class*="tish-qr-al"] {max-width:112px!important;overflow:hidden;text-overflow:ellipsis}
}
#rbPosRoot .rb-action-cancel {color:#b42318}
/* A new sale prints from the payment window; an open order has its own set. */
#rbPosRoot .rb-order-panel:not(.tish-editing) .tish-open-order-only,
#rbPosRoot .rb-order-panel.tish-editing :is(#rbSaveDraftBtn, #rbCancelCartBtn, #tishPaymentShortcuts, #tishChannelRow, .rb-order-top-controls) {display:none!important}
#rbPosRoot .rb-order-panel.tish-editing #rbKotPrintBtn {grid-column:1/-1}
#rbUnifiedEditBanner {flex:0 0 auto;margin:4px 0;padding:7px 10px;border:1px solid #86b89b;border-radius:9px;background:#eaf5ee;color:#166534;font-size:12px}
#rbUnifiedEditBanner[hidden] {display:none}
.tish-order-details label {display:grid;gap:4px;margin-bottom:10px;font-size:13px;font-weight:700}
.tish-order-details [hidden] {display:none!important}
.tish-order-customer-edit {width:100%;min-height:42px;margin-bottom:10px;border:1px solid #86b89b;border-radius:8px;background:#fff;color:#166534;font:inherit;font-weight:800;cursor:pointer}
.tish-order-details .tish-customer-results {display:grid;gap:3px;max-height:210px;margin-bottom:10px;padding:4px;overflow:auto;overscroll-behavior:contain;border:1px solid #86b89b;border-radius:8px}
.tish-order-details .tish-customer-result {min-height:42px;padding:7px 9px;border:0;border-radius:5px;background:transparent;color:inherit;font:inherit;font-size:14px;text-align:start;overflow-wrap:anywhere;cursor:pointer}
.tish-order-details .tish-customer-result:is(:hover,:focus-visible) {background:#eaf5ee;outline:1px solid #166534}
.tish-order-details [data-customer-count] {display:block;margin-bottom:6px;font-size:12px}
.tish-order-details [data-customer-count]:empty {display:none}
.tish-order-details fieldset {margin:0;padding:0;border:0}
.tish-order-details :is(input,select) {width:100%;min-height:42px;box-sizing:border-box;padding:6px 10px;border:1px solid #86b89b;border-radius:8px;background:#fff;color:inherit;font:inherit;font-size:16px}
#rbUnifiedEditBanner > div {display:flex;align-items:center;gap:6px}
#rbUnifiedEditBanner strong {flex:1;min-width:0;font-size:13px}
#rbUnifiedEditBanner strong {line-height:1.5}
#rbUnifiedEditBanner strong small {display:block;font-weight:400;font-size:11px}
#rbUnifiedEditBanner button {min-height:34px;padding:4px 10px;border:1px solid #86b89b;border-radius:7px;background:#fff;color:#166534;font:inherit;font-weight:700;cursor:pointer}
#rbUnifiedEditBanner button:disabled {opacity:.5;cursor:default}
#rbUnifiedEditBanner .tish-edit-save {width:100%;margin-top:6px;background:#166534;color:#fff;font-size:13px}
#rbUnifiedEditBanner p {margin:5px 0 0;color:#92400e}
#rbUnifiedEditBanner .tish-open-order-controls {margin-top:5px;gap:5px}
#rbUnifiedEditBanner .tish-open-order-controls button {flex:1;min-width:0;min-height:30px;padding:3px 6px;overflow-wrap:anywhere}
#rbUnifiedEditBanner .tish-open-order-controls [data-unified-channel] {flex:2;text-align:start}

#rbPosRoot .rb-cart-edit {padding:0;border:0;background:none;color:inherit;font:inherit;text-align:start;cursor:pointer;text-decoration:underline dotted;text-underline-offset:4px}
#rbPosRoot .rb-action-cancel svg {stroke:#b42318}

.rb-modal-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 11px;
}

.rb-field-wide {
    grid-column: 1 / -1;
}

.rb-field label {
    display: block;
    margin-bottom: 5px;
    color: var(--rb-muted);
    font-size: 9px;
    font-weight: 800;
}

.rb-file-control {
    padding-top: 7px;
}

.rb-textarea {
    height: auto;
    min-height: 75px;
    padding: 9px 10px;
    resize: vertical;
}

.rb-modal-foot {
    justify-content: flex-end;
    border-top: 1px solid var(--rb-border);
}

.rb-modal-total {
    margin-left: auto;
    text-align: right;
}

.rb-modal-total span,
.rb-modal-total strong {
    display: block;
}

.rb-modal-total span {
    color: var(--rb-muted);
    font-size: 8.5px;
}

.rb-modal-total strong {
    margin-top: 2px;
    color: var(--rb-orange);
    font-size: 14px;
    direction: ltr;
}

/* Drawer */
.rb-drawer-backdrop {
    position: fixed;
    inset: 0;
    z-index: 2147482100;
    background: rgba(15, 23, 42, .3);
    backdrop-filter: blur(2px);
}

.rb-drawer-backdrop[hidden] {
    display: none;
}

.rb-drawer {
    /* The drawer sits outside .rb-pos, so it needs its own theme tokens. */
    --rb-orange: var(--theme-accent, var(--gold, #C98516));
    --rb-text: var(--theme-text, var(--text-main, #172435));
    --rb-muted: var(--theme-text-muted, var(--text-muted, #687482));
    --rb-border: var(--theme-border, var(--border, #DDE2E7));
    --rb-bg: var(--theme-bg, var(--bg, #F5F6F8));
    --rb-white: var(--theme-surface, var(--card-bg, #FFFFFF));
    --rb-soft: color-mix(in srgb, var(--rb-white) 88%, var(--rb-bg) 12%);
    --rb-danger: var(--theme-danger, var(--error, #E22929));
    position: fixed;
    top: 0;
    right: 0;
    z-index: 2147482200;
    width: min(390px, 94vw);
    height: 100dvh;
    display: flex;
    flex-direction: column;
    color: var(--rb-text);
    background: var(--rb-white);
    border-left: 1px solid var(--rb-border);
    box-shadow: -22px 0 55px rgba(15, 23, 42, .16);
    transform: translateX(102%);
    transition: transform .2s ease;
    direction: rtl;
}

.rb-drawer.is-open {
    transform: translateX(0);
}

.rb-drawer-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
    padding: 15px;
    border-bottom: 1px solid var(--rb-border);
}

.rb-drawer-head h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 900;
}

.rb-drawer-head p {
    margin: 3px 0 0;
    color: var(--rb-muted);
    font-size: 12px;
}

.rb-drawer-head button {
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    padding: 0;
    color: var(--rb-muted);
    background: var(--rb-soft);
    border: 0;
    border-radius: 6px;
    font-size: 18px;
    cursor: pointer;
}

.rb-drawer-search {
    padding: 10px 12px;
    border-bottom: 1px solid var(--rb-border);
}

.rb-drawer-section {
    padding: 11px 12px;
    overflow: visible;
}

.rb-drawer-section:last-child {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
}

.rb-drawer-section-title {
    margin-bottom: 8px;
    color: var(--rb-muted);
    font-size: 12px;
    font-weight: 850;
}

.rb-server-order-card,
.rb-local-draft-card {
    display: block;
    margin-bottom: 7px;
    padding: 10px;
    color: var(--rb-text);
    background: var(--rb-white);
    border: 1px solid var(--rb-border);
    border-radius: 7px;
    text-decoration: none;
}

.rb-server-order-card:hover,
.rb-local-draft-card:hover {
    border-color: color-mix(in srgb, var(--rb-orange) 38%, var(--rb-border));
}

.rb-server-order-card summary {
    cursor: pointer;
    list-style-position: inside;
}

.rb-qr-order-items {
    margin: 10px 0 0;
    padding: 8px 18px 0 0;
    border-top: 1px solid var(--rb-border);
    font-size: 13px;
}

.rb-qr-order-open {
    display: inline-block;
    margin-top: 8px;
    color: var(--rb-orange);
    font-size: 13px;
    font-weight: 800;
}

.rb-server-order-card[hidden] {
    display: none;
}

.rb-server-order-top,
.rb-local-draft-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.rb-server-order-top strong,
.rb-local-draft-top strong {
    font-size: 14px;
    font-weight: 900;
}

.rb-server-order-top span,
.rb-local-draft-top span {
    padding: 2px 6px;
    color: var(--rb-muted);
    background: var(--rb-soft);
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
}

.rb-server-order-meta,
.rb-local-draft-meta {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-top: 7px;
    color: var(--rb-muted);
    font-size: 12px;
}

.rb-local-draft-actions {
    display: flex;
    gap: 6px;
    margin-top: 8px;
}

.rb-local-draft-actions button {
    min-height: 29px;
    padding: 0 9px;
    border-radius: 5px;
    font-size: 8px;
    font-weight: 800;
    cursor: pointer;
}

.rb-draft-restore {
    color: #fff;
    background: var(--rb-orange);
    border: 1px solid var(--rb-orange);
}

.rb-draft-delete {
    color: var(--rb-danger);
    background: color-mix(in srgb, var(--rb-danger) 8%, var(--rb-white));
    border: 1px solid color-mix(in srgb, var(--rb-danger) 25%, var(--rb-border));
}

.rb-drawer-empty {
    padding: 24px 10px;
    color: var(--rb-muted);
    text-align: center;
    font-size: 13px;
}

/* Cashier screen ergonomics: readable touch targets, independent scroll areas and safe heights. */
@media (min-width: 821px) {
    .rb-pos-workspace {
        padding: clamp(10px, 1.4vw, 20px);
    }
    .rb-pos-shell {
        grid-template-columns: minmax(0, 1fr) clamp(330px, 29vw, 420px);
        align-items: start;
    }
    .rb-order-panel {
        top: 8px;
        max-height: calc(100dvh - 16px);
        overflow-y: auto;
        scrollbar-width: thin;
    }
    .rb-products-panel {
        min-height: calc(100dvh - 110px);
    }
    .rb-product-grid {
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 175px), 1fr));
    }
    .rb-control, .rb-search, .rb-category-tab {
        min-height: 42px;
    }
    .rb-control, .rb-search input {
        font-size: 13px;
    }
}
@media (min-width: 821px) and (max-height: 760px) {
    .rb-pos-header { margin-bottom: 8px; }
    .rb-pos-workspace { padding: 8px 12px; }
    .rb-order-panel { max-height: calc(100dvh - 12px); }
    .rb-cart-scroll { min-height: 100px; max-height: 24dvh; }
}
@media (min-width: 821px) and (max-width: 1180px) {
    .rb-pos-shell { grid-template-columns: minmax(0, 1fr) 330px; }
    .rb-products-toolbar { grid-template-columns: minmax(150px, 1fr) 125px 125px; }
    .rb-product-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); }
    .rb-product-image { height: 116px; }
    .rb-product-card { min-height: 210px; }
}
@media (max-width: 820px) {
    .rb-pos { overflow-y: auto; overscroll-behavior: contain; }
    .rb-pos-header-actions .rb-btn { min-height: 42px; }
    .rb-product-card { min-height: 210px; }
    .rb-product-image { height: 120px; }
    .rb-control, .rb-search { min-height: 44px; }
    .rb-control, .rb-search input { font-size: 14px; }
}
@media (max-width: 560px) {
    .rb-product-grid { gap: 8px; }
    .rb-products-panel { padding: 10px; min-height: 0; }
    .rb-product-card { min-height: 188px; }
    .rb-product-image { height: 103px; }
}

/* Responsive */
@media (max-width: 1320px) {
    .rb-pos {
        grid-template-columns: 1fr;
    }

    .rb-pos-workspace {
        padding: 18px 16px 16px;
    }

    .rb-pos-shell {
        grid-template-columns: minmax(0, 1fr) 350px;
        gap: 12px;
    }

    .rb-product-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .rb-side-user {
        grid-template-columns: 28px minmax(0, 1fr);
    }
}

@media (max-width: 1080px) {
    .rb-pos {
        grid-template-columns: 1fr;
    }

    .rb-side-brand {
        justify-content: center;
        padding: 0;
    }

    .rb-side-brand > strong,
    .rb-side-user > div:last-child,
    .rb-side-link span,
    .rb-side-section {
        display: none;
    }

    .rb-side-user {
        display: flex;
        justify-content: center;
        padding-inline: 0;
    }

    .rb-side-link {
        justify-content: center;
        padding: 0;
    }

    .rb-pos-shell {
        grid-template-columns: minmax(0, 1fr) 330px;
    }

    .rb-product-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 820px) {
    .rb-pos {
        grid-template-columns: 1fr;
        overflow: auto;
    }

    .rb-pos-sidebar {
        display: none;
    }

    .rb-pos-workspace {
        height: auto;
        min-height: 100dvh;
        overflow: visible;
        padding: 12px;
    }

    .rb-pos-shell {
        grid-template-columns: 1fr;
    }

    .rb-order-panel {
        position: static;
        max-height: none;
    }

    .rb-pos-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .rb-pos-heading {
        text-align: right;
    }

    .rb-pos-header-actions {
        width: 100%;
        justify-content: flex-start;
    }

    .rb-products-toolbar {
        grid-template-columns: 1fr 1fr;
    }

    .rb-search-products {
        grid-column: 1 / -1;
    }

    .rb-product-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 560px) {
    .rb-pos-header-actions {
        display: grid;
        grid-template-columns: 1fr 1fr;
    }

    .rb-btn {
        width: 100%;
    }

    .rb-products-toolbar {
        grid-template-columns: 1fr;
    }

    .rb-search-products {
        grid-column: auto;
    }

    .rb-product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .rb-order-selects,
    .rb-modal-grid {
        grid-template-columns: 1fr;
    }

    .rb-field-wide {
        grid-column: auto;
    }

    .rb-order-actions {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
        padding-inline: 8px;
    }
    .rb-action {min-height:68px;padding:8px 3px}
    .rb-action-title {font-size:11px}
    .rb-action-subtitle {font-size:9px}

    .rb-modal-foot {
        align-items: stretch;
        flex-direction: column;
    }

    .rb-modal {
        align-items: end;
        padding: max(.5rem, env(safe-area-inset-top, 0px))
            max(.5rem, env(safe-area-inset-right, 0px))
            max(.5rem, env(safe-area-inset-bottom, 0px))
            max(.5rem, env(safe-area-inset-left, 0px));
    }

    .rb-modal-dialog {
        width: 100%;
        max-height: calc(100dvh - 1rem - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
        border-radius: 18px 18px 12px 12px;
    }

    .rb-modal-foot .rb-btn {
        min-height: 44px;
    }

    .rb-modal :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea) {
        min-height: 44px;
        font-size: 16px;
    }

    .rb-drawer-head button {
        min-width: 44px;
        min-height: 44px;
    }

    .rb-modal-total {
        margin-left: 0;
        margin-bottom: 4px;
    }
}
.rb-menu-management-link { color: var(--rb-orange); font-size: 11px; font-weight: 800; text-decoration: underline; }
.rb-menu-management-link:focus-visible { outline: 2px solid var(--rb-orange); outline-offset: 3px; }
/* Final viewport rules take precedence over legacy breakpoint selectors. */
@media (min-width: 821px) {
    .rb-product-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 175px), 1fr)); }
    .rb-order-panel { max-height: calc(100dvh - 16px); overflow-y: auto; top: 8px; }
}
@media (min-width: 821px) and (max-width: 1180px) {
    .rb-product-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 145px), 1fr)); }
}
@media (max-width: 820px) {
    .rb-pos-workspace { min-width: 0; width: 100%; }
    .rb-product-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
    .rb-product-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
/* Touch-first controls: avoid accidental adjacent quantity taps. */
.rb-pos .rb-qty-btn {width:44px;height:44px;min-width:44px;min-height:44px;font-size:20px;border-radius:12px;touch-action:manipulation}
.rb-pos .rb-qty-value {min-width:30px;font-size:15px}
.rb-pos .rb-add-note {min-height:44px;padding:8px 12px;font-size:12px;touch-action:manipulation}
.rb-pos .rb-cart-remove {min-width:44px;min-height:44px;display:grid;place-items:center;touch-action:manipulation}
.rb-pos .rb-more-details {min-height:44px;font-size:12px}
.rb-pos .rb-quick-cash-btn,.rb-pos .rb-quick-cash-expand{display:inline-flex;align-items:center;justify-content:center;min-height:44px;border:1px solid var(--rb-border);border-radius:9px;padding:8px 14px;margin-top:8px;background:var(--rb-orange-soft);color:var(--rb-text);font-weight:800;cursor:pointer}
.rb-pos .rb-quick-cash-expand{background:var(--rb-white)}
.rb-pos .rb-quick-cash-expand[hidden]{display:none!important}
.rb-pos #rbCheckoutModal.rb-quick-cash [data-quick-cash-optional]{display:none!important}
.rb-pos .rb-mobile-cart-bar{display:none}
@media(max-width:820px){
  .rb-pos .rb-mobile-cart-bar{position:fixed;bottom:0;left:0;right:0;z-index:900;display:grid;grid-template-columns:minmax(0,1fr) minmax(128px,36%);gap:10px;padding:10px 12px calc(10px + env(safe-area-inset-bottom,0px));background:var(--rb-white);border-top:1px solid var(--rb-border);box-shadow:0 -4px 18px rgba(0,0,0,.1);direction:rtl}
  .rb-pos .rb-mobile-cart-bar button{min-height:52px;border-radius:10px;padding:6px 12px;touch-action:manipulation;font-weight:850}
  .rb-pos .rb-mobile-cart-open{border:1px solid var(--rb-border);background:var(--rb-soft);color:var(--rb-text);display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
  .rb-pos .rb-mobile-cart-open small{font-size:11px}
  .rb-pos .rb-mobile-checkout{border:0;background:var(--rb-orange);color:#fff}
  .rb-pos .rb-mobile-checkout:disabled{opacity:.5;cursor:not-allowed}
  .rb-pos .rb-pos-workspace{padding-bottom:calc(100px + env(safe-area-inset-bottom,0px))}
  .rb-pos .rb-order-panel{scroll-margin-top:10px}
}
@media(max-width:390px){.rb-pos .rb-mobile-cart-bar{grid-template-columns:minmax(0,1fr) 118px;gap:6px;padding-inline:8px}.rb-pos .rb-mobile-cart-open small{display:none}}

/* ================================================================
   TISH POS FLUID WORKSPACE V1
   Presentation-only: keep existing business actions, theme, logo,
   order state, permissions, and administration layout untouched.
   ================================================================ */
.rb-pos {
    --rb-fluid-radius: clamp(14px, 1.35vw, 22px);
    --rb-fluid-shadow: 0 12px 35px color-mix(in srgb, var(--rb-text) 7%, transparent);
}
.rb-pos .rb-pos-workspace {
    padding: 0 16px 16px;
    background: linear-gradient(180deg, color-mix(in srgb, var(--rb-orange) 5%, var(--rb-bg)) 0, var(--rb-bg) 168px);
}
.rb-pos .rb-pos-header {
    direction: rtl;
    position: relative;
    min-height: 82px;
    margin: 0 -16px 14px;
    padding: 14px clamp(16px, 2vw, 30px);
    align-items: center;
    gap: 14px;
    background: linear-gradient(115deg,
        color-mix(in srgb, var(--rb-orange) 75%, #180b13),
        color-mix(in srgb, var(--rb-orange) 45%, #260e19) 58%,
        color-mix(in srgb, var(--rb-orange) 75%, #100b10));
    box-shadow: 0 8px 24px color-mix(in srgb, var(--rb-orange) 15%, transparent);
}
.rb-pos .rb-pos-heading {text-align:right;min-width:145px}
.rb-pos .rb-pos-heading h1 {color:#fff;font-size:clamp(18px,1.6vw,25px);letter-spacing:-.025em}
.rb-pos .rb-pos-breadcrumb {color:rgba(255,255,255,.78);font-size:11px;flex-wrap:wrap}
.rb-pos .rb-pos-header-actions {flex:1;gap:7px;flex-wrap:wrap}
.rb-pos .rb-pos-header-actions .rb-btn {
    min-height:42px;
    border-radius:12px;
    padding-inline:12px;
    font-size:12px;
    background:color-mix(in srgb, #fff 94%, var(--rb-orange) 6%);
    border-color:rgba(255,255,255,.30);
    box-shadow:0 3px 12px rgba(0,0,0,.07);
}
.rb-pos .rb-pos-header-actions .rb-btn-primary {
    color:#fff;
    background:var(--rb-orange);
    border-color:color-mix(in srgb, var(--rb-orange) 70%, white);
    font-weight:900;
}
.rb-pos .rb-pos-header-actions .rb-btn:focus-visible {outline:3px solid #fff;outline-offset:2px}
.rb-pos .rb-pos-shell {
    direction:ltr;
    grid-template-columns:minmax(0,1fr) clamp(365px,31%,500px);
    align-items:start;
    gap:14px;
}
.rb-pos .rb-products-panel,
.rb-pos .rb-order-panel {
    border:1px solid color-mix(in srgb, var(--rb-border) 60%, transparent);
    border-radius:var(--rb-fluid-radius);
    box-shadow:var(--rb-fluid-shadow);
    background:var(--rb-white);
}
.rb-pos .rb-products-panel {padding:clamp(12px,1.25vw,20px);min-height:0}
.rb-pos .rb-menu-panel-head {margin-bottom:10px}
.rb-pos .rb-menu-panel-head h2 {font-size:clamp(17px,1.5vw,23px)}
.rb-pos .rb-menu-panel-head p {font-size:12px}
.rb-pos .rb-products-toolbar {gap:8px;margin-bottom:10px}
.rb-pos .rb-search,
.rb-pos .rb-control {
    border-radius:11px;
    background:var(--rb-soft-2);
    border-color:color-mix(in srgb,var(--rb-border) 75%,transparent);
}
.rb-pos .rb-search:focus-within,
.rb-pos .rb-control:focus {
    border-color:var(--rb-orange);
    box-shadow:0 0 0 3px color-mix(in srgb,var(--rb-orange) 13%,transparent);
}
.rb-pos .rb-category-tabs {gap:7px;padding:2px 0 13px}
.rb-pos .rb-category-tab {
    min-height:36px;
    padding:0 12px;
    font-size:12px;
    border-radius:10px;
    white-space:nowrap;
}
.rb-pos .rb-category-tab.active {box-shadow:0 4px 13px color-mix(in srgb,var(--rb-orange) 22%,transparent)}
.rb-pos .rb-product-grid {
    grid-template-columns:repeat(auto-fill,minmax(min(100%,155px),1fr));
    gap:12px;
}
.rb-pos .rb-product-card {
    min-height:208px;
    border:1px solid color-mix(in srgb,var(--rb-border) 70%,transparent);
    border-radius:15px;
    box-shadow:0 2px 8px color-mix(in srgb,var(--rb-text) 4%,transparent);
    transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease;
}
.rb-pos .rb-product-card:hover {
    transform:translateY(-3px);
    box-shadow:0 10px 20px color-mix(in srgb,var(--rb-text) 11%,transparent);
}
.rb-pos .rb-product-image {
    height:118px;
    margin:6px 6px 0;
    padding:4px;
    border:0;
    border-radius:11px;
    overflow:hidden;
}
.rb-pos .rb-product-image img {object-fit:contain}
.rb-pos .rb-order-panel {
    position:sticky;
    top:12px;
    height:calc(100dvh - 112px);
    max-height:calc(100dvh - 112px);
    display:flex;
    flex-direction:column;
    overflow:hidden;
    direction:rtl;
}
.rb-pos .rb-order-top-controls {
    flex:0 0 auto;
    padding:14px 14px 10px;
    border-bottom:1px solid color-mix(in srgb,var(--rb-border) 65%,transparent);
}
.rb-pos .rb-order-card {
    min-height:0;
    flex:1 1 auto;
    display:flex;
    flex-direction:column;
    overflow:hidden;
}
.rb-pos .rb-order-title-row {padding:10px 14px 8px;flex:0 0 auto}
.rb-pos .rb-order-title-copy strong {font-size:14px}
.rb-pos .rb-order-status-pill {padding:6px 10px;font-size:11px}
.rb-pos .rb-cart-scroll {
    min-height:82px;
    max-height:none;
    flex:1 1 auto;
    overflow-y:auto;
    overscroll-behavior:contain;
    padding:0 14px;
}
.rb-pos .rb-cart-empty {min-height:160px}
.rb-pos .rb-more-details {flex:0 0 auto;margin-inline:12px;border-radius:10px}
.rb-pos .rb-summary {
    flex:0 0 auto;
    padding:10px 14px;
    background:color-mix(in srgb,var(--rb-orange) 3%,var(--rb-white));
}
.rb-pos .rb-summary-total {
    border-radius:11px;
    background:color-mix(in srgb,var(--rb-orange) 9%,var(--rb-white));
}
.rb-pos .rb-order-actions {
    direction:rtl;
    flex:0 0 auto;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:8px;
    padding:10px 12px 12px;
    background:var(--rb-white);
    border-top:1px solid color-mix(in srgb,var(--rb-border) 70%,transparent);
    box-shadow:0 -6px 15px color-mix(in srgb,var(--rb-text) 3%,transparent);
}
.rb-pos .rb-action {
    min-height:55px;
    padding:7px 6px;
    gap:3px;
    border-radius:12px;
}
.rb-pos .rb-action-title {font-size:12px}
.rb-pos .rb-action-subtitle {font-size:9px}
.rb-pos .rb-action svg {width:17px;height:17px;flex-basis:17px}
.rb-pos .rb-action-payment {box-shadow:0 5px 12px color-mix(in srgb,var(--rb-orange) 22%,transparent)}
.rb-pos .rb-action-print {box-shadow:0 5px 12px color-mix(in srgb,var(--rb-green) 17%,transparent)}
.rb-pos :is(button,a,input,select):focus-visible {outline:2px solid var(--rb-orange);outline-offset:2px}
@media(min-width:1500px) {
    .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr) clamp(440px,30%,530px)}
    .rb-pos .rb-product-grid{grid-template-columns:repeat(auto-fill,minmax(164px,1fr))}
    .rb-pos .rb-product-image{height:130px}
    .rb-pos .rb-product-card{min-height:220px}
}
@media(min-width:821px) and (max-height:790px) {
    .rb-pos .rb-pos-header{min-height:66px;margin-bottom:9px;padding-block:9px}
    .rb-pos .rb-order-panel{top:8px;height:calc(100dvh - 86px);max-height:calc(100dvh - 86px)}
    .rb-pos .rb-product-image{height:102px}
    .rb-pos .rb-product-card{min-height:190px}
    .rb-pos .rb-cart-scroll{min-height:65px}
    .rb-pos .rb-action{min-height:48px}
}
@media(min-width:821px) and (max-width:1180px) {
    .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr) 350px}
    .rb-pos .rb-product-grid{grid-template-columns:repeat(auto-fill,minmax(135px,1fr))}
}
@media(max-width:820px) {
    .rb-pos .rb-pos-workspace{padding:0 10px calc(100px + env(safe-area-inset-bottom,0px))}
    .rb-pos .rb-pos-header{margin:0 -10px 12px;padding:13px;min-height:0}
    .rb-pos .rb-pos-header-actions{justify-content:flex-start}
    .rb-pos .rb-pos-header-actions .rb-btn{min-height:42px}
    .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr);gap:12px}
    .rb-pos .rb-order-panel{position:static;top:auto;height:auto;max-height:none;overflow:visible}
    .rb-pos .rb-order-card{overflow:visible}
    .rb-pos .rb-cart-scroll{flex:none;min-height:120px;max-height:300px}
    .rb-pos .rb-product-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:9px}
    .rb-pos .rb-product-image{height:112px}
    .rb-pos .rb-product-card{min-height:194px}
    .rb-pos .rb-order-actions{position:static}
}
@media(max-width:560px) {
    .rb-pos .rb-pos-header-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
    .rb-pos .rb-pos-shell{gap:10px}
    .rb-pos .rb-products-panel{padding:10px}
    .rb-pos .rb-products-toolbar{grid-template-columns:1fr}
    .rb-pos .rb-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .rb-pos .rb-product-image{height:104px}
    .rb-pos .rb-product-card{min-height:185px}
    .rb-pos .rb-action{min-height:64px}
}
@media(prefers-reduced-motion:reduce) {
    .rb-pos .rb-product-card,
    .rb-pos .rb-btn,
    .rb-pos .rb-action {transition:none!important;transform:none!important}
}


/* TISH REFERENCE STRUCTURAL REDESIGN V2 — confined to cashier screen */
.rb-pos .rb-pos-workspace{padding:0 18px 110px;background:linear-gradient(180deg,color-mix(in srgb,var(--rb-orange) 6%,var(--rb-bg)),var(--rb-bg) 230px)}
.rb-pos .rb-pos-header{margin:0 -18px 0;padding:12px 22px;min-height:82px;display:flex;align-items:center;justify-content:space-between;gap:22px;direction:ltr;border:0;border-radius:0 0 20px 20px}
.rb-pos .rb-pos-brand{flex:0 0 clamp(100px,12vw,160px);display:flex;align-items:center;justify-content:center;min-width:0;height:62px}
.rb-pos .rb-pos-brand-logo{display:block;max-width:100%;max-height:62px;width:auto;height:auto;object-fit:contain;filter:drop-shadow(0 4px 8px rgba(0,0,0,.14))}
.rb-pos .rb-pos-brand-fallback{color:#fff;font-size:17px;font-weight:900;text-align:center;direction:rtl}
.rb-pos .rb-pos-heading{margin-inline:auto;text-align:center;direction:rtl}
.rb-pos .rb-pos-heading h1{font-size:clamp(20px,1.65vw,28px);color:#fff}
.rb-pos .rb-pos-breadcrumb{justify-content:center}
.rb-pos .rb-pos-live-context{flex:0 0 auto;display:flex;align-items:center;gap:9px;direction:rtl;color:#fff}
.rb-pos .rb-pos-live-context strong{display:block;font-size:13px;font-weight:900}
.rb-pos .rb-pos-live-context small{display:block;font-size:11px;color:rgba(255,255,255,.8)}
.rb-pos .rb-pos-context-dot{width:10px;height:10px;border-radius:50%;background:#37d272;box-shadow:0 0 0 4px rgba(55,210,114,.15)}
.rb-pos .rb-pos-quickbar{position:relative;min-height:68px;padding:11px 3px 14px;display:flex;align-items:center;justify-content:center;direction:rtl}
.rb-pos .rb-pos-header-actions{flex:0 1 auto;justify-content:center;gap:9px}
.rb-pos .rb-pos-header-actions .rb-btn{min-height:44px;padding:0 18px;border-radius:12px;font-size:12px;box-shadow:0 2px 9px color-mix(in srgb,var(--rb-text) 6%,transparent)}
.rb-pos .rb-pos-header-actions #rbNewOrderBtn{order:-1;min-width:150px}
.rb-pos .rb-pos-shell{direction:ltr;grid-template-columns:minmax(0,1fr) clamp(390px,31%,520px);gap:15px;align-items:stretch}
.rb-pos .rb-products-panel{padding:14px 14px 18px;border-radius:21px}
.rb-pos .rb-menu-panel-head{display:flex;align-items:center;gap:14px;direction:ltr}
.rb-pos .rb-menu-panel-head>div:not(.rb-menu-view-switch){direction:rtl;flex:1;min-width:0}
.rb-pos .rb-menu-panel-head h2{font-size:22px;margin-block:3px}
.rb-pos .rb-menu-panel-head p{display:none}
.rb-pos .rb-menu-view-switch{display:flex;gap:3px;flex:0 0 auto;padding:4px;border:1px solid var(--rb-border);border-radius:12px;background:var(--rb-soft)}
.rb-pos .rb-menu-view-btn{width:35px;height:35px;padding:0;border:0;border-radius:9px;background:transparent;color:var(--rb-muted);cursor:pointer;font-size:22px;line-height:1}
.rb-pos .rb-menu-view-btn.is-active{background:var(--rb-orange);color:#fff;box-shadow:0 3px 7px color-mix(in srgb,var(--rb-orange) 19%,transparent)}
.rb-pos .rb-products-toolbar{grid-template-columns:minmax(160px,1fr) 148px 120px}
.rb-pos .rb-category-tabs{padding:7px 0 13px;margin:0 0 8px;border-top:1px solid color-mix(in srgb,var(--rb-border) 50%,transparent)}
.rb-pos .rb-category-tab{font-size:12px;min-height:38px}
.rb-pos .rb-product-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,153px),1fr));gap:13px}
.rb-pos .rb-product-card{min-height:215px;border-radius:16px}
.rb-pos .rb-product-image{height:130px}
.rb-pos .rb-order-panel{top:10px;height:calc(100dvh - 185px);max-height:calc(100dvh - 185px);border-radius:21px}
.rb-pos .rb-order-title-row{order:-2;padding:15px 14px 11px}
.rb-pos .rb-order-top-controls{order:-1;border-bottom:0;padding:5px 14px 12px}
.rb-pos .rb-existing-search{margin-bottom:8px}
.rb-pos .rb-order-selects{gap:9px}
.rb-pos .rb-cart-scroll{min-height:90px}
.rb-pos .rb-summary{margin-top:auto}
.rb-pos .rb-summary-total strong{font-size:clamp(20px,1.8vw,27px)}
.rb-pos .rb-order-actions{position:fixed;bottom:0;left:0;right:0;width:100%;z-index:40;display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:9px 18px calc(9px + env(safe-area-inset-bottom,0px));border:1px solid color-mix(in srgb,var(--rb-orange) 13%,var(--rb-border));border-radius:18px 18px 0 0;background:var(--rb-white);box-shadow:0 -8px 24px rgba(0,0,0,.07);direction:rtl}
.rb-pos .rb-order-actions .rb-action{flex:1 1 0;min-width:0;min-height:57px;max-width:270px;flex-direction:row;gap:8px;border-radius:12px;font-size:12px}
.rb-pos .rb-order-actions .rb-action-payment{flex:1.5 1 0;max-width:420px;order:-2}
.rb-pos .rb-order-actions .rb-action-print{order:-1}
.rb-pos .rb-order-actions .rb-action-title{font-size:clamp(11px,.9vw,14px)}
.rb-pos .rb-order-actions .rb-action-subtitle{display:none}
.rb-pos .rb-order-actions .rb-action svg{width:19px;height:19px;flex:0 0 19px}
.rb-pos .rb-product-grid.rb-list-view{grid-template-columns:repeat(2,minmax(0,1fr))}
.rb-pos .rb-product-grid.rb-list-view .rb-product-card{min-height:105px;display:grid;grid-template-columns:105px minmax(0,1fr)}
.rb-pos .rb-product-grid.rb-list-view .rb-product-image{grid-row:1 / span 4;width:95px;height:90px;margin:7px;align-self:center}
.rb-pos .rb-product-grid.rb-list-view .rb-product-card>*:not(.rb-product-image){min-width:0}
@media(max-width:1280px) and (min-width:821px){
 .rb-pos .rb-pos-header{gap:10px}
 .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr) 355px}
 .rb-pos .rb-products-toolbar{grid-template-columns:minmax(160px,1fr) 125px}
 .rb-pos .rb-products-toolbar #rbBrandSelect{display:none}
 .rb-pos .rb-product-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,135px),1fr))}
 .rb-pos .rb-product-image{height:112px}
 .rb-pos .rb-order-actions .rb-action{max-width:none}
}
@media(max-height:760px) and (min-width:821px){
 .rb-pos .rb-pos-header{min-height:67px;padding-block:6px}
 .rb-pos .rb-pos-quickbar{min-height:56px;padding-block:7px}
 .rb-pos .rb-order-panel{height:calc(100dvh - 146px);max-height:calc(100dvh - 146px)}
 .rb-pos .rb-product-image{height:100px}
 .rb-pos .rb-product-card{min-height:190px}
 .rb-pos .rb-order-actions .rb-action{min-height:48px}
}
@media(max-width:820px){
 .rb-pos .rb-pos-workspace{padding:0 10px calc(110px + env(safe-area-inset-bottom,0px))}
 .rb-pos .rb-pos-header{margin:0 -10px;min-height:70px;padding:10px;flex-wrap:wrap;gap:8px}
 .rb-pos .rb-pos-brand{flex-basis:90px;height:42px}
 .rb-pos .rb-pos-brand-logo{max-height:42px}
 .rb-pos .rb-pos-heading{text-align:right;flex:1}
 .rb-pos .rb-pos-breadcrumb{justify-content:flex-start}
 .rb-pos .rb-pos-live-context{display:none}
 .rb-pos .rb-pos-quickbar{padding:8px 0;overflow-x:auto;justify-content:flex-start}
 .rb-pos .rb-pos-header-actions{flex-wrap:nowrap;justify-content:flex-start}
 .rb-pos .rb-pos-header-actions .rb-btn{flex:0 0 auto;min-width:max-content}
 .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr)}
 .rb-pos .rb-order-panel{position:static;height:auto;max-height:none}
 .rb-pos .rb-order-card{overflow:visible}
 .rb-pos .rb-order-actions{position:static;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));padding:10px;border-radius:13px}
 .rb-pos .rb-order-actions .rb-action{max-width:none;width:100%;min-height:60px}
 .rb-pos .rb-product-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
 .rb-pos .rb-product-grid.rb-list-view{grid-template-columns:1fr}
}
@media(max-width:560px){
 .rb-pos .rb-pos-heading h1{font-size:17px}
 .rb-pos .rb-products-toolbar{grid-template-columns:1fr}
 .rb-pos .rb-products-toolbar #rbBrandSelect{display:block}
 .rb-pos .rb-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
 .rb-pos .rb-product-image{height:105px}
 .rb-pos .rb-menu-panel-head h2{font-size:17px}
 .rb-pos .rb-menu-view-btn{width:31px;height:31px}
}


/* TISH REFERENCE FINAL ALIGNMENT V3 — match the approved screenshot.
   Keep all existing data bindings and POS financial workflows untouched. */
@media(min-width:1281px){
 .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr) clamp(460px,31%,520px)}
 .rb-pos .rb-product-grid{grid-template-columns:repeat(5,minmax(0,1fr));gap:11px}
 .rb-pos .rb-product-image{height:clamp(118px,9vw,155px)}
 .rb-pos .rb-product-card{min-height:221px}
}
.rb-pos .rb-pos-header{background:linear-gradient(110deg,color-mix(in srgb,var(--rb-orange) 75%,#31090e),color-mix(in srgb,var(--rb-orange) 45%,#17090e) 49%,color-mix(in srgb,var(--rb-orange) 85%,#29070c))}
.rb-pos .rb-pos-brand{flex-basis:clamp(95px,9vw,140px)}
.rb-pos .rb-pos-heading{margin-inline:0;order:2}
.rb-pos .rb-pos-live-context{order:1;margin-inline:auto;min-width:110px}
.rb-pos .rb-pos-header{justify-content:space-between}
.rb-pos .rb-pos-heading h1{font-size:clamp(21px,1.7vw,29px)}
.rb-pos .rb-pos-quickbar{padding-block:11px}
.rb-pos .rb-pos-header-actions #rbNewOrderBtn{order:-1}
.rb-pos .rb-menu-location-pill{display:none}
.rb-pos .rb-menu-panel-head{margin-bottom:12px;justify-content:space-between}
.rb-pos .rb-menu-panel-head h2{margin:0;font-size:22px}
.rb-pos .rb-menu-kicker{font-size:12px}
.rb-pos .rb-product-info{padding:8px 10px 10px}
.rb-pos .rb-product-name{font-size:13px;min-height:29px;line-height:1.45}
.rb-pos .rb-product-description{display:none}
.rb-pos .rb-product-bottom{margin-top:7px;padding-top:7px}
.rb-pos .rb-product-plus{width:31px;height:31px;flex-basis:31px;border-radius:50%;font-size:19px}
.rb-pos .rb-product-price{font-size:15px}
.rb-pos .rb-product-card{border-radius:14px}
.rb-pos .rb-product-image{border-radius:12px;margin:5px 5px 0;padding:3px;background:color-mix(in srgb,var(--rb-orange) 6%,var(--rb-white))}
.rb-pos .rb-order-panel{height:calc(100dvh - 186px);max-height:calc(100dvh - 186px)}
.rb-pos .rb-order-title-row{padding:13px 15px 9px}
.rb-pos .rb-order-title-copy strong{font-size:16px}
.rb-pos .rb-order-status-pill{font-size:12px}
.rb-pos .rb-order-top-controls{padding:8px 15px}
.rb-pos .rb-existing-search{height:42px}
.rb-pos .rb-order-selects .rb-control{min-height:44px}
.rb-pos .rb-cart-scroll{padding:0 15px;min-height:76px}
.rb-pos .rb-cart-item{
 display:grid;
 grid-template-columns:minmax(0,1fr) auto;
 column-gap:10px;
 align-items:center;
 padding:9px 0;
 min-height:71px;
 border-color:color-mix(in srgb,var(--rb-border) 75%,transparent);
}
.rb-pos .rb-cart-item-head{display:flex;align-items:center;flex-direction:row;gap:10px;min-width:0;direction:rtl}
.rb-pos .rb-cart-item-name{flex:1;min-width:0;text-align:right;direction:rtl}
.rb-pos .rb-cart-item-name strong{font-size:12px;line-height:1.5;text-align:right}
.rb-pos .rb-cart-options{font-size:10px}
.rb-pos .rb-cart-item-price-line{font-size:10px;justify-content:flex-start;margin-top:3px}
.rb-pos .rb-cart-remove{flex:0 0 35px;width:35px;min-width:35px;height:35px;min-height:35px;border-radius:11px;order:3}
.rb-pos .rb-cart-item-foot{margin:0;display:flex;gap:7px;align-items:center;flex-direction:column;justify-content:center}
.rb-pos .rb-qty-control{gap:5px}
.rb-pos .rb-cart-item .rb-qty-btn{width:35px;height:35px;min-width:35px;min-height:35px;font-size:18px;border-radius:10px}
.rb-pos .rb-qty-value{min-width:19px;font-size:13px}
.rb-pos .rb-cart-item .rb-add-note{min-height:25px;padding:2px 8px;border-radius:7px;font-size:10px}
.rb-pos .rb-item-note-wrap{grid-column:1/-1;margin-top:6px}
.rb-pos .rb-more-details{min-height:40px;margin-top:0}
.rb-pos .rb-summary{padding:10px 15px}
.rb-pos .rb-summary-row{font-size:12px}
.rb-pos .rb-summary-total{padding:9px 12px}
.rb-pos .rb-summary-total strong{font-size:25px}
.rb-pos .rb-order-actions{
 display:flex;
 align-items:stretch;
 justify-content:flex-start;
 gap:10px;
 padding:10px 16px calc(10px + env(safe-area-inset-bottom,0px));
}
.rb-pos .rb-order-actions .rb-action{flex:1 1 0;max-width:none;min-height:58px;min-width:0}
.rb-pos .rb-order-actions .rb-action-payment{flex:1.55 1 0;max-width:none;order:-2}
.rb-pos .rb-order-actions .rb-action-print{flex:1.1 1 0;order:-1}
.rb-pos .rb-order-actions .rb-action-title{font-size:clamp(12px,1vw,16px)}
.rb-pos .rb-order-actions .rb-action-subtitle{display:none}
.rb-pos .rb-product-grid.rb-list-view{grid-template-columns:repeat(2,minmax(0,1fr))}
@media(min-width:821px) and (max-width:1280px){
 .rb-pos .rb-product-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
 .rb-pos .rb-cart-item{column-gap:6px}
 .rb-pos .rb-cart-item .rb-qty-btn{width:32px;height:32px;min-height:32px;min-width:32px}
 .rb-pos .rb-cart-remove{width:32px;height:32px;min-width:32px;min-height:32px}
 .rb-pos .rb-product-grid.rb-list-view{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:820px){
 .rb-pos .rb-product-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
 .rb-pos .rb-cart-item{grid-template-columns:minmax(0,1fr) auto}
 .rb-pos .rb-order-panel{height:auto;max-height:none}
 .rb-pos .rb-order-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));position:static;padding:10px}
 .rb-pos .rb-order-actions .rb-action{width:100%}
 .rb-pos .rb-product-grid.rb-list-view{grid-template-columns:1fr}
}
@media(max-width:560px){
 .rb-pos .rb-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
 .rb-pos .rb-cart-item{grid-template-columns:minmax(0,1fr)}
 .rb-pos .rb-cart-item-foot{flex-direction:row;justify-content:space-between;margin-top:6px}
 .rb-pos .rb-order-actions{grid-template-columns:repeat(2,minmax(0,1fr))}
}

/* Split payment eligibility is visible even when the panel is locked. */
.rb-pos #rbSplitTenderOption .rb-payment-method-warning{margin-top:9px;font-size:12px;line-height:1.75}
.rb-pos #rbSplitTenderOption .rb-split-hint{display:block;margin-top:7px;color:var(--rb-muted);font-size:11px}
.rb-pos #rbSplitTenderOption input:disabled{cursor:not-allowed}
.rb-pos #rbSplitTenderOption a{color:var(--rb-orange);font-weight:900}


/* TISH POS MODAL DESIGN SYSTEM V1 — scoped to cashier, no workflow changes. */
.rb-pos .rb-modal{
    padding:clamp(10px,2vw,28px);
    direction:rtl;
}
.rb-pos .rb-modal-backdrop{
    background:rgba(27,14,24,.52);
    -webkit-backdrop-filter:blur(5px);
    backdrop-filter:blur(5px);
}
.rb-pos .rb-modal-dialog{
    width:min(760px,calc(100vw - 28px));
    max-height:min(89dvh,920px);
    display:flex;
    flex-direction:column;
    overflow:hidden;
    border:1px solid color-mix(in srgb,var(--rb-orange) 15%,#e6e1e4);
    border-radius:22px;
    background:var(--rb-white);
    box-shadow:0 30px 90px rgba(24,5,15,.25),0 4px 16px rgba(24,5,15,.08);
}
.rb-pos .rb-modal-dialog.rb-confirm-dialog{width:min(470px,calc(100vw - 28px))}
.rb-pos .rb-modal-dialog.rb-draft-preview-dialog{width:min(710px,calc(100vw - 28px))}
.rb-pos .rb-modal-dialog.rb-quick-customer-dialog{width:min(790px,calc(100vw - 28px))}
.rb-pos .rb-modal-head{
    position:relative;
    flex:0 0 auto;
    min-height:76px;
    padding:18px 24px;
    flex-direction:row;
    justify-content:space-between;
    gap:15px;
    border-bottom:1px solid color-mix(in srgb,var(--rb-orange) 13%,var(--rb-border));
    background:linear-gradient(115deg,color-mix(in srgb,var(--rb-orange) 8%,#fff) 0%,#fff 63%);
}
.rb-pos .rb-modal-head:before{
    content:"";
    position:absolute;
    right:0;
    top:14px;
    bottom:14px;
    width:4px;
    background:var(--rb-orange);
    border-radius:4px 0 0 4px;
}
.rb-pos .rb-modal-head h2{
    color:var(--rb-text);
    font-size:clamp(17px,1.45vw,22px);
    letter-spacing:-.025em;
    font-weight:900;
    line-height:1.5;
}
.rb-pos .rb-modal-head p{font-size:12px;line-height:1.7;margin-top:4px}
.rb-pos .rb-modal-close{
    width:39px;height:39px;flex:0 0 39px;
    border:1px solid color-mix(in srgb,var(--rb-border) 85%,transparent);
    border-radius:12px;
    background:#fff;
    color:var(--rb-muted);
    font-size:23px;
    line-height:1;
    transition:background .16s ease,color .16s ease,border-color .16s ease;
}
.rb-pos .rb-modal-close:hover{background:color-mix(in srgb,var(--rb-orange) 8%,#fff);color:var(--rb-orange);border-color:var(--rb-orange)}
.rb-pos .rb-modal-body{
    flex:1 1 auto;
    min-height:0;
    overflow-y:auto;
    overscroll-behavior:contain;
    padding:20px 24px;
    line-height:1.75;
    scrollbar-width:thin;
    scrollbar-color:color-mix(in srgb,var(--rb-orange) 25%,#ddd) transparent;
}
.rb-pos .rb-modal-grid{gap:15px}
.rb-pos .rb-modal .rb-field label,
.rb-pos .rb-modal label:not(.rb-split-toggle):not(.rb-split-confirm){
    font-size:12px;
    line-height:1.5;
    font-weight:800;
    color:var(--rb-text);
}
.rb-pos .rb-modal .rb-control,
.rb-pos .rb-modal :is(input:not([type=checkbox]):not([type=radio]):not([type=hidden]),select,textarea){
    border-radius:11px;
    min-height:44px;
    font-size:13px;
    transition:border-color .16s ease,box-shadow .16s ease;
}
.rb-pos .rb-modal .rb-control:focus{
    border-color:var(--rb-orange);
    outline:0;
    box-shadow:0 0 0 3px color-mix(in srgb,var(--rb-orange) 12%,transparent);
}
.rb-pos .rb-modal .rb-field-hint{font-size:11px;line-height:1.65;color:var(--rb-muted)}
.rb-pos .rb-modal-foot{
    flex:0 0 auto;
    min-height:77px;
    gap:10px;
    padding:14px 24px;
    border-top:1px solid color-mix(in srgb,var(--rb-border) 72%,transparent);
    background:#fff;
    box-shadow:0 -6px 24px rgba(26,15,20,.035);
    flex-wrap:wrap;
}
.rb-pos .rb-modal-foot .rb-btn{
    min-height:43px;
    padding:9px 18px;
    border-radius:11px;
    font-weight:900;
    font-size:13px;
}
.rb-pos .rb-modal-foot .rb-btn-primary{box-shadow:0 5px 13px color-mix(in srgb,var(--rb-orange) 18%,transparent)}
.rb-pos .rb-modal-total strong{font-size:21px}
.rb-pos .rb-modal-dialog .rb-split-part{
    border-radius:13px;
    border-color:color-mix(in srgb,var(--rb-border) 85%,transparent);
    background:color-mix(in srgb,var(--rb-orange) 2%,#fff);
}
.rb-pos #rbDraftPreviewBody > p:first-child{
    display:flex;
    align-items:center;
    margin:0 0 14px;
    padding:10px 13px;
    border:1px solid color-mix(in srgb,var(--rb-orange) 14%,var(--rb-border));
    border-radius:12px;
    background:color-mix(in srgb,var(--rb-orange) 5%,#fff);
    color:var(--rb-text);
    font-size:12px;
    font-weight:800;
}
.rb-pos #rbDraftPreviewBody > p:not(:first-child){
    padding:3px 0;
    margin:6px 0;
    color:var(--rb-text);
    font-size:13px;
}
.rb-pos .rb-draft-preview-items{
    display:grid;
    grid-template-columns:minmax(0,1fr);
    gap:9px;
    margin:16px 0 4px;
    padding:0;
}
.rb-pos .rb-draft-preview-items li{
    position:relative;
    display:block;
    min-width:0;
    margin:0;
    padding:14px 17px;
    border:1px solid color-mix(in srgb,var(--rb-border) 75%,transparent);
    border-radius:13px;
    background:#fff;
    color:var(--rb-text);
    font-size:14px;
    font-weight:800;
    line-height:1.65;
    box-shadow:0 3px 12px rgba(24,5,15,.035);
}
.rb-pos .rb-draft-preview-items li:before{
    content:"";
    position:absolute;
    right:0;top:12px;bottom:12px;
    width:3px;border-radius:4px;
    background:var(--rb-orange);
}
.rb-pos .rb-draft-preview-items li small{
    display:block;
    font-size:11px;
    font-weight:500;
    color:var(--rb-muted);
    margin-top:4px;
}
.rb-pos .rb-draft-preview-items li .rb-control{margin-top:4px}
.rb-pos #rbDraftCancelReasonGroup{
    margin:0 24px 16px;
    border-radius:12px;
    background:color-mix(in srgb,var(--rb-orange) 5%,#fff);
}
.rb-pos #rbDraftCancelReasonGroup label{display:block;font-size:12px;font-weight:800;margin-bottom:6px}
.rb-pos #rbDraftPreviewModal .rb-modal-foot{justify-content:flex-start}
.rb-pos #rbDraftPreviewModal .rb-modal-foot [data-close-draft-preview]{margin-inline-start:auto}
.rb-pos .rb-modal [hidden],.rb-pos .rb-modal-dialog [hidden]{display:none!important}
@media(max-width:600px){
 .rb-pos .rb-modal{padding:8px;align-items:end}
 .rb-pos .rb-modal-dialog,
 .rb-pos .rb-modal-dialog.rb-draft-preview-dialog,
 .rb-pos .rb-modal-dialog.rb-quick-customer-dialog{
    width:100%;
    max-height:calc(100dvh - 16px - env(safe-area-inset-bottom,0px));
    border-radius:18px 18px 12px 12px;
 }
 .rb-pos .rb-modal-head{min-height:66px;padding:13px 15px}
 .rb-pos .rb-modal-body{padding:15px}
 .rb-pos .rb-modal-grid,.rb-pos .rb-quick-customer-fields{grid-template-columns:1fr}
 .rb-pos .rb-modal-foot{padding:12px 15px;gap:8px;flex-direction:row;align-items:stretch}
 .rb-pos .rb-modal-foot .rb-btn{flex:1 1 135px;min-width:0}
 .rb-pos #rbDraftPreviewBody>.rb-draft-preview-items{margin-top:12px}
 .rb-pos #rbDraftCancelReasonGroup{margin:0 15px 12px}
}
@media(prefers-reduced-motion:reduce){
 .rb-pos .rb-modal *{transition:none!important;animation:none!important}
}


/* TISH POS UNIFIED DRAWER DESIGN V2
   Shared, responsive drawer presentation for invoices, drafts, QR, and orders.
   Changes visual behavior only; retains existing actions and server data. */
.rb-drawer{
    width:min(470px,96vw);
    border-left:1px solid color-mix(in srgb,var(--rb-orange) 16%,var(--rb-border));
    background:var(--rb-white);
    box-shadow:-30px 0 90px rgba(27,9,19,.22);
    transition:transform .22s cubic-bezier(.2,.8,.2,1);
}
.rb-drawer-backdrop{
    background:rgba(27,14,24,.50);
    -webkit-backdrop-filter:blur(5px);
    backdrop-filter:blur(5px);
}
.rb-drawer-head{
    position:relative;
    align-items:center;
    flex:0 0 auto;
    min-height:94px;
    padding:21px 23px;
    gap:16px;
    background:linear-gradient(115deg,color-mix(in srgb,var(--rb-orange) 8%,#fff),#fff 68%);
    border-bottom:1px solid color-mix(in srgb,var(--rb-orange) 13%,var(--rb-border));
}
.rb-drawer-head:before{
    content:"";
    position:absolute;right:0;top:20px;bottom:20px;
    width:4px;border-radius:4px 0 0 4px;background:var(--rb-orange);
}
.rb-drawer-head h3{font-size:clamp(18px,1.4vw,22px);line-height:1.5;letter-spacing:-.02em;color:var(--rb-text)}
.rb-drawer-head p{font-size:12px;line-height:1.6;margin-top:5px;max-width:340px}
.rb-drawer-head button{
    flex:0 0 39px;
    width:39px;height:39px;
    border:1px solid color-mix(in srgb,var(--rb-border) 80%,transparent);
    border-radius:12px;background:#fff;
    color:var(--rb-muted);font-size:22px;
    transition:background .16s ease,color .16s ease,border-color .16s ease;
}
.rb-drawer-head button:hover{
    color:var(--rb-orange);
    border-color:var(--rb-orange);
    background:color-mix(in srgb,var(--rb-orange) 8%,#fff);
}
.rb-drawer-search{
    padding:16px 20px;
    flex:0 0 auto;
    border-bottom:1px solid color-mix(in srgb,var(--rb-border) 68%,transparent);
    background:#fff;
}
.rb-drawer-search .rb-search{
    display:flex;
    align-items:center;
    min-height:46px;
    padding:0 12px;
    border:1px solid color-mix(in srgb,var(--rb-border) 90%,transparent);
    border-radius:12px;
    background:color-mix(in srgb,var(--rb-orange) 2%,#fff);
    transition:border-color .16s ease,box-shadow .16s ease;
}
.rb-drawer-search .rb-search:focus-within{
    border-color:var(--rb-orange);
    box-shadow:0 0 0 3px color-mix(in srgb,var(--rb-orange) 11%,transparent);
}
.rb-drawer-search .rb-search input{
    border:0;outline:0;box-shadow:none;background:transparent;
    min-height:44px;width:100%;font-size:13px;
}
.rb-drawer-section{
    padding:16px 20px 6px;
    min-width:0;
    background:var(--rb-white);
}
.rb-drawer-section:last-child{
    flex:1 1 auto;min-height:0;overflow-y:auto;
    overscroll-behavior:contain;scrollbar-width:thin;
    scrollbar-color:color-mix(in srgb,var(--rb-orange) 20%,#ddd) transparent;
    padding-bottom:22px;
}
.rb-drawer-section-title{
    font-size:13px;
    font-weight:900;
    color:var(--rb-text);
    margin:0 0 12px;
    line-height:1.5;
}
.rb-server-order-wrapper{
    min-width:0;
    margin-bottom:11px;
    border:1px solid color-mix(in srgb,var(--rb-border) 82%,transparent);
    border-radius:15px;
    overflow:hidden;
    background:#fff;
    box-shadow:0 3px 13px rgba(31,10,22,.035);
}
.rb-server-order-card,.rb-local-draft-card{
    display:block;
    min-width:0;
    margin:0 0 10px;
    padding:15px 16px;
    border:1px solid color-mix(in srgb,var(--rb-border) 76%,transparent);
    border-radius:14px;
    background:#fff;
    box-shadow:0 3px 13px rgba(31,10,22,.035);
    color:var(--rb-text);
    text-decoration:none;
    transition:box-shadow .17s ease,border-color .17s ease,transform .17s ease;
}
.rb-server-order-wrapper>.rb-server-order-card{
    margin:0;border:0;border-radius:0;box-shadow:none;
}
.rb-server-order-card:hover,.rb-local-draft-card:hover{
    transform:translateY(-1px);
    border-color:color-mix(in srgb,var(--rb-orange) 45%,var(--rb-border));
    box-shadow:0 7px 18px rgba(31,10,22,.075);
}
.rb-server-order-card:focus-visible,.rb-local-draft-card:focus-visible{
    outline:2px solid var(--rb-orange);outline-offset:2px;
}
.rb-server-order-top,.rb-local-draft-top{gap:12px;align-items:center}
.rb-server-order-top strong,.rb-local-draft-top strong{
    font-size:14px;font-weight:900;line-height:1.5;
    overflow-wrap:anywhere;
}
.rb-server-order-top span,.rb-local-draft-top span{
    border:1px solid color-mix(in srgb,var(--rb-orange) 11%,transparent);
    border-radius:8px;
    padding:5px 9px;
    background:color-mix(in srgb,var(--rb-orange) 5%,#fff);
    color:var(--rb-muted);
    font-size:10px;
    white-space:nowrap;
}
.rb-server-order-meta,.rb-local-draft-meta{
    margin-top:9px;
    gap:7px 12px;
    line-height:1.7;
    font-size:11px;
    color:var(--rb-muted);
}
.rb-server-order-meta span,.rb-local-draft-meta span{overflow-wrap:anywhere}
.rb-drawer .rb-reprint-link,
.rb-drawer .rb-queued-cancel-trigger{
    min-height:42px;
    margin:0 12px 10px;
    padding:9px 12px;
    display:flex;align-items:center;justify-content:center;
    border-radius:10px;
    font-size:12px;
    box-shadow:none;
}
.rb-drawer .rb-reprint-link{
    color:var(--rb-orange);
    background:color-mix(in srgb,var(--rb-orange) 6%,#fff);
}
.rb-drawer .rb-queued-cancel-trigger{
    border-color:color-mix(in srgb,var(--rb-danger) 25%,var(--rb-border));
    color:var(--rb-danger);
    background:color-mix(in srgb,var(--rb-danger) 5%,#fff);
}
.rb-qr-order-items{margin:10px 0 0;padding:10px 15px 0 0;font-size:12px;line-height:1.8}
.rb-qr-order-open{font-size:12px;font-weight:900}
.rb-local-draft-actions{gap:8px;margin-top:12px;flex-wrap:wrap}
.rb-local-draft-actions button,.rb-drawer .rb-load-more{
    min-height:40px;padding:8px 13px;
    border-radius:10px;font-size:12px;font-weight:850;
    cursor:pointer;
}
.rb-drawer .rb-load-more{
    display:block;width:100%;margin:12px 0;
    border:1px solid var(--rb-border);
    background:var(--rb-soft);color:var(--rb-text);
}
.rb-drawer .rb-load-more[hidden]{display:none}
.rb-receipt-filters:not([hidden]){display:grid;gap:7px;margin:8px 0 10px}
.rb-receipt-filters>div:not([hidden]){display:flex;gap:6px;flex-wrap:wrap}
.rb-receipt-filters button{flex:1 1 auto;min-height:40px;padding:6px 10px;border:1px solid var(--rb-border);border-radius:9px;background:#fff;color:var(--rb-text);font:inherit;font-size:12px;font-weight:800;cursor:pointer}
.rb-receipt-filters button[aria-pressed=true]{background:var(--rb-orange);border-color:var(--rb-orange);color:#fff}
.rb-receipt-filters button:disabled{opacity:.45;cursor:default}
.rb-receipt-summary:not([hidden]){display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-bottom:10px;padding:10px;border-radius:12px;background:var(--rb-soft);text-align:center}
.rb-receipt-summary small{display:block;color:var(--rb-muted);font-size:11px}
.rb-receipt-summary b{font-size:13px;white-space:nowrap}
.rb-receipt{margin-bottom:10px;padding:12px 14px;border:1px solid var(--rb-border);border-radius:14px;background:#fff;color:var(--rb-text)}
.rb-receipt header,.rb-receipt-sum,.rb-receipt-line{display:flex;align-items:center;justify-content:space-between;gap:8px}
.rb-receipt header strong{display:block;font-size:14px;font-weight:900}
.rb-receipt header small,.rb-receipt-meta{color:var(--rb-muted);font-size:12px}
.rb-receipt-state{padding:4px 9px;border-radius:8px;background:#f3e8ec;color:#7a1236;font-size:11px;font-weight:900;white-space:nowrap}
.rb-receipt-state[data-state=paid]{background:#e3f4e8;color:#14602c}
.rb-receipt-state[data-state=open],.rb-receipt-state[data-state=partial]{background:#fff0d6;color:#7a4a00}
.rb-receipt-state[data-state=cancelled]{background:#fbe3e3;color:#9b1c1c}
.rb-receipt-meta{display:grid;margin:6px 0;line-height:1.7;overflow-wrap:anywhere}
.rb-receipt-sum{justify-content:flex-start;flex-wrap:wrap;font-size:12px}
.rb-receipt-sum b{font-size:17px}
.rb-receipt-sum em{margin-inline-start:auto;color:#8a4b00;font-style:normal;font-weight:900}
.rb-receipt details{margin-top:6px;font-size:12px}
.rb-receipt summary{min-height:36px;padding:8px 0;color:var(--rb-orange);font-weight:800;cursor:pointer}
.rb-receipt hr{margin:5px 0;border:0;border-top:1px dashed var(--rb-border)}
.rb-receipt-line{align-items:flex-start;padding:3px 0}
.rb-receipt-line span,.rb-receipt-line b{overflow-wrap:anywhere}
.rb-receipt-line.is-total{font-size:14px;font-weight:900}
/* Three in a row like the orders list, the main action over them; four go two by two. */
.rb-receipt-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.rb-receipt-actions>*{box-sizing:border-box;flex:1 1 calc(33.333% - 4px);min-width:0;display:flex;align-items:center;justify-content:center;gap:6px;min-height:46px;padding:6px 5px;line-height:1.3;text-align:center;border:1px solid var(--rb-border);border-radius:10px;background:var(--rb-soft);color:var(--rb-orange);font:inherit;font-size:12px;font-weight:800;text-decoration:none;cursor:pointer}
.rb-receipt-actions[data-rest="4"]>*{flex-basis:calc(50% - 3px)}
.rb-receipt-actions>.is-main{order:-1;flex-basis:100%;min-height:46px}
.rb-receipt-actions svg{flex:0 0 auto;width:18px;height:18px}
@media(max-width:480px){.rb-receipt-actions>*{font-size:11px;gap:4px}.rb-receipt-actions svg{width:15px;height:15px}}
.rb-receipt-actions .is-main{background:#16803c;border-color:#16803c;color:#fff}
.rb-receipt-actions .is-danger{background:#fff;border-color:#e7b0b0;color:#b42336}
/* Paid invoices: customer, amount and payment method only */
.rb-paid-table{width:100%;border-collapse:collapse;background:#fff;color:var(--rb-text);font-size:13px}
.rb-paid-table th{padding:10px;background:var(--rb-soft);font-size:12px;text-align:start}
.rb-paid-table td{padding:11px 10px;border-bottom:1px solid var(--rb-border);overflow-wrap:anywhere}
.rb-paid-correct{display:block;min-height:36px;margin-top:6px;padding:4px 12px;border:1px solid var(--rb-border);border-radius:9px;background:var(--rb-soft);color:var(--rb-orange);font:inherit;font-size:12px;font-weight:800;cursor:pointer}
.rb-paid-table td:nth-child(2){font-weight:900;white-space:nowrap}
.rb-drawer-empty{
    margin:12px 0;
    padding:25px 16px;
    border:1px dashed color-mix(in srgb,var(--rb-border) 85%,transparent);
    border-radius:14px;
    background:color-mix(in srgb,var(--rb-bg) 45%,#fff);
    font-size:13px;line-height:1.7;
}
@media(max-width:600px){
    .rb-drawer{width:min(100vw,470px);max-width:100vw}
    .rb-drawer-head{min-height:77px;padding:14px 16px}
    .rb-drawer-head:before{top:15px;bottom:15px}
    .rb-drawer-head h3{font-size:18px}
    .rb-drawer-search{padding:12px 14px}
    .rb-drawer-section{padding:13px 14px 4px}
    .rb-server-order-card,.rb-local-draft-card{padding:13px}
    .rb-server-order-meta,.rb-local-draft-meta{font-size:11px}
}
@media(prefers-reduced-motion:reduce){
    .rb-drawer,.rb-drawer *{transition:none!important}
}


/* POS table correction form, consistent with branded modals. */
.rb-table-transfer-trigger{
 display:flex;align-items:center;justify-content:center;gap:7px;
 width:calc(100% - 24px);min-height:42px;margin:8px 12px;
 padding:8px 12px;border:1px solid color-mix(in srgb,var(--rb-orange) 26%,var(--rb-border));
 border-radius:10px;background:color-mix(in srgb,var(--rb-orange) 5%,#fff);
 color:var(--rb-orange);font-weight:850;font-size:12px;cursor:pointer;
}
.rb-table-transfer-trigger:hover{border-color:var(--rb-orange);background:color-mix(in srgb,var(--rb-orange) 9%,#fff)}
.rb-pos .rb-table-choice-hint{display:block;margin:6px 0;color:var(--rb-muted);font-size:11px;line-height:1.6}
.rb-pos .rb-transfer-occupied{display:flex;align-items:center;gap:8px;margin-top:14px;font-size:12px!important}
.rb-pos .rb-transfer-occupied input{width:18px;height:18px;accent-color:var(--rb-orange)}
.rb-pos .rb-transfer-advice{margin:12px 0 0;padding:10px 12px;background:var(--rb-soft);border-radius:10px;font-size:12px}
.rb-pos .rb-transfer-error{padding:9px 12px;color:#b42318;background:#fff4f3;border-radius:9px;font-size:12px}
.rb-pos #rbTableTransferModal .rb-field{margin-top:12px}


/* TISH POS UX workspace V4 — presentation only; original order handlers retained. */
.rb-pos .rb-pos-workspace{background:var(--rb-white);padding:0 12px 12px}
.rb-pos .rb-pos-header{min-height:58px;padding:6px 16px;margin:0 -12px;border-radius:0 0 12px 12px;gap:12px;box-shadow:none}
.rb-pos .rb-pos-brand{height:44px;flex-basis:90px}
.rb-pos .rb-pos-brand-logo{max-height:44px;background:var(--rb-white);padding:3px 7px;border-radius:7px;filter:none}
.rb-pos .rb-pos-heading h1{font-size:19px}
.rb-pos .rb-pos-breadcrumb{display:none}
.rb-pos .rb-pos-quickbar{min-height:52px;padding:6px 0;justify-content:flex-start}
.rb-pos .rb-pos-header-actions{gap:6px;justify-content:flex-start}
.rb-pos .rb-pos-header-actions .rb-btn{min-height:42px;padding:0 12px;border-radius:8px;font-size:12px;box-shadow:none}
.rb-pos .rb-pos-header-actions #rbNewOrderBtn{min-width:112px}
.rb-pos #rbFullscreenBtn[hidden]{display:none!important}
.rb-pos .rb-products-panel,.rb-pos .rb-order-panel{border-radius:12px;box-shadow:none}
.rb-pos .rb-products-panel{padding:10px;min-height:0}
.rb-pos .rb-menu-panel-head{margin-bottom:6px}
.rb-pos .rb-menu-panel-head h2{font-size:17px}
.rb-pos .rb-menu-kicker{display:none}
.rb-pos .rb-menu-view-switch{padding:2px;border-radius:8px}
.rb-pos .rb-menu-view-btn{width:42px;height:42px;font-size:20px;border-radius:6px}
.rb-pos .rb-products-toolbar{margin-bottom:5px;gap:6px}
.rb-pos .rb-category-tabs{padding:4px 0 7px;margin-bottom:5px;gap:5px}
.rb-pos .rb-category-tab{min-height:42px;padding:0 10px;border-radius:8px}
.rb-pos .rb-category-tab.active{box-shadow:none}
.rb-pos .rb-catalog-scroll{min-width:0;min-height:0;padding:3px;scrollbar-width:thin}
.rb-pos .rb-product-grid{gap:8px}
.rb-pos .rb-product-card{min-height:0;border-radius:10px;box-shadow:none;touch-action:manipulation}
.rb-pos .rb-product-card:hover{transform:none;box-shadow:0 2px 8px color-mix(in srgb,var(--rb-text) 10%,transparent)}
.rb-pos .rb-product-card:active{transform:scale(.985)}
.rb-pos .rb-product-image{height:clamp(86px,9vw,125px);margin:4px 4px 0;padding:2px;border-radius:7px}
.rb-pos .rb-product-info{padding:6px 8px}
.rb-pos .rb-product-meta-line{display:none}
.rb-pos .rb-product-name{min-height:35px;font-size:13px;line-height:1.35}
.rb-pos .rb-product-bottom{margin-top:3px;padding-top:4px}
.rb-pos .rb-product-plus{width:30px;height:30px;flex-basis:30px;border-radius:7px}
.rb-pos .rb-product-plus svg{display:block;width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
.rb-pos .rb-product-price{font-size:15px}
.rb-pos .rb-product-qty-badge{min-width:25px;height:25px;font-size:12px}
.rb-pos .rb-product-grid.rb-compact-view{grid-template-columns:repeat(auto-fill,minmax(min(100%,125px),1fr))}
.rb-pos .rb-product-grid.rb-compact-view .rb-product-image{display:none}
.rb-pos .rb-product-grid.rb-compact-view .rb-product-card{min-height:78px}
.rb-pos .rb-product-grid.rb-compact-view .rb-product-info{padding:10px}
.rb-pos .rb-product-grid.rb-compact-view .rb-product-qty-badge{top:2px;right:auto;left:2px}
.rb-pos .rb-product-grid.rb-compact-view .rb-product-name{padding-inline-end:22px}
.rb-pos .rb-product-grid.rb-list-view .rb-product-card{min-height:90px;grid-template-columns:80px minmax(0,1fr)}
.rb-pos .rb-product-grid.rb-list-view .rb-product-image{width:72px;height:72px;margin:4px;grid-row:1}
.rb-pos .rb-products-footer{margin-top:5px;padding-top:6px;flex-wrap:wrap;font-size:11px}
.rb-pos .rb-order-top-controls{padding:8px 10px}
.rb-pos .rb-order-title-row{padding:8px 10px}
.rb-pos .rb-order-title-copy small{display:none}
.rb-pos .rb-cart-scroll{padding:0 10px;min-height:65px}
.rb-pos .rb-cart-empty{min-height:95px}
.rb-pos .rb-cart-item-name strong{font-size:13px}
.rb-pos .rb-cart-item-price-line{font-size:12px;gap:3px}
.rb-pos .rb-cart-item .rb-qty-btn,.rb-pos .rb-cart-remove{min-width:40px;min-height:40px;width:40px;height:40px}
.rb-pos .rb-cart-remove{flex-basis:40px}
.rb-pos .rb-cart-item .rb-add-note{min-height:32px}
.rb-pos .rb-summary{padding:6px 10px;background:var(--rb-white)}
.rb-pos .rb-summary-row{font-size:12px}
.rb-pos .rb-summary-total{padding:7px 10px}
.rb-pos .rb-summary-total strong{font-size:26px}
.rb-pos .rb-order-actions{position:static;inset:auto;width:100%;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;padding:8px 10px;border:0;border-top:1px solid var(--rb-border);border-radius:0;box-shadow:none}
.rb-pos .rb-order-actions .rb-action{width:100%;min-height:44px;max-width:none;border-radius:8px;gap:5px;padding:5px;font-size:12px;box-shadow:none}
.rb-pos .rb-order-actions .rb-action-title{font-size:12px}
.rb-pos .rb-order-actions .rb-action-payment{order:-3}
.rb-pos .rb-order-actions .rb-action-print{order:-2}
.rb-pos .rb-order-actions .rb-action-kot{order:-1}
@media(min-width:821px){
 .rb-pos .rb-pos-workspace{display:flex;flex-direction:column;overflow:auto}
 .rb-pos .rb-pos-header,.rb-pos .rb-pos-quickbar,.rb-pos .rb-pos-alert{flex:0 0 auto}
 .rb-pos #restaurantPosForm{display:flex;flex-direction:column;flex:1 0 520px;min-height:520px}
 .rb-pos .rb-pos-shell{flex:1 1 0;min-height:520px;grid-template-columns:minmax(0,1fr) clamp(340px,31%,480px);gap:10px;align-items:stretch}
 .rb-pos .rb-products-panel{display:flex;flex-direction:column;min-height:0;min-width:0}
 .rb-pos .rb-products-panel>*:not(.rb-catalog-scroll){flex:0 0 auto}
 .rb-pos .rb-catalog-scroll{flex:1 1 0;overflow:auto;overscroll-behavior:contain}
 .rb-pos .rb-order-panel{position:relative;top:auto;height:auto;max-height:none;min-height:0;overflow:auto;scrollbar-width:thin}
 .rb-pos .rb-order-card{overflow:visible}
 .rb-pos .rb-cart-scroll{flex:1 1 0;max-height:none;overflow:auto}
 .rb-pos .rb-product-grid:not(.rb-list-view):not(.rb-compact-view){grid-template-columns:repeat(auto-fill,minmax(min(100%,145px),1fr))}
}
@media(max-width:820px){
 .rb-pos .rb-pos-workspace{padding-bottom:calc(100px + env(safe-area-inset-bottom,0px))}
 .rb-pos .rb-pos-header{margin-inline:-12px;min-height:58px}
 .rb-pos .rb-order-actions{margin:0}
 .rb-pos .rb-menu-view-btn{width:38px;height:38px}
}
@media(prefers-reduced-motion:reduce){
 .rb-pos .rb-product-card{transition:none}
 .rb-pos .rb-product-card:active{transform:none}
}

/* POS UX V5 — grouping, live checkout summary, and clear option states. */
.rb-pos .rb-pos-more-tools{flex:0 0 auto}
.rb-pos .rb-pos-more-tools summary{list-style:none;cursor:pointer}
.rb-pos .rb-pos-more-tools summary::-webkit-details-marker{display:none}
.rb-pos .rb-pos-more-tools[open] summary{border-color:var(--rb-orange);color:var(--rb-orange)}
.rb-pos .rb-pos-more-tools[open]{display:flex}
.rb-pos .rb-pos-more-tools-items{display:inline-flex;vertical-align:middle;align-items:center;gap:6px;margin-inline-start:6px;flex-wrap:wrap}
.rb-pos .rb-checkout-overview{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;padding:10px 20px;border-bottom:1px solid var(--rb-border);background:var(--rb-soft-2);flex:0 0 auto}
.rb-pos .rb-checkout-overview>span{display:flex;flex-direction:column;gap:3px;font-size:11px;color:var(--rb-muted);min-width:0}
.rb-pos .rb-checkout-overview strong{font-size:17px;color:var(--rb-text);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.rb-pos .rb-checkout-overview>span:last-child strong{color:var(--rb-orange);font-size:21px}
.rb-pos #rbCheckoutModal .rb-modal-head{padding:12px 20px;min-height:64px;background:var(--rb-white)}
.rb-pos #rbCheckoutModal .rb-modal-body{padding:14px 20px}
.rb-pos #rbCheckoutModal .rb-modal-grid{gap:10px}
.rb-pos .rb-checkout-section{font-weight:850;font-size:13px;color:var(--rb-text);padding:8px 0 3px;border-bottom:1px solid var(--rb-border)}
.rb-pos #rbCheckoutModal .rb-modal-foot{min-height:64px;padding:10px 20px}
.rb-pos #rbCheckoutModal .rb-modal-foot #rbCheckoutContinueBtn{min-height:46px;flex:1}
.rb-pos #rbProductOptionsModal .rb-modal-dialog{width:min(650px,calc(100vw - 20px))}
.rb-pos #rbProductOptionsModal .rb-option-group{padding:12px;border:1px solid var(--rb-border);border-radius:10px;margin:0 0 12px}
.rb-pos #rbProductOptionsModal .rb-option-group h3{font-size:15px}
.rb-pos #rbProductOptionsModal .rb-option-group p{font-size:12px;margin-bottom:9px}
.rb-pos #rbProductOptionsModal .rb-option-choice{min-height:46px;gap:10px;padding:8px;border-radius:8px;font-size:13px}
.rb-pos #rbProductOptionsModal .rb-option-choice input{width:20px;height:20px;accent-color:var(--rb-orange);flex-shrink:0}
.rb-pos #rbProductOptionsModal .rb-option-choice small{font-size:12px;white-space:nowrap}
.rb-pos #rbProductOptionsModal .rb-option-choice:has(input:checked){outline:1px solid var(--rb-orange);background:var(--rb-orange-soft)}
.rb-pos #rbProductOptionsModal .rb-option-choice:focus-within{outline:2px solid var(--rb-orange)}
.rb-pos .rb-availability-entry{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:8px;padding:6px 10px;border:1px solid var(--rb-border);border-radius:10px}
.rb-pos .rb-availability-name{overflow-wrap:anywhere;font-weight:750}
.rb-pos #rbMenuAvailabilityResults h3{margin:8px 0 0;font-size:13px}
.rb-availability-switch{display:grid;justify-items:center;gap:3px;min-width:66px;min-height:48px;padding:4px;border:0;background:none;color:inherit;font:inherit;font-size:11px;font-weight:800;cursor:pointer}
.rb-availability-switch i{position:relative;width:42px;height:24px;border-radius:12px;background:#b42336}
.rb-availability-switch i::after{content:"";position:absolute;top:3px;right:21px;width:18px;height:18px;border-radius:50%;background:#fff;transition:right .15s}
.rb-availability-switch[aria-checked=true] i{background:#16803c}
.rb-availability-switch[aria-checked=true] i::after{right:3px}
.rb-availability-switch:disabled{opacity:.4;cursor:default}
.rb-availability-switch[aria-busy=true]{opacity:.55}
.rb-availability-filters{display:flex;flex-wrap:wrap;gap:6px}
.rb-availability-filters button{min-height:42px;padding:4px 14px;border:1px solid var(--rb-border);border-radius:10px;background:#fff;color:inherit;font:inherit;font-size:13px;font-weight:800;cursor:pointer}
.rb-availability-filters button::after{content:" " attr(data-count)}
.rb-availability-filters button[aria-pressed=true]{background:var(--rb-orange);border-color:var(--rb-orange);color:#fff}
#rbManageAvailabilityBtn{min-height:40px;padding:4px 14px;border:1px solid var(--rb-orange);border-radius:10px;background:#fff;color:var(--rb-orange);font:inherit;font-size:12px;font-weight:800;white-space:nowrap;cursor:pointer}
@media(max-width:820px){
 .rb-pos .rb-pos-more-tools[open]{display:block}
 .rb-pos .rb-pos-more-tools-items{flex-wrap:nowrap}
 .rb-pos .rb-checkout-overview{padding:8px 12px}
 .rb-pos .rb-checkout-overview strong{font-size:14px}
 .rb-pos .rb-checkout-overview>span:last-child strong{font-size:17px}
 .rb-pos #rbCheckoutModal .rb-modal-head,.rb-pos #rbCheckoutModal .rb-modal-body,.rb-pos #rbCheckoutModal .rb-modal-foot{padding:10px 12px}
}

/* POS V6 — presentation layer; existing checkout and order handlers unchanged. */

.rb-pos .rb-v6-shortcuts{display:flex;justify-content:center;gap:18px;flex-wrap:wrap;padding:5px 8px;color:var(--rb-muted);font-size:11px}
.rb-pos .rb-v6-shortcuts kbd{font:inherit;font-weight:800;color:var(--rb-orange);background:var(--rb-soft);border:1px solid var(--rb-border);border-radius:5px;padding:2px 5px;margin-inline-end:4px}
.rb-pos .rb-pos-more-tools{position:relative}
.rb-pos .rb-pos-more-tools[open]{display:block;z-index:45}
.rb-pos .rb-pos-more-tools-items{display:none}
.rb-pos .rb-pos-more-tools[open] .rb-pos-more-tools-items{position:absolute;inset-inline-end:0;top:calc(100% + 5px);display:flex;flex-direction:column;align-items:stretch;min-width:180px;margin:0;padding:8px;background:var(--rb-white);border:1px solid var(--rb-border);border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.12)}

.rb-pos .rb-product-grid:not(.rb-list-view):not(.rb-compact-view){align-content:start}
.rb-pos .rb-product-grid:not(.rb-list-view):not(.rb-compact-view) .rb-product-image{height:clamp(90px,8vw,135px)}
.rb-pos .rb-product-name{font-size:14px;min-height:36px}
.rb-pos .rb-product-price{font-size:16px;font-variant-numeric:tabular-nums}
.rb-pos .rb-product-plus{width:38px;height:38px;flex-basis:38px}
.rb-pos .rb-product-card:focus-visible,.rb-pos .rb-btn:focus-visible,.rb-pos .rb-action:focus-visible{outline:2px solid var(--rb-orange);outline-offset:2px}
.rb-pos .rb-product-card,.rb-pos .rb-category-tab{transition:background-color .12s,border-color .12s,box-shadow .12s,transform .12s}

.rb-pos .rb-order-status-pill{background:var(--rb-orange-soft);color:var(--rb-orange);font-size:12px;padding:6px 10px}
.rb-pos .rb-order-title-copy strong{font-size:18px}
.rb-pos .rb-cart-empty{min-height:110px;height:100%}
.rb-pos .rb-cart-empty strong{font-size:14px}
.rb-pos .rb-cart-empty span{font-size:12px}
.rb-pos .rb-summary-row{font-size:13px;padding-block:3px}
.rb-pos .rb-summary-total strong{font-size:30px;font-variant-numeric:tabular-nums}
.rb-pos .rb-order-actions .rb-action{min-height:48px}
.rb-pos .rb-order-actions .rb-action-title{font-size:13px}

@media(min-width:1024px) and (min-height:720px){
 .rb-pos .rb-pos-shell{grid-template-columns:minmax(0,1fr) clamp(360px,35%,550px)}
 .rb-pos .rb-order-panel{display:flex;flex-direction:column;overflow:hidden}
 .rb-pos .rb-order-top-controls{flex:0 0 auto}
 .rb-pos .rb-order-card{display:flex;flex-direction:column;flex:1 1 0;min-height:0}
 .rb-pos .rb-order-card>*:not(.rb-cart-scroll){flex-shrink:0}
 .rb-pos .rb-cart-scroll{flex:1 1 0;min-height:70px;overflow:auto;overscroll-behavior:contain}
 .rb-pos .rb-product-grid:not(.rb-list-view):not(.rb-compact-view){grid-template-columns:repeat(auto-fill,minmax(min(100%,170px),1fr))}
}

@media(max-width:820px){
 .rb-pos .rb-v6-shortcuts{display:none}
 .rb-pos .rb-pos-more-tools[open] .rb-pos-more-tools-items{position:static;flex-direction:row;min-width:0;box-shadow:none}
}

@media(prefers-reduced-motion:reduce){
 .rb-pos .rb-product-card,.rb-pos .rb-category-tab{transition:none}
 .rb-pos .rb-product-card:active{transform:none}
}


/* POS V6 — drawer order identity */

.rb-drawer .rb-server-order-top strong {
    color: var(--rb-text,#281820);
    font-size: 16px;
    font-weight: 850;
    line-height: 1.5;
    opacity: 1;
    font-variant-numeric: tabular-nums;
}

.rb-drawer .rb-server-order-card:hover .rb-server-order-top strong {
    color: var(--rb-text,#281820);
}

.rb-drawer .rb-server-order-meta .rb-order-customer-name {
    color: var(--rb-text,#281820);
    font-size: 14px;
    font-weight: 750;
    line-height: 1.5;
    opacity: 1;
}

</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tableTransferModal = document.getElementById('rbTableTransferModal');
    const transferTableSelect = document.getElementById('rbTransferTableSelect');
    const transferReason = document.getElementById('rbTransferReason');
    const transferOccupied = document.getElementById('rbTransferOccupied');
    const transferError = document.getElementById('rbTransferError');
    const transferConfirm = document.getElementById('rbTransferConfirm');
    let transferOrderId = null;
    let transferFromTable = null;
    const transferUrlPattern = @json(route('restaurant.pos.orders.transfer-table', ['order' => '__ORDER__']));
    const csrfForTransfer = @json(csrf_token());
    const closeTransferModal = () => {
        tableTransferModal.hidden = true;
        tableTransferModal.setAttribute('aria-hidden', 'true');
        transferOrderId = null;
    };
    const openTransferModal = (button) => {
        transferOrderId = Number(button.dataset.transferOrder);
        transferFromTable = button.dataset.transferTable || '';
        transferTableSelect.value = '';
        transferReason.value = '';
        transferOccupied.checked = false;
        transferError.hidden = true;
        transferTableSelect.querySelectorAll('option').forEach(option => {
            option.disabled = Boolean(option.value && option.value === transferFromTable);
        });
        document.getElementById('rbTableTransferContext').textContent =
            'الطلب ' + (button.dataset.transferNumber || '#' + transferOrderId)
            + ' — اختر الطاولة الصحيحة. الطلب نفسه سيبقى برقمِه الأصلي.';
        // The orders list lies above this window and would cover it.
        closeDrawer();
        tableTransferModal.hidden = false;
        tableTransferModal.setAttribute('aria-hidden', 'false');
        transferTableSelect.focus();
    };
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-transfer-order]');
        if (trigger) { event.preventDefault(); openTransferModal(trigger); }
    });
    tableTransferModal.querySelectorAll('[data-close-table-transfer]').forEach(button =>
        button.addEventListener('click', closeTransferModal));
    transferConfirm.addEventListener('click', async () => {
        if (!transferOrderId || !transferTableSelect.value || transferReason.value.trim().length < 8) {
            transferError.textContent = 'اختر الطاولة واكتب سبب النقل (8 أحرف على الأقل).';
            transferError.hidden = false;
            return;
        }
        const occupied = transferTableSelect.selectedOptions[0]?.dataset.occupied === '1';
        if (occupied && !transferOccupied.checked) {
            transferError.textContent = 'الطاولة الجديدة مشغولة. أكّد ضم الطلب إلى جلستها أولًا.';
            transferError.hidden = false;
            return;
        }
        transferConfirm.disabled = true;
        transferError.hidden = true;
        try {
            const response = await fetch(transferUrlPattern.replace('__ORDER__', String(transferOrderId)), {
                method: 'POST', credentials: 'same-origin',
                headers: {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrfForTransfer},
                body: JSON.stringify({
                    restaurant_table_id: Number(transferTableSelect.value),
                    reason: transferReason.value.trim(),
                    accept_occupied: occupied && transferOccupied.checked
                }),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر نقل الطلب.');
            closeTransferModal();
            // Reload table occupancy and latest orders from the server.
            window.location.reload();
        } catch(error) {
            transferError.textContent = error.message || 'تعذر نقل الطلب.';
            transferError.hidden = false;
        } finally {
            transferConfirm.disabled = false;
        }
    });
    const rbRoot = document.getElementById('rbPosRoot');
    const rbDrawerBackdropNode = document.getElementById('rbDrawerBackdrop');
    const rbDrawerNode = document.getElementById('rbOrdersDrawer');

    document.documentElement.classList.add('rb-pos-mode');
    document.body.classList.add('rb-pos-mode');

    // Move the POS to <body> so the normal ERP sidebar/header cannot squeeze or overlay it.
    if (rbRoot && rbRoot.parentElement !== document.body) {
        document.body.appendChild(rbRoot);
    }
    if (rbDrawerBackdropNode && rbDrawerBackdropNode.parentElement !== document.body) {
        document.body.appendChild(rbDrawerBackdropNode);
    }
    if (rbDrawerNode && rbDrawerNode.parentElement !== document.body) {
        document.body.appendChild(rbDrawerNode);
    }
    let products = @json($productPayload);
    const catalogUrl = @json(route('restaurant.pos.catalog'));
    const qrOrdersUrl = @json(route('restaurant.pos.qr-orders'));
    const draftOrdersUrl = @json(route('restaurant.pos.drafts'));
    const receiptSearchUrl = @json(route('restaurant.pos.receipt-search'));
    const managerAvailabilityUrl = @json($tishCanControlMenu
        ? route('restaurant.pos.menu-availability') : null);
    const managerAvailabilitySetUrl = @json($tishCanControlMenu
        ? route('restaurant.pos.menu-availability.set') : null);
    const queuedLinesUrlPattern = @json(route('restaurant.pos.orders.queued-lines', ['order' => '__ORDER__']));
    const queuedCancelUrlPattern = @json(route('restaurant.pos.orders.cancel-queued-line', ['order' => '__ORDER__']));
    const cartAvailabilityUrl = @json(route('restaurant.pos.cart-availability'));
    const draftEditUrlPattern = @json(route('restaurant.pos.drafts.items.update', ['order' => '__ORDER__']));
    const draftCancelUrlPattern = @json(route('restaurant.pos.drafts.cancel', ['order' => '__ORDER__']));
    const cashierPosUrl = @json(route('restaurant.pos.index', ['location_id' => $location->id]));
    @can('customers.create')
    const quickCustomerUrl = @json(route('restaurant.pos.customers.quick-store'));
    @else
    const quickCustomerUrl = null;
    @endcan
    const customersUrl = @json(route('restaurant.pos.customers.index', ['location_id' => $location->id]));
    const customerDetailsUrl = @json(auth()->user()->can('customers.update') ? route('restaurant.pos.customers.details', ['customer' => '__ID__']) : null);
    const channelRules = @json($channelDiscountRules);
    const categories = @json($catalogFacets['categories']);
    const brands = @json($catalogFacets['brands']);
    const oldItems = @json(old('items', []));
    const locationId = @json((int) $location->id);
    const activeSessionAccountUrls = @json($activeSessionAccountUrls);
    const cashierUserId = @json((int) auth()->id());
    const cashierName = @json($cashierName);
    const locationName = @json($location->name);

    const form = document.getElementById('restaurantPosForm');
    const actionInput = document.getElementById('rbPosAction');

    const productGrid = document.getElementById('rbProductGrid');
    const productSearch = document.getElementById('rbProductSearch');
    const categoryTabs = document.getElementById('rbCategoryTabs');
    const categorySelect = document.getElementById('rbCategorySelect');
    const brandSelect = document.getElementById('rbBrandSelect');
    const visibleProductCount = document.getElementById('rbVisibleProductCount');
    const matchingProductCount = document.getElementById('rbMatchingProductCount');
    const loadMoreButton = document.getElementById('rbLoadMore');
    const productOptionsModal = document.getElementById('rbProductOptionsModal');
    const productOptionsBody = document.getElementById('rbProductOptionsBody');
    const productOptionsPrice = document.getElementById('rbProductOptionsPrice');
    const addConfiguredProductButton = document.getElementById('rbAddConfiguredProduct');

    const cartItems = document.getElementById('rbCartItems');
    const cartEmpty = document.getElementById('rbCartEmpty');
    const hiddenItems = document.getElementById('rbHiddenItems');
    const cartCount = document.getElementById('rbCartCount');
    const subtotalEl = document.getElementById('rbSubtotal');
    const discountAmountEl = document.getElementById('rbDiscountAmount');
    const channelDiscountEl = document.getElementById('rbChannelDiscount');
    const grandTotalEl = document.getElementById('rbGrandTotal');
    const checkoutTotalEl = document.getElementById('rbCheckoutTotal');

    const serviceType = document.getElementById('rbServiceType');
    const tableSelect = document.getElementById('rbTableSelect');
    const tableSessionAccountLink = document.getElementById('rbTableSessionAccountLink');
    function updateTableSessionAccountLink() {
        const accountUrl = activeSessionAccountUrls[String(tableSelect?.value || '')];
        if (!tableSessionAccountLink) return;
        tableSessionAccountLink.hidden = !accountUrl;
        if (accountUrl) tableSessionAccountLink.href = accountUrl;
    }
    tableSelect?.addEventListener('change', updateTableSessionAccountLink);
    updateTableSessionAccountLink();
    const guestCountGroup = document.getElementById('rbGuestCountGroup');

    const discountType = document.getElementById('rbDiscountType');
    const discountValue = document.getElementById('rbDiscountValue');
    const discountReasonGroup = document.getElementById('rbDiscountReasonGroup');
    const discountReason = document.getElementById('rbDiscountReason');
    const sensitiveDiscountNotice = document.getElementById('rbSensitiveDiscountNotice');
    const sensitiveDiscountPercentage = @json($cashierDiscountLimit['percentage']);
    const sensitiveDiscountFixed = @json($cashierDiscountLimit['fixed']);
    const cashierCanApproveDiscount = @json($cashierCanApproveDiscount);
    function syncDiscountReason() {
        const needed = ['percentage', 'fixed'].includes(discountType.value)
            && Number(discountValue.value || 0) > 0;
        discountReasonGroup.hidden = !needed;
        discountReason.required = needed;
        sensitiveDiscountNotice.hidden = !needed || cashierCanApproveDiscount
            || !(discountType.value === 'percentage'
                ? Number(discountValue.value) > sensitiveDiscountPercentage
                : Number(discountValue.value) > sensitiveDiscountFixed);
    }
    // A typed value is a discount even when its type was not chosen first.
    discountValue?.addEventListener('input', () => {
        if (discountType.value !== 'none' || !(Number(discountValue.value) > 0)) return;
        const type = ['fixed', 'percentage'].find(value =>
            Array.from(discountType.options).some(option => option.value === value && !option.disabled));
        if (type) discountType.value = type;
    });
    [discountType, discountValue].forEach(field => {
        field?.addEventListener('input', syncDiscountReason);
        field?.addEventListener('change', syncDiscountReason);
    });
    syncDiscountReason();

    const splitTenderToggle = document.getElementById('rbSplitTenderToggle');
    const splitTenderOption = document.getElementById('rbSplitTenderOption');
    const splitTenderPanel = document.getElementById('rbSplitTenderPanel');
    const splitTenderBalance = document.getElementById('rbSplitTenderBalance');
    const splitMethods = [...form.querySelectorAll('[data-split-method]')];
    const splitAmounts = [...form.querySelectorAll('[data-split-amount]')];
    const transferSender = document.getElementById('rbTransferSender');
    const splitSenders = [...form.querySelectorAll('[data-split-sender]')];
    const splitReferences = [...form.querySelectorAll('[data-split-reference]')];
    const splitConfirmations = [...form.querySelectorAll('[data-split-confirm]')];
    const splitMode = () => splitTenderToggle.checked && paymentArrangement.value === 'pay_now';
    const mixedShortcut = document.getElementById('rbMixedShortcut');
    const mixedBox = document.getElementById('rbMixedChangeBox');
    const mixedInputs = [...mixedBox.querySelectorAll('input')];
    const methodsOfType = (index, types) => [...splitMethods[index].options]
        .filter(option => !option.disabled && types.includes(option.dataset.type));
    const bankTypes = ['bank_transfer', 'electronic_wallet'];

    function changeCalculator(active) {
        mixedBox.hidden = !active;
        // The card renderer and native selects both respect hidden options.
        splitMethods.forEach((field, index) => {
            const types = index ? bankTypes : ['cash'];
            for (const option of field.options) {
                if (active && option.value && !option.hidden && !types.includes(option.dataset.type)) {
                    option.dataset.mixedHidden = '1';
                    option.hidden = true;
                } else if (!active && option.dataset.mixedHidden) {
                    option.hidden = false;
                    delete option.dataset.mixedHidden;
                }
            }
        });
        checkoutModal.classList.toggle('fast-payment', active);
        if (!active) checkoutContinueBtn.textContent = pendingAction === 'bill_print'
            ? 'تأكيد الدفع والطباعة' : 'تأكيد الطلب (وطباعة الفاتورة عند الدفع الكامل)';
        splitTenderPanel.classList.toggle('rb-change-active', active);
        mixedShortcut.setAttribute('aria-pressed', String(active));
        mixedInputs.forEach(field => {
            field.disabled = !active;
            field.value = '';
        });
        splitAmounts.forEach(field => {
            field.readOnly = active;
            field.value = '';
        });
        splitConfirmations.forEach(field => field.checked = false);
        splitReferences.forEach(field => field.value = '');
        splitSenders.forEach(field => field.value = '');
    }

    mixedShortcut.addEventListener('click', () => {
        if (splitTenderToggle.disabled || tishChannelCollects()) return;
        if (!mixedBox.hidden) {
            changeCalculator(false);
            splitTenderToggle.checked = false;
            syncPayment();
            return;
        }
        const cash = methodsOfType(0, ['cash'])[0];
        const banks = methodsOfType(1, bankTypes);
        if (!cash || !banks.length) return;
        const tendered = document.getElementById('tishCashTendered').value;
        checkoutModal.classList.remove('rb-quick-cash');
        quickCashExpand.hidden = true;
        changeCalculator(true);
        splitTenderToggle.checked = true;
        paymentArrangement.value = 'pay_now';
        splitMethods[0].value = cash.value;
        splitMethods[1].value = banks.length === 1 ? banks[0].value : '';
        splitTenderPanel.classList.toggle('single-cash', methodsOfType(0, ['cash']).length === 1);
        mixedInputs[0].value = tendered;
        syncPayment();
        if (tendered) mixedInputs[1].focus({preventScroll:true});
        // Keep the header and footer in place, even on a short screen.
        checkoutModal.querySelector('.rb-modal-body').scrollTop = 0;
    });
    mixedInputs.forEach(field => field.addEventListener('input', renderSplitTender));
    splitReferences[1].addEventListener('input', () => {
        if (!mixedBox.hidden) splitConfirmations[1].checked = false;
    });
    function renderSplitTender() {
        if (!splitMode()) return;
        const cents = Math.round(getTotals().total * 100);
        if (!mixedBox.hidden) {
            const parts = window.tishChangeSplit('rbMixed', cents);
            checkoutContinueBtn.textContent = parts
                ? 'أؤكد وصول ' + money(parts.bank/100) + ' وأسجّل الدفعتين وأطبع'
                : 'تأكيد استلام الدفعتين والطباعة';
            const amounts = parts ? [(parts.net/100).toFixed(2), (parts.bank/100).toFixed(2)] : ['', ''];
            splitAmounts.forEach((field, i) => {
                if (field.value !== amounts[i]) splitConfirmations[1].checked = false;
                field.value = amounts[i];
            });
        }
        const collected = splitAmounts.reduce((sum, field) => sum + Math.round(Number(field.value || 0) * 100), 0);
        splitTenderBalance.textContent = 'الإجمالي ' + money(cents / 100)
            + ' — الموزع ' + money(collected / 100)
            + ' — المتبقي ' + money((cents - collected) / 100);
        splitTenderBalance.style.color = cents === collected ? '#167044' : '#aa1d19';
    }
    splitTenderToggle.addEventListener('change', syncPayment);
    // Method choice changes required transfer/reference and confirmation fields.
    // Recompute checkout form state, not just the split amount summary.
    splitMethods.forEach((field, i) => field.addEventListener('change', () => {
        splitConfirmations[i].checked = false;
        splitReferences[i].value = '';
        splitSenders[i].value = '';
        if (!mixedBox.hidden) {
            splitConfirmations[1].checked = false;
            if (field.value && !(i ? bankTypes : ['cash']).includes(field.selectedOptions[0]?.dataset.type)) {
                changeCalculator(false);
            }
        }
        syncPayment();
    }));
    [...splitAmounts, ...splitReferences, ...splitConfirmations]
        .forEach(field => {
            field.addEventListener('input', renderSplitTender);
            field.addEventListener('change', renderSplitTender);
        });

    const paymentArrangement = document.getElementById('rbPaymentArrangement');
    const paymentMethod = document.getElementById('rbPaymentMethod');
    const paymentMethodGroup = document.getElementById('rbPaymentMethodGroup');
    const paidAmountGroup = document.getElementById('rbPaidAmountGroup');
    const referenceGroup = document.getElementById('rbReferenceGroup');
    const proofGroup = document.getElementById('rbProofGroup');
    const manualReceiptGroup = document.getElementById('rbManualReceiptGroup');
    const manualReceipt = document.getElementById('rbManualReceipt');

    const referenceInput = form.querySelector('[name="reference_number"]');
    const proofInput = form.querySelector('[name="payment_proof"]');

    const checkoutModal = document.getElementById('rbCheckoutModal');
    const checkoutContinueBtn = document.getElementById('rbCheckoutContinueBtn');
    const quickCashBtn = document.getElementById('rbQuickCashBtn');
    const quickCashExpand = document.getElementById('rbQuickCashExpand');
    const customerSelect = document.getElementById('rbCustomerSelect');

    // TISH-POS-CUSTOMER-SEARCH-V2925
    const customerLabel = customer => customer.name + (customer.phone ? ' — ' + customer.phone : '');

    /** Customers registered after this page was opened, here or on another device, join the list. */
    async function refreshCustomers() {
        try {
            const response = await fetch(customersUrl, {credentials: 'same-origin', headers: {Accept: 'application/json'}});
            if (!response.ok) return;
            const known = new Map([...customerSelect.options].map(option => [option.value, option]));
            for (const customer of (await response.json()).customers) {
                const option = known.get(String(customer.id));
                if (option) option.textContent = customerLabel(customer);
                else customerSelect.add(new Option(customerLabel(customer), String(customer.id)));
            }
        } catch (_) {
            // Offline: the customers already on the page stay available.
        }
    }

    /** Lists matches under the box; the customer changes only when the cashier picks one. */
    function tishCustomerSearch({select, query, results, count}) {
        const normalize = value => String(value || '').normalize('NFKC').toLowerCase()
            .replace(/[٠-٩]/g, c => String(c.charCodeAt(0) - 0x660))
            .replace(/[۰-۹]/g, c => String(c.charCodeAt(0) - 0x6f0))
            .replace(/[\u064b-\u065f\u0670\u0640]/g, '')
            .replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/\s+/g, ' ').trim();
        const digits = value => normalize(value).replace(/\D/g, '');
        function clear() {
            query.value = '';
            results.replaceChildren();
            results.hidden = true;
            count.textContent = '';
        }
        function choose(option) {
            if (option.disabled || option.parentElement?.disabled) return;
            select.value = option.value;
            select.dispatchEvent(new Event('change', {bubbles:true}));
            clear();
            select.focus({preventScroll:true});
        }
        function render() {
            const search = normalize(query.value);
            results.replaceChildren();
            if (!search) { results.hidden = true; count.textContent = ''; return; }
            const phoneSearch = /^[+\d\s().-]+$/.test(search) && digits(search).length > 0;
            const words = search.split(' ');
            const matches = Array.from(select.options).filter(option => {
                if (option.disabled || option.parentElement?.disabled) return false;
                const label = normalize(option.textContent);
                if (phoneSearch) return digits(label).includes(digits(search));
                return words.every(word => label.includes(word));
            });
            count.textContent = matches.length
                ? 'تم العثور على ' + matches.length + ' عميل' + (matches.length > 12 ? ' — أول 12 نتيجة، ضيّق البحث' : '')
                : 'لا توجد نتائج مطابقة. يمكنك تعديل البحث أو إضافة عميل جديد إن كانت لديك الصلاحية.';
            const fragment = document.createDocumentFragment();
            for (const option of matches.slice(0,12)) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'tish-customer-result';
                button.textContent = option.textContent.trim();
                button.addEventListener('click', () => choose(option));
                fragment.appendChild(button);
            }
            results.appendChild(fragment);
            results.hidden = matches.length === 0;
        }
        query.addEventListener('input', render);
        query.addEventListener('keydown', event => {
            if (event.isComposing) return;
            if (event.key === 'Enter') {
                event.preventDefault(); event.stopPropagation();
                results.querySelector('button')?.click();
            } else if (event.key === 'ArrowDown' && !results.hidden) {
                event.preventDefault(); results.querySelector('button')?.focus();
            } else if (event.key === 'Escape' && query.value) {
                event.preventDefault(); event.stopPropagation(); clear();
            }
        });
        results.addEventListener('keydown', event => {
            const buttons = [...results.querySelectorAll('button')];
            const index = buttons.indexOf(document.activeElement);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const next = index + (event.key === 'ArrowDown' ? 1 : -1);
                if (next < 0) query.focus();
                else buttons[Math.min(next, buttons.length - 1)]?.focus();
            }
        });
        select.addEventListener('change', clear);
        return {clear, render};
    }

    (() => {
        const wrap = document.getElementById('tishPosCustomerSearch');
        const query = document.getElementById('tishPosCustomerQuery');
        const results = document.getElementById('tishPosCustomerResults');
        const count = document.getElementById('tishPosCustomerCount');
        if (!wrap || !query || !results || !count || !customerSelect) return;
        const search = tishCustomerSearch({select: customerSelect, query, results, count});
        const modal = document.getElementById('rbCheckoutModal');
        if (modal) new MutationObserver(() => {
            if (modal.hidden) search.clear();
            else void refreshCustomers().then(search.render);
        }).observe(modal, {attributes:true,attributeFilter:['hidden']});
        wrap.hidden = false;
    })();

    const quickCustomerModal = document.getElementById('rbQuickCustomerModal');
    const quickCustomerOpen = document.getElementById('rbQuickCustomerOpen');
    const quickCustomerSave = document.getElementById('rbQuickCustomerSave');
    const quickCustomerName = document.getElementById('rbQuickCustomerName');
    const quickCustomerPhone = document.getElementById('rbQuickCustomerPhone');
    const quickCustomerError = document.getElementById('rbQuickCustomerError');
    const quickCustomerType = document.getElementById('rbQuickCustomerType');
    const quickCustomerScope = document.getElementById('rbQuickCustomerScope');
    const quickCustomerAllowCredit = document.getElementById('rbQuickCustomerAllowCredit');
    const newCustomerBtn = document.getElementById('rbNewCustomerBtn');
    let quickCustomerSaving = false;
    let quickCustomerOpener = quickCustomerOpen;
    // Set by the open order's window: it comes back with the new customer, or null when none was added.
    let quickCustomerDone = null;
    function finishQuickCustomer(id = null) {
        const done = quickCustomerDone;
        quickCustomerDone = null;
        done?.(id);
    }

    function quickValue(id) {
        return document.getElementById(id)?.value?.trim() || '';
    }
    function syncQuickCustomerFields() {
        const isInstitution = quickCustomerType?.value !== 'individual';
        quickCustomerModal.querySelectorAll('[data-quick-institution]').forEach(el => {
            el.hidden = !isInstitution;
        });
        if (!isInstitution) {
            if (quickCustomerScope) quickCustomerScope.value = 'branch';
            if (quickCustomerAllowCredit) quickCustomerAllowCredit.checked = false;
        }
        const selected = isInstitution && quickCustomerScope?.value === 'selected';
        const locationGroup = document.getElementById('rbQuickCustomerLocations');
        if (locationGroup) locationGroup.hidden = !selected;
        const creditFields = document.getElementById('rbQuickCustomerCreditFields');
        if (creditFields) creditFields.hidden = !(isInstitution && quickCustomerAllowCredit?.checked);
    }
    quickCustomerType?.addEventListener('change', syncQuickCustomerFields);
    quickCustomerScope?.addEventListener('change', syncQuickCustomerFields);
    quickCustomerAllowCredit?.addEventListener('change', syncQuickCustomerFields);

    function closeQuickCustomer() {
        if (!quickCustomerModal || quickCustomerSaving) return;
        quickCustomerModal.hidden = true;
        quickCustomerModal.setAttribute('aria-hidden', 'true');
        quickCustomerModal.classList.remove('rb-quick-customer-visible');
        quickCustomerOpener?.focus();
        finishQuickCustomer();
    }
    // One window for both buttons: beside the customer list, and in the top bar with no order started.
    function openQuickCustomer(event) {
        quickCustomerOpener = event.currentTarget;
        quickCustomerModal.querySelectorAll('input:not([type="checkbox"]),textarea').forEach(field => {
            field.value = '';
        });
        quickCustomerModal.querySelectorAll('input[type="checkbox"]').forEach(field => {
            field.checked = false;
        });
        quickCustomerName.value = '';
        quickCustomerPhone.value = '';
        quickCustomerType.value = 'individual';
        if (quickCustomerScope) quickCustomerScope.value = 'branch';
        const terms = document.getElementById('rbQuickCustomerPaymentTerms');
        if (terms) terms.value = '0';
        const cycle = document.getElementById('rbQuickCustomerBillingCycle');
        if (cycle) cycle.value = 'immediate';
        syncQuickCustomerFields();
        quickCustomerError.hidden = true;
        quickCustomerError.textContent = '';
        quickCustomerModal.hidden = false;
        quickCustomerModal.setAttribute('aria-hidden', 'false');
        quickCustomerModal.classList.add('rb-quick-customer-visible');
        quickCustomerName.focus();
    }
    quickCustomerOpen?.addEventListener('click', openQuickCustomer);
    newCustomerBtn?.addEventListener('click', openQuickCustomer);
    quickCustomerModal?.querySelectorAll('[data-close-quick-customer]').forEach(button => {
        button.addEventListener('click', closeQuickCustomer);
    });
    quickCustomerSave?.addEventListener('click', async () => {
        if (quickCustomerSaving || !quickCustomerUrl) return;
        const name = quickCustomerName.value.trim();
        const phone = quickCustomerPhone.value.trim();
        if (!name) {
            quickCustomerError.textContent = 'أدخل اسم العميل.';
            quickCustomerError.hidden = false;
            quickCustomerName.focus();
            return;
        }
        quickCustomerSaving = true;
        quickCustomerSave.disabled = true;
        quickCustomerSave.textContent = 'جارٍ الحفظ...';
        quickCustomerError.hidden = true;
        try {
            const response = await fetch(quickCustomerUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('[name="_token"]').value,
                },
                body: JSON.stringify({
                    name, phone: phone || null, location_id: locationId,
                    customer_type: quickCustomerType.value,
                    secondary_phone: quickValue('rbQuickCustomerSecondaryPhone') || null,
                    contact_person: quickCustomerType.value !== 'individual'
                        ? quickValue('rbQuickCustomerContactPerson') || null : null,
                    tax_number: quickCustomerType.value !== 'individual'
                        ? quickValue('rbQuickCustomerTaxNumber') || null : null,
                    address: quickValue('rbQuickCustomerAddress') || null,
                    notes: quickValue('rbQuickCustomerNotes') || null,
                    scope: quickCustomerType.value !== 'individual'
                        ? (quickCustomerScope?.value || 'branch') : 'branch',
                    location_ids: quickCustomerScope?.value === 'selected'
                        && quickCustomerType.value !== 'individual'
                        ? [...quickCustomerModal.querySelectorAll('[data-quick-location]:checked')]
                            .map(field => Number(field.value)) : [],
                    allow_credit: quickCustomerType.value !== 'individual'
                        && Boolean(quickCustomerAllowCredit?.checked),
                    ...(quickCustomerAllowCredit?.checked && quickCustomerType.value !== 'individual' ? {
                        credit_limit: quickValue('rbQuickCustomerCreditLimit') || null,
                        billing_cycle: quickValue('rbQuickCustomerBillingCycle') || 'immediate',
                        payment_terms_days: Number(quickValue('rbQuickCustomerPaymentTerms') || 0),
                    } : {}),
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                const firstError = Object.values(data.errors || {}).flat()[0];
                throw new Error(firstError || data.message || 'تعذر حفظ العميل.');
            }
            const customer = data.customer;
            // An open order keeps its own customer until the cashier changes it there.
            const choose = !unifiedEditActive();
            customerSelect.add(new Option(customer.name + (customer.phone ? ' — ' + customer.phone : ''), String(customer.id), choose, choose));
            if (choose) {
                customerSelect.value = String(customer.id);
                customerSelect.dispatchEvent(new Event('change', {bubbles:true}));
            }
            const forOpenOrder = Boolean(quickCustomerDone);
            closeQuickCustomerAfterSave();
            finishQuickCustomer(customer.id);
            statusMessage(forOpenOrder ? `تم حفظ ${customer.name}. اضغط «حفظ» لتثبيته على الطلب.`
                : choose ? `تم حفظ ${customer.name} واختياره للطلب الجديد.`
                : `تم حفظ ${customer.name}. لاختياره للطلب المفتوح اضغط «العميل».`, 'success');
        } catch (error) {
            quickCustomerError.textContent = error.message || 'تعذر حفظ العميل.';
            quickCustomerError.hidden = false;
        } finally {
            quickCustomerSaving = false;
            quickCustomerSave.disabled = false;
            quickCustomerSave.textContent = 'حفظ العميل';
        }
    });
    function closeQuickCustomerAfterSave() {
        quickCustomerModal.hidden = true;
        quickCustomerModal.setAttribute('aria-hidden', 'true');
        quickCustomerModal.classList.remove('rb-quick-customer-visible');
        (quickCustomerOpener === newCustomerBtn ? newCustomerBtn : customerSelect).focus();
    }

    /** Corrects a registered customer's name, phones and address, in the cashier's own window. */
    async function editCustomerDetails(id, saved = () => {}) {
        if (!customerDetailsUrl || !Number(id)) return;
        const url = customerDetailsUrl.replace('__ID__', Number(id));
        const send = async (options = {}) => {
            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                }
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر الحفظ. حاول مرة ثانية.');
            return data.customer;
        };
        const words = error => error instanceof TypeError ? 'انقطع الاتصال. حاول مرة ثانية.' : error.message;

        const dialog = document.createElement('dialog');
        dialog.className = 'tish-pos-ask tish-order-details';
        dialog.dir = 'rtl';
        dialog.setAttribute('aria-label', 'تعديل بيانات العميل');
        dialog.innerHTML = `
            <form>
                <h3>تعديل بيانات العميل</h3>
                <fieldset disabled>
                    <label>الاسم *<input name="name" maxlength="150" required autocomplete="off"></label>
                    <label>رقم الجوال<input name="phone" type="tel" dir="ltr" maxlength="20" autocomplete="off"></label>
                    <label>هاتف بديل<input name="secondary_phone" type="tel" dir="ltr" maxlength="20" autocomplete="off"></label>
                    <label>العنوان<input name="address" maxlength="500" autocomplete="off"></label>
                </fieldset>
                <p role="alert">جارٍ تحميل البيانات...</p>
                <div class="tish-pos-ask-actions">
                    <button type="submit" disabled>حفظ</button>
                    <button type="button" data-back>رجوع</button>
                </div>
            </form>`;
        const editor = dialog.querySelector('form');
        const box = dialog.querySelector('fieldset');
        const save = dialog.querySelector('[type=submit]');
        const note = dialog.querySelector('[role=alert]');
        const names = ['name', 'phone', 'secondary_phone', 'address'];
        const say = (text, bad = false) => { note.textContent = text; note.classList.toggle('is-error', bad); };
        const lock = busy => { box.disabled = busy; save.disabled = busy; };
        let saving = false;

        dialog.querySelector('[data-back]').addEventListener('click', () => { if (!saving) dialog.close(); });
        dialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
        dialog.addEventListener('close', () => dialog.remove());
        editor.addEventListener('submit', async event => {
            event.preventDefault();
            if (saving) return;
            const values = Object.fromEntries(names.map(name => [name, editor.elements[name].value.trim() || null]));
            if (!values.name) { say('اكتب اسم العميل.', true); return; }

            saving = true;
            lock(true);
            say('جارٍ الحفظ...');
            try {
                const customer = await send({ method: 'PATCH', body: JSON.stringify(values) });
                const label = customer.name + (customer.phone ? ' — ' + customer.phone : '');
                const option = [...customerSelect.options].find(item => Number(item.value) === Number(customer.id));
                if (option) option.textContent = label;
                if (unifiedEditState && Number(unifiedEditState.snapshot.customer_id) === Number(customer.id)) {
                    unifiedEditState.snapshot.customer_name = customer.name;
                    unifiedEditBanner();
                }
                saving = false;
                dialog.close();
                saved(label);
                statusMessage('تم حفظ بيانات العميل.', 'success');
            } catch (error) {
                saving = false;
                lock(false);
                say(words(error), true);
            }
        });

        document.body.append(dialog);
        dialog.showModal();
        try {
            const customer = await send();
            for (const name of names) editor.elements[name].value = customer[name] || '';
            say('');
            lock(false);
            editor.elements.name.focus();
        } catch (error) {
            say(words(error), true);
        }
    }

    const customerEdit = document.getElementById('rbCustomerEdit');
    const syncCustomerEdit = () => { if (customerEdit) customerEdit.hidden = !customerSelect.value; };
    customerEdit?.addEventListener('click', () => editCustomerDetails(customerSelect.value));
    customerSelect.addEventListener('change', syncCustomerEdit);
    customerSelect.addEventListener('change', () => tishMarkDetails());
    form.querySelector('[name="notes"]')?.addEventListener('input', () => tishMarkDetails());
    // The payment window and the customer window are one; it may open with a restored customer.
    new MutationObserver(syncCustomerEdit).observe(document.getElementById('rbCheckoutModal'), {attributes: true, attributeFilter: ['hidden']});

    const newOrderBtn = document.getElementById('rbNewOrderBtn');
    const newOrderConfirm = document.getElementById('rbNewOrderConfirm');
    let resolveNewOrderConfirmation = null;

    function confirmNewOrder() {
        if (!newOrderConfirm) return Promise.resolve(false);

        return new Promise(resolve => {
            // A second tap must not open another unresolved confirmation.
            if (resolveNewOrderConfirmation) {
                resolve(false);
                return;
            }

            resolveNewOrderConfirmation = resolve;
            newOrderConfirm.hidden = false;
            newOrderConfirm.setAttribute('aria-hidden', 'false');
            newOrderConfirm.querySelector('[data-cancel-new-order]')?.focus();
        });
    }

    function finishNewOrderConfirmation(accepted) {
        const resolve = resolveNewOrderConfirmation;
        if (!resolve) return;

        resolveNewOrderConfirmation = null;
        newOrderConfirm.hidden = true;
        newOrderConfirm.setAttribute('aria-hidden', 'true');
        newOrderBtn?.focus({preventScroll: true});
        resolve(accepted);
    }

    newOrderConfirm?.querySelectorAll('[data-cancel-new-order]').forEach(button => {
        button.addEventListener('click', () => finishNewOrderConfirmation(false));
    });
    document.getElementById('rbConfirmNewOrderButton')?.addEventListener('click', () => {
        finishNewOrderConfirmation(true);
    });
    newOrderConfirm?.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            finishNewOrderConfirmation(false);
        }
        if (event.key === 'Tab') {
            const buttons = [...newOrderConfirm.querySelectorAll('button')];
            const first = buttons[0], last = buttons[buttons.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
    const tableOrderBtn = document.getElementById('rbTableOrderBtn');
    const saveDraftBtn = document.getElementById('rbSaveDraftBtn');
    const billPaymentBtn = document.getElementById('rbBillPaymentBtn');
    const billPrintBtn = document.getElementById('rbBillPrintBtn');
    const kotPrintBtn = document.getElementById('rbKotPrintBtn');

    const qrOrdersBtn = document.getElementById('rbQrOrdersBtn');
    const draftListBtn = document.getElementById('rbDraftListBtn');
    const receiptsBtn = document.getElementById('rbReceiptsBtn');
    const manageAvailabilityBtn = document.getElementById('rbManageAvailabilityBtn');
    const menuAvailabilityModal = document.getElementById('rbMenuAvailabilityModal');
    const menuAvailabilitySearch = document.getElementById('rbMenuAvailabilitySearch');
    const menuAvailabilityResults = document.getElementById('rbMenuAvailabilityResults');
    const menuAvailabilityError = document.getElementById('rbMenuAvailabilityError');
    let availabilityRequest = 0;
    let availabilityBusy = false;
    const existingOrderSearch = document.getElementById('rbExistingOrderSearch');

    const drawer = document.getElementById('rbOrdersDrawer');
    const drawerBackdrop = document.getElementById('rbDrawerBackdrop');
    const drawerTitle = document.getElementById('rbDrawerTitle');
    const drawerSubtitle = document.getElementById('rbDrawerSubtitle');
    const drawerSearchInput = document.getElementById('rbDrawerSearchInput');
    const closeDrawerBtn = document.getElementById('rbCloseDrawer');
    const localDraftSection = document.getElementById('rbLocalDraftSection');
    const localDraftContainer = document.getElementById('rbLocalDraftContainer');
    const serverOrdersTitle = document.getElementById('rbServerOrdersTitle');
    const serverOrdersList = document.getElementById('rbServerOrdersList');
    let recentOrdersMarkup = serverOrdersList.innerHTML;
    const queuedCancelModal = document.getElementById('rbQueuedCancelModal');
    const queuedCancelSelect = document.getElementById('rbQueuedCancelItem');
    const queuedCancelReason = document.getElementById('rbQueuedCancelReason');
    const queuedCancelError = document.getElementById('rbQueuedCancelError');
    const queuedCancelConfirm = document.getElementById('rbQueuedCancelConfirm');
    let queuedCancelOrderId = null;
    let queuedCancelPending = false;
    async function checkCartAvailability() {
        if (unifiedEditActive()) { return; }

        const ids = [...new Set([...cart.values()].map(item => Number(item.product_id || item.id)).filter(Boolean))];
        if (!ids.length) return true;
        const url = new URL(cartAvailabilityUrl, window.location.origin);
        url.searchParams.set('location_id', String(locationId));
        ids.forEach(id => url.searchParams.append('ids[]', String(id)));
        [...cart.values()].forEach((item, index) => {
            url.searchParams.set('items[' + index + '][product_id]', String(item.product_id || item.id));
            if (item.variant_id) url.searchParams.set('items[' + index + '][product_variant_id]', String(item.variant_id));
            url.searchParams.set('items[' + index + '][quantity]', String(item.quantity));

            // TISH-CART-DEMAND-V12

            (item.modifiers || []).forEach(
                (modifier, modifierIndex) => {

                    const key =
                        'items[' + index + '][modifiers]['
                        + modifierIndex + ']';

                    url.searchParams.set(
                        key + '[modifier_id]',
                        String(modifier.modifier_id)
                    );

                    url.searchParams.set(
                        key + '[quantity]',
                        String(modifier.quantity || 1)
                    );
                }
            );

        });
        const response = await fetch(url, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
        // TISH-POS-LIVE-TRACE-V34.1
        const trace = response.headers.get('X-Tish-POS-Trace');
        const traceLabel = trace
            ? ' | مرجع الفحص: '+trace.substring(0,8)
            : '';

        if (!response.ok) {

            let detail = '';

            if (response.status === 422) {

                const problem = await response.json().catch(()=>({}));

                const first = Object.values(
                    problem.errors || {}
                ).flat()[0] || problem.message || '';

                if (/[\u0600-\u06ff]/.test(String(first))) {
                    detail = String(first).substring(0,500);
                }
            }

            if (response.status === 401 || response.status === 419) {

                detail = 'انتهت جلسة الكاشير. حدّث الصفحة وسجل الدخول عند الحاجة.';

            } else if (response.status === 403) {

                detail = 'لا توجد صلاحية كافية لتنفيذ فحص البيع.';

            } else if (response.status === 414) {

                detail = 'حجم بيانات السلة أكبر من الحد المسموح.';
            }

            throw new Error(
                'تعذر فحص توفر الأصناف — HTTP '+
                response.status+
                (detail ? ': '+detail : '')+
                traceLabel
            );
        }

        const data = await response.json();

        // TISH-MODIFIER-STOCK-V11.2

        if (!Array.isArray(data.modifier_availability)) {
            throw new Error(
                'تعذر التحقق من توفر الإضافات.'
            );
        }

        const modifierStock = new Map(
            data.modifier_availability.map(
                row => [
                    Number(row.modifier_id),
                    row.available === true
                ]
            )
        );

        const unavailableModifiers = [];

        for (const item of cart.values()) {

            for (const selected of item.modifiers || []) {

                if (
                    modifierStock.get(
                        Number(selected.modifier_id)
                    ) !== true
                ) {

                    unavailableModifiers.push(
                        selected.name ||
                        ('#'+selected.modifier_id)
                    );
                }
            }
        }

        if (unavailableModifiers.length) {

            throw new Error(
                'الإضافات التالية غير متوفرة: ' +
                [...new Set(unavailableModifiers)]
                    .join('، ') +
                '. يرجى تعديل الطلب قبل المتابعة.'
            );
        }

        if (!Array.isArray(data.unavailable_ids)) throw new Error('تعذر التحقق من توفر الأصناف. لم يتم إرسال الطلب.');
        if (data.unavailable_ids.length) {
            const names = data.unavailable_ids.map(id => {
                const product = productCache.get(Number(id));
                return product?.name || ('#' + id);
            });
            throw new Error('هذه الأصناف لم تعد متاحة في منيو الفرع: ' + names.join('، ') + '. حدّث المنيو أو احذفها من السلة.');
        }
        if (Array.isArray(data.ingredient_shortages) && data.ingredient_shortages.length) {
            const ingredients = [...new Set(data.ingredient_shortages.map(row => row.ingredient))];
            throw new Error('مكونات غير متوفرة أو وصفات غير مكتملة: ' + ingredients.join('، ') +
                '. راجع المخزون أو اطلب من المسؤول تعطيل الصنف. لم يتم إرسال الطلب أو تسجيل دفع.');
        }
        return true;
    }
    const draftPreviewModal = document.getElementById('rbDraftPreviewModal');
    const draftPreviewBody = document.getElementById('rbDraftPreviewBody');
    const draftPreviewRestore = document.getElementById('rbDraftPreviewRestore');
    const draftPreviewSave = document.getElementById('rbDraftPreviewSave');
    const draftPreviewCancel = document.getElementById('rbDraftPreviewCancel');
    const draftCancelReasonGroup = document.getElementById('rbDraftCancelReasonGroup');
    const draftCancelReason = document.getElementById('rbDraftCancelReason');
    const draftEditError = document.getElementById('rbDraftEditError');
    let activeServerDraft = null;
    let pendingDraftCancellation = false;
    const draftPreviewOpen = document.getElementById('rbDraftPreviewOpen');
    let draftRequest = 0;
    let draftSearchTimer;
    let receiptSearchTimer;
    let receiptRequest = 0;
    let currentDraftPreview = null;
    let qrRequest = 0;

    // TISH-QR-LIVE-DRAWER-V274
    let qrLoading = false;
    let qrLoadedPages = 1;
    let qrLastSnapshot = '';
    let qrLastRefresh = 0;
    let qrFetchAbort = null;
    let qrSearchTimer;

    const cart = new Map();
    let activeCategory = '__all__';
    let activeBrand = '__all__';
    let pendingAction = 'bill_payment';
    let drawerMode = 'all';
    let matchingTotal = @json($catalogTotal);
    let hasMoreProducts = @json($catalogHasMore);
    let nextCatalogPage = 2;
    let catalogLoading = false;
    let catalogError = false;
    let catalogRequest = 0;
    let catalogAbort = null;
    let searchTimer = null;
    let pendingProduct = null;
    let previousFocus = null;
    // Full active POS catalogue is kept in this tab between page navigation.
    // Cache is user+branch scoped, short-lived (5 minutes), never shared across
    // sessions and never used to bypass checkout's server-side validations.
    // TISH-POS-IMAGE-CACHE-V17-1
    const catalogStorageKey = `tish_pos_catalog_v3_${cashierUserId}_${locationId}`;
    const catalogTtlMs = 5 * 60 * 1000;
    let completeCatalog = !hasMoreProducts;
    let allProducts = completeCatalog ? products.slice() : [];
    try {
        const cached = JSON.parse(sessionStorage.getItem(catalogStorageKey) || 'null');
        if (cached?.version === 3
            && cached.savedAt > Date.now() - catalogTtlMs
            && Array.isArray(cached.products)
            && cached.products.length === cached.total
            && cached.products.every(product => Number.isInteger(Number(product.id)))) {
            allProducts = cached.products;
            products = allProducts.slice();
            completeCatalog = true;
            matchingTotal = cached.total;
            hasMoreProducts = false;
            nextCatalogPage = 2;
        }
    } catch (_) { /* Private browsing or storage quota: server payload still works. */ }

    function saveCompleteCatalog() {
        if (!completeCatalog) return;
        try {
            sessionStorage.setItem(catalogStorageKey, JSON.stringify({
                version: 3, savedAt: Date.now(), total: allProducts.length,
                products: allProducts,
            }));
        } catch (_) { /* The live catalogue remains available in memory. */ }
    }

    function filterLoadedCatalog() {
        if (!completeCatalog || activeCategory === '__popular__') return false;
        ++catalogRequest;
        catalogAbort?.abort();
        clearTimeout(searchTimer);
        searchTimer = null;
        const search = normalizeSearch(productSearch.value);
        products = allProducts.filter(product => {
            if (activeCategory !== '__all__' && Number(product.category_id) !== Number(activeCategory)) return false;
            if (activeBrand !== '__all__' && Number(product.brand_id) !== Number(activeBrand)) return false;
            if (!search) return true;
            return [product.name, product.description, product.category, product.brand,
                product.sku, product.barcode].some(value => normalizeSearch(value).includes(search));
        });
        matchingTotal = products.length;
        hasMoreProducts = false;
        catalogLoading = false;
        catalogError = false;
        renderProducts();
        return true;
    }

    const productCache = new Map(products.map(product => [Number(product.id), product]));
    if (completeCatalog && allProducts.length) saveCompleteCatalog();

    function normalizeSearch(value) {
        return String(value || '').toLocaleLowerCase('ar')
            .normalize('NFKD')
            .replace(/[\u064b-\u065f\u0670]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/ى/g, 'ي')
            .replace(/ة/g, 'ه')
            .replace(/ـ/g, '')
            .trim();
    }

    // Never expose a saved cashier draft to a different signed-in user on a
    // shared terminal. Legacy branch-only drafts are intentionally not imported.
    const draftKey = `restaurant_pos_draft_v3_${cashierUserId}_${locationId}`;
    try { localStorage.removeItem(`restaurant_pos_draft_${locationId}`); } catch (_) {}
    const savedDraftsKey = draftKey + '_saved';
    let selectedLocalDraft = null;
    function savedDrafts() {
        const raw = localStorage.getItem(savedDraftsKey);
        const rows = raw ? JSON.parse(raw) : [];
        if (!Array.isArray(rows)) throw new Error('Invalid draft storage');
        return rows;
    }
    const posAttemptKey = `tish_pos_attempt_${cashierUserId}_${locationId}`;
    const posRequestTokenInput = document.getElementById('rbPosRequestToken');
    function checkoutFingerprint() {
        return JSON.stringify(Array.from(new FormData(form).entries())
            .filter(([key]) => key !== '_token' && key !== 'pos_request_token')
            .map(([key, value]) => [key, value instanceof File
                ? [value.name, value.size, value.lastModified] : String(value)]));
    }
    function checkoutRequestToken() {
        const fingerprint = checkoutFingerprint();
        let attempt = null;
        try { attempt = JSON.parse(sessionStorage.getItem(posAttemptKey) || 'null'); } catch (_) {}
        if (!attempt || attempt.fingerprint !== fingerprint) {
            const random = window.crypto?.randomUUID?.();
            if (!random) {
                throw new Error('المتصفح لا يدعم توليد رمز طلب آمن. افتح النظام عبر HTTPS أو localhost.');
            }
            attempt = {fingerprint, token: random};
            sessionStorage.setItem(posAttemptKey, JSON.stringify(attempt));
        }
        posRequestTokenInput.value = attempt.token;
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function money(value) {
        return `₪${Number(value || 0).toFixed(2)}`;
    }

    function applicableGroups(product, variantId) {
        const groups = new Map();
        product.modifier_groups.forEach(group => {
            if (group.product_variant_id && Number(group.product_variant_id) !== Number(variantId)) return;
            if (!groups.has(group.id) || group.product_variant_id) groups.set(group.id, group);
        });
        return [...groups.values()];
    }

    // TISH-UNIFIED-EDIT-CART-STATE-V1

    let unifiedEditState = null;

    function unifiedEditActive() {
        return unifiedEditState !== null;
    }

    function unifiedEditBlockedAction() {
        statusMessage(
            'أنت في وضع تعديل طلب سابق. احفظ التعديلات أو اخرج من وضع التعديل أولاً.',
            'error'
        );
    }

    // TISH-UNIFIED-EDIT-LOAD-V1

    const unifiedEditStyle = document.createElement('style');

    unifiedEditStyle.textContent = `
        .rb-product-card.tish-unified-original-product {
            border-color:#36956a !important;
            background:#eaf5ee !important;
            box-shadow:inset 0 0 0 1px #36956a;
        }
    `;

    document.head.appendChild(unifiedEditStyle);


    let unifiedEditLoading = false;

    window.addEventListener('beforeunload', event => {
        if (!unifiedEditActive()) return;

        const dirty = unifiedEditState.busy
            || unifiedEditState.pendingPayload
            || unifiedEditCancelledIds().length
            || unifiedEditReductions().length
            || [...cart.values()].some(row => row.unified_new);

        if (dirty) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    function unifiedEditBanner() {
        let banner = document.getElementById('rbUnifiedEditBanner');

        if (!banner) {
            banner = document.createElement('section');
            banner.id = 'rbUnifiedEditBanner';
            cartItems.before(banner);
        }

        banner.hidden = !unifiedEditActive();
        document.querySelector('.rb-order-panel').classList.toggle('tish-editing', unifiedEditActive());
        billPrintBtn.querySelector('.rb-action-title').textContent = unifiedEditActive()
            ? 'طباعة الفاتورة' : 'إتمام وطباعة';

        unifiedEditRemember();

        if (!unifiedEditActive()) {
            banner.replaceChildren();
            return;
        }

        const state = unifiedEditState;
        const totals = unifiedEditTotals();

        const dirty = unifiedEditDirty();
        const locked = state.busy || Boolean(state.pendingPayload);
        const table = state.table;
        const channel = state.snapshot.sales_channel;
        const hospitality = state.snapshot.hospitality;

        banner.innerHTML = `
            <div>
                <strong>${escapeHtml(table?.name || 'طلب مفتوح')}<small>${escapeHtml([state.snapshot.order_number, state.snapshot.customer_name].filter(Boolean).join(' — '))}</small></strong>
                ${table ? '<button type="button" data-unified-edit-table>خيارات الطاولة</button>' : ''}
                <button type="button" data-unified-edit-exit>إغلاق الطلب</button>
            </div>
            <div class="tish-open-order-controls">
                <button type="button" data-unified-channel ${channel?.url ? '' : 'disabled'}>قناة البيع: ${escapeHtml(channel?.name || 'غير محددة')}${channel?.reference ? ' · ' + escapeHtml(channel.reference) : ''}</button>
                <button type="button" data-unified-hospitality ${hospitality?.modes?.length ? '' : 'disabled'}>ضيافة</button>
            </div>
            ${dirty ? `<div>${money(Number(state.snapshot.total))} ← <b>${money(totals.total)}</b>${totals.discount > 0.004
                ? '<small>يُعاد احتساب الخصم عند الحفظ</small>' : ''}</div>` : ''}
        `;

        banner.querySelector('[data-unified-edit-exit]').addEventListener('click', unifiedEditExit);
        banner.querySelector('[data-unified-edit-table]')?.addEventListener('click', async () => {
            await unifiedEditExit();
            if (!unifiedEditActive()) await window.tishShowTableAccount?.(table.id);
        });
        banner.querySelector('[data-unified-channel]').addEventListener('click', () => unifiedEditOrderAction('channel'));
        banner.querySelector('[data-unified-hospitality]').addEventListener('click', () => unifiedEditOrderAction('hospitality'));
        banner.querySelectorAll('button').forEach(button => { button.disabled = button.disabled || locked; });
        banner.querySelector('[data-unified-channel]').title = channel?.url ? 'تغيير قناة الطلب' : 'تغيير القناة غير متاح لهذا الحساب أو الصلاحية';
        banner.querySelector('[data-unified-hospitality]').title = hospitality?.modes?.length ? 'اعتماد ضيافة على الطلب المحفوظ' : 'الضيافة غير متاحة لهذا الحساب أو الصلاحية';

        const restricted = unifiedEditRestricted();

        // Paying and sending to the kitchen save first, so this is only for
        // a change that is saved on its own.
        if (dirty || locked) {
            const save = document.createElement('button');
            save.type = 'button';
            save.className = 'tish-edit-save';
            save.textContent = state.busy
                ? 'جار حفظ التعديلات...'
                : state.pendingPayload
                    ? 'التحقق بإعادة نفس محاولة الحفظ'
                    : 'حفظ التعديلات';
            save.disabled = state.busy || (restricted && !state.pendingPayload);
            save.addEventListener('click', unifiedEditSave);
            banner.appendChild(save);
        }

        if (restricted || state.pendingPayload) {
            const notice = document.createElement('p');

            notice.textContent = restricted
                ? (state.snapshot.has_payments
                    ? 'سُجّلت دفعة على هذا الطلب، لذلك لا تتغير أصنافه من هنا.'
                    : 'هذا الحساب يحتاج إلى إجراءات التسوية المخصصة.')
                : 'نتيجة الحفظ غير مؤكدة. أعد نفس المحاولة دون تغيير البيانات.';

            banner.appendChild(notice);
        }
    }

    // TISH-UNIFIED-EDIT-SUBMIT-V1

    function unifiedEditDirty() {
        return Boolean(unifiedEditCancelledIds().length
            || unifiedEditReductions().length
            || [...cart.values()].some(row => row.unified_new));
    }

    // The open order survives a page refresh in this tab, for this cashier only.
    const unifiedEditOpenKey = 'tish_open_order_v1_' + cashierUserId + '_' + locationId;

    function unifiedEditRemember() {
        try {
            if (!unifiedEditActive()) { sessionStorage.removeItem(unifiedEditOpenKey); return; }
            const {endpoint, snapshot, table, additionPrintTokens, additionPrinted} = unifiedEditState;
            sessionStorage.setItem(unifiedEditOpenKey, JSON.stringify({
                endpoint, order_id: snapshot.order_id, table, additionPrintTokens, additionPrinted
            }));
        } catch (_) {}
    }

    async function unifiedEditReopen() {
        let last = null;
        try { last = JSON.parse(sessionStorage.getItem(unifiedEditOpenKey) || 'null'); } catch (_) {}
        // Something newer on the screen always wins.
        if (!last?.endpoint || unifiedEditActive() || cart.size || rbSubmitting || tishRecoveryAttempt()) return;
        if (!await window.tishOpenOrderInCart(last.endpoint, last.order_id, last.table)) {
            unifiedEditRemember();
            return;
        }
        // Paid meanwhile, perhaps on another screen: nothing is left to do here.
        if (unifiedEditRestricted()) {
            unifiedEditClose();
            statusMessage('الطلب الذي كان مفتوحًا تم دفعه.');
            return;
        }
        unifiedEditState.additionPrintTokens = last.additionPrintTokens;
        unifiedEditState.additionPrinted = last.additionPrinted;
        unifiedEditRemember();
    }
    window.addEventListener('load', () => void unifiedEditReopen());

    /** Leaves an open order that has nothing unsaved; true when none is open any more. */
    function unifiedEditLeaveClean() {
        if (!unifiedEditActive()) return true;
        if (unifiedEditLoading || unifiedEditState.busy
            || unifiedEditState.pendingPayload || unifiedEditDirty()) return false;
        unifiedEditClose();
        return true;
    }

    function unifiedEditClose() {
        const previous = unifiedEditState.previousCart;

        cart.clear();
        previous.forEach((row, key) => cart.set(key, row));
        unifiedEditState = null;
        unifiedEditBanner();

        // Nothing was waiting: the next customer starts with clean fields.
        if (cart.size) renderCart();
        else tishRestoreFreshSale();
    }

    /** Takes back an item the customer was already served. */
    async function unifiedEditReturn(row) {
        const state = unifiedEditState;
        if (unifiedEditDirty()) {
            statusMessage('احفظ التعديلات أولًا ثم أرجع الصنف.', 'error');
            return;
        }

        const line = row.original_snapshot;
        if (!await window.tishReturnItem(state.snapshot.order_number, state.snapshot.return, {
            id: line.order_item_id, name: line.name, quantity: line.quantity, total: line.line_total
        }) || unifiedEditState !== state) return;

        // The order is complete now: it is collected from its table or the list.
        unifiedEditClose();
        statusMessage('تم إرجاع الصنف وتعديل الفاتورة.', 'success');
        if (state.table) await window.tishShowTableAccount?.(state.table.id);
    }

    /** Customer, discount and notes of the open order; saved on the order itself. */
    function unifiedEditDetails(focus, draft = null) {
        const state = unifiedEditState;
        if (!state || state.busy || state.pendingPayload) return;
        if (unifiedEditRestricted()) {
            statusMessage('لا يتغير العميل أو الخصم من هنا بعد الدفع.', 'error');
            return;
        }

        const saved = state.snapshot;
        const dialog = document.createElement('dialog');
        const mayDiscount = !!document.querySelector('[data-tish-checkout-focus="rbDiscountType"]')?.getClientRects().length;
        dialog.className = 'tish-pos-ask tish-order-details';
        dialog.dir = 'rtl';
        dialog.innerHTML = `
            <form>
                <h3>العميل والخصم — ${escapeHtml(saved.order_number)}</h3>
                <label>البحث عن عميل
                    <input type="search" name="search" placeholder="ابحث بالاسم أو رقم الجوال" autocomplete="off" maxlength="100">
                </label>
                <small data-customer-count role="status" aria-live="polite"></small>
                <div class="tish-customer-results" data-customer-results role="group" aria-label="نتائج البحث عن العملاء" hidden></div>
                <label>عميل الطلب<select name="customer_id"></select></label>
                <button type="button" class="tish-order-customer-edit" data-new-customer ${quickCustomerUrl ? '' : 'hidden'}>+ عميل جديد</button>
                <button type="button" class="tish-order-customer-edit" data-edit-customer hidden>تعديل بيانات العميل</button>
                <fieldset ${mayDiscount ? '' : 'hidden'}>
                    <label>نوع الخصم<select name="discount_type">
                        <option value="none">بدون خصم</option>
                        <option value="percentage">نسبة %</option>
                        <option value="fixed">قيمة ثابتة ₪</option>
                    </select></label>
                    <label>قيمة الخصم<input type="number" name="discount_value" min="0" step="0.01" inputmode="decimal"></label>
                    <label data-reason>سبب الخصم *<input name="discount_reason" maxlength="300" placeholder="مثال: تعويض عن تأخر الطلب"></label>
                </fieldset>
                <label>ملاحظات الطلب<textarea name="notes" rows="2" maxlength="1000"></textarea></label>
                <p role="alert" class="is-error"></p>
                <div class="tish-pos-ask-actions">
                    <button type="submit">حفظ</button>
                    <button type="button" data-back>رجوع</button>
                </div>
            </form>`;

        const fields = dialog.querySelector('form').elements;
        const problem = dialog.querySelector('[role=alert]');
        const changed = () => fields.discount_type.value !== saved.discount_type
            || (fields.discount_type.value !== 'none' && Number(fields.discount_value.value) !== Number(saved.discount_value));
        const sync = () => {
            const none = fields.discount_type.value === 'none';
            fields.discount_value.closest('label').hidden = none;
            dialog.querySelector('[data-edit-customer]').hidden = !customerDetailsUrl || !fields.customer_id.value;
            dialog.querySelector('[data-reason]').hidden = none || !changed();
        };
        const listCustomers = () => {
            const chosen = fields.customer_id.value;
            fields.customer_id.replaceChildren(...[...customerSelect.options]
                .map(option => new Option(option.textContent.trim(), option.value)));
            if (saved.customer_id && ![...fields.customer_id.options].some(option => Number(option.value) === Number(saved.customer_id))) {
                fields.customer_id.add(new Option(saved.customer_name || 'العميل الحالي', saved.customer_id));
            }
            fields.customer_id.value = chosen;
        };
        const values = draft || saved;

        listCustomers();
        fields.customer_id.value = String(values.customer_id || '');
        fields.discount_type.value = values.discount_type;
        fields.discount_value.value = Number(values.discount_value) || '';
        fields.discount_reason.value = draft?.discount_reason || '';
        fields.notes.value = values.notes || '';
        sync();

        const search = tishCustomerSearch({
            select: fields.customer_id, query: fields.search,
            results: dialog.querySelector('[data-customer-results]'), count: dialog.querySelector('[data-customer-count]')
        });
        void refreshCustomers().then(() => { listCustomers(); search.render(); });
        dialog.querySelector('[data-new-customer]').addEventListener('click', event => {
            const typed = Object.fromEntries(['customer_id', 'discount_type', 'discount_value', 'discount_reason', 'notes']
                .map(name => [name, fields[name].value]));
            openQuickCustomer(event);
            quickCustomerDone = id => {
                if (unifiedEditState === state) unifiedEditDetails('rbCustomerSelect', {...typed, customer_id: id || typed.customer_id});
            };
            dialog.close();
            quickCustomerName.focus();
        });
        fields.customer_id.addEventListener('change', sync);
        dialog.querySelector('[data-edit-customer]').addEventListener('click', () => {
            const chosen = fields.customer_id.selectedOptions[0];
            editCustomerDetails(chosen.value, label => { chosen.textContent = label; });
        });
        fields.discount_type.addEventListener('change', sync);
        fields.discount_value.addEventListener('input', sync);
        dialog.querySelector('[data-back]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('cancel', event => { if (state.busy) event.preventDefault(); });
        dialog.addEventListener('close', () => dialog.remove());
        dialog.querySelector('form').addEventListener('submit', async event => {
            event.preventDefault();
            if (state.busy || unifiedEditState !== state) return;

            const none = fields.discount_type.value === 'none' || !(Number(fields.discount_value.value) > 0);
            if (!none && changed() && fields.discount_reason.value.trim().length < 8) {
                problem.textContent = 'اكتب سبب الخصم (ثمانية أحرف على الأقل).';
                fields.discount_reason.focus();
                return;
            }

            state.busy = true;
            unifiedEditBanner();
            fields[fields.length - 2].disabled = true;
            problem.textContent = '';
            let done = false;
            try {
                const response = await fetch(state.endpoint + '/details', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json', 'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                    },
                    body: JSON.stringify({
                        revision: saved.revision,
                        customer_id: Number(fields.customer_id.value) || null,
                        notes: fields.notes.value.trim() || null,
                        discount_type: none ? 'none' : fields.discount_type.value,
                        discount_value: none ? 0 : Number(fields.discount_value.value),
                        discount_reason: fields.discount_reason.value.trim() || null
                    })
                });
                const data = await response.json();
                if (!response.ok || data.ok !== true) {
                    throw Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر الحفظ.');
                }
                done = true;
            } catch (error) {
                problem.textContent = error instanceof TypeError
                    ? 'انقطع الاتصال. ارجع وافتح الطلب من جديد لتتأكد إن كان التغيير محفوظًا.' : error.message;
            } finally {
                state.busy = false;
                fields[fields.length - 2].disabled = false;
                unifiedEditBanner();
            }
            if (!done) return;

            dialog.close();
            await window.tishOpenOrderInCart(state.endpoint, saved.order_id, state.table);
            window.dispatchEvent(new CustomEvent('tish:account-refresh'));
            if (unifiedEditActive()) {
                statusMessage(`تم الحفظ. الإجمالي ${money(Number(unifiedEditState.snapshot.total))}.`, 'success');
            }
        });

        document.body.append(dialog);
        dialog.showModal();
        ({rbCustomerSelect: fields.search, rbDiscountType: fields.discount_type}[focus] || fields.notes).focus();
    }


    // Open-order financial actions are separate from the fresh-sale controls.
    async function unifiedEditOrderAction(kind) {
        if (!unifiedEditActive() || unifiedEditState.busy || unifiedEditState.pendingPayload) return;
        const orderId = unifiedEditState.snapshot.order_id;
        if (unifiedEditDirty()) await unifiedEditSave();
        const state = unifiedEditState;
        if (!state || state.snapshot.order_id !== orderId || state.busy || state.pendingPayload || unifiedEditDirty()) return;
        const saved = state.snapshot;
        const channel = saved.sales_channel;
        const hospitality = saved.hospitality;
        const isChannel = kind === 'channel';
        if (isChannel ? !channel?.url : !hospitality?.modes?.length) return;

        const dialog = document.createElement('dialog');
        dialog.className = 'tish-pos-ask tish-order-details';
        dialog.dir = 'rtl';
        dialog.innerHTML = `
            <form>
                <h3>${isChannel ? 'قناة البيع' : 'ضيافة'} — ${escapeHtml(saved.order_number)}</h3>
                <p>إجمالي الطلب: ${money(Number(saved.total))}</p>
                ${isChannel ? `
                    <label>قناة البيع<select name="choice" required></select></label>
                    <label data-reference>رقم طلب القناة<input name="reference" maxlength="60"></label>
                ` : `
                    <label>نوع الضيافة<select name="choice" required></select></label>
                    <label data-item>الصنف<select name="item"></select></label>
                `}
                <label>سبب ${isChannel ? 'تغيير القناة' : 'الضيافة'}<textarea name="reason" required minlength="${isChannel ? 5 : 3}" maxlength="300" rows="2"></textarea></label>
                <p role="alert" class="is-error"></p>
                <div class="tish-pos-ask-actions"><button type="submit">اعتماد</button><button type="button" data-back>رجوع</button></div>
            </form>`;
        const actionForm = dialog.querySelector('form');
        const fields = actionForm.elements;
        const problem = dialog.querySelector('[role=alert]');
        const submit = actionForm.querySelector('[type=submit]');
        const back = dialog.querySelector('[data-back]');
        let pending = null;
        let sending = false;
        const recoveryKey = 'tish-open-order-hospitality:' + cashierUserId + ':' + locationId + ':' + orderId;
        if (isChannel) {
            fields.choice.replaceChildren(...channel.options.map(option => new Option(option.name, option.id)));
            fields.choice.value = String(channel.id);
            fields.reference.value = channel.reference || '';
        } else {
            const eligible = saved.items.filter(item => !item.is_complimentary && Number(item.quantity) > 0
                && Number(item.discount_amount) === 0 && Number(item.line_total) > 0
                && Math.round(Number(item.line_total)*100) < hospitality.total_cents);
            const labels = {append_item:'إضافة صنف ضيافة',convert_item:'تحويل صنف إلى ضيافة',convert_order:'ضيافة كامل الطلب'};
            fields.choice.replaceChildren(...hospitality.modes.filter(mode => mode !== 'convert_item' || eligible.length)
                .map(mode => new Option(labels[mode], mode)));
            fields.item.replaceChildren(...eligible.map(item => new Option(item.name + ' — ' + money(Number(item.line_total)), item.order_item_id)));
            try { pending = JSON.parse(sessionStorage.getItem(recoveryKey) || 'null'); } catch (_) {
                statusMessage('تعذر قراءة سجل الضيافة. لا تبدأ عملية جديدة.', 'error'); return;
            }
            if (pending) {
                fields.choice.value = pending.mode;
                fields.item.value = String(pending.order_item_id || '');
                fields.reason.value = pending.reason;
                problem.textContent = 'توجد محاولة سابقة. أعد التحقق بنفس العملية.';
            }
        }
        const sync = () => {
            if (isChannel) {
                dialog.querySelector('[data-reference]').hidden = !channel.options.find(option => String(option.id) === fields.choice.value)?.external;
            } else {
                dialog.querySelector('[data-item]').hidden = fields.choice.value !== 'convert_item';
                fields.reason.closest('label').hidden = fields.choice.value === 'append_item' && !pending;
                fields.reason.required = fields.choice.value !== 'append_item' || !!pending;
                submit.textContent = pending ? 'إعادة التحقق' : fields.choice.value === 'append_item' ? 'اختيار الصنف' : 'اعتماد';
            }
            if (pending) for (const field of actionForm.querySelectorAll('select, textarea, input')) field.disabled = true;
        };
        fields.choice.addEventListener('change', sync);
        sync();
        back.addEventListener('click', () => { if (!sending && !pending) dialog.close(); });
        dialog.addEventListener('cancel', event => { if (sending || pending) event.preventDefault(); });
        dialog.addEventListener('close', () => dialog.remove(), {once:true});
        actionForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (sending || unifiedEditState !== state || state.busy || unifiedEditDirty()) return;
            if (!isChannel && !pending && fields.choice.value === 'append_item') {
                if (!window.tishOpenAppendHospitality || !hospitality.append_url) return;
                dialog.close();
                unifiedEditClose();
                await window.tishOpenAppendHospitality(hospitality.append_url, hospitality.url);
                return;
            }
            const reason = fields.reason.value.trim();
            if (!pending && reason.length < (isChannel ? 5 : 3)) { problem.textContent = 'يرجى توضيح السبب.'; return; }
            let payload;
            if (isChannel) {
                payload = {sales_channel_id:Number(fields.choice.value), sales_channel_reference:fields.reference.value.trim(), expected_channel_id:Number(channel.id), expected_channel_reference:channel.reference || null, reason};
            } else {
                if (!pending) {
                    if (!window.crypto?.randomUUID) { problem.textContent = 'يلزم اتصال آمن.'; return; }
                    pending = {mode:fields.choice.value, reason, operation_token:window.crypto.randomUUID(), expected_total_cents:hospitality.total_cents};
                    if (pending.mode === 'convert_item') pending.order_item_id = Number(fields.item.value);
                    try { sessionStorage.setItem(recoveryKey, JSON.stringify(pending)); }
                    catch (_) { pending = null; problem.textContent = 'تعذر حفظ سجل العملية.'; return; }
                }
                payload = pending;
            }
            sending = state.busy = true;
            submit.disabled = back.disabled = true;
            unifiedEditBanner();
            let done = false;
            try {
                const response = await fetch(isChannel ? channel.url : hospitality.url, {
                    method:'POST', credentials:'same-origin', cache:'no-store',
                    headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value},
                    body:JSON.stringify(payload)
                });
                const data = await response.json();
                if (!response.ok || data.ok !== true) {
                    if (!isChannel && [403,422].includes(response.status)) {
                        sessionStorage.removeItem(recoveryKey);
                        pending = null;
                        for (const field of actionForm.querySelectorAll('select, textarea, input')) field.disabled = false;
                    }
                    throw Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر الاعتماد.');
                }
                if (Number(data.order_id) !== Number(orderId) || (!isChannel && (data.operation_token !== payload.operation_token || data.mode !== payload.mode))) throw Error('تعذر مطابقة نتيجة العملية.');
                if (!isChannel) { sessionStorage.removeItem(recoveryKey); pending = null; }
                done = true;
            } catch (error) { problem.textContent = error.message + (pending ? ' — أعد المحاولة بنفس العملية.' : ''); }
            finally {
                sending = state.busy = false;
                submit.disabled = back.disabled = false;
                sync();
                unifiedEditBanner();
            }
            if (!done) return;
            dialog.close();
            if (isChannel) {
                await window.tishOpenOrderInCart(state.endpoint, orderId, state.table);
            } else {
                unifiedEditClose();
                if (state.table) await window.tishShowTableAccount?.(state.table.id);
            }
            window.dispatchEvent(new CustomEvent('tish:account-refresh'));
            statusMessage(isChannel ? 'تم حفظ قناة البيع.' : 'تم اعتماد الضيافة.', 'success');
        });
        document.body.append(dialog);
        dialog.showModal();
    }

    /** Payment and kitchen buttons on an open order save its changes first. */
    async function unifiedEditSaveThen(next) {
        if (!unifiedEditActive() || unifiedEditState.busy
            || unifiedEditState.pendingPayload || !unifiedEditDirty()) return next();
        await unifiedEditSave();
        if (unifiedEditActive() && !unifiedEditState.busy
            && !unifiedEditState.pendingPayload && !unifiedEditDirty()) next();
    }

    window.tishOpenOrderInCart = async (endpoint, orderId, table = null) => {
        const same = unifiedEditActive() && Number(unifiedEditState.snapshot.order_id) === Number(orderId)
            ? unifiedEditState : null;
        await unifiedEditLoad(endpoint, orderId);
        if (!unifiedEditActive() || unifiedEditState === same || Number(unifiedEditState.snapshot.order_id) !== Number(orderId)) return false;
        unifiedEditState.table = unifiedEditState.snapshot.table || table;
        if (same) {
            // Saved additions that are not on paper yet stay on the next ticket.
            unifiedEditState.additionPrintTokens = same.additionPrintTokens;
            unifiedEditState.additionPrinted = same.additionPrinted;
        }
        unifiedEditBanner();
        return true;
    };

    function unifiedEditRestricted() {
        const snapshot = unifiedEditState.snapshot;

        return Boolean(
            snapshot.has_payments
            || snapshot.has_allocations
            || snapshot.has_hospitality
        );
    }

    function unifiedEditCancelledIds() {
        return unifiedEditState.snapshot.items
            .filter(item => !cart.has(
                'unified-original:' + item.order_item_id
            ))
            .map(item => Number(item.order_item_id));
    }

    // TISH-UNIFIED-EDIT-REDUCE-V1
    function unifiedEditReductions() {
        return unifiedEditState.snapshot.items
            .map(item => ({
                item,
                row: cart.get('unified-original:' + item.order_item_id)
            }))
            .filter(({item, row}) => row
                && Number(row.quantity) < Number(item.quantity))
            .map(({item, row}) => ({
                order_item_id: Number(item.order_item_id),
                quantity: Number(row.quantity)
            }));
    }

    // TISH-UNIFIED-EDIT-REASON-V1
    // Only taking something off the bill needs the cashier's own words.
    async function unifiedEditReason(cancelItems, reduceItems) {
        if (!cancelItems.length && !reduceItems.length) {
            return 'إضافة أصناف للطلب';
        }

        return window.tishPosAskReason({
            title: 'سبب تعديل الطلب',
            accept: 'حفظ التعديلات',
            min: 8,
            max: 500
        });
    }

    function unifiedEditCanAppend() {
        return !unifiedEditRestricted()
            && unifiedEditState.snapshot.items.some(
                item => item.capabilities?.append_additional_quantity
            );
    }


    // TISH-UNIFIED-EDIT-RECOVERY-V1

    function unifiedEditRecoveryKey() {
        return 'tish_unified_edit_pending_v1_'
            + cashierUserId + '_' + locationId;
    }

    function unifiedEditReadPending() {
        const raw = localStorage.getItem(
            unifiedEditRecoveryKey()
        );

        return raw ? JSON.parse(raw) : null;
    }

    function unifiedEditPersistPending(state, payload) {
        const existing = unifiedEditReadPending();

        if (existing && existing.payload?.token !== payload.token) {
            throw Error(
                'توجد محاولة تعديل سابقة تحتاج إلى تحقق.'
            );
        }

        localStorage.setItem(
            unifiedEditRecoveryKey(),
            JSON.stringify({
                version: 1,
                actor_id: String(cashierUserId),
                location_id: Number(locationId),
                order_id: Number(state.snapshot.order_id),
                invoice_id: Number(state.snapshot.invoice_id),
                endpoint: state.endpoint,
                payload,
                created_at: new Date().toISOString()
            })
        );
    }

    function unifiedEditClearPending(token) {
        const existing = unifiedEditReadPending();

        if (existing?.payload?.token === token) {
            localStorage.removeItem(
                unifiedEditRecoveryKey()
            );
        }
    }

    async function unifiedEditSave() {
        if (!unifiedEditActive()) return;

        const state = unifiedEditState;

        if (state.busy
            || (unifiedEditRestricted() && !state.pendingPayload)) return;

        let payload = state.pendingPayload;

        if (!payload) {
            const cancelItems = unifiedEditCancelledIds();
            const reduceItems = unifiedEditReductions();

            const appendItems = [...cart.values()]
                .filter(row => row.unified_new)
                .map(row => ({
                    product_id: Number(row.id),
                    product_variant_id: row.variant_id || null,
                    quantity: Number(row.quantity),
                    modifiers: row.modifiers.map(modifier => ({
                        modifier_id: Number(modifier.modifier_id),
                        quantity: Number(modifier.quantity)
                    })),
                    kitchen_notes: row.kitchen_notes || ''
                }));

            if (!cancelItems.length && !reduceItems.length
                && !appendItems.length) return;

            if (appendItems.length && !unifiedEditCanAppend()) return;

            if (appendItems.some(row =>
                !Number.isFinite(row.quantity)
                || row.quantity <= 0
                || row.quantity > 9999
            )) {
                statusMessage('توجد كمية غير صالحة.', 'error');
                return;
            }

            // The cart must not change behind the open dialog.
            state.busy = true;
            unifiedEditBanner();
            const reason = await unifiedEditReason(cancelItems, reduceItems);
            state.busy = false;

            if (unifiedEditState !== state) return;
            unifiedEditBanner();
            if (reason === null) return;

            payload = {
                revision: state.snapshot.revision,
                token: window.crypto.randomUUID(),
                cancel_items: cancelItems,
                ...(reduceItems.length ? {reduce_items: reduceItems} : {}),
                append_items: appendItems,
                reason
            };
        }

        try {
            unifiedEditPersistPending(state, payload);
        } catch (error) {
            statusMessage(
                error.message || 'تعذر حفظ رمز الاسترداد محليًا.',
                'error'
            );
            return;
        }

        const retrying = Boolean(state.pendingPayload);

        state.pendingPayload = payload;
        state.busy = true;
        unifiedEditBanner();

        try {
            const response = await fetch(state.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN':
                        form.querySelector('[name="_token"]').value
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();

            if (!response.ok) {
                if ([403, 422].includes(response.status)
                    && !state.recoveredPending
                    && !retrying) {

                    unifiedEditClearPending(payload.token);
                    state.pendingPayload = null;
                }

                throw Error(
                    Object.values(data.errors || {}).flat()[0]
                    || data.message
                    || 'تعذر حفظ التعديلات.'
                );
            }

            const snapshot = data.snapshot;

            if (data.ok !== true
                || data.token !== payload.token
                || !snapshot
                || Number(snapshot.order_id) !==
                    Number(state.snapshot.order_id)
                || Number(snapshot.invoice_id) !==
                    Number(state.snapshot.invoice_id)
                || !Number.isFinite(Number(snapshot.total))) {

                throw Error('تعذر التحقق من نتيجة الحفظ.');
            }

            unifiedEditClearPending(payload.token);


            // TISH-UNIFIED-SAVE-KEEP-OPEN-V9

            const previous = state.previousCart;
            const savedEndpoint = state.endpoint;
            const savedOrderId = Number(snapshot.order_id);

            state.pendingPayload = null;

            cart.clear();

            previous.forEach((row, key) => {
                cart.set(key, row);
            });

            unifiedEditState = null;

            unifiedEditBanner();
            renderCart();

            await unifiedEditLoad(
                savedEndpoint,
                savedOrderId
            );

            const reopened =
                unifiedEditActive()
                && Number(
                    unifiedEditState.snapshot.order_id
                ) === savedOrderId
                && Number(
                    unifiedEditState.snapshot.invoice_id
                ) === Number(snapshot.invoice_id);

            if (!reopened) {

                statusMessage(
                    'تم حفظ التعديلات بنجاح، '
                    + 'لكن تعذر إعادة فتح الطلب. '
                    + 'افتح الطلب نفسه مجددًا.',
                    'error'
                );

                void refreshRecentOrders();

                window.dispatchEvent(
                    new CustomEvent('tish:account-refresh')
                );

                return;
            }

            unifiedEditState.previousCart = previous;
            unifiedEditState.table = state.table;
            // TISH-ADDITIONS-PRINT-STATE-V34
            // Additions saved earlier but not printed yet stay on the next
            // kitchen ticket, so no added item is ever left off paper.
            const additionTokens = state.additionPrinted
                ? [] : [...(state.additionPrintTokens || [])];

            if (
                Array.isArray(data.appended_item_ids)
                && data.appended_item_ids.length > 0
            ) {
                additionTokens.push(data.token);
            }

            unifiedEditState.additionPrintTokens = additionTokens;


            unifiedEditBanner();
            renderCart();


            statusMessage(
                'تم حفظ تعديلات الطلب. الإجمالي المعتمد: '
                + money(Number(snapshot.total))
            );

            void refreshRecentOrders();

            window.dispatchEvent(
                new CustomEvent('tish:account-refresh')
            );

        } catch (error) {
            statusMessage(
                (error.message || 'تعذر تأكيد الحفظ.')
                + (state.pendingPayload
                    ? ' — أعد نفس محاولة الحفظ.'
                    : ''),
                'error'
            );
        } finally {
            state.busy = false;
            if (unifiedEditActive()) unifiedEditBanner();
        }
    }

    async function unifiedEditExit() {
        if (!unifiedEditActive()
            || unifiedEditState.busy
            || unifiedEditState.pendingPayload) return;

        if ((unifiedEditCancelledIds().length
            || unifiedEditReductions().length
            || [...cart.values()].some(row => row.unified_new))
            && !await window.tishPosAsk('تجاهل التعديلات غير المحفوظة؟')) {
            return;
        }

        // The state may have changed while the question was open.
        if (!unifiedEditActive()
            || unifiedEditState.busy
            || unifiedEditState.pendingPayload) return;

        unifiedEditClose();

        statusMessage(cart.size ? 'تم إغلاق الطلب واستُعيدت سلة البيع السابقة.' : 'تم إغلاق الطلب. الشاشة جاهزة لطلب جديد.');
    }

    async function unifiedEditLoad(endpoint, orderId) {
        if (unifiedEditLoading || !unifiedEditLeaveClean()) {
            unifiedEditBlockedAction();
            return;
        }

        if (rbSubmitting || tishRecoveryAttempt()
            || window.tishSavedAccountActiveV51) {
            statusMessage(
                'أنهِ العملية الحالية قبل تعديل طلب سابق.',
                'error'
            );
            return;
        }

        unifiedEditLoading = true;

        try {
            const url = new URL(endpoint, window.location.href);

            if (url.origin !== window.location.origin) {
                throw Error('مسار تعديل غير صالح.');
            }

            const response = await fetch(url.href, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {Accept: 'application/json'}
            });

            const data = await response.json();

            if (!response.ok || data.ok !== true) {
                throw Error(
                    Object.values(data.errors || {}).flat()[0]
                    || data.message
                    || 'تعذر تحميل الطلب.'
                );
            }

            const snapshot = data.snapshot;

            if (!snapshot
                || Number(snapshot.order_id) !== Number(orderId)
                || Number(snapshot.location_id) !== Number(locationId)
                || snapshot.status !== 'confirmed'
                || !Array.isArray(snapshot.items)
                || !snapshot.items.length) {
                throw Error('بيانات الطلب غير صالحة للتعديل.');
            }

            if (rbSubmitting || tishRecoveryAttempt()
                || window.tishSavedAccountActiveV51) {
                throw Error('تغيرت حالة الكاشير أثناء التحميل.');
            }

            const pending = unifiedEditReadPending();

            if (pending && (
                pending.version !== 1
                || pending.actor_id !== String(cashierUserId)
                || Number(pending.location_id) !== Number(locationId)
                || Number(pending.order_id) !== Number(orderId)
                || Number(pending.invoice_id) !== Number(snapshot.invoice_id)
                || pending.endpoint !== url.href
                || !pending.payload?.token
            )) {
                throw Error(
                    'توجد محاولة حفظ سابقة. افتح الطلب المرتبط بها أولاً.'
                );
            }

            const originalRows = new Map();

            for (const item of snapshot.items) {
                const id = Number(item.order_item_id);
                const productId = Number(item.product_id);
                const quantity = Number(item.quantity);
                const price = Number(item.unit_price);

                if (!Number.isInteger(id) || id <= 0
                    || !Number.isInteger(productId) || productId <= 0
                    || !Number.isFinite(quantity) || quantity <= 0
                    || !Number.isFinite(price) || price < 0
                    || originalRows.has('unified-original:' + id)) {
                    throw Error('بيانات أحد الأصناف غير صالحة.');
                }

                const key = 'unified-original:' + id;

                originalRows.set(key, {
                    ...(productCache.get(productId) || {}),
                    id: productId,
                    key,
                    name: String(item.name || ''),
                    variant_id: item.product_variant_id
                        ?? item.variant_id ?? null,
                    quantity,
                    price,
                    modifiers: Array.isArray(item.modifiers)
                        ? item.modifiers : [],
                    kitchen_notes: item.kitchen_notes || '',
                    unified_original: true,
                    order_item_id: id,
                    capabilities: item.capabilities || {},
                    original_snapshot: item
                });
            }

            const previousCart = new Map(
                [...cart.entries()].map(([key, row]) => [
                    key, structuredClone(row)
                ])
            );

            unifiedEditState = {
                snapshot,
                table: snapshot.table || undefined,
                endpoint: url.href,
                previousCart: rbCheckoutSucceeded
                    ? new Map()
                    : previousCart,
                busy: false,
                pendingPayload: pending?.payload || null,
                recoveredPending: Boolean(pending)
            };

            try {
                cart.clear();

                originalRows.forEach((row, key) => {
                    cart.set(key, row);
                });

                closeDrawer();
                unifiedEditBanner();
                renderCart();

            } catch (error) {
                cart.clear();
                previousCart.forEach((row, key) => cart.set(key, row));
                unifiedEditState = null;
                unifiedEditBanner();
                renderCart();
                throw error;
            }

            statusMessage('الطلب مفتوح في السلة.');

        } catch (error) {
            statusMessage(
                error.message || 'تعذر تحميل الطلب.',
                'error'
            );
        } finally {
            unifiedEditLoading = false;
        }
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-unified-edit-url]');

        if (!button) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        void unifiedEditLoad(
            button.dataset.unifiedEditUrl,
            button.dataset.unifiedEditOrder
        );
    }, true);

    function makeCartItem(product, variantId = null, modifierRows = [], quantity = 1, note = '') {
        const variant = product.variants.find(option => Number(option.id) === Number(variantId)) || null;
        if ((variantId && !variant) || (product.requires_variant && !variant)) return null;

        const groups = applicableGroups(product, variant?.id);
        const modifiers = [];
        for (const selected of modifierRows || []) {
            const match = groups.flatMap(group => group.modifiers.map(modifier => ({ group, modifier })))
                .find(row => Number(row.modifier.id) === Number(selected.modifier_id));
            if (!match || modifiers.some(row => row.modifier_id === Number(selected.modifier_id))) return null;
            const modifierQuantity = Number(selected.quantity || 1);
            if (!Number.isInteger(modifierQuantity) || modifierQuantity < 1
                || modifierQuantity > Number(match.modifier.max_quantity || 1)
                || (!match.modifier.allow_quantity && modifierQuantity !== 1)) return null;
            modifiers.push({
                modifier_id: Number(match.modifier.id),
                quantity: modifierQuantity,
                name: match.modifier.name,
                price_delta: Number(match.modifier.price_delta),
            });
        }

        const key = `${product.id}:${variant?.id || 0}:${modifiers
            .map(row => `${row.modifier_id}-${row.quantity}`).sort().join(',')}`;
        const price = Number(variant?.price ?? product.price)
            + modifiers.reduce((sum, row) => sum + row.price_delta * row.quantity, 0);

        return {
            ...product,
            key,
            variant_id: variant?.id || null,
            name: variant ? `${product.name} — ${variant.name}` : product.name,
            modifiers,
            price,
            quantity: Math.max(1, Number(quantity || 1)),
            kitchen_notes: String(note || '').slice(0, 500),
        };
    }


    // TISH-POS-UI-SOUNDS-V298
    // TISH-POS-UI-SOUNDS-REPAIR-V2982
    // TISH-POS-PERSISTENT-AUDIO-V29125
    const tishUiSoundButton = document.getElementById('tishPosUiSoundToggle');
    const tishUiSoundTest = document.getElementById('tishPosUiSoundTest');
    const tishUiSoundKey = 'tish_pos_ui_sound_v1_'+cashierUserId+'_'+locationId;
    let tishUiSoundEnabled = true;
    let tishUiAudio = null;
    let tishUiLastTone = -Infinity;
    let tishUiUnlock = null;
    try {tishUiSoundEnabled=localStorage.getItem(tishUiSoundKey)!=='off';}catch(_){}
    function tishSyncUiSoundButton(){
        const label=tishUiSoundEnabled?'أصوات الكاشير: تشغيل':'أصوات الكاشير: كتم';
        if(tishUiSoundButton){
            tishUiSoundButton.textContent=label;
            tishUiSoundButton.setAttribute('aria-pressed',String(tishUiSoundEnabled));
        }
    }
    function tishUnlockUiSound(event){
        if(event && !event.isTrusted)return Promise.resolve(false);
        if(!tishUiSoundEnabled)return Promise.resolve(false);
        try{
            const Context=window.AudioContext||window.webkitAudioContext;
            if(!Context)return Promise.resolve(false);
            if(!tishUiAudio||tishUiAudio.state==='closed')tishUiAudio=new Context();
            if(tishUiAudio.state==='running')return Promise.resolve(true);
            if(!tishUiUnlock || event?.isTrusted){
                tishUiUnlock=tishUiAudio.resume().then(()=>tishUiAudio.state==='running',()=>false)
                    .finally(()=>{tishUiUnlock=null;});
            }
            return tishUiUnlock;
        }catch(_){return Promise.resolve(false);}
    }
    function tishEmitUiSound(kind){
        if(!tishUiSoundEnabled||!tishUiAudio||tishUiAudio.state!=='running')return false;
        try{
            const now=tishUiAudio.currentTime;
            if(kind!=='success'&&kind!=='test'&&now-tishUiLastTone<.05)return true;
            tishUiLastTone=now;
            const tones=kind==='test'?[[520,0,.16],[780,.18,.18]]:
                kind==='success'?[[620,0,.09],[880,.10,.14]]:
                kind==='remove'?[[440,0,.085]]:[[760,0,.075]];
            for(const [freq,offset,length] of tones){
                const osc=tishUiAudio.createOscillator(),gain=tishUiAudio.createGain(),start=now+offset;
                osc.type='sine';osc.frequency.value=freq;
                gain.gain.setValueAtTime(.0001,start);
                gain.gain.exponentialRampToValueAtTime(kind==='test'?.16:.10,start+.012);
                gain.gain.exponentialRampToValueAtTime(.0001,start+length);
                osc.connect(gain);gain.connect(tishUiAudio.destination);
                osc.onended=()=>{osc.disconnect();gain.disconnect();};
                osc.start(start);osc.stop(start+length+.005);
            }
            return true;
        }catch(_){return false;}
    }
    function tishPlayUiSound(kind){
        if(!tishUiSoundEnabled)return;
        if(tishUiAudio?.state==='running'){tishEmitUiSound(kind);return;}
        // Resume can complete after the very first product click.
        void tishUnlockUiSound().then(ok=>{if(ok)tishEmitUiSound(kind);}).catch(()=>{});
    }
    function tishSetUiSound(enabled){
        tishUiSoundEnabled=enabled;
        try{localStorage.setItem(tishUiSoundKey,enabled?'on':'off');}catch(_){}
        tishSyncUiSoundButton();
    }
    document.addEventListener('pointerdown',event=>{if(event.isTrusted)void tishUnlockUiSound(event);},{capture:true,passive:true});
    document.addEventListener('keydown',event=>{if(event.isTrusted)void tishUnlockUiSound(event);},true);
    document.addEventListener('click',event=>{if(event.isTrusted)void tishUnlockUiSound(event);},true);
    tishUiSoundButton?.addEventListener('click',event=>{
        if(!event.isTrusted)return;
        tishSetUiSound(!tishUiSoundEnabled);
        if(tishUiSoundEnabled)void tishUnlockUiSound(event).then(ok=>{if(ok)tishEmitUiSound('test');});
    });
    tishUiSoundTest?.addEventListener('click',async event=>{
        if(!event.isTrusted)return;
        tishSetUiSound(true);
        let timer;
        try{
            const ok=await Promise.race([tishUnlockUiSound(event),new Promise(resolve=>{timer=setTimeout(()=>resolve(false),1800);})]);
            if(ok&&tishEmitUiSound('test'))statusMessage('تم إرسال نغمة الاختبار. إذا لم تسمعها افحص كتم التبويب وصوت الجهاز.','success');
            else statusMessage('تعذر تشغيل الصوت في المتصفح. تحقق من السماح بالصوت لهذا الموقع.','error');
        }finally{clearTimeout(timer);}
    });
    tishSyncUiSoundButton();
    // Attempt automatic resume; the first trusted gesture can retry a blocked resume.
    if(tishUiSoundEnabled) void tishUnlockUiSound();
    window.addEventListener('pageshow',()=>{if(tishUiSoundEnabled)void tishUnlockUiSound();});

    function addCartItem(row) {

        if (unifiedEditActive()) {
            if (!row || unifiedEditState.busy
                || unifiedEditState.pendingPayload) return;

            if (!unifiedEditCanAppend()) {
                statusMessage(
                    'هذا الطلب يحتاج إلى مسار التسوية المخصص.',
                    'error'
                );
                return;
            }

            const key = 'unified-new:' + row.key;

            if (cart.has(key)) {
                cart.get(key).quantity += row.quantity;
            } else {
                cart.set(key, {
                    ...row,
                    key,
                    unified_new: true
                });
            }

            renderCart();
            tishPlayUiSound('add');
            return;
        }

        if (!row) return;
        if (cart.has(row.key)) {
            cart.get(row.key).quantity += row.quantity;
        } else {
            cart.set(row.key, row);
        }
        renderCart();
        tishPlayUiSound('add');
    }

    function closeProductOptions() {
        productOptionsModal.hidden = true;
        productOptionsModal.setAttribute('aria-hidden', 'true');
        pendingProduct = null;
        previousFocus?.focus();
    }

    function selectedVariantId() {
        return productOptionsBody.querySelector('[name="rb_variant"]:checked')?.value || null;
    }

    function selectedModifierRows() {
        return [...productOptionsBody.querySelectorAll('[data-modifier-id]:checked')].map(input => ({
            modifier_id: Number(input.dataset.modifierId),
            quantity: Number(input.closest('.rb-option-choice').querySelector('select')?.value || 1),
        }));
    }

    function renderProductGroups() {
        if (!pendingProduct) return;
        const variantId = selectedVariantId();
        const groupContainer = productOptionsBody.querySelector('#rbProductGroups');
        groupContainer.innerHTML = applicableGroups(pendingProduct, variantId).map(group => {
            const minimum = Math.max(Number(group.min_selections || 0), group.is_required ? 1 : 0);
            const maximum = group.selection_type === 'single' ? 1 : group.max_selections;
            return `
                <section class="rb-option-group" data-option-group="${group.id}">
                    <h3>${escapeHtml(group.name)}</h3>
                    <p>${minimum ? `مطلوب ${minimum} على الأقل` : 'اختياري'}${maximum ? ` · الحد الأقصى ${maximum}` : ''}</p>
                    ${group.modifiers.map(modifier => `
                        <label class="rb-option-choice">
                            <input type="${group.selection_type === 'single' ? 'radio' : 'checkbox'}"
                                name="rb_group_${group.id}" data-modifier-id="${modifier.id}"
                                ${modifier.is_default ? 'checked' : ''}>
                            <span>${escapeHtml(modifier.name)}</span>
                            <small>${Number(modifier.price_delta) ? `+ ${money(modifier.price_delta)}` : 'بدون زيادة'}</small>
                            ${modifier.allow_quantity ? `<select aria-label="كمية ${escapeHtml(modifier.name)}" ${modifier.is_default ? '' : 'disabled'}>
                                ${Array.from({ length: Math.max(1, Math.min(10, Number(modifier.max_quantity || 1))) }, (_, i) =>
                                    `<option value="${i + 1}">${i + 1}</option>`).join('')}
                            </select>` : ''}
                        </label>
                    `).join('')}
                </section>
            `;
        }).join('');
        updateProductOptionsPrice();
    }

    function updateProductOptionsPrice() {
        if (!pendingProduct) return;
        const variant = pendingProduct.variants.find(option => Number(option.id) === Number(selectedVariantId()));
        const groups = applicableGroups(pendingProduct, variant?.id);
        const delta = selectedModifierRows().reduce((sum, row) => {
            const modifier = groups.flatMap(group => group.modifiers)
                .find(option => Number(option.id) === row.modifier_id);
            return sum + Number(modifier?.price_delta || 0) * row.quantity;
        }, 0);
        const linkedTotal=tishSelectedLinked5088().reduce((sum,r)=>sum+(r?Number(r.product.price)*r.quantity:0),0);
        productOptionsPrice.textContent = money(Number(variant?.price ?? pendingProduct.price) + delta + linkedTotal);
    }


    // TISH-LINKED-PRODUCTS-POS-V5088
    const tishLinked5088 = {{ \Illuminate\Support\Js::from(\App\Support\TishLinkedProductsV5087::pos((int)$location->id)) }};

    function tishLinkedChoices5088(parent, data) {
        if (!parent) return [];
        const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/\s+/g,' ').trim();
        const mods=(parent.modifier_groups||[]).flatMap(g=>g.modifiers||[]);
        return [...new Set((data.active?.[parent.id]||[]).map(Number))].map(id=>data.products?.[id])
            .filter(p=>p&&Number(p.id)!==Number(parent.id)&&!mods.some(m=>
                (norm(m.name)&&norm(m.name)===norm(p.name))||
                (Number(p.id)===200&&/فرايز|بطاطس|بطاطا|fries/i.test(norm(m.name)))))
            .map(p=>({product:p,complex:!!p.requires_variant||(p.modifier_groups||[]).some(g=>
                g.is_required||Number(g.min_selections||0)>0||(g.modifiers||[]).some(m=>m.is_default))}));
    }
    function tishRenderLinked5088() {
        const body=productOptionsBody;
        body.querySelector('#tishLinkedSection5088')?.remove();
        const choices=tishLinkedChoices5088(pendingProduct,tishLinked5088);
        if(!choices.length)return;
        const section=document.createElement('section');
        section.id='tishLinkedSection5088';section.className='rb-option-group';
        section.style.cssText='border:1px solid #e4cbd4;border-radius:10px;padding:12px;margin:10px 0';
        const h=document.createElement('h3');h.textContent='كمّل الوجبة — منتجات مرتبطة';section.append(h);
        const note=document.createElement('p');note.textContent='اختياري · تُضاف المنتجات كسطور مستقلة بسعر الفرع.';section.append(note);
        choices.forEach(({product:p,complex})=>{
            const label=document.createElement('label');label.className='rb-option-choice';
            const input=document.createElement('input');input.type='checkbox';input.dataset.tishLinked5088=String(p.id);input.disabled=complex;
            const name=document.createElement('span');name.textContent=p.name;
            const price=document.createElement('small');price.textContent=money(p.price);
            label.append(input,name,price);
            if(complex){
                const hint=document.createElement('small');hint.textContent='يحتاج تحديد الحجم أو الخيارات من بطاقة المنتج';label.append(hint);
            }else{
                const qty=document.createElement('select');qty.setAttribute('aria-label','كمية '+p.name);qty.disabled=true;
                for(let n=1;n<=10;n++){const o=document.createElement('option');o.value=String(n);o.textContent=String(n);qty.append(o);}
                input.addEventListener('change',()=>{qty.disabled=!input.checked;});
                label.append(qty);
            }
            section.append(label);
        });
        body.append(section);
    }
    function tishSelectedLinked5088(){
        const choices=tishLinkedChoices5088(pendingProduct,tishLinked5088);
        return [...productOptionsBody.querySelectorAll('input[data-tish-linked5088]:checked')].map(i=>{
            const found=choices.find(x=>Number(x.product.id)===Number(i.dataset.tishLinked5088));
            const q=Number(i.closest('.rb-option-choice')?.querySelector('select')?.value);
            return found&&!found.complex&&Number.isInteger(q)&&q>=1&&q<=10?{product:found.product,quantity:q}:null;
        });
    }

    /** Rows whose size or additions can still be changed from the cart. */
    function tishRowHasOptions(row) {
        const product = !row.unified_original && productCache.get(Number(row.id));
        return Boolean(product && (product.requires_variant || product.modifier_groups.length));
    }

    let pendingCartRow = null;

    function openProductOptions(product, rowKey = null) {
        pendingProduct = product;
        pendingCartRow = rowKey;
        addConfiguredProductButton.textContent = rowKey ? 'حفظ التعديل' : 'إضافة للطلب';
        previousFocus = document.activeElement;
        document.getElementById('rbProductOptionsTitle').textContent = product.name;
        productOptionsBody.innerHTML = `
            <div class="rb-options-error" id="rbOptionsError" role="alert" hidden></div>
            ${product.requires_variant ? `
                <section class="rb-option-group">
                    <h3>الحجم أو المتغير *</h3>
                    ${product.variants.map(variant => `
                        <label class="rb-option-choice">
                            <input type="radio" name="rb_variant" value="${variant.id}" ${variant.is_default ? 'checked' : ''}>
                            <span>${escapeHtml(variant.name)}</span>
                            <small>${money(variant.price)}</small>
                        </label>
                    `).join('')}
                </section>
            ` : ''}
            <div id="rbProductGroups"></div>
        `;
        const row = cart.get(rowKey);
        if (row) {
            const variant = productOptionsBody.querySelector(`[name="rb_variant"][value="${Number(row.variant_id)}"]`);
            if (variant) variant.checked = true;
        } else {
            tishRenderLinked5088();
        }
        renderProductGroups();
        if (row) {
            productOptionsBody.querySelectorAll('[data-modifier-id]').forEach(input => {
                const chosen = row.modifiers.find(modifier => Number(modifier.modifier_id) === Number(input.dataset.modifierId));
                const quantity = input.closest('.rb-option-choice').querySelector('select');
                input.checked = Boolean(chosen);
                if (quantity) {
                    quantity.disabled = !chosen;
                    if (chosen) quantity.value = String(chosen.quantity);
                }
            });
            updateProductOptionsPrice();
        }
        productOptionsModal.hidden = false;
        productOptionsModal.setAttribute('aria-hidden', 'false');
        productOptionsBody.querySelector('input')?.focus();
    }

    function confirmProductOptions() {
        if (!pendingProduct) return;
        const error = document.getElementById('rbOptionsError');
        const variantId = selectedVariantId();
        if (pendingProduct.requires_variant && !variantId) {
            error.textContent = 'اختر الحجم أو المتغير أولًا.';
            error.hidden = false;
            return;
        }

        for (const group of applicableGroups(pendingProduct, variantId)) {
            const selected = productOptionsBody.querySelectorAll(`[data-option-group="${group.id}"] [data-modifier-id]:checked`).length;
            const minimum = Math.max(Number(group.min_selections || 0), group.is_required ? 1 : 0);
            const maximum = group.selection_type === 'single' ? 1 : group.max_selections;
            if (selected < minimum || (maximum !== null && selected > Number(maximum))) {
                error.textContent = `راجع خيارات ${group.name}: اختر من ${minimum} إلى ${maximum ?? 'أي عدد'}.`;
                error.hidden = false;
                return;
            }
        }

        const replaced = pendingCartRow ? cart.get(pendingCartRow) : null;
        const row = makeCartItem(pendingProduct, variantId, selectedModifierRows(),
            replaced?.quantity, replaced?.kitchen_notes);
        if (!row) {
            error.textContent = 'تعذر إضافة هذه الخيارات. أعد اختيار المنتج.';
            error.hidden = false;
            return;
        }
        const linked=tishSelectedLinked5088();
        const extraRows=linked.map(x=>x?makeCartItem(x.product,null,[],x.quantity):null);
        if(extraRows.some(x=>!x)){
            error.textContent='تعذر إضافة أحد المنتجات المرتبطة. أعد الاختيار.';
            error.hidden=false;return;
        }
        // Normal cart rows only; no synthetic modifiers or client-supplied prices.
        closeProductOptions();
        if (replaced) {
            if (unifiedEditActive() && (unifiedEditState.busy || unifiedEditState.pendingPayload)) return;
            cart.delete(replaced.key);
        }
        addCartItem(row);
        extraRows.forEach(addCartItem);
    }

    function statusMessage(message, type = 'info') {
        const old = document.getElementById('rbPosToast');
        old?.remove();

        const toast = document.createElement('div');
        toast.id = 'rbPosToast';

        const background =
            type === 'error'
                ? 'var(--rb-danger, #D92D20)'
                : (
                    type === 'success'
                        ? 'var(--rb-green, #197438)'
                        : 'var(--rb-navy, #0A2948)'
                );

        toast.textContent = message;

        toast.style.cssText = `
            position:fixed;
            left:50%;
            bottom:28px;
            z-index:2147483646;
            transform:translateX(-50%);
            max-width:min(720px,92vw);
            padding:12px 18px;
            color:#fff;
            background:${background};
            border-radius:9px;
            font-size:12px;
            font-weight:850;
            line-height:1.7;
            direction:rtl;
            text-align:center;
            box-shadow:0 14px 38px rgba(0,0,0,.28);
        `;

        /*
         * مهم:
         * .rb-pos نفسه z-index = 2147482000.
         * لذلك إلحاق الـ Toast بـ body مع z-index صغير يجعله خلف شاشة POS.
         * نضعه داخل rbRoot نفسه ليبقى فوق الواجهة.
         */
        
        // TISH-TOAST-FIX-V39.7.1

        toast.setAttribute(
            'role',
            type === 'error' ? 'alert' : 'status'
        );

        toast.style.setProperty(
            'z-index','2147483647','important'
        );

        toast.style.setProperty(
            'position','fixed','important'
        );

        toast.style.setProperty(
            'inset','auto','important'
        );

        toast.style.setProperty(
            'left','50%','important'
        );

        toast.style.setProperty(
            'bottom','28px','important'
        );

        toast.style.setProperty(
            'transform','translateX(-50%)','important'
        );

        toast.style.setProperty(
            'margin','0','important'
        );

        toast.style.setProperty(
            'border','0','important'
        );

        toast.style.setProperty(
            'width','max-content','important'
        );

        toast.style.setProperty(
            'max-width','min(560px,90vw)','important'
        );

        toast.style.setProperty(
            'font-size','14px','important'
        );

        toast.style.setProperty(
            'box-sizing','border-box','important'
        );

        toast.style.setProperty(
            'white-space','normal','important'
        );

        toast.style.setProperty(
            'overflow-wrap','anywhere','important'
        );

        toast.style.setProperty(
            'pointer-events','none','important'
        );

        // Promote only the real notification
        // into the browser's top layer.

        document.body.appendChild(toast);

        if (typeof toast.showPopover === 'function') {

            try {

                toast.setAttribute(
                    'popover','manual'
                );

                toast.showPopover();

            } catch (error) {

                toast.removeAttribute('popover');

                console.warn(
                    'TISH toast fallback',
                    error
                );
            }
        }


        window.setTimeout(
            () => toast.remove(),
            type === 'error' ? 10000 : 4000
        );
    }

    function clearCheckoutError() {
        document.getElementById('rbCheckoutServerError')?.remove();

        [
            referenceInput,
            proofInput,
            paymentMethod,
        ].forEach(field => {
            field?.style.removeProperty('border-color');
            field?.style.removeProperty('box-shadow');
        });
    }

    function showCheckoutError(message, fieldName = null) {
        clearCheckoutError();
        if (/^(customer|discount|notes|guest)/.test(fieldName || '')) tishCheckoutDetails(true);

        let box = document.getElementById('rbCheckoutServerError');

        if (!box) {
            box = document.createElement('div');
            box.id = 'rbCheckoutServerError';
            box.style.cssText = `
                flex:0 0 auto;
                margin:8px 16px 0;
                padding:10px 12px;
                color:#B42318;
                background:#FEF3F2;
                border:1px solid #FECDCA;
                border-radius:7px;
                font-size:13px;
                font-weight:800;
                line-height:1.7;
                direction:rtl;
            `;
            box.setAttribute('role', 'alert');

            // Beside the button just pressed: at the top of the scrolled fields nobody saw it.
            checkoutModal.querySelector('.rb-modal-foot')?.before(box);
        }

        box.textContent = message;

        const field =
            fieldName === 'reference_number'
                ? referenceInput
                : (
                    fieldName === 'payment_proof'
                        ? proofInput
                        : (
                            fieldName === 'payment_method_id'
                                ? paymentMethod
                                : null
                        )
                );

        if (field) {
            field.style.borderColor = 'var(--rb-danger, #D92D20)';
            field.style.boxShadow = '0 0 0 3px rgba(217,45,32,.10)';

            window.setTimeout(
                () => field.focus(),
                80
            );
        }
    }

    // Match the server's money precision and truncate percentage discounts to cents.
    function tishDiscountCents(baseCents, type, value) {
        const raw = Math.max(0, Number(value) || 0);
        if (type === 'percentage') {
            const rate = Math.round(Math.min(raw, 100) * 1000);
            return Math.floor(baseCents / 100000) * rate
                + Math.floor((baseCents % 100000) * rate / 100000);
        }
        if (type === 'fixed') {
            return Math.min(baseCents, Math.floor((Math.round(raw * 1000) + 5) / 10));
        }
        return 0;
    }

    function currentDiscount(subtotal) {
        return tishDiscountCents(Math.max(0, Math.round(subtotal * 100)),
            discountType?.value || 'none', discountValue?.value || 0) / 100;
    }

    // TISH-UNIFIED-EDIT-TOTALS-V1

    function unifiedEditTotals() {
        const snapshot = unifiedEditState.snapshot;
        const cents = value => Math.round(Number(value) * 100);

        const originalTotal = cents(snapshot.total);
        const originalSubtotal = cents(snapshot.subtotal);

        let additions = 0;
        let reductions = 0;

        for (const row of cart.values()) {
            if (row.unified_new) {
                additions += cents(
                    Number(row.price) * Number(row.quantity)
                );
            }
        }

        for (const item of snapshot.items) {
            const row = cart.get('unified-original:' + item.order_item_id);

            if (!row) {
                reductions += cents(item.line_total);
            } else if (Number(row.quantity) < Number(item.quantity)) {
                reductions += cents(item.line_total)
                    - cents(Number(item.unit_price) * Number(row.quantity));
            }
        }

        // A percentage follows the items, rounded down as on the server.
        const delta = additions - reductions;
        const share = (type, value, base, saved) => delta && type === 'percentage'
            ? Math.floor(base * Number(value) / 100 + 1e-6) : saved;
        const oldDiscount = cents(snapshot.discount_amount || 0);
        const oldChannel = cents(snapshot.channel_discount_amount || 0);
        const subtotal = originalSubtotal + delta;
        const discount = share(snapshot.discount_type, snapshot.discount_value, subtotal, oldDiscount);
        const channelDiscount = share(snapshot.channel_discount_type, snapshot.channel_discount_value,
            subtotal - discount, oldChannel);
        const total = originalTotal + delta - (discount - oldDiscount) - (channelDiscount - oldChannel);

        return {
            originalTotal: originalTotal / 100,
            additions: additions / 100,
            reductions: reductions / 100,
            delta: (total - originalTotal) / 100,
            subtotal: subtotal / 100,
            discount: discount / 100,
            channelDiscount: channelDiscount / 100,
            total: total / 100
        };
    }

    function getTotals() {
        if (unifiedEditActive()) {
            return unifiedEditTotals();
        }

        const rows = [...cart.values()];
        const subtotal = Math.round(rows.reduce(
            (sum, item) => sum + Number(item.price) * Number(item.quantity),
            0
        ) * 100) / 100;
        const discount = currentDiscount(subtotal);
        const channel = channelRules[form.querySelector('[name="sales_channel_id"]')?.value];
        const afterOrderDiscount = Math.max(0, Math.round(subtotal * 100) - Math.round(discount * 100));
        const channelDiscount = tishDiscountCents(afterOrderDiscount, channel?.discount_type, channel?.discount_value);
        return {
            subtotal,
            discount,
            channelDiscount: channelDiscount / 100,
            total: (afterOrderDiscount - channelDiscount) / 100,
        };
    }

    function productImage(product) {
        const placeholder = `
            <div class="rb-product-placeholder" ${product.image ? 'hidden' : ''}>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <path d="m21 15-5-5L5 21"></path>
                </svg>
                <span>صورة غير متوفرة</span>
            </div>
        `;

        if (product.image) {
            return `
                <img
                    src="${escapeHtml(product.image)}"
                    alt="${escapeHtml(product.name)}"
                    loading="lazy"
                    decoding="async"
                    onerror="this.style.display='none';this.nextElementSibling.hidden=false;"
                >
                ${placeholder}
            `;
        }

        return placeholder;
    }

    function renderFilters() {
        categorySelect.innerHTML = `
            <option value="__all__">كل الفئات</option>
            <option value="__popular__">الأكثر مبيعًا — 30 يومًا</option>
            ${categories.map(category => `
                <option value="${category.id}">${escapeHtml(category.name)}</option>
            `).join('')}
        `;
        categorySelect.value = activeCategory;

        brandSelect.innerHTML = `
            <option value="__all__">كل العلامات</option>
            ${brands.map(brand => `
                <option value="${brand.id}">${escapeHtml(brand.name)}</option>
            `).join('')}
        `;
        brandSelect.value = activeBrand;

        const tabCategories = categories;
        categoryTabs.innerHTML = `
            <button type="button" class="rb-category-tab ${activeCategory === '__all__' ? 'active' : ''}" data-category="__all__" aria-pressed="${activeCategory === '__all__'}">
                عرض الكل (${categories.reduce((total, category) => total + category.count, 0)})
            </button>
            <button type="button" class="rb-category-tab ${activeCategory === '__popular__' ? 'active' : ''}" data-category="__popular__" aria-pressed="${activeCategory === '__popular__'}" title="أعلى 12 صنفًا متاحًا حسب كميات الطلبات المكتملة خلال 30 يومًا">الأكثر مبيعًا</button>
            ${tabCategories.map(category => `
                <button
                    type="button"
                    class="rb-category-tab ${activeCategory === String(category.id) ? 'active' : ''}"
                    data-category="${category.id}"
                    aria-pressed="${activeCategory === String(category.id)}"
                >
                    ${escapeHtml(category.name)} (${category.count})
                </button>
            `).join('')}
        `;
        brandSelect.hidden = brands.length === 0;
    }

    
    // TISH-POS-INCREMENTAL-BADGES-V2910
    function tishProductQuantities() {
        const quantities = new Map();
        for (const item of cart.values()) {
            const id = String(item.id);
            quantities.set(id, (quantities.get(id) || 0) + (Number(item.quantity) || 0));
        }
        return quantities;
    }
    function tishCatalogRenderState() {
        return [products, products.length, matchingTotal, hasMoreProducts, catalogLoading, catalogError, activeCategory];
    }
    function tishRefreshProductBadges() {
        const quantities = tishProductQuantities();
        const previous = renderCart.tishPreviousProductQty;
        const state = tishCatalogRenderState();
        const oldState = renderProducts.tishCatalogState;
        const cards = productGrid.querySelectorAll('.rb-product-card[data-product-id]');
        // Catalogue changes still use the original full renderer; only cart-only
        // updates keep the existing cards/images, focus and scroll position.
        if (!oldState || state.some((value,index)=>value!==oldState[index])
            || cards.length!==products.length
            || Array.from(cards).some((card,index)=>card.dataset.productId!==String(products[index].id)
                || !card.querySelector('.rb-product-qty-badge'))) {
            renderProducts(quantities);
        }
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        for (const card of productGrid.querySelectorAll('.rb-product-card[data-product-id]')) {
            const id = String(card.dataset.productId);
            const original = unifiedEditActive()
                && unifiedEditState.snapshot.items.some(
                    item => String(item.product_id) === id
                );

            card.classList.toggle(
                'tish-unified-original-product',
                original
            );

            const qty = quantities.get(id) || 0;
            const badge = card.querySelector('.rb-product-qty-badge');
            if (!badge) continue;
            const label = qty > 0 ? String(qty) : '';
            if (badge.textContent.trim() !== label) badge.textContent = label;
            if (badge.hidden !== (qty<=0)) badge.hidden = qty<=0;
            if (!reduceMotion && previous && qty>(previous.get(id)||0) && typeof badge.animate==='function') {
                badge.animate([{transform:'scale(.84)'},{transform:'scale(1.13)'},{transform:'scale(1)'}],
                    {duration:220,easing:'ease-out'});
            }
        }
        renderCart.tishPreviousProductQty = quantities;
    }

    function renderProducts(quantities = tishProductQuantities()) {
        renderProducts.tishCatalogState = tishCatalogRenderState();
        visibleProductCount.textContent = products.length;
        matchingProductCount.textContent = matchingTotal;
        loadMoreButton.hidden = !hasMoreProducts;
        loadMoreButton.disabled = catalogLoading;
        loadMoreButton.textContent = catalogLoading ? 'جار التحميل...' : 'عرض المزيد من المنتجات';

        if (!products.length) {
            productGrid.innerHTML = `
                <div class="rb-products-empty">
                    ${catalogLoading ? 'جار تحميل منتجات المنيو...'
                        : catalogError
                            ? 'تعذر تحميل المنتجات.<button type="button" data-retry-products>إعادة المحاولة</button>'
                            : matchingTotal
                                ? 'لا توجد منتجات في هذه الصفحة.'
                                : activeCategory === '__popular__'
                                    ? 'لا توجد أصناف مطابقة ضمن الأعلى مبيعًا من الطلبات المكتملة خلال آخر 30 يومًا.<button type="button" data-reset-products>عرض كل المنتجات</button>'
                                : categories.length
                                    ? 'لا توجد منتجات مطابقة. جرّب اسمًا أو رمزًا آخر.<button type="button" data-reset-products>مسح البحث والفلاتر</button>'
                                    : 'لا توجد منتجات متاحة للبيع في منيو هذا الفرع.'}
                </div>
            `;
            return;
        }

        productGrid.innerHTML = products.map(product => {
            const qty = quantities.get(String(product.id)) || 0;
            const hasOptions = product.requires_variant || product.modifier_groups.length > 0 || tishLinkedChoices5088(product,tishLinked5088).length > 0;

            return `
                <button
                    type="button"
                    class="rb-product-card"
                    data-product-id="${product.id}"
                    aria-label="${hasOptions ? 'اختيار خيارات' : 'إضافة'} ${escapeHtml(product.name)} — ${money(product.price)}"
                >
                    <div class="rb-product-image">
                        ${productImage(product)}
                    </div>

                    <span class="rb-product-qty-badge" ${qty > 0 ? '' : 'hidden'}>
                        ${qty > 0 ? qty : ''}
                    </span>

                    <div class="rb-product-info">
                        <div class="rb-product-meta-line">
                            <span class="rb-product-category">${escapeHtml(product.category || 'بدون فئة')}</span>
                            <span class="rb-product-sku">${escapeHtml(product.sku || '')}</span>
                        </div>

                        <span class="rb-product-name">${escapeHtml(product.name)}</span>
                        ${product.description
                            ? `<span class="rb-product-description" title="${escapeHtml(product.description)}">${escapeHtml(product.description)}</span>`
                            : ''}

                        <div class="rb-product-bottom">
                            <span class="rb-product-price">${money(product.price)}</span>
                            ${hasOptions
                                ? '<span class="rb-product-options-label">اختيار الخيارات</span>'
                                : `<span class="rb-product-plus" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 5v14M5 12h14"></path>
                                    </svg>
                                </span>`}
                        </div>
                    </div>
                </button>
            `;
        }).join('');
    }

    async function loadCatalog(page = 1, append = false, forceServer = false) {
        if (!forceServer && !append && filterLoadedCatalog()) return { products, total: matchingTotal };
        clearTimeout(searchTimer);
        searchTimer = null;
        const requestNumber = ++catalogRequest;
        catalogAbort?.abort();
        catalogAbort = new AbortController();
        catalogLoading = true;
        catalogError = false;
        if (!append) {
            products = [];
            matchingTotal = 0;
            hasMoreProducts = false;
        }
        renderProducts();

        const url = new URL(catalogUrl, window.location.origin);
        url.searchParams.set('location_id', locationId);
        url.searchParams.set('page', page);
        if (productSearch.value.trim()) url.searchParams.set('q', productSearch.value.trim());
        if (activeCategory === '__popular__') url.searchParams.set('popular', '1');
        else if (activeCategory !== '__all__') url.searchParams.set('category_id', activeCategory);
        if (activeBrand !== '__all__') url.searchParams.set('brand_id', activeBrand);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: catalogAbort.signal,
            });
            if (!response.ok) throw new Error(`Catalog HTTP ${response.status}`);
            const data = await response.json();
            if (requestNumber !== catalogRequest) return null;

            products = append ? [...products, ...data.products] : data.products;
            data.products.forEach(product => productCache.set(Number(product.id), product));
            matchingTotal = data.total;
            hasMoreProducts = data.has_more;
            nextCatalogPage = data.page + 1;
            catalogLoading = false;
            renderProducts();
            return data;
        } catch (error) {
            if (requestNumber !== catalogRequest || error.name === 'AbortError') return null;
            catalogLoading = false;
            catalogError = true;
            renderProducts();
            statusMessage('تعذر تحميل منتجات المنيو. أعد المحاولة.', 'error');
            return null;
        }
    }

    async function loadProductsByIds(ids) {
        const uniqueIds = [...new Set(ids.map(Number).filter(id => Number.isInteger(id) && id > 0))].slice(0, 100);
        if (!uniqueIds.length) return [];

        const url = new URL(catalogUrl, window.location.origin);
        url.searchParams.set('location_id', locationId);
        uniqueIds.forEach(id => url.searchParams.append('ids[]', id));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(`Catalog HTTP ${response.status}`);
        const data = await response.json();
        data.products.forEach(product => productCache.set(Number(product.id), product));
        return data.products;
    }

    function syncHiddenItems() {
        if (unifiedEditActive()) {
            hiddenItems.replaceChildren();
            return;
        }

        hiddenItems.innerHTML = [...cart.values()].map((item, index) => `
            <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
            ${item.variant_id ? `<input type="hidden" name="items[${index}][product_variant_id]" value="${item.variant_id}">` : ''}
            <input type="hidden" name="items[${index}][quantity]" value="${item.quantity}">
            <input type="hidden" name="items[${index}][kitchen_notes]" value="${escapeHtml(item.kitchen_notes || '')}">
            ${item.modifiers.map((modifier, modifierIndex) => `
                <input type="hidden" name="items[${index}][modifiers][${modifierIndex}][modifier_id]" value="${modifier.modifier_id}">
                <input type="hidden" name="items[${index}][modifiers][${modifierIndex}][quantity]" value="${modifier.quantity}">
            `).join('')}
        `).join('');
    }

    /** The customer, discount and notes buttons say what this order already carries. */
    function tishMarkDetails() {
        const own = !unifiedEditActive();
        const customer = own && customerSelect.value ? customerSelect.selectedOptions[0]?.textContent.split(' — ')[0].trim() : '';
        const filled = {
            rbCustomerSelect: customer,
            rbDiscountType: own && ['percentage', 'fixed'].includes(discountType.value) && Number(discountValue.value) > 0,
            notes: own && form.querySelector('[name="notes"]')?.value.trim(),
        };
        document.querySelectorAll('#tishCheckoutShortcuts [data-tish-checkout-focus]').forEach(button => {
            button.classList.toggle('is-filled', Boolean(filled[button.dataset.tishCheckoutFocus]));
            if (button.dataset.tishCheckoutFocus !== 'rbCustomerSelect') return;
            button.querySelector('[data-tish-customer-label]').textContent = customer || 'العميل';
            button.title = customer || 'اختيار العميل';
        });
    }

    function renderSummary() {
        const hospitalityTotal = document.getElementById(
            'tishComplimentaryOriginal'
        );

        if(hospitalityTotal){
            hospitalityTotal.textContent = money(getTotals().total);
        }

        const totals = getTotals();
        subtotalEl.textContent = money(totals.subtotal);
        discountAmountEl.textContent = money(totals.discount);
        channelDiscountEl.textContent = money(totals.channelDiscount);

        // Preserve the original summary values; hide only zero discount rows.
        for (const [element, value] of [[discountAmountEl, totals.discount], [channelDiscountEl, totals.channelDiscount]]) {
            const row = element.closest('.rb-summary-row');
            if (row) {
                row.setAttribute('data-tish-zero-discount', '');
                row.hidden = Number.isFinite(Number(value)) && Math.abs(Number(value)) < .005;
            }
        }

        grandTotalEl.textContent = money(totals.total);
        checkoutTotalEl.textContent = money(totals.total);
        document.getElementById('rbCheckoutOverviewTotal').textContent = money(totals.total);
        document.getElementById('rbCheckoutDiscountTotal').textContent = money(totals.discount + totals.channelDiscount);
        document.getElementById('rbCheckoutItemCount').textContent = [...cart.values()].reduce((sum, item) => sum + Number(item.quantity), 0);
        document.getElementById('rbMobileCartTotal').textContent = money(totals.total);
        document.getElementById('rbMobileCartCount').textContent = [...cart.values()]
            .reduce((sum, item) => sum + Number(item.quantity), 0);
        document.getElementById('rbMobileCheckoutBtn').disabled = !cart.size;
        renderSplitTender();
        tishMarkDetails();
        cartCount.textContent = cart.size;
        if (tishRecoveryReady) tishAutoSave();
        tishCashRefresh();
        queueMicrotask(() => tishRefreshPaymentShortcuts());
        publishCustomerScreen();
    }

    function renderCart() {
        tishClearCartUndo();
        const rows = [...cart.values()];
        const hasCartItems = rows.length > 0;

        cartEmpty.hidden = hasCartItems;
        cartEmpty.style.display = hasCartItems ? 'none' : 'flex';

        cartItems.innerHTML = rows.map(item => {
            const lineTotal = Number(item.price) * Number(item.quantity);
            const hasNote = Boolean(item.kitchen_notes);

            return `
                <div class="rb-cart-item" data-cart-row="${item.key}"
                    ${item.unified_original
                        ? 'style="background:#eaf5ee;border-color:#86b89b"'
                        : ''}>
                    <div class="rb-cart-item-head">
                        <div class="rb-cart-item-name">
                            <strong>${tishRowHasOptions(item)
                                ? `<button type="button" class="rb-cart-edit" data-cart-edit="${item.key}" title="تعديل الخيارات">${escapeHtml(item.name)}</button>`
                                : escapeHtml(item.name)}${item.unified_new ? ' <small style="color:#166534">+ جديد</small>' : ''}</strong>
                            ${item.modifiers.length ? `<small class="rb-cart-options">${escapeHtml(item.modifiers.map(modifier => modifier.name).join('، '))}</small>` : ''}
                            <div class="rb-cart-item-price-line">
                                <span>${money(item.price)}</span>
                                <span>×</span>
                                <span>${Number(item.quantity)}</span>
                                <span>=</span>
                                <span>${money(lineTotal)}</span>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="rb-cart-remove"
                            data-cart-action="remove"
                            data-id="${item.key}"
                            title="حذف" aria-label="حذف الصنف"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 7h16M9 7V4h6v3M8 10v7M12 10v7M16 10v7M6 7l1 14h10l1-14"></path>
                            </svg>
                        </button>
                    </div>

                    <div class="rb-cart-item-foot">
                        <div class="rb-qty-control">
                            <button type="button" class="rb-qty-btn" data-cart-action="minus" data-id="${item.key}" aria-label="تقليل الكمية">−</button>
                            <span class="rb-qty-value">${Number(item.quantity)}</span>
                            <button type="button" class="rb-qty-btn" data-cart-action="plus" data-id="${item.key}" aria-label="زيادة الكمية">+</button>
                        </div>

                        ${item.unified_original ? '' : `<button type="button" class="rb-add-note" data-note-toggle="${item.key}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 5h16v11H8l-4 4z"></path>
                            </svg>
                            ${hasNote ? 'تعديل الملاحظة' : 'إضافة ملاحظة'}
                        </button>`}
                    </div>

                    <div class="rb-item-note-wrap" data-note-wrap="${item.key}" ${hasNote ? '' : 'hidden'}>
                        <input
                            type="text"
                            class="rb-item-note"
                            data-kitchen-note="${item.key}"
                            maxlength="500"
                            value="${escapeHtml(item.kitchen_notes || '')}"
                            placeholder="مثال: بدون بصل، زيادة صوص..."
                        >
                        <div class="rb-note-presets" role="group" aria-label="ملاحظات جاهزة">
                            ${kitchenNotePresets.map(text => `<button type="button" data-note-preset="${escapeHtml(text)}"
                                aria-pressed="${noteParts(item.kitchen_notes).includes(text)}">${escapeHtml(text)}</button>`).join('')}
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        syncHiddenItems();
        renderSummary();
        tishRefreshProductBadges();

        if (unifiedEditActive()) {
            unifiedEditBanner();
        }

        // Product quantity feedback is updated in-place by V29.10.

    }

    function addProduct(productId) {
        if (window.tishSavedAccountActiveV51) {
            window.tishRouteSavedProductV44?.(productId);
            return;
        }

        const id = Number(productId);
        const product = productCache.get(id);
        if (!product) return;

        if (product.requires_variant || product.modifier_groups.length || tishLinkedChoices5088(product,tishLinked5088).length) {
            openProductOptions(product);
            return;
        }
        addCartItem(makeCartItem(product));
    }

    const kitchenNotePresets = @json($kitchenNotePresets);
    function noteParts(note) {
        return String(note || '').split('،').map(part => part.trim()).filter(Boolean);
    }
    /** Adds a ready note, or removes it when it is already there; typed text stays. */
    function toggleNotePart(note, text) {
        const parts = noteParts(note);
        const next = parts.includes(text) ? parts.filter(part => part !== text) : [...parts, text];
        return next.join('، ').slice(0, 500);
    }

    // TISH-POS-SALES-CHANNEL: an order that came through an app or a partner keeps its channel and its number there.
    const tishSalesChannel = document.getElementById('tishSalesChannel');
    const tishChannelReference = document.getElementById('tishChannelReference');
    function syncSalesChannel() {
        if (!tishSalesChannel) return;
        const external = tishSalesChannel.selectedOptions[0]?.hasAttribute('data-external') === true;
        tishChannelReference.hidden = !external;
        if (!external) tishChannelReference.value = '';
        tishSalesChannel.parentElement.classList.toggle('is-external', external);
        // Only where it differs by order does the cashier say who took the money.
        const row = document.getElementById('tishChannelCollectedRow');
        row.hidden = !external || tishSalesChannel.selectedOptions[0].dataset.collectedBy !== 'either';
        if (row.hidden) document.getElementById('tishChannelCollected').checked = false;
        document.getElementById('rbPosRoot').classList.toggle('tish-channel-collects', tishChannelCollects());
        renderSummary();
    }
    function tishChannelCollects() {
        const collectedBy = tishSalesChannel?.selectedOptions[0]?.dataset.collectedBy;
        return collectedBy === 'channel' || (collectedBy === 'either' && document.getElementById('tishChannelCollected').checked);
    }
    function clearSalesChannelDetails() {
        if (!tishSalesChannel) return;
        tishChannelReference.value = '';
        document.getElementById('tishChannelCollected').checked = false;
    }
    function changeSalesChannel() {
        clearSalesChannelDetails();
        syncSalesChannel();
    }
    function resetSalesChannel() {
        if (!tishSalesChannel) return;
        tishSalesChannel.selectedIndex = 0;
        changeSalesChannel();
    }
    function canRestoreSalesChannel(channelId, field) {
        if (channelId === undefined || channelId === null || channelId === '') return true;
        return field?.options
            ? [...field.options].some(option => option.value === String(channelId) && !option.disabled)
            : String(field?.value || '') === String(channelId);
    }

    async function clearOrder(ask = true) {
        if (!unifiedEditLeaveClean()) { unifiedEditBlockedAction(); return; }

        if (
            ask &&
            window.tishPosLocalPermissions?.['cart.clear'] === false
        ) {
            return;
        }

        if (ask && tishRecoveryAttempt() && !await window.tishPosAsk('تحقق أولًا من نتيجة محاولة الدفع السابقة. هل تريد ترك الطلب الحالي؟')) return;
        if (!cart.size && !ask) return;

        if (ask && cart.size && !await confirmNewOrder()) {
            return;
        }

        cart.clear();
        sessionStorage.removeItem(posAttemptKey);
        posRequestTokenInput.value = '';
        resetSalesChannel();
        renderCart();
        productSearch.value = '';
        activeCategory = '__all__';
        activeBrand = '__all__';
        renderFilters();
        loadCatalog();
        statusMessage('تم فتح طلب جديد.');
        return true;
    }

    function syncServiceType() {
        const dineIn = serviceType.value === 'dine_in';

        // TISH-POS-COMPACT-V2921: presentation only; keep existing service validation.
        const tishControls = serviceType.closest('.rb-order-top-controls');
        if (tishControls) tishControls.classList.toggle('tish-no-table', !dineIn);

        tableSelect.required = dineIn;
        guestCountGroup.hidden = !dineIn;

        if (!dineIn) {
            tableSelect.value = '';
        }

        const hasArrangement = value => Array.from(paymentArrangement.options)
            .some(option => option.value === value);

        if (dineIn && paymentArrangement.value === 'pay_now'
            && !paymentMethod.value && hasArrangement('pay_on_pickup')) {
            paymentArrangement.value = 'pay_on_pickup';
        }

        if (!dineIn && paymentArrangement.value === 'pay_on_pickup'
            && hasArrangement('pay_now')) {
            paymentArrangement.value = 'pay_now';
        }

        syncPayment();
    }

    function syncPayment() {
        queueMicrotask(tishCashRefresh);

        const arrangement = paymentArrangement.value;

        const complimentary = arrangement === 'complimentary';

        const complimentaryFields = document.getElementById(
            'tishComplimentaryFields'
        );

        const complimentaryReason = document.getElementById(
            'tishComplimentaryReason'
        );

        complimentaryFields.hidden = !complimentary;
        complimentaryReason.disabled = !complimentary;
        complimentaryReason.required = complimentary;

        if (complimentary) {
            splitTenderToggle.checked = false;
            paymentMethod.value = '';

            form.querySelector('[name="paid_amount"]').value = '';

            if(referenceInput) referenceInput.value = '';
            if(proofInput) proofInput.value = '';

            manualReceipt.checked = false;

            document.getElementById(
                'tishComplimentaryOriginal'
            ).textContent = money(getTotals().total);
        }

        splitTenderOption.hidden = arrangement !== 'pay_now';
        const splitActive = splitMode();
        mixedShortcut.hidden = splitTenderToggle.disabled
            || !methodsOfType(0, ['cash']).length || !methodsOfType(1, bankTypes).length
            || ![...paymentArrangement.options].some(o => o.value === 'pay_now' && !o.disabled);
        if (!splitActive && !mixedBox.hidden) changeCalculator(false);
        splitTenderPanel.hidden = !splitActive;
        splitMethods.forEach((field, i) => {
            field.disabled = !splitActive;
            splitAmounts[i].disabled = !splitActive;
            field.required = splitActive;
            splitAmounts[i].required = splitActive;
            const option = field.options[field.selectedIndex];
            const nonCash = splitActive && !!field.value && option?.dataset.type !== 'cash';
            const needsVerification = splitActive && !!field.value && option?.dataset.verification === '1';
            const transfer = nonCash && bankTypes.includes(option.dataset.type);
            splitSenders[i].disabled = !transfer;
            splitSenders[i].parentElement.hidden = !transfer;
            const needsReference = nonCash && !transfer;
            // Hide irrelevant transfer fields and prevent stale values from
            // being submitted after switching to a cash payment method.
            splitReferences[i].disabled = !needsReference;
            splitReferences[i].required = needsReference && option?.dataset.reference === '1';
            splitReferences[i].style.display = needsReference ? '' : 'none';
            form.querySelector('label[for="' + splitReferences[i].id + '"]').style.display =
                needsReference ? '' : 'none';
            splitConfirmations[i].disabled = !nonCash;
            splitConfirmations[i].required = nonCash;
            splitConfirmations[i].parentElement.style.display = nonCash ? '' : 'none';
        });
        if (splitActive) {
            transferSender.disabled = true;
            transferSender.parentElement.hidden = true;
            paymentMethod.disabled = true;
            form.querySelector('[name="paid_amount"]').disabled = true;
            paymentMethodGroup.hidden = true;
            paymentMethod.required = false;
            paidAmountGroup.hidden = true;
            referenceGroup.hidden = true;
            proofGroup.hidden = true;
            manualReceiptGroup.hidden = true;
            manualReceipt.required = false;
            referenceInput.required = false;
            proofInput.required = false;
            renderSplitTender();
            clearCheckoutError();
            return;
        }

        paymentMethod.disabled = false;
        form.querySelector('[name="paid_amount"]').disabled = false;
        const noImmediate = [
            'pay_on_pickup',
            'on_account',
            'complimentary'
        ].includes(arrangement);

        const partial = [
            'deposit',
            'partial_payment'
        ].includes(arrangement);

        paymentMethodGroup.hidden = noImmediate;
        paymentMethod.required = !noImmediate;
        paidAmountGroup.hidden = !partial;

        const selected =
            paymentMethod.options[
                paymentMethod.selectedIndex
            ];

        const methodType =
            !noImmediate
                ? (selected?.dataset.type || '')
                : '';

        const isNonCash =
            !noImmediate
            && paymentMethod.value !== ''
            && methodType !== 'cash';

        const methodRequiresVerification =
            !noImmediate
            && selected?.dataset.verification === '1';

        // Cashier POS never requires an uploaded proof document.
        // Methods requiring verification are still processed as pending.
        const requiresProof = false;

        referenceGroup.hidden = true;
        proofGroup.hidden = !requiresProof;
        // Only immediate non-cash collections need cashier confirmation.
        // Verification-required transfers stay pending for separate review.
        const cashierConfirmable = isNonCash;
        transferSender.disabled = !bankTypes.includes(methodType);
        transferSender.parentElement.hidden = transferSender.disabled;
        manualReceiptGroup.hidden = !cashierConfirmable;
        manualReceipt.required = cashierConfirmable;

        if (referenceInput) {
            // This window has no reference field, so asking for one would
            // block every transfer. The cashier's confirmation is enough.
            referenceInput.required = false;
            referenceInput.value = '';
        }

        if (proofInput) {
            proofInput.required = requiresProof;
        }

        clearCheckoutError();
    }


    // TISH-UNIFIED-PAYMENT-BRIDGE-V8
    function tishUnifiedCollectV8() {

        if (!unifiedEditActive()) {
            return false;
        }

        const state = unifiedEditState;

        if (
            state.busy
            || state.pendingPayload
            || unifiedEditCancelledIds().length
            || unifiedEditReductions().length
            || [...cart.values()].some(
                row => row.unified_new
            )
        ) {
            statusMessage(
                'احفظ تعديلات الطلب أولاً قبل تحصيل الدفع.',
                'error'
            );
            return true;
        }

        const snapshot = state.snapshot;

        const orderId = Number(snapshot.order_id);
        const branchId = Number(snapshot.location_id);

        if (
            !Number.isInteger(orderId)
            || orderId <= 0
            || branchId !== Number(locationId)
        ) {
            statusMessage(
                'تعذر التحقق من الطلب المفتوح.',
                'error'
            );
            return true;
        }


        // TISH-FULL-COLLECTION-RECOVERY-V32
        const collectionUrl = new URL(
            state.endpoint,
            window.location.href
        );

        if (
            collectionUrl.origin !== window.location.origin
            || !collectionUrl.pathname.endsWith(
                '/orders/' + orderId + '/unified-edit'
            )
        ) {
            statusMessage('مسار التحصيل غير صالح.', 'error');
            return true;
        }

        collectionUrl.pathname =
            collectionUrl.pathname.replace(
                /\/unified-edit$/,
                '/collect-transfer'
            );

        collectionUrl.search = '';
        collectionUrl.hash = '';

        collectionUrl.searchParams.set(
            'location_id',
            String(branchId)
        );

        const collection = window.tishCollectionV72;

        if (!collection?.pending || !collection?.recover) {
            statusMessage(
                'خدمة استرجاع التحصيل غير متاحة.',
                'error'
            );
            return true;
        }

        let pending;

        try {
            pending = collection.pending(
                collectionUrl.href,
                branchId
            );
        } catch (error) {
            statusMessage(
                error.message || 'تعذر قراءة محاولة التحصيل.',
                'error'
            );
            return true;
        }

        if (pending) {

            state.busy = true;
            unifiedEditBanner();

            void (async () => {
                try {

                    const csrf = form.querySelector(
                        '[name="_token"]'
                    )?.value;

                    const response = await collection.recover(
                        collectionUrl.href,
                        branchId,
                        csrf
                    );

                    if (!response) {
                        throw Error('محاولة التحصيل غير متاحة.');
                    }

                    const data = await response.json();

                    if (
                        !response.ok
                        || data.ok !== true
                        || Number(data.payment_id) <= 0
                        || !data.balance
                        || !Number.isFinite(
                            Number(data.balance.remaining)
                        )
                    ) {
                        throw Error(
                            Object.values(data.errors || {})
                                .flat()[0]
                            || data.message
                            || 'تعذر تأكيد الدفعة السابقة.'
                        );
                    }

                    const previous = state.previousCart;
                    const endpoint = state.endpoint;
                    const invoiceId = Number(snapshot.invoice_id);

                    cart.clear();

                    previous.forEach((row,key) => {
                        cart.set(key,row);
                    });

                    unifiedEditState = null;

                    unifiedEditBanner();
                    renderCart();

                    await unifiedEditLoad(endpoint,orderId);

                    if (
                        unifiedEditActive()
                        && Number(unifiedEditState.snapshot.order_id)
                            === orderId
                        && Number(unifiedEditState.snapshot.invoice_id)
                            === invoiceId
                    ) {
                        unifiedEditState.previousCart = previous;
                        unifiedEditState.table = state.table;
                        unifiedEditBanner();
                        renderCart();
                    }

                    statusMessage(
                        'تم تأكيد الدفعة السابقة. المتبقي: '
                        + money(Number(data.balance.remaining))
                    );

                    void refreshRecentOrders();

                    window.dispatchEvent(
                        new CustomEvent('tish:account-refresh')
                    );

                } catch (error) {

                    statusMessage(
                        error.message || 'تعذر استرجاع الدفعة.',
                        'error'
                    );

                } finally {

                    state.busy = false;

                    if (unifiedEditActive()) {
                        unifiedEditBanner();
                    }
                }
            })();

            return true;
        }

        // TISH-UNIFIED-COLLECT-DIRECT-V1
        // Open the collection window from the order itself. The orders list may
        // still be loading, filtered, or showing QR orders at this moment; the
        // server checks the permission, the invoice and the balance.
        let trigger = document.getElementById('tishUnifiedCollectTrigger');

        if (!trigger) {
            trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.id = 'tishUnifiedCollectTrigger';
            trigger.hidden = true;
            document.body.appendChild(trigger);
        }

        trigger.dataset.tishTransfer = collectionUrl.origin + collectionUrl.pathname;
        trigger.dataset.location = String(branchId);
        trigger.click();

        return true;
    }


    // A payment on the open order. Paid in full: the bill prints and the screen
    // is ready for the next customer. Otherwise the order stays open, refreshed.
    const tishMayPrintInvoice = @json($tishCanPrintSale);
    window.addEventListener('tish:order-collected', ({detail}) => {
        if (detail.trigger?.id !== 'tishUnifiedCollectTrigger'
            || !unifiedEditActive() || unifiedEditDirty()) return;

        const state = unifiedEditState;
        void refreshRecentOrders();
        window.dispatchEvent(new CustomEvent('tish:account-refresh'));

        if (!detail.settled) {
            void window.tishOpenOrderInCart(state.endpoint, state.snapshot.order_id, state.table);
            return;
        }

        document.getElementById('tishTransferModal').close();
        // Items added just now still need their kitchen ticket.
        if (state.additionPrintTokens?.length && !state.additionPrinted) tishUnifiedPrintV19('kitchen');
        if (tishMayPrintInvoice) {
            const url = new URL(state.endpoint, window.location.href);
            url.pathname = url.pathname.replace(/\/unified-edit$/, '/invoice-print');
            url.search = '?format=thermal&tish_direct=1';
            tishPrintInTurn(url.href);
        }
        unifiedEditClose();
        statusMessage(`تم دفع ${state.table?.name || 'الطلب'} — ${state.snapshot.order_number}.`, 'success');
    });

    // TISH-UNIFIED-PRINT-BRIDGE-V19

    function tishUnifiedPrintV19(kind) {

        if (!unifiedEditActive()) {
            return false;
        }

        const state = unifiedEditState;

        if (
            !state ||
            state.busy ||
            state.pendingPayload ||
            unifiedEditCancelledIds().length ||
            unifiedEditReductions().length ||
            [...cart.values()].some(
                row => row.unified_new
            )
        ) {
            statusMessage(
                'احفظ تعديلات الطلب قبل الطباعة.',
                true
            );

            return true;
        }

        if (!['invoice', 'kitchen'].includes(kind)) {
            return true;
        }

        const snapshot = state.snapshot;

        const orderId = Number(snapshot.order_id);

        if (
            !Number.isSafeInteger(orderId) ||
            orderId <= 0 ||
            Number(snapshot.location_id) !==
                Number(locationId)
        ) {
            statusMessage(
                'تعذر تحديد الطلب الحالي للطباعة.',
                true
            );

            return true;
        }

        const url = new URL(
            state.endpoint,
            window.location.href
        );

        if (
            url.origin !== window.location.origin ||
            !url.pathname.endsWith(
                '/orders/' + orderId + '/unified-edit'
            )
        ) {
            statusMessage(
                'مسار الطلب غير صالح للطباعة.',
                true
            );

            return true;
        }

        url.pathname = url.pathname.replace(
            /\/unified-edit$/,
            '/' + kind + '-print'
        );

        url.search = '';
        url.hash = '';

        url.searchParams.set('format', 'thermal');
        if (
            kind === 'kitchen'
            && state.additionPrintTokens?.length
        ) {
            url.searchParams.set(
                'addition_token',
                state.additionPrintTokens.join(',')
            );
        }

        url.searchParams.set('tish_direct', '1');

        if (openPosPrint(url.href, () => {}) && kind === 'kitchen') {
            state.additionPrinted = true;
            unifiedEditRemember();
        }

        return true;
    }


/** Opens or folds the part of the payment window below the payment itself. */
function tishCheckoutDetails(open) {
    const needed = Boolean(form.querySelector('[name="customer_id"]').value
        || (discountType.value !== 'none' && Number(discountValue.value) > 0)
        || form.querySelector('[name="notes"]').value.trim()
        || ['deposit', 'partial_payment', 'on_account'].includes(paymentArrangement.value));
    const show = open || needed;
    checkoutModal.classList.toggle('rb-checkout-details-open', show);
    document.getElementById('rbCheckoutMore').setAttribute('aria-expanded', String(show));
}
document.getElementById('rbCheckoutMore').addEventListener('click', event =>
    tishCheckoutDetails(event.currentTarget.getAttribute('aria-expanded') !== 'true'));
paymentArrangement.addEventListener('change', () => tishCheckoutDetails(
    checkoutModal.classList.contains('rb-checkout-details-open')));

function openCheckout(action = 'bill_payment') {
        if (
            action === 'bill_payment'
            && tishUnifiedCollectV8()
        ) {
            return;
        }

        if (unifiedEditActive()) { unifiedEditBlockedAction(); return; }

        if (window.tishSavedAccountActiveV51) {
            statusMessage('استخدم إدارة حساب الطاولة.', 'error');
            return;
        }

        tishResetMiniDetails();
        checkoutModal.classList.remove('rb-quick-cash');
        quickCashExpand.hidden = true;
        const printingInvoice = action === 'bill_print';
        const payNowOption = [...paymentArrangement.options]
            .find(option => option.value === 'pay_now');
        if (printingInvoice && (!payNowOption || payNowOption.disabled)) {
            statusMessage('الدفع الفوري غير متاح في إعدادات الفرع؛ لا يمكن إصدار فاتورة مدفوعة وطبعها.', 'error');
            return;
        }

        pendingAction = action;
        actionInput.value = action;
        // Invoice printing must not accidentally inherit a deferred/partial
        // arrangement from another checkout. Keep those choices for payment
        // without printing, and enforce the same rule on the Laravel server.
        [...paymentArrangement.options].forEach(option => {
            option.disabled = printingInvoice && option.value !== 'pay_now';
        });
        if (printingInvoice) paymentArrangement.value = 'pay_now';
        document.getElementById('rbCheckoutTitle').textContent = printingInvoice
            ? 'دفع كامل وطباعة الفاتورة والمطبخ' : 'تفاصيل الطلب والدفع';
        document.getElementById('rbCheckoutHint').textContent = printingInvoice
            ? 'سيُحفظ الطلب ويُحصّل المبلغ كاملًا قبل طباعة الفاتورة. إذا أردت الدفع لاحقًا استخدم الفاتورة والدفع.'
            : 'يمكنك الدفع الآن أو اختيار الدفع عند الاستلام وفق إعدادات الفرع.';
        document.getElementById('rbCheckoutContinueBtn').textContent = printingInvoice
            ? 'تأكيد الدفع والطباعة' : 'تأكيد الطلب (وطباعة الفاتورة عند الدفع الكامل)';
        syncPayment();
        renderSummary();
        tishCheckoutDetails(false);
        checkoutModal.hidden = false;
        checkoutModal.setAttribute('aria-hidden', 'false');
        checkoutModal.querySelector('.rb-modal-body').scrollTop = 0;
        // The last sale's message must not cover the confirm button.
        document.getElementById('rbPosToast')?.remove();
        document.body.style.overflow = 'hidden';
    }

    function closeCheckout() {
        if (tishCashReady) tishCashInput.value = '';
        tishResetMiniDetails();
        // Restore all branch-enabled payment arrangements when modal closes.
        [...paymentArrangement.options].forEach(option => { option.disabled = false; });
        checkoutModal.hidden = true;
        checkoutModal.classList.remove('rb-quick-cash');
        quickCashExpand.hidden = true;
        checkoutModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    // TISH-POS-UNIFIED-V51
    window.tishCanViewSavedAccountV51 = function() {
        unifiedEditLeaveClean();

        if (rbSubmitting || rbCheckoutSucceeded) {
            window.tishPosNotice('انتظر انتهاء العملية الحالية.');
            return false;
        }

        if (tishRecoveryAttempt()) {
            window.tishPosNotice('راجع محاولة الدفع السابقة أولاً.');
            return false;
        }

        if (cart.size) {
            window.tishPosNotice('احفظ الطلب الحالي كمسودة أو أكمله قبل فتح حساب طاولة.');
            return false;
        }

        if (!checkoutModal.hidden) {
            window.tishPosNotice('أغلق نافذة الدفع أولاً.');
            return false;
        }

        return true;
    };

    function validateOrderBasics() {
        if (window.tishSavedAccountActiveV51) {
            statusMessage('استخدم حساب الطاولة المحددة.', 'error');
            return false;
        }

        if (!cart.size) {
            statusMessage('أضف منتجًا واحدًا على الأقل للطلب.', 'error');
            return false;
        }

        if (serviceType.value === 'dine_in' && !tableSelect.value) {
            statusMessage('اختر الطاولة لطلب الصالة.', 'error');
            tableSelect.focus();
            return false;
        }

        return true;
    }

    function validatePaymentFields() {
        syncPayment();
        // The channel took the money, so no payment is asked for here.
        if (tishChannelCollects() && paymentArrangement.value !== 'complimentary') {
            clearCheckoutError();
            return true;
        }

        if (splitMode() && splitMethods.some(field => field.options.length <= 1)) {
            showCheckoutError('لا توجد طريقتا دفع مختلط متاحتان لهذا الفرع. راجع إعدادات طرق الدفع.', 'split_payments');
            return false;
        }
        if (!splitMode() && paymentMethod.required && paymentMethod.options.length <= 1) {
            showCheckoutError('لا توجد طريقة دفع نشطة لهذا الفرع. اطلب من المدير تفعيل طرق الدفع.', 'payment_method_id');
            return false;
        }


        if (paymentArrangement.value === 'complimentary') {

            const reason = document.getElementById(
                'tishComplimentaryReason'
            );

            if (reason.value.trim().length < 3) {
                showCheckoutError(
                    'يجب توضيح سبب الضيافة.',
                    'complimentary_reason'
                );
                reason.focus();
                return false;
            }

            if (Number(discountValue.value || 0) > 0) {
                showCheckoutError(
                    'أزل الخصم اليدوي قبل اعتماد الضيافة.',
                    'discount_value'
                );
                return false;
            }

        }

        // Catch an invalid print + deferred payment combination before any
        // network request. The request validator repeats this on the server.
        if (pendingAction === 'bill_print'
            && !['pay_now','complimentary'].includes(paymentArrangement.value)) {
            showCheckoutError('طباعة فاتورة مدفوعة تتطلب اختيار الدفع الفوري الكامل.', 'payment_arrangement');
            return false;
        }

        const salesChannel = form.querySelector(
            '[name="sales_channel_id"]'
        );

        if (!salesChannel?.value) {
            showCheckoutError(
                'اختر قناة البيع.',
                'sales_channel_id'
            );
            salesChannel?.focus();
            return false;
        }

        if (splitMode()) {
            if (!mixedBox.hidden) renderSplitTender();
            const cents = Math.round(getTotals().total * 100);
            const pieces = splitAmounts.map(field => Math.round(Number(field.value || 0) * 100));
            if (pieces.some(value => !Number.isSafeInteger(value) || value <= 0)
                || pieces.reduce((sum,value) => sum + value, 0) !== cents
                || splitMethods.some(field => !field.value)
                || splitMethods[0].value === splitMethods[1].value) {
                showCheckoutError('اختر طريقتين مختلفتين ووزع الإجمالي بدقة دون زيادة أو نقص.', 'split_payments');
                return false;
            }
            for (let i = 0; i < 2; i++) {
                const option = splitMethods[i].options[splitMethods[i].selectedIndex];
                if (option?.dataset.type !== 'cash' && !splitConfirmations[i].checked) {
                    showCheckoutError('أكد وصول الدفعة غير النقدية قبل اعتماد تحصيلها.', 'split_payments');
                    return false;
                }
                if (splitReferences[i].required && !splitReferences[i].value.trim()) {
                    showCheckoutError('أدخل رقم العملية للدفعة غير النقدية.', 'split_payments');
                    return false;
                }
            }
            clearCheckoutError();
            return true;
        }

        if (
            paymentMethod.required
            && !paymentMethod.value
        ) {
            showCheckoutError(
                'اختر طريقة الدفع.',
                'payment_method_id'
            );
            return false;
        }

        if (
            referenceInput?.required
            && !referenceInput.value.trim()
        ) {
            showCheckoutError(
                'رقم العملية / المرجع مطلوب لطريقة الدفع المحددة.',
                'reference_number'
            );
            return false;
        }

        const selectedPaymentMethod =
            paymentMethod.options[
                paymentMethod.selectedIndex
            ];

        const nonCashPayment =
            paymentMethod.required
            && paymentMethod.value !== ''
            && (selectedPaymentMethod?.dataset.type || '') !== 'cash';

        if (nonCashPayment && manualReceipt.required && !manualReceipt.checked) {
            showCheckoutError('تأكد من وصول المبلغ ثم أكد التحصيل.', 'payment_received_confirmed');
            manualReceipt.focus();
            return false;
        }


        clearCheckoutError();

        return true;
    }

    function serializeDraft() {
        const simpleField = name => form.querySelector(`[name="${name}"]`)?.value ?? '';

        return {
            version: 2,
            location_id: locationId,
            saved_at: new Date().toISOString(),
            items: [...cart.values()].map(item => ({
                id: item.id,
                product_variant_id: item.variant_id,
                modifiers: item.modifiers.map(modifier => ({
                    modifier_id: modifier.modifier_id,
                    quantity: modifier.quantity,
                })),
                quantity: item.quantity,
                kitchen_notes: item.kitchen_notes || '',
            })),
            fields: {
                service_type: serviceType.value,
                restaurant_table_id: tableSelect.value,
                guest_count: simpleField('guest_count'),
                customer_id: simpleField('customer_id'),
                sales_channel_id: simpleField('sales_channel_id'),
                sales_channel_reference: tishChannelReference?.value.trim() || '',
                collected_by_channel: tishChannelCollects(),
                payment_arrangement: paymentArrangement.value,
                complimentary_reason:
                    paymentArrangement.value === 'complimentary'
                    ? document.getElementById(
                        'tishComplimentaryReason'
                    ).value.trim()
                    : '',
            split_tender_enabled: splitTenderToggle.checked,
            split_payments: splitMode() ? splitMethods.map((field, i) => ({
                payment_method_id: field.value,
                amount: splitAmounts[i].value,
                sender_name: splitSenders[i].disabled ? '' : splitSenders[i].value,
                reference_number: splitReferences[i].value,
                payment_received_confirmed: splitConfirmations[i].checked,
            })) : [],
                payment_method_id: paymentMethod.value,
                paid_amount: simpleField('paid_amount'),
                discount_type: discountType.value,
                discount_value: discountValue.value,
                discount_reason: discountReason.value.trim(),
                sender_name: transferSender.disabled ? '' : transferSender.value,
                reference_number: simpleField('reference_number'),
                notes: simpleField('notes'),
            },
        };
    }

    // Saving a cart locally is never a payment confirmation or a server order.
    function preserveUnfinishedCart() {
        if (unifiedEditActive()) { return; }

        return tishAutoSave();
    }

    function saveLocalDraft() {
        if (unifiedEditActive()) { unifiedEditBlockedAction(); return; }

        if (
            window.tishPosLocalPermissions?.['drafts.save_local'] === false
        ) {
            return;
        }

        if (!cart.size || rbSubmitting || rbCheckoutSucceeded) return;
        if (sessionStorage.getItem(posAttemptKey)) {
            statusMessage('تحقق من نتيجة محاولة الدفع السابقة قبل حفظ مسودة جديدة.', 'error');
            return;
        }
        try {
            const drafts = savedDrafts();
            const draft = serializeDraft();
            draft.local_id = window.crypto.randomUUID();
            localStorage.setItem(savedDraftsKey, JSON.stringify([draft, ...drafts]));
            localStorage.removeItem(draftKey);
        } catch (_) {
            statusMessage('تعذر حفظ المسودة على الجهاز. بقي الطلب الحالي دون تغيير.', 'error');
            return;
        }
        cart.clear();
        rbCheckoutSucceeded = true;
        window.location.assign(cashierPosUrl);
    }

    function loadLocalDraft() {
        let raw;
        try { raw = localStorage.getItem(draftKey); } catch (_) { return null; }
        if (!raw) return null;

        try {
            return JSON.parse(raw);
        } catch (_) {
            return null;
        }
    }

    async function restoreLocalDraft(draft = loadLocalDraft()) {
        if (unifiedEditActive()) { unifiedEditBlockedAction(); return; }

        if (
            window.tishPosLocalPermissions?.['drafts.restore_local'] === false
        ) {
            return;
        }

        if (draft?.tish_uncertain_token && tishRecoveryAttempt()?.token!==draft.tish_uncertain_token) {
            statusMessage('هذه مسودة لمحاولة دفع غير محسومة من جلسة سابقة. افحص الطلبات والدفعات مع المدير قبل حذفها أو إعادة إدخال الطلب.','error');
            return;
        }

        if (cart.size) {
            statusMessage('احفظ الطلب الحالي أو افتح طلبًا جديدًا قبل استرجاع المسودة.', 'error');
            return;
        }
        if (!draft || !Array.isArray(draft.items)) {
            statusMessage('المسودة غير متاحة أو تالفة.', 'error');
            return;
        }

        // Never silently restore a discontinued channel as a different sale.
        if (!canRestoreSalesChannel(draft.fields?.sales_channel_id, form.querySelector('[name="sales_channel_id"]'))) {
            statusMessage('قناة البيع المحفوظة لم تعد متاحة. راجع المسودة مع المدير؛ لم يتم حذفها أو تغييرها.', 'error');
            return;
        }

        let availableProducts;
        try {
            availableProducts = await loadProductsByIds(draft.items.map(row => row.id));
        } catch (error) {
            statusMessage('تعذر التحقق من منتجات المسودة. أعد المحاولة.', 'error');
            return;
        }

        const available = new Map(availableProducts.map(product => [Number(product.id), product]));
        const restored = new Map();
        draft.items.forEach(row => {
            const product = available.get(Number(row.id));
            if (!product) return;
            const item = makeCartItem(product, row.product_variant_id, row.modifiers, row.quantity, row.kitchen_notes);
            if (item) restored.set(item.key, item);
        });
        if (restored.size !== draft.items.length) {
            statusMessage('بعض منتجات المسودة غير متاحة. لم يتم حذف المسودة.', 'error');
            return;
        }
        try {
            tishWriteRecovery(draft,true);
            if (draft.local_id) localStorage.setItem(savedDraftsKey, JSON.stringify(savedDrafts().filter(row => row.local_id !== draft.local_id)));
        } catch (_) {
            statusMessage('تعذر استرجاع المسودة بأمان.', 'error');
            return;
        }
        restored.forEach((item, key) => cart.set(key, item));

        const fields = draft.fields || {};
        Object.entries(fields).forEach(([name, value]) => {
            // The saved channel was checked before restoring the cart.
            if (name === 'payment_arrangement' && value === 'pending_verification') value = 'pay_now';
            const field = form.querySelector(`[name="${name}"]`);
            if (field && field.type === 'checkbox') {
                field.checked = value === true;
            } else if (field && field.type !== 'file') {
                field.value = value ?? '';
            }
        });

        if (!mixedBox.hidden) changeCalculator(false);
        splitTenderToggle.checked = Boolean(fields.split_tender_enabled);
        if (Array.isArray(fields.split_payments)) {
            fields.split_payments.slice(0,2).forEach((part,i) => {
                if (!splitMethods[i]) return;
                splitMethods[i].value = String(part.payment_method_id || '');
                splitAmounts[i].value = part.amount || '';
                splitSenders[i].value = part.sender_name || '';
                splitReferences[i].value = part.reference_number || '';
                splitConfirmations[i].checked = Boolean(draft.tish_uncertain_token && part.payment_received_confirmed);
            });
        }
        syncSalesChannel();
        syncServiceType();
        syncPayment();
        renderCart();
        closeDrawer();
        statusMessage(cart.size ? 'تم استرجاع المسودة بالمنتجات المتاحة في الفرع.' : 'منتجات المسودة لم تعد متاحة للبيع.', cart.size ? 'success' : 'error');
    }

    function deleteLocalDraft() {
        if (
            window.tishPosLocalPermissions?.['drafts.delete_local'] === false
        ) {
            return;
        }

        localStorage.removeItem(draftKey);
        renderLocalDraftCard();
        statusMessage('تم حذف المسودة المحلية.');
    }

    function openDraftPreview(draft, kind) {
        currentDraftPreview = kind;
        selectedLocalDraft = kind === 'local' ? draft : null;
        activeServerDraft = kind === 'server' ? draft : null;
        draftEditError.hidden = true;
        draftEditError.textContent = '';
        draftCancelReason.value = '';
        pendingDraftCancellation = false;
        draftPreviewCancel.textContent = 'إلغاء الطلب';
        const items = Array.isArray(draft.items) ? draft.items : [];
        const total = kind === 'server' ? `<p><strong>الإجمالي:</strong> ${money(draft.total)}</p>` : '';
        const label = kind === 'server' ? 'طلب مسجل على الخادم (للعرض فقط)' : 'مسودة محفوظة على هذا الجهاز';
        draftPreviewBody.innerHTML = `<p>${escapeHtml(label)}</p>
            <p><strong>الرقم / العميل:</strong> ${escapeHtml(draft.number || draft.customer || 'مسودة محلية')}</p>
            ${total}
            <ul class="rb-draft-preview-items">${items.length ? items.map(item =>
                `<li>${escapeHtml(item.name || productCache.get(Number(item.id))?.name_ar || productCache.get(Number(item.id))?.name || ('منتج #' + item.id))}
                    × ${escapeHtml(item.quantity)}
                    ${item.notes || item.kitchen_notes ? `<small>${escapeHtml(item.notes || item.kitchen_notes)}</small>` : ''}
                </li>`).join('') : '<li>لا توجد منتجات.</li>'}</ul>`;
        document.getElementById('rbDraftPreviewTitle').textContent =
            kind === 'server' ? 'تفاصيل الطلب المسودة' : 'معاينة المسودة المحلية';
        draftPreviewSave.hidden = kind !== 'server' || !draft.editable;
        draftPreviewCancel.hidden = kind !== 'server' || !draft.cancelable;
        draftCancelReasonGroup.hidden = draftPreviewCancel.hidden;
        if (kind === 'server' && draft.editable) {
            draftPreviewBody.querySelectorAll('.rb-draft-preview-items li').forEach((line, index) => {
                const item = items[index];
                if (!item) return;
                const controls = document.createElement('div');
                controls.style.cssText = 'display:grid;grid-template-columns:100px 1fr;gap:10px;margin-top:8px';
                const quantity = document.createElement('input');
                quantity.type = 'number';
                quantity.min = '0.001';
                quantity.step = '0.001';
                quantity.value = String(item.quantity);
                quantity.dataset.draftQuantity = String(item.id);
                quantity.setAttribute('aria-label', 'الكمية');
                quantity.className = 'rb-control';
                const notes = document.createElement('input');
                notes.type = 'text';
                notes.maxLength = 500;
                notes.value = item.notes || '';
                notes.dataset.draftNotes = String(item.id);
                notes.setAttribute('aria-label', 'ملاحظات المطبخ');
                notes.placeholder = 'ملاحظات المطبخ';
                notes.className = 'rb-control';
                const cancelLabel = document.createElement('label');
                cancelLabel.style.cssText = 'display:flex;gap:6px;align-items:center;margin-top:8px';
                const remove = document.createElement('input');
                remove.type = 'checkbox';
                remove.dataset.draftRemove = String(item.id);
                cancelLabel.append(remove, document.createTextNode('إلغاء هذا العنصر قبل إرساله للمطبخ'));
                remove.addEventListener('change', () => {
                    quantity.disabled = notes.disabled = remove.checked;
                    line.style.opacity = remove.checked ? '.55' : '1';
                });
                controls.append(quantity, notes);
                line.append(controls, cancelLabel);
            });
        }
        draftPreviewRestore.hidden = kind !== 'local';
        draftPreviewOpen.hidden = kind !== 'server' || !draft.url;
        if (draft.url) draftPreviewOpen.href = draft.url;
        closeDrawer();
        draftPreviewModal.hidden = false;
        draftPreviewModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeDraftPreview() {
        draftPreviewModal.hidden = true;
        draftPreviewModal.setAttribute('aria-hidden', 'true');
        currentDraftPreview = null;
        activeServerDraft = null;
        pendingDraftCancellation = false;
        document.body.style.overflow = '';
    }

    async function loadServerDrafts(page = 1) {
        const request = ++draftRequest;
        if (page === 1) serverOrdersList.innerHTML = '<div class="rb-drawer-empty">جار تحميل المسودات...</div>';
        const url = new URL(draftOrdersUrl, window.location.origin);
        url.searchParams.set('location_id', locationId);
        url.searchParams.set('page', page);
        if (drawerSearchInput.value.trim()) url.searchParams.set('q', drawerSearchInput.value.trim());
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error('تعذر تحميل المسودات.');
            const data = await response.json();
            if (request !== draftRequest || drawerMode !== 'draft') return;
            if (page === 1) serverOrdersList.replaceChildren();
            serverOrdersList.querySelector('[data-draft-more]')?.remove();
            (data.orders || []).forEach(order => {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'rb-server-order-card';
                card.style.width = '100%';
                card.style.textAlign = 'right';
                card.innerHTML = `<div class="rb-server-order-top"><strong>${escapeHtml(order.number)}</strong><span>مسودة</span></div>
                    <div class="rb-server-order-meta"><span class="rb-order-customer-name">${escapeHtml(order.customer)}</span><span>${money(order.total)}</span></div>`;
                card.addEventListener('click', () => openDraftPreview(order, 'server'));
                serverOrdersList.appendChild(card);
            });
            if (!serverOrdersList.children.length) serverOrdersList.innerHTML = '<div class="rb-drawer-empty">لا توجد مسودات مسجلة في هذا الفرع.</div>';
            if (data.has_more) {
                const more = document.createElement('button');
                more.type = 'button';
                more.dataset.draftMore = String(page + 1);
                more.className = 'rb-load-more';
                more.textContent = 'عرض المزيد من المسودات';
                serverOrdersList.appendChild(more);
            }
        } catch (error) {
            if (request !== draftRequest || drawerMode !== 'draft') return;
            serverOrdersList.innerHTML = '<div class="rb-drawer-empty">تعذر تحميل المسودات. أعد المحاولة.</div>';
        }
    }


    // TISH-DRAFT-UX-V38.3

    let tishDraftRestoreBusyV383=false;

    function mountDraftDetailsV383(card,draft){

        if(!document.getElementById('tishDraftStyleV383')){

            const style=document.createElement('style');

            style.id='tishDraftStyleV383';

            style.textContent=`
                .rb-local-draft-card{
                    transition:border-color .15s ease;
                }

                .rb-local-draft-card:has(
                    .td383-details[open]
                ){
                    border-color:#d7a4b5;
                }

                .td383-details{
                    margin:10px 0;
                    border-top:1px solid #efe5e9;
                }

                .td383-details summary{
                    display:flex;
                    align-items:center;
                    justify-content:space-between;
                    list-style:none;
                    cursor:pointer;
                    color:#861537;
                    font-size:12px;
                    font-weight:800;
                    padding:11px 0 2px;
                    gap:8px;
                }

                .td383-details summary::-webkit-details-marker{
                    display:none;
                }

                .td383-chevron{
                    width:9px;
                    height:9px;
                    border-right:2px solid currentColor;
                    border-bottom:2px solid currentColor;
                    transform:rotate(45deg);
                    transition:transform .15s ease;
                    margin-inline:4px;
                }

                .td383-details[open] .td383-chevron{
                    transform:rotate(225deg);
                }

                .td383-body{
                    padding:8px 0 0;
                    font-size:12px;
                    line-height:1.55;
                }

                .td383-item{
                    display:grid;
                    grid-template-columns:32px minmax(0,1fr) auto;
                    gap:9px;
                    align-items:start;
                    padding:10px 0;
                    border-bottom:1px solid #f0eaec;
                }

                .td383-qty{
                    background:#f8edf1;
                    color:#861537;
                    border-radius:7px;
                    text-align:center;
                    font-size:12px;
                    font-weight:800;
                    padding:5px 2px;
                }

                .td383-name{
                    font-size:13px;
                    font-weight:800;
                    color:var(--rb-text,#302129);
                    overflow-wrap:anywhere;
                }

                .td383-extra{
                    color:var(--rb-muted,#806d75);
                    font-size:11px;
                    margin-top:3px;
                    overflow-wrap:anywhere;
                }

                .td383-price{
                    color:#861537;
                    direction:ltr;
                    font-size:12px;
                    font-weight:800;
                    white-space:nowrap;
                }

                .td383-total{
                    display:flex;
                    justify-content:space-between;
                    align-items:center;
                    gap:8px;
                    background:#faf1f4;
                    border-radius:8px;
                    color:#861537;
                    padding:11px;
                    margin-top:10px;
                    font-weight:800;
                }

                .td383-total strong{
                    font-size:17px;
                    direction:ltr;
                }

                .td383-info{
                    margin-top:7px;
                    color:#77636b;
                    font-size:11px;
                    line-height:1.5;
                }

                .td383-warning{
                    color:#9a3412;
                    background:#fff7ed;
                    padding:7px;
                    border-radius:6px;
                    margin-top:8px;
                    font-size:11px;
                }

                .rb-local-draft-card .rb-draft-restore{
                    flex:1;
                    min-height:43px;
                    font-size:13px;
                    font-weight:800;
                    border-radius:9px;
                }

                .rb-local-draft-card .rb-draft-delete{
                    min-width:55px;
                    min-height:43px;
                    border-radius:9px;
                }

                .rb-local-draft-card
                .rb-local-draft-actions{
                    display:flex;
                    gap:8px;
                }
            `;

            document.head.appendChild(style);
        }

        function element(tag,cls,text){

            const el=document.createElement(tag);

            if(cls) el.className=cls;

            if(text!==undefined){
                el.textContent=String(text);
            }

            return el;
        }

        const details=element('details','td383-details');
        const summary=element('summary');

        const label=element(
            'span','','عرض أصناف الطلب'
        );

        const arrow=element(
            'span','td383-chevron'
        );

        arrow.setAttribute('aria-hidden','true');

        summary.append(label,arrow);

        const body=element('div','td383-body');

        body.setAttribute('dir','rtl');

        details.append(summary,body);

        const actions=card.querySelector(
            '.rb-local-draft-actions'
        );

        if(!actions) return;

        if(actions&&actions.parentNode===card){try{card.insertBefore(details,actions);}catch(e){card.appendChild(details);}}else{card.appendChild(details);}

        const items=Array.isArray(draft.items)
            ? draft.items : [];

        let loaded=false;
        let loading=false;

        async function renderDetails(){

            if(loaded||loading) return;

            loading=true;

            body.replaceChildren(
                element(
                    'div',
                    'td383-info',
                    'جار تحميل تفاصيل الأصناف...'
                )
            );

            let catalogFailed=false;

            const ids=[...new Set(
                items.map(item=>Number(item.id))
                .filter(id=>Number.isInteger(id)&&id>0)
            )];

            const missing=ids.filter(
                id=>!productCache.has(id)
            );

            if(missing.length){

                try{

                    for(let i=0;i<missing.length;i+=100){

                        await loadProductsByIds(
                            missing.slice(i,i+100)
                        );
                    }

                }catch(error){

                    catalogFailed=true;

                    console.warn(
                        'TISH draft preview:',
                        error
                    );
                }
            }

            body.replaceChildren();

            let subtotal=0;
            let complete=true;

            for(const item of items){

                const product=productCache.get(
                    Number(item.id)
                );

                const qty=Number(item.quantity);

                let resolved=null;

                if(product){

                    try{

                        resolved=makeCartItem(
                            product,
                            item.product_variant_id,
                            item.modifiers||[],
                            item.quantity,
                            item.kitchen_notes
                        );

                    }catch(_){

                        resolved=null;
                    }
                }

                const row=element('div','td383-item');

                const quantity=element(
                    'div','td383-qty',
                    '×'+String(item.quantity??'—')
                );

                const content=element('div');

                content.appendChild(
                    element(
                        'div','td383-name',
                        resolved?.name
                            ||item.name
                            ||product?.name_ar
                            ||product?.name
                            ||('منتج #'+item.id)
                    )
                );

                if(!resolved&&item.product_variant_id){

                    content.appendChild(
                        element(
                            'div','td383-extra',
                            'الخيار #'+item.product_variant_id
                        )
                    );
                }

                const modifiers=
                    resolved?.modifiers
                    ||item.modifiers
                    ||[];

                for(const modifier of modifiers){

                    const name=
                        modifier.name
                        ||('إضافة #'+modifier.modifier_id);

                    content.appendChild(
                        element(
                            'div','td383-extra',
                            '+ '+name
                            +' × '+(modifier.quantity||1)
                        )
                    );
                }

                const note=
                    item.kitchen_notes
                    ||item.notes;

                if(note){

                    content.appendChild(
                        element(
                            'div','td383-extra',
                            'ملاحظة: '+note
                        )
                    );
                }

                const price=element(
                    'div','td383-price','—'
                );

                if(
                    resolved
                    &&Number.isFinite(qty)
                    &&qty>0
                    &&Number.isFinite(
                        Number(resolved.price)
                    )
                ){

                    const amount=
                        Number(resolved.price)*qty;

                    subtotal+=amount;

                    price.textContent=money(amount);

                    content.appendChild(
                        element(
                            'div','td383-extra',
                            'سعر الوحدة: '+
                            money(resolved.price)
                        )
                    );

                }else{

                    complete=false;

                    content.appendChild(
                        element(
                            'div','td383-warning',
                            'تعذر التحقق من السعر أو الخيارات.'
                        )
                    );
                }

                row.append(quantity,content,price);

                body.appendChild(row);
            }

            if(!items.length){

                body.appendChild(
                    element(
                        'div','td383-info',
                        'لا توجد أصناف محفوظة.'
                    )
                );
            }

            if(complete&&items.length){

                const total=element(
                    'div','td383-total'
                );

                total.append(
                    element(
                        'span','',
                        'المجموع قبل الخصومات'
                    ),
                    element(
                        'strong','',
                        money(subtotal)
                    )
                );

                body.appendChild(total);

                body.appendChild(
                    element(
                        'div','td383-info',
                        'حسب الأسعار الحالية في الكاشير.'
                    )
                );

            }else if(items.length){

                body.appendChild(
                    element(
                        'div','td383-warning',
                        'الإجمالي غير مكتمل. '
                        +'لم يتم تعديل بيانات المسودة.'
                    )
                );
            }

            const fields=draft.fields||{};

            const services={
                dine_in:'داخل المطعم',
                takeaway:'سفري',
                delivery:'توصيل',
                outdoor:'خارجي'
            };

            if(services[fields.service_type]){

                body.appendChild(
                    element(
                        'div','td383-info',
                        'نوع الطلب: '
                        +services[fields.service_type]
                    )
                );
            }

            if(
                fields.discount_type
                &&fields.discount_type!=='none'
                &&Number(fields.discount_value)>0
            ){

                const value=fields.discount_value;

                const suffix=
                    fields.discount_type==='percentage'
                    ||fields.discount_type==='percent'
                    ? '%' : '';

                body.appendChild(
                    element(
                        'div','td383-info',
                        'قيمة الخصم المحفوظة: '
                        +value+suffix
                    )
                );
            }

            if(fields.notes){

                body.appendChild(
                    element(
                        'div','td383-info',
                        'ملاحظات الطلب: '+fields.notes
                    )
                );
            }

            loaded=!catalogFailed;

            if(catalogFailed){

                const retry=element(
                    'button',
                    'rb-draft-restore',
                    'إعادة تحميل التفاصيل'
                );

                retry.type='button';

                retry.addEventListener(
                    'click',renderDetails
                );

                body.appendChild(retry);
            }

            loading=false;
        }

        details.addEventListener('toggle',()=>{

            label.textContent=details.open
                ? 'إخفاء أصناف الطلب'
                : 'عرض أصناف الطلب';

            if(details.open){

                renderDetails().catch(error=>{

                    loading=false;
                    loaded=false;

                    body.replaceChildren(
                        element(
                            'div','td383-warning',
                            'تعذر عرض التفاصيل. '
                            +'أغلق البطاقة وافتحها مجدداً.'
                        )
                    );

                    console.error(error);
                });
            }
        });
    }

    function renderLocalDraftCard() {
        let rows = [];
        try { rows = savedDrafts(); } catch (_) {}
        const recovery = loadLocalDraft();
        if (recovery?.items?.length && !rows.some(row => row.local_id && row.local_id === recovery.local_id)) rows.unshift({...recovery, local_id: null});
        localDraftContainer.replaceChildren();
        localDraftSection.hidden = !rows.length;
        rows.forEach(draft => {
            const card = document.createElement('div');
            card.className = 'rb-local-draft-card';
            const count = draft.items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);
            card.innerHTML = '<div class="rb-local-draft-top"><strong>' + (draft.local_id ? 'مسودة محفوظة' : 'مسودة استرداد') + '</strong><span>' + count + ' قطعة</span></div>'
                + '<div class="rb-local-draft-meta">' + escapeHtml(new Date(draft.saved_at).toLocaleString('ar', {
                    timeZone:'Asia/Gaza',
                    year:'numeric',
                    month:'2-digit',
                    day:'2-digit',
                    hour:'2-digit',
                    minute:'2-digit',
                    hour12:false
                }) /* TISH-POS-GAZA-TIME-V12 */) + '</div>'
                + '<div class="rb-local-draft-actions"><button type="button" class="rb-draft-restore">عرض التفاصيل</button><button type="button" class="rb-draft-delete">حذف</button></div>';
            mountDraftDetailsV383(card,draft);

            const resumeButton=card.querySelector(
                '.rb-draft-restore'
            );

            resumeButton.textContent='إكمال الطلب';

            resumeButton.onclick=async()=>{

                if(tishDraftRestoreBusyV383) return;

                if(cart.size){

                    statusMessage(
                        'احفظ الطلب الحالي أولاً.',
                        'error'
                    );

                    return;
                }

                if(rbSubmitting||rbCheckoutSucceeded){

                    return;
                }

                if(sessionStorage.getItem(posAttemptKey)){

                    statusMessage(
                        'تحقق من نتيجة محاولة الدفع السابقة أولاً.',
                        'error'
                    );

                    return;
                }

                tishDraftRestoreBusyV383=true;

                const deleteButton=card.querySelector(
                    '.rb-draft-delete'
                );

                resumeButton.disabled=true;

                if(deleteButton){
                    deleteButton.disabled=true;
                }

                resumeButton.textContent=
                    'جار استرجاع الطلب...';

                try{

                    // Reuse the original restore engine.
                    // No checkout, payment or order creation.

                    await restoreLocalDraft(draft);

                }catch(error){

                    console.error(error);

                    statusMessage(
                        'تعذر استرجاع المسودة.',
                        'error'
                    );

                }finally{

                    tishDraftRestoreBusyV383=false;

                    resumeButton.disabled=false;

                    resumeButton.textContent='إكمال الطلب';

                    if(deleteButton){
                        deleteButton.disabled=false;
                    }
                }
            };
            card.querySelector('.rb-draft-delete').onclick = async () => {
                if (
                    window.tishPosLocalPermissions?.['drafts.delete_local'] === false
                ) return;

                if(draft.tish_uncertain_token && !await window.tishPosAsk('هذه المسودة مرتبطة بمحاولة دفع غير محسومة. هل تحققت من الطلب والدفعة في النظام وتريد حذف النسخة المحلية فقط؟'))return;

                try {
                    if (draft.local_id) localStorage.setItem(savedDraftsKey, JSON.stringify(savedDrafts().filter(row => row.local_id !== draft.local_id)));
                    else localStorage.removeItem(draftKey);
                    renderLocalDraftCard();
                } catch (_) { statusMessage('تعذر حذف المسودة.', 'error'); }
            };
            localDraftContainer.appendChild(card);
        });
    }

    function filterServerOrders() {
        if (drawerMode === 'draft') return;
        const query = (drawerSearchInput.value || '').trim().toLowerCase();

        serverOrdersList.querySelectorAll('[data-server-order]').forEach(card => {
            const matchesQuery = !query || (card.dataset.search || '').includes(query);

            let matchesMode = true;
            if (drawerMode === 'draft') {
                matchesMode = (card.dataset.status || '') === 'draft';
            }

            const wrapper = card.closest('.rb-server-order-wrapper') || card;
            wrapper.hidden = !(matchesQuery && matchesMode);
        });
    }

    async function loadQrOrders(page = 1, silent = false) {

        if (drawerMode !== 'qr') return;
        if (silent && qrLoading) return;

        qrFetchAbort?.abort();

        const controller = new AbortController();
        qrFetchAbort = controller;

        const request = ++qrRequest;
        const search = drawerSearchInput.value.trim();

        qrLoading = true;

        if (!silent && page === 1) {
            qrLoadedPages = 1;
            qrLastSnapshot = '';

            serverOrdersList.innerHTML =
                '<div class="rb-drawer-empty">جار تحميل طلبات QR...</div>';
        }

        const timeout = setTimeout(
            () => controller.abort(), 12000
        );
        const url = new URL(qrOrdersUrl, window.location.origin);
        url.searchParams.set('location_id', locationId);
        url.searchParams.set('page', page);
        if (search) url.searchParams.set('q', search);

        try {
            const data = {
                orders: [],
                has_more: false
            };

            const lastPage = silent ? qrLoadedPages : page;

            let fetchedPage = page;

            for (let current = page; current <= lastPage; current++) {

                url.searchParams.set('page', current);

                const response = await fetch(url, {
                    headers: {Accept: 'application/json'},
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal
                });

                if (!response.ok) {
                    throw new Error('تعذر تحميل طلبات QR.');
                }

                const result = await response.json();

                if (!Array.isArray(result.orders)) {
                    throw new Error('Invalid QR response');
                }

                data.orders.push(...result.orders);
                data.has_more = !!result.has_more;
                fetchedPage = current;

                if (!data.has_more) break;
            }

            if (
                request !== qrRequest ||
                drawerMode !== 'qr' ||
                search !== drawerSearchInput.value.trim()
            ) return;

            data.orders = [...new Map(
                data.orders.map(order => [
                    String(order.id), order
                ])
            ).values()];

            const snapshot = JSON.stringify(data);

            qrLastRefresh = Date.now();

            if (silent && snapshot === qrLastSnapshot) return;

            const expanded = new Set(
                [...serverOrdersList.querySelectorAll('[data-qr-order-id]')]
                    .filter(wrapper => wrapper.querySelector('details')?.open)
                    .map(wrapper => wrapper.dataset.qrOrderId)
            );

            if (page === 1) {
                serverOrdersList.replaceChildren();
                qrLastSnapshot = snapshot;
            } else {
                qrLastSnapshot = '';
            }

            qrLoadedPages = fetchedPage;
            serverOrdersList.querySelector('[data-qr-more]')?.remove();
            data.orders.forEach(order => {
                const card = document.createElement('details');
                card.className = 'rb-server-order-card';
                const items = Array.isArray(order.items) ? order.items : [];

                // TISH-QR-PAYMENT-STATUS-V275

                const qrPaymentLabels = {
                    paid: 'مدفوع',
                    payment_pending: 'بانتظار الدفع',
                    pending_payment_verification: 'بانتظار التحقق من الحوالة',
                    partially_paid: 'مدفوع جزئيًا',
                    refunded: 'مسترجع',
                    partially_refunded: 'مسترجع جزئيًا'
                };

                const paymentState = String(order.payment_status || '');

                const paymentLabel =
                    qrPaymentLabels[paymentState]
                    || 'حالة الدفع غير متاحة';

                const paymentColor =
                    paymentState === 'paid'
                        ? '#16743c'
                        : paymentState === 'pending_payment_verification'
                            ? '#a16207'
                            : '#64748b';

                card.innerHTML = `<summary><span class="rb-server-order-top"><strong>${escapeHtml(order.number)}</strong><span>${escapeHtml(order.status)}</span></span>
                    <span class="rb-server-order-meta"><span>${escapeHtml(order.service)}</span><span class="rb-order-customer-name">${escapeHtml(order.customer)}</span></span>
                    <span style="display:block;margin-top:7px;font-size:.78rem;font-weight:800;color:${paymentColor}">
                        ${escapeHtml(paymentLabel)}
                    </span></summary>
                    <ul class="rb-qr-order-items">${items.length
                        ? items.map(item => {
    const qty = Number(item.quantity || 0);

    const addons = Array.isArray(item.modifiers)
        ? item.modifiers : [];

    return `
        <li class="tish-v7-qr-product">
            <div class="tish-v7-qr-main">
                <strong>${escapeHtml(item.name || 'منتج')}</strong>
                <span>${escapeHtml(String(qty))} ×</span>
            </div>

            ${addons.map(addon => `
                <div class="tish-v7-qr-addon">
                    <span>
                        + ${escapeHtml(addon.name || 'إضافة')}
                    </span>

                    <span>
                        ${escapeHtml(String(
                            Number(addon.quantity || 0) * qty
                        ))}
                    </span>

                    <strong dir="ltr">
                        ₪ ${(
                            Number(addon.total || 0) * qty
                        ).toFixed(2)}
                    </strong>
                </div>
            `).join('')}
        </li>
    `;
}).join('')
                        : '<li>لا توجد أصناف مسجلة.</li>'}</ul>
                    ${order.url ? `<a class="rb-qr-order-open" href="${escapeHtml(order.url)}">فتح الطلب</a>` : ''}`;
                
                // TISH-QR-VISIBLE-BUTTON-V5
                const existing = [...serverOrdersList.querySelectorAll('[data-qr-order-id]')]
                    .some(row => row.dataset.qrOrderId === String(order.id));

                if (existing) return;

                const wrapper = document.createElement('div');

                wrapper.dataset.qrOrderId = String(order.id);

                card.open = expanded.has(String(order.id));

                wrapper.style.cssText = 'display:grid;gap:6px;margin-bottom:12px';
                wrapper.appendChild(card);

                if(order.id){
                    const detailsButton=document.createElement('button');
                    detailsButton.type='button';
                    detailsButton.className='rb-load-more';
                    detailsButton.dataset.tishQrDetail=String(order.id);
                    detailsButton.textContent='عرض التفاصيل والاعتماد';
                    detailsButton.style.cssText =
                        'display:block;width:100%;min-height:44px;background:#881337;color:white;border:0;border-radius:9px;font-weight:800;cursor:pointer';

                    wrapper.appendChild(detailsButton);
                }

                serverOrdersList.appendChild(wrapper);

            });
            if (!serverOrdersList.children.length) serverOrdersList.innerHTML = '<div class="rb-drawer-empty">لا توجد طلبات QR مطابقة في هذا الفرع.</div>';
            if (data.has_more) {
                const more = document.createElement('button');
                more.type = 'button';
                more.className = 'rb-load-more';
                more.dataset.qrMore = String(page + 1);
                more.textContent = 'عرض المزيد من طلبات QR';
                serverOrdersList.appendChild(more);
            }
        } catch (error) {
            if (request !== qrRequest || drawerMode !== 'qr') return;

            if (!silent) {
                serverOrdersList.insertAdjacentHTML(
                    'beforeend',
                    '<div class="rb-drawer-empty">تعذر تحميل طلبات QR. أعد المحاولة بالبحث.</div>'
                );
            }

        } finally {
            clearTimeout(timeout);

            if (request === qrRequest) {
                qrLoading = false;
                qrFetchAbort = null;
            }
        }
    }

    document.addEventListener('tish:qr-live-refresh', () => {

        if (
            drawerMode !== 'qr' ||
            !drawer.classList.contains('is-open') ||
            document.hidden ||
            qrLoading ||
            qrSearchTimer ||
            serverOrdersList.querySelector('[data-tish-qr-detail]:disabled')
        ) return;

        const interval = qrLoadedPages > 1 ? 10000 : 2800;

        if (Date.now() - qrLastRefresh < interval) return;

        loadQrOrders(1, true);
    });

    const receiptFilters = document.getElementById('rbReceiptFilters');
    const receiptSummary = document.getElementById('rbReceiptSummary');
    const receiptChoice = {period: 'today', state: 'all'};
    let paidReceiptsOnly = false;

    function receiptCard(order) {
        const when = order.issued_at ? new Date(order.issued_at) : null;
        const stamp = when ? new Intl.DateTimeFormat('ar-u-nu-latn', {
            timeZone: 'Asia/Gaza', day: 'numeric', month: 'numeric', hour: 'numeric', minute: '2-digit'
        }).format(when) : '';
        const line = (name, value, kind = '') =>
            `<div class="rb-receipt-line ${kind}"><span>${escapeHtml(name)}</span><b>${value}</b></div>`;
        const icon = name => window.tishActionIcons?.[name]
            ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${window.tishActionIcons[name]}</svg>` : '';
        const print = (url, name, label) => url
            ? `<a href="${escapeHtml(url)}" data-pos-print="1">${icon(name)}${label}</a>` : '';
        const card = document.createElement('article');
        card.className = 'rb-receipt';
        card.innerHTML = `
            <header>
                <div><strong>${escapeHtml(order.number)}</strong><small>${escapeHtml(order.invoice_number || '')}</small></div>
                <span class="rb-receipt-state" data-state="${escapeHtml(order.state)}">${escapeHtml(order.state_label)}</span>
            </header>
            <div class="rb-receipt-meta">
                <span>${escapeHtml([stamp, order.service, order.table].filter(Boolean).join(' · '))}</span>
                <span>${escapeHtml([order.customer, order.phone].filter(Boolean).join(' · '))}</span>
                ${order.other_cashier && order.remaining > 0.004 ? `<span>من وردية: ${escapeHtml(order.cashier || '—')}</span>` : ''}
            </div>
            <div class="rb-receipt-sum">
                <b>${money(order.total)}</b>
                <span>${escapeHtml(order.payments.map(payment => payment.name + (payment.pending ? ' (بانتظار التحقق)' : '')).join(' + ') || 'بدون دفعات')}</span>
                ${order.remaining > 0.004 ? `<em>باقي ${money(order.remaining)}</em>` : ''}
            </div>
            <details>
                <summary>التفاصيل (${order.items.length} أصناف)</summary>
                ${order.items.map(item => line(`${item.name} ×${item.quantity}`, money(item.total))).join('')}
                <hr>
                ${order.discount > 0.004 ? line('المجموع الفرعي', money(order.subtotal)) + line('الخصم', '-' + money(order.discount)) : ''}
                ${line('الإجمالي', money(order.total), 'is-total')}
                ${order.payments.map(payment => line(payment.name + (payment.pending ? ' (بانتظار التحقق)' : ''), money(payment.amount))).join('')}
                ${order.refunded > 0.004 ? line('المسترد', '-' + money(order.refunded)) : ''}
                ${order.notes ? line('ملاحظات', escapeHtml(order.notes)) : ''}
                ${line('الكاشير', escapeHtml(order.cashier || '—'))}
                ${line('الحسابات', order.posted ? 'مرحّلة' : 'لا يوجد قيد بيع')}
            </details>
            <div class="rb-receipt-actions">
                ${print(order.print_url, 'print', 'طباعة الفاتورة')}
                ${order.print_url ? `<button type="button" data-invoice-share="${escapeHtml(order.print_url)}">${icon('share')}مشاركة الفاتورة</button>` : ''}
                ${print(order.kitchen_print_url, 'kitchen', 'المطبخ')}
                ${print(order.combined_print_url, 'both', 'الورقتين')}
                ${order.open_url ? `<button type="button" class="is-main" data-unified-edit-url="${escapeHtml(order.open_url)}" data-unified-edit-order="${order.id}">${icon('open')}فتح وتحصيل</button>` : ''}
                ${order.collect_url ? `<button type="button" class="is-main" data-tish-transfer="${escapeHtml(order.collect_url)}" data-location="${locationId}">${icon('payment')}تحصيل الباقي</button>` : ''}
                ${order.correct_url ? `<button type="button" data-correct-url="${escapeHtml(order.correct_url)}">${icon('edit')}تصحيح الفاتورة</button>` : ''}
                ${order.cancel_url ? `<a class="is-danger" data-tish-direct-cancel="1" href="${escapeHtml(order.cancel_url)}">${icon('cancel')}إلغاء الطلب</a>` : ''}
            </div>`;
        const actions = card.querySelector('.rb-receipt-actions');
        actions.dataset.rest = String(actions.querySelectorAll(':scope > :not(.is-main)').length);
        return card;
    }

    function addPaidRows(orders) {
        if (!orders.length) return;
        let body = serverOrdersList.querySelector('.rb-paid-table tbody');
        if (!body) {
            const table = document.createElement('table');
            table.className = 'rb-paid-table';
            table.innerHTML = '<thead><tr><th scope="col">اسم العميل</th><th scope="col">المبلغ</th><th scope="col">طريقة الدفع</th></tr></thead><tbody></tbody>';
            serverOrdersList.append(table);
            body = table.tBodies[0];
        }
        body.insertAdjacentHTML('beforeend', orders.map(order => `<tr>
            <td>${escapeHtml(order.customer)}${order.correct_url
                ? `<button type="button" class="rb-paid-correct" data-correct-url="${escapeHtml(order.correct_url)}">تصحيح الفاتورة</button>` : ''}</td>
            <td>${money(order.paid)}</td>
            <td>${escapeHtml([...new Set(order.payments.map(payment => payment.name))].join(' + ') || '—')}</td>
        </tr>`).join(''));
    }

    async function loadReceiptSearch(before = null) {
        const request = ++receiptRequest;
        const term = drawerSearchInput.value.trim();
        if (!before) {
            serverOrdersList.innerHTML = '<div class="rb-drawer-empty">جار البحث في الفواتير...</div>';
            receiptSummary.hidden = true;
        }
        receiptFilters.querySelectorAll('button').forEach(button => {
            const [name, value] = button.dataset.receiptFilter.split(':');
            button.setAttribute('aria-pressed', String(receiptChoice[name] === value));
            button.disabled = name === 'period' && term !== '';
        });
        const url = new URL(receiptSearchUrl, window.location.origin);
        url.searchParams.set('location_id', String(locationId));
        url.searchParams.set('period', receiptChoice.period);
        url.searchParams.set('state', paidReceiptsOnly ? 'paid' : receiptChoice.state);
        if (term) url.searchParams.set('q', term);
        if (before) url.searchParams.set('before', String(before));
        try {
            const response = await fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin', cache: 'no-store'});
            if (!response.ok) throw new Error('تعذر البحث');
            const data = await response.json();
            if (request !== receiptRequest || drawerMode !== 'receipts') return;
            if (!before) serverOrdersList.replaceChildren();
            serverOrdersList.querySelector('[data-receipt-more]')?.remove();
            if (paidReceiptsOnly) addPaidRows(data.orders || []);
            else serverOrdersList.append(...(data.orders || []).map(receiptCard));
            if (data.next) {
                const more = document.createElement('button');
                more.type = 'button';
                more.className = 'rb-load-more';
                more.dataset.receiptMore = '1';
                more.textContent = 'عرض فواتير أقدم';
                more.addEventListener('click', () => { more.disabled = true; loadReceiptSearch(data.next); });
                serverOrdersList.append(more);
            }
            if (data.summary) {
                receiptSummary.innerHTML = [['الفواتير', data.summary.count], ['الإجمالي', money(data.summary.total)],
                    ['المحصّل', money(data.summary.paid)], ['الباقي', money(data.summary.remaining)]]
                    .map(([name, value]) => `<div><small>${name}</small><b>${value}</b></div>`).join('');
                receiptSummary.hidden = false;
            }
            if (!serverOrdersList.children.length)
                serverOrdersList.innerHTML = `<div class="rb-drawer-empty">${term
                    ? 'لا توجد فواتير مطابقة ضمن صلاحياتك في هذا الفرع.' : 'لا توجد فواتير ضمن هذا الاختيار.'}</div>`;
        } catch (_) {
            if (request !== receiptRequest || drawerMode !== 'receipts') return;
            const more = serverOrdersList.querySelector('[data-receipt-more]');
            if (before && more) {
                more.disabled = false;
                more.textContent = 'تعذر التحميل. اضغط للمحاولة مرة أخرى';
            } else {
                serverOrdersList.innerHTML = '<div class="rb-drawer-empty">تعذر تحميل الفواتير. تحقق من الاتصال ثم أعد البحث.</div>';
            }
        }
    }

    receiptFilters.addEventListener('click', event => {
        const button = event.target.closest('[data-receipt-filter]');
        if (!button) return;
        const [name, value] = button.dataset.receiptFilter.split(':');
        receiptChoice[name] = value;
        loadReceiptSearch();
    });

    // The shift window hands over the branch's unpaid invoices, whatever their day.
    window.addEventListener('tish:show-unpaid', () => {
        Object.assign(receiptChoice, {period: 'all', state: 'open'});
        openDrawer('receipts');
    });
    window.addEventListener('tish:order-collected', () => {
        if (drawer.classList.contains('is-open') && drawerMode === 'receipts') loadReceiptSearch();
    });

    let recentRefreshSequence = 0;
    let posStatusPending = false;
    async function refreshRecentOrders() {
        if (posStatusPending) return;
        const sequence = ++recentRefreshSequence;
        const refresh = document.getElementById('rbRefreshRecentOrders');
        refresh.disabled = true;
        try {
            const url = new URL(cashierPosUrl, window.location.href);
            url.searchParams.set('recent_orders_only', '1');
            const response = await fetch(url, {credentials:'same-origin', cache:'no-store'});
            if (!response.ok) throw new Error('تعذر تحديث الطلبات.');
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const list = parsed.getElementById('rbServerOrdersList');
            if (!list) throw new Error('تعذر تحميل قائمة الطلبات.');
            if (sequence !== recentRefreshSequence) return;
            recentOrdersMarkup = list.innerHTML;
            if (drawerMode === 'all') {
                const scroller = serverOrdersList.closest('#rbDrawerScrollV395');
                const scrollTop = scroller?.scrollTop;
                serverOrdersList.innerHTML = recentOrdersMarkup;
                filterServerOrders();
                if (scroller && scrollTop !== undefined) scroller.scrollTop = scrollTop;
            }
        } catch (error) {
            statusMessage(error.message || 'تعذر تحديث الطلبات.', 'error');
        } finally {
            if (sequence === recentRefreshSequence) refresh.disabled = false;
        }
    }
    document.getElementById('rbRefreshRecentOrders').addEventListener('click', refreshRecentOrders);

    // TISH-POS-POPUP-REFRESH-V40.3

    window.addEventListener(
        'tish:order-popup-closed',
        function () {

            if (!drawer.classList.contains('is-open')) {
                refreshRecentOrders();
                return;
            }

            if (drawerMode === 'qr') {
                loadQrOrders();
            } else if (drawerMode === 'draft') {
                loadServerDrafts();
            } else if (drawerMode === 'receipts') {
                loadReceiptSearch();
            } else {
                refreshRecentOrders();
            }
        }
    );



    function openDrawer(mode = 'all', query = '', paidOnly = false) {
        if (
            mode === 'all' &&
            window.tishPosLocalPermissions?.['orders.recent'] === false
        ) {
            return;
        }


        clearTimeout(qrSearchTimer);
        qrSearchTimer = null;

        qrFetchAbort?.abort();
        qrLoading = false;

        drawerMode = mode;
        document.getElementById('rbRefreshRecentOrders').hidden = mode !== 'all';
        paidReceiptsOnly = mode === 'receipts' && paidOnly;
        document.getElementById('rbReceiptStates').hidden = paidReceiptsOnly;
        receiptFilters.hidden = mode !== 'receipts';
        receiptSummary.hidden = true;
        drawerSearchInput.value = query || '';

        if (mode === 'receipts') {
            qrRequest++;
            draftRequest++;
            drawerTitle.textContent = paidOnly ? 'الفواتير المدفوعة' : 'الفواتير السابقة';
            drawerSubtitle.textContent = paidOnly ? 'البحث بالرقم أو اسم العميل أو جواله' : 'التفاصيل والطباعة، والبحث بالرقم أو اسم العميل أو جواله';
            serverOrdersTitle.textContent = 'الفواتير';
            localDraftSection.hidden = true;
            loadReceiptSearch();
        } else if (mode === 'qr') {
            drawerTitle.textContent = 'طلبات QR';
            drawerSubtitle.textContent = 'طلبات منيو العميل في هذا الفرع';
            serverOrdersTitle.textContent = 'طلبات QR';

            // TISH-QR-HISTORY-V29127391
            const historyLink = document.createElement('a');

            historyLink.href = @json(route(
                'restaurant.pos.qr-history',
                ['location_id'=>$location->id]
            ));

            historyLink.target = '_blank';
            historyLink.rel = 'noopener';
            historyLink.className = 'rb-btn rb-btn-light';
            historyLink.textContent = 'السجل الكامل / PDF';

            historyLink.style.marginInlineStart = '10px';
            // On a phone every button takes the whole row; this one stays beside the title.
            historyLink.style.width = 'auto';
            historyLink.style.fontSize = '12px';

            serverOrdersTitle.append(historyLink);

            // TISH-QR-EMBEDDED-V29127392

            historyLink.removeAttribute('target');

            historyLink.addEventListener('click', event => {

                event.preventDefault();

                const url = new URL(
                    historyLink.href, window.location.href
                );

                if(url.origin !== window.location.origin) return;

                url.searchParams.set('embedded','1');

                let dialog = document.getElementById(
                    'tishQrHistoryDialog'
                );

                if(!dialog){

                    dialog = document.createElement('dialog');

                    dialog.id = 'tishQrHistoryDialog';

                    dialog.setAttribute(
                        'aria-labelledby',
                        'tishQrHistoryTitle'
                    );

                    Object.assign(dialog.style,{
                        position:'fixed',
                        inset:'0',
                        margin:'auto',
                        width:'min(1440px,96vw)',
                        height:'92vh',
                        maxWidth:'96vw',
                        maxHeight:'92vh',
                        padding:'0',
                        border:'1px solid #c9b8bf',
                        borderRadius:'14px',
                        overflow:'hidden',
                        background:'#faf6f7',
                        boxShadow:'0 20px 80px #0005',
                        zIndex:'2147483647'
                    });

                    const shell = document.createElement('div');

                    Object.assign(shell.style,{
                        display:'flex',
                        flexDirection:'column',
                        height:'100%',
                        minHeight:'0'
                    });

                    const header = document.createElement('div');

                    Object.assign(header.style,{
                        display:'flex',
                        alignItems:'center',
                        justifyContent:'space-between',
                        background:'#871235',
                        color:'#fff',
                        padding:'12px 18px',
                        flexShrink:'0',
                        direction:'rtl',
                        gap:'12px'
                    });

                    const title = document.createElement('strong');

                    title.id='tishQrHistoryTitle';
                    title.textContent='سجل طلبات QR';

                    const close = document.createElement('button');

                    close.type='button';
                    close.textContent='إغلاق ×';

                    Object.assign(close.style,{
                        border:'1px solid #ffffff55',
                        borderRadius:'8px',
                        color:'#fff',
                        background:'#ffffff15',
                        padding:'8px 15px',
                        cursor:'pointer',
                        font:'inherit'
                    });

                    const frame = document.createElement('iframe');

                    frame.id='tishQrHistoryFrame';
                    frame.title='سجل طلبات المنيو الإلكتروني';

                    Object.assign(frame.style,{
                        width:'100%',
                        flex:'1',
                        minHeight:'0',
                        border:'0',
                        background:'#faf6f7'
                    });

                    header.append(title,close);
                    shell.append(header,frame);
                    dialog.append(shell);

                    close.addEventListener(
                        'click',()=>dialog.close()
                    );

                    dialog.addEventListener('close',()=>{
                        frame.src='about:blank';
                    });

                }

                const parent = document.fullscreenElement
                    || document.body;

                if(dialog.open) return;

                parent.append(dialog);

                dialog.querySelector('iframe').src=url.href;

                dialog.showModal();

            });

            localDraftSection.hidden = true;
            loadQrOrders();
        } else if (mode === 'draft') {
            qrRequest++;
            serverOrdersList.innerHTML = '';
            drawerTitle.textContent = 'قائمة المسودات';
            drawerSubtitle.textContent = 'مسودات الجهاز + الطلبات المسجلة بحالة Draft';
            serverOrdersTitle.textContent = 'مسودات الخادم الحديثة';
            renderLocalDraftCard();
            loadServerDrafts();
        } else {
            qrRequest++;
            serverOrdersList.innerHTML = recentOrdersMarkup;
            drawerTitle.textContent = 'البحث في الطلبات الحالية';
            drawerSubtitle.textContent = locationName;
            serverOrdersTitle.textContent = 'آخر الطلبات المسجلة';
            localDraftSection.hidden = true;
            refreshRecentOrders();
        }

        if (mode !== 'qr' && mode !== 'receipts') filterServerOrders();
        drawer.classList.add('is-open');
        drawer.setAttribute('aria-hidden', 'false');
        drawerBackdrop.hidden = false;
        document.body.style.overflow = 'hidden';

        window.setTimeout(() => drawerSearchInput.focus(), 80);
    }

    function closeDrawer() {

        if (drawerMode === 'qr') {
            ++qrRequest;
            qrFetchAbort?.abort();
            qrFetchAbort = null;
            qrLoading = false;
            clearTimeout(qrSearchTimer);
            qrSearchTimer = null;
        }

        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        drawerBackdrop.hidden = true;
        document.body.style.overflow = '';
    }

   let rbSubmitting = false;
   let rbCheckoutSucceeded = false;

    // TISH-CASHIER-POS-HISTORY-V3
    @if(\App\Support\TishCashierMode::applies(auth()->user()))
    (() => {
        const key = 'tishCashierPosHistoryV3';
        const currentUrl = window.location.href;
        let leaving = false;
        let refreshing = false;
        function stateWith(position) {
            const old = history.state;
            return {...(old && typeof old === 'object' ? old : {}), [key]: position};
        }
        function arm() {
            if (leaving || refreshing) return;
            try {
                if (history.state?.[key] === 'top') return;
                history.replaceState(stateWith('base'), '', currentUrl);
                history.pushState(stateWith('top'), '', currentUrl);
            } catch (_) {
                // Browser restrictions: server-side V1/V2 still protect all routes.
            }
        }
        arm();
        window.addEventListener('popstate', () => {
            if (leaving || refreshing) return;
            // Restore the POS entry immediately before refreshing.
            arm();
            // Never interrupt an in-flight sale or discard an unfinished cart.
            if (rbSubmitting || cart.size || rbCheckoutSucceeded) {
                if (!rbSubmitting && !rbCheckoutSucceeded) {
                    statusMessage('أنت داخل نقطة البيع. احتفظنا بالطلب الحالي دون تحديث الصفحة.');
                }
                return;
            }
            refreshing = true;
            window.location.reload();
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted && !leaving) {
                // Revalidate a restored POS page against the existing session.
                if (!rbSubmitting && !cart.size && !rbCheckoutSucceeded && !refreshing) {
                    refreshing = true;
                    window.location.reload();
                } else {
                    arm();
                }
            }
        });
        document.addEventListener('submit', event => {
            if (event.target?.matches('.tish-cashier-logout')) leaving = true;
        });
    })();
    @endif



    // TISH-POS-AUTOSAVE-V299
    const tishRecoveryOwner = window.crypto?.randomUUID?.() || String(Date.now())+'-'+Math.random();
    let tishRecoverySignature = '';
    let tishRecoveryWarning = false;
    var tishRecoveryReady = true;
    const tishRecoveryStatus = document.getElementById('tishRecoveryStatus');
    const tishRecoveryOpen = document.getElementById('tishRecoveryOpen');
    function tishRecoveryAttempt() {
        try {return JSON.parse(sessionStorage.getItem(posAttemptKey)||'null');} catch (_) {return null;}
    }
    function tishRecoveryLabel(text, warning=false) {
        if (!tishRecoveryStatus) return;
        tishRecoveryStatus.textContent=text;
        tishRecoveryStatus.classList.toggle('tish-recovery-warning',warning);
    }
    function tishArchiveRecovery(previous) {
        if (!previous?.items?.length) return;
        const rows=savedDrafts();
        // Preserve prior recovery before replacing it, never silently discard it.
        const id=window.crypto?.randomUUID?.();
        if (!id) throw new Error('Recovery storage unavailable');
        localStorage.setItem(savedDraftsKey,JSON.stringify([{...previous,local_id:id},...rows]));
    }
    function tishWriteRecovery(draft, adopt=false) {
        const previous=loadLocalDraft();
        const same=adopt && !draft.local_id;
        if(previous?.items?.length && previous.tish_auto_owner!==tishRecoveryOwner && !same) {
            tishArchiveRecovery(previous);
        }
        const attempt=tishRecoveryAttempt();
        const next={...draft,local_id:null,tish_auto_owner:tishRecoveryOwner,
            tish_uncertain_token: draft.tish_uncertain_token || attempt?.token || null};
        localStorage.setItem(draftKey,JSON.stringify(next));
        return next;
    }
    function tishAutoSave() {
        if (unifiedEditActive()) return false;

        if(!tishRecoveryReady || rbCheckoutSucceeded) return false;
        try {
            if(!cart.size) {
                const previous=loadLocalDraft();
                if(previous?.tish_auto_owner===tishRecoveryOwner && !previous.tish_uncertain_token && !tishRecoveryAttempt()) localStorage.removeItem(draftKey);
                tishRecoverySignature='';
                tishRecoveryLabel('');
                tishRecoveryOpen.hidden=!loadLocalDraft()?.items?.length;
                return false;
            }
            const draft=serializeDraft();
            const attempt=tishRecoveryAttempt();
            const signature=JSON.stringify([draft.items,draft.fields,attempt?.token||null]);
            const previous=loadLocalDraft();
            // Don't overwrite the original uncertain snapshot with edited cart data.
            if(previous?.tish_auto_owner===tishRecoveryOwner && previous.tish_uncertain_token
                && (!attempt || attempt.token!==previous.tish_uncertain_token || attempt.fingerprint!==checkoutFingerprint())) {
                tishRecoveryLabel('محاولة دفع تحتاج تحقق — نسخة الاسترداد محفوظة',true);
                return false;
            }
            if(signature!==tishRecoverySignature || previous?.tish_auto_owner!==tishRecoveryOwner) {
                tishWriteRecovery(draft);
                tishRecoverySignature=signature;
            }
            tishRecoveryWarning=false;
            tishRecoveryOpen.hidden=true;
            tishRecoveryLabel(attempt?.token?'محاولة الدفع محفوظة محليًا':'تم حفظ السلة تلقائيًا',!!attempt?.token);
            return true;
        } catch (_) {
            tishRecoveryLabel('الحفظ المحلي غير متاح',true);
            if(!tishRecoveryWarning) {
                tishRecoveryWarning=true;
                statusMessage('تعذر حفظ نسخة استرداد للسلة على هذا المتصفح. لا تغلق الصفحة قبل إتمام الطلب أو حفظ المسودة.','error');
            }
            return false;
        }
    }
    form.addEventListener('input',()=>queueMicrotask(tishAutoSave));
    form.addEventListener('change',()=>queueMicrotask(tishAutoSave));
    document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')tishAutoSave();});
    tishRecoveryOpen.addEventListener('click',()=>{
        if(cart.size || rbSubmitting || rbCheckoutSucceeded)return;
        const draft=loadLocalDraft();
        if(draft?.items?.length)openDraftPreview(draft,'local');
    });


   // Emergency recovery when a cashier closes/reloads the tab in a rush.
   // This uses the existing cashier- and branch-scoped draft key.
   window.addEventListener('pagehide', preserveUnfinishedCart);
   
document.getElementById('rbRefreshPageBtn')
    ?.addEventListener('click', () => {

        if (rbSubmitting) {
            window.tishPosNotice('يرجى انتظار انتهاء عملية الدفع أو حفظ الطلب.');
            return;
        }

        window.location.reload();
    });


window.addEventListener('beforeunload', event => {
       if (!cart.size || rbCheckoutSucceeded) return;
       preserveUnfinishedCart();
       event.preventDefault();
       event.returnValue = '';
   });

// The cashier may finish the next sale while a receipt is still printing.
function tishPrintInTurn(url) {
    if (!url || !document.getElementById('rbInlinePrint')) return openPosPrint(url);
    (openPosPrint.waiting ??= []).push(url);
    return true;
}

// An accepted QR order prints its two invoices and its kitchen ticket by itself.
window.addEventListener('tish:order-accepted', ({detail}) => {
    const urls = Array.isArray(detail?.urls) ? detail.urls : [];
    let started = true;
    for (const url of urls) {
        try { started = tishPrintInTurn(url) && started; } catch (_) { started = false; }
    }
    if (!started) statusMessage('تم اعتماد الطلب، لكن تعذرت الطباعة. أعد طباعته من الطلبات.', 'error');
});

// Everything a sale can change on this screen, as it was when the page opened.
const tishSaleFields = [...form.elements].filter(field => field.name && field.name !== '_token');
const tishFreshSale = tishSaleFields.map(field => ({field, value: field.value, checked: field.checked, disabled: field.disabled}));
const tishPageOpenedAt = Date.now();
const saleStatusUrlPattern = @json(route('restaurant.pos.sale-status', ['token' => '00000000-0000-4000-8000-000000000000'], false)).replace('00000000-0000-4000-8000-000000000000', '__TOKEN__');
let tishSalesInPlace = 0;

/**
 * Prepares the screen for the next customer without loading the page again.
 * Returns false when the page should be loaded as before: sales on a table
 * (the hall changes with them), an open order, and now and then for a fresh page.
 */
function tishNextSaleInPlace() {
    if (tableSelect.value || serviceType.value === 'dine_in' || unifiedEditActive()
        || window.tishSavedAccountActiveV51 || oldItems?.length || tishSalesInPlace >= 40
        || Date.now() - tishPageOpenedAt > 4 * 60 * 60 * 1000) return false;

    try {
        closeCheckout();
        cart.clear();
        rbCheckoutSucceeded = false;
        tishRestoreFreshSale();
        if (cart.size || posRequestTokenInput.value || sessionStorage.getItem(posAttemptKey)) return false;
    } catch (error) {
        console.warn('Next sale needs a fresh page:', error);
        return false;
    }

    tishSalesInPlace++;
    window.tishPulse?.soon();
    return true;
}

/** Customer, payment, discount and notes of the last order never reach the next one. */
function tishRestoreFreshSale() {
        tishFreshSale.forEach(({field, value, checked, disabled}) => {
            if (field.type === 'file') field.value = '';
            else if (['checkbox', 'radio'].includes(field.type)) field.checked = checked;
            else field.value = value;
            field.disabled = disabled;
        });
        tishClearCartUndo();
        clearCheckoutError();
        activeServerDraft = null;
        selectedLocalDraft = null;
        tishRecoverySignature = '';
        syncServiceType();
        syncPayment();
        renderCart();
        renderLocalDraftCard();
        tishRecoveryLabel('');
        tishRecoveryOpen.hidden = !loadLocalDraft()?.items?.length;
        // Choices painted from the fields follow the restored values.
        [paymentArrangement, paymentMethod, serviceType].forEach(field =>
            field.dispatchEvent(new Event('change', {bubbles: true})));
}

/**
 * The saved sale for this token, an answer without an order when the server
 * has none, or null when the server cannot be reached.
 */
async function tishFindSavedSale(token) {
    const label = document.querySelector('#rbPosSavingOverlay strong');
    const before = label?.textContent;
    if (label) label.textContent = 'انقطع الاتصال. نتحقق هل حُفظ الطلب...';
    let answer = null;
    try {
        for (const wait of [500, 2500, 4000, 5000]) {
            await new Promise(resolve => window.setTimeout(resolve, wait));
            const abort = new AbortController();
            const timeout = window.setTimeout(() => abort.abort(), 6000);
            try {
                const url = new URL(saleStatusUrlPattern.replace('__TOKEN__', encodeURIComponent(token)), window.location.origin);
                url.searchParams.set('location_id', locationId);
                const response = await fetch(url, {
                    headers: {Accept: 'application/json'}, credentials: 'same-origin', cache: 'no-store', signal: abort.signal,
                });
                const data = response.ok ? await response.json() : null;
                if (data?.ok) {
                    // A slow server may still be saving it: look twice before saying no.
                    if (data.order_id || answer) return data;
                    answer = data;
                }
            } catch (_) { /* Still offline: try again. */ } finally { window.clearTimeout(timeout); }
        }
        return answer;
    } finally {
        if (label) label.textContent = before;
    }
}

function validatePosCheckoutConfirmation(response, data) {
    // A 2xx status with a proxy/HTML/truncated response is ambiguous.
    // Never rotate the retry UUID or tell the cashier the sale succeeded
    // unless the API confirms the persisted order identity.
    if (response.ok && (
        !data || data.ok !== true
        || !Number.isSafeInteger(Number(data.order_id))
        || Number(data.order_id) <= 0
    )) {
        throw new Error('لم يصل تأكيد حفظ الطلب من السيرفر. افحص الطلبات ثم أعد المحاولة بنفس العملية.');
    }
}

// TISH-POS-DIRECT-PRINT-V30
function openPosPrint(url, onClose = () => {}) {

    if (!url || document.getElementById('rbInlinePrint')) {
        return false;
    }

    let target;

    try {

        target = new URL(url, window.location.href);

        if (target.origin !== window.location.origin) {
            return false;
        }

    } catch (_) {

        return false;
    }

    // An invoice also offers its picture; see invoice-share.
    window.tishOfferInvoicePicture?.(target.href);

    // Enable the existing automatic printing mechanism.
    target.searchParams.delete('preview');
    target.searchParams.set('tish_direct','1');

    // Keep a fully rendered document outside the visible screen.
    // Do not use display:none; Chromium needs its print layout.
    const frame = document.createElement('iframe');

    frame.id = 'rbInlinePrint';
    frame.name = 'tish-pos-print-frame';
    frame.title = 'POS printing';
    frame.tabIndex = -1;

    frame.setAttribute('aria-hidden','true');

    frame.style.cssText = [
        'position:fixed',
        'left:-10000px',
        'top:0',
        'width:1024px',
        'height:1000px',
        'border:0',
        'pointer-events:none'
    ].join(';');

    let completed = false;
    let notice = null;
    let timeout = null;

    function finish() {

        if (completed) return;

        completed = true;

        clearTimeout(timeout);

        window.removeEventListener('message', receive);

        if (notice) notice.remove();

        // Keep the document alive briefly after the dialog closes.
        setTimeout(() => {

            try {

                onClose();

            } finally {

                frame.id = '';
                // Keyboard shortcuts belong to the cashier screen again.
                if (document.activeElement === frame) window.focus();
                setTimeout(() => frame.remove(), 15000);

                const next = openPosPrint.waiting?.shift();
                if (next && !openPosPrint(next)) {
                    statusMessage('الطلب محفوظ، لكن تعذرت الطباعة. أعد طباعته من الطلبات دون تسجيل البيع مرة ثانية.', 'error');
                }
            }

        }, 1800);
    }

    function receive(event) {

        if (event.origin !== window.location.origin) return;

        if (event.source !== frame.contentWindow) return;

        if (event.data?.type !== 'tish-pos-print-finished') return;

        finish();
    }

    function showNotice() {

        if (completed || notice) return;

        notice = document.createElement('div');

        notice.style.cssText = [
            'position:fixed',
            'bottom:20px',
            'left:20px',
            'right:20px',
            'z-index:2147483647',
            'max-width:520px',
            'margin:auto',
            'background:#fff',
            'border:1px solid #861537',
            'border-radius:12px',
            'padding:16px',
            'box-shadow:0 8px 30px #0002',
            'direction:rtl'
        ].join(';');

        const text = document.createElement('p');

        text.textContent =
            'تم حفظ الطلب. إذا لم تظهر نافذة الطباعة، تحقق من الطابعة وأعد الطباعة من الطلبات دون تسجيل بيع جديد.';

        const button = document.createElement('button');

        button.type = 'button';
        button.textContent = 'متابعة إلى الكاشير';

        button.style.cssText =
            'background:#861537;color:white;padding:10px 18px;border:0;border-radius:8px';

        button.addEventListener('click', finish);

        notice.append(text,button);

        document.body.appendChild(notice);
    }

    window.addEventListener('message', receive);

    frame.addEventListener('error', showNotice);

    timeout = setTimeout(showNotice, 30000);

    try {

        frame.src = target.toString();

        document.body.appendChild(frame);

        return true;

    } catch (_) {

        clearTimeout(timeout);

        window.removeEventListener('message', receive);

        frame.remove();

        return false;
    }
}

async function submitOrder(action) {
        if (unifiedEditActive()) { unifiedEditBlockedAction(); return; }

    tishClearCartUndo();
    if (rbSubmitting || rbCheckoutSucceeded) {
        return;
    }

    if (!validateOrderBasics()) {
        return;
    }

    actionInput.value = action;

    if (action === 'kot_print') {
        const salesChannel = form.querySelector(
            '[name="sales_channel_id"]'
        );

        if (!salesChannel?.value) {
            openCheckout(action);
            return;
        }
    } else {
        if (!validatePaymentFields()) {
            openCheckout(action);
            return;
        }
    }

    syncHiddenItems();
    // A retry after an ambiguous server response MUST reach the original
    // idempotency token even if the last item sold out meanwhile.
    let hadMatchingCheckoutAttempt = false;
    try {
        const saved = JSON.parse(sessionStorage.getItem(posAttemptKey) || 'null');
        hadMatchingCheckoutAttempt = saved?.fingerprint === checkoutFingerprint();
    } catch (_) {}
    if (!hadMatchingCheckoutAttempt
        && ['percentage', 'fixed'].includes(discountType.value)
        && Number(discountValue.value || 0) > 0
        && Array.from(discountReason.value.trim()).length < 8) {
        const message = 'يجب توضيح سبب الخصم بثمانية أحرف على الأقل.';
        if (action !== 'kot_print') {
            openCheckout(action);
            showCheckoutError(message, 'discount_reason');
            discountReason.focus();
        }
        statusMessage(message, 'error');
        return;
    }
    try { checkoutRequestToken(); } catch (error) {
        statusMessage(String(error.message || error), 'error');
        return;
    }

    let saleNotFound = false;
    rbSubmitting = true;
    // Warn about a slow request; never send a second checkout automatically.
    const slowCheckoutNotice = window.setTimeout(() => {
        if (!rbSubmitting || rbCheckoutSucceeded) return;
        preserveUnfinishedCart();
        const overlay = document.getElementById('rbPosSavingOverlay');
        if (overlay && !document.getElementById('rbPosSlowNotice')) {
            const message = document.createElement('p');
            message.id = 'rbPosSlowNotice';
            message.setAttribute('role', 'status');
            message.style.cssText = 'color:#fff;font-size:12px;margin:12px 0 0;max-width:320px;line-height:1.7';
            message.textContent = 'استجابة السيرفر متأخرة. لا تغلق الشاشة ولا تضغط دفع مرة ثانية. الطلب قيد التحقق.';
            overlay.firstElementChild?.appendChild(message);
        }
    }, 12000);

    const buttons = [
        billPaymentBtn,
        billPrintBtn,
        kotPrintBtn,
        checkoutContinueBtn,
        newOrderBtn,
    ];

    buttons.forEach(button => {
        if (button) {
            button.disabled = true;
        }
    });

    let loader = document.getElementById(
        'rbPosSavingOverlay'
    );

    if (!loader) {
        loader = document.createElement('div');

        loader.id = 'rbPosSavingOverlay';

        loader.innerHTML = `
            <div style="
                background:#111827;
                color:#fff;
                padding:22px 28px;
                border-radius:14px;
                min-width:280px;
                text-align:center;
                box-shadow:0 20px 60px rgba(0,0,0,.30)
            ">
                <div style="
                    width:34px;
                    height:34px;
                    margin:0 auto 12px;
                    border:3px solid rgba(255,255,255,.25);
                    border-top-color:#fff;
                    border-radius:50%;
                    animation:rbSavingSpin .7s linear infinite
                "></div>

                <strong>
                    جاري تنفيذ الطلب...
                </strong>

                <div style="
                    margin-top:6px;
                    font-size:11px;
                    opacity:.7
                ">
                    يرجى عدم الضغط مرة أخرى
                </div>
            </div>
        `;

        loader.style.cssText = `
            position:fixed;
            inset:0;
            z-index:2147483645;
            display:grid;
            place-items:center;
            background:rgba(15,23,42,.30);
            backdrop-filter:blur(2px);
        `;

        const style = document.createElement('style');

        style.textContent = `
            @keyframes rbSavingSpin {
                to {
                    transform:rotate(360deg);
                }
            }
        `;

        document.head.appendChild(style);
        (rbRoot || document.body).appendChild(loader);
    }

    try {
        // Check active branch menu before committing. The server still
        // revalidates availability and stock atomically during checkout.
        if (!hadMatchingCheckoutAttempt) {
            try {
                await checkCartAvailability();
            } catch (error) {
                // No checkout POST was sent.
                try { sessionStorage.removeItem(posAttemptKey); } catch (_) {}
                
                const detail = error instanceof Error ? error.message : '';
                const message = /^(تعذر|هذه الأصناف|مكونات غير متوفرة|الإضافات التالية)/.test(detail)
                    ? detail
                    : 'تعذر فحص توفر المنتجات. لم يتم تسجيل البيع أو الدفع.';
                console.warn('POS preflight failed:', error);
                preserveUnfinishedCart();
                if (action !== 'kot_print') {
                    openCheckout(action);
                    showCheckoutError(message);
                }
                statusMessage(message, 'error');
                return;
            }
        }
        preserveUnfinishedCart(); // Save cart and attempt marker before the POST.
        let response;
        let data = null;

        try {
            response = await fetch(
                form.action,
                {
                    method: 'POST',

                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },

                    credentials: 'same-origin',

                    body: new FormData(form),
                }
            );

            try {
                data = await response.json();
            } catch (error) {
                data = null;
            }

            if (response.status >= 500 || response.status === 408
                || (response.ok && !(Number(data?.order_id) > 0))) {
                throw new Error('POS checkout HTTP ' + response.status);
            }
        } catch (error) {
            // The answer was lost, not necessarily the sale: ask for it by its token.
            const saved = await tishFindSavedSale(posRequestTokenInput.value);
            if (!saved?.order_id) {
                saleNotFound = saved !== null;
                throw error;
            }
            response = {ok: true, status: 200};
            data = saved;
        }
        validatePosCheckoutConfirmation(response, data);

        if (!response.ok) {

            const errorBag = data?.errors || {};
            const errors =
                Object.values(errorBag)
                    .flat()
                    .filter(Boolean);

            const message =
                errors.length
                    ? errors.join(' — ')
                    : (
                        data?.message
                        || 'تعذر تنفيذ الطلب.'
                    );

            const firstField =
                Object.keys(errorBag)[0]
                || null;

            /*
             * في الفاتورة/الدفع نعيد إظهار شاشة الدفع نفسها
             * ونضع الخطأ بداخلها حتى لا يضيع على المستخدم.
             */
            if (action !== 'kot_print') {
                openCheckout(action);
                showCheckoutError(
                    message,
                    firstField
                );
            }

            statusMessage(
                message,
                'error'
            );

            return;
        }

        rbCheckoutSucceeded = true;
        tishPlayUiSound('success');
        try { localStorage.removeItem(draftKey); } catch (_) {}
        try { sessionStorage.removeItem(posAttemptKey); } catch (_) {}
        const channelPaidSale = tishChannelCollects();
        resetSalesChannel();
        publishCustomerScreen({phase:'confirmed', orderNumber:String(data.order_number || data.order_id)});

        // Printing is a separate action from checkout: a blocked popup or
        // printer problem must NEVER misreport a committed sale as a failure.
        const printRequested = action === 'bill_print' || action === 'kot_print';
        // A sale the app was paid for needs the kitchen ticket alone; its invoice stays in the previous ones.
        const kitchenTicket = data?.kitchen_dispatched ? (data.thermal_kitchen_print_url || data.kitchen_print_url) : null;
        const printUrl = action === 'bill_print' && channelPaidSale && kitchenTicket
            ? kitchenTicket
            : action === 'bill_print'
            ? (data?.combined_print_url || data?.invoice_print_url)
            : (data?.kitchen_dispatched ? (data?.thermal_kitchen_print_url || data?.kitchen_print_url) : null);
        // TISH-KOT-KEEP-OPEN-V1
        // The sale is already committed. Never submit it again
        // merely because loading the saved order or printing fails.
        if (action === 'kot_print'
            && data.status === 'confirmed'
            && data.kitchen_dispatched
            && data.unified_edit_url) {

            let opened = false;

            try {
                rbSubmitting = false;

                await unifiedEditLoad(
                    data.unified_edit_url,
                    data.order_id
                );

                opened = unifiedEditActive()
                    && Number(unifiedEditState.snapshot.order_id)
                        === Number(data.order_id);

                if (opened) {
                    // This cart has already been committed.
                    // Exiting edit mode must not restore it as a new sale.
                    unifiedEditState.previousCart = new Map();
                    unifiedEditState.keepOpenAfterKitchen = true;
                    window.dispatchEvent(new CustomEvent('tish:account-refresh'));

                    rbCheckoutSucceeded = false;

                    statusMessage(
                        'تم إرسال الطلب للمطبخ. الطلب مفتوح.'
                    );
                }

            } catch (error) {
                console.warn(
                    'Committed kitchen order could not be opened:',
                    error
                );
            }

            let printStarted = false;

            try {
                if (printUrl) {
                    printStarted = openPosPrint(
                        printUrl,
                        () => {}
                    );
                }
            } catch (error) {
                console.warn('Kitchen print failed:', error);
            }

            if (!opened) {
                rbCheckoutSucceeded = true;

                statusMessage(
                    'تم حفظ الطلب وإرساله للمطبخ، لكن تعذر فتحه للتعديل. افتحه من الطلبات ولا تسجله مرة أخرى.',
                    'error'
                );

            } else if (!printStarted) {
                statusMessage(
                    'الطلب محفوظ ومفتوح. تعذر بدء الطباعة؛ أعد طباعة التذكرة من الطلبات.',
                    'error'
                );
            }

            void refreshRecentOrders();

            return;
        }

        const orderNumber = data.order_number || data.order_id;
        if (tishNextSaleInPlace()) {
            let printing = false;
            try { printing = printRequested && tishPrintInTurn(printUrl); } catch (printError) {
                console.warn('POS print initialization failed:', printError);
            }
            statusMessage(printRequested && !printing
                ? 'تم حفظ الطلب ' + orderNumber + '، لكن تعذرت الطباعة. أعد طباعته من الطلبات، ولا تعِد تسجيل البيع.'
                : 'تم حفظ الطلب ' + orderNumber + '. الشاشة جاهزة للطلب التالي.',
                printRequested && !printing ? 'error' : 'success');
            return;
        }

        const nextOrder = () => {
            const url = new URL(cashierPosUrl, window.location.origin);
            url.searchParams.set('order_created', data.order_number || data.order_id);
            window.location.assign(url.toString());
        };
        // TISH-POS-PRINT-SAFETY-V1
        let previewOpened = false;

        if (printRequested) {
            try {
                previewOpened = openPosPrint(printUrl, nextOrder);
            } catch (printError) {
                console.warn('POS print initialization failed:', printError);
            }
        }

        statusMessage(
            (data?.message || 'تم تنفيذ الطلب بنجاح.')
            + (printRequested && !previewOpened
                ? ' تم حفظ الطلب، لكن تعذرت معاينة الطباعة. افتح الطلب المسجل وأعد الطباعة، ولا تعِد تسجيل البيع.'
                : ''),
            'success'
        );

        if (!previewOpened) nextOrder();

    } catch (error) {

        console.error(
            'POS submit error:',
            error
        );

        // A dropped response may follow a successfully committed checkout.
        // Keep the original request UUID; save the current cart so the same
        // signed-in cashier can restore it after reloading the terminal.
        if (cart.size) {
            try {
                preserveUnfinishedCart();
                renderLocalDraftCard();
            } catch (_) { /* Storage may be blocked by the browser. */ }
        }
        if (saleNotFound) {
            // The same token is kept, so confirming again can never sell twice.
            statusMessage('انقطع الاتصال ولم يُسجَّل الطلب. السلة محفوظة: اضغط التأكيد مرة أخرى دون تغيير التفاصيل.', 'error');
            return;
        }
        statusMessage(
            'تعذر تأكيد اتصال السيرفر. احتفظنا بمسودة الطلب لهذا الكاشير إن سمح المتصفح. افحص الطلبات قبل إعادة المحاولة؛ إذا لم يُسجل البيع فأعد المحاولة بنفس التفاصيل دون تغييرها.'
        );

    } finally {
        window.clearTimeout(slowCheckoutNotice);
        rbSubmitting = rbCheckoutSucceeded;

        buttons.forEach(button => {
            if (button) {
                button.disabled = rbCheckoutSucceeded;
            }
        });

        document
            .getElementById(
                'rbPosSavingOverlay'
            )
            ?.remove();
    }
}

    // -----------------------------
    // Product listeners
    // -----------------------------
    productGrid.addEventListener('click', event => {
        if (event.target.closest('[data-retry-products]')) {
            loadCatalog();
            return;
        }
        if (event.target.closest('[data-reset-products]')) {
            productSearch.value = '';
            activeCategory = '__all__';
            activeBrand = '__all__';
            renderFilters();
            loadCatalog();
            productSearch.focus();
            return;
        }
        const card = event.target.closest('[data-product-id]');
        if (!card) return;
        if (window.tishRouteSavedProductV44?.(
            card.dataset.productId
        )) return;

        addProduct(card.dataset.productId);
    });

    productSearch.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = window.setTimeout(() => loadCatalog(), 250);
    });
    productSearch.addEventListener('keydown', async event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        clearTimeout(searchTimer);
        const scanned = normalizeSearch(productSearch.value);
        if (!scanned) return;
        let match = [...productCache.values()].find(product => [product.barcode, product.sku]
            .some(value => normalizeSearch(value) === scanned));
        if (!match) {
            const result = await loadCatalog();
            if (!result) return;
            match = products.find(product => [product.barcode, product.sku]
                .some(value => normalizeSearch(value) === scanned));
        }
        if (!match) return;
        if (window.tishRouteSavedProductV44?.(match.id)) {
            productSearch.value = '';
            return;
        }

        addProduct(match.id);
        productSearch.value = '';
        loadCatalog();
    });
    loadMoreButton.addEventListener('click', () => {
        if (!catalogLoading && hasMoreProducts) loadCatalog(nextCatalogPage, true);
    });

    categoryTabs.addEventListener('click', event => {
        const button = event.target.closest('[data-category]');
        if (!button) return;

        activeCategory = button.dataset.category;
        categorySelect.value = activeCategory;
        renderFilters();
        loadCatalog();
    });

    categorySelect.addEventListener('change', () => {
        activeCategory = categorySelect.value;
        renderFilters();
        loadCatalog();
    });

    brandSelect.addEventListener('change', () => {
        activeBrand = brandSelect.value;
        loadCatalog();
    });

    productOptionsBody.addEventListener('change', event => {
        if (event.target.name === 'rb_variant') {
            renderProductGroups();
        } else {
            const choice = event.target.closest('.rb-option-choice');
            if (event.target.matches('[data-modifier-id]')) {
                const quantity = choice.querySelector('select');
                if (quantity) quantity.disabled = !event.target.checked;
            }
            updateProductOptionsPrice();
        }
        document.getElementById('rbOptionsError')?.setAttribute('hidden', '');
    });
    productOptionsModal.querySelectorAll('[data-close-product-options]').forEach(button => {
        button.addEventListener('click', closeProductOptions);
    });
    addConfiguredProductButton.addEventListener('click', confirmProductOptions);

    // -----------------------------
    // Cart listeners
    // -----------------------------
    
    // TISH-POS-CART-UNDO-V297
    const tishUndoBar = document.getElementById('tishCartUndo');
    const tishUndoMessage = document.getElementById('tishCartUndoMessage');
    const tishUndoButton = document.getElementById('tishCartUndoButton');
    let tishUndoState = null;
    let tishUndoTimer = null;
    var tishUndoReady = true;
    function tishClearCartUndo() {
        if (!tishUndoReady) return;
        clearTimeout(tishUndoTimer);
        tishUndoTimer = null;
        tishUndoState = null;
        tishUndoBar.hidden = true;
        tishUndoMessage.textContent = '';
    }
    function tishUndoAllowed() {
        if (rbSubmitting || rbCheckoutSucceeded) return false;
        try { return !sessionStorage.getItem(posAttemptKey); } catch (_) { return false; }
    }
    function tishCaptureCartUndo(key, item, action) {
        if (unifiedEditActive()) return null;

        if (!['minus','remove'].includes(action) || !tishUndoAllowed()) return null;
        // Snapshot only the affected row, not payment or customer fields.
        return {
            key,
            index: [...cart.keys()].indexOf(key),
            row: {...item, modifiers: item.modifiers.map(m=>({...m}))},
            action,
        };
    }
    function tishCartUndoSignature() {
        return JSON.stringify([...cart.values()].map(row=>[row.key,row.quantity,row.price,row.kitchen_notes]));
    }
    function tishShowCartUndo(state) {
        if (unifiedEditActive()) return;

        if (!state || !tishUndoAllowed()) return;
        state.signature = tishCartUndoSignature();
        tishUndoState = state;
        tishUndoMessage.textContent = (state.action === 'remove' || !cart.has(state.key)
            ? 'تم حذف ' : 'تم تقليل كمية ') + state.row.name;
        tishUndoBar.hidden = false;
        tishUndoTimer = setTimeout(tishClearCartUndo,10000);
    }
    tishUndoButton.addEventListener('click',()=>{
        if (unifiedEditActive() || unifiedEditLoading) {
            tishClearCartUndo();
            return;
        }

        const state=tishUndoState;
        if (!state || !tishUndoAllowed() || state.signature!==tishCartUndoSignature()) {
            tishClearCartUndo();
            return;
        }
        const entries=[...cart.entries()].filter(([key])=>key!==state.key);
        entries.splice(Math.max(0,state.index),0,[state.key,state.row]);
        tishClearCartUndo();
        cart.clear();
        entries.forEach(([key,row])=>cart.set(key,row));
        renderCart();
        statusMessage('تم استرجاع الصنف والكمية السابقة.','success');
    });

    cartItems.addEventListener('click', event => {

        if (unifiedEditActive()) {
            if (unifiedEditState.busy
                || unifiedEditState.pendingPayload) return;

            const button = event.target.closest('[data-cart-action]');

            if (button) {
                const item = cart.get(button.dataset.id);

                if (item && item.unified_original) {
                    const action = button.dataset.cartAction;
                    const saved = Number(item.original_snapshot.quantity);
                    const quantity = Number(item.quantity);

                    // Lower a line the kitchen has not started, or undo that.
                    if (item.capabilities?.reduce_quantity
                        && !unifiedEditRestricted()
                        && window.tishPosLocalPermissions?.['cart.remove_items'] !== false
                        && ((action === 'minus' && quantity > 1)
                            || (action === 'plus' && quantity < saved))) {
                        item.quantity = action === 'minus'
                            ? quantity - 1
                            : Math.min(saved, quantity + 1);
                        renderCart();
                        return;
                    }

                    // One more of a saved line goes to the kitchen as an addition.
                    if (action === 'plus') {
                        const product = productCache.get(Number(item.id));
                        const extra = product && makeCartItem(product, item.variant_id, item.modifiers);
                        if (extra) addCartItem(extra);
                        else addProduct(item.id);
                        return;
                    }

                    if (button.dataset.cartAction === 'remove'
                        && item.capabilities?.cancel_queued
                        && !unifiedEditRestricted()
                        && window.tishPosLocalPermissions?.['cart.remove_items'] !== false) {

                        const remaining = [...cart.values()]
                            .filter(row => row.unified_original);

                        if (remaining.length <= 1) {
                            statusMessage(
                                'لا يمكن حذف آخر صنف أصلي من الطلب.',
                                'error'
                            );
                            return;
                        }

                        cart.delete(item.key);
                        renderCart();
                        return;
                    }

                    if (item.original_snapshot.kitchen_state === 'served'
                        && unifiedEditState.snapshot.return) {
                        void unifiedEditReturn(item);
                        return;
                    }

                    statusMessage(
                        item.original_snapshot.cancel_block_reason
                            || 'لا يمكن تعديل هذا الصنف مباشرة وفق حالته الحالية.',
                        'error'
                    );
                    return;
                }
            }

            const note = event.target.closest('[data-note-toggle]');

            if (note && cart.get(note.dataset.noteToggle)?.unified_original) {
                unifiedEditBlockedAction();
                return;
            }
        }

        const actionButton = event.target.closest('[data-cart-action]');

        if (
            actionButton &&
            ['minus', 'remove'].includes(
                actionButton.dataset.cartAction
            ) &&
            window.tishPosLocalPermissions?.['cart.remove_items'] === false
        ) {
            event.preventDefault();
            return;
        }

        if (actionButton) {
            const key = actionButton.dataset.id;
            const item = cart.get(key);
            if (!item) return;

            const tishUndoCandidate = tishCaptureCartUndo(key,item,actionButton.dataset.cartAction);
            if (actionButton.dataset.cartAction === 'plus') {
                item.quantity += 1;
            } else if (actionButton.dataset.cartAction === 'minus') {
                item.quantity -= 1;
                if (item.quantity <= 0) cart.delete(key);
            } else if (actionButton.dataset.cartAction === 'remove') {
                cart.delete(key);
            }

            renderCart();
            if (['plus','minus','remove'].includes(actionButton.dataset.cartAction)) tishPlayUiSound(actionButton.dataset.cartAction === 'plus' ? 'add' : 'remove');
            tishShowCartUndo(tishUndoCandidate);
            return;
        }

        const edited = cart.get(event.target.closest('[data-cart-edit]')?.dataset.cartEdit);
        if (edited) {
            openProductOptions(productCache.get(Number(edited.id)), edited.key);
            return;
        }

        const preset = event.target.closest('[data-note-preset]');
        if (preset) {
            const input = preset.closest('[data-note-wrap]').querySelector('[data-kitchen-note]');
            input.value = toggleNotePart(input.value, preset.dataset.notePreset);
            input.dispatchEvent(new Event('input', {bubbles: true}));
            return;
        }

        const noteButton = event.target.closest('[data-note-toggle]');
        if (noteButton) {
            const key = noteButton.dataset.noteToggle;
            const wrap = [...cartItems.querySelectorAll('[data-note-wrap]')]
                .find(node => node.dataset.noteWrap === key);
            if (!wrap) return;
            wrap.hidden = !wrap.hidden;
            if (!wrap.hidden) {
                wrap.querySelector('[data-kitchen-note]')?.focus();
            }
        }
    });

    cartItems.addEventListener('input', event => {

        if (unifiedEditActive()) {
            const input = event.target.closest('[data-kitchen-note]');

            if (input) {
                const item = cart.get(input.dataset.kitchenNote);

                if (item && (item.unified_original || unifiedEditState.busy
                    || unifiedEditState.pendingPayload)) {
                    input.value = item.kitchen_notes || '';
                    return;
                }
            }
        }

        const noteInput = event.target.closest('[data-kitchen-note]');
        if (!noteInput) return;

        const key = noteInput.dataset.kitchenNote;
        const item = cart.get(key);
        if (!item) return;

        tishClearCartUndo();
        item.kitchen_notes = noteInput.value.slice(0, 500);
        noteInput.closest('[data-note-wrap]').querySelectorAll('[data-note-preset]').forEach(button =>
            button.setAttribute('aria-pressed', String(noteParts(item.kitchen_notes).includes(button.dataset.notePreset))));
        syncHiddenItems();
        tishAutoSave();
    });

    // -----------------------------
    // Order / payment listeners
    // -----------------------------
    serviceType.addEventListener('change', syncServiceType);
    paymentArrangement.addEventListener('change', syncPayment);

    document.getElementById(
        'tishV2QuickHospitality'
    )?.addEventListener('click',()=>{

        if(!cart.size){
            statusMessage(
                'أضف أصناف الطلب أولاً.',
                'error'
            );
            return;
        }

        const checkoutButton=document.getElementById(
            'rbBillPaymentBtn'
        );

        if(!checkoutButton
            || checkoutButton.disabled
            || checkoutButton.hidden
            || getComputedStyle(checkoutButton).display==='none'){
            return;
        }

        const option=[...paymentArrangement.options].find(
            option=>option.value==='complimentary'
                && !option.disabled
                && !option.hidden
        );

        if(!option){
            statusMessage(
                'خيار الضيافة غير متاح لهذا المستخدم.',
                'error'
            );
            return;
        }

        checkoutButton.click();

        if(checkoutModal.hidden) return;

        paymentArrangement.value='complimentary';

        syncPayment();

        const reason=document.getElementById(
            'tishComplimentaryReason'
        );

        reason?.scrollIntoView({
            block:'nearest',
            behavior:'smooth'
        });

        reason?.focus();

    });


    transferSender.addEventListener('input', () => manualReceipt.checked = false);
    splitSenders.forEach((field, i) => field.addEventListener('input', () => splitConfirmations[i].checked = false));
    paymentMethod.addEventListener('change', () => {
        transferSender.value = '';
        manualReceipt.checked = false;
        syncPayment();
    });

    [discountType, discountValue].forEach(element => {
        element?.addEventListener('input', renderSummary);
        element?.addEventListener('change', renderSummary);
    });
    tishSalesChannel?.addEventListener('change', () => {
        changeSalesChannel();
        if (!tishChannelReference.hidden) tishChannelReference.focus();
    });
    document.getElementById('tishChannelCollected')?.addEventListener('change', syncSalesChannel);
    const tishChannelSale = document.getElementById('tishChannelSale');
    tishChannelSale.addEventListener('click', () => {
        if (rbSubmitting || !tishChannelCollects() || !validateOrderBasics()) return;
        paymentArrangement.value = 'pay_now';
        submitOrder('bill_print');
    });

    newOrderBtn.addEventListener('click', () => clearOrder(true));

    // TISH-DIRECT-TABLE-ORDER-V510576

    let tishDirectTableOpening = false;

    window.tishStartTableOrderV510576 = async function(tableId) {

        if (tishDirectTableOpening) {
            return false;
        }

        if (
            newOrderBtn.disabled
            || tableOrderBtn?.disabled
            || window.tishPosLocalPermissions?.['cart.clear'] === false
        ) {
            window.tishPosNotice('لا توجد صلاحية لفتح طلب جديد.');
            return false;
        }

        const id = String(tableId);

        const availableOption = () =>
            Array.from(tableSelect.options).find(
                option => option.value === id && !option.disabled
            );

        if (!availableOption()) {
            window.tishPosNotice('الطاولة غير متاحة. حدّث صفحة الكاشير.');
            return false;
        }

        if (tishRecoveryAttempt()) {
            window.tishPosNotice(
                'توجد محاولة دفع سابقة تحتاج مراجعة. تحقق منها قبل فتح طلب آخر.'
            );
            return false;
        }

        tishDirectTableOpening = true;

        try {

            // Reuse the original confirmation and cart protection.

            const cleared = await clearOrder(true);

            if (cleared !== true) {
                return false;
            }

            if (!availableOption()) {
                window.tishPosNotice('تغيرت حالة الطاولة. حدّث الصفحة.');
                return false;
            }

            // Reuse native dine-in selection.
            // Do not submit or create any order here.

            serviceType.value = 'dine_in';

            syncServiceType();

            tableSelect.value = id;

            tableSelect.dispatchEvent(
                new Event('change',{bubbles:true})
            );

            if (tableSelect.value !== id) {
                window.tishPosNotice('تعذر تحديد الطاولة المطلوبة.');
                return false;
            }

            const option = availableOption();

            const name =
                option.dataset.tishTableName
                || option.textContent.trim();

            statusMessage('طلب جديد — '+name);

            productSearch.focus({preventScroll:true});

            return true;

        } finally {
            tishDirectTableOpening = false;
        }
    };


    tableOrderBtn?.addEventListener('click', () => {
        serviceType.value = 'dine_in';
        syncServiceType();
        tableSelect.focus();
        statusMessage('اختر الطاولة لبدء طلب صالة.');
    });

    // TISH-POS-MINI-DETAILS-V294
    const tishMiniGrid = checkoutModal.querySelector('.rb-modal-grid');
    const tishMiniClose = checkoutModal.querySelector('.rb-modal-foot [data-close-checkout]');
    const tishMiniTitle = document.getElementById('rbCheckoutTitle');
    const tishMiniHint = document.getElementById('rbCheckoutHint');
    const tishMiniModes = {
        rbCustomerSelect: { title:'اختيار العميل', hint:'ابحث بالاسم أو رقم الجوال، أو اختر عميلًا نقديًا.', fields:[customerSelect], focus:()=>document.getElementById('tishPosCustomerQuery') || customerSelect },
        rbDiscountType: { title:'خصم الطلب', hint:'حدد الخصم وسببه. جميع صلاحيات الخصم الحالية تبقى مطبّقة.', fields:[discountType,discountValue,discountReason], focus:()=>discountType },
        notes: { title:'ملاحظات الطلب', hint:'تُحفظ الملاحظات مع الطلب الحالي عند إتمامه.', fields:[form.querySelector('[name="notes"]')], focus:()=>form.querySelector('[name="notes"]') }
    };
    function tishResetMiniDetails() {
        checkoutModal.removeAttribute('data-tish-mini');
        if (tishMiniClose) tishMiniClose.textContent = 'إلغاء';
        tishMiniGrid?.querySelectorAll('[data-tish-mini-field]').forEach(el=>el.removeAttribute('data-tish-mini-field'));
    }
    function tishOpenMiniDetails(id) {
        const mode = tishMiniModes[id];
        if (!mode || !tishMiniGrid || !tishMiniClose || rbSubmitting) return;
        if (mode.fields.some(field=>!field || !field.closest('.rb-field'))) return;
        tishResetMiniDetails();
        checkoutModal.classList.remove('rb-quick-cash');
        quickCashExpand.hidden = true;
        // Do not invoke openCheckout here: this is editing the cart, not initiating payment.
        for (const field of mode.fields) field.closest('.rb-field').setAttribute('data-tish-mini-field','');
        checkoutModal.setAttribute('data-tish-mini',id);
        tishMiniTitle.textContent = mode.title;
        tishMiniHint.textContent = mode.hint;
        tishMiniClose.textContent = 'تم';
        clearCheckoutError();
        syncDiscountReason();
        renderSummary();
        checkoutModal.hidden = false;
        checkoutModal.setAttribute('aria-hidden','false');
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(()=>{
            if (checkoutModal.getAttribute('data-tish-mini') === id) mode.focus()?.focus({preventScroll:true});
        });
    }
    // Even an accidental keyboard submission cannot charge from a mini editor.
    form.addEventListener('submit', event=>{
        if (!checkoutModal.hasAttribute('data-tish-mini')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    },true);
    checkoutContinueBtn.addEventListener('click',event=>{
        if (!checkoutModal.hasAttribute('data-tish-mini')) return;
        event.preventDefault();event.stopImmediatePropagation();
    },true);
    // The reason is asked for here, not later in the payment window.
    tishMiniClose?.addEventListener('click', event => {
        if (checkoutModal.getAttribute('data-tish-mini') !== 'rbDiscountType' || discountReasonGroup.hidden
            || Array.from(discountReason.value.trim()).length >= 8) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        showCheckoutError('اكتب سبب الخصم بثمانية أحرف على الأقل.', 'discount_reason');
        discountReason.focus();
    }, true);
    document.getElementById('tishCheckoutShortcuts')?.addEventListener('click', e => {
        const button = e.target.closest('[data-tish-checkout-focus]');
        if (!button) return;
        const field = button.dataset.tishCheckoutFocus;
        if (unifiedEditActive()) unifiedEditSaveThen(() => unifiedEditDetails(field));
        else tishOpenMiniDetails(field);
    });

    saveDraftBtn.addEventListener('click', saveLocalDraft);
    billPaymentBtn.addEventListener('click', () => unifiedEditSaveThen(() => openCheckout('bill_payment')));
    document.getElementById('rbMobileCartOpen').addEventListener('click', () => {
        document.querySelector('.rb-order-panel')?.scrollIntoView({behavior: 'smooth', block: 'start'});
    });
    // On a phone the account of the table opens below the products: go to it.
    document.getElementById('tishPosTableStripV1')?.addEventListener('click', event => {
        if (!event.target.closest('.tpts-table') || !window.matchMedia('(max-width:820px)').matches) return;
        let left = 15;
        const wait = setInterval(() => {
            const panel = document.querySelector('.rb-order-panel');
            const open = document.getElementById('tishSavedAccountV41')?.getClientRects().length || panel?.classList.contains('tish-editing');
            if (open) panel.scrollIntoView({behavior: 'smooth', block: 'start'});
            if (open || !--left) clearInterval(wait);
        }, 200);
    });
    document.getElementById('rbMobileCheckoutBtn').addEventListener('click', () => {
        if (!cart.size) return;
        openCheckout('bill_payment');
    });
    
    // TISH-POS-FAST-CASH-V293
    const tishCashAction = document.getElementById('tishFastCashAction');
    const tishCashBox = document.getElementById('tishCashCalculator');
    const tishCashInput = document.getElementById('tishCashTendered');
    const tishCashPresets = document.getElementById('tishCashPresets');
    const tishCashChange = document.getElementById('tishCashChange');
    const tishCashDue = document.getElementById('tishCashDue');
    const tishCashHint = document.getElementById('tishCashCalcHint');
    const tishCashLabel = document.getElementById('tishCashChangeLabel');
    let tishPresetSignature = '';
    var tishCashReady = true;
    function tishCashOption() {
        return [...paymentMethod.options].find(o => o.value && !o.disabled
            && o.dataset.type === 'cash' && o.dataset.verification !== '1' && o.dataset.reference !== '1');
    }
    function tishCashActive() {
        const selected = paymentMethod.selectedOptions[0];
        return paymentArrangement.value === 'pay_now' && !splitMode()
            && selected?.dataset.type === 'cash' && selected.dataset.verification !== '1'
            && selected.dataset.reference !== '1';
    }
    function tishCashRefresh() {
        if (!tishCashReady) return;
        const due = Math.round(Number(getTotals().total) * 100);
        const valid = Number.isSafeInteger(due) && due > 0;
        const enabled = !!tishCashOption() && [...paymentArrangement.options].some(o => o.value === 'pay_now' && !o.disabled);
        tishCashAction.hidden = !enabled;
        tishCashAction.disabled = !cart.size || !valid;
        document.getElementById('tishFastCashTotal').textContent = money(valid ? due / 100 : 0);
        const active = tishCashActive() && valid;
        tishCashBox.hidden = !active;
        if (!active) { tishCashInput.value = ''; return; }
        tishCashDue.textContent = money(due / 100);
        const hasTender = tishCashInput.value !== '' || tishCashInput.validity.badInput;
        const received = Math.round(Number(tishCashInput.value) * 100);
        const insufficient = hasTender && (tishCashInput.validity.badInput || !Number.isSafeInteger(received) || received < due);
        tishCashLabel.textContent = insufficient ? 'المبلغ الناقص' : 'الباقي للزبون';
        tishCashChange.textContent = money(hasTender && Number.isSafeInteger(received) ? Math.abs(received - due) / 100 : 0);
        tishCashBox.classList.toggle('tish-cash-insufficient', insufficient);
        tishCashHint.textContent = insufficient ? 'المبلغ المستلم أقل من المستحق.' : 'المبلغ المستلم للحساب فقط؛ تسجّل الفاتورة صافي المستحق.';
        if (String(due) !== tishPresetSignature) {
            tishPresetSignature = String(due);
            tishCashPresets.replaceChildren();
            const amounts = [due, ...[20,50,100,200].map(n=>Math.ceil(due/(n*100))*n*100)];
            for (const cents of [...new Set(amounts)].slice(0,4)) {
                const b = document.createElement('button');
                b.type = 'button';
                b.textContent = cents === due ? 'المبلغ بالضبط' : money(cents/100);
                b.addEventListener('click', () => {tishCashInput.value=String(cents/100);tishCashRefresh();});
                tishCashPresets.appendChild(b);
            }
        }
    }
    tishCashInput.addEventListener('input', tishCashRefresh);
    tishCashInput.addEventListener('keydown', e => {if(e.key==='Enter'){e.preventDefault();e.stopPropagation();}});
    tishCashAction.addEventListener('click', () => {
        if (rbSubmitting || !validateOrderBasics()) return;
        if (!tishCashOption()) return;
        openCheckout('bill_print');
        if (checkoutModal.hidden) return;
        const cash = tishCashOption();
        if (!cash) return;
        quickCashBtn.click();
        // Ensure the explicit shortcut uses the normal cash method, not an alternate requiring review.
        paymentMethod.value = cash.value;
        syncPayment();
        tishCashRefresh();
        if (!tishCashBox.hidden) tishCashInput.focus();
    });
    // Guard the ordinary explicit confirmation, never automatically post money.
    checkoutContinueBtn.addEventListener('click', event => {
        if (!tishCashActive() || tishCashBox.hidden || (tishCashInput.value === '' && !tishCashInput.validity.badInput)) return;
        const received = Math.round(Number(tishCashInput.value)*100);
        const due = Math.round(Number(getTotals().total)*100);
        if (tishCashInput.validity.badInput || !Number.isSafeInteger(received) || received < due) {
            event.preventDefault();event.stopImmediatePropagation();
            tishCashRefresh();tishCashInput.focus();
        }
    }, true);

    quickCashBtn.addEventListener('click', () => {
        const payNow = [...paymentArrangement.options].find(option => option.value === 'pay_now' && !option.disabled);
        const cash = [...paymentMethod.options].find(option => option.value && option.dataset.type === 'cash' && !option.disabled);
        if (!payNow || !cash) {
            showCheckoutError('الدفع النقدي الفوري غير مفعّل في إعدادات هذا الفرع.', 'payment_method_id');
            return;
        }
        // Prefill valid branch configuration only. Never submit or record money
        // without the cashier explicitly confirming the ordinary checkout.
        paymentArrangement.value = 'pay_now';
        splitTenderToggle.checked = false;
        paymentMethod.value = cash.value;
        syncPayment();
        const discountAlreadyEntered = discountType.value !== 'none' && Number(discountValue.value || 0) > 0;
        const notesAlreadyEntered = Boolean(form.querySelector('[name="notes"]')?.value?.trim());
        const canCompact = !discountAlreadyEntered && !notesAlreadyEntered;
        checkoutModal.classList.toggle('rb-quick-cash', canCompact);
        quickCashExpand.hidden = !canCompact;
        checkoutContinueBtn.focus();
    });
    
    // TISH-POS-PAYMENT-SHORTCUTS-V295
    // TISH-POS-CASH-ONLY-V2951
    const tishPayStrip = document.createElement('div');
    tishPayStrip.id = 'tishPaymentShortcuts';
    tishPayStrip.setAttribute('role','group');
    tishPayStrip.setAttribute('aria-label','التحصيل النقدي السريع');
    tishCashAction.before(tishPayStrip);
    tishPayStrip.appendChild(tishCashAction);
    const tishQuickMethods = [...document.querySelectorAll('[data-quick-method]')];
    tishQuickMethods.forEach(button => {
        tishPayStrip.appendChild(button);
        // Opens the ordinary payment window with the method chosen. Money is
        // recorded only after the cashier confirms that it arrived.
        button.addEventListener('click', () => {
            if (rbSubmitting || !validateOrderBasics()) return;
            openCheckout('bill_print');
            if (checkoutModal.hidden) return;
            paymentArrangement.value = 'pay_now';
            splitTenderToggle.checked = false;
            paymentMethod.value = button.dataset.quickMethod;
            syncPayment();
            tishCheckoutDetails(false);
            (manualReceiptGroup.hidden ? checkoutContinueBtn : manualReceipt).focus();
        });
    });
    const cancelCartBtn = document.getElementById('rbCancelCartBtn');
    cancelCartBtn.addEventListener('click', async () => {
        if (rbSubmitting || !cart.size || !await clearOrder(true)) return;
        tishRestoreFreshSale();
        statusMessage('تم إلغاء السلة. الشاشة جاهزة لطلب جديد.');
    });
    function tishRefreshPaymentShortcuts() {
        tishPayStrip.hidden = tishCashAction.hidden && !tishQuickMethods.length;
        tishCashAction.disabled = tishCashAction.disabled || rbSubmitting;
        const sellable = cart.size > 0 && Number(getTotals().total) > 0 && !unifiedEditActive();
        tishQuickMethods.forEach(button => { button.disabled = !sellable || rbSubmitting; });
        tishChannelSale.disabled = !sellable || rbSubmitting;
        cancelCartBtn.disabled = !cart.size || rbSubmitting || unifiedEditActive();
    }
    tishRefreshPaymentShortcuts();

    quickCashExpand.addEventListener('click', () => {
        checkoutModal.classList.remove('rb-quick-cash');
        quickCashExpand.hidden = true;
    });
    billPrintBtn.addEventListener('click', () => unifiedEditSaveThen(() => {
        if (tishUnifiedPrintV19('invoice')) return;
        openCheckout('bill_print');
    }));
    kotPrintBtn.addEventListener('click', () => unifiedEditSaveThen(() => {
        if (tishUnifiedPrintV19('kitchen')) return;
        submitOrder('kot_print');
    }));

    checkoutContinueBtn.addEventListener(
        'click',
        async () => {
            if (rbSubmitting) {
                return;
            }

            // Only the explicit mixed checkout button confirms the displayed transfer.
            const fast = splitMode() && !mixedBox.hidden && !tishChannelCollects();
            if (fast) {
                const displayed = splitAmounts[1].value;
                renderSplitTender();
                if (displayed !== splitAmounts[1].value) return;
                splitConfirmations[1].checked = true;
            }
            try {
                if (
                    !validateOrderBasics()
                    || !validatePaymentFields()
                ) {
                    return;
                }

                /*
                 * لا نغلق Modal قبل رد السيرفر.
                 * إذا رجع 422 سيشاهد المستخدم الخطأ داخل نفس نافذة الدفع.
                 */
                await submitOrder(
                    pendingAction === 'bill_payment'
                        && ['pay_now','complimentary'].includes(paymentArrangement.value)
                        ? 'bill_print'
                        : pendingAction
                );
            } finally {
                if (fast) splitConfirmations[1].checked = false;
            }
        }
    );

    checkoutModal.querySelectorAll('[data-close-checkout]').forEach(element => {
        element.addEventListener('click', closeCheckout);
    });

    // -----------------------------
    // Drawer / existing orders
    // -----------------------------
    async function openQueuedCancel(orderId) {
        queuedCancelOrderId = orderId;
        queuedCancelPending = false;
        queuedCancelReason.value = '';
        queuedCancelConfirm.textContent = 'إلغاء العنصر';
        queuedCancelConfirm.disabled = true;
        queuedCancelError.hidden = false;
        queuedCancelError.textContent = 'جار تحميل حالة المطبخ...';
        queuedCancelSelect.replaceChildren();
        closeDrawer();
        queuedCancelModal.hidden = false;
        queuedCancelModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        try {
            const url = new URL(queuedLinesUrlPattern.replace('__ORDER__', String(orderId)), window.location.origin);
            const response = await fetch(url, {headers:{Accept:'application/json'},credentials:'same-origin'});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'تعذر التحقق من الطلب.');
            if (queuedCancelOrderId !== orderId) return;
            document.getElementById('rbQueuedCancelTitle').textContent = 'إلغاء عنصر — ' + data.number;
            (data.items || []).forEach(item => {
                const option = document.createElement('option');
                option.value = String(item.id);
                option.disabled = !item.eligible;
                option.textContent = item.name + ' × ' + item.quantity + ' — ' + item.status;
                queuedCancelSelect.appendChild(option);
            });
            const available = [...queuedCancelSelect.options].find(option => !option.disabled);
            if (available) {
                queuedCancelSelect.value = available.value;
                queuedCancelConfirm.disabled = false;
                queuedCancelError.hidden = true;
            } else {
                queuedCancelError.textContent = 'لا توجد عناصر يمكن إلغاؤها قبل التحضير، أو أن الطلب مرتبط بدفعة. راجع المدير والمطبخ.';
            }
        } catch (error) {
            if (queuedCancelOrderId === orderId) queuedCancelError.textContent = error.message || 'تعذر تحميل حالة المطبخ.';
        }
    }
    // TISH-INLINE-CANCEL-V43
    window.tishOpenQueuedCancelV43 = function(orderId) {
        if (!queuedCancelModal.hidden || rbSubmitting) return;

        const id = Number(orderId);

        if (!Number.isSafeInteger(id) || id <= 0) return;

        return openQueuedCancel(id);
    };

    function closeQueuedCancel() {
        queuedCancelOrderId = null;
        queuedCancelPending = false;
        queuedCancelModal.hidden = true;
        queuedCancelModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }
    queuedCancelModal.querySelectorAll('[data-close-queued-cancel]').forEach(button =>
        button.addEventListener('click', closeQueuedCancel));
    queuedCancelSelect.addEventListener('change', () => {
        queuedCancelPending = false;
        queuedCancelConfirm.textContent = 'إلغاء العنصر';
    });
    queuedCancelReason.addEventListener('input', () => {
        queuedCancelPending = false;
        queuedCancelConfirm.textContent = 'إلغاء العنصر';
    });
    queuedCancelConfirm.addEventListener('click', async () => {
        if (!queuedCancelOrderId || queuedCancelConfirm.disabled || !queuedCancelSelect.value) return;
        const reason = queuedCancelReason.value.trim();
        if (reason.length < 8) {
            queuedCancelError.textContent = 'اكتب سبب الإلغاء بثمانية أحرف على الأقل.';
            queuedCancelError.hidden = false;
            return;
        }
        if (!queuedCancelPending) {
            queuedCancelPending = true;
            queuedCancelConfirm.textContent = 'تأكيد إلغاء العنصر';
            queuedCancelError.textContent = 'تأكيد نهائي: ستُحدّث الفاتورة والمطبخ والمخزون. اضغط الزر مرة ثانية.';
            queuedCancelError.hidden = false;
            return;
        }
        queuedCancelConfirm.disabled = true;
        try {
            const response = await fetch(queuedCancelUrlPattern.replace('__ORDER__', String(queuedCancelOrderId)), {
                method:'POST',
                headers:{Accept:'application/json','Content-Type':'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
                credentials:'same-origin',
                body:JSON.stringify({order_item_id:Number(queuedCancelSelect.value),cancellation_reason:reason}),
            });
            const data = await response.json();
            if (!response.ok || !data.ok)
                throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر إلغاء العنصر.');
            closeQueuedCancel();
            statusMessage('تم إلغاء العنصر وتحديث الطلب والمطبخ والمحاسبة.', 'success');
            window.location.assign(cashierPosUrl);
        } catch (error) {
            queuedCancelError.textContent = error.message || 'تعذر تأكيد الإلغاء؛ تحقق من حالة الطلب.';
            queuedCancelError.hidden = false;
            queuedCancelConfirm.disabled = false;
            queuedCancelPending = false;
            queuedCancelConfirm.textContent = 'إلغاء العنصر';
        }
    });
    qrOrdersBtn.addEventListener('click', () => openDrawer('qr'));
    draftListBtn.addEventListener('click', () => openDrawer('draft'));
    document.getElementById('rbV6OrdersBtn')?.addEventListener('click', () => openDrawer('all'));
    receiptsBtn.addEventListener('click', () => openDrawer('receipts'));
    document.getElementById('rbPaidReceiptsBtn').addEventListener('click', () => openDrawer('receipts', '', true));
    let menuControlItems = [], menuControlShow = 'all';

    function menuSwitch(item, field, label) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rb-availability-switch';
        button.setAttribute('role', 'switch');
        button.setAttribute('aria-checked', String(item[field]));
        button.setAttribute('aria-label', `${label}: ${item.name}`);
        button.innerHTML = `<i aria-hidden="true"></i><span>${label}</span>`;
        button.disabled = field === 'in_menu' && !item.can_hide;
        button.addEventListener('click', () => changeMenuItem(item, field, button));
        return button;
    }

    function paintMenuControl() {
        const plain = text => String(text).toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');
        const term = plain(menuAvailabilitySearch.value.trim());
        const counts = {all: menuControlItems.length, stopped: 0, hidden: 0};
        menuControlItems.forEach(item => { counts.stopped += !item.available; counts.hidden += !item.in_menu; });
        document.querySelectorAll('#rbMenuAvailabilityFilters button').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.show === menuControlShow));
            button.dataset.count = counts[button.dataset.show];
        });
        const groups = new Map();
        menuControlItems.filter(item => (menuControlShow === 'all' || (menuControlShow === 'stopped' ? !item.available : !item.in_menu))
            && plain(item.name + ' ' + item.category).includes(term))
            .forEach(item => groups.set(item.category, [...(groups.get(item.category) || []), item]));
        menuAvailabilityResults.replaceChildren();
        groups.forEach((items, category) => {
            const title = document.createElement('h3');
            title.textContent = category;
            menuAvailabilityResults.append(title);
            items.forEach(item => {
                const row = document.createElement('div');
                row.className = 'rb-availability-entry';
                const name = document.createElement('span');
                name.className = 'rb-availability-name';
                name.textContent = item.name;
                row.append(name, menuSwitch(item, 'available', 'للبيع'), menuSwitch(item, 'in_menu', 'في المنيو'));
                menuAvailabilityResults.append(row);
            });
        });
        if (!groups.size) menuAvailabilityResults.textContent = 'لا توجد أصناف هنا.';
    }

    async function loadMenuControl() {
        const current = ++availabilityRequest;
        if (!menuControlItems.length) menuAvailabilityResults.textContent = 'جار تحميل الأصناف...';
        const url = new URL(managerAvailabilityUrl, window.location.origin);
        url.searchParams.set('location_id', String(locationId));
        try {
            const response = await fetch(url, {headers:{Accept:'application/json'},credentials:'same-origin'});
            if (!response.ok) throw new Error('تعذر تحميل الأصناف.');
            const data = await response.json();
            if (current !== availabilityRequest || menuAvailabilityModal.hidden) return;
            menuControlItems = data.products || [];
            paintMenuControl();
        } catch (error) {
            if (current === availabilityRequest) menuAvailabilityResults.textContent = error.message || 'تعذر تحميل الأصناف.';
        }
    }

    async function changeMenuItem(item, field, button) {
        if (availabilityBusy) return;
        availabilityBusy = true;
        button.setAttribute('aria-busy', 'true');
        menuAvailabilityError.hidden = true;
        const next = !item[field];
        try {
            const updated = await fetch(managerAvailabilitySetUrl, {
                method:'POST',
                headers:{Accept:'application/json','Content-Type':'application/json',
                    'X-CSRF-TOKEN':form.querySelector('[name="_token"]').value},
                credentials:'same-origin',
                body:JSON.stringify({location_id:locationId,product_id:item.id,
                    [field === 'available' ? 'is_available' : 'show_in_menu']:next}),
            });
            const result = await updated.json();
            if (!updated.ok || !result.ok) throw new Error(
                Object.values(result.errors || {}).flat()[0] || result.message || 'تعذر تحديث الصنف.');
            item[field] = next;
            // The row stays under the finger; the lists are sorted again on the next filter or opening.
            button.setAttribute('aria-checked', String(next));
            const chip = document.querySelector(`#rbMenuAvailabilityFilters [data-show="${field === 'available' ? 'stopped' : 'hidden'}"]`);
            chip.dataset.count = menuControlItems.filter(other => !other[field]).length;
            if (field === 'available') {
                try {sessionStorage.removeItem(catalogStorageKey);} catch (_) {}
                completeCatalog = false;
                allProducts = [];
                loadCatalog(1, false, true);
            }
            statusMessage(`${item.name}: ${result.message}`, 'success');
        } catch (error) {
            menuAvailabilityError.textContent = error.message || 'تعذر تحديث الصنف.';
            menuAvailabilityError.hidden = false;
        } finally {
            availabilityBusy = false;
            button.removeAttribute('aria-busy');
        }
    }
    document.getElementById('rbMenuAvailabilityFilters')?.addEventListener('click', event => {
        const button = event.target.closest('[data-show]');
        if (!button) return;
        menuControlShow = button.dataset.show;
        paintMenuControl();
    });
    manageAvailabilityBtn?.addEventListener('click', () => {
        if (!menuAvailabilityModal) return;
        menuControlShow = 'all';
        menuAvailabilitySearch.value = '';
        menuAvailabilityError.hidden = true;
        menuAvailabilityModal.hidden = false;
        menuAvailabilityModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        void loadMenuControl();
        menuAvailabilitySearch.focus();
    });
    menuAvailabilityModal?.querySelectorAll('[data-close-menu-availability]').forEach(button =>
        button.addEventListener('click', () => {
            menuAvailabilityModal.hidden = true;
            menuAvailabilityModal.setAttribute('aria-hidden', 'true');
            availabilityRequest++;
            document.body.style.overflow = '';
        }));
    menuAvailabilitySearch?.addEventListener('input', paintMenuControl);

    existingOrderSearch.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        openDrawer('all', existingOrderSearch.value);
    });

    existingOrderSearch.addEventListener('focus', () => {
        if (!existingOrderSearch.value) return;
    });

    drawerSearchInput.addEventListener('input', () => {
        if (drawerMode === 'receipts') {
            clearTimeout(receiptSearchTimer);
            receiptSearchTimer = setTimeout(() => loadReceiptSearch(), 250);
        } else if (drawerMode === 'draft') {
            clearTimeout(draftSearchTimer);
            draftSearchTimer = setTimeout(() => loadServerDrafts(), 250);
        } else if (drawerMode === 'qr') {
            clearTimeout(qrSearchTimer);
            qrFetchAbort?.abort();

            qrSearchTimer = setTimeout(() => {
                qrSearchTimer = null;

                if (
                    drawerMode === 'qr' &&
                    drawer.classList.contains('is-open')
                ) loadQrOrders();

            }, 250);
        } else filterServerOrders();
    });
    serverOrdersList.addEventListener('click', async event => {
        const button = event.target.closest('[data-pos-status]');
        if (!button || button.disabled) return;
        const actions = button.closest('[data-status-actions]');
        const feedback = actions.querySelector('[data-status-feedback]');
        const card = button.closest('.rb-server-order-wrapper')?.querySelector('[data-server-order]');
        const payload = {action: button.dataset.posStatus};
        const legacy = button.closest('[data-legacy-payment]');
        if (legacy) {
            payload.payment_id = Number(button.dataset.paymentId);
            if (payload.action === 'approve_legacy') {
                if (!legacy.querySelector('[data-receipt-confirm]').checked) {
                    feedback.textContent = 'أكد وصول المبلغ فعليًا أولًا.';
                    return;
                }
                payload.received = true;
            } else {
                payload.reason = legacy.querySelector('[data-reject-reason]').value.trim();
                if (payload.reason.length < 8) {
                    feedback.textContent = 'اكتب سبب الرفض (8 أحرف على الأقل).';
                    return;
                }
            }
        }
        if (posStatusPending || actions.dataset.busy === '1') return;
        posStatusPending = true;
        ++recentRefreshSequence;
        let updated = false;
        actions.dataset.busy = '1';
        button.disabled = true;
        feedback.textContent = 'جار تحديث الحالة...';
        try {
            const response = await fetch(button.dataset.statusUrl, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!response.ok || data.ok !== true) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر تحديث الطلب.');
            card.dataset.status = data.status;
            card.querySelector('.rb-server-order-top span').textContent = data.status_label;
            button.remove();
            feedback.textContent = 'تم تحديث الحالة بنجاح.';
            window.dispatchEvent(new CustomEvent('tish:order-accepted', {detail: {urls: data.print_urls}}));
            if (data.status === 'completed') {
                const wrapper = card.closest('.rb-server-order-wrapper');
                wrapper.querySelector('[data-queued-cancel-order]')?.remove();
                wrapper.querySelector('[data-transfer-order]')?.remove();
            }
            if (drawerMode === 'all') recentOrdersMarkup = serverOrdersList.innerHTML;
            updated = true;
        } catch (error) {
            feedback.textContent = error.message || 'تعذر تحديث الطلب. تحقق من الاتصال.';
            button.disabled = false;
        } finally {
            delete actions.dataset.busy;
            posStatusPending = false;
            document.getElementById('rbRefreshRecentOrders').disabled = false;
            if (updated && drawerMode === 'all') void refreshRecentOrders();
        }
    });



    // TISH-KITCHEN-DIRECT-V37.5

    let kitchenPrintBusy = false;

    document.addEventListener('click', function(event) {

        const link=event.target.closest(
            'a[data-pos-print], a.rb-reprint-link'
        );

        if (!link) return;

        let url;

        try {
            url=new URL(link.href,location.href);
        } catch (_) {
            return;
        }

        if (url.origin!==location.origin) return;

        if (!/^\/restaurant\/pos\/orders\/\d+\/kitchen-print\/?$/.test(
            url.pathname
        )) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        if (kitchenPrintBusy) {
            statusMessage(
                'توجد تذكرة قيد الطباعة حالياً.',
                'error'
            );
            return;
        }

        kitchenPrintBusy=true;

        url.searchParams.set('format','thermal');

        // Suppress automatic printing inside the template.
        // This handler invokes print exactly once.
        url.searchParams.set('preview','1');
        url.searchParams.delete('tish_direct');

        const frame=document.createElement('iframe');

        frame.id='tishKitchenDirectFrame';
        frame.title='Kitchen receipt printing';

        frame.style.cssText=
            'position:fixed;left:-10000px;top:0;'+
            'width:80mm;height:100vh;'+
            'border:0;pointer-events:none;';

        let finished=false;
        let started=false;
        let loadTimeout;

        function finish(message=null) {

            if (finished) return;

            finished=true;
            kitchenPrintBusy=false;

            clearTimeout(loadTimeout);

            frame.remove();

            if (message) {
                statusMessage(message,'error');
            }

        }

        frame.addEventListener('load',async()=>{

            if (started || finished) return;

            try {

                const doc=frame.contentDocument;
                const win=frame.contentWindow;

                if (!doc || !win) {
                    throw Error('Print frame unavailable');
                }

                if (win.location.href==='about:blank') {
                    return;
                }

                if (!doc.querySelector(
                    '[data-document="kitchen"]'
                )) {
                    throw Error('Kitchen document unavailable');
                }

                if (doc.querySelector(
                    '[data-document="invoice"]'
                )) {
                    throw Error('Unexpected customer invoice');
                }

                started=true;

                clearTimeout(loadTimeout);

                // Wait for fonts and the original receipt logo.

                await Promise.race([

                    Promise.all([

                        doc.fonts?.ready || Promise.resolve(),

                        ...Array.from(doc.images).map(
                            img=>img.decode?.().catch(()=>{}) ||
                                Promise.resolve()
                        )

                    ]),

                    new Promise(
                        resolve=>setTimeout(resolve,2500)
                    )

                ]);

                if (finished) return;

                doc.body.dataset.mode='kitchen';

                win.addEventListener(
                    'afterprint',
                    ()=>setTimeout(()=>finish(),500),
                    {once:true}
                );

                win.focus();

                // Open native printer dialog directly.
                win.print();

            } catch(error) {

                console.error(
                    'TISH kitchen direct print:',
                    error
                );

                finish(
                    'تعذر فتح تذكرة المطبخ للطباعة. حدّث الصفحة وأعد المحاولة.'
                );

            }

        });

        frame.addEventListener('error',()=>{

            finish('تعذر تحميل تذكرة المطبخ.');

        });

        loadTimeout=setTimeout(()=>{

            if (!started) {
                finish('تعذر تحميل مستند الطباعة.');
            }

        },20000);

        frame.src=url.href;

        document.body.appendChild(frame);

    },true);

    serverOrdersList.addEventListener('click', event => {
        const link = event.target.closest('a[data-pos-print], a.rb-reprint-link');
        if (!link) return;
        event.preventDefault();
        
        // TISH-POS-REPRINT-FALLBACK-V37.1

        if (!openPosPrint(link.href)) {

            if (document.getElementById('rbInlinePrint')) {

                statusMessage(
                    'توجد عملية طباعة مفتوحة. أغلق نافذة الطابعة أولاً.',
                    'error'
                );

                return;
            }

            try {

                const fallback = new URL(
                    link.href,
                    window.location.href
                );

                if (fallback.origin !== location.origin) {
                    throw new Error('Invalid print URL');
                }

                // Open a manual preview, not a duplicate print.

                fallback.searchParams.delete('tish_direct');
                fallback.searchParams.set('preview','1');

                const tab=window.open('about:blank','_blank');

                if (tab) {

                    tab.opener=null;
                    tab.location.href=fallback.href;

                    return;
                }

                statusMessage(
                    'المتصفح منع فتح نافذة الطباعة. اسمح بالنوافذ المنبثقة ثم أعد المحاولة.',
                    'error'
                );

            } catch (error) {

                console.error(
                    'TISH invoice reprint fallback',
                    error
                );

                statusMessage(
                    'تعذر فتح الفاتورة للطباعة.',
                    'error'
                );
            }
        }

    });

    serverOrdersList.addEventListener('click', event => {
        const queued = event.target.closest('[data-queued-cancel-order]');
        if (queued) {
            openQueuedCancel(Number(queued.dataset.queuedCancelOrder));
            return;
        }
        const more = event.target.closest('[data-qr-more]');
        if (more) loadQrOrders(Number(more.dataset.qrMore));
        const draftMore = event.target.closest('[data-draft-more]');
        if (draftMore) loadServerDrafts(Number(draftMore.dataset.draftMore));
    });
    draftPreviewModal.querySelectorAll('[data-close-draft-preview]').forEach(button =>
        button.addEventListener('click', closeDraftPreview));
    draftPreviewCancel.addEventListener('click', async () => {
        if (!activeServerDraft?.cancelable || draftPreviewCancel.disabled) return;
        const reason = draftCancelReason.value.trim();
        if (reason.length < 8) {
            draftEditError.textContent = 'أدخل سبب الإلغاء بثمانية أحرف على الأقل.';
            draftEditError.hidden = false;
            return;
        }
        if (!pendingDraftCancellation) {
            pendingDraftCancellation = true;
            draftPreviewCancel.textContent = 'تأكيد إلغاء المسودة';
            draftEditError.textContent = 'تأكيد نهائي: سيتم إلغاء المسودة وتوثيق السبب. اضغط تأكيد الإلغاء مرة ثانية.';
            draftEditError.hidden = false;
            draftPreviewCancel.focus();
            return;
        }
        draftPreviewCancel.disabled = true;
        draftEditError.hidden = true;
        try {
            const response = await fetch(draftCancelUrlPattern.replace('__ORDER__', String(activeServerDraft.id)), {
                method: 'POST',
                headers: {'Accept':'application/json', 'Content-Type':'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
                credentials: 'same-origin',
                body: JSON.stringify({cancellation_reason: reason}),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر إلغاء الطلب.');
            closeDraftPreview();
            statusMessage('تم إلغاء المسودة مع تسجيل السبب.', 'success');
            openDrawer('draft');
        } catch (error) {
            draftEditError.textContent = error.message || 'تعذر تأكيد الإلغاء.';
            draftEditError.hidden = false;
        } finally {
            draftPreviewCancel.disabled = false;
        }
    });
    draftPreviewSave.addEventListener('click', async () => {
        if (!activeServerDraft?.editable || draftPreviewSave.disabled) return;
        const removedIds = activeServerDraft.items
            .filter(item => draftPreviewBody.querySelector('[data-draft-remove="' + item.id + '"]')?.checked)
            .map(item => item.id);
        const items = activeServerDraft.items
            .filter(item => !removedIds.includes(item.id))
            .map(item => ({
                id: item.id,
                quantity: Number(draftPreviewBody.querySelector('[data-draft-quantity="' + item.id + '"]')?.value),
                kitchen_notes: draftPreviewBody.querySelector('[data-draft-notes="' + item.id + '"]')?.value || '',
            }));
        if (!items.length) {
            draftEditError.textContent = 'لا يمكن حذف جميع العناصر. لإلغاء الطلب بالكامل استخدم زر إلغاء الطلب.';
            draftEditError.hidden = false;
            return;
        }
        if (items.some(item => !Number.isFinite(item.quantity) || item.quantity <= 0)) {
            draftEditError.textContent = 'يجب أن تكون جميع الكميات أكبر من صفر.';
            draftEditError.hidden = false;
            return;
        }
        draftPreviewSave.disabled = true;
        draftEditError.hidden = true;
        try {
            const response = await fetch(draftEditUrlPattern.replace('__ORDER__', String(activeServerDraft.id)), {
                method: 'PATCH',
                headers: {'Accept':'application/json', 'Content-Type':'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value},
                credentials: 'same-origin',
                body: JSON.stringify({items, remove_item_ids: removedIds}),
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'تعذر تحديث المسودة.');
            closeDraftPreview();
            statusMessage('تم تعديل المسودة المحفوظة بنجاح.', 'success');
            openDrawer('draft');
        } catch (error) {
            draftEditError.textContent = error.message || 'فشل الاتصال أثناء حفظ المسودة؛ تحقق قبل تكرار العملية.';
            draftEditError.hidden = false;
        } finally {
            draftPreviewSave.disabled = false;
        }
    });
    draftPreviewRestore.addEventListener('click', () => {
        if (currentDraftPreview !== 'local') return;
        const draft = selectedLocalDraft;
        closeDraftPreview();
        restoreLocalDraft(draft);
    });
    closeDrawerBtn.addEventListener('click', closeDrawer);
    drawerBackdrop.addEventListener('click', closeDrawer);

    // -----------------------------
    // Keyboard shortcuts useful for cashier operation
    // -----------------------------
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            if (menuAvailabilityModal && !menuAvailabilityModal.hidden) {
                menuAvailabilityModal.querySelector('[data-close-menu-availability]')?.click();
                return;
            }
            if (!queuedCancelModal.hidden) {
                closeQueuedCancel();
                return;
            }
            if (!draftPreviewModal.hidden) {
                closeDraftPreview();
                return;
            }
            if (quickCustomerModal && !quickCustomerModal.hidden) {
                closeQuickCustomer();
                return;
            }
            if (newOrderConfirm && !newOrderConfirm.hidden) {
                finishNewOrderConfirmation(false);
                return;
            }
            if (!productOptionsModal.hidden) {
                closeProductOptions();
                return;
            }
            if (!checkoutModal.hidden) {
                closeCheckout();
                return;
            }
            closeDrawer();
        }

        // Never dispatch cashier shortcuts behind an open dialog or drawer.
        if (event.defaultPrevented || event.repeat || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey || document.querySelector('.rb-modal:not([hidden]), .rb-drawer.is-open')) return;

        if (['F8', 'F9'].includes(event.key) && tishChannelCollects() && !unifiedEditActive()) {
            event.preventDefault();
            tishChannelSale.click();
            return;
        }
        if (event.key === 'F6') {
            event.preventDefault();
            newOrderBtn.click();
        }
        if (event.key === 'F9') {
            event.preventDefault();
            billPrintBtn.click();
        }
        if (event.key === 'F3') {
            event.preventDefault();
            document.getElementById('rbV6OrdersBtn')?.click();
        }
        if (event.key === 'F2') {
            event.preventDefault();
            productSearch.focus();
            productSearch.select();
        }

        if (event.key === 'F4') {
            event.preventDefault();
            if (!saveDraftBtn.disabled) saveDraftBtn.click();
        }

        if (event.key === 'F8') {
            event.preventDefault();
            if (!billPaymentBtn.disabled) billPaymentBtn.click();
        }
    });

    // Keep every POS submission inside the single AJAX flow.
    // TISH-UNIFIED-EDIT-SAFETY-V1
    form.addEventListener('submit', event => {
        event.preventDefault();

        if (unifiedEditActive() || unifiedEditLoading) {
            event.stopImmediatePropagation();
            statusMessage(
                'استخدم زر حفظ تعديلات الطلب.',
                'error'
            );
            return;
        }

        if (rbSubmitting) {
            return;
        }

        if (!validateOrderBasics()) {
            return;
        }

        submitOrder(
            actionInput.value
            || 'bill_payment'
        );
    });

    // Populate the whole branch catalogue once (also for future larger menus).
    // Filtering/navigation after warm-up is memory-only; the explicit refresh
    // control is the way to pick up revised prices/availability immediately.
    async function warmCatalog() {
        if (completeCatalog) return;
        const collected = products.slice();
        let page = 2;
        try {
            while (page <= 20) {
                const url = new URL(catalogUrl, window.location.origin);
                url.searchParams.set('location_id', locationId);
                url.searchParams.set('page', page);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                if (!Array.isArray(data.products)) return;
                collected.push(...data.products);
                if (!data.has_more) {
                    const byId = new Map(collected.map(product => [Number(product.id), product]));
                    if (byId.size !== Number(data.total)) return;
                    allProducts = [...byId.values()];
                    completeCatalog = true;
                    allProducts.forEach(product => productCache.set(Number(product.id), product));
                    saveCompleteCatalog();
                    filterLoadedCatalog();
                    return;
                }
                page++;
            }
        } catch (_) { /* Existing paginated server search remains available. */ }
    }

    document.getElementById('rbRefreshCatalog')?.addEventListener('click', () => {
        try { sessionStorage.removeItem(catalogStorageKey); } catch (_) {}
        completeCatalog = false;
        allProducts = [];
        products = [];
        productCache.clear();
        activeCategory = '__all__';
        activeBrand = '__all__';
        productSearch.value = '';
        renderFilters();
        loadCatalog(1, false, true).then(data => {
            if (!data) return;
            if (!data.has_more) {
                allProducts = data.products.slice();
                completeCatalog = true;
                saveCompleteCatalog();
            } else {
                warmCatalog();
            }
        });
    });

    
    // TISH-POS-DARK-MENU-V2911
    const tishThemeButton = document.getElementById('tishPosThemeToggle');
    const tishThemeKey = 'tish_pos_theme_v1_'+cashierUserId+'_'+locationId;
    function tishSetPosTheme(dark) {
        rbRoot.classList.toggle('tish-pos-dark',dark);
        tishThemeButton.setAttribute('aria-pressed',String(dark));
        const label=dark?'الوضع النهاري':'الوضع الليلي';
        tishThemeButton.title=label;
        tishThemeButton.setAttribute('aria-label',label);
        tishThemeButton.querySelector('[data-theme-moon]').toggleAttribute('hidden',dark);
        tishThemeButton.querySelector('[data-theme-sun]').toggleAttribute('hidden',!dark);
    }
    try {tishSetPosTheme(localStorage.getItem(tishThemeKey)==='dark');}catch(_){tishSetPosTheme(false);}
    tishThemeButton.addEventListener('click',()=>{
        const dark=!rbRoot.classList.contains('tish-pos-dark');
        tishSetPosTheme(dark);
        try{localStorage.setItem(tishThemeKey,dark?'dark':'light');}catch(_){}
    });
    const menuLink=document.getElementById('tishPosMenuManage');
    if(menuLink){
        const dialog=document.createElement('dialog');
        dialog.id='tishPosMenuDialog';
        dialog.setAttribute('aria-label','إدارة منتجات المنيو');
        const head=document.createElement('header');
        const title=document.createElement('strong');title.textContent='إدارة منتجات المنيو';
        const close=document.createElement('button');close.type='button';close.textContent='إغلاق والعودة للكاشير';
        head.append(title,close);
        const frame=document.createElement('iframe');
        frame.title='إدارة المنيو بصلاحيات المستخدم الحالية';
        dialog.append(head,frame);rbRoot.appendChild(dialog);
        const url=new URL(menuLink.href,location.origin);
        menuLink.addEventListener('click',event=>{
            event.preventDefault();
            if(url.origin!==location.origin || rbSubmitting || rbCheckoutSucceeded)return;
            if(typeof dialog.showModal!=='function'){statusMessage('المتصفح لا يدعم نافذة الإدارة. حدّث المتصفح.','error');return;}
            if(dialog.open)return;
            frame.src=url.href;dialog.showModal();
        });
        // TISH-POS-MENU-SUBPAGES-V29111
        const back=document.createElement('button');
        back.type='button';back.textContent='العودة للمنيو';back.hidden=true;
        if(close&&close.parentNode===head){try{head.insertBefore(back,close);}catch(e){head.appendChild(back);}}else{head.appendChild(back);}
        back.addEventListener('click',()=>{if(dialog.open)frame.src=url.href;});
        frame.addEventListener('load',()=>{
            if(!dialog.open)return;
            try{
                const current=new URL(frame.contentWindow.location.href);
                if(current.origin!==url.origin)return;
                const doc=frame.contentDocument;
                if(!doc || !doc.querySelector('.dahab-content'))return;
                const isMenu=current.pathname.replace(/\/+$/,'')===url.pathname.replace(/\/+$/,'');
                const heading=doc.querySelector('.dahab-content h1');
                title.textContent=isMenu?'إدارة منتجات المنيو':(heading?.textContent.trim()||'إعدادات المنيو');
                back.hidden=isMenu;
                if(doc.getElementById('tishEmbeddedMenuStyle'))return;
                const style=doc.createElement('style');style.id='tishEmbeddedMenuStyle';
                style.textContent=
                    '.dahab-sidebar,.dahab-topbar,.sidebar-overlay{display:none!important}'+
                    'html,body.dahab-body{margin:0!important;padding:0!important;width:100%!important;min-width:0!important}'+
                    '.dahab-main{width:100%!important;max-width:none!important;margin:0!important;min-width:0!important;flex:1!important}'+
                    '.dahab-content{padding:12px!important;margin:0!important;min-width:0!important;max-width:none!important}'+
                    '.rm-page{max-width:none!important}'+
                    '.rm-header-actions a[href*="/restaurant/pos"],.rm-header-actions a[href*="/takeaway-report"]{display:none!important}';
                doc.head.appendChild(style);
                // Keep original server-rendered forms, redirects and validation intact.
                // Scope chrome removal to this embedded document, not the actual dashboard.
            }catch(_){}
        });
        close.addEventListener('click',()=>dialog.close());
        dialog.addEventListener('close',()=>{
            frame.src='about:blank';
            if(cart.size)statusMessage('تم إغلاق إدارة المنيو. راجع أسعار وتوفر الطلب الحالي قبل التحصيل.','info');
            if(!rbSubmitting&&!rbCheckoutSucceeded)document.getElementById('rbRefreshCatalog')?.click();
            menuLink.focus();
        });
    }

    document.getElementById('rbPosMoreTools')?.addEventListener('click', event => {
        if (event.target.closest('button')) event.currentTarget.open = false;
    });

    // Catalog view switch: visual only, reuses the original product rendering.
    const gridViewBtn = document.getElementById('rbGridViewBtn');
    const compactViewBtn = document.getElementById('rbCompactViewBtn');
    const listViewBtn = document.getElementById('rbListViewBtn');
    const viewButtons = {grid: gridViewBtn, compact: compactViewBtn, list: listViewBtn};
    const viewPreferenceKey = `tish.pos.catalogView.v1.${cashierUserId}.${locationId}`;
    const setCatalogView = (mode) => {
        if (!Object.prototype.hasOwnProperty.call(viewButtons, mode)) mode = 'grid';
        productGrid.classList.toggle('rb-list-view', mode === 'list');
        productGrid.classList.toggle('rb-compact-view', mode === 'compact');
        Object.entries(viewButtons).forEach(([key, button]) => {
            button?.classList.toggle('is-active', key === mode);
            button?.setAttribute('aria-pressed', String(key === mode));
        });
        try { localStorage.setItem(viewPreferenceKey, mode); } catch (_) { /* storage may be blocked */ }
    };
    Object.entries(viewButtons).forEach(([mode, button]) => button?.addEventListener('click', () => setCatalogView(mode)));
    try { setCatalogView(localStorage.getItem(viewPreferenceKey) || 'grid'); } catch (_) { setCatalogView('grid'); }

    const fullscreenBtn = document.getElementById('rbFullscreenBtn');
    const fullscreenRoot = document.documentElement;
    if (fullscreenBtn && document.fullscreenEnabled && fullscreenRoot.requestFullscreen) {
        fullscreenBtn.hidden = false;
        const syncFullscreen = () => {
            const active = document.fullscreenElement === fullscreenRoot;
            fullscreenBtn.textContent = active ? 'خروج من ملء الشاشة' : 'ملء الشاشة';
            fullscreenBtn.setAttribute('aria-pressed', String(active));
        };
        fullscreenBtn.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement === fullscreenRoot) await document.exitFullscreen();
                else await fullscreenRoot.requestFullscreen();
            } catch (_) { statusMessage('تعذر تفعيل ملء الشاشة على هذا الجهاز.', 'error'); }
        });
        document.addEventListener('fullscreenchange', syncFullscreen);
        syncFullscreen();
    }

    // TISH customer screen: paired read-only window, no payment mutation.
    const customerScreenUrl = @json(route('restaurant.pos.customer-screen', ['location_id' => $location->id]));
    const customerScreenScope = cashierUserId + ':' + locationId;
    const customerScreenKey = 'tish.customer-screen.v1.' + customerScreenScope;
    let customerScreenToken = '';
    try { customerScreenToken = sessionStorage.getItem(customerScreenKey) || ''; } catch (_) {}
    let customerScreenWindow = null;
    let customerScreenConfirmed = null;
    const customerScreenButton = document.getElementById('rbCustomerScreenBtn');

    function publishCustomerScreen(confirmation = null) {
        if (unifiedEditActive()) return;

        if (confirmation) customerScreenConfirmed = confirmation;
        if (!customerScreenWindow || customerScreenWindow.closed || !customerScreenToken) return;
        try {
        const totals = getTotals();
        const snapshot = customerScreenConfirmed || {
            phase: cart.size ? (checkoutModal.hidden ? 'order' : 'checkout') : 'idle',
            items: [...cart.values()].slice(0, 100).map(item => ({
                name: String(item.name || '').slice(0, 180),
                quantity: Number(item.quantity),
                price: Number(item.price),
                modifiers: item.modifiers.map(m => String(m.name || '').slice(0, 80)).slice(0, 12)
            })),
            subtotal: Number(totals.subtotal),
            discount: Number(totals.discount) + Number(totals.channelDiscount),
            total: Number(totals.total)
        };
            customerScreenWindow.postMessage({
                type:'tish.pos.display.snapshot', token:customerScreenToken,
                scope:customerScreenScope, snapshot
            }, location.origin);
        } catch (_) { /* Display is optional; cannot interrupt sales. */ }
    }
    customerScreenButton?.addEventListener('click', () => {
        if (customerScreenWindow && !customerScreenWindow.closed) {
            customerScreenWindow.focus(); publishCustomerScreen(); return;
        }
        if (!window.crypto?.randomUUID) { statusMessage('يتطلب ربط الشاشة اتصال HTTPS آمنًا.', 'error'); return; }
        customerScreenToken = window.crypto.randomUUID();
        try { sessionStorage.setItem(customerScreenKey, customerScreenToken); } catch (_) {}
        const url = new URL(customerScreenUrl, location.origin);
        url.hash = customerScreenToken;
        customerScreenWindow = window.open(url.toString(), 'tish-display-' + customerScreenToken, 'popup,width=1200,height=760');
        if (!customerScreenWindow) statusMessage('اسمح بالنوافذ المنبثقة لفتح شاشة الزبون.', 'error');
    });
    window.addEventListener('message', event => {
        if (event.origin !== location.origin || event.data?.type !== 'tish.pos.display.hello'
            || !customerScreenToken || event.data.token !== customerScreenToken
            || event.data.scope !== customerScreenScope || !event.source) return;
        if (customerScreenWindow && !customerScreenWindow.closed && event.source !== customerScreenWindow) return;
        customerScreenWindow = event.source;
        publishCustomerScreen();
    });
    window.setInterval(() => publishCustomerScreen(), 1000);


    // TISH-LIVE-CATALOG-V18

    let tishLiveCatalogEtag = '';
    let tishLiveCatalogBusy = false;

    async function tishSyncCatalog() {

        let nextDelay = 3000;

        try {

            if (
                document.hidden ||
                !navigator.onLine ||
                tishLiveCatalogBusy ||
                catalogLoading ||
                !completeCatalog ||
                pendingProduct ||
                rbSubmitting ||
                searchTimer ||
                activeCategory === '__popular__'
            ) {
                return;
            }

            tishLiveCatalogBusy = true;

            const revision = catalogRequest;

            const url = new URL(
                catalogUrl, window.location.origin
            );

            url.searchParams.set(
                'location_id', locationId
            );

            url.searchParams.set('live_sync', '1');

            const headers = {
                Accept: 'application/json'
            };

            if (tishLiveCatalogEtag) {
                headers['If-None-Match'] =
                    tishLiveCatalogEtag;
            }

            const abort = new AbortController();

            const timeout = setTimeout(
                () => abort.abort(), 8000
            );

            let response;
            let data;

            try {
                response = await (window.tishPulse?.fetch || fetch)(url, {
                    headers,
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: abort.signal
                });

                if (response.status === 304) return;

                if (!response.ok) {
                    nextDelay = 15000;
                    return;
                }

                data = await response.json();

            } finally {
                clearTimeout(timeout);
            }

            if (
                revision !== catalogRequest ||
                catalogLoading ||
                pendingProduct ||
                rbSubmitting ||
                searchTimer ||
                activeCategory === '__popular__'
            ) {
                return;
            }

            if (
                !Array.isArray(data.products) ||
                data.has_more ||
                data.products.length !== Number(data.total) ||
                !Array.isArray(data.facets?.categories) ||
                !Array.isArray(data.facets?.brands)
            ) {
                nextDelay = 15000;
                return;
            }

            const productsChanged =
                JSON.stringify(allProducts) !==
                JSON.stringify(data.products);

            const facetsChanged =
                JSON.stringify(categories) !==
                JSON.stringify(data.facets.categories) ||
                JSON.stringify(brands) !==
                JSON.stringify(data.facets.brands);

            if (productsChanged || facetsChanged) {

                allProducts = data.products.slice();
                completeCatalog = true;

                productCache.clear();

                allProducts.forEach(product => {
                    productCache.set(
                        Number(product.id), product
                    );
                });

                categories.splice(
                    0, categories.length,
                    ...data.facets.categories
                );

                brands.splice(
                    0, brands.length,
                    ...data.facets.brands
                );

                if (
                    activeCategory !== '__all__' &&
                    !categories.some(
                        x => String(x.id) === String(activeCategory)
                    )
                ) {
                    activeCategory = '__all__';
                }

                if (
                    activeBrand !== '__all__' &&
                    !brands.some(
                        x => String(x.id) === String(activeBrand)
                    )
                ) {
                    activeBrand = '__all__';
                }

                saveCompleteCatalog();

                if (facetsChanged) renderFilters();

                filterLoadedCatalog();
            }

            tishLiveCatalogEtag =
                response.headers.get('ETag') || '';

        } catch (_) {

            // Keep the existing catalogue on network errors.
            nextDelay = 15000;

        } finally {

            tishLiveCatalogBusy = false;

            window.setTimeout(
                tishSyncCatalog, nextDelay
            );
        }
    }

    window.setTimeout(tishSyncCatalog, 1000);

    // Initial render
    renderFilters();
    renderCart();
    syncServiceType();
    syncPayment();
    renderLocalDraftCard();
    if (completeCatalog) filterLoadedCatalog();
    else { renderProducts(); warmCatalog(); }
    if (Array.isArray(oldItems) && oldItems.length) {
        loadProductsByIds(oldItems.map(item => item.product_id))
            .then(availableProducts => {
                if (unifiedEditActive() || unifiedEditLoading) {
                    statusMessage(
                        'لم يتم دمج أصناف البيع السابق مع الطلب الجاري تعديله.',
                        'error'
                    );
                    return;
                }

                const available = new Map(availableProducts.map(product => [Number(product.id), product]));
                oldItems.forEach(item => {
                    const product = available.get(Number(item.product_id));
                    if (!product) return;
                    const row = makeCartItem(product, item.product_variant_id, item.modifiers,
                        item.quantity, item.kitchen_notes);
                    if (row) cart.set(row.key, row);
                });
                renderCart();
            })
            .catch(() => statusMessage('تعذر استرجاع أصناف الطلب السابق.', 'error'));
    }
});
</script>
@include('restaurant.pos.partials.live-alerts')
{{-- TISH-POS-ORDER-PREVIEW-V289 --}}
@include('restaurant.pos.partials.order-preview')
@include('restaurant.pos.partials.invoice-share')

<style>
/* TISH-POS-FIT-SCREEN: the two panels fill what the bars above them leave, at any height or browser zoom,
   and the ordered items get the room. */
#rbPosRoot .tish-channel-paid {display:none;margin-inline-start:6px;padding:2px 9px;border-radius:999px;background:#e3f4e9;color:#166534;font-size:12px;font-style:normal;font-weight:800;white-space:nowrap}
#rbPosRoot.tish-channel-collects .rb-order-panel:not(.tish-editing) .tish-channel-paid {display:inline-block}
#rbPosRoot #tishChannelCollectedRow:not([hidden]) ~ .rb-summary .tish-channel-paid {display:none}
@media screen and (min-width:821px) and (min-height:451px) {
    #rbPosRoot.rb-pos #restaurantPosForm {flex:1 1 0;min-height:360px}
    #rbPosRoot.rb-pos .rb-pos-shell {flex:1 1 0;min-height:0;grid-template-rows:minmax(0,1fr)}
    #rbPosRoot.rb-pos .rb-products-panel, #rbPosRoot.rb-pos .rb-order-panel {height:100%!important;max-height:none!important}
    #rbPosRoot.rb-pos .rb-order-top-controls.tish-no-table {display:grid!important;grid-template-columns:minmax(0,1.65fr) minmax(0,1fr);align-items:center}
    #rbPosRoot.rb-pos .rb-order-top-controls.tish-no-table .rb-existing-search {margin:0!important;min-width:0}
    #rbPosRoot.rb-pos .rb-order-top-controls .rb-control, #rbPosRoot.rb-pos .rb-order-top-controls .rb-search {height:36px!important;min-height:36px!important}
    #rbPosRoot.rb-pos .rb-order-top-controls select.rb-control {padding:0 10px!important;font-size:13px;line-height:1.5}
}
@media screen and (min-width:821px) and (min-height:451px) and (max-height:760px) {
    #rbPosRoot.rb-pos .rb-order-panel .rb-order-title-row {min-height:34px!important;padding:2px 8px!important}
    #rbPosRoot.rb-pos .tish-recovery-line {margin-block:0}
    #rbPosRoot.rb-pos .tish-channel-row, #rbPosRoot.rb-pos .tish-channel-collected {margin-top:3px}
    #rbPosRoot.rb-pos .tish-checkout-shortcuts {margin-block:4px}
    #rbPosRoot.rb-pos .rb-order-card .rb-summary {padding-block:0!important}
    #rbPosRoot.rb-pos .rb-order-card .rb-summary-total {margin-top:0!important;padding-block:3px!important}
    /* Table orders: the search, the kind of order and the table share one row. */
    #rbPosRoot.rb-pos .rb-order-top-controls:not(.tish-no-table) {display:grid!important;grid-template-columns:minmax(0,1fr) minmax(0,2fr);align-items:center}
    #rbPosRoot.rb-pos .rb-order-top-controls:not(.tish-no-table) > .rb-existing-search {margin:0!important;min-width:0}
    #rbPosRoot.rb-pos .rb-order-top-controls:not(.tish-no-table) > :not(.rb-existing-search, .rb-order-selects) {grid-column:1/-1}
    #rbPosRoot.rb-pos .rb-order-top-controls > #rbTableChoiceHint {display:none}
    #rbPosRoot.rb-pos .rb-order-panel .rb-summary-row {min-height:0;margin:0!important;padding-block:0!important;line-height:1.35!important}
    #rbPosRoot.rb-pos .rb-order-panel .rb-summary-row strong {font-size:14px!important;line-height:1.35!important}
    #rbPosRoot.rb-pos .rb-order-actions :is(.tish-fast-cash-action, .tish-quick-method) {min-height:38px!important;height:auto!important;padding:3px!important}
    #rbPosRoot.rb-pos .rb-order-actions :is(.tish-fast-cash-action, .tish-quick-method) .rb-action-title {font-size:12px!important;line-height:1.25!important}
    /* One ordered item always shows whole; what does not fit then scrolls behind the buttons. */
    #rbPosRoot.rb-pos .rb-order-card {overflow-y:auto!important;scrollbar-width:thin}
    #rbPosRoot.rb-pos #rbCartScroll {min-height:84px!important}
    #rbPosRoot.rb-pos .rb-order-card .rb-order-actions {position:sticky!important;bottom:-4px;z-index:3;background:var(--rb-white)}
    /* With no discount it repeats the total. */
    #rbPosRoot.rb-pos .rb-summary:not(:has(.rb-summary-row[data-tish-zero-discount]:not([hidden]))) .rb-summary-row:first-child {display:none}
}
</style>

<style>
/* TISH-POS-TOOLBAR-CLEAN-V2895 */
#rbPosRoot #rbNewOrderBtn,
#rbPosRoot .rb-back-system {
    display:none!important;
}
</style>


<style>
/* TISH-POS-FLUID-UX-V292 */
#rbPosRoot .rb-product-card:has(.rb-product-qty-badge:not([hidden])) {
    border-color:#15803d!important;
    box-shadow:inset 0 0 0 1px #15803d!important;
}
#rbPosRoot .rb-product-card .rb-product-qty-badge:not([hidden]){
    background:#15803d!important;
    color:white!important;
    font-size:13px!important;
    min-width:28px!important;
    height:28px!important;
    z-index:2;
}
#rbPosRoot .rb-cart-empty {
    min-height:78px!important;
    height:auto!important;
    padding:8px 6px!important;
    gap:4px!important;
}
#rbPosRoot .rb-cart-empty[hidden]{display:none!important}
#rbPosRoot .rb-cart-empty-icon {
    width:32px!important;height:32px!important;margin:0!important;
}
#rbPosRoot .rb-cart-empty-icon svg{width:22px!important;height:22px!important}
#rbPosRoot .rb-cart-empty strong{font-size:13px!important}
#rbPosRoot .rb-cart-empty span{font-size:11px!important}
#rbPosRoot .rb-cart-item-name{min-width:0;overflow-wrap:anywhere}
#rbPosRoot .rb-cart-item-price-line{flex-wrap:wrap}
@media(min-width:821px) and (min-height:650px){
    #rbPosRoot .rb-order-panel {
        display:flex!important;flex-direction:column!important;
        min-height:0!important;overflow-y:auto!important;overscroll-behavior:contain;
    }
    #rbPosRoot .rb-order-top-controls{
        flex:0 0 auto!important;padding:6px 10px!important;
    }
    #rbPosRoot .rb-order-title-row{flex:0 0 auto!important;padding:6px 10px!important}
    #rbPosRoot .rb-order-card {
        display:flex!important;flex-direction:column!important;
        flex:1 1 auto!important;min-height:0!important;overflow:visible!important;
    }
    #rbPosRoot #rbCartScroll {
        flex:1 1 0!important;min-height:112px!important;max-height:none!important;
        overflow-y:auto!important;overscroll-behavior:contain;
        padding:0 10px!important;
    }
    #rbPosRoot .rb-cart-empty:not([hidden]){min-height:100%!important}
    #rbPosRoot .rb-more-details {
        flex:0 0 auto!important;min-height:34px!important;
        margin:4px 10px!important;padding:6px 9px!important;
    }
    #rbPosRoot .rb-summary {
        flex:0 0 auto!important;padding:4px 10px!important;
    }
    #rbPosRoot .rb-summary-row{
        padding-block:2px!important;margin:0!important;line-height:1.5!important;
    }
    #rbPosRoot .rb-summary-total {
        padding:7px 10px!important;margin-top:4px!important;
    }
    #rbPosRoot .rb-order-actions {
        flex:0 0 auto!important;position:static!important;
        display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;
        gap:6px!important;padding:6px 10px!important;
    }
    #rbPosRoot .rb-order-actions .rb-action{
        min-height:43px!important;width:100%!important;padding:6px!important;
    }
}
</style>


<style>
/* TISH-POS-COMPACT-V2921 */
#rbPosRoot .rb-order-top-controls.tish-no-table #rbTableSelect,
#rbPosRoot .rb-order-top-controls.tish-no-table #rbTableChoiceHint,
#rbPosRoot .rb-order-top-controls.tish-no-table #rbTableSessionAccountLink,
#rbPosRoot .rb-summary-row[data-tish-zero-discount][hidden] {display:none!important}
#rbPosRoot .rb-order-top-controls.tish-no-table .rb-order-selects {grid-template-columns:minmax(0,1fr)!important}
#rbPosRoot .tish-checkout-shortcuts {
    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));
    gap:5px;margin:5px 10px;flex:0 0 auto;min-width:0;
}
#rbPosRoot .tish-checkout-shortcuts > button {
    box-sizing:border-box;display:flex;align-items:center;justify-content:center;
    gap:4px;min-width:0;width:100%;min-height:34px!important;
    margin:0!important;padding:5px 4px!important;border:1px solid var(--rb-border);
    border-radius:8px;background:var(--rb-white);color:var(--rb-text);
    font:inherit;font-size:12px;font-weight:700;cursor:pointer;line-height:1.35;
}
#rbPosRoot .tish-channel-row {display:flex;gap:5px;margin:5px 10px 0;flex:0 0 auto;min-width:0}
#rbPosRoot .tish-channel-row > .rb-control {flex:1 1 0;font-size:13px;min-width:0;min-height:36px!important;margin:0!important}
#rbPosRoot .tish-channel-row > [hidden] {display:none!important}
#rbPosRoot .tish-channel-collected {display:flex;align-items:center;gap:7px;margin:5px 10px 0;font-size:13px;font-weight:700;cursor:pointer}
#rbPosRoot .tish-channel-collected[hidden], #rbPosRoot:not(.tish-channel-collects) .tish-channel-sale, #rbPosRoot .rb-order-panel.tish-editing :is(.tish-channel-sale, .tish-channel-collected) {display:none!important}
#rbPosRoot .rb-order-panel .rb-order-actions #tishChannelSale {grid-column:1/-1;order:-6;min-height:44px!important;height:auto!important;max-height:none!important}
#rbPosRoot.tish-channel-collects #rbCheckoutModal :is(#rbCheckoutPayHead, .rb-field:has(> #rbPaymentArrangement), #rbPaymentMethodGroup, #rbSplitTenderOption, #rbSplitTenderPanel, #tishCashCalculator, #rbQuickCashBtn, #rbMixedShortcut, #rbPaidAmountGroup, #rbManualReceiptGroup) {display:none!important}
#rbPosRoot.tish-channel-collects .rb-order-panel:not(.tish-editing) :is(#tishPaymentShortcuts, #rbBillPaymentBtn, #rbBillPrintBtn, #rbKotPrintBtn), #rbPosRoot.tish-channel-collects #rbMobileCheckoutBtn {display:none!important}
#rbPosRoot .tish-channel-row.is-external > select {border-color:var(--rb-orange);font-weight:800}
#rbPosRoot .tish-checkout-shortcuts > button:hover {border-color:var(--rb-orange);color:var(--rb-orange)}
#rbPosRoot .tish-checkout-shortcuts > button:focus-visible {outline:2px solid var(--rb-orange);outline-offset:2px}
#rbPosRoot .tish-checkout-shortcuts svg {width:14px;height:14px;flex:0 0 14px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
#rbPosRoot .tish-checkout-shortcuts #rbOpenCheckoutBtn > span{display:inline-flex;align-items:center;gap:3px}
#rbPosRoot .tish-checkout-shortcuts #rbOpenCheckoutBtn > span:last-child{display:none}
@media(min-width:821px) and (min-height:650px){
    #rbPosRoot .rb-order-top-controls.tish-no-table{
        display:grid!important;grid-template-columns:minmax(0,1.65fr) minmax(0,1fr);
        gap:6px;align-items:center;
    }
    #rbPosRoot .rb-order-top-controls.tish-no-table .rb-existing-search{margin:0!important;min-width:0}
    #rbPosRoot .rb-order-top-controls.tish-no-table .rb-order-selects{min-width:0}
    #rbPosRoot .rb-order-top-controls.tish-no-table .rb-control{min-height:38px!important}
    #rbPosRoot .rb-order-panel{min-height:0!important;overflow-y:auto!important}
    #rbPosRoot .rb-order-card{flex:1 0 auto!important;min-height:0!important}
    #rbPosRoot #rbCartScroll{
        flex:1 1 0!important;min-height:180px!important;max-height:none!important;
        overflow-y:auto!important;
    }
    #rbPosRoot .rb-summary{padding:4px 10px!important}
    #rbPosRoot .rb-summary-total{padding:6px 10px!important}
    #rbPosRoot .rb-summary-row{line-height:1.4!important;padding-block:1px!important}
    #rbPosRoot .rb-order-actions{flex:0 0 auto!important;gap:5px!important;padding:5px 10px!important}
    #rbPosRoot .rb-order-actions .rb-action{min-height:42px!important}
}
@media(max-width:380px){#rbPosRoot .tish-checkout-shortcuts{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>


<style>
/* TISH-POS-CUSTOMER-SEARCH-V2925 */
#rbCheckoutModal .tish-customer-search{display:grid;gap:5px;margin:0 0 7px;min-width:0}
#rbCheckoutModal .tish-customer-search[hidden],
#rbCheckoutModal .tish-customer-results[hidden]{display:none!important}
#rbCheckoutModal .tish-customer-search>label{font-size:12px;font-weight:700}
#rbCheckoutModal #tishPosCustomerQuery{width:100%;min-width:0;min-height:42px;box-sizing:border-box}
#rbCheckoutModal #tishPosCustomerCount{font-size:11px;color:var(--rb-muted,#64748b);line-height:1.5}
#rbCheckoutModal #tishPosCustomerCount:empty{display:none}
#rbCheckoutModal .tish-customer-results{display:grid;gap:3px;max-height:210px;overflow:auto;overscroll-behavior:contain;border:1px solid var(--rb-border,#e5e7eb);border-radius:9px;padding:4px}
#rbCheckoutModal .tish-customer-result{font:inherit;font-size:13px;line-height:1.5;text-align:start;min-height:38px;padding:7px 9px;border:0;border-radius:5px;color:inherit;background:transparent;cursor:pointer;overflow-wrap:anywhere}
#rbCheckoutModal .tish-customer-result:hover,
#rbCheckoutModal .tish-customer-result:focus-visible{background:rgba(128,128,128,.11);outline:1px solid currentColor}
</style>


<style>
/* TISH-POS-MINI-DETAILS-V294 */
#rbCheckoutModal[data-tish-mini] .rb-modal-dialog{
    width:min(480px,calc(100vw - 24px))!important;max-width:480px!important;
    max-height:calc(100dvh - 32px)!important;
}
#rbCheckoutModal[data-tish-mini] .rb-modal-head{min-height:0!important;padding:12px 16px!important}
#rbCheckoutModal[data-tish-mini] .rb-modal-head p{font-size:12px;line-height:1.5}
#rbCheckoutModal[data-tish-mini] .rb-modal-body{padding:12px 16px!important}
#rbCheckoutModal[data-tish-mini] .rb-modal-grid{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
#rbCheckoutModal[data-tish-mini] .rb-modal-grid > :not([data-tish-mini-field]),
#rbCheckoutModal[data-tish-mini] .rb-modal-grid > [data-tish-mini-field][hidden],
#rbCheckoutModal[data-tish-mini] .rb-checkout-overview,
#rbCheckoutModal[data-tish-mini] #rbQuickCashBtn,
#rbCheckoutModal[data-tish-mini] #rbQuickCashExpand,
#rbCheckoutModal[data-tish-mini] #rbCheckoutContinueBtn {display:none!important}
#rbCheckoutModal[data-tish-mini] .rb-modal-grid > [data-tish-mini-field]{grid-column:1/-1;min-width:0}
#rbCheckoutModal[data-tish-mini] .rb-modal-foot{min-height:0!important;padding:10px 16px!important;gap:12px}
#rbCheckoutModal[data-tish-mini] .rb-modal-foot [data-close-checkout]{min-width:105px;min-height:44px;background:#16803c;color:white;border-color:#16803c;font-weight:800}
#rbCheckoutModal[data-tish-mini="notes"] textarea[name="notes"]{min-height:120px;resize:vertical}
</style>


<style>
/* TISH-POS-FAST-CASH-V293 */
#rbPosRoot #tishFastCashAction[hidden],#rbCheckoutModal #tishCashCalculator[hidden]{display:none!important}
#rbPosRoot #tishFastCashAction{grid-column:1/-1;order:-5;display:flex;flex-direction:row;align-items:center;justify-content:center;gap:8px;background:#eaf7ee;color:#176b37;border:1px solid #b7dfc3;min-height:37px!important}
#rbPosRoot #tishFastCashAction:disabled{opacity:.48;cursor:not-allowed}
#rbPosRoot #tishFastCashAction .tish-fast-cash-total{font-weight:800;margin-inline-start:auto;font-size:13px}
#rbCheckoutModal #tishCashCalculator{padding:12px;border:1px solid var(--rb-border,#ddd);border-radius:10px;display:grid;gap:8px}
#rbCheckoutModal .tish-cash-numbers{display:grid;grid-template-columns:1fr 1fr;gap:8px}
#rbCheckoutModal .tish-cash-numbers>div{background:rgba(22,128,61,.07);padding:9px;border-radius:8px;display:grid;gap:4px}
#rbCheckoutModal .tish-cash-numbers strong{font-size:22px;font-weight:850}
#rbCheckoutModal #tishCashChange{color:#15803d}
#rbCheckoutModal .tish-cash-insufficient #tishCashChange{color:#b91c1c}
#rbCheckoutModal .tish-cash-presets{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}
#rbCheckoutModal .tish-cash-presets button{font:inherit;font-size:12px;font-weight:750;color:inherit;background:transparent;border:1px solid var(--rb-border,#ddd);border-radius:8px;min-height:40px;cursor:pointer}
#rbCheckoutModal .tish-cash-presets button:hover{background:rgba(22,128,61,.09)}
#rbCheckoutModal #tishCashCalcHint{font-size:11px;color:var(--rb-muted,#64748b)}
</style>


<style>
/* TISH-POS-PAYMENT-SHORTCUTS-V295 — cash only V2951 */
#rbPosRoot #tishPaymentShortcuts{grid-column:1/-1;order:-5;display:flex;align-items:stretch;min-width:0;max-width:100%;padding:0;overflow:visible}
#rbPosRoot #tishPaymentShortcuts[hidden],#rbPosRoot #tishPaymentShortcuts button[hidden]{display:none!important}
#rbPosRoot #tishPaymentShortcuts #tishFastCashAction{box-sizing:border-box;flex:1 1 0;min-width:0;width:100%;max-width:none;min-height:40px!important;padding:6px 10px!important;border-radius:8px;font-size:13px;line-height:1.3}
#rbPosRoot #tishPaymentShortcuts #tishFastCashAction .tish-fast-cash-total{display:inline}
#rbPosRoot #tishPaymentShortcuts #tishFastCashAction svg{width:18px;height:18px;flex:0 0 18px}
#rbPosRoot #tishPaymentShortcuts{gap:5px}
#rbPosRoot #tishPaymentShortcuts #tishFastCashAction{flex:1.6 1 0}
#rbPosRoot #tishPaymentShortcuts .tish-quick-method{flex:1 1 0;min-width:0;min-height:40px!important;padding:6px 8px!important;border-radius:8px;background:#eef4fb;color:#1d4f86;border:1px solid #bcd3ec}
#rbPosRoot #tishPaymentShortcuts .tish-quick-method:disabled{opacity:.48;cursor:not-allowed}
@media(max-width:1180px){#rbPosRoot #tishPaymentShortcuts #tishFastCashAction{flex:1.2 1 0;flex-direction:column;gap:0;padding:2px 4px!important} #rbPosRoot #tishPaymentShortcuts #tishFastCashAction svg{display:none} #rbPosRoot #tishPaymentShortcuts .tish-quick-method{padding:2px 3px!important;font-size:12px}}
</style>


<style>
/* TISH-POS-CART-UNDO-V297 */
#rbPosRoot #tishCartUndo[hidden]{display:none!important}
#rbPosRoot #tishCartUndo{display:flex;flex:0 0 auto;align-items:center;gap:8px;margin:3px 10px;padding:5px 8px;border:1px solid var(--rb-border,#ddd);border-radius:8px;background:rgba(128,128,128,.07);min-width:0}
#rbPosRoot #tishCartUndoMessage{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px}
#rbPosRoot #tishCartUndoButton{flex:0 0 auto;min-height:32px;padding:4px 12px;border-radius:6px;border:1px solid #15803d;background:transparent;color:#15803d;font:inherit;font-size:12px;font-weight:750;cursor:pointer}
#rbPosRoot #tishCartUndoButton:focus-visible{outline:2px solid #15803d;outline-offset:2px}
</style>


<style>
/* TISH-POS-AUTOSAVE-V299 */
#rbPosRoot .tish-recovery-line{display:flex;align-items:center;justify-content:space-between;gap:6px;margin:0 10px;flex:0 0 auto;min-width:0}
#rbPosRoot #tishRecoveryStatus{color:#15803d;font-size:10px;line-height:1.4}
#rbPosRoot #tishRecoveryStatus.tish-recovery-warning{color:#b45309}
#rbPosRoot #tishRecoveryOpen{font:inherit;font-size:12px;font-weight:750;min-height:34px;padding:4px 9px;border:1px solid var(--rb-border,#ddd);border-radius:7px;color:inherit;background:transparent;cursor:pointer}
#rbPosRoot #tishRecoveryOpen[hidden],#rbPosRoot .tish-recovery-line:has(#tishRecoveryStatus:empty):has(#tishRecoveryOpen[hidden]){display:none!important}
</style>


<style>
/* TISH-POS-DARK-MENU-V2911 */
#rbPosRoot.tish-pos-dark{
    color-scheme:dark;--rb-bg:#111316;--rb-white:#1c2025;--rb-text:#f4f4f5;--rb-muted:#a9b0bb;
    --rb-border:#383d45;--rb-border-2:#535a65;--rb-soft:#252a31;--rb-soft-2:#22262b;
    --rb-orange:#f04a70;--rb-orange-hover:#dc355c;--rb-orange-soft:#41242e;--rb-green:#21864a;
    --rb-navy:#2d3748;--rb-danger:#fb7185;--rb-sidebar-bg:#191c20;--rb-sidebar-text:#f4f4f5;
    --theme-surface:#1c2025;--theme-bg:#111316;--theme-text:#f4f4f5;--theme-text-muted:#a9b0bb;--theme-border:#383d45;
    --rb-shadow:none;
}
#rbPosRoot.tish-pos-dark :is(.rb-products-panel,.rb-order-panel,.rb-order-card,.rb-modal-dialog,.rb-drawer,.rb-product-card,.rb-control,.rb-search,.rb-btn-light,.rb-category-tab:not(.active),.rb-qty-btn,.rb-more-details){background-color:var(--rb-white);color:var(--rb-text);border-color:var(--rb-border)}
#rbPosRoot.tish-pos-dark :is(.rb-summary-total,.rb-product-price,.rb-cart-item-price-line){color:#ff8ba5}
#rbPosRoot.tish-pos-dark .rb-summary-total{background:#38242c}
#rbPosRoot.tish-pos-dark :is(.rb-action-draft,.rb-action-kot,.tish-checkout-shortcuts>button,.rb-menu-view-btn:not(.is-active)){background:#252a31;color:#f4f4f5;border-color:#454a54}
#rbPosRoot .rb-products-footer #rbRefreshCatalog{display:inline-flex;align-items:center;justify-content:center;width:34px;height:32px;border:1px solid var(--rb-border);border-radius:7px;background:var(--rb-soft);color:var(--rb-text);cursor:pointer;padding:0;text-decoration:none}
#rbPosRoot .rb-products-footer #rbRefreshCatalog svg,#rbPosRoot .rb-products-footer #tishPosMenuManage svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto}
#rbPosRoot .rb-products-footer #tishPosMenuManage{display:inline-flex;align-items:center;gap:5px;padding:4px 6px;text-decoration:none;font-weight:700}
#rbPosRoot #tishPosMenuDialog{position:fixed;inset:0;margin:auto;width:min(1320px,calc(100vw - 24px));height:calc(100dvh - 28px);max-width:none;max-height:none;padding:0;border:1px solid var(--rb-border);border-radius:14px;background:var(--rb-white);color:var(--rb-text);overflow:hidden}
#rbPosRoot #tishPosMenuDialog[open]{display:flex;flex-direction:column}
#rbPosRoot #tishPosMenuDialog::backdrop{background:rgba(0,0,0,.55)}
#rbPosRoot #tishPosMenuDialog>header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px;direction:rtl;border-bottom:1px solid var(--rb-border)}
#rbPosRoot #tishPosMenuDialog>header button{border:1px solid var(--rb-border);background:var(--rb-soft);color:var(--rb-text);padding:8px 12px;border-radius:8px;font:inherit;font-weight:700;cursor:pointer}
#rbPosRoot #tishPosMenuDialog iframe{flex:1;min-height:0;width:100%;border:0;background:#fff}
</style>
<style>
/* TISH-POS-REVIEW: what the full review of this screen found. */
#rbPosRoot .tish-checkout-shortcuts > button.is-filled {border-color:var(--rb-green);background:#e8f6ed;color:#166534}
#rbPosRoot .tish-checkout-shortcuts [data-tish-customer-label] {min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
/* The tick of the chosen table never covers its account. */
#rbPosRoot #tishPosTableStripV1 .tpts-table.selected {padding-inline-end:26px!important}
/* List view: picture, name, price and the add button each keep their place. */
#rbPosRoot #rbProductGrid.rb-list-view {grid-template-columns:repeat(auto-fill,minmax(min(100%,215px),1fr))!important}
#rbPosRoot #rbProductGrid.rb-list-view .rb-product-card {grid-template-columns:72px minmax(0,1fr);align-items:center}
#rbPosRoot #rbProductGrid.rb-list-view .rb-product-card .rb-product-image {width:64px;height:64px!important}
@media (max-width:600px) {
    /* The confirm button takes a whole line; its words were cut beside the total. */
    #rbPosRoot #rbCheckoutModal:not([data-tish-mini]) .rb-modal-foot {flex-wrap:wrap}
    #rbPosRoot #rbCheckoutModal:not([data-tish-mini]) .rb-modal-foot .rb-modal-total {flex:1 1 auto}
    #rbPosRoot #rbCheckoutModal:not([data-tish-mini]) .rb-modal-foot [data-close-checkout] {flex:0 0 110px}
    #rbPosRoot #rbCheckoutModal:not([data-tish-mini]) .rb-modal-foot #rbCheckoutContinueBtn {flex:1 0 100%;order:3}
    #rbPosRoot .rb-customer-field-head label {flex:0 0 auto;white-space:nowrap}
    #rbPosRoot .rb-customer-field-head .rb-quick-customer-button {flex:0 0 auto;width:auto;min-width:0}
    #tpkDialog .tpk-tools select {padding-block:0!important;line-height:1.5!important;text-overflow:ellipsis}
}
/* Night mode: the light surfaces fixed for the day left white words on white. */
#rbPosRoot.tish-pos-dark {--rb-surface:#1c2025}
#rbPosRoot.tish-pos-dark :is(.rb-products-panel, .rb-order-panel, .rb-modal-head, .rb-modal-foot) {background:var(--rb-white)!important}
#rbPosRoot.tish-pos-dark .rb-products-panel :is(.rb-search, .rb-control) {background:var(--rb-soft-2)!important}
#rbPosRoot.tish-pos-dark :is(.rb-modal-close, .rb-availability-filters button:not([aria-pressed="true"], .active, .is-active)) {background:var(--rb-soft);color:var(--rb-text)}
#rbPosRoot.tish-pos-dark .rb-modal-foot .rb-btn-light {background:var(--rb-soft)}
#rbPosRoot.tish-pos-dark .rb-modal-total span {color:var(--rb-muted)}
#rbPosRoot.tish-pos-dark .rb-pc391-card[aria-pressed="false"] svg {color:#ff8ba5}
#rbPosRoot.tish-pos-dark .rb-order-actions #rbCancelCartBtn {background:#3b2025!important;color:#fda4af!important}
#rbPosRoot.tish-pos-dark #rbProductGrid .rb-product-card[data-product-id][data-product-id] {background:var(--rb-soft)!important;border-color:var(--rb-border)!important}
#rbPosRoot.tish-pos-dark #rbProductGrid .rb-product-card[data-product-id][data-product-id][data-product-id]:is(.tish-v12-new, .tish-v12-saved, .tish-v12-account-card, :has(.rb-product-qty-badge:not([hidden]))) {background:#15382a!important;border-color:#2f9e5b!important}
#rbPosRoot.tish-pos-dark #rbProductGrid .rb-product-card.tish-v12-account-card.tish-v12-account-card.tish-v12-account-card .rb-product-info {background:transparent!important}
#rbPosRoot.tish-pos-dark #tishPosTableStripV1:not([hidden]) {background:var(--rb-white)!important;border-color:var(--rb-border)!important;color:var(--rb-text)}
#rbPosRoot.tish-pos-dark .tish-checkout-shortcuts > button.is-filled {border-color:#2f9e5b;background:#15382a;color:#bbf0cf}
#rbPosRoot.tish-pos-dark .rb-pos-brand-logo {background:#fff;border-radius:8px}
</style>


<style>
/* TISH-POS-MENU-SUBPAGES-V29111 */
#rbPosRoot #tishPosMenuDialog>header strong{flex:1;min-width:0}
#rbPosRoot #tishPosMenuDialog>header button[hidden]{display:none!important}
#rbPosRoot #tishPosMenuDialog>header button{flex:0 0 auto}
@media(max-width:560px){#rbPosRoot #tishPosMenuDialog>header{flex-wrap:wrap;padding:8px}#rbPosRoot #tishPosMenuDialog>header strong{flex:1 1 100%}}
</style>


<style>
/* TISH-POS-VISIBLE-THEME-V29112 */
#rbPosRoot #tishPosThemeToggle{display:inline-flex!important;align-items:center;justify-content:center;flex:0 0 42px;width:42px;min-width:42px;min-height:40px;padding:6px!important;visibility:visible!important;cursor:pointer}
#rbPosRoot #tishPosThemeToggle svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#rbPosRoot #tishPosThemeToggle svg[hidden]{display:none!important}
#rbPosRoot #tishPosThemeToggle:focus-visible{outline:2px solid var(--rb-orange);outline-offset:2px}
</style>


<style>
/* TISH-POS-FOLLOWUP-V29123 */
#tishFollowupCount{font-size:11px;font-weight:800;padding:2px 6px;border-radius:10px;background:#b45309;color:#fff}
#tishFollowupCount[hidden]{display:none!important}
#tishFollowupDialog{margin:auto;width:min(880px,calc(100vw - 24px));max-width:none;max-height:85dvh;padding:0;border:1px solid var(--rb-border,#ddd);border-radius:12px;background:var(--rb-white,#fff);color:var(--rb-text,#222);overflow:auto;direction:rtl}
#tishFollowupDialog::backdrop{background:rgba(0,0,0,.5)}
#tishFollowupDialog header,#tishFollowupDialog footer{padding:12px 16px;display:flex;align-items:center;gap:8px;justify-content:space-between;border-bottom:1px solid var(--rb-border,#ddd)}
#tishFollowupDialog header strong{flex:1}
#tishFollowupDialog section{padding:12px 16px}
#tishFollowupDialog button,#tishFollowupDialog a{font:inherit;min-height:34px;display:inline-flex;align-items:center;padding:5px 9px;border:1px solid var(--rb-border,#ddd);border-radius:7px;background:var(--rb-soft,#f8f8f8);color:inherit;text-decoration:none;cursor:pointer}
#tishFollowupDialog button[aria-pressed="true"]{border-color:#b45309;color:#b45309;font-weight:800}
#tishFollowupDialog button:disabled{opacity:.4;cursor:default}
#tishFollowupFilters{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
#tishFollowupRows article{border:1px solid var(--rb-border,#ddd);border-radius:8px;padding:10px;margin-bottom:8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#tishFollowupRows article div{flex:1;min-width:160px}
#tishFollowupRows small{display:block;font-size:12px;line-height:1.7;color:var(--rb-muted,#666)}


/* ====================================================
   TISH-CART-COMPACT-V36.3
   Current order layout only
   ==================================================== */

.rb-pos .rb-order-panel .rb-order-title-row {
    padding:8px 12px 7px!important;
    min-height:44px!important;
    flex-shrink:0!important;
}

/* Give the cart the available central space. */

.rb-pos .rb-order-card #rbCartScroll {
    flex:1 1 0!important;
    max-height:none!important;

    padding:0 10px!important;

    overflow-x:hidden!important;
    overflow-y:auto!important;

    overscroll-behavior:contain;
    scrollbar-width:thin;
    scrollbar-color:#d2c5ca transparent;
}

.rb-pos #rbCartItems {
    display:flex;
    flex-direction:column;
    gap:4px;
    padding:4px 0;
}

/* Compact individual order lines. */

.rb-pos #rbCartItems > .rb-cart-item {
    display:grid!important;

    grid-template-columns:minmax(0,1fr) auto!important;

    direction:rtl!important;
    align-items:center!important;

    gap:6px 10px!important;

    min-height:56px!important;

    padding:7px 8px!important;
    margin:0!important;

    border:1px solid
        color-mix(in srgb,var(--rb-border) 75%,transparent)!important;

    border-radius:9px!important;

    background:var(--rb-white);
}

.rb-pos #rbCartItems > .rb-cart-item:hover {
    border-color:#d4b7c2!important;
}

/* Product name and price. */

.rb-pos #rbCartItems .rb-cart-item-head {
    display:flex!important;
    align-items:center!important;

    gap:7px!important;

    min-width:0!important;
    margin:0!important;
}

.rb-pos #rbCartItems .rb-cart-item-name {
    flex:1!important;
    min-width:0!important;

    direction:rtl!important;
    text-align:right!important;
}

.rb-pos #rbCartItems .rb-cart-item-name strong {
    font-size:13px!important;
    line-height:1.35!important;

    white-space:normal!important;
    overflow-wrap:anywhere;

    text-align:right!important;
}

.rb-pos #rbCartItems .rb-cart-item-price-line {
    display:flex!important;
    flex-wrap:wrap;

    justify-content:flex-end!important;
    align-items:center!important;

    direction:ltr!important;

    font-size:11px!important;
    font-weight:800!important;
    line-height:1.3!important;

    gap:3px!important;
    margin:3px 0 0!important;
}

/* Preserve visible modifier information. */

.rb-pos #rbCartItems .rb-cart-options {
    display:block!important;

    font-size:10px!important;
    line-height:1.5!important;

    white-space:normal!important;
    overflow-wrap:anywhere;

    margin:2px 0!important;
    color:var(--rb-muted);
}

/* Quantity and notes. */

.rb-pos #rbCartItems .rb-cart-item-foot {
    display:flex!important;

    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;

    gap:3px!important;

    padding:0!important;
    margin:0!important;
}

.rb-pos #rbCartItems .rb-qty-control {
    display:flex!important;
    align-items:center!important;

    gap:4px!important;

    margin:0!important;
}

.rb-pos #rbCartItems .rb-qty-btn {
    width:32px!important;
    height:32px!important;

    min-width:32px!important;
    min-height:32px!important;

    padding:0!important;
    border-radius:7px!important;

    font-size:16px!important;
}

.rb-pos #rbCartItems .rb-qty-value {
    min-width:20px!important;

    text-align:center!important;
    font-size:13px!important;
    font-weight:800!important;
}

.rb-pos #rbCartItems .rb-cart-remove {
    width:30px!important;
    height:30px!important;

    min-width:30px!important;
    min-height:30px!important;
    flex:0 0 30px!important;

    padding:0!important;

    border-radius:7px!important;
}

.rb-pos #rbCartItems .rb-cart-remove svg {
    width:13px!important;
    height:13px!important;
}

.rb-pos #rbCartItems .rb-add-note {
    min-height:23px!important;

    padding:2px 5px!important;
    margin:0!important;

    font-size:10px!important;
    line-height:1.4!important;

    border-radius:6px!important;
}

.rb-pos #rbCartItems .rb-add-note svg {
    width:11px!important;
    height:11px!important;
}

.rb-pos #rbCartItems .rb-item-note-wrap {
    grid-column:1/-1!important;
    margin-top:4px!important;
}

.rb-pos #rbCartItems .rb-item-note-wrap textarea {
    min-height:48px!important;
    font-size:12px!important;
}

/* Preserve sufficient cart space on desktop. */

@media(min-width:821px) {

    .rb-pos .rb-order-panel {
        overflow-y:auto!important;
        scrollbar-width:thin;
    }

    .rb-pos .rb-order-card {
        display:flex!important;
        flex-direction:column!important;

        flex:1 1 auto!important;
        min-height:0!important;
        overflow:visible!important;
    }

    .rb-pos .rb-order-card #rbCartScroll {
        min-height:clamp(
            175px,26dvh,270px
        )!important;
    }

    .rb-pos .rb-order-card .rb-summary,
    .rb-pos .rb-order-card .rb-order-actions {
        flex:0 0 auto!important;
    }
}

/* On small screens allow comfortable touch controls. */

@media(max-width:820px) {

    .rb-pos .rb-order-card #rbCartScroll {
        flex:none!important;

        min-height:180px!important;
        max-height:50dvh!important;
    }

    .rb-pos #rbCartItems .rb-qty-btn {
        min-width:36px!important;
        min-height:36px!important;
    }
}

@media(max-width:360px) {

    .rb-pos #rbCartItems > .rb-cart-item {
        grid-template-columns:minmax(0,1fr)!important;
    }

    .rb-pos #rbCartItems .rb-cart-item-foot {
        flex-direction:row!important;
        justify-content:space-between!important;
    }
}


</style>
@can('viewAny', \App\Models\Order::class)
<dialog id="tishFollowupDialog" aria-labelledby="tishFollowupTitle">
    <header><strong id="tishFollowupTitle">طلبات تحتاج متابعة</strong><button type="button" data-followup-refresh>تحديث</button><button type="button" data-followup-close>إغلاق</button></header>
    <section>
        <small>قائمة مراجعة فقط. استخدم تفاصيل الطلب والإجراءات المعتمدة للتحقق أو الإتمام أو التحصيل. الرصيد بعد الاسترجاع لا يعني بالضرورة وجود دين.</small>
        <div id="tishFollowupFilters"></div>
        <div id="tishFollowupState" role="status" aria-live="polite"></div>
        <div id="tishFollowupRows"></div>
    </section>
    <footer><button type="button" data-followup-prev>السابق</button><span data-followup-page></span><button type="button" data-followup-next>التالي</button></footer>
</dialog>
<script>
(function(){
    'use strict';
    const button=document.getElementById('tishFollowupBtn'),dialog=document.getElementById('tishFollowupDialog');
    if(!button||!dialog||typeof dialog.showModal!=='function')return;
    const labels={paid_draft:'مدفوع ولم يؤكد',verification:'بانتظار التحقق',refund_review:'مراجعة استرجاع',served_paid:'مدفوع ومُسلّم ولم يغلق',completed_balance:'مكتمل برصيد متبقٍ',rejected_draft:'مسودة بدفعات مرفوضة',qr_draft:'QR بحاجة متابعة'};
    const count=document.getElementById('tishFollowupCount'),filters=document.getElementById('tishFollowupFilters'),rows=document.getElementById('tishFollowupRows'),state=document.getElementById('tishFollowupState');
    const prev=dialog.querySelector('[data-followup-prev]'),next=dialog.querySelector('[data-followup-next]'),pageLabel=dialog.querySelector('[data-followup-page]');
    let category='all',page=1,last=1,request=null,disabled=false;
    function create(tag,text){const el=document.createElement(tag);el.textContent=text;return el;}
    async function refresh(visible=false){
        if(disabled||request||document.hidden&&!visible)return;
        const controller=new AbortController();request=controller;
        const timer=setTimeout(()=>controller.abort(),10000);
        const requestedCategory=visible?category:'all',requestedPage=visible?page:1;
        if(visible){state.textContent='جار تحميل الحالات...';prev.disabled=next.disabled=true;}
        try{
            const url=new URL(button.dataset.endpoint,location.origin);
            if(url.origin!==location.origin)throw Error('origin');
            url.searchParams.set('category',requestedCategory);url.searchParams.set('page',requestedPage);
            const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
            if([401,403].includes(response.status)){disabled=true;button.hidden=true;return;}
            if(!response.ok)throw Error('http');
            const data=await response.json();
            if(!Number.isInteger(data.total)||!Array.isArray(data.orders))throw Error('invalid response');
            count.textContent=String(data.total);count.hidden=!data.total;
            button.title='طلبات تحتاج مراجعة: '+data.total;
            if(!visible||!dialog.open||requestedCategory!==category||requestedPage!==page)return;
            filters.replaceChildren();
            for(const [key,label] of Object.entries({all:'الكل',...labels})){
                const b=create('button',label+' ('+(key==='all'?data.total:(data.counts[key]||0))+')');
                b.type='button';b.setAttribute('aria-pressed',String(key===category));
                b.addEventListener('click',()=>{category=key;page=1;void refresh(true);});filters.append(b);
            }
            rows.replaceChildren();
            for(const row of data.orders){
                const article=create('article',''),body=create('div','');
                body.append(create('strong',row.number+' — '+(labels[row.kind]||'مراجعة')));
                body.append(create('small',row.source+' | '+row.status+' | '+row.payment+' | ₪'+row.total));
                if(row.kind==='completed_balance'&&row.remaining!==null)body.append(create('small','الرصيد المسجل: ₪'+row.remaining));
                article.append(body);
                const link=create('a','عرض التفاصيل');
                const target=new URL(row.url,location.origin);
                if(target.origin===location.origin){link.href=target.href;article.append(link);}
                rows.append(article);
            }
            last=data.last_page;pageLabel.textContent=page+' / '+last;
            prev.disabled=page<=1;next.disabled=page>=last;
            state.textContent=data.orders.length?'':'لا توجد حالات في هذه القائمة.';
        }catch(_){button.title='تعذر تحديث حالات المتابعة';if(visible&&dialog.open)state.textContent='تعذر تحديث القائمة. اضغط تحديث للمحاولة مرة أخرى.';}
        finally{clearTimeout(timer);request=null;if(dialog.open&&(!visible||requestedCategory!==category||requestedPage!==page))void refresh(true);}
    }
    button.addEventListener('click',()=>{if(!dialog.open){dialog.showModal();page=1;category='all';void refresh(true);}});
    dialog.querySelector('[data-followup-close]').addEventListener('click',()=>dialog.close());
    dialog.querySelector('[data-followup-refresh]').addEventListener('click',()=>void refresh(true));
    prev.addEventListener('click',()=>{if(page>1){page--;void refresh(true);}});
    next.addEventListener('click',()=>{if(page<last){page++;void refresh(true);}});
    // Existing order preview intercepts the links; a native modal can stack above this dialog.
    document.getElementById('tishPosOrderPreview')?.addEventListener('close',()=>{if(dialog.open)void refresh(true);});
    setInterval(()=>{if(!document.hidden)void refresh(dialog.open);},30000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)void refresh(dialog.open);});
    void refresh();
})();
</script>

<script>
// TISH-POS-HIDE-ADS-V37.7
(function () {

    function hideScreenAds() {
        document.querySelectorAll('a, button').forEach(el => {

            const label = el.textContent
                .replace(/\s+/g, ' ')
                .trim();

            if (label === 'إعلانات الشاشة') {
                el.style.setProperty(
                    'display', 'none', 'important'
                );
                el.setAttribute('aria-hidden', 'true');
                el.tabIndex = -1;
            }

        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded', hideScreenAds,
            {once:true}
        );
    } else {
        hideScreenAds();
    }

})();
</script>

<script>
// TISH-LOCAL-DRAFT-TIME-V38.1.1

(function(){


function tishConvertVisibleTimeV3811(value){

    if(/صباح|مساء|\bAM\b|\bPM\b/i.test(value)){
        return value;
    }

    const digits='٠١٢٣٤٥٦٧٨٩';
    const eastern='۰۱۲۳۴۵۶۷۸۹';

    value=value.replace(/[٠-٩۰-۹]/g,c=>{
        const i=digits.indexOf(c);
        return String(i>=0?i:eastern.indexOf(c));
    });

    value=value.replace(
        /\b([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?\b/,
        (_,h,m,s)=>{
            const hour=Number(h);

            return String(hour%12||12)
                +':'+m
                +(s?':'+s:'')
                +' '+(hour<12?'صباحًا':'مساءً');
        }
    );

    return value.replace(
        /\b(\d{4})[/-](\d{1,2})[/-](\d{1,2})\b/,
        (_,y,m,d)=>
            d.padStart(2,'0')+'/'
            +m.padStart(2,'0')+'/'+y
    );
}


    function applyDraftTime(){

        document.querySelectorAll(
            '.rb-local-draft-meta'
        ).forEach(el=>{

            if(el.children.length) return;

            const old=el.textContent;

            const next=
                tishConvertVisibleTimeV3811(old);

            if(next!==old){
                el.textContent=next;
            }
        });
    }

    let scheduled=false;

    function schedule(){

        if(scheduled)return;

        scheduled=true;

        requestAnimationFrame(()=>{

            scheduled=false;
            applyDraftTime();

        });
    }

    function init(){

        applyDraftTime();

        const observer=new MutationObserver(schedule);

        observer.observe(document.body,{
            childList:true,
            subtree:true,
            characterData:true
        });
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',
            init,
            {once:true}
        );

    }else{

        init();
    }

})();
</script>
<style>


/* TISH-PAYMENT-CARDS-V39.1 */

.rb-pc391-wide{
    grid-column:1/-1!important;
    width:100%;
    min-width:0;
}

.rb-pc391-native{
    position:absolute!important;
    width:1px!important;
    height:1px!important;
    min-height:0!important;
    padding:0!important;
    margin:0!important;
    opacity:0!important;
    overflow:hidden!important;
    pointer-events:none!important;
    clip-path:inset(50%)!important;
}

.rb-pc391-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:8px;
    margin:7px 0 10px;
    direction:rtl;
}

.rb-pc391-grid[data-kind="method"]{
    grid-template-columns:repeat(4,minmax(0,1fr));
}

.rb-pc391-grid[data-kind="split"]{
    grid-template-columns:repeat(2,minmax(0,1fr));
}

.rb-pc391-card{
    position:relative;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:7px;

    min-width:0;
    min-height:66px;

    padding:9px 5px;

    border:1px solid #dfd4d9;
    border-radius:10px;

    background:var(--rb-surface,#fff);
    color:var(--rb-text,#321f28);

    font-family:inherit;
    font-size:12px;
    font-weight:800;
    text-align:center;
    line-height:1.4;

    cursor:pointer;

    transition:
        background .15s ease,
        border-color .15s ease,
        transform .15s ease;
}

.rb-pc391-card svg{
    width:21px;
    height:21px;
    color:#98143c;
    flex-shrink:0;
}

.rb-pc391-card .rb-pc391-label{
    overflow-wrap:anywhere;
}

.rb-pc391-card:not(:disabled):hover{
    border-color:#98143c;
    background:#fbf1f4;
}

.rb-pc391-card[aria-pressed="true"],
.rb-pc391-card[aria-pressed="true"]:hover{
    background:#98143c;
    border-color:#98143c;
    color:#fff;
    box-shadow:0 3px 8px rgba(152,20,60,.16);
}

.rb-pc391-card[aria-pressed="true"] svg{
    color:#fff;
}

.rb-pc391-check{
    position:absolute;
    top:6px;
    inset-inline-end:7px;
    font-size:12px;
    font-weight:900;
    visibility:hidden;
}

.rb-pc391-card[aria-pressed="true"]
.rb-pc391-check{
    visibility:visible;
}

.rb-pc391-card:disabled{
    opacity:.38;
    cursor:not-allowed;
    box-shadow:none;
}

.rb-pc391-card:not(:disabled):active{
    transform:scale(.97);
}

.rb-pc391-card:focus-visible{
    outline:2px solid #98143c;
    outline-offset:3px;
}

.rb-pc391-native:focus-visible
+.rb-pc391-grid{
    outline:2px solid #98143c;
    outline-offset:3px;
    border-radius:10px;
}

.rb-pc391-grid[hidden]{
    display:none!important;
}

@media(max-width:600px){

    .rb-pc391-grid[data-kind="method"]{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }

    .rb-pc391-card{
        min-height:62px;
        font-size:11px;
        padding:8px 4px;
    }

    .rb-pc391-card svg{
        width:19px;
        height:19px;
    }
}

@media(prefers-reduced-motion:reduce){
    .rb-pc391-card{
        transition:none;
    }
}


</style>
<script>


// TISH-PAYMENT-CARDS-V39.1

(function(){

    'use strict';

    const shapes={
        pay_now:'<path d="M13 2 4 14h7l-1 8 10-12h-7z"/>',

        deposit:'<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M16 10h5v5h-5z"/>',

        partial_payment:'<circle cx="12" cy="12" r="9"/><path d="M12 3v9h9"/>',

        pay_on_pickup:'<rect x="4" y="6" width="16" height="15" rx="2"/><path d="M8 8V5a4 4 0 0 1 8 0v3M9 14l2 2 4-4"/>',

        on_account:'<path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM8 8h8M8 12h8"/>',

        hospitality:'<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8C2 8 5-2 12 8c7-10 10 0 0 0"/>',

        cash:'<rect x="2" y="5" width="20" height="14" rx="3"/><circle cx="12" cy="12" r="3"/><path d="M5 12h1m12 0h1"/>',

        bank_transfer:'<path d="m2 8 10-5 10 5H2zM5 10v8m5-8v8m4-8v8m5-8v8M2 21h20"/>',

        electronic_wallet:'<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M9 12h6M12 9v6m-1 4h2"/>',

        card:'<rect x="2" y="4" width="20" height="16" rx="3"/><path d="M2 9h20M6 15h5"/>',

        default:'<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M16 10h5v5h-5z"/>'
    };

    function icon(option,kind){

        const name=option.textContent.trim();

        const key=kind==='arrangement'
            ? (/ضيافة|hospitality|complimentary/i.test(name)
                ? 'hospitality'
                : option.value)
            : option.dataset.type;

        return '<svg viewBox="0 0 24 24"'
            +' fill="none" stroke="currentColor"'
            +' stroke-width="1.7"'
            +' stroke-linecap="round"'
            +' stroke-linejoin="round"'
            +' aria-hidden="true">'
            +(shapes[key]||shapes.default)
            +'</svg>';
    }

    const mounted=[];

    function isOptionDisabled(option){

        return option.disabled
            ||(
                option.parentElement?.tagName==='OPTGROUP'
                &&option.parentElement.disabled
            );
    }

    function mount(select,kind){

        if(!select||select.dataset.pc391Mounted)return;

        const grid=document.createElement('div');

        grid.className='rb-pc391-grid';
        grid.dataset.kind=kind;

        grid.setAttribute('role','group');

        grid.setAttribute(
            'aria-label',
            kind==='arrangement'
                ? 'ترتيب الدفع'
                : 'اختيار طريقة الدفع'
        );

        select.insertAdjacentElement('afterend',grid);

        let signature='';
        let buttons=[];

        function sync(){

            const options=Array.from(select.options)
                .filter(o=>o.value!==''&&!o.hidden);

            const nextSignature=JSON.stringify(
                options.map(o=>[
                    o.value,
                    o.textContent,
                    o.dataset.type
                ])
            );

            if(signature!==nextSignature){

                signature=nextSignature;
                grid.replaceChildren();

                buttons=options.map(option=>{

                    const button=document.createElement('button');

                    // Never submit the checkout form.

                    button.type='button';
                    button.className='rb-pc391-card';

                    button.dataset.value=option.value;

                    button.innerHTML=icon(option,kind);

                    const label=document.createElement('span');

                    label.className='rb-pc391-label';
                    label.textContent=option.textContent.trim();

                    const check=document.createElement('span');

                    check.className='rb-pc391-check';
                    check.textContent='✓';
                    check.setAttribute('aria-hidden','true');

                    button.append(label,check);

                    button.addEventListener('click',()=>{

                        const current=Array.from(select.options)
                            .find(o=>o.value===button.dataset.value);

                        if(
                            !current
                            ||select.disabled
                            ||isOptionDisabled(current)
                            ||current.hidden
                        )return;

                        // Preserve the actual payment field.

                        select.value=current.value;

                        // Reuse all existing checkout handlers.

                        select.dispatchEvent(
                            new Event('input',{bubbles:true})
                        );

                        select.dispatchEvent(
                            new Event('change',{bubbles:true})
                        );

                        refresh();

                    });

                    grid.appendChild(button);

                    return button;
                });
            }

            const ready=options.length>0;

            grid.hidden=!ready||select.hidden;

            select.classList.toggle(
                'rb-pc391-native',
                ready&&!select.hidden
            );

            buttons.forEach(button=>{

                const option=options.find(
                    o=>o.value===button.dataset.value
                );

                button.disabled=
                    select.disabled
                    ||!option
                    ||isOptionDisabled(option);

                button.setAttribute(
                    'aria-pressed',
                    String(select.value===button.dataset.value)
                );

            });
        }

        select.dataset.pc391Mounted='1';

        if(kind!=='split'){

            select.closest('.rb-field')
                ?.classList.add('rb-pc391-wide');

        }

        select.addEventListener('change',sync);
        select.addEventListener('input',sync);

        // Keep native form validation available.
        // Forward focus to the visible payment card.

        select.addEventListener('focus',()=>{

            if(!select.classList.contains('rb-pc391-native'))return;

            const selected=buttons.find(
                b=>b.getAttribute('aria-pressed')==='true'
                    &&!b.disabled
            );

            const first=buttons.find(b=>!b.disabled);

            (selected||first)?.focus();

        });

        const observer=new MutationObserver(sync);

        observer.observe(select,{
            childList:true,
            subtree:true,
            attributes:true,
            attributeFilter:[
                'disabled',
                'hidden',
                'selected',
                'data-type'
            ],
            characterData:true
        });

        mounted.push({select,sync});

        sync();
    }

    function refresh(){

        mounted.forEach(entry=>entry.sync());

    }

    function init(){

        mount(
            document.getElementById('rbPaymentArrangement'),
            'arrangement'
        );

        mount(
            document.getElementById('rbPaymentMethod'),
            'method'
        );

        document.querySelectorAll(
            'select[data-split-method]'
        ).forEach(select=>mount(select,'split'));

        document.addEventListener(
            'click',
            ()=>requestAnimationFrame(refresh)
        );

        document.addEventListener(
            'change',
            ()=>requestAnimationFrame(refresh)
        );

        // Synchronize programmatic changes, such as
        // quick cash and draft restoration, only
        // while payment fields are visible.

        window.setInterval(()=>{

            if(mounted.some(
                entry=>entry.select.getClientRects().length>0
            )){
                refresh();
            }

        },250);
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',init,{once:true}
        );

    }else{

        init();
    }

})();


</script>
<script>


// TISH-DIRECT-INVOICE-V39.3.1

(function(){

    'use strict';

    let active=null;

    function receiptUrl(href){

        const url=new URL(href,location.href);

        if(url.origin!==location.origin)return null;

        if(!/^\/restaurant\/pos\/orders\/\d+\/invoice-print\/?$/.test(
            url.pathname
        ))return null;

        // Combined printing keeps its existing handler.

        if(url.searchParams.has('kitchen')
            &&url.searchParams.get('kitchen')!=='0'
            &&url.searchParams.get('kitchen')!=='false'){
            return null;
        }

        url.searchParams.set('format','thermal');

        url.searchParams.set(
            'width',
            url.searchParams.get('width')==='58'
                ?'58':'80'
        );

        url.searchParams.delete('tish_direct');
        url.searchParams.delete('kitchen');
        url.searchParams.set('preview','1');

        return url;
    }

    function clearNotice(){

        document.getElementById(
            'tishInvoiceNoticeV3931'
        )?.remove();
    }

    function notify(message,url=null,error=false){

        clearNotice();

        const panel=document.createElement('div');

        panel.id='tishInvoiceNoticeV3931';

        panel.setAttribute(
            'role',
            error?'alert':'status'
        );

        panel.dir='rtl';

        panel.style.cssText=`
            position:fixed;
            bottom:24px;
            left:50%;
            transform:translateX(-50%);
            z-index:2147483647;
            width:max-content;
            max-width:90vw;
            padding:13px 16px;
            background:#fff;
            color:#41232e;
            border:1px solid #e0ced5;
            border-radius:12px;
            box-shadow:0 6px 26px rgba(0,0,0,.18);
            font:inherit;
            font-size:13px;
        `;

        const label=document.createElement('div');

        label.textContent=message;

        panel.appendChild(label);

        if(url&&error){

            const link=document.createElement('a');

            link.href=url.href;
            link.target='_blank';
            link.rel='noopener';

            link.textContent='فتح الفاتورة للطباعة يدويًا';

            link.style.cssText=`
                display:block;
                margin-top:10px;
                color:#98143c;
                font-weight:800;
            `;

            panel.appendChild(link);
        }

        const close=document.createElement('button');

        close.type='button';
        close.textContent='إغلاق';

        close.style.cssText=`
            margin-top:8px;
            padding:5px 10px;
            border:1px solid #ded2d7;
            border-radius:6px;
            background:#fff;
            cursor:pointer;
        `;

        close.onclick=()=>panel.remove();

        panel.appendChild(close);
        document.body.appendChild(panel);
    }

    function finish(job){

        if(active!==job)return;

        clearTimeout(job.timer);

        job.frame?.remove();

        active=null;

        clearNotice();
    }

    function fail(job,message,error){

        console.error(
            'TISH INVOICE PRINT V39.3.1',
            error||message
        );

        finish(job);

        notify(message,job.url,true);
    }

    async function loadReceipt(url){

        const controller=new AbortController();

        const timer=setTimeout(
            ()=>controller.abort(),
            20000
        );

        try{

            const response=await fetch(
                url.href,
                {
                    credentials:'same-origin',
                    cache:'no-store',
                    redirect:'error',
                    signal:controller.signal,
                    headers:{
                        'Accept':'text/html'
                    }
                }
            );

            if(!response.ok){

                throw new Error(
                    'HTTP '+response.status
                );
            }

            const html=await response.text();

            const doc=new DOMParser().parseFromString(
                html,
                'text/html'
            );

            const receipt=doc.querySelector(
                '[data-document="invoice"]'
            );

            if(!receipt){

                throw new Error(
                    'THERMAL_INVOICE_NOT_FOUND'
                );
            }

            // Disable every previous auto-print script.
            // Only the new parent handler invokes print().

            doc.querySelectorAll(
                'script,iframe,object,embed'
            ).forEach(el=>el.remove());

            doc.querySelectorAll(
                'meta[http-equiv="refresh"]'
            ).forEach(el=>el.remove());

            doc.querySelectorAll(
                '[data-document="kitchen"],.toolbar,.no-print'
            ).forEach(el=>el.remove());

            doc.querySelectorAll('base')
                .forEach(el=>el.remove());

            const base=doc.createElement('base');

            base.href=url.href;

            doc.head.prepend(base);

            doc.body.dataset.mode='customer';

            return '<!DOCTYPE html>'
                +doc.documentElement.outerHTML;

        }finally{

            clearTimeout(timer);
        }
    }

    async function printInvoice(url){

        if(active){

            notify('هناك محاولة طباعة جارية بالفعل.');

            return;
        }

        const job={
            url,
            frame:null,
            timer:null,
            invoked:false
        };

        active=job;

        window.tishOfferInvoicePicture?.(url.href);

        notify('جار تجهيز فاتورة الكاشير...');

        let html;

        try{

            html=await loadReceipt(url);

        }catch(error){

            fail(
                job,
                'تعذر تحميل الفاتورة الحرارية. تحقق من الاتصال وصلاحية الطباعة.',
                error
            );

            return;
        }

        if(active!==job)return;

        const frame=document.createElement('iframe');

        job.frame=frame;

        frame.title='طباعة فاتورة الكاشير';

        frame.setAttribute('aria-hidden','true');

        // Allow printing without running the
        // original document's scripts.

        frame.setAttribute(
            'sandbox',
            'allow-same-origin allow-modals'
        );

        frame.style.cssText=`
            position:fixed;
            left:-12000px;
            top:0;
            width:${url.searchParams.get('width')}mm;
            height:1000px;
            border:0;
            pointer-events:none;
            background:#fff;
        `;

        job.timer=setTimeout(()=>{

            if(!job.invoked){

                fail(
                    job,
                    'استغرق تجهيز الفاتورة وقتًا طويلًا. يمكنك فتحها يدويًا.'
                );
            }

        },30000);

        frame.addEventListener('load',async()=>{

            if(active!==job||job.invoked)return;

            try{

                const win=frame.contentWindow;
                const doc=frame.contentDocument;

                if(!win||!doc){

                    throw new Error(
                        'PRINT_FRAME_UNAVAILABLE'
                    );
                }

                if(!doc.querySelector(
                    '[data-document="invoice"]'
                )){

                    throw new Error(
                        'PRINT_DOCUMENT_NOT_READY'
                    );
                }

                await(doc.fonts?.ready||Promise.resolve());

                await Promise.all(
                    Array.from(doc.images).map(img=>

                        img.decode
                            ?img.decode().catch(()=>{})
                            :Promise.resolve()

                    )
                );

                if(active!==job||job.invoked)return;

                clearTimeout(job.timer);

                job.invoked=true;

                win.addEventListener(
                    'afterprint',
                    ()=>finish(job),
                    {once:true}
                );

                clearNotice();

                // One print invocation only.

                win.focus();
                win.print();

                // Never report a successful physical print:
                // afterprint also fires when the user cancels.

                if(active===job){

                    job.timer=setTimeout(()=>{

                        if(active===job){

                            fail(
                                job,
                                'لم يصل تأكيد انتهاء نافذة الطباعة. تحقق منها قبل إعادة المحاولة.'
                            );
                        }

                    },120000);
                }

            }catch(error){

                fail(
                    job,
                    'تعذر تشغيل نافذة الطباعة. يمكنك طباعة الفاتورة يدويًا.',
                    error
                );
            }

        },{once:true});

        frame.srcdoc=html;

        document.body.appendChild(frame);
    }

    // Intercept only customer invoice reprints.
    // Do not intercept checkout, kitchen or table printing.

    window.addEventListener('click',event=>{

        if(event.button!==0
            ||event.ctrlKey
            ||event.shiftKey
            ||event.altKey
            ||event.metaKey)return;

        const link=event.target.closest(
            'a.rb-reprint-link, a[data-pos-print]'
        );

        if(!link)return;

        let url;

        try{

            url=receiptUrl(link.href);

        }catch(error){

            return;
        }

        if(!url)return;

        event.preventDefault();
        event.stopImmediatePropagation();

        printInvoice(url);

    },true);

})();


</script>




@endcan



{{-- TISH-POS-ORDER-POPUP-V40.3 --}}

<style>

#tishPosOrderPopupV403 {
    position: fixed;
    inset: 0;
    margin: auto;
    width: min(1120px, 94vw);
    height: min(850px, 92dvh);
    max-width: 94vw;
    max-height: 92dvh;
    padding: 0;
    border: 1px solid #eadce2;
    border-radius: 18px;
    background: #fff;
    color: #38232c;
    box-shadow: 0 24px 85px #27101955;
    overflow: hidden;
    direction: rtl;
    font-family: inherit;
}

#tishPosOrderPopupV403:not([open]) {
    display: none;
}

#tishPosOrderPopupV403[open] {
    display: flex;
    flex-direction: column;
    animation: tishOrderPopupEnter403 .18s ease-out;
}

#tishPosOrderPopupV403::backdrop {
    background: rgba(37,12,23,.58);
    backdrop-filter: blur(3px);
}

@keyframes tishOrderPopupEnter403 {
    from {
        opacity: 0;
        transform: translateY(12px) scale(.985);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

#tishPosOrderPopupV403 .t403-header {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 15px 18px;
    background: #98143c;
    color: white;
}

#tishPosOrderPopupV403 .t403-header h2 {
    margin: 0;
    color: white;
    font-size: 18px;
    font-weight: 850;
}

#tishPosOrderPopupV403 .t403-header small {
    display: block;
    margin-top: 3px;
    color: #ffe6ed;
    font-size: 11px;
}

#tishPosOrderPopupV403 .t403-tools {
    display: flex;
    align-items: center;
    gap: 7px;
}

#tishPosOrderPopupV403 .t403-header button {
    min-height: 38px;
    padding: 7px 12px;
    border: 1px solid #ffffff55;
    background: #ffffff14;
    color: #fff;
    border-radius: 8px;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}

#tishPosOrderPopupV403 .t403-close {
    width: 38px;
    font-size: 22px !important;
    padding: 0 !important;
}

#tishPosOrderPopupV403 .t403-body {
    position: relative;
    flex: 1 1 0;
    min-height: 0;
    overflow: hidden;
    background: #f8f4f5;
}

#tishPosOrderPopupV403 iframe {
    display: block;
    width: 100%;
    height: 100%;
    border: 0;
    background: #f8f4f5;
}

#tishPosOrderPopupV403 .t403-status {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: grid;
    place-content: center;
    text-align: center;
    padding: 24px;
    background: #fff;
    color: #98143c;
    font-weight: 750;
}

#tishPosOrderPopupV403 .t403-status[hidden] {
    display: none;
}

#tishPosOrderPopupV403 .t403-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 15px;
    border-top: 1px solid #eadce2;
    background: #fff;
    color: #85737b;
    font-size: 11px;
}

@media(max-width:700px) {

    #tishPosOrderPopupV403 {
        width: 100vw;
        max-width: 100vw;
        height: 100dvh;
        max-height: 100dvh;
        border-radius: 0;
        border: 0;
    }

    #tishPosOrderPopupV403 .t403-header {
        padding: 12px;
    }

    #tishPosOrderPopupV403 .t403-header h2 {
        font-size: 16px;
    }
}

@media(prefers-reduced-motion:reduce) {
    #tishPosOrderPopupV403[open] {
        animation: none;
    }
}

@media print {
    #tishPosOrderPopupV403 {
        display: none !important;
    }
}

</style>


<style>
/* TISH-DIRECT-CANCEL-WINDOW-V1 */

#tishPosOrderPopupV403[data-cancel-only="true"] {
    width: min(440px, calc(100vw - 24px)) !important;
    max-width: calc(100vw - 24px) !important;
    height: min(720px, calc(100dvh - 24px)) !important;
    max-height: calc(100dvh - 24px) !important;
    overflow: hidden !important;
}

#tishPosOrderPopupV403[data-cancel-only="true"]
.t403-body {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow: hidden !important;
}

#tishPosOrderPopupV403[data-cancel-only="true"]
iframe {
    width: 100% !important;
    height: 100% !important;
    border: 0 !important;
}

#tishPosOrderPopupV403[data-cancel-only="true"]
[data-t403-home],
#tishPosOrderPopupV403[data-cancel-only="true"]
.t403-footer {
    display: none !important;
}
</style>
<script>

(function () {

    'use strict';

    const id = 'tishPosOrderPopupV403';

    function boot() {

        if (document.getElementById(id)) return;

        // Create a single native modal in the browser's
        // top layer, above the existing orders drawer.

        const dialog = document.createElement('dialog');

        dialog.id = id;

        dialog.setAttribute(
            'aria-labelledby',
            'tishPosOrderPopupTitleV403'
        );

        dialog.innerHTML = `
            <div class="t403-header">

                <div>
                    <h2 id="tishPosOrderPopupTitleV403">
                        إدارة الطلب
                    </h2>

                    <small>
                        TISH — نقطة البيع
                    </small>
                </div>

                <div class="t403-tools">

                    <button type="button" data-t403-home>
                        بداية النافذة
                    </button>

                    <button type="button"
                            class="t403-close"
                            data-t403-close
                            aria-label="إغلاق">×</button>

                </div>
            </div>

            <div class="t403-body">

                <div class="t403-status" role="status">
                    جاري تحميل بيانات الطلب...
                </div>

                <iframe
                    title="إدارة الطلب"
                    sandbox="allow-same-origin allow-scripts allow-forms allow-modals allow-downloads"
                    referrerpolicy="same-origin">
                </iframe>

            </div>

            <div class="t403-footer">

                <span>
                    تبقى سلة الكاشير والمسودات محفوظة.
                </span>

                <span>
                    TISH POS
                </span>

            </div>
        `;

        document.body.appendChild(dialog);

        const frame = dialog.querySelector('iframe');

        const status = dialog.querySelector(
            '.t403-status'
        );

        const title = dialog.querySelector(
            'h2'
        );

        let originalUrl = null;
        let opener = null;
        let dirty = false;
        let submitting = false;
        let loadingTimer = null;

        function safeUrl(raw, base) {

            try {

                const url = new URL(
                    raw, base || location.href
                );

                return url.origin === location.origin
                    ? url
                    : null;

            } catch (_) {

                return null;
            }
        }

        // TISH-TABLE-POPUP-V40.3.1

        function isTableAccount(url) {

            if (!url) return false;

            return /^\/restaurant\/pos\/(?:tables|dining-groups)\/\d+\/account(?:\/print)?\/?$/
                .test(url.pathname)
                || /^\/restaurant\/tables\/\d+\/account(?:\/print)?\/?$/
                    .test(url.pathname)
                || /^\/restaurant\/tables\/groups\/\d+(?:\/print)?\/?$/
                    .test(url.pathname);
        }

        function isOrderPage(url) {

            if (!url) return false;

            return isTableAccount(url)
                || /^\/orders\/\d+(?:\/(?:edit|delivery-correction))?\/?$/
                    .test(url.pathname);
        }

        function isCashier(url) {

            return url
                && /^\/restaurant\/pos\/?$/
                    .test(url.pathname);
        }

        function isRelatedPage(url) {

            if (!url) return false;

            return isOrderPage(url)
                || /^\/orders\/?$/.test(url.pathname)
                || /^\/(?:finance\/)?invoices\/\d+(?:\/[^/]+)?\/?$/
                    .test(url.pathname)
                || /^\/(?:finance\/)?payments(?:\/.*)?$/
                    .test(url.pathname)
                || /^\/kitchen\/tickets(?:\/.*)?$/
                    .test(url.pathname)
                || /^\/restaurant\/pos\/orders\/\d+\/(?:invoice-print|kitchen-print)\/?$/
                    .test(url.pathname);
        }

        function clearTimer() {

            if (loadingTimer) {

                clearTimeout(loadingTimer);

                loadingTimer = null;
            }
        }

        function showStatus(message) {

            status.textContent = message;

            status.hidden = false;
        }

        function startLoading() {

            clearTimer();

            showStatus(
                'جاري تحميل بيانات الطلب...'
            );

            loadingTimer = setTimeout(function () {

                showStatus(
                    'تعذر إكمال تحميل النافذة. يمكنك إغلاقها والعودة للكاشير.'
                );

            }, 30000);
        }

        async function canLeave() {

            if (submitting) {

                if (dialog.dataset.cancelOnly === 'true') {
                    return false;
                }

                return await window.tishPosAsk(
                    'عملية الحفظ قد تكون قيد التنفيذ. هل تريد إغلاق النافذة؟ تحقق من الطلب قبل إعادة المحاولة.'
                );
            }

            if (dirty) {

                return await window.tishPosAsk(
                    'هناك تعديلات قد تكون غير محفوظة. هل تريد المتابعة؟'
                );
            }

            return true;
        }

        async function closePopup() {

            if (!dialog.open) return;

            if (!await canLeave()) return;

            if (dialog.open) dialog.close();
        }

        function openPopup(url, source) {

            // TISH-FAST-TABLE-ROUTER-V40.3.3

            if (
                typeof window.tishOpenTableAccountV4033 === 'function'
                && window.tishOpenTableAccountV4033(url, source)
            ) {
                return;
            }



            // TISH-DIRECT-CANCEL-FOCUS-V1
            dialog.dataset.cancelOnly = String(
                url.searchParams.get('pos_cancel') === '1'
                && /^\/orders\/\d+\/?$/.test(url.pathname)
            );
            originalUrl = url.href;
            opener = source || null;

            dirty = false;
            submitting = false;

            title.textContent = isTableAccount(url)
                ? 'كشف حساب الطاولة'
                : url.pathname.includes('delivery-correction')
                    ? 'تعديل ومتابعة الطلب'
                    : 'إدارة الطلب';

            startLoading();

            frame.style.visibility =
                dialog.dataset.cancelOnly === 'true'
                    ? 'hidden' : 'visible';

            frame.src = url.href;

            if (!dialog.open) {
                dialog.showModal();
            }
        }

        // Capture only order-management links.
        // Printing, append, transfer and payment
        // buttons already using native POS modals
        // retain their existing handlers.

        window.addEventListener(
            'click',
            function (event) {

                if (!(event.target instanceof Element)) {
                    return;
                }

                const link = event.target.closest('a[href]');

                if (!link) return;

                if (
                    link.matches(
                        '[data-pos-print], .rb-reprint-link'
                    )
                ) return;

                
const url = safeUrl(link.href);

                // TISH-DIRECT-CANCEL-V50965
                if (
                    link.hasAttribute(
                        'data-tish-direct-cancel'
                    )
                    && url
                    && isOrderPage(url)
                ) {
                    event.preventDefault();
                    event.stopImmediatePropagation();

                    url.searchParams.set(
                        'pos_cancel','1'
                    );

                    openPopup(url,link);
                    title.textContent =
                        'إلغاء الطلب بالكامل';

                    return;
                }

                // Unpaid orders open in the cart instead of this window.
                if (!isOrderPage(url) || link.dataset.unifiedEditUrl) return;


                event.preventDefault();
                event.stopImmediatePropagation();

                openPopup(url,link);
            },
            true
        );

        // Close controls.

        dialog.querySelector('[data-t403-close]')
            .addEventListener('click',closePopup);

        dialog.addEventListener(
            'cancel',
            function (event) {

                event.preventDefault();

                closePopup();
            }
        );

        dialog.querySelector('[data-t403-home]')
            .addEventListener('click',async function () {

                if (!originalUrl || !await canLeave()) return;

                dirty = false;
                submitting = false;

                startLoading();

                frame.src = originalUrl;
            });

        // Adapt the actual existing order pages
        // to a compact embedded layout.

        frame.addEventListener('load',function () {

            if (!dialog.open) return;

            clearTimer();

            try {

                const doc = frame.contentDocument;

                if (!doc || !doc.body) {

                    showStatus(
                        'المتصفح منع عرض الصفحة داخل النافذة.'
                    );

                    return;
                }

                const current = safeUrl(
                    frame.contentWindow.location.href
                );

                if (!current) {

                    showStatus(
                        'تعذر فتح هذه الصفحة داخل الكاشير.'
                    );

                    return;
                }

                if (isCashier(current)) {

                    dirty = false;
                    submitting = false;

                    dialog.close();

                    return;
                }

                if (
                    /^\/login(?:\/|$)/.test(
                        current.pathname
                    )
                ) {

                    showStatus(
                        'انتهت جلسة تسجيل الدخول. أغلق النافذة وتحقق من تسجيل الدخول.'
                    );

                    return;
                }

                if (!isRelatedPage(current)) {

                    // Mostly a refused action: its address is not a page of the order.
                    showStatus(
                        /^\/orders\/\d+\//.test(current.pathname)
                            ? 'لم تكتمل العملية. اضغط «بداية النافذة» للرجوع إلى الطلب والتأكد من حالته.'
                            : 'هذه الصفحة ليست ضمن إدارة الطلب. اضغط «بداية النافذة» للرجوع إلى الطلب.'
                    );

                    return;
                }

                status.hidden = true;

                submitting = false;
                dirty = false;

                // Accepted in this window: the page says so once, right after it.
                const accepted = doc.querySelector('template[data-accepted-order-prints]');
                if (accepted) {
                    window.dispatchEvent(new CustomEvent('tish:order-accepted', {
                        detail: {urls: JSON.parse(accepted.dataset.acceptedOrderPrints)}
                    }));
                }

                // Only hide administrative chrome
                // inside this iframe, not the main POS.

                const style = doc.createElement('style');

                style.id = 't403-embedded-layout';

                style.textContent = `
                    @media screen {

                        .dahab-sidebar,
                        .dahab-topbar,
                        .sidebar-overlay {
                            display: none !important;
                        }

                        .dahab-main {
                            margin: 0 !important;
                            margin-inline: 0 !important;
                            width: 100% !important;
                            max-width: 100% !important;
                            min-width: 0 !important;
                        }

                        .dahab-content {
                            padding: 14px !important;
                        }

                        html,body {
                            min-width: 0 !important;
                            overflow-x: hidden !important;
                        }

                        body > .wrap {
                            max-width: 900px !important;
                        }
                    }

                    @media(max-width:600px) {
                        body {
                            padding: 8px !important;
                        }
                    }
                `;

                doc.head.appendChild(style);

                if (dialog.dataset.cancelOnly === 'true') {
                    const modal = doc.getElementById('cancelOrderModal');

                    if (!modal || !modal.querySelector('form')) {
                        frame.style.visibility = 'hidden';
                        showStatus(
                            'نموذج الإلغاء غير متاح. تحقق من حالة الطلب وصلاحيات الإلغاء.'
                        );
                        return;
                    }

                    // Preserve the original form and its handlers.
                    doc.body.appendChild(modal);

                    modal.classList.add('is-open');
                    modal.setAttribute('aria-hidden','false');

                    const cancelStyle = doc.createElement('style');
                    cancelStyle.textContent = `
                        html, body {
                            margin: 0 !important;
                            padding: 0 !important;
                            height: 100% !important;
                            overflow: hidden !important;
                            background: #fff !important;
                        }

                        body > :not(#cancelOrderModal) {
                            display: none !important;
                        }

                        #cancelOrderModal {
                            display: flex !important;
                            position: fixed !important;
                            inset: 0 !important;
                            padding: 0 !important;
                            margin: 0 !important;
                            background: #fff !important;
                            align-items: stretch !important;
                            justify-content: stretch !important;
                            overflow: hidden !important;
                        }

                        #cancelOrderModal .order-modal-dialog {
                            display: flex !important;
                            flex-direction: column !important;
                            width: 100% !important;
                            max-width: none !important;
                            height: 100% !important;
                            max-height: none !important;
                            min-height: 0 !important;
                            margin: 0 !important;
                            border: 0 !important;
                            border-radius: 0 !important;
                            box-shadow: none !important;
                            overflow: hidden !important;
                            transform: none !important;
                            box-sizing: border-box !important;
                        }

                        #cancelOrderModal .order-modal-header {
                            flex: 0 0 auto !important;
                            padding: 12px 16px !important;
                        }

                        #cancelOrderModal .order-current-box {
                            flex: 0 0 auto !important;
                            margin: 6px 16px !important;
                            padding: 8px 12px !important;
                        }

                        #cancelOrderModal form {
                            display: flex !important;
                            flex-direction: column !important;
                            flex: 1 1 auto !important;
                            min-height: 0 !important;
                            margin: 0 !important;
                            overflow: hidden !important;
                        }

                        #cancelOrderModal .order-modal-body {
                            flex: 1 1 auto !important;
                            min-height: 0 !important;
                            max-height: none !important;
                            overflow-y: auto !important;
                            padding: 10px 16px !important;
                            overscroll-behavior: contain;
                        }

                        #cancelOrderModal .form-group {
                            margin-bottom: 10px !important;
                        }

                        #cancelOrderModal textarea {
                            min-height: 64px !important;
                            height: 64px !important;
                            resize: vertical;
                        }

                        #cancelOrderModal .form-select {
                            width: 100% !important;
                            min-height: 36px !important;
                        }

                        #cancelOrderModal .order-modal-footer {
                            flex: 0 0 auto !important;
                            position: static !important;
                            display: flex !important;
                            gap: 10px !important;
                            padding: 12px 16px !important;
                            background: #fff !important;
                            border-top: 1px solid #e2e8f0 !important;
                        }

                        #cancelOrderModal .order-modal-footer button {
                            min-height: 42px !important;
                            flex: 1 !important;
                        }

                        #cancelOrderModal .order-modal-footer
                        button[type="submit"] {
                            flex: 2 !important;
                        }
                    `;



                    /* TISH-AUTO-CANCEL-UI-V1 */

                    const cancelForm = modal.querySelector('form');
                    const stockSelect = cancelForm.querySelector(
                        '[name="stock_disposition"]'
                    );

                    if (stockSelect) {
                        const group = stockSelect.closest('.form-group');

                        const automatic = doc.createElement('input');
                        automatic.type = 'hidden';
                        automatic.name = 'stock_disposition';
                        automatic.value = 'auto';

                        stockSelect.disabled = true;

                        if (group) {
                            group.style.setProperty(
                                'display','none','important'
                            );
                        } else {
                            stockSelect.hidden = true;
                        }

                        cancelForm.appendChild(automatic);

                        cancelForm.querySelectorAll(
                            '[name^="line_dispositions"]'
                        ).forEach(field => {
                            field.disabled = true;
                            field.required = false;
                        });

                        const lines = modal.querySelector(
                            '#lineStockDispositions'
                        );

                        if (lines) {
                            lines.hidden = true;
                            lines.style.setProperty(
                                'display','none','important'
                            );
                        }

                        const note = doc.createElement('div');
                        note.textContent =
                            'تتم معالجة إرجاع المخزون تلقائياً حسب حالة التحضير.';
                        note.style.cssText =
                            'font-size:12px;color:#475569;line-height:1.6;padding:8px 0';

                        modal.querySelector(
                            '.order-modal-body'
                        ).appendChild(note);
                    }

                    cancelStyle.textContent += `
                        #cancelOrderModal .order-modal-eyebrow,
                        #cancelOrderModal .order-modal-header h3,
                        #cancelOrderModal .order-modal-close {
                            display:none !important;
                        }

                        #cancelOrderModal .order-modal-header {
                            padding:8px 12px !important;
                        }

                        #cancelOrderModal .order-modal-body {
                            display:flex !important;
                            flex-direction:column !important;
                            justify-content:flex-start !important;
                            gap:8px !important;
                            padding:8px 12px !important;
                        }

                        #cancelOrderModal .form-group {
                            flex:0 0 auto !important;
                            margin:0 !important;
                        }

                        #cancelOrderModal textarea {
                            height:64px !important;
                            min-height:64px !important;
                        }

                        #cancelOrderModal .order-modal-footer {
                            padding:8px 12px !important;
                        }
                    `;

                    doc.head.appendChild(cancelStyle);

                    dialog.style.setProperty(
                        'height',
                        modal.querySelector('#cancelRefund')
                            ? 'min(590px, calc(100dvh - 24px))'
                            : 'min(420px, calc(100dvh - 24px))',
                        'important'
                    );




                    /* TISH-DIRECT-AUTO-CANCEL-SUBMIT-V1 */

                    const cancelError = doc.createElement('div');

                    cancelError.setAttribute('role','alert');
                    cancelError.style.cssText =
                        'flex:0 0 auto;padding:0 12px 8px;color:#b91c1c;font-size:13px;font-weight:700;white-space:pre-line';

                    // Above the buttons, never below the visible part of the form.
                    modal.querySelector(
                        '.order-modal-footer'
                    ).before(cancelError);

                    let cancelSending = false;
                    let cancelBlocked = false;

                    cancelForm.addEventListener('submit', async function(event) {
                        event.preventDefault();
                        event.stopImmediatePropagation();

                        if (cancelSending || cancelBlocked) return;

                        const reason = cancelForm.querySelector(
                            '[name="cancellation_reason"]'
                        );

                        reason.value = reason.value.trim();

                        if (reason.value.length < 5 || reason.value.length > 500) {
                            cancelError.textContent =
                                'سبب الإلغاء يجب أن يكون بين 5 و500 حرف.';
                            return;
                        }

                        const endpoint = new URL(
                            cancelForm.action, doc.location.href
                        );

                        const expected = new URL(originalUrl);

                        const orderMatch = expected.pathname.match(
                            /^[/]orders[/]([0-9]+)[/]?$/
                        );

                        if (
                            endpoint.origin !== window.location.origin ||
                            !orderMatch ||
                            endpoint.pathname.replace(/[/]$/, '') !==
                                '/orders/' + orderMatch[1] + '/cancel'
                        ) {
                            cancelError.textContent =
                                'مسار الإلغاء غير صالح.';
                            return;
                        }

                        const payload = new FormData(cancelForm);

                        if (stockSelect) {
                            payload.set('stock_disposition','auto');
                        }

                        const buttons = Array.from(
                            cancelForm.querySelectorAll('button')
                        );

                        cancelSending = true;
                        submitting = true;
                        cancelError.textContent = '';

                        buttons.forEach(button => button.disabled = true);

                        try {
                            const response = await fetch(endpoint.href, {
                                method:'POST',
                                credentials:'same-origin',
                                redirect:'error',
                                headers:{
                                    Accept:'application/json',
                                    'X-Requested-With':'XMLHttpRequest'
                                },
                                body:payload
                            });

                            const json = await response.json();

                            if (!response.ok) {
                                cancelBlocked = ![403,422].includes(
                                    response.status
                                );

                                throw Error(
                                    Object.values(json.errors || {})
                                        .flat().join(' / ') ||
                                    json.message ||
                                    'تعذر إلغاء الطلب.'
                                );
                            }

                            if (
                                json.ok !== true ||
                                Number(json.order_id) !== Number(orderMatch[1]) ||
                                json.status !== 'cancelled'
                            ) {
                                cancelBlocked = true;
                                throw Error('تعذر التحقق من نتيجة الإلغاء.');
                            }

                            dirty = false;
                            submitting = false;

                            dialog.close();

                        } catch(error) {
                            if (error instanceof TypeError ||
                                error instanceof SyntaxError) {
                                cancelBlocked = true;
                            }

                            cancelError.textContent =
                                (error.message || 'تعذر تأكيد النتيجة.') +
                                (cancelBlocked
                                    ? ' — حدّث الطلب قبل إعادة المحاولة.'
                                    : '');

                        } finally {
                            cancelSending = false;
                            submitting = false;

                            buttons.forEach(button => {
                                button.disabled =
                                    cancelBlocked &&
                                    button.type === 'submit';
                            });
                        }

                    }, true);

                    modal.addEventListener('click', function(event) {
                        const button = event.target.closest('button');

                        if (button && (
                            button.matches('.order-modal-close')
                            || button.matches('.order-modal-footer button[type="button"]')
                        )) {
                            event.preventDefault();
                            event.stopImmediatePropagation();
                            closePopup();
                        }
                    }, true);

                    frame.style.visibility = 'visible';
                }

                doc.addEventListener(
                    'input',
                    function (event) {

                        if (
                            event.target.closest('form')
                        ) {
                            dirty = true;
                        }
                    },
                    true
                );

                doc.addEventListener(
                    'change',
                    function (event) {

                        if (
                            event.target.closest('form')
                        ) {
                            dirty = true;
                        }
                    },
                    true
                );

                // Keep supported internal navigation
                // in this same modal.

                doc.addEventListener(
                    'click',
                    function (event) {

                        const link = event.target.closest?.(
                            'a[href]'
                        );

                        if (!link) return;

                        const url = safeUrl(
                            link.href,
                            current.href
                        );

                        if (
                            isCashier(url)
                            || (url && /^\/restaurant\/tables\/?$/.test(url.pathname))
                        ) {

                            event.preventDefault();
                            event.stopImmediatePropagation();

                            closePopup();

                            return;
                        }

                        if (!isRelatedPage(url)) {

                            event.preventDefault();

                            if (
                                link.getAttribute('href')
                                    ?.startsWith('#')
                            ) {

                                try {

                                    const node =
                                        doc.getElementById(
                                            link.hash.slice(1)
                                        );

                                    node?.scrollIntoView();

                                } catch (_) {}

                                return;
                            }

                            frame.contentWindow.alert(
                                'هذه الوظيفة خارج إدارة الطلب الحالية.'
                            );

                            return;
                        }

                        if (dirty) {

                            // The answer arrives later, so hold the link
                            // and follow it only after an approval.
                            event.preventDefault();

                            void canLeave().then(leave => {
                                if (!leave) return;
                                dirty = false;
                                frame.contentWindow.location.assign(link.href);
                            });

                            return;
                        }

                        // Preserve links and native form
                        // navigation within this frame.

                        link.target = '_self';
                    },
                    true
                );

                doc.addEventListener(
                    'submit',
                    function (event) {

                        const form = event.target;

                        form.target = '_self';

                        // Check after existing submit
                        // handlers have had a chance to
                        // cancel the submission.

                        queueMicrotask(function () {

                            if (!event.defaultPrevented) {
                                submitting = true;
                            }
                        });
                    },
                    true
                );

            } catch (error) {

                console.warn(
                    'TISH embedded order page',
                    error
                );

                showStatus(
                    'تعذر عرض الصفحة داخل النافذة. أغلقها وتحقق من الاتصال.'
                );
            }
        });

        dialog.addEventListener(
            'close',
            function () {

                clearTimer();

                originalUrl = null;
                dirty = false;
                submitting = false;

                frame.src = 'about:blank';
                frame.style.visibility = 'visible';
                dialog.style.removeProperty('height');
                delete dialog.dataset.cancelOnly;

                const previous = opener;

                opener = null;

                if (previous?.isConnected) {

                    previous.focus({
                        preventScroll:true
                    });
                }

                window.dispatchEvent(
                    new CustomEvent(
                        'tish:order-popup-closed'
                    )
                );
            }
        );

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            boot,
            {once:true}
        );

    } else {

        boot();
    }

})();

</script>

@include('restaurant.pos.partials.table-center-v4032')

@include('restaurant.pos.partials.kitchen-ready-alerts')
@endsection





<style id="tish-final-drawer-v50964">

/* TISH-FINAL-ORDER-CARDS-V50964 */

#rbOrdersDrawer {
    width:min(510px,100vw)!important;
    max-width:100vw!important;
    box-sizing:border-box!important;
}

#rbOrdersDrawer .rb-drawer-head {
    padding:15px 18px!important;
}

#rbOrdersDrawer .rb-drawer-head h3 {
    font-size:20px!important;
    font-weight:800!important;
}

#rbOrdersDrawer .rb-drawer-search {
    padding:10px 14px!important;
}

#rbDrawerSearchInput {
    font-size:14px!important;
}

@media(max-width:600px) {

    #rbOrdersDrawer {
        width:100vw!important;
        max-width:100vw!important;
    }

    #rbOrdersDrawer .rb-drawer-head {
        padding:12px 14px!important;
    }
}

</style>

