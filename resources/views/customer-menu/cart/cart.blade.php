@php($menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'])
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Your cart' : 'سلة الطلب' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@include('customer-menu.partials.meta-description')
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'cart-page'])
@include('customer-menu.partials.pwa-head')


<!-- TISH-SMART-CART-V5069 -->
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body id="tishCart" class="crisp-customer-menu tish-paper tish-cart-page">
@include('customer-menu.partials.season')
<div class="app crisp-menu-app">
<nav class="cart-reference-header" aria-label="التنقل بين الصفحات">
 <a class="cart-reference-back" href="{{ route('customer-menu.show', $location->code) }}" aria-label="رجوع"><i class="fa-solid {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i></a>
 <a class="cart-reference-brand" href="{{ route('customer-menu.show', $location->code) }}">
  <img src="{{ asset('assets/tish-paper/light-1/logo-disc-small.webp') }}" alt="" width="70" height="70">
  <span class="cart-reference-copy"><h1>سلة الطلب</h1><small>{{ $location->name }}</small></span>
 </a>
 <div class="cart-reference-actions">
  <div data-cm-language-host></div>
 </div>
</nav>

<main class="menu-area">
 @include('customer-menu.partials.hours', ['closedOnly' => true])
 <div class="cart-again" id="cartAgain" role="status" hidden></div>
 <div class="shell">
  <div class="tish-cart-items-heading" id="cartItemsHeading" hidden><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><h2>منتجات السلة</h2><a class="tc79-browse" href="{{ route('customer-menu.products', $location->code) }}"><i class="fa-solid fa-utensils" aria-hidden="true"></i>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Continue browsing' : 'كمّل تسوقك' }}</a></div>
  <div id="cartItems" aria-live="polite"></div>
  <section class="cart-suggest" id="cartSuggest" aria-labelledby="cartSuggestTitle" hidden>
   <h2 id="cartSuggestTitle">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Goes well with it' : 'هل ترغب في إضافة شيء معه؟' }}</h2>
   <div></div>
  </section>

  <div class="order-summary" aria-label="ملخص سلة الطلب">
   <div class="summary-row"><span>عدد الأصناف</span><span id="itemCount">0</span></div>
   <div class="cart-total"><strong>الإجمالي</strong><strong id="cartTotal" dir="ltr">0 {{ $menuCurrencySymbol }}</strong></div>
   <p class="cart-note">قد تُضاف رسوم توصيل حسب نوع الطلب.<span class="tish-note-next-step">تظهر بعد اختيار طريقة الاستلام في الخطوة التالية.</span></p>
  </div>
  <button class="checkout-start" id="checkoutStart" type="button" disabled>إتمام الطلب</button>
 </div>
</main>
</div>

@include('customer-menu.partials.bottom-nav', ['activeNav' => 'cart'])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')

@include('customer-menu.partials.js', ['script' => 'view-cart', 'pageKey' => 'cart', 'pageData' => [
    'productsUrl' => route('customer-menu.products', $location->code),
    'productUrl' => route('customer-menu.product.show', [$location->code, 0], false),
    'again' => $again,
    'suggest' => $suggest,
    'checkoutUrl' => route('customer-menu.checkout', $location->code),
]])


@include('customer-menu.partials.js', ['script' => 'view-cart-extras'])


@include('customer-menu.partials.cart-ingredients-v5069')
<script defer src="{{ asset('assets/js/customer-menu/tish-smart-cart-v5069.js') }}?v=5079"></script>
<script id="tish-cart-responsive-v5079">
(()=>{
 function init(){
  if(!document.body.classList.contains('tish-cart-v5069'))return;
  const details=document.querySelector('.tc69-dock .tc69-summary');
  const mq=window.matchMedia('(min-width:960px)');
  if(details){
    details.open=mq.matches;
    const change=e=>{details.open=e.matches;};
    if(mq.addEventListener)mq.addEventListener('change',change);else mq.addListener(change);
  }
 }
 if(document.readyState==='complete')requestAnimationFrame(init);
 else window.addEventListener('load',()=>requestAnimationFrame(init),{once:true});
})();
</script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
