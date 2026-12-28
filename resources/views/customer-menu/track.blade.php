@php
    $location = $order->location;
    $displayOrderItems = \App\Support\CustomerReceiptOrder::sort($order->items);
    $menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'];
@endphp
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    @php
        $brandLogo = null;
        $logoCandidates = [
            data_get($branding, 'logo'),
            data_get($branding, 'logo.url'),
            data_get($branding, 'logo.src'),
            data_get($branding, 'logo.path'),
            data_get($branding, 'logo.original_url'),
            data_get($branding, 'logo.public_url'),
            data_get($branding, 'logo_url'),
            data_get($branding, 'brand_logo'),
            data_get($branding, 'logo_small'),
            data_get($branding, 'favicon'),
            data_get($branding, 'assets.logo'),
            data_get($branding, 'assets.logo.url'),
            data_get($branding, 'assets.logo.original_url'),
            data_get($branding, 'assets.logo.public_url'),
            data_get($branding, 'logos.primary'),
            data_get($branding, 'logos.primary.url'),
        ];
        foreach ($logoCandidates as $logoCandidate) {
            if (is_array($logoCandidate)) {
                $logoCandidate = $logoCandidate['url']
                    ?? $logoCandidate['src']
                    ?? $logoCandidate['path']
                    ?? $logoCandidate['original_url']
                    ?? $logoCandidate['public_url']
                    ?? null;
            }
            if (!empty($logoCandidate)) {
                $brandLogo = $logoCandidate;
                break;
            }
        }
        $brandName = !empty($branding['name'])
            ? $branding['name']
            : (!empty($branding['brand_name']) ? $branding['brand_name'] : 'طلبك');
        if (is_string($brandLogo) && $brandLogo !== '' && !preg_match('/^(https?:|data:|blob:|\/\/|\/)/i', $brandLogo)) {
            $brandLogo = '/'.ltrim($brandLogo, '/');
        }
        $appDownloadUrl = $branding['app_download_url']
            ?? $branding['app_url']
            ?? $branding['mobile_app_url']
            ?? $branding['app_link']
            ?? null;
        $websiteUrl = $branding['website_url']
            ?? $branding['website']
            ?? $branding['url']
            ?? null;
    @endphp
    <title>تتبع {{ $order->order_number }} — {{ $brandName }}</title>
    {{-- The tracking page uses the existing local TISH icon; avoid a stale uploaded favicon URL. --}}
    <link rel="icon" type="image/png" href="{{ asset('assets/tish-paper/pwa/icon-192.png') }}">
    @include('customer-menu.partials.styles')
    @include('customer-menu.partials.pwa-head')
    <style>
        :root{
            --primary:{{ $theme['primary'] ?? '#704C34' }};
            --accent:{{ $theme['accent'] ?? '#D79A55' }};
            --bg:{{ $theme['background'] ?? '#F7F3EE' }};
            --surface:{{ $theme['surface'] ?? '#FFFFFF' }};
            --text:{{ $theme['text'] ?? '#241D18' }};
            --muted:{{ $theme['muted'] ?? '#7D746C' }};
            --radius:{{ $theme['radius'] ?? 18 }}px;
        }
    </style>
    @include('customer-menu.partials.css', ['bundle' => 'track'])


<!-- TISH-CUSTOMER-PAPER-V2 -->


<!-- TISH-CUSTOMER-FINAL-V6 -->
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body id="tishTrack" class="tish-paper tish-paper-track">
@include('customer-menu.partials.season')
    @if($appDownloadUrl || $websiteUrl)
        <div class="appBar">
            <div class="wrap appBarInner">
                <span class="appHint">
                    <span aria-hidden="true">📱</span>
                    <span>اطلب أسرع من تطبيق {{ $brandName }}</span>
                </span>
                <div class="appLinks">
                    @if($websiteUrl)
                        <a class="appLink websiteLink" href="{{ $websiteUrl }}" target="_blank" rel="noopener">
                            @if($brandLogo)
                                <img src="{{ $brandLogo }}" alt="">
                            @endif
                            <span>الموقع</span>
                        </a>
                    @endif
                    @if($appDownloadUrl)
                        <a class="appLink downloadLink" href="{{ $appDownloadUrl }}" target="_blank" rel="noopener">
                            تحميل التطبيق <span aria-hidden="true">↓</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif
    <header class="wrap track-header">
        <a class="track-brand" href="{{ route('customer-menu.show', $location->code) }}" aria-label="الرئيسية">
            <img src="{{ asset('assets/tish-paper/brand/logo-disc.webp') }}" alt="" width="65" height="65">
            <span class="track-brand-copy">
                <strong>{{ $branding['name'] ?? $brandName }}</strong>
                <small>{{ $location->name }}</small>
            </span>
        </a>
        <div class="track-header-actions">
            
<button type="button" id="tishPaperBell"
        aria-label="إشعارات الطلب"
        aria-haspopup="dialog"
        aria-controls="tishStatusOverlay">
    <i class="fa-solid fa-bell" aria-hidden="true"></i>
</button>

            <span class="track-alert-sr" id="alertPermissionHint" role="status" aria-live="polite">التنبيهات غير مفعّلة.</span>
            <div class="track-language" data-cm-language-host></div>
        </div>
    </header>

    <main class="wrap" style="padding-bottom:12px">
        <section class="card" id="trackingCard">

            {{-- TISH-TRACK-BACK-V1 --}}
            <div class="tish-track-back-row">
                <a id="tishTrackBack" class="tish-track-back-link"
                   href="{{ route('customer-menu.my-orders', $order->location->code) }}"
                   aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Back to previous page' : 'الرجوع للصفحة السابقة' }}">
                    <i class="fa-solid {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i>
                    <span>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Back' : 'رجوع' }}</span>
                </a>
            </div>

            <div class="orderHead">
                <div>
                    <span class="eyebrow">تفاصيل الطلب</span>
                    <h1><bdi>{{ $order->order_number }}#</bdi></h1>
                </div>
                <div class="track-status-trigger" id="tishStatusMini">
                <span class="status" id="label" data-order-state="loading" aria-live="polite">
                    <span class="statusDot" aria-hidden="true"><i id="trackStateIcon" class="fa-solid fa-bag-shopping"></i></span>
                    <span id="tishStatusMiniText">جاري تحديث الحالة</span>
                </span>
                </div>
            </div>

            <div class="progress" aria-label="مراحل الطلب">
                <div class="progressLine">
                    <div class="progressItem on" data-stage="0">
                        <span class="dot"><i class="fa-solid fa-bag-shopping"></i></span>
                        <span>تم الاستلام</span>
                    </div>
                    <div class="progressItem" data-stage="1">
                        <span class="dot"><i class="fa-solid fa-check"></i></span>
                        <span>تم التأكيد</span>
                    </div>
                    <div class="progressItem" data-stage="2">
                        <span class="dot"><i class="fa-solid fa-fire-burner"></i></span>
                        <span>قيد التحضير</span>
                    </div>
                    <div class="progressItem" data-stage="3">
                        <span class="dot"><i class="fa-solid fa-house"></i></span>
                        <span>جاهز</span>
                    </div>
                </div>
            </div>


            <div class="paymentSummary" id="paymentSummary" aria-live="polite" aria-atomic="true">
                <div class="paymentSummaryIcon" aria-hidden="true"><i class="fa-solid fa-credit-card"></i></div>
                <div class="paymentSummaryText">
                    <strong>حالة الدفع</strong>
                    <small id="paymentDescription">يتم تحديث حالة الدفع تلقائيًا.</small>
                </div>
                <span class="paymentSummaryBadge" id="paymentBadge" data-payment-state="unknown">جاري التحديث</span>
            </div>

            <a class="tish-track-pay" id="trackPay" href="{{ $statusPayload['pay_url'] ?? '#' }}" style="display:{{ empty($statusPayload['pay_url']) ? 'none' : 'grid' }}">أكمل الدفع</a>

            {{-- TISH-LATE-PROOF-V276 --}}
            <section id="tishLateProof" hidden>
                <form id="tishLateProofForm"
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{ route('customer-menu.payment-proof', ['token' => $order->public_token]) }}">

                    @csrf

                    <strong>إرفاق إثبات التحويل</strong>

                    <p>يمكنك إرفاق إشعار الدفع دون إنشاء طلب جديد.</p>

                    <label class="tish-late-proof-picker">
                        <i class="fa-solid fa-cloud-arrow-up"
                            aria-hidden="true"></i>

                        <span>اختر صورة أو PDF</span>

                        <input type="file"
                            name="payment_proof"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            required>
                    </label>

                    <small>الحد الأقصى 5 ميجابايت</small>

                    <button type="submit">
                        إرسال إثبات الدفع
                    </button>
                </form>
            </section>

            <div id="tishLateProofFeedback"
                role="status" aria-live="polite"></div>


            {{-- TISH-PAYMENT-RETRY-V282 --}}

            <section id="tishPaymentRetry" hidden>

                {{-- TISH-PAYMENT-RETRY-POPUP-V2821 --}}

                <button type="button"
                    id="tishOpenRetry"
                    aria-haspopup="dialog"
                    aria-controls="tishRetryDialog">

                    <i class="fa-solid fa-rotate-right"
                        aria-hidden="true"></i>

                    <span
                        data-retry-ar="إعادة تقديم الحوالة"
                        data-retry-en="Resubmit transfer">
                    </span>

                </button>

                <small id="tishRetryRemaining"
                    data-retry-ar="متبقي لديك محاولة إضافية واحدة فقط."
                    data-retry-en="You have one additional attempt remaining.">
                </small>

                <dialog id="tishRetryDialog"
                    aria-labelledby="tishRetryDialogTitle">

                    <button type="button"
                        id="tishCloseRetry"
                        aria-label="إغلاق">
                        ×
                    </button>

                <form id="tishPaymentRetryForm"
                    method="POST"
                    enctype="multipart/form-data"
                    action="{{ route('customer-menu.payment-retry', ['token' => $order->public_token]) }}">

                    @csrf

                    <h3 id="tishRetryDialogTitle"
                        data-retry-ar="إعادة تقديم إثبات التحويل"
                        data-retry-en="Resubmit transfer evidence"></h3>

                    <p data-retry-ar="يمكنك إعادة تقديم الحوالة مرة واحدة فقط."
                        data-retry-en="You can resubmit your transfer only once."></p>

                    <small data-retry-ar="لا تحول المبلغ مرة أخرى إذا كنت قد أرسلته بالفعل."
                        data-retry-en="Do not send the amount again if you already transferred it."></small>

                    <fieldset id="tishRetryModes">

                        @foreach(\App\Models\PaymentMethod::CUSTOMER_EVIDENCE_MODES as $mode)

                            <label class="tish-retry-mode"
                                data-mode="{{ $mode }}">

                                <input type="radio"
                                    name="payment_evidence_mode"
                                    value="{{ $mode }}"
                                    disabled>

                                <span></span>

                            </label>

                        @endforeach

                    </fieldset>

                    <label id="tishRetrySender" hidden>
                        <span data-retry-ar="اسم صاحب الحساب"
                            data-retry-en="Sender's account name"></span>

                        <input type="text"
                            name="sender_name"
                            maxlength="150"
                            autocomplete="off"
                            disabled>
                    </label>

                    <label id="tishRetryLast4" hidden>
                        <span data-retry-ar="آخر أربعة أرقام (اختياري)"
                            data-retry-en="Last 4 digits (optional)"></span>

                        <input type="text"
                            name="sender_account_last4"
                            inputmode="numeric"
                            pattern="[0-9]{4}"
                            maxlength="4"
                            autocomplete="off"
                            disabled>
                    </label>

                    <label id="tishRetryProof" hidden>
                        <span data-retry-ar="إرفاق صورة أو PDF"
                            data-retry-en="Attach image or PDF"></span>

                        <input type="file"
                            name="payment_proof"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            disabled>
                        <small>Max 5 MB</small>
                    </label>

                    <button type="submit"
                        data-retry-ar="إعادة إرسال الحوالة للتحقق"
                        data-retry-en="Resubmit transfer for review">
                    </button>

                </form>

                    <div id="tishRetryPopupFeedback"
                        role="status"
                        aria-live="polite"></div>

                </dialog>

            </section>

            <div id="tishRetryFeedback"
                role="status"
                aria-live="polite"></div>


            <div class="notice" id="statusDescription"></div>
            <div class="tish-prep-clock" id="tishMainPrepClock" hidden>
                <div class="tish-prep-ring" role="timer" aria-live="off">
                    <strong class="tish-prep-digits" dir="ltr">--:--</strong>
                    <small>الوقت التقديري المتبقي</small>
                </div>
            </div>
            <div class="notice" id="eta"></div>
            <div class="customer-status-alert" id="customerStatusAlert" role="status" aria-live="polite"></div>

            <div class="notice" id="customerMessage"></div>

            {{-- Shown by view-order-feedback.js once the order was received. --}}
            <section id="tishFeedback" class="tish-feedback" aria-labelledby="tishFeedbackTitle" hidden>
                <h2 id="tishFeedbackTitle">كيف كان طلبك؟</h2>
                <form id="tishFeedbackForm">
                    <div class="tish-stars" role="radiogroup" aria-labelledby="tishFeedbackTitle">
                        @foreach([1 => 'سيئ', 2 => 'ضعيف', 3 => 'عادي', 4 => 'جيد', 5 => 'ممتاز'] as $star => $word)
                            <label><input type="radio" name="rating" value="{{ $star }}" aria-label="{{ $word }}"><i class="fa-solid fa-star" aria-hidden="true"></i></label>
                        @endforeach
                    </div>
                    <div id="tishFeedbackMore" hidden>
                        <fieldset id="tishFeedbackReasons" hidden>
                            <legend>شو اللي ما كان مضبوط؟</legend>
                            @foreach(\App\Services\Restaurant\OrderFeedback::REASONS as $key => $reason)
                                <label><input type="checkbox" name="reasons" value="{{ $key }}"><span>{{ $reason }}</span></label>
                            @endforeach
                        </fieldset>
                        <textarea name="note" rows="2" maxlength="500" placeholder="بدك تحكيلنا شي؟ (اختياري)" aria-label="ملاحظتك"></textarea>
                        <button type="submit" class="action">إرسال التقييم</button>
                    </div>
                </form>
                <p id="tishFeedbackMessage" role="status" aria-live="polite"></p>
            </section>


            {{-- TISH-TRACK-PAPER-V281 --}}
            <section id="tishMainAlerts">

                <button type="button"
                    id="tishMainAlertsButton"
                    aria-pressed="false"
                    aria-describedby="tishMainAlertsHint"
                    disabled>

                    <i class="fa-solid fa-bell"
                        aria-hidden="true"></i>

                    <span id="tishMainAlertsText">
                        تفعيل صوت وإشعارات الطلب
                    </span>

                </button>

                <small id="tishMainAlertsHint">
                    فعّل التنبيهات لتسمع صوتًا عند تغيّر حالة الطلب.
                </small>

            </section>

            <div class="track-summary">
            <div class="sectionTitle">
                <h2>ملخص الطلب</h2>
                <span class="live">تحديث تلقائي</span>
            </div>
            
<div class="items tish-receipt-v5">

    <div class="tish-receipt-row tish-receipt-head">
        <span>الصنف</span>
        <span>الكمية</span>
        <span>السعر</span>
    </div>

    @foreach($displayOrderItems as $item)

        @php
            $qty = (float) $item->quantity;
            $addons = $item->modifiers;

            $addonUnitTotal = (float) $addons
                ->sum('total_delta_snapshot');

            $baseTotal = round(
                (float) $item->line_total
                - ($addonUnitTotal * $qty), 2
            );

            $formatQty = static fn ($value) =>
                rtrim(rtrim(number_format(
                    (float) $value, 3, '.', ''
                ), '0'), '.');
        @endphp

        <div class="tish-receipt-group">

            <div class="tish-receipt-row tish-receipt-main">

                <span>
                    {{ $item->product
                        ? \App\Support\CustomerMenuLanguage::name(
                            $item->product->name,
                            $item->product->name_ar
                        )
                        : $item->product_name }}
                </span>

                <bdi>{{ $formatQty($qty) }}</bdi>

                <bdi>
                    {{ $menuCurrencySymbol }}
                    {{ number_format($baseTotal, 2) }}
                </bdi>

            </div>

            @foreach($addons as $addon)

                <div class="tish-receipt-row tish-receipt-addon">

                    <span>
                        + {{ $addon->modifier_name_snapshot }}
                    </span>

                    <bdi>
                        {{ $formatQty(
                            (float) $addon->quantity * $qty
                        ) }}
                    </bdi>

                    <bdi>
                        {{ $menuCurrencySymbol }}
                        {{ number_format(
                            (float) $addon->total_delta_snapshot
                            * $qty, 2
                        ) }}
                    </bdi>

                </div>

            @endforeach

        </div>

    @endforeach

</div>

<div class="total">
                <span>الإجمالي</span>
                <span><bdi>{{ $menuCurrencySymbol }} {{ number_format($order->total_amount,2) }}</bdi></span>
            </div>

            </div>

            <div class="footerActions" id="tishLiveInvoiceActions" hidden>
                    <button class="action secondary" id="saveInvoiceImage" type="button"><i class="fa-solid fa-download" aria-hidden="true"></i> حفظ الفاتورة كصورة</button>
                    <span id="tishInvoicePngFeedback" role="status" aria-live="polite"></span>
                    

                    <a class="action secondary" href="{{ route('customer-menu.invoice', ['token' => $order->public_token]) }}">
                        عرض الفاتورة
                    </a>
            </div>
        </section>
    </main>


    
        


<div class="tish-status-overlay" id="tishStatusOverlay" role="dialog" aria-modal="true" aria-labelledby="tishPopupTitle" aria-hidden="true">
        <div class="tish-status-sheet">
            <button type="button" class="tish-status-close" id="tishPopupClose" aria-label="إغلاق">×</button>
            <div class="tish-status-icon" aria-hidden="true"><img src="/assets/tish-paper/brand/tish-logo.svg" alt=""></div>
            <small>طلب #{{ $order->order_number }}</small>
            <h2 id="tishPopupTitle">حالة طلبك</h2>
            <p id="tishPopupDescription"></p>
            <div class="tish-status-items">
                @foreach($displayOrderItems as $item)
                    
        <div class="tish-track-popup-item">
            <strong>
                {{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}
                ×
                {{ $item->product ? \App\Support\CustomerMenuLanguage::name($item->product->name, $item->product->name_ar) : $item->product_name }}
            </strong>
        
        @if($item->modifiers->isNotEmpty())
            <span class="tish-track-modifier-list">
                @foreach($item->modifiers as $addon)
                    <span class="tish-track-modifier">
                        <span>
                            + {{ $addon->modifier_name_snapshot }}
                        </span>
                        <bdi>× {{ $addon->quantity }}</bdi>
                    </span>
                @endforeach
            </span>
        @endif
    
        </div>
        
                @endforeach
            </div>
            <div class="tish-prep-clock" id="tishPopupPrepClock" hidden>
                <div class="tish-prep-ring" role="timer" aria-live="off">
                    <strong class="tish-prep-digits" dir="ltr">--:--</strong>
                    <small>الوقت التقديري المتبقي</small>
                </div>
            </div>
            <p id="tishPopupEta"></p>
            <div class="tish-popup-alert-settings">
        <button type="button" id="enableOrderAlerts" data-alert-state="off" aria-pressed="false" aria-label="تفعيل صوت وإشعارات الطلب" title="تفعيل صوت وإشعارات الطلب" aria-describedby="alertPermissionHint">
                <i class="fa-solid fa-bell-slash" aria-hidden="true"></i>
            </button>
        <span>تفعيل أو إيقاف صوت وإشعارات الطلب</span>
    </div>
    <div class="tish-status-actions">
                <button type="button" id="tishPopupFollow">متابعة طلبي</button>
                <button type="button" id="tishPopupDismiss">إغلاق</button>
            </div>
        </div>
    </div>

    {{-- Tracking belongs to My Orders; all destinations use the order's branch. --}}
    @include('customer-menu.partials.bottom-nav', ['activeNav' => 'orders'])
    @include('customer-menu.partials.nav-badge-sync')
    {{-- Register the service worker without adding a floating install control to tracking. --}}
    <script>
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js', {updateViaCache:'none'})
            .then(registration => registration.update()).catch(() => {});
    }
    </script>
    <script src="{{ asset('assets/js/customer-menu/tish-invoice-image-v3.js') }}?v=287"></script>

    <script>
        const menuT = text => window.CustomerMenuI18n.t(text);
        const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
        const url = @json(route('customer-menu.status',$order->public_token));
        const initialStatus = @json($statusPayload ?? null);
        const label = document.querySelector('#label span:last-child');
        const paymentBadge = document.getElementById('paymentBadge');

        const lateProof = document.getElementById('tishLateProof');
        const lateProofForm = document.getElementById('tishLateProofForm');
        const lateProofFeedback = document.getElementById('tishLateProofFeedback');

        let lateProofBusy = false;
        let lateProofUploaded = false;

        lateProofForm.addEventListener('submit', async event => {
            event.preventDefault();

            if (lateProofBusy || lateProofUploaded) return;

            const input = lateProofForm.querySelector(
                '[name="payment_proof"]'
            );

            const file = input.files?.[0];

            if (!file || file.size > 5 * 1024 * 1024) {
                lateProofFeedback.textContent = menuT(
                    'اختر ملفًا لا يتجاوز 5 ميجابايت.'
                );
                return;
            }

            lateProofBusy = true;

            const button = lateProofForm.querySelector(
                '[type="submit"]'
            );

            button.disabled = true;

            lateProofFeedback.textContent =
                menuT('جاري رفع إثبات الدفع...');

            try {

                const response = await fetch(lateProofForm.action, {
                    method:'POST',
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'},
                    body:new FormData(lateProofForm)
                });

                const result = await response.json();

                if (!response.ok || result.ok !== true) {
                    throw new Error(
                        Object.values(result.errors || {}).flat()[0]
                        || 'تعذر رفع إثبات الدفع.'
                    );
                }

                lateProofUploaded = true;
                lateProofForm.reset();
                lateProof.hidden = true;

                lateProofFeedback.textContent = menuT(
                    'تم إرفاق الإثبات. الحوالة بانتظار التحقق.'
                );

                poll();

            } catch (error) {

                lateProofFeedback.textContent =
                    menuT(error.message || 'تعذر رفع الملف.');

                poll();

            } finally {

                lateProofBusy = false;
                button.disabled = false;
            }
        });
        const paymentDescription = document.getElementById('paymentDescription');
        const eta = document.querySelector('#eta');
        const statusDescription = document.querySelector('#statusDescription');
        const customerMessage = document.querySelector('#customerMessage');
        const card = document.querySelector('#trackingCard');
        const stages = [...document.querySelectorAll('[data-stage]')];

        const statusText = {
            pending: 'تم استلام الطلب',
            received: 'تم استلام الطلب',
            confirmed: 'تم تأكيد الطلب',
            accepted: 'تم تأكيد الطلب',
            preparing: 'جاري تجهيز طلبك',
            ready: 'طلبك جاهز',
            completed: 'تم إكمال الطلب',
            cancelled: 'تم إلغاء الطلب',
            canceled: 'تم إلغاء الطلب'
        };

        const alertsButton = document.getElementById('enableOrderAlerts');
        const alertsHint = document.getElementById('alertPermissionHint');
        const alertBox = document.getElementById('customerStatusAlert');
        const orderNumber = @json((string) $order->order_number);
        const alertKey = 'tish-order-alerts:' + orderNumber;
        let lastNotifiedState = null;
        let lastNotifiedMessage = null;
        let alertsEnabled = sessionStorage.getItem(alertKey) === 'enabled';
        let audioContext = null;
        const pushKeyUrl = @json(route('customer-menu.push.public-key'));
        const pushSaveUrl = @json(route('customer-menu.push.save', $order->public_token));
        const pushDeleteUrl = @json(route('customer-menu.push.delete', $order->public_token));
        const csrfToken = @json(csrf_token());
        const pushEnabledKey = 'tish-push:' + url;
        let pushSubscribed = localStorage.getItem(pushEnabledKey) === 'yes';
        let pushErrorMessage = '';
        let alertsBusy = false;
        function base64UrlToBytes(base64) {
            const binary = atob(base64.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - base64.length % 4) % 4));
            return Uint8Array.from(binary, char => char.charCodeAt(0));
        }
        async function enableTishBackgroundPush() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !window.isSecureContext) {
                throw new Error('هذا الجهاز لا يدعم إشعارات الخلفية على هذه الصفحة.');
            }
            const configResponse = await fetch(pushKeyUrl, {cache:'no-store', credentials:'same-origin'});
            if (!configResponse.ok) throw new Error('تعذر قراءة إعدادات إشعارات الخلفية.');
            const config = await configResponse.json();
            if (!config.enabled || !config.public_key) throw new Error('إشعارات الخلفية تحتاج إعداد مفاتيح VAPID على السيرفر.');
            if (!('Notification' in window)) throw new Error('إشعارات النظام غير مدعومة على هذا الجهاز.');
            if (Notification.permission !== 'granted') {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') throw new Error('لم يتم منح إذن الإشعارات.');
            }
            const registration = await navigator.serviceWorker.register('/sw.js', {scope:'/'});
            const ready = await navigator.serviceWorker.ready;
            const subscribed = await ready.pushManager.getSubscription();
            const subscription = subscribed || await ready.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: base64UrlToBytes(config.public_key)
            });
            const json = subscription.toJSON();
            const response = await fetch(pushSaveUrl, {
                method:'POST', credentials:'same-origin',
                headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrfToken},
                body:JSON.stringify({endpoint:json.endpoint, keys:json.keys})
            });
            if (!response.ok) throw new Error('تعذر حفظ اشتراك الجهاز في السيرفر.');
            pushSubscribed = true;
            localStorage.setItem(pushEnabledKey, 'yes');
            refreshAlertsHint();
        }

        const tishOverlay = document.getElementById('tishStatusOverlay');
        const tishMini = document.getElementById('tishStatusMini');
        const tishPopupTitle = document.getElementById('tishPopupTitle');
        const tishPopupDescription = document.getElementById('tishPopupDescription');
        const tishPopupEta = document.getElementById('tishPopupEta');
        let lastPopupState = '';
        let tishDeadlineMs = null;
        let tishDurationSeconds = 0;
        let tishClockOffsetMs = 0;
        const prepClocks = [document.getElementById('tishMainPrepClock'), document.getElementById('tishPopupPrepClock')];
        const tishTimeFormat = seconds => {
            const minutes = Math.floor(seconds / 60);
            return String(minutes).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
        };
        function hideTishCountdown() {
            prepClocks.forEach(clock => { clock.hidden = true; });
        }
        function renderTishCountdown() {
            const data = window.tishLatestTracking || {};
            if (!tishDeadlineMs || data.state !== 'preparing') {
                hideTishCountdown();
                return;
            }
            const remaining = Math.max(0, Math.ceil((tishDeadlineMs - (Date.now() - tishClockOffsetMs)) / 1000));
            const progress = Math.max(0, Math.min(100, remaining / Math.max(1, tishDurationSeconds) * 100));
            prepClocks.forEach(clock => {
                clock.hidden = false;
                clock.querySelector('.tish-prep-ring').style.setProperty('--prep-progress', progress + '%');
                clock.querySelector('.tish-prep-digits').textContent = tishTimeFormat(remaining);
            });
            const notes = [];
            if (!remaining) notes.push(menuT('انتهى الوقت التقديري، ننتظر تحديث المطبخ'));
            if (data.preparation_has_queued_tickets) notes.push(menuT('بعض الأصناف ما زالت بانتظار التحضير'));
            const message = notes.join(' · ');
            eta.textContent = message;
            eta.classList.toggle('show', Boolean(message));
            tishPopupEta.textContent = message;
        }
        setInterval(renderTishCountdown, 1000);
        function setTishDeadline(data) {
            const serverNow = Date.parse(data.server_time || '');
            if (Number.isFinite(serverNow)) tishClockOffsetMs = Date.now() - serverNow;
            const date = data.state === 'preparing' && typeof data.preparation_deadline_at === 'string'
                ? Date.parse(data.preparation_deadline_at) : NaN;
            tishDeadlineMs = Number.isFinite(date) ? date : null;
            tishDurationSeconds = Number(data.preparation_duration_seconds) || 0;
            if (!tishDeadlineMs) hideTishCountdown();
        }
        function showTishEstimate(data) {
            // The preparation clock and its messages are visible only while
            // the kitchen is preparing the order. No queue countdown.
            const state = String(data.state || '').toLowerCase();
            let message = '';
            if (state === 'preparing') {
                if (tishDeadlineMs) { renderTishCountdown(); return; }
                message = menuT(data.preparation_has_queued_tickets
                    ? 'بعض الأصناف ما زالت بانتظار التحضير'
                    : 'بانتظار تحديث وقت التحضير من المطعم');
            }
            hideTishCountdown();
            eta.textContent = message;
            eta.classList.toggle('show', Boolean(message));
            tishPopupEta.textContent = message;
        }
        function closeTishPopup() {
            tishOverlay.classList.remove('is-open');
            tishOverlay.setAttribute('aria-hidden','true');
            tishMini.classList.add('is-visible');
            document.getElementById('tishPaperBell')?.focus();
        }
        function openTishPopup(data) {
            const state = String(data.state || 'received').toLowerCase();
            tishOverlay.dataset.state = state;
            tishPopupTitle.textContent = ({
                received:'وصلنا طلبك!', accepted:'اعتمدنا طلبك!',
                preparing:'طلبك على السماش 🔥',ready:'طلبك جاهز، بالعافية!',
                completed:'بالعافية عليك!',cancelled:'تم إلغاء الطلب'
            })[state] || data.label || 'تحديث طلبك';
            tishPopupDescription.textContent = data.customer_message || data.description || '';
            showTishEstimate(data);
            tishOverlay.classList.add('is-open');
            tishOverlay.setAttribute('aria-hidden','false');
            tishMini.classList.remove('is-visible');
            document.getElementById('tishPopupClose').focus();
        }
        ['tishPopupClose','tishPopupDismiss','tishPopupFollow'].forEach(id => {
            document.getElementById(id)?.addEventListener('click',closeTishPopup);
        });
        document.getElementById('tishPaperBell')?.addEventListener('click',() => {
            if (window.tishLatestTracking) openTishPopup(window.tishLatestTracking);
        });
        document.addEventListener('keydown',event => {
            if (event.key === 'Escape' && tishOverlay.classList.contains('is-open')) closeTishPopup();
        });
        tishOverlay?.addEventListener('click',event => {
            if (event.target === tishOverlay) closeTishPopup();
        });

        // An original, synthesized smash sizzle; no external audio assets.
        function playTishSmash() {
            if (!alertsEnabled) return;
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                audioContext = audioContext || new Ctx();
                if (audioContext.state !== 'running') return;
                const now = audioContext.currentTime;
                const duration = .34;
                const buffer = audioContext.createBuffer(1, Math.ceil(audioContext.sampleRate * duration), audioContext.sampleRate);
                const channel = buffer.getChannelData(0);
                for (let i = 0; i < channel.length; i++) {
                    const t = i / audioContext.sampleRate;
                    channel[i] = (Math.random() * 2 - 1) * Math.exp(-t * 13);
                }
                const noise = audioContext.createBufferSource();
                noise.buffer = buffer;
                const filter = audioContext.createBiquadFilter();
                filter.type = 'lowpass';
                filter.frequency.setValueAtTime(1300, now);
                filter.frequency.exponentialRampToValueAtTime(240, now + duration);
                const gain = audioContext.createGain();
                gain.gain.setValueAtTime(.0001, now);
                gain.gain.exponentialRampToValueAtTime(.34, now + .015);
                gain.gain.exponentialRampToValueAtTime(.0001, now + duration);
                noise.connect(filter).connect(gain).connect(audioContext.destination);
                noise.start(now);
                noise.stop(now + duration);
            } catch (error) { console.warn('TISH smash unavailable:', error); }
        }

        function playOrderChime() {
            if (!alertsEnabled) return;
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                audioContext = audioContext || new AudioContext();
                if (audioContext.state === 'suspended') audioContext.resume().catch(() => {});
                if (audioContext.state !== 'running') return;
                [0, 0.16].forEach((delay, index) => {
                    const oscillator = audioContext.createOscillator();
                    const gain = audioContext.createGain();
                    oscillator.type = 'sine';
                    oscillator.frequency.value = index ? 880 : 660;
                    gain.gain.setValueAtTime(.0001, audioContext.currentTime + delay);
                    gain.gain.exponentialRampToValueAtTime(.13, audioContext.currentTime + delay + .015);
                    gain.gain.exponentialRampToValueAtTime(.0001, audioContext.currentTime + delay + .22);
                    oscillator.connect(gain).connect(audioContext.destination);
                    oscillator.start(audioContext.currentTime + delay);
                    oscillator.stop(audioContext.currentTime + delay + .23);
                });
            } catch (error) { console.warn('Audio notification unavailable:', error); }
        }

        function refreshAlertsHint() {
            if (!alertsButton || !alertsHint) return;
            const enabled = alertsEnabled || pushSubscribed;
            alertsButton.dataset.alertState = enabled ? 'on' : 'off';
            alertsButton.setAttribute('aria-pressed', String(enabled));
            const icon = alertsButton.querySelector('i');
            if (icon) icon.className = 'fa-solid ' + (enabled ? 'fa-bell' : 'fa-bell-slash');
            const action = menuT(enabled ? 'إيقاف صوت وإشعارات الطلب' : 'تفعيل صوت وإشعارات الطلب');
            const detail = pushErrorMessage
                ? menuT(enabled && alertsEnabled && !pushSubscribed
                    ? 'التنبيهات داخل الصفحة مفعّلة. إشعارات الخلفية غير متاحة حاليًا.'
                    : 'تعذر تحديث إشعارات الخلفية. حاول مرة أخرى.')
                : menuT(pushSubscribed && alertsEnabled
                    ? 'الصوت وإشعارات الخلفية مفعّلان على هذا الجهاز.'
                    : (pushSubscribed ? 'إشعارات الخلفية مفعّلة.' : (alertsEnabled ? 'التنبيهات داخل الصفحة مفعّلة.' : 'التنبيهات غير مفعّلة.')));
            alertsButton.setAttribute('aria-label', action);
            alertsButton.title = action + ' — ' + detail;
            alertsHint.textContent = detail;
            alertsButton.disabled = alertsBusy;
            alertsButton.setAttribute('aria-busy', String(alertsBusy));
        }

        async function disableTishOrderPush() {
            if (!pushSubscribed) return;
            if (!('serviceWorker' in navigator)) throw new Error('Service worker unavailable');
            const registration = await navigator.serviceWorker.getRegistration('/');
            const subscription = await registration?.pushManager?.getSubscription();
            if (subscription) {
                const response = await fetch(pushDeleteUrl, {
                    method:'DELETE', credentials:'same-origin',
                    headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':csrfToken},
                    body:JSON.stringify({endpoint:subscription.endpoint})
                });
                if (!response.ok) throw new Error('Order push removal failed');
            }
            // Remove this order only; the shared browser subscription is used by other orders.
            pushSubscribed = false;
            localStorage.removeItem(pushEnabledKey);
        }

        alertsButton?.addEventListener('click', async () => {
            if (alertsBusy) return;
            const turningOff = alertsEnabled || pushSubscribed;
            alertsBusy = true;
            pushErrorMessage = '';
            if (turningOff) {
                alertsEnabled = false;
                sessionStorage.removeItem(alertKey);
            } else {
                alertsEnabled = true;
                sessionStorage.setItem(alertKey, 'enabled');
            }
            refreshAlertsHint();
            try {
                if (turningOff) {
                    await disableTishOrderPush();
                } else {
                    try {
                        const AudioContext = window.AudioContext || window.webkitAudioContext;
                        if (AudioContext) {
                            audioContext = audioContext || new AudioContext();
                            await audioContext.resume();
                        }
                    } catch (error) { console.warn('Audio could not start:', error); }
                    if ('Notification' in window && Notification.permission === 'default' && window.isSecureContext) {
                        try { await Notification.requestPermission(); } catch (error) {}
                    }
                    await enableTishBackgroundPush();
                }
            } catch (error) {
                pushErrorMessage = String(error.message || error);
                console.warn('TISH order notification update:', error);
            } finally {
                alertsBusy = false;
                refreshAlertsHint();
            }
        });
        refreshAlertsHint();

        function notifyStatusChange(data) {
            const state = String(data.state || '').toLowerCase();
            const message = String(data.customer_message || '');
            // Initial render is not a change and must never play a false alert.
            if (lastNotifiedState === null) {
                lastNotifiedState = state;
                lastNotifiedMessage = message;
                lastPopupState = state;
                window.tishLatestTracking = data;
            document.dispatchEvent(new CustomEvent('tish:tracking', {detail: data}));

                // Not over the payment button while the order still has to be paid.
                if (!data.pay_url && ['received','accepted','confirmed'].includes(state)) {
                    const key = 'tish-first-popup:' + orderNumber + ':' + state;
                    try {
                        if (!sessionStorage.getItem(key)) {
                            sessionStorage.setItem(key, '1');
                            openTishPopup(data);
                        }
                    } catch (_) {}
                }
                tishMini.classList.add('is-visible');
                document.getElementById('tishStatusMiniText').textContent = menuT(data.label || 'متابعة الطلب');
                return;
            }
            if (state === lastNotifiedState && message === lastNotifiedMessage) return;
            lastNotifiedState = state;
            lastNotifiedMessage = message;
            // Only real state transitions open the paper card; a customer message alone
            // still uses the existing text alert without replaying the status animation.
            // TISH-CUSTOMER-TRACK-V3
            if (
                state !== lastPopupState &&
                ['received','accepted','confirmed'].includes(state)
            ) openTishPopup(data);
            lastPopupState = state;
            const title = menuT(data.label || statusText[state] || 'تحديث طلبك');
            alertBox.textContent = title + (message ? ' — ' + menuF('رسالة من الفرع: {message}', {message}) : '');
            alertBox.classList.remove('show');
            if (alertsEnabled) {
                if (state === 'preparing') {
                    // localStorage allows tabs to deduplicate audible transition.
                    const soundKey = 'tish-smash:' + url + ':' + (data.event_at || state);
                    if (localStorage.getItem(soundKey) !== 'played') {
                        localStorage.setItem(soundKey, 'played');
                        playTishSmash();
                    }
                } else {
                    playOrderChime();
                }
                if (navigator.vibrate) navigator.vibrate([120, 60, 120]);
                if (!pushSubscribed && 'Notification' in window && Notification.permission === 'granted') {
                    try {
                        const notification = new Notification(title, {
                            body: menuT(message || data.description || 'تم تحديث حالة طلبك.'),
                            tag: 'tish-order-status-' + orderNumber,
                        });
                        notification.onclick = () => { window.focus(); notification.close(); };
                    } catch (error) { console.warn('System notification unavailable:', error); }
                }
            }
        }


        // TISH-PAYMENT-RETRY-V282

        const retrySection =
            document.getElementById('tishPaymentRetry');

        const retryForm =
            document.getElementById('tishPaymentRetryForm');

        const retryFeedback =
            document.getElementById('tishRetryFeedback');

        let retryBusy = false;
        let retrySent = false;

        // TISH-PAYMENT-RETRY-POPUP-V2821

        const retryDialog =
            document.getElementById('tishRetryDialog');

        const retryOpenButton =
            document.getElementById('tishOpenRetry');

        const retryCloseButton =
            document.getElementById('tishCloseRetry');

        const retryPopupFeedback =
            document.getElementById('tishRetryPopupFeedback');

        retryOpenButton.addEventListener('click', () => {

            if (retrySection.hidden || retrySent) return;

            retryCloseButton.setAttribute(
                'aria-label',
                retryEnglish() ? 'Close' : 'إغلاق'
            );

            retryPopupFeedback.textContent =
                retryFeedback.textContent;

            if (!retryDialog.open) {
                retryDialog.showModal();
            }
        });

        retryCloseButton.addEventListener('click', () => {
            retryDialog.close();
        });

        new MutationObserver(() => {

            retryPopupFeedback.textContent =
                retryFeedback.textContent;

        }).observe(retryFeedback, {
            childList:true,
            characterData:true,
            subtree:true
        });

        function retryEnglish() {
            return document.documentElement.lang
                .toLowerCase().startsWith('en')
                || document.documentElement.dir === 'ltr';
        }

        function applyRetryFields() {

            const mode = retryForm.querySelector(
                'input[name="payment_evidence_mode"]:checked'
            )?.value;

            const fields = [
                ['tishRetrySender', mode === 'manual', true],
                ['tishRetryLast4', mode === 'manual', false],
                ['tishRetryProof', mode === 'upload', true]
            ];

            for (const [id, visible, required] of fields) {

                const field = document.getElementById(id);
                const input = field.querySelector('input');

                field.hidden = !visible;
                input.disabled = !visible;
                input.required = visible && required;
            }
        }

        function syncPaymentRetry(data) {

            if (retryBusy) return;

            const policy = data.payment_retry || {};

            retrySection.hidden =
                retrySent || policy.available !== true;

            if (retrySection.hidden) {

                if (retryDialog.open) {
                    retryDialog.close();
                }

                const review = String(
                    data.payment_review_state || ''
                );

                const paymentStatus = String(
                    data.payment_status || ''
                );

                const orderState = String(
                    data.state || ''
                );

                if (
                    paymentStatus === 'paid'
                    || ['cancelled','completed'].includes(orderState)
                ) {

                    retryFeedback.textContent = '';
                    return;
                }

                if (
                    policy.used
                    && review === 'pending_verification'
                ) {

                    retryFeedback.textContent = retryEnglish()

                        ? 'Your final transfer attempt is under review.'

                        : 'تم استلام المحاولة الأخيرة، وجاري التحقق من الحوالة.';

                    return;
                }

                if (
                    policy.used
                    && data.payment_review_state === 'rejected'
                ) {
                    retryFeedback.textContent = retryEnglish()
                        ? 'Your final attempt was not approved. Please contact the restaurant.'
                        : 'لم يتم اعتماد المحاولة الأخيرة. لا توجد محاولات إضافية، يرجى التواصل مع المطعم.';
                }

                return;
            }

            const english = retryEnglish();

            retrySection.querySelectorAll(
                '[data-retry-ar]'
            ).forEach(el => {
                el.textContent = english
                    ? el.dataset.retryEn
                    : el.dataset.retryAr;
            });

            const modes = policy.modes || [];

            const labels = {
                upload: ['إرفاق إشعار التحويل','Upload receipt'],
                manual: ['إدخال اسم المحوّل','Sender account name']
            };

            const radios = [
                ...retryForm.querySelectorAll(
                    'input[name="payment_evidence_mode"]'
                )
            ];

            for (const radio of radios) {

                const allowed = modes.includes(radio.value);

                radio.disabled = !allowed;
                radio.closest('label').hidden = !allowed;

                if (!allowed) radio.checked = false;

                radio.nextElementSibling.textContent =
                    labels[radio.value][english ? 1 : 0];
            }

            if (!radios.some(r => r.checked)) {
                const first = radios.find(r => !r.disabled);
                if (first) first.checked = true;
            }

            applyRetryFields();
        }

        retryForm.addEventListener('change', event => {

            if (event.target.name === 'payment_evidence_mode') {
                applyRetryFields();
            }
        });

        retryForm.addEventListener('submit', async event => {

            event.preventDefault();

            if (retryBusy || retrySent || retrySection.hidden) {
                return;
            }

            if (!retryForm.reportValidity()) return;

            const file = retryForm.querySelector(
                '[name="payment_proof"]'
            ).files[0];

            const proofInput = retryForm.querySelector(
                '[name="payment_proof"]'
            );

            if (!proofInput.disabled && file
                && file.size > 5 * 1024 * 1024) {

                retryFeedback.textContent =
                    retryEnglish()
                        ? 'Maximum file size is 5 MB.'
                        : 'الحد الأقصى لحجم الملف 5 ميجابايت.';

                return;
            }

            const confirmed = window.confirm(
                retryEnglish()
                    ? 'This is your only additional attempt. Submit now?'
                    : 'هذه محاولتك الإضافية الوحيدة. هل تريد إرسالها الآن؟'
            );

            if (!confirmed) return;

            retryBusy = true;

            const button = retryForm.querySelector(
                'button[type="submit"]'
            );

            button.disabled = true;

            retryFeedback.textContent = retryEnglish()
                ? 'Submitting...'
                : 'جاري إعادة تقديم الحوالة...';

            try {

                const response = await fetch(retryForm.action, {
                    method:'POST',
                    credentials:'same-origin',
                    cache:'no-store',
                    headers:{Accept:'application/json'},
                    body:new FormData(retryForm)
                });

                const result = await response.json();

                if (!response.ok || !result.ok) {
                    throw new Error(
                        Object.values(result.errors || {}).flat()[0]
                        || result.message
                        || 'تعذر إرسال الحوالة.'
                    );
                }

                retrySent = true;

                if (retryDialog.open) {
                    retryDialog.close();
                }

                retryForm.reset();

                retrySection.hidden = true;

                retryFeedback.textContent = retryEnglish()
                    ? 'Your transfer is under review.'
                    : 'تم إرسال الحوالة مجددًا، وهي بانتظار التحقق.';

            } catch (error) {

                retryFeedback.textContent =
                    String(error.message || 'تعذر الاتصال.');

            } finally {

                retryBusy = false;
                button.disabled = false;

                poll();
            }
        });

        function updateTracking(data) {

            syncPaymentRetry(data);


            window.tishLatestTracking = data;
            setTishDeadline(data);
            document.getElementById('tishStatusMiniText').textContent = menuT(data.label || 'متابعة الطلب');
            // The backend already computes the correct step (1=received,
            // 2=accepted, 3=preparing, 4=ready/completed) from the real
            // kitchen ticket states — trust it directly instead of
            // re-guessing progress from the order's own status field,
            // which never actually changes to "preparing"/"ready" itself.
            const state = String(data.state || 'received').toLowerCase();
            const cancelled = ['cancelled', 'canceled'].includes(state);
            // State is authoritative if a stale or inconsistent step value is returned.
            const stepsByState = {
                pending: 1, received: 1, confirmed: 2, accepted: 2,
                preparing: 3, ready: 4, completed: 4
            };
            const serverStep = Number(data.step);
            const resolvedStep = stepsByState[state] ?? (Number.isFinite(serverStep) ? serverStep : 1);
            const stage = cancelled ? 0 : Math.max(0, Math.min(3, resolvedStep - 1));

            stages.forEach(item => {
                const value = Number(item.dataset.stage);
                item.classList.toggle('on', !cancelled && value <= stage);
                item.classList.toggle('current', !cancelled && value === stage);
                if (!cancelled && value === stage) item.setAttribute('aria-current', 'step');
                else item.removeAttribute('aria-current');
            });

            card.classList.toggle('cancelled', cancelled);
            document.getElementById('label').dataset.orderState = state;
            const stateIcon = document.getElementById('trackStateIcon');
            stateIcon.className = 'fa-solid ' + ({
                pending:'fa-bag-shopping', received:'fa-bag-shopping',
                accepted:'fa-check', confirmed:'fa-check', preparing:'fa-fire-burner',
                ready:'fa-check', completed:'fa-check', cancelled:'fa-xmark', canceled:'fa-xmark'
            }[state] || 'fa-clock');
            label.textContent = menuT(data.label || statusText[state] || 'جاري تجهيز طلبك');
            const description = data.pay_url ? 'أكمل الدفع حتى يبدأ المطعم بطلبك.' : data.description;
            statusDescription.textContent = menuT(description || '');
            statusDescription.classList.toggle('show', Boolean(description));

            customerMessage.textContent = data.customer_message
                ? menuF('رسالة من الفرع: {message}', {message:data.customer_message})
                : '';
            customerMessage.classList.toggle('show', Boolean(data.customer_message));

            const paymentStatus = String(data.payment_status || '').toLowerCase();
            const paymentArrangement = String(data.payment_arrangement || '').toLowerCase();
            // Only use server-confirmed payment_status; order preparation never implies paid.
            const paymentStates = {
                payment_pending: ['في انتظار الدفع', 'لم يتم تأكيد الدفع بعد.', 'pending'],
                partially_paid: ['مدفوع جزئيًا', 'تم استلام جزء من المبلغ.', 'partial'],
                paid: ['مدفوع', 'تم تأكيد دفع الطلب.', 'paid'],
                pending_payment_verification: ['بانتظار التحقق', 'جاري التحقق من وصول الحوالة لدى المطعم.', 'review'],
                partially_refunded: ['مسترجع جزئيًا', 'تم استرجاع جزء من المبلغ.', 'partial-refund'],
                refunded: ['مسترجع', 'تم استرجاع المبلغ.', 'refunded']
            };
            const stateInfo = paymentStates[paymentStatus] || ['الحالة غير متاحة', 'يرجى التواصل مع المطعم لتأكيد حالة الدفع.', 'unknown'];
            const payOnPickup = paymentStatus === 'payment_pending' && paymentArrangement === 'pay_on_pickup';
            if (!lateProofBusy) {
                lateProof.hidden =
                    lateProofUploaded
                    || data.can_upload_payment_proof !== true;
            }

            const trackPay = document.getElementById('trackPay');
            trackPay.style.display = data.pay_url ? 'grid' : 'none';
            if (data.pay_url) trackPay.href = data.pay_url;

            paymentBadge.textContent = menuT(stateInfo[0]);
            paymentBadge.dataset.paymentState = stateInfo[2];
            paymentDescription.textContent = menuT(payOnPickup ? 'الدفع عند الاستلام — لم يتم تحصيل المبلغ بعد.' : stateInfo[1]);

            // TISH-PAYMENT-TRACKING-V2793

            const reviewState = String(
                data.payment_review_state || ''
            );

            const english =
                !!window.CustomerMenuI18n?.isEnglish;

            if (reviewState === 'rejected') {

                paymentBadge.textContent = english
                    ? 'Not approved'
                    : 'الحوالة مرفوضة';

                paymentBadge.dataset.paymentState = 'rejected';

                paymentDescription.textContent = english
                    ? 'Your transfer was not approved. Please contact the restaurant.'
                    : 'لم يتم اعتماد حوالتك. يرجى التواصل مع المطعم.';

            } else if (
                reviewState === 'pending_verification'
            ) {

                paymentBadge.textContent = english
                    ? 'Under review'
                    : 'بانتظار التحقق';

                paymentBadge.dataset.paymentState = 'review';

                paymentDescription.textContent = english
                    ? 'The restaurant is verifying your transfer.'
                    : 'جاري التحقق من وصول الحوالة لدى المطعم.';

            } else if (payOnPickup) {

                paymentBadge.textContent = english
                    ? 'Pay on pickup'
                    : 'الدفع عند الاستلام';

            }

            showTishEstimate(data);

            const invoiceActions = document.getElementById('tishLiveInvoiceActions');

            if (invoiceActions) {
                invoiceActions.hidden = !(
                    ['ready','completed'].includes(state)
                    && data.invoice_available === true
                );
            }

            notifyStatusChange(data);
        }

        let polling = false;
        async function poll() {
            if (polling) return;
            polling = true;
            try {
                const endpoint = new URL(url, location.href);
                endpoint.searchParams.set('_fresh', Date.now().toString());
                const response = await fetch(endpoint.toString(), {
                    method: 'GET',
                    headers: {Accept:'application/json', 'Cache-Control':'no-cache'},
                    cache: 'no-store',
                    credentials: 'same-origin'
                });
                if (!response.ok) throw new Error('Status HTTP ' + response.status);
                const data = await response.json();
                updateTracking(data);
            } catch (error) {
                console.warn('Order tracking status refresh failed:', error);
                // Keep the last successfully received status visible during a temporary outage.
            } finally {
                polling = false;
            }
        }


        if (initialStatus) {
            updateTracking(initialStatus);
        }

        poll();
        setInterval(poll, 5000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) poll();
        });
        window.addEventListener('pageshow', poll);
    </script>
    <script>
        // Export an actual PNG receipt locally, without screenshot permissions,
        // cross-origin libraries or server-side file storage.
        if (initialStatus) {
            updateTracking(initialStatus);
        }
    </script>
@include('customer-menu.partials.js', ['script' => 'view-order-feedback', 'pageKey' => 'feedback', 'pageData' => [
    'url' => route('customer-menu.feedback', $order->public_token, false),
    'csrf' => csrf_token(),
]])
{{-- TISH: meal reminders removed from tracking page --}}

<script>
(function () {

    const original =
        document.getElementById('enableOrderAlerts');

    const button =
        document.getElementById('tishMainAlertsButton');

    const label =
        document.getElementById('tishMainAlertsText');

    const hint =
        document.getElementById('tishMainAlertsHint');

    if (!original || !button || !label || !hint) return;

    function synchronize() {

        const english =
            !!window.CustomerMenuI18n?.isEnglish;

        const enabled =
            original.getAttribute('aria-pressed') === 'true';

        button.disabled = original.disabled;

        button.setAttribute(
            'aria-pressed',
            String(enabled)
        );

        label.textContent = enabled

            ? (english
                ? 'Turn off order alerts'
                : 'إيقاف صوت وإشعارات الطلب')

            : (english
                ? 'Enable order sounds and notifications'
                : 'تفعيل صوت وإشعارات الطلب');

        hint.textContent = enabled

            ? (english
                ? 'Manage your order notification settings here.'
                : 'يمكنك التحكم بتنبيهات طلبك من هنا.')

            : (english
                ? 'Enable alerts to hear order status updates.'
                : 'فعّل التنبيهات لتسمع صوتًا عند تغيّر حالة الطلب.');

        const icon = button.querySelector('i');

        if (icon) {
            icon.className = enabled
                ? 'fa-solid fa-bell'
                : 'fa-solid fa-bell-slash';
        }
    }

    button.addEventListener('click', function () {

        if (!original.disabled) {
            original.click();
        }

        synchronize();
    });

    const observer = new MutationObserver(synchronize);

    observer.observe(original, {
        attributes:true,
        attributeFilter:[
            'aria-pressed',
            'data-alert-state',
            'disabled'
        ]
    });

    observer.observe(document.documentElement, {
        attributes:true,
        attributeFilter:['lang','dir']
    });

    synchronize();

})();
</script>

    @include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])

<dialog id="tishInvoicePngPanel" aria-labelledby="tishInvoiceDialogTitle" aria-modal="true">
                        <div class="tish-dialog-header">
                            <strong class="tish-dialog-title" id="tishInvoiceDialogTitle">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Invoice image' : 'صورة الفاتورة' }}</strong>
                            <button id="tishInvoicePngClose" type="button" autofocus aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Close' : 'إغلاق' }}">×</button>
                        </div>

                        <a class="tish-png-action" id="tishInvoicePngDownload" hidden style="display:none"><i class="fa-solid fa-download" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Download PNG' : 'تنزيل الصورة PNG' }}</a>
                        <button class="tish-png-action" id="tishInvoicePngOpen" hidden style="display:none" type="button"><i class="fa-solid fa-image" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'View invoice image' : 'عرض صورة الفاتورة' }}</button>
                        <button class="tish-png-action" id="tishInvoicePngShare" hidden style="display:none" type="button"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Share image' : 'مشاركة الصورة' }}</button>
                        <img id="tishInvoicePngPreview" hidden style="display:none" alt="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Invoice image' : 'صورة الفاتورة' }}">
                        <p id="tishInvoicePngHint"></p>
                    </dialog>
<!-- TISH-LIVE-INVOICE-SAVE-COMPAT-V1 -->
<script src="{{ asset('assets/js/customer-menu/tish-invoice-image-v2.js') }}?v=paper-v9-20261212"></script>
<script>
(function () {
        const saveInvoiceButton = document.getElementById('saveInvoiceImage');
        @php
            $receiptArtAssets = [
                'background' => asset('assets/tish-paper/light-1/background.webp'),
                'paper' => asset('assets/tish-paper/light-1/category-ivory.webp'),
                'redTop' => asset('assets/tish-paper/decor/red-torn-top.svg'),
                'redPrice' => asset('assets/tish-paper/light-1/price-ticket.webp'),
                'lightning' => asset('assets/tish-paper/decor/lightning.svg'),
                'halftone' => asset('assets/tish-paper/decor/halftone.svg'),
                'logo' => $brandLogo,
                'logoFallback' => asset('assets/tish-paper/brand/logo-disc.webp'),
                'logoDisc' => asset('assets/tish-paper/brand/logo-disc.webp'),
            ];
        @endphp
        const liveInvoiceUrl = @json(route('customer-menu.invoice', ['token' => $order->public_token]));
        const receiptArtAssets = {{ \Illuminate\Support\Js::from($receiptArtAssets) }};

        const download = document.getElementById('tishInvoicePngDownload');
        const openImage = document.getElementById('tishInvoicePngOpen');
        const share = document.getElementById('tishInvoicePngShare');
        const feedback = document.getElementById('tishInvoicePngFeedback');
        const panel = document.getElementById('tishInvoicePngPanel');
        const preview = document.getElementById('tishInvoicePngPreview');
        const hint = document.getElementById('tishInvoicePngHint');
        if (!saveInvoiceButton || !download || !openImage || !share || !feedback || !panel || !preview || !hint) return;
        const english = document.documentElement.lang.toLowerCase().startsWith('en');
        const embedded = /Instagram|FBAN|FBAV|FB_IAB/i.test(navigator.userAgent);
        const localized = (ar, en) => english ? en : ar;
        openImage.addEventListener('click', () => {
            preview.hidden = false;
            preview.style.setProperty('display', 'block', 'important');
            preview.scrollIntoView({block:'center', behavior:'smooth'});
        });

        const closeDialogButton = document.getElementById('tishInvoicePngClose');
        const closeDialog = () => {
            if (typeof panel.close === 'function' && panel.open) {
                panel.close();
            } else {
                panel.removeAttribute('open');
                panel.removeAttribute('data-fallback');
            }
            saveInvoiceButton.focus({preventScroll:true});
        };
        const openDialog = () => {
            if (panel.hasAttribute('open')) return;
            if (typeof panel.showModal === 'function') {
                try { panel.showModal(); }
                catch (_) {
                    panel.setAttribute('data-fallback','');
                    panel.setAttribute('open','');
                }
            } else {
                panel.setAttribute('data-fallback','');
                panel.setAttribute('open','');
            }
            panel.scrollTop = 0;
        };
        closeDialogButton.addEventListener('click', closeDialog);
        panel.addEventListener('cancel', event => { event.preventDefault(); closeDialog(); });
        panel.addEventListener('click', event => {
            if (event.target !== panel) return;
            const rect = panel.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) closeDialog();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && panel.hasAttribute('data-fallback') && panel.hasAttribute('open')) closeDialog();
        });

        let busy = false, objectUrl = null, file = null;
        const show = el => {
            el.hidden = false;
            el.style.setProperty('display', el === preview ? 'block' : 'flex', 'important');
            el.style.setProperty('visibility', 'visible', 'important');
        };
        const hide = el => { el.hidden = true; el.style.setProperty('display', 'none', 'important'); };
        const say = message => { feedback.textContent = message; };

        share.addEventListener('click', () => {
            if (!file || typeof navigator.share !== 'function') return;
            try {
                Promise.resolve(navigator.share({files:[file], title:file.name})).catch(error => {
                    if (error.name !== 'AbortError') say('استخدم تنزيل الصورة أو فتحها للحفظ.');
                });
            } catch (error) { say('استخدم تنزيل الصورة أو فتحها للحفظ.'); }
        });

        saveInvoiceButton.addEventListener('click', async () => {
            if (busy) return;
            busy = true;
            saveInvoiceButton.disabled = true;
            const oldLabel = saveInvoiceButton.innerHTML;
            saveInvoiceButton.textContent = 'جارٍ تجهيز صورة الفاتورة...';
            say('');
            let timer, renderTimer;
            const abort = new AbortController();
            try {
                if (!window.TishPaperInvoiceImage?.create) throw new Error('PNG exporter unavailable');
                const endpoint = new URL(liveInvoiceUrl, location.href);
                if (endpoint.origin !== location.origin) throw new Error('Unexpected invoice origin');
                endpoint.searchParams.set('json', '1');
                timer = setTimeout(() => abort.abort(), 15000);
                const response = await fetch(endpoint, {
                    credentials:'same-origin', cache:'no-store', signal:abort.signal,
                    headers:{Accept:'application/json'}
                });
                if (!response.ok) throw new Error('Invoice HTTP ' + response.status);
                if (!(response.headers.get('content-type') || '').includes('application/json'))
                    throw new Error('Invoice response is not JSON');
                const receipt = await response.json();
                clearTimeout(timer);
                if (!receipt || !receipt.number || !Array.isArray(receipt.items))
                    throw new Error('Invalid invoice JSON');
                const blob = await Promise.race([
                    window.TishPaperInvoiceImage.create(receipt, receiptArtAssets),
                    new Promise((_, reject) => {
                        renderTimer = setTimeout(() => reject(new Error('PNG rendering timed out')), 25000);
                    })
                ]);
                if (!blob || !blob.size || blob.type !== 'image/png') throw new Error('Invalid PNG');
                const filename = 'Tish-Invoice-' + String(receipt.number).replace(/[^a-zA-Z0-9_-]/g, '_') + '.png';
                const nextUrl = URL.createObjectURL(blob);
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = nextUrl;
                download.href = objectUrl;
                download.download = filename;
                preview.src = objectUrl;
                show(preview);
                hint.textContent = embedded
                    ? localized('إذا منع إنستغرام الحفظ، افتح القائمة ⋮ واختر فتح في المتصفح، ثم احفظ الفاتورة. يمكنك أيضاً تصوير الفاتورة المعروضة.',
                        'If Instagram blocks saving, use ⋮ to open in your browser and save, or screenshot the preview.')
                    : localized('يمكنك الضغط مطولاً على الصورة أو استخدام زر التنزيل أو المشاركة.',
                        'Long-press the image or use Download or Share.');
                show(download);
                show(openImage);
                hide(share);
                file = null;
                try {
                    if (typeof File === 'function' && typeof navigator.share === 'function') {
                        file = new File([blob], filename, {type:'image/png'});
                        if (typeof navigator.canShare !== 'function' || navigator.canShare({files:[file]})) show(share);
                    }
                } catch (error) { file = null; }
                say(localized('صورة الفاتورة جاهزة للحفظ.', 'Invoice image is ready.'));
                // In-app WebViews frequently ignore asynchronous blob downloads.
                // Keep the image in the current page and require a fresh tap.
                openDialog();
            } catch (error) {
                console.error('TISH live invoice save:', error);
                say('تعذر تجهيز الصورة. أعد المحاولة أو استخدم عرض الفاتورة.');
            } finally {
                clearTimeout(timer);
                clearTimeout(renderTimer);
                busy = false;
                saveInvoiceButton.disabled = false;
                saveInvoiceButton.innerHTML = oldLabel;
            }
        });
        window.addEventListener('pagehide', event => {
            if (!event.persisted && objectUrl) URL.revokeObjectURL(objectUrl);
        });

})();
</script>

<script>
(function () {
    const back = document.getElementById('tishTrackBack');
    if (!back) return;
    back.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        try {
            const previous = new URL(document.referrer);
            const current = new URL(location.href);
            // Never send the customer to an external or admin page.
            if (previous.origin === current.origin &&
                (previous.pathname === '/menu' || previous.pathname.startsWith('/menu/')) &&
                previous.pathname !== current.pathname &&
                history.length > 1) {
                event.preventDefault();
                history.back();
            }
        } catch (_) { /* Native link falls back to this branch's My Orders. */ }
    });
})();
</script>
</body>
</html>

