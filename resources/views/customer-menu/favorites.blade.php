<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Favorites' : 'المفضلة' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'favorites'])
@include('customer-menu.partials.pwa-head')

{{-- TISH-UNIFIED-CARD-V12 --}}


<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=153"></script>
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body class="crisp-customer-menu tish-paper tish-favorites-page">
@include('customer-menu.partials.season')
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['pageTitle' => \App\Support\CustomerMenuLanguage::isEnglish() ? 'Favorites' : 'المفضلة', 'pageSubtitle' => $location->name])

<main class="menu-area">
 <div class="shell">
  <div id="favoritesItems"></div>
  <p id="favoritesFeedback" class="favorites-feedback" role="status"></p>
  <div class="favorites-install">@include('customer-menu.partials.pwa-install')</div>
 </div>
</main>
</div>

@include('customer-menu.partials.bottom-nav', ['activeNav' => 'favorites'])
@include('customer-menu.partials.cart-engine')

<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51036"></script>


@include('customer-menu.partials.js', ['script' => 'view-favorites', 'pageKey' => 'favorites', 'pageData' => [
    'productUrl' => route('customer-menu.product.show', [$location->code, '__ID__']),
    'productsUrl' => route('customer-menu.products', $location->code),
    'english' => \App\Support\CustomerMenuLanguage::isEnglish(),
]])

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
