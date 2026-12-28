@php
    $menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'];
    $trackUrl = route('customer-menu.track', $order->public_token);
@endphp
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex,nofollow">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Pay for your order' : 'دفع الطلب' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'checkout'])
@include('customer-menu.partials.css', ['bundle' => 'wallet-pay'])
@include('customer-menu.partials.pwa-head')
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body class="crisp-customer-menu tish-paper tish-checkout-page tish-wallet-page">
@include('customer-menu.partials.season')
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['pageTitle' => 'دفع الطلب', 'pageSubtitle' => $location->name, 'backUrl' => $trackUrl])

<main class="menu-area">
 <div class="shell">
  <section class="checkout-sheet wallet-sheet" id="walletSheet" data-step="{{ $state['step'] }}">
   <div class="wallet-head">
    <span class="wallet-logo" aria-hidden="true">
     @if($methodLogo)<img src="{{ $methodLogo }}" alt="" width="56" height="56">@else<i class="fa-solid fa-wallet"></i>@endif
    </span>
    <div><strong>{{ $methodName }}</strong><small dir="ltr">{{ $order->order_number }}</small></div>
    <b class="wallet-amount" id="walletAmount" dir="ltr">{{ number_format($state['amount'], 2) }} {{ $menuCurrencySymbol }}</b>
   </div>

   <ol class="wallet-steps" aria-hidden="true">
    <li data-for="phone"><span>1</span><em>رقم الجوال</em></li>
    <li data-for="code"><span>2</span><em>الكود</em></li>
    <li data-for="paid"><span>3</span><em>تم الدفع</em></li>
   </ol>

   <p class="wallet-message" id="walletMessage" role="alert" tabindex="-1" hidden></p>

   <form class="wallet-step" data-step="phone" id="walletPhoneForm" novalidate hidden>
    <h2 tabindex="-1">رقم محفظتك</h2>
    <label for="walletPhone">رقم الجوال المسجّل في المحفظة</label>
    <input class="wallet-field" id="walletPhone" name="phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" maxlength="20" placeholder="05" value="{{ $order->guest_phone }}">
    <button class="submit-order" type="submit">أرسل الكود</button>
    <p class="wallet-note">سيصلك كود على هذا الرقم. لن نخصم شيئًا قبل أن تكتب الكود.</p>
    <button class="wallet-link" type="button" id="walletPickup" hidden>الدفع عند الاستلام بدلًا منها</button>
   </form>

   <form class="wallet-step" data-step="code" id="walletCodeForm" novalidate hidden>
    <h2 tabindex="-1">اكتب الكود</h2>
    <label for="walletCode"><span>أرسلنا الكود إلى</span> <bdi dir="ltr" data-phone-hint></bdi></label>
    <input class="wallet-field wallet-code" id="walletCode" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" dir="ltr" maxlength="8" enterkeyhint="done">
    <p class="wallet-note"><i class="fa-solid fa-clock" aria-hidden="true"></i> <span>ينتهي الكود بعد</span> <bdi id="walletCodeLeft" dir="ltr"></bdi></p>
    <button class="submit-order" type="submit">تأكيد الدفع</button>
    <div class="wallet-links">
     <button class="wallet-link" type="button" id="walletResend" disabled><span>إرسال كود جديد</span> <bdi id="walletResendLeft" dir="ltr"></bdi></button>
     <button class="wallet-link" type="button" id="walletOtherPhone">تغيير الرقم</button>
    </div>
   </form>

   <div class="wallet-step wallet-result" data-step="checking" hidden>
    <span class="wallet-spinner" aria-hidden="true"></span>
    <h2 tabindex="-1">نتأكد من الدفع</h2>
    <p>لا تدفع مرة ثانية. ننتظر رد المحفظة، وقد يأخذ دقيقة.</p>
    <a class="wallet-link" href="{{ $trackUrl }}">متابعة الطلب</a>
   </div>

   <div class="wallet-step wallet-result" data-step="paid" hidden>
    <span class="wallet-done" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
    <h2 tabindex="-1">تم الدفع</h2>
    <p>وصل المبلغ للمطعم، وسنبدأ بطلبك.</p>
    <a class="submit-order" href="{{ $trackUrl }}">متابعة الطلب</a>
   </div>
  </section>
 </div>
</main>
</div>

@include('customer-menu.partials.js', ['script' => 'view-wallet-pay', 'pageKey' => 'wallet', 'pageData' => [
    'state' => $state,
    'statusUrl' => route('customer-menu.wallet-pay.status', $order->public_token),
    'codeUrl' => route('customer-menu.wallet-pay.code', $order->public_token),
    'chargeUrl' => route('customer-menu.wallet-pay.charge', $order->public_token),
    'pickupUrl' => route('customer-menu.wallet-pay.on-pickup', $order->public_token),
    'trackUrl' => $trackUrl,
    'currency' => $menuCurrencySymbol,
]])

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
