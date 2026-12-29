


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
@include('customer-menu.partials.css', ['bundle' => 'checkout'])
@include('customer-menu.partials.pwa-head')
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body class="crisp-customer-menu tish-paper tish-checkout-page">
@include('customer-menu.partials.season')
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['pageTitle' => 'إتمام الطلب', 'pageSubtitle' => $location->name, 'backUrl' => route('customer-menu.cart', $location->code)])

<main class="menu-area">
 @include('customer-menu.partials.hours', ['closedOnly' => true])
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
   <p class="pay-hint" id="paymentHint">اختر طريقة واحدة لتظهر لك خطوات الدفع.</p>
   <div class="payment-methods" id="paymentMethods">جاري تحميل طرق الدفع...</div>
   <h3 class="pay-step" id="payStepTransfer" hidden><b>1</b><span></span></h3>
   <div id="paymentAccountDetails"></div>
   <h3 class="pay-step" id="payStepProof" hidden><b>2</b><span>بعد التحويل، ارجع إلى هنا وأكّده بإحدى الطريقتين</span></h3>

   <input type="hidden" name="payment_method_id" id="paymentMethodId">
   <input type="hidden" name="payment_account_id" id="paymentAccountId">

   <div id="tishEvidenceOptions" hidden>
        <label class="tish-proof-pill-v282 tish-evidence-option">
            <input type="radio"
                name="payment_evidence_mode"
                value="upload" checked disabled>
            <span>أرفق صورة الإشعار</span>
        </label>

        <label class="tish-proof-pill-v282 tish-evidence-option">
            <input type="radio"
                name="payment_evidence_mode"
                value="manual" disabled>
            <span>أكتب اسم المحوّل</span>
        </label>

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


   <div id="paymentProofField" hidden>
    <label class="upload-field" for="paymentProofInput">
     <i class="fa-solid fa-cloud-arrow-up"></i>
     <span>اضغط هنا لاختيار صورة الإشعار <span class="required-star" id="proofRequiredStar" hidden>*</span></span>
     <input type="file" id="paymentProofInput" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple>
    </label>
    <div class="upload-preview" id="uploadPreview" hidden></div>
    <div id="tishProofCount"></div>
    <div id="tishProofError" role="alert" style="font-size:.8rem;color:#a52620"></div>
   </div>
   <h3 class="pay-step" id="payStepSend" hidden><b>3</b><span>اضغط «تأكيد وإرسال الطلب» <small id="tishEvidenceNote">نتحقق من وصول المبلغ، ثم نبدأ التجهيز.</small></span></h3>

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
   <p class="checkout-next" id="checkoutNext" aria-live="polite" hidden></p>
   <button class="submit-order" id="checkoutSubmit" type="submit" disabled>تأكيد وإرسال الطلب</button>
   </div>
  </form>
  <div class="checkout-install">@include('customer-menu.partials.pwa-install')</div>
 </div>
</main>
</div>

@if(false) @include('customer-menu.partials.bottom-nav', ['activeNav' => 'cart']) @endif
@include('customer-menu.partials.cart-engine')

@include('customer-menu.partials.js', ['script' => 'view-checkout', 'pageKey' => 'checkout', 'pageData' => [
    'orderUrl' => route('customer-menu.orders.store', $location->code),
    'paymentUrl' => route('customer-menu.payment-options', $location->code),
    'queueUrl' => route('customer-menu.queue-status', $location->code),
    'cartUrl' => route('customer-menu.cart', $location->code),
    'menuUrl' => route('customer-menu.show', $location->code),
    'requestToken' => $requestToken ?? '',
    'pushUrl' => route('customer-menu.push.save', ['token'=>'TISH_ORDER_TOKEN_PLACEHOLDER']),
    'table' => $selectedTable ?? null,
]])

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>

