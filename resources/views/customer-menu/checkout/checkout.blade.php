


@php
    $menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'];
@endphp
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Checkout' : 'إتمام الطلب' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-checkout-paper.css') }}?v=7">
@include('customer-menu.partials.pwa-head')
@include('customer-menu.partials.css', ['bundle' => 'cart-fixes'])
<style>
/* Table is selected once per customer browser visit, with cashier correction later. */
.table-once-hint{margin:10px 0 0;padding:10px 13px;border-radius:11px;border:1px solid #efc6cd;background:#fff7f8;color:#5b1420;font-size:.86rem;line-height:1.7}
.table-card.table-once-locked:not(.selected){opacity:.43;pointer-events:none}
.table-card.selected.table-once-locked{outline:3px solid #c7102b;outline-offset:2px}
</style>


<style>
/* TISH-VEHICLE-EXACT-PAPER-V3 - PATH FIX */
body.tish-paper.tish-checkout-page #checkoutForm #vehicleField[hidden] {
    display: none !important;
}

body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input {
    display: block !important;
    box-sizing: border-box !important;
    width: 100% !important;
    min-width: 0 !important;
    min-height: 60px !important;
    height: 60px !important;
    padding: 12px 17px 15px !important;
    margin: 0 !important;
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    appearance: none !important;

    background-color: transparent !important;
    background-image: url('/assets/tish-paper/light-1/category-ivory.webp') !important;
    background-position: center !important;
    background-size: 100% 100% !important;
    background-repeat: no-repeat !important;

    color: #252525 !important;
    font-family: inherit !important;
    font-size: 16px !important;
    font-weight: 800 !important;
}

body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input::placeholder {
    color: #71665d !important;
    opacity: 1 !important;
}

body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input:focus {
    outline: 2px solid #a91f17 !important;
    outline-offset: 2px;
}
</style>


<style>
/* TISH-VEHICLE-NO-RED-BOX-V1 */
body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input,
body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input:focus,
body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input:focus-visible,
body.tish-paper.tish-checkout-page #checkoutForm #vehicleField input:invalid {
    border: 0 !important;
    outline: none !important;
    box-shadow: none !important;
}
</style>


<style>
/* TISH-CHECKOUT-PAPER-V8 */

body.tish-checkout-page .menu-area {
    padding-bottom:32px !important;
}

/* Remove the duplicate rounded product container */

body.tish-checkout-page #summaryItems .cart-row {
    display:grid !important;
    grid-template-columns:56px minmax(0,1fr) auto !important;
    align-items:center !important;
    gap:12px !important;
    padding:18px 16px !important;
    min-height:88px !important;

    border:0 !important;
    border-radius:0 !important;
    box-shadow:none !important;

    background:transparent
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat !important;
}

body.tish-checkout-page #summaryItems .cart-row::before,
body.tish-checkout-page #summaryItems .cart-row::after {
    content:none !important;
    display:none !important;
}

body.tish-checkout-page #summaryItems .cart-thumb {
    width:56px !important;
    height:56px !important;
    padding:0 !important;
    border:0 !important;
    border-radius:0 !important;
    box-shadow:none !important;
    background:transparent !important;
    overflow:hidden !important;
}

body.tish-checkout-page #summaryItems .cart-thumb img {
    width:100% !important;
    height:100% !important;
    object-fit:contain !important;
    border-radius:0 !important;
}

body.tish-checkout-page #summaryItems .row-copy {
    min-width:0;
    overflow-wrap:anywhere;
}

body.tish-checkout-page #summaryItems .row-copy strong {
    font-size:1rem !important;
    line-height:1.4 !important;
}

body.tish-checkout-page .cart-line-meta {
    color:#a91c13 !important;
    font-weight:800 !important;
}

body.tish-checkout-page .cart-line-total {
    color:#a91c13 !important;
    white-space:nowrap;
    font-size:1rem !important;
}

/* Paper preparation estimate */

body.tish-checkout-page #etaBanner:not([hidden]) {
    display:flex !important;
    align-items:center;
    gap:10px;
    border:0 !important;
    border-radius:0 !important;
    box-shadow:none !important;
    padding:18px 16px !important;

    background:transparent
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat !important;

    color:#a91c13 !important;
    font-size:.9rem !important;
    font-weight:800 !important;
}

body.tish-checkout-page #etaBanner[hidden] {
    display:none !important;
}

/* Total paper ticket */

body.tish-checkout-page .order-summary .cart-total {
    display:flex !important;
    justify-content:space-between !important;
    align-items:center !important;
    gap:10px;

    margin-top:18px !important;
    padding:22px 20px !important;
    border:0 !important;
    border-radius:0 !important;

    background:transparent
        url('/assets/tish-paper/light-1/price-ticket.webp')
        center/100% 100% no-repeat !important;
}

body.tish-checkout-page .order-summary .cart-total span {
    color:#fff5e5 !important;
    font-size:1.3rem !important;
    font-weight:900 !important;
}

body.tish-checkout-page #summaryTotal {
    white-space:nowrap;
}

body.tish-checkout-page .checkout-install {
    display:none !important;
}

@media(max-width:380px) {
    body.tish-checkout-page #summaryItems .cart-row {
        grid-template-columns:42px minmax(0,1fr) auto !important;
        gap:8px !important;
        padding:14px 10px !important;
    }

    body.tish-checkout-page #summaryItems .cart-thumb {
        width:42px !important;
        height:42px !important;
    }

    body.tish-checkout-page .cart-line-total {
        font-size:.88rem !important;
    }
}
</style>

</head>
<body class="crisp-customer-menu tish-paper tish-checkout-page">
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['pageTitle' => 'إتمام الطلب', 'pageSubtitle' => $location->name, 'backUrl' => route('customer-menu.cart', $location->code)])

<main class="menu-area">
 <div class="shell">
  <form id="checkoutForm" enctype="multipart/form-data" novalidate>
   <input type="hidden" name="qr_token" value="{{ $tableQrToken ?? '' }}">
   <section class="checkout-sheet checkout-details" aria-labelledby="checkoutDetailsTitle">
   <h2 id="checkoutDetailsTitle">بيانات الطلب</h2>
   <div class="checkout-grid">
    <label class="full" id="checkoutServiceFallback">نوع الطلب
     <select name="service_type" id="serviceType" required>
      @foreach(($serviceOptions ?? []) as $option)
       <option value="{{ $option['value'] ?? $option }}">{{ $option['label'] ?? $option }}</option>
      @endforeach
     </select>
    </label>
    <div class="full checkout-service-picker" id="checkoutServicePicker" role="group" aria-labelledby="checkoutServiceTitle" hidden>
     <span id="checkoutServiceTitle">نوع الطلب</span>
     <div class="checkout-service-options">
      @foreach(($serviceOptions ?? []) as $option)
       @php
           $serviceValue = $option['value'] ?? $option;
       @endphp
       <button class="checkout-paper-choice" type="button" data-service-choice="{{ $serviceValue }}" aria-pressed="false">
        <i class="fa-solid {{ match($serviceValue) { 'dine_in' => 'fa-utensils', 'delivery' => 'fa-motorcycle', 'outdoor' => 'fa-car-side', default => 'fa-bag-shopping' } }}" aria-hidden="true"></i>
        <span>{{ $option['label'] ?? $option }}</span>
       </button>
      @endforeach
     </div>
    </div>
    <label>الاسم<input name="name" autocomplete="name" required maxlength="120"></label>
    <label>رقم الجوال<input name="phone" type="tel" autocomplete="tel" required maxlength="20" inputmode="tel" dir="ltr"></label>
    <p class="full checkout-saved" id="savedDetails" hidden><span>اسمك ورقمك محفوظان على هذا الجهاز.</span> <button type="button" id="forgetDetails">مسح</button></p>
    {{-- TISH-QR-CONTEXT-V5072 --}}
    @if($selectedTable ?? null)
    <div class="full" style="margin-block:8px;padding:10px;border:1px solid #d5bd98;border-radius:8px">
        <strong>{{ \App\Support\CustomerMenuLanguage::current() === 'en' ? 'Your table: ' : 'طاولتك: ' }}{{ $selectedTable['name'] }}</strong>
        <a href="{{ route('customer-menu.show', ['location' => $location->code, 'leave_table' => 1]) }}" style="display:block;margin-top:6px;text-decoration:underline">
            {{ \App\Support\CustomerMenuLanguage::current() === 'en' ? 'Leave table mode' : 'الخروج من وضع الطاولة' }}
        </a>
    </div>
    @endif
    <div id="tableField" class="full" role="group" aria-labelledby="checkoutTableTitle" hidden>
     {{-- TISH-QR-CHECKOUT-LOCK-V2 --}}
      <span id="checkoutTableTitle">
       @if($selectedTable ?? null)
        طاولتك: {{ $selectedTable['name'] }}
       @else
        الطلب من الطاولة يتطلب مسح QR
       @endif
      </span>
     <div class="table-legend">
      <span><span class="dot" style="background:#22a35c"></span> متاحة</span>
      <span><span class="dot" style="background:#d64545"></span> مشغولة</span>
     </div>
     <div class="table-grid" id="tableGrid" style="display:none!important">
      @forelse(($tables ?? []) as $table)
       @php
           $isAvailable = (bool) ($table['available'] ?? true);
       @endphp
       <button type="button"
               class="table-card {{ $isAvailable ? 'available' : 'occupied' }}"
               data-table-id="{{ $table['id'] }}" aria-pressed="false"
               {{ $isAvailable ? '' : 'disabled' }}>
        <span class="dot {{ $isAvailable ? 'available' : 'occupied' }}"></span>
        {{ $table['name'] ?? ('طاولة '.$table['id']) }}
        <small>{{ $isAvailable ? 'متاحة' : 'مشغولة' }}</small>
       </button>
      @empty
       <div class="empty" style="padding:18px">لا توجد طاولات مفعّلة لهذا الفرع.</div>
      @endforelse
     </div>
     <input type="hidden" name="restaurant_table_id" id="tableIdInput">
     <p id="tableOneTimeHint" class="table-once-hint" role="status" hidden></p>
    </div>
    <label class="full" id="addressField" hidden>عنوان التوصيل<textarea name="address" autocomplete="street-address" maxlength="500"></textarea></label>
    <div class="full" id="vehicleField" hidden>
     <div class="checkout-grid">
      <label>نوع السيارة
       <input name="car_type" maxlength="80" placeholder="مثال: Toyota Corolla">
      </label>
      <label>لون السيارة
       <input name="car_color" maxlength="80" placeholder="مثال: أسود">
      </label>
      <label class="full">مكان الوقوف
       <input name="parking_spot" maxlength="120" placeholder="مثال: موقف 3">
      </label>
     </div>
    </div>
    <details class="full tish-notes-collapse"><summary class="tish-notes-toggle">+ إضافة ملاحظة للطلب (اختياري)</summary><label class="full" style="margin-top:8px">ملاحظات الطلب<textarea name="notes" maxlength="700" placeholder="أي تنبيه للتجهيز أو التسليم..."></textarea></label></details>
   </div>

   </section>

   <section class="checkout-sheet checkout-payment" aria-labelledby="checkoutPaymentTitle">
   <h2 id="checkoutPaymentTitle">طريقة الدفع</h2>
   <div class="payment-methods" id="paymentMethods">جاري تحميل طرق الدفع...</div>
   <div id="paymentAccountDetails"></div>

    <style>
    /* TISH-PAYMENT-UX-V261 */

    #checkoutForm .tish-copy-row {
        display:flex;
        align-items:center;
        justify-content:space-between;
        flex-wrap:wrap;
        gap:8px;
        margin:10px 0;
    }

    #checkoutForm .tish-copy-value {
        overflow-wrap:anywhere;
        min-width:0;
    }

    #checkoutForm .tish-copy-btn {
        appearance:none;
        border:1px solid currentColor;
        border-radius:8px;
        background:transparent;
        color:var(--primary,#a82420);
        padding:7px 12px;
        min-height:36px;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:6px;
        font:inherit;
        font-size:.82rem;
        cursor:pointer;
        box-shadow:none;
    }

    #checkoutForm .tish-copy-btn::before,
    #checkoutForm .tish-copy-btn::after {
        display:none !important;
    }

    #checkoutForm .tish-transfer-amount {
        padding:14px 0;
        border-top:1px dashed #baa88e;
        border-bottom:1px dashed #baa88e;
        margin:14px 0;
    }

    #checkoutForm .tish-transfer-amount strong {
        font-size:1.4rem;
        color:var(--primary,#a82420);
    }

    #checkoutForm .tish-payment-note {
        font-size:.78rem;
        opacity:.75;
        line-height:1.6;
        margin:7px 0;
    }

    #checkoutForm .tish-copy-btn:disabled {
        opacity:.45;
        cursor:not-allowed;
    }
    </style>
   <input type="hidden" name="payment_method_id" id="paymentMethodId">
   <input type="hidden" name="payment_account_id" id="paymentAccountId">

   <div id="tishEvidenceOptions" hidden>
        <div class="tish-evidence-title">طريقة إثبات التحويل</div>

        <label class="tish-proof-pill-v282 tish-evidence-option">
            <input type="radio"
                name="payment_evidence_mode"
                value="upload" checked disabled>
            <span>إرفاق إشعار التحويل</span>
        </label>

        <label class="tish-proof-pill-v282 tish-evidence-option">
            <input type="radio"
                name="payment_evidence_mode"
                value="manual" disabled>
            <span>أكتب اسم المحوّل</span>
        </label>

        <p class="tish-payment-note" id="tishEvidenceNote">
            سيتم التحقق من وصول الحوالة قبل اعتماد الدفع.
        </p>
    </div>

    <div id="tishSenderField" hidden>
        <label>
            <span id="tishSenderLabel">اسم صاحب الحساب المحوّل منه</span> *
            <input type="text"
                name="sender_name"
                id="tishSenderName"
                maxlength="150"
                autocomplete="off"
                disabled>
        </label>

        {{-- TISH-TRANSFER-METADATA-V278 --}}

        <label class="tish-transfer-extra" hidden style="display:none!important">
            <span id="tishSenderLast4Label">
                آخر 4 أرقام من الحساب (اختياري)
            </span>

            <input type="text"
                name="sender_account_last4"
                id="tishSenderLast4"
                inputmode="numeric"
                pattern="[0-9]{4}"
                maxlength="4"
                autocomplete="off"
                placeholder="1234"
                disabled>
        </label>

        <label class="tish-transfer-extra" hidden style="display:none!important">
            <span id="tishTransferTimeLabel">
                وقت التحويل التقريبي (اختياري)
            </span>

            <input type="datetime-local"
                name="claimed_transfer_at"
                id="tishTransferTime"
                disabled>
        </label>

        <small id="tishTransferTimeNote" hidden style="display:none!important">
            أدخل الوقت حسب توقيت فلسطين.
        </small>

    </div>

    <style>
        #checkoutForm .tish-transfer-extra {
            display:grid;
            gap:6px;
            margin-top:12px;
            color:#38251d;
            font-weight:800;
        }

        body.tish-paper #checkoutForm
        :is(#tishSenderLast4,#tishTransferTime) {
            width:100%!important;
            min-width:0!important;
            min-height:54px!important;
            box-sizing:border-box!important;
            border:0!important;
            border-radius:0!important;
            box-shadow:none!important;
            padding:14px 19px!important;
            background:transparent
                url('/assets/tish-paper/light-1/category-ivory.webp')
                center/100% 100% no-repeat!important;
            color:#38251d!important;
            font-size:1rem!important;
        }

        #tishSenderLast4 {
            direction:ltr;
            text-align:start;
        }

        #tishTransferTimeNote {
            display:block;
            color:#625044;
            font-size:.75rem;
            margin-top:5px;
        }
    </style>

    <style>
    /* TISH-FLEX-EVIDENCE-V262 */

    #checkoutForm #tishEvidenceOptions {
        margin:16px 0;
    }

    #checkoutForm .tish-evidence-title {
        font-weight:800;
        margin-bottom:10px;
    }

    #checkoutForm .tish-evidence-option {
        display:flex;
        align-items:center;
        gap:10px;
        padding:12px;
        margin:7px 0;
        border:1px solid rgba(120,95,65,.25);
        border-radius:10px;
        cursor:pointer;
    }

    #checkoutForm .tish-evidence-option:has(input:checked) {
        border-color:var(--primary,#a82420);
    }

    #checkoutForm .tish-evidence-option input {
        appearance:auto;
        accent-color:var(--primary,#a82420);
        width:18px;
        height:18px;
        flex:0 0 18px;
        margin:0;
    }

    #checkoutForm #tishSenderField {
        margin:12px 0;
    }

    #checkoutForm [hidden] {
        display:none !important;
    }
    
    /* TISH-PAPER-EVIDENCE-V2621 */

    body.tish-paper #checkoutForm #tishEvidenceOptions {
        margin:12px 0!important;
    }

    body.tish-paper #checkoutForm .tish-evidence-option {
        display:flex!important;
        flex-direction:row!important;
        align-items:center!important;
        justify-content:flex-start!important;
        gap:10px!important;
        min-height:54px!important;
        height:auto!important;
        padding:15px 20px!important;
        margin:4px 0!important;
        border:0!important;
        border-radius:0!important;
        box-shadow:none!important;
        background:transparent url('/assets/tish-paper/light-1/category-ivory.webp')
            center/100% 100% no-repeat!important;
        color:#38251d!important;
        box-sizing:border-box!important;
    }

    body.tish-paper #checkoutForm .tish-evidence-option span {
        color:inherit!important;
        font-size:.9rem!important;
        font-weight:800!important;
        line-height:1.4!important;
        text-align:start!important;
    }

    body.tish-paper #checkoutForm .tish-evidence-option:has(input:checked) {
        background-image:url('/assets/tish-paper/light-1/nav-active.webp')!important;
        color:#fff7e6!important;
    }

    body.tish-paper #checkoutForm .tish-evidence-option input[type="radio"] {
        appearance:auto!important;
        width:16px!important;
        height:16px!important;
        min-height:0!important;
        flex:0 0 16px!important;
        margin:0!important;
        padding:0!important;
        accent-color:#a4211e!important;
        background:none!important;
    }

    body.tish-paper #checkoutForm .tish-evidence-option:has(input:checked) input {
        accent-color:#fff7e6!important;
    }

    body.tish-paper #checkoutForm #tishSenderName {
        width:100%!important;
        min-height:54px!important;
        border:0!important;
        border-radius:0!important;
        box-shadow:none!important;
        padding:14px 20px!important;
        background:transparent url('/assets/tish-paper/light-1/category-ivory.webp')
            center/100% 100% no-repeat!important;
        color:#38251d!important;
        font-size:1rem!important;
        box-sizing:border-box!important;
    }

    body.tish-paper #checkoutForm #tishSenderName:focus-visible,
    body.tish-paper #checkoutForm .tish-evidence-option:focus-within {
        outline:2px dashed #a4211e!important;
        outline-offset:2px!important;
    }

    body.tish-paper #checkoutForm #tishEvidenceNote {
        color:#625044!important;
        font-size:.78rem!important;
        line-height:1.6!important;
        padding:4px 5px!important;
    }

</style>

   <div id="paymentProofField" hidden>
    <label class="upload-field" for="paymentProofInput">
     <i class="fa-solid fa-cloud-arrow-up"></i>
     <span>إرفاق إشعار إثبات الدفع (صورة أو PDF) <span class="required-star" id="proofRequiredStar" hidden>*</span></span>
     <input type="file" id="paymentProofInput" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple>
    </label>
    <div class="upload-preview" id="uploadPreview" hidden></div>
    <div id="tishProofCount" style="font-size:.78rem;color:#766052;padding:8px"></div>
    <div id="tishProofError" role="alert" style="font-size:.8rem;color:#a52620"></div>
    <style>
        #uploadPreview:not([hidden]) {
            display:grid!important;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:10px;
            width:100%;
        }
        #uploadPreview .tish-proof-card {
            position:relative;
            min-width:0;
            padding:10px;
            border:1px solid #d6c7b4;
            border-radius:10px;
            background:#fff8eb;
        }
        #uploadPreview .tish-proof-card img {
            width:100%!important;
            height:100px!important;
            object-fit:contain;
            border-radius:6px;
        }
        .tish-proof-name {
            font-size:11px;
            overflow-wrap:anywhere;
            margin-top:8px;
        }
        .tish-proof-remove {
            position:absolute;
            top:4px;
            left:4px;
            border:0;
            border-radius:50%;
            width:28px;
            height:28px;
            background:#a52620;
            color:#fff;
            cursor:pointer;
        }
    

/* TISH-EVIDENCE-PILLS-V28.2 */

*:has(> label.tish-proof-pill-v282):not([hidden]):not(.hidden):not(.d-none){
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:8px!important;
    align-items:stretch;
}

*:has(> label.tish-proof-pill-v282)
> :not(label.tish-proof-pill-v282){
    grid-column:1/-1;
}

label.tish-proof-pill-v282{
    display:flex!important;
    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;
    gap:7px!important;

    width:100%!important;
    min-width:0!important;
    min-height:88px!important;

    box-sizing:border-box!important;
    margin:0!important;
    padding:10px 5px!important;

    border:1px solid #d7c7ad!important;
    border-radius:40px!important;

    background:#eee1cc!important;
    background-image:none!important;

    box-shadow:none!important;
    transform:none!important;
    text-align:center!important;

    color:#39291f!important;
    cursor:pointer;
    transition:background .18s,color .18s;
}

label.tish-proof-pill-v282::before,
label.tish-proof-pill-v282::after{
    content:none!important;
    display:none!important;
}

label.tish-proof-pill-v282 span{
    position:static!important;
    font-size:12px!important;
    font-weight:700!important;
    line-height:1.45!important;
    color:inherit!important;
    text-align:center!important;
    white-space:normal!important;
    background:none!important;
    text-shadow:none!important;
}

label.tish-proof-pill-v282 input[type="radio"]{
    appearance:auto!important;
    position:static!important;
    display:block!important;
    visibility:visible!important;
    opacity:1!important;

    width:17px!important;
    height:17px!important;

    padding:0!important;
    margin:0!important;
    flex:none!important;

    accent-color:#ad190f;
}

label.tish-proof-pill-v282:has(input:checked){
    background:#ad190f!important;
    border-color:#ad190f!important;
    color:#ffffff!important;
}

label.tish-proof-pill-v282:has(input:checked) input{
    accent-color:#ffffff;
}

label.tish-proof-pill-v282:focus-within{
    outline:2px solid #ad190f;
    outline-offset:2px;
}

@media(max-width:480px){

    label.tish-proof-pill-v282{
        min-height:82px!important;
        padding:8px 4px!important;
        border-radius:32px!important;
        gap:5px!important;
    }

    label.tish-proof-pill-v282 span{
        font-size:11px!important;
    }

}


/* TISH-CHECKOUT-COMPACT-V1 */
.tish-notes-collapse{border:1px dashed rgba(118,96,82,.35);border-radius:12px;padding:8px 12px;background:rgba(255,255,255,.35)}
.tish-notes-toggle{cursor:pointer;font-weight:700;font-size:.88rem;color:#5a2321;list-style:none}
.tish-notes-toggle::-webkit-details-marker{display:none}
#checkoutForm .payment-methods{gap:8px}
#checkoutForm #paymentAccountDetails{margin-top:10px;padding:10px 12px;border-radius:12px;background:rgba(255,255,255,.45)}
#checkoutForm .submit-order{position:sticky;bottom:10px;z-index:20;box-shadow:0 8px 22px rgba(90,35,33,.22)}
body.tish-checkout-page .bottom-nav,
body.tish-checkout-page nav.bottom-nav,
body.tish-checkout-page [data-bottom-nav]{display:none!important}

/* TISH-HIDE-CHECKOUT-NAV */
body[data-checkout-compact="1"] nav, body[data-checkout-compact="1"] .nav-bar, body[data-checkout-compact="1"] [class*="bottom-nav"]{display:none!important}

/* TISH-HIDE-CHECKOUT-NAV-V2 */
body[data-checkout-compact="1"] footer,
body[data-checkout-compact="1"] .mobile-nav,
body[data-checkout-compact="1"] .app-bottom-nav,
body[data-checkout-compact="1"] [class*="nav"][style*="position:fixed"],
body[data-checkout-compact="1"] [class*="nav"][style*="position: fixed"]{display:none!important}
</style>
   </div>

   </section>
   <section class="checkout-sheet checkout-receipt" aria-labelledby="checkoutSummaryTitle">
  <div class="order-summary">
   <div class="checkout-summary-head">
    <h2 id="checkoutSummaryTitle">ملخص الطلب</h2>
    <a class="checkout-edit-cart" href="{{ route('customer-menu.cart', $location->code) }}">تعديل السلة</a>
   </div>
   <details id="summaryDetails">
    <summary><span id="summaryCount"></span></summary>
    <div id="summaryItems"></div>
   </details>
   <div class="cart-total"><span>الإجمالي</span><span id="summaryTotal">0 {{ $menuCurrencySymbol }}</span></div>
  </div>
  <div class="eta-banner" id="etaBanner" hidden>
   <i class="fa-solid fa-clock"></i>
   <span id="etaText"></span>
  </div>
   </section>
   <div class="checkout-confirm">
   <div class="error" id="checkoutError" role="alert" tabindex="-1"></div>
   <button class="submit-order" id="checkoutSubmit" type="submit" disabled>تأكيد وإرسال الطلب</button>
   </div>
  </form>
  <div class="checkout-install">@include('customer-menu.partials.pwa-install')</div>
 </div>
</main>
</div>

@if(false) @include('customer-menu.partials.bottom-nav', ['activeNav' => 'cart']) @endif
@include('customer-menu.partials.cart-engine')

<script>
const CM = window.CustomerMenu;
const menuT = text => window.CustomerMenuI18n.t(text);
const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
const ORDER_URL = @json(route('customer-menu.orders.store', $location->code));
const PAYMENT_URL = @json(route('customer-menu.payment-options', $location->code));
const QUEUE_URL = @json(route('customer-menu.queue-status', $location->code));
const CART_URL = @json(route('customer-menu.cart', $location->code));
const TRACK_BASE = @json(route('customer-menu.show', $location->code));
const REQUEST_TOKEN = @json($requestToken ?? '');
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
// Only attach a browser subscription to the newly created token-scoped order
// after an explicit opt-in on the cart. Failure never changes checkout success.
async function attachPreparedTishPush(data) {
    try {
        if (localStorage.getItem('tish-future-order-push-v1') !== 'yes' ||
            !('Notification' in window) || Notification.permission !== 'granted' ||
            !('serviceWorker' in navigator) || !('PushManager' in window) ||
            !/^[A-Za-z0-9_-]{20,80}$/.test(String(data.public_token || ''))) return;
        const registration = await navigator.serviceWorker.getRegistration('/');
        const subscription = await registration?.pushManager?.getSubscription();
        if (!subscription || localStorage.getItem('tish-future-order-push-v1') !== 'yes') return;
        const json = subscription.toJSON();
        const endpoint = @json(route('customer-menu.push.save', ['token'=>'TISH_ORDER_TOKEN_PLACEHOLDER'])).replace('TISH_ORDER_TOKEN_PLACEHOLDER', encodeURIComponent(data.public_token));
        const response = await fetch(endpoint, {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':CSRF},
            body:JSON.stringify({endpoint:json.endpoint,keys:json.keys}),
            signal:AbortSignal.timeout(4000)
        });
        if (!response.ok) throw new Error('Push registration failed: '+response.status);
        if (data.status_url) localStorage.setItem('tish-push:'+data.status_url,'yes');
    } catch (error) {
        console.warn('TISH order push registration:',error);
    }
}
let methods = [];
let checkoutSubmitting = false;
let checkoutSucceeded = false;

function renderSummary() {
    const rows = CM.cartRows();
    if (!rows.length) { window.location.href = CART_URL; return; }
    document.getElementById('summaryItems').innerHTML = rows.map(x => {
        const modifierLine = (x.modifiers || []).length
            ? x.modifiers.map(m => `${m.name}${m.quantity > 1 ? ' ×' + m.quantity : ''}`).join('، ')
            : '';
        const subtitle = [x.variant_name, modifierLine].filter(Boolean).join(' — ');
        return `
      <div class="cart-row">
        <div class="cart-thumb">${x.image ? `<img src="${CM.esc(x.image)}" alt="">` : ''}</div>
        <div class="row-copy">
          <strong>${CM.esc(String(x.name || 'صنف').split(' - ')[0])}</strong>
          ${subtitle ? `<span style="display:block;font-size:.74rem;color:var(--muted)">${CM.esc(subtitle)}</span>` : ''}
          ${CM.mealUnavailable(CM.product(x.product_id)) ? '<span style="display:block;color:#a91f17;font-weight:800">الوجبة خارج وقت الطلب</span>' : ''}
          <small class="cart-line-meta">${x.quantity} × ${CM.money(x.price)}</small>
        </div>
        <strong class="cart-line-total">${CM.money(x.price * x.quantity)}</strong>
      </div>`;
    }).join('');
    document.getElementById('summaryTotal').textContent = CM.money(CM.cartTotal());
    document.getElementById('summaryCount').textContent = window.CustomerMenuI18n.itemCount(CM.cartCount());
    // Phones show one line; an item that can no longer be ordered is never hidden in it.
    if (window.matchMedia('(min-width:800px)').matches || CM.expiredMealRows().length) {
        document.getElementById('summaryDetails').open = true;
    }
    paintSubmit();
}

function paintSubmit() {
    if (checkoutSubmitting) return;
    document.getElementById('checkoutSubmit').textContent =
        menuT('تأكيد وإرسال الطلب') + ' · ' + CM.money(CM.cartTotal());
}

// TISH-QR-ONLY-JS-V3
// Only the server-resolved QR table may be used.
const qrTable = @json($selectedTable ?? null);

function showLockedTable() {
    const hint = document.getElementById('tableOneTimeHint');
    if (!hint) return;

    hint.hidden = !qrTable?.id;
    hint.textContent = qrTable?.id
        ? menuT('الطاولة محددة تلقائياً:') + ' ' + qrTable.name
        : '';
}

function preselectQrTable() {
    const service = document.getElementById('serviceType');
    const tableInput = document.getElementById('tableIdInput');

    tableInput.value = '';
    if (!qrTable?.id) return;

    if (![...service.options].some(option => option.value === 'dine_in')) {
        return;
    }

    tableInput.value = String(qrTable.id);
    service.value = 'dine_in';
    showLockedTable();
}

function serviceFields() {
    const value = document.getElementById('serviceType').value;
    const table = document.getElementById('tableField');
    const address = document.getElementById('addressField');
    const vehicle = document.getElementById('vehicleField');
    const tableInput = document.getElementById('tableIdInput');

    table.hidden = value !== 'dine_in';
    tableInput.disabled = value !== 'dine_in';

    if (value === 'dine_in') {
        tableInput.value = qrTable?.id ? String(qrTable.id) : '';
    }

    vehicle.hidden = value !== 'outdoor';
    vehicle.querySelectorAll('input').forEach(input => {
        input.disabled = vehicle.hidden;
        input.required = !vehicle.hidden;
    });

    address.hidden = value !== 'delivery';
    address.querySelector('textarea').disabled = address.hidden;

    document.querySelectorAll('[data-service-choice]').forEach(button => {
        button.setAttribute(
            'aria-pressed',
            String(button.dataset.serviceChoice === value)
        );
    });
}

// TISH-PAYMENT-UX-V261

const tishPaymentDraftKey =
    'tish_payment_draft_v261_' + CM.LOCATION_CODE;

function tishPaymentText(ar, en) {
    return window.CustomerMenuI18n?.isEnglish ? en : ar;
}

function tishPaymentSignature() {
    return JSON.stringify({
        rows: CM.cartRows().map(row => [
            row.key, row.quantity, row.price
        ]).sort(),
        service: document.getElementById('serviceType').value,
        table: qrTable?.id || null
    });
}

function tishSavePaymentDraft() {
    try {
        sessionStorage.setItem(
            tishPaymentDraftKey,
            JSON.stringify({
                signature: tishPaymentSignature(),
                method: document.getElementById('paymentMethodId').value,
                account: document.getElementById('paymentAccountId').value,
                savedAt: Date.now()
            })
        );
    } catch (_) {}
}

function tishClearPaymentDraft() {
    try {
        sessionStorage.removeItem(tishPaymentDraftKey);
    } catch (_) {}
}

function tishRestorePaymentDraft() {
    try {
        const draft = JSON.parse(
            sessionStorage.getItem(tishPaymentDraftKey) || 'null'
        );

        if (
            !draft ||
            !CM.cartRows().length ||
            draft.signature !== tishPaymentSignature() ||
            Date.now() - draft.savedAt > 86400000
        ) {
            tishClearPaymentDraft();
            return;
        }

        const method = methods.find(
            m => String(m.id) === String(draft.method)
        );

        if (!method) return;

        choosePayment(method.id);

        const account = (method.accounts || []).find(
            a => String(a.id) === String(draft.account)
        );

        if (account) {
            document.getElementById('paymentAccountId').value =
                account.id;

            const select =
                document.getElementById('paymentAccountSelect');

            if (select) select.value = account.id;

            renderSelectedPaymentAccount();
        }

        tishSavePaymentDraft();

    } catch (_) {}
}

function tishCopyButton(value, amount = false) {
    return `<button type="button"
        class="tish-copy-btn"
        data-tish-payment-copy="${CM.esc(String(value))}"
        ${amount ? 'data-tish-amount="1"' : ''}>
        <i class="fa-regular fa-copy" aria-hidden="true"></i>
        <span>${tishPaymentText('نسخ','Copy')}</span>
    </button>`;
}

document.addEventListener('click', async event => {

    const button = event.target.closest(
        '[data-tish-payment-copy]'
    );

    if (!button) return;

    if (
        button.dataset.tishAmount &&
        CM.expiredMealRows().length
    ) {
        CM.toast(tishPaymentText(
            'راجع السلة أولاً، لا تحوّل المبلغ الآن',
            'Review your cart before transferring.'
        ));
        return;
    }

    const value = button.dataset.tishPaymentCopy || '';

    let copied = false;

    try {
        await navigator.clipboard.writeText(value);
        copied = true;
    } catch (_) {
        const input = document.createElement('textarea');
        input.value = value;
        input.style.position = 'fixed';
        input.style.opacity = '0';
        document.body.appendChild(input);
        input.select();

        try {
            copied = document.execCommand('copy');
        } catch (_) {}

        input.remove();
    }

    if (!copied) {
        CM.toast(tishPaymentText(
            'تعذر النسخ، انسخ الرقم يدوياً',
            'Copy failed. Please copy manually.'
        ));
        return;
    }

    const label = button.querySelector('span');

    if (label) {
        label.textContent = tishPaymentText('تم النسخ','Copied');
    }

    CM.toast(tishPaymentText(
        'تم النسخ بنجاح',
        'Copied successfully'
    ));

    setTimeout(() => {
        if (label) {
            label.textContent = tishPaymentText('نسخ','Copy');
        }
    }, 1800);
});

async function loadPayments() {
    try {
        const response = await fetch(PAYMENT_URL, { headers: { Accept: 'application/json' } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(menuT('تعذر تحميل طرق الدفع'));
        methods = Array.isArray(data.payment_methods || data.methods)
            ? (data.payment_methods || data.methods)
            : [];
        renderPayments();
        tishRestorePaymentDraft();
        document.getElementById('checkoutSubmit').disabled = methods.length === 0;
    } catch (e) {
        methods = [];
        document.getElementById('checkoutSubmit').disabled = true;
        document.getElementById('paymentMethods').innerHTML =
            '<div class="error">' + menuT('تعذر تحميل طرق الدفع. حدّث الصفحة أو راجع إعدادات الفرع.') + '</div>';
    }
}

function paymentIcon(type) {
    switch (String(type || '').toLowerCase()) {
        case 'cash': return 'fa-solid fa-money-bill-wave';
        case 'card_pos': return 'fa-solid fa-credit-card';
        case 'bank_transfer': return 'fa-solid fa-building-columns';
        case 'electronic_wallet': return 'fa-solid fa-wallet';
        default: return 'fa-solid fa-circle-dollar-to-slot';
    }
}

document.getElementById('paymentMethods').addEventListener('error', event => {
    if (!event.target.matches('.payment-method-logo')) return;
    const fallback = event.target.nextElementSibling;
    event.target.remove();
    fallback.hidden = false;
}, true);

function renderPayments() {
    document.getElementById('paymentMethods').innerHTML = methods.length
        ? methods.map(m => `
          <button class="payment-card" type="button" aria-pressed="false" data-pay="${m.id}">
            <span class="radio"></span>
            <span class="p-icon" aria-hidden="true">${m.logo ? `<img class="payment-method-logo" src="${CM.esc(m.logo)}" alt="" decoding="async">` : ''}<i class="${paymentIcon(m.type)}" ${m.logo ? 'hidden' : ''}></i></span>
            <span class="p-copy"><strong>${CM.esc(m.name)}</strong><small>${CM.esc(menuT(({cash:'نقد',card_pos:'بطاقة',bank_transfer:'تحويل بنكي',electronic_wallet:'محفظة إلكترونية'})[m.type] || m.type || ''))}</small></span>
          </button>`).join('')
        : 'لا توجد طرق دفع مفعلة.';
}

function tishApplyEvidenceMode(method) {

    const isCash = String(method?.type || '') === 'cash';

    const verify = !isCash && !!method?.requires_verification;

    const options = document.getElementById('tishEvidenceOptions');

    const radios = [...options.querySelectorAll('input[type="radio"]')];

    // TISH-PAYMENT-POLICY-V277

    const knownModes = ['upload', 'manual'];

    const configured = Array.isArray(method?.customer_evidence_modes)
        ? method.customer_evidence_modes
        : ['upload'];

    const allowed = knownModes.filter(
        mode => configured.includes(mode)
    );

    if (!allowed.length) allowed.push('upload');

    let mode = radios.find(r => r.checked)?.value;

    if (!allowed.includes(mode)) {
        mode = allowed[0];
    }

    options.hidden = !verify;

    radios.forEach(r => {

        const available = verify && allowed.includes(r.value);

        const label = r.closest('.tish-evidence-option');

        if (label) label.hidden = !available;

        r.disabled = !available;
        r.checked = available && r.value === mode;

    });

    const proof = document.getElementById('paymentProofInput');
    const proofField = document.getElementById('paymentProofField');

    const sender = document.getElementById('tishSenderName');
    const senderField = document.getElementById('tishSenderField');

    const showProof = !isCash && (
        verify ? mode === 'upload' : true
    );

    const showSender = verify && mode === 'manual';

    proofField.hidden = !showProof;
    proof.disabled = !showProof;
    proof.required = verify && mode === 'upload';

    document.getElementById('proofRequiredStar').hidden =
        !proof.required;

    senderField.hidden = !showSender;
    sender.disabled = !showSender;
    sender.required = showSender;

    const last4 = document.getElementById('tishSenderLast4');
    const transferTime = document.getElementById('tishTransferTime');

    // TISH-MANUAL-NAME-ONLY-V50711
    for (const input of [last4, transferTime]) {
        input.disabled = true;
        input.required = false;
        input.value = '';
        input.oninput = null;
        input.setCustomValidity('');
        const label = input.closest('label');
        if (label) {
            label.hidden = true;
            label.style.setProperty('display', 'none', 'important');
        }
    }
    const timeNote = document.getElementById('tishTransferTimeNote');
    if (timeNote) {
        timeNote.hidden = true;
        timeNote.style.setProperty('display', 'none', 'important');
    }

    if (!showSender) sender.value = '';

    if (!showProof && proof.value) {
        proof.value = '';
        proof.dispatchEvent(new Event('change'));
    }

    const english = !!window.CustomerMenuI18n?.isEnglish;

    options.querySelector('.tish-evidence-title').textContent =
        english ? 'Transfer evidence' : 'طريقة إثبات التحويل';

    const labels = {
        upload: ['إرفاق إشعار التحويل','Upload transfer receipt'],
        manual: ['أكتب اسم المحوّل',"Enter the sender's name"]
    };

    radios.forEach(r => {
        r.nextElementSibling.textContent =
            labels[r.value][english ? 1 : 0];
    });

    document.getElementById('tishSenderLabel').textContent =
        english ? "Sender's account name" : 'اسم صاحب الحساب المحوّل منه';

    document.getElementById('tishSenderLast4Label').textContent =
        english
            ? 'Last 4 account digits (Optional)'
            : 'آخر 4 أرقام من الحساب (اختياري)';

    document.getElementById('tishTransferTimeLabel').textContent =
        english
            ? 'Approximate transfer time (Optional)'
            : 'وقت التحويل التقريبي (اختياري)';

    document.getElementById('tishTransferTimeNote').textContent =
        english
            ? 'Enter the time in Palestine local time.'
            : 'أدخل الوقت حسب توقيت فلسطين.';

    document.getElementById('tishEvidenceNote').textContent =
        english
            ? 'Our team will verify the transfer before confirming payment.'
            : 'سيتم التحقق من وصول الحوالة قبل اعتماد الدفع.';
}

document.getElementById('tishEvidenceOptions')
    .addEventListener('change', () => {

        const method = methods.find(m =>
            String(m.id) === String(
                document.getElementById('paymentMethodId').value
            )
        );

        if (method) tishApplyEvidenceMode(method);
    });

function choosePayment(id) {
    const method = methods.find(x => String(x.id) === String(id));
    if (!method) return;
    const methodInput = document.getElementById('paymentMethodId');
    if (methodInput.value === String(method.id)) return;

    document.getElementById('tishSenderLast4').value = '';
    document.getElementById('tishTransferTime').value = '';
    methodInput.value = method.id;
    document.getElementById('paymentAccountId').value = '';
    document.querySelectorAll('[data-pay]').forEach(button => {
        const selected = String(button.dataset.pay) === String(id);
        button.classList.toggle('active', selected);
        button.setAttribute('aria-pressed', String(selected));
    });
    const accounts = method.accounts || [];
    document.getElementById('paymentAccountDetails').innerHTML = accounts.length > 1
        ? `<label>الحساب<select id="paymentAccountSelect" aria-required="true"><option value="">اختر الحساب</option>${accounts.map(a => `<option value="${a.id}">${CM.esc(a.name || a.provider_name || a.account_number || 'حساب')}</option>`).join('')}</select></label>`
        : '';

    document.getElementById('paymentAccountDetails').insertAdjacentHTML('beforeend', '<div id="selectedPaymentAccount" dir="auto"></div>');


    // TISH-SMART-PAYMENT-ACCOUNT-V29127273

    if (accounts.length === 1) {
        document.getElementById('paymentAccountId').value =
            String(accounts[0].id);

        renderSelectedPaymentAccount();
    }

    const proofField = document.getElementById('paymentProofField');

    document.getElementById('tishSenderName').value = '';

    const proofInput = document.getElementById('paymentProofInput');
    proofInput.value = '';
    proofInput.dispatchEvent(new Event('change'));

    document.querySelector(
        '[name="payment_evidence_mode"][value="upload"]'
    ).checked = true;

    tishApplyEvidenceMode(method);

    if (!window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches) {
        document.querySelector('.payment-card.active')?.animate?.(
            [{scale: '.975'}, {scale: '1.012', offset: .65}, {scale: '1'}],
            {duration: 240, easing: 'ease-out'}
        );
        const details = document.getElementById('paymentAccountDetails');
        for (const field of [accounts.length ? details : null, proofField]) {
            if (field && !field.hidden) field.animate?.(
                [{opacity: .6, translate: '0 -5px'}, {opacity: 1, translate: '0 0'}],
                {duration: 220, easing: 'ease-out'}
            );
        }
    }
}

function renderSelectedPaymentAccount() {

    const smartMethod = methods.find(item =>
        String(item.id) ===
        String(document.getElementById('paymentMethodId').value)
    );

    const smartAccounts = smartMethod?.accounts || [];

    if (smartAccounts.length === 1) {
        document.getElementById('paymentAccountId').value =
            String(smartAccounts[0].id);
    }


    const method = methods.find(item => String(item.id) === String(document.getElementById('paymentMethodId').value));
    const account = (method?.accounts || []).find(item => String(item.id) === String(document.getElementById('paymentAccountId').value));
    const target = document.getElementById('selectedPaymentAccount');
    if (!target) return;
    const fields = account ? [
        ['البنك / الجهة', account.provider_name],
        ['اسم صاحب الحساب', account.account_holder_name],
        ['رقم الحساب', account.account_number],
        ['IBAN', account.iban],
        // TISH-BANK-MOBILE-V29127274
        [
            method?.type === 'bank_transfer'
                ? 'رقم الموبايل'
                : 'رقم المحفظة',
            account.phone_number
        ],
        ['تعليمات التحويل', account.instructions],
    ] : [];
    const copyable = new Set([
        'رقم الحساب', 'IBAN', 'رقم المحفظة', 'رقم الموبايل'
    ]);

    target.innerHTML = fields
        .filter(([, value]) => value)
        .map(([label, value]) => `
            <div class="tish-copy-row">
                <div class="tish-copy-value">
                    <strong>${CM.esc(menuT(label))}:</strong>
                    <span style="white-space:pre-wrap">${CM.esc(value)}</span>
                </div>
                ${copyable.has(label)
                    ? tishCopyButton(value)
                    : ''}
            </div>
        `).join('');

    if (account && method?.requires_verification) {

        const total = Number(CM.cartTotal());

        if (Number.isFinite(total) && total > 0) {

            target.insertAdjacentHTML('beforeend', `
                <div class="tish-transfer-amount">
                    <div class="tish-copy-row">
                        <div>
                            <div>${tishPaymentText(
                                'إجمالي السلة',
                                'Cart total'
                            )}</div>
                            <strong dir="ltr">${CM.esc(CM.money(total))}</strong>
                        </div>
                        ${tishCopyButton(total.toFixed(2), true)}
                    </div>
                    <p class="tish-payment-note">
                        ${tishPaymentText(
                            'تأكد من المبلغ النهائي وأي رسوم قبل التحويل.',
                            'Check the final amount and any fees before transferring.'
                        )}
                    </p>
                </div>
            `);
        }
    }
}


// TISH-MULTIPLE-CHECKOUT-PROOFS-V29127272
let tishSelectedProofs = [];
let tishProofUrls = [];

function tishRenderProofs() {
    const input = document.getElementById('paymentProofInput');
    const preview = document.getElementById('uploadPreview');
    const count = document.getElementById('tishProofCount');

    tishProofUrls.forEach(url => URL.revokeObjectURL(url));
    tishProofUrls = [];
    preview.replaceChildren();

    const transfer = new DataTransfer();

    tishSelectedProofs.forEach(file => transfer.items.add(file));
    input.files = transfer.files;

    preview.hidden = tishSelectedProofs.length === 0;

    count.textContent = tishPaymentText(
        `تم إرفاق ${tishSelectedProofs.length} من 5 ملفات`,
        `${tishSelectedProofs.length} of 5 attachments`
    );

    tishSelectedProofs.forEach((file, index) => {
        const card = document.createElement('div');
        card.className = 'tish-proof-card';

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'tish-proof-remove';
        remove.textContent = '×';
        remove.setAttribute('aria-label',
            tishPaymentText('حذف الإشعار', 'Remove receipt'));

        remove.addEventListener('click', () => {
            tishSelectedProofs.splice(index, 1);
            tishRenderProofs();
        });

        card.appendChild(remove);

        if (file.type.startsWith('image/')) {
            const img = document.createElement('img');
            const url = URL.createObjectURL(file);
            tishProofUrls.push(url);
            img.src = url;
            img.alt = tishPaymentText('إشعار التحويل', 'Transfer receipt');
            card.appendChild(img);
        } else {
            const icon = document.createElement('div');
            icon.textContent = 'PDF';
            icon.style.cssText = 'padding:30px;text-align:center;color:#a52620;font-weight:bold';
            card.appendChild(icon);
        }

        const name = document.createElement('div');
        name.className = 'tish-proof-name';
        name.textContent = file.name;

        card.appendChild(name);
        preview.appendChild(card);
    });
}

document.getElementById('paymentProofInput')
    .addEventListener('change', e => {
        const error = document.getElementById('tishProofError');
        error.textContent = '';

        // Preserve the existing programmatic reset when switching payment methods.
        if (!e.isTrusted && !e.target.files.length) {
            tishSelectedProofs = [];
            tishRenderProofs();
            return;
        }

        for (const file of Array.from(e.target.files)) {
            if (file.size > 5 * 1024 * 1024) {
                error.textContent = tishPaymentText(
                    'حجم الملف يجب ألا يتجاوز 5 ميجابايت.',
                    'Each file must be 5 MB or smaller.'
                );
                continue;
            }

            if (!/\.(jpg|jpeg|png|webp|pdf)$/i.test(file.name)) {
                error.textContent = tishPaymentText(
                    'صيغة الملف غير مدعومة.',
                    'Unsupported file type.'
                );
                continue;
            }

            const duplicate = tishSelectedProofs.some(f =>
                f.name === file.name
                && f.size === file.size
                && f.lastModified === file.lastModified
            );

            if (duplicate) continue;

            if (tishSelectedProofs.length >= 5) {
                error.textContent = tishPaymentText(
                    'الحد الأقصى 5 إشعارات.',
                    'Maximum 5 receipts.'
                );
                break;
            }

            tishSelectedProofs.push(file);
        }

        tishRenderProofs();
    });


document.addEventListener('click', e => {
    const pay = e.target.closest('[data-pay]');
    if (pay) {
        choosePayment(pay.dataset.pay);
        tishSavePaymentDraft();
    }
});

document.addEventListener('change', e => {
    if (e.target.id === 'paymentAccountSelect') {
        document.getElementById('paymentAccountId').value = e.target.value;
        renderSelectedPaymentAccount();
        tishSavePaymentDraft();
    }
});

const serviceSelect = document.getElementById('serviceType');
const servicePicker = document.getElementById('checkoutServicePicker');
if (servicePicker.querySelector('[data-service-choice]')) {
    document.getElementById('checkoutServiceFallback').hidden = true;
    servicePicker.hidden = false;
    servicePicker.addEventListener('click', event => {
        const option = event.target.closest('[data-service-choice]');
        if (!option) return;
        serviceSelect.value = option.dataset.serviceChoice;
        serviceFields();
    });
}
serviceSelect.addEventListener('change', serviceFields);

// TISH-QR-CHECKOUT-RESPONSE-V2924
function tishRevealCheckoutError() {
    const field = document.getElementById('checkoutError');
    if (!field || !field.textContent.trim()) return;
    field.setAttribute('role','alert');
    field.setAttribute('tabindex','-1');
    field.focus({preventScroll:true});
    field.scrollIntoView({block:'center',behavior:'smooth'});
}

// The first problem in each field, in page order, with the place to show it.
function checkoutProblems() {
    const form = document.getElementById('checkoutForm');
    const value = name => form.elements[name]?.value?.trim() || '';
    const service = document.getElementById('serviceType').value;
    const problems = [];
    const need = (field, at, message, bad = !field.value.trim()) => {
        if (bad) problems.push({field, at, message});
    };
    const input = (name, message, bad) => need(form.elements[name], form.elements[name], message, bad);

    input('name', 'اكتب اسمك.');
    const phone = latinDigits(value('phone')).replace(/[^\d+]/g, '');
    input('phone', 'اكتب رقم جوال صحيحاً.', phone.length < 7 || phone.length > 20);
    if (service === 'dine_in') {
        const table = document.getElementById('tableField');
        need(document.getElementById('tableIdInput'), table.lastElementChild, 'امسح رمز QR الموجود على طاولتك.');
    }
    if (service === 'delivery') input('address', 'أدخل عنوان التوصيل.');
    if (service === 'outdoor') {
        input('car_type', 'اكتب نوع السيارة.');
        input('car_color', 'اكتب لون السيارة.');
        input('parking_spot', 'اكتب مكان الوقوف.');
    }

    const methodInput = document.getElementById('paymentMethodId');
    const selectedMethod = methods.find(method => String(method.id) === String(methodInput.value));
    if (!selectedMethod) {
        const list = document.getElementById('paymentMethods');
        need(list.querySelector('button') || list, list, 'اختر طريقة الدفع قبل تأكيد الطلب.', true);
        return problems;
    }
    const configuredAccounts = selectedMethod.accounts || [];
    const account = document.getElementById('paymentAccountId');
    if (configuredAccounts.length === 1) account.value = String(configuredAccounts[0].id);
    if (configuredAccounts.length > 0 && !account.value) {
        const select = document.getElementById('paymentAccountSelect');
        need(select, select, 'اختر حساب الدفع أو التحويل قبل تأكيد الطلب.', true);
    }
    const proof = document.getElementById('paymentProofInput');
    const canWriteSender = !document.querySelector('[name="payment_evidence_mode"][value="manual"]').disabled;
    need(proof, document.getElementById('tishProofCount'), canWriteSender
        ? 'أرفق إشعار التحويل، أو اختر «أكتب اسم المحوّل».'
        : 'أرفق إشعار التحويل.', proof.required && !proof.files.length);
    const sender = document.getElementById('tishSenderName');
    need(sender, sender, 'أدخل اسم صاحب الحساب المحوّل منه.', sender.required && !sender.value.trim());
    return problems;
}

const reviewFields = 'راجع الحقول المحددة بالأحمر.';
let flaggedFields = new Set();

function paintProblems(problems) {
    document.querySelectorAll('#checkoutForm .tish-field-error').forEach(node => node.remove());
    document.querySelectorAll('#checkoutForm [aria-invalid]').forEach(node => {
        node.removeAttribute('aria-invalid');
        node.removeAttribute('aria-describedby');
    });
    flaggedFields = new Set(problems.map(problem => problem.field));
    problems.forEach(({field, at, message}, index) => {
        const note = document.createElement('span');
        note.className = 'tish-field-error';
        note.id = 'checkoutProblem' + index;
        note.textContent = menuT(message);
        at.after(note);
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', note.id);
    });
    const summary = document.getElementById('checkoutError');
    if (problems.length) summary.textContent = menuT(reviewFields);
    else if (summary.textContent === menuT(reviewFields)) summary.textContent = '';
}

function stopForProblems() {
    const problems = checkoutProblems();
    paintProblems(problems);
    if (!problems.length) return false;
    problems[0].field.focus({preventScroll: true});
    problems[0].at.scrollIntoView({behavior: 'smooth', block: 'center'});
    return true;
}

// A message leaves as soon as its field is right; untouched fields are not flagged early.
for (const type of ['input', 'change', 'click']) {
    document.getElementById('checkoutForm').addEventListener(type, () => setTimeout(() => {
        if (flaggedFields.size && !checkoutSubmitting) {
            paintProblems(checkoutProblems().filter(problem => flaggedFields.has(problem.field)));
        }
    }));
}

// Runs before the availability check, so a missing field shows without waiting.
document.addEventListener('submit', event => {
    if (event.target.id !== 'checkoutForm' || checkoutSubmitting || !CM.cartRows().length
        || CM.expiredMealRows().length || !stopForProblems()) return;
    event.preventDefault();
    event.stopImmediatePropagation();
}, true);

// Name and phone stay on the customer's own device, after an order was accepted.
const DETAILS_KEY = 'tish-customer-details-v1';

function latinDigits(text) {
    return String(text).replace(/[\u0660-\u0669\u06f0-\u06f9]/g, digit => digit.charCodeAt(0) & 15);
}

function saveCustomerDetails() {
    const form = document.getElementById('checkoutForm');
    try {
        localStorage.setItem(DETAILS_KEY, JSON.stringify({
            name: form.elements.name.value.trim(),
            phone: latinDigits(form.elements.phone.value.trim()),
        }));
    } catch (_) {}
}

function restoreCustomerDetails() {
    const form = document.getElementById('checkoutForm');
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(DETAILS_KEY) || 'null'); } catch (_) {}
    if (!saved?.name && !saved?.phone) return;
    for (const name of ['name', 'phone']) {
        if (!form.elements[name].value) form.elements[name].value = saved[name] || '';
    }
    document.getElementById('savedDetails').hidden = false;
}

document.getElementById('forgetDetails').addEventListener('click', () => {
    const form = document.getElementById('checkoutForm');
    try { localStorage.removeItem(DETAILS_KEY); } catch (_) {}
    form.elements.name.value = '';
    form.elements.phone.value = '';
    document.getElementById('savedDetails').hidden = true;
    form.elements.name.focus();
});

document.getElementById('checkoutForm').addEventListener('submit', async e => {
    e.preventDefault();
    if (checkoutSubmitting) return;
    const rows = CM.cartRows();
    if (!rows.length) {
        const field = document.getElementById('checkoutError');
        field.textContent = menuT('السلة فارغة. أضف الأصناف قبل إرسال الطلب.');
        tishRevealCheckoutError();
        return;
    }

    const error = document.getElementById('checkoutError');

    // A previously submitted request may already have been accepted. The server
    // handles idempotent recovery before enforcing a new meal window.
    if (CM.expiredMealRows().length) {
        let pending = null;
        try { pending = JSON.parse(sessionStorage.getItem('dahab_checkout_request_' + CM.LOCATION_CODE) || 'null'); } catch (_) {}
        const signature = JSON.stringify(rows.map(row => [row.key, row.quantity]).sort());
        if (!pending?.token || pending.signature !== signature) {
            error.textContent = 'انتهى وقت إحدى الوجبات. لا تحوّل المبلغ الآن. عد إلى السلة واحذف الصنف غير المتاح.';
            error.focus();
            return;
        }
    }

    if (stopForProblems()) return;

    const proof = document.getElementById('paymentProofInput').files[0];
    if (proof && proof.size > 5 * 1024 * 1024) {
        error.textContent = 'حجم إثبات الدفع يجب ألا يتجاوز 5 ميجابايت.';
        error.focus();
        return;
    }

    error.textContent = '';
    checkoutSubmitting = true;
    const button = document.getElementById('checkoutSubmit');
    button.disabled = true;
    button.textContent = 'جاري إرسال الطلب...';

    try {
        const formData = new FormData(e.currentTarget);

        formData.delete('payment_proof');
        formData.delete('additional_payment_proofs[]');

        const proofInput = document.getElementById('paymentProofInput');

        if (!proofInput.disabled && !document.getElementById('paymentProofField').hidden) {
            const selected = Array.from(proofInput.files);

            if (selected.length) {
                formData.append('payment_proof', selected[0]);

                selected.slice(1).forEach(file => {
                    formData.append('additional_payment_proofs[]', file);
                });
            }
        }
        formData.append('request_token', CM.checkoutToken(REQUEST_TOKEN));
        rows.forEach((row, i) => {
            formData.append(`items[${i}][product_id]`, row.product_id);
            formData.append(`items[${i}][quantity]`, row.quantity);
            if (row.variant_id) {
                formData.append(`items[${i}][product_variant_id]`, row.variant_id);
            }
            (row.modifiers || []).forEach((m, j) => {
                formData.append(`items[${i}][modifiers][${j}][modifier_id]`, m.modifier_id);
                formData.append(`items[${i}][modifiers][${j}][quantity]`, m.quantity);
            });
        });

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 45000);
        let response, data;
        try {
            response = await fetch(ORDER_URL, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: formData,
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });
            data = await response.json().catch(() => ({}));
        } catch (networkError) {
            throw new Error(menuT('تعذر التأكد من وصول الطلب. لا تعِد التحويل. أعد المحاولة بنفس السلة والصفحة للتحقق من الطلب.'));
        } finally {
            clearTimeout(timeout);
        }
        if (!response.ok) {
            const fallback = response.status === 413
                ? 'حجم إثبات الدفع أكبر من المسموح على السيرفر. جرّب ملفاً أصغر.'
                : response.status === 419
                    ? 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.'
                    : 'تعذر إرسال الطلب. حاول مرة أخرى.';
            // TISH-PUBLIC-CHECKOUT-ERRORS-V27.2
            const safeMessage =
                response.status === 409 || response.status === 422
                ? 'تعذر إتمام الطلب. يرجى مراجعة اختياراتك والمحاولة مرة أخرى.'
                : response.status >= 500
                    ? 'تعذر التأكد من وصول الطلب. لا تعِد التحويل. أعد المحاولة بنفس السلة والصفحة للتحقق من الطلب.'
                    : fallback;

            throw new Error(menuT(safeMessage));
        }
        if (data.ok !== true || !data.order_number || !data.order_id || !data.track_url) {
            throw new Error(menuT('تعذر التأكد من نتيجة الطلب. لا تعِد التحويل. أعد المحاولة بنفس الصفحة.'));
        }
        const tracking = new URL(data.track_url, window.location.origin);
        if (tracking.origin !== window.location.origin || !tracking.pathname.startsWith('/menu/track/')) {
            throw new Error(menuT('تعذر فتح رابط تتبع الطلب. لا تعِد التحويل وتواصل مع المطعم.'));
        }
        checkoutSucceeded = true;
        // Navigation must not depend on optional local storage or push registration.
        button.textContent = menuT('تم استلام الطلب') + ' ' + data.order_number;
        const goToTracking = () => { window.location.assign(tracking.href); };
        setTimeout(goToTracking, 2200);
        try {
        CM.pushOrder({
            order_id: data.order_id || null,
            order_number: data.order_number,
            location: CM.LOCATION_CODE,
            url: data.track_url,
            status_url: data.status_url || null,
            state: data.state || 'received',
            status_label: data.status_label || 'تم استلام الطلب',
            created_at: data.created_at || new Date().toLocaleString(window.CustomerMenuI18n.isEnglish ? 'en' : 'ar'),
        });

        } catch (_) {}
        try { tishClearPaymentDraft(); } catch (_) {}
        saveCustomerDetails();
        try { CM.clearCart(); } catch (_) {}
        try { CM.toast(menuT('تم استلام طلبك بنجاح:') + ' ' + data.order_number); } catch (_) {}
        // Best effort: the hard navigation deadline above remains active.
        try { await Promise.race([
            Promise.resolve().then(() => attachPreparedTishPush(data)).catch(() => {}),
            new Promise(resolve => setTimeout(resolve, 1000))
        ]); } catch (_) {}
        goToTracking();
    } catch (err) {
        error.textContent = menuT(err.message || 'تعذر إرسال الطلب. لا تعِد التحويل قبل التأكد من حالة الطلب.');
        tishRevealCheckoutError();
    } finally {
        if (!checkoutSucceeded) {
            checkoutSubmitting = false;
            button.disabled = false;
            paintSubmit();
        }
    }
});

// Start checkout infrastructure first. Even if a malformed legacy cart row
// slips through, tables and payment methods must never remain stuck loading.
preselectQrTable();
showLockedTable();
serviceFields();
loadPayments();
renderSummary();
restoreCustomerDetails();
let mealExpirySignature = '';
function refreshMealExpiryNotice() {
    const expired = CM.expiredMealRows().map(row => row.key).join('|');
    if (expired === mealExpirySignature) return;
    mealExpirySignature = expired;
    if (expired) {
        renderSummary();
        const error = document.getElementById('checkoutError');
        if (error) error.textContent = 'انتهى وقت إحدى الوجبات. لا تحوّل المبلغ الآن. راجع السلة قبل المتابعة.';
    }
}
refreshMealExpiryNotice();
setInterval(refreshMealExpiryNotice, 1000);

(async function loadEta() {
    try {
        const response = await fetch(QUEUE_URL, { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok) return;

        const cartMax = Math.max(0, ...CM.cartRows().map(r => Number(r.prep_time_minutes) || 0));
        const basePrep = cartMax || Number(data.default_prep_minutes) || 12;
        const totalMinutes = basePrep + (Number(data.queue_count) || 0) * (Number(data.queue_minutes_per_order) || 0);

        document.getElementById('etaText').textContent = menuF('الوقت المتوقع لتجهيز طلبك: حوالي {minutes} دقيقة', {minutes:totalMinutes});
        document.getElementById('etaBanner').hidden = false;
    } catch (e) {
        // Silently skip the ETA banner if the queue endpoint is unreachable —
        // it's a nice-to-have, not something that should block checkout.
    }
})();
</script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>

