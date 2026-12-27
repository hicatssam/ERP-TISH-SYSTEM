@php($menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'])
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Menu' : 'المنيو' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@include('customer-menu.partials.meta-description')
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'menu'])
@include('customer-menu.partials.pwa-head')


<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=153"></script>
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'meals'])
@include('customer-menu.partials.css', ['bundle' => 'category-bar'])
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
@include('customer-menu.partials.css', ['bundle' => 'builder'])
@include('customer-menu.partials.css', ['bundle' => 'menu-2'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body class="crisp-customer-menu tish-paper tish-paper-products">
@include('customer-menu.partials.season')
@include('customer-menu.partials.brand-watermark')
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['pageTitle' => 'المنيو الكامل', 'pageSubtitle' => $location->name, 'installSlot' => true])

<main class="menu-area" id="menu">
 <div class="shell">
  <div class="tish-paper-products-header">
   
   {{-- TISH-UNIFIED-MENU-HEADER-V2912728 --}}
   {{-- TISH-UNIFIED-MENU-HEADER-FULLWIDTH-V29127281 --}}

   {{-- No cover here: the menu page opens on the items themselves. --}}

   <div class="tish-paper-products-title">
    <img src="{{ asset('assets/tish-paper/decor/lightning.svg') }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
    <h1>{{ match(request()->query('meal')) {
        'breakfast' => \App\Support\CustomerMenuLanguage::isEnglish() ? 'Breakfast' : 'وجبات الفطور',
        'lunch' => \App\Support\CustomerMenuLanguage::isEnglish() ? 'Lunch' : 'وجبات الغداء',
        default => \App\Support\CustomerMenuLanguage::isEnglish() ? 'All products' : 'كل الأصناف',
    } }}</h1>
   </div>
  </div>
  @include('customer-menu.partials.hours')
  <div class="tools">
   <div class="search"><i class="fa-solid fa-magnifying-glass"></i><input id="searchInput" type="search" placeholder="{{ \App\Support\CustomerMenuCopy::searchPlaceholder() }}" autocomplete="off" value="{{ $initialSearch }}"></div>
   <button class="filter-square" type="button" id="openFilters" aria-label="تصفية الأصناف"><i class="fa-solid fa-sliders"></i></button>
  </div>

  @include('customer-menu.partials.meal-schedules')
{{-- TISH-UNIFIED-MEAL-CARDS-V29127285 --}}



  @php($ring = trim(view('customer-menu.partials.season-string', ['ring' => true])->render()))
  <div class="categories tish-round-reference" id="categories">
   <button class="cat {{ $initialCategory === 'all' || $initialCategory === '' ? 'active' : '' }}" type="button" data-cat="all"><span class="cat-visual">
@include('customer-menu.partials.category-icon', [
    'category' => ['icon_key' => 'tish-all']
])
{!! $ring !!}</span><b>الكل</b></button>
   @foreach(($categories ?? []) as $category)
    <button class="cat {{ (string) $initialCategory === (string) $category['id'] ? 'active' : '' }}" type="button" data-cat="{{ $category['id'] }}">
     <span class="cat-visual">
@include('customer-menu.partials.category-icon', [
    'category' => $category
])
{!! $ring !!}</span>
     <b>{{ $category['name'] }}</b>
    </button>
   @endforeach
  </div>

  <div class="section-title"><div><h2>اختر صنفك المفضل</h2></div><small id="resultCount" style="color:var(--muted);font-size:.8rem"></small></div>
  <div class="grid" id="productGrid"></div>
 </div>
</main>
</div>

<div class="filter-sheet-overlay" id="filterOverlay">
 <div class="filter-sheet">
  <div class="filter-sheet-head">
   <button class="close-btn" type="button" id="closeFilters"><i class="fa-solid fa-xmark"></i></button>
   <h2>تصفية الأصناف</h2>
   <button type="button" id="resetFilters">إعادة ضبط</button>
  </div>

  <div class="filter-group">
   <h4>نطاق السعر</h4>
   <div class="chip-row" id="priceChips">
    <button class="chip active" type="button" data-price="all">الكل</button>
    <button class="chip" type="button" data-price="0-20">أقل من 20 {{ $menuCurrencySymbol }}</button>
    <button class="chip" type="button" data-price="20-50">20 - 50 {{ $menuCurrencySymbol }}</button>
    <button class="chip" type="button" data-price="50-999999">أكثر من 50 {{ $menuCurrencySymbol }}</button>
   </div>
  </div>

  <div class="filter-group">
   <h4>الترتيب</h4>
   <div class="chip-row" id="sortChips">
    <button class="chip active" type="button" data-sort="default">الافتراضي</button>
    <button class="chip" type="button" data-sort="price_asc">السعر: من الأقل</button>
    <button class="chip" type="button" data-sort="price_desc">السعر: من الأعلى</button>
   </div>
  </div>

  <button class="filter-apply" type="button" id="applyFilters">عرض النتائج</button>
 </div>
</div>

@include('customer-menu.partials.category-bar', ['barCategories' => $categories ?? []])
@include('customer-menu.partials.bottom-nav', ['activeNav' => 'menu'])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')
<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51036"></script>
<script src="{{ asset('assets/js/customer-menu/menu-search.js') }}?v=1"></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-motion-v10.js') }}?v=12"></script>


@include('customer-menu.partials.js', ['script' => 'view-menu-navigation'])

@include('customer-menu.partials.js', ['script' => 'view-menu', 'pageKey' => 'menu', 'pageData' => [
    'productUrl' => route('customer-menu.product.show', [$location->code, '__ID__']),
    'popular' => $popularProductIds ?? [],
    'meal' => request()->query('meal') === 'breakfast' ? 'breakfast' : (request()->query('meal') === 'lunch' ? 'lunch' : ''),
    'category' => $initialCategory ?: 'all',
]])
<script src="{{ asset('assets/js/customer-menu/tish-smart-shadow-v7.js') }}?v=7" defer></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-studio-v8.js') }}?v=9" defer></script>
@include('customer-menu.partials.smart-product-builder')


<!-- TISH-MOBILE-CARD-V5044 -->

<!-- TISH-MOBILE-CARD-V5044-END -->


@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
