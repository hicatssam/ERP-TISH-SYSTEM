@php($menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'])
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>المنيو - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-reference-v3.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-card-fix-v4.css') }}?v=4">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-circle-v5.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-circle-card-v8.css') }}?v=9">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-layout-v10.css') }}?v=51031">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-motion-v10.css') }}?v=12">
@include('customer-menu.partials.pwa-head')
<style>
@keyframes dahabMenuCardIn {from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
.crisp-customer-menu .product.cm-card-motion {animation:dahabMenuCardIn .48s cubic-bezier(.2,.75,.2,1) both;animation-delay:var(--cm-delay,0ms)}
.crisp-customer-menu .cat {transition:transform .25s ease}
.crisp-customer-menu .cat:active{transform:scale(.95)}
.crisp-customer-menu .details:active{transform:scale(.96)}
@media(prefers-reduced-motion:reduce){.crisp-customer-menu .product.cm-card-motion{animation:none!important}.crisp-customer-menu .cat{transition:none!important}}
</style>
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-drive-ui-fixes-v1.css') }}?v=1">







<style>
/* TISH-SEARCH-ORIGINAL-PAPER-V4 */

body.tish-paper .tools .search {
    position: relative !important;
    isolation: isolate !important;
    display: flex !important;
    align-items: center !important;
    min-width: 0 !important;
    flex: 1 1 auto !important;
    height: 54px !important;
    background: none !important;
    border: 0 !important;
    outline: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    filter: none !important;
    clip-path: none !important;
}

/* Original TISH paper, cropped before the dark bottom edge */
body.tish-paper .tools .search::before {
    content: "" !important;
    display: block !important;
    position: absolute !important;
    inset: 0 !important;
    z-index: 0 !important;
    pointer-events: none !important;
    opacity: 1 !important;

    background-image:
        url('/assets/tish-paper/paper/category-ivory.webp') !important;
    background-repeat: no-repeat !important;
    background-position: center top !important;
    background-size: 100% 175% !important;

    clip-path: polygon(
        0 6%, 8% 3%, 18% 5%, 29% 2%,
        42% 4%, 55% 1%, 68% 4%,
        81% 2%, 94% 4%, 100% 6%,
        100% 94%, 94% 96%, 84% 94%,
        74% 98%, 62% 95%, 49% 98%,
        37% 95%, 25% 98%, 14% 95%,
        5% 97%, 0 94%
    ) !important;

    border: 0 !important;
    box-shadow: none !important;
}

body.tish-paper .tools .search::after {
    content: none !important;
    display: none !important;
}

body.tish-paper .tools .search input,
body.tish-paper.tish-paper-products .tools .search input,
body.tish-paper.reference-home .tools .search input {
    position: relative !important;
    z-index: 1 !important;
    box-sizing: border-box !important;
    width: 100% !important;
    height: 54px !important;
    min-height: 54px !important;
    margin: 0 !important;
    padding: 0 53px 0 20px !important;

    background: none !important;
    background-image: none !important;
    border: 0 !important;
    outline: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    filter: none !important;

    color: #3d2b20 !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    text-align: start !important;
    direction: ltr;
}

body.tish-paper .tools .search input:focus,
body.tish-paper .tools .search input:focus-visible {
    outline: 0 !important;
    border: 0 !important;
    box-shadow: none !important;
}

body.tish-paper .tools .search input::placeholder {
    color: #806b55 !important;
    opacity: 1 !important;
}

body.tish-paper .tools .search > i {
    position: absolute !important;
    z-index: 2 !important;
    top: 50% !important;
    right: 19px !important;
    left: auto !important;
    transform: translateY(-50%) !important;
    translate: none !important;
    margin: 0 !important;
    font-size: 19px !important;
    line-height: 1 !important;
    pointer-events: none !important;
    color: #35271e !important;
}

html[dir="rtl"] body.tish-paper .tools .search input {
    direction: rtl !important;
    padding: 0 20px 0 53px !important;
}

html[dir="rtl"] body.tish-paper .tools .search > i {
    left: 19px !important;
    right: auto !important;
}

body.tish-paper .tools .search input::-webkit-search-cancel-button,
body.tish-paper .tools .search input::-webkit-search-decoration {
    display: none;
    -webkit-appearance: none;
}

body.tish-paper .tools .search:focus-within::before {
    filter: brightness(1.035);
}

@media (max-width:480px) {
    body.tish-paper .tools .search,
    body.tish-paper .tools .search input {
        height: 52px !important;
        min-height: 52px !important;
    }
}
</style>

<link rel="stylesheet" href="/assets/css/customer-menu/tish-round-categories-v2.css?v=2">

<style>
/* TISH SELECTED CATEGORY IMAGE ONLY */
html body.tish-paper #categories.tish-round-reference button.cat::before,
html body.tish-paper #categories.tish-round-reference button.cat::after,
html body.tish-paper #categories.tish-round-reference button.cat .cat-visual::before,
html body.tish-paper #categories.tish-round-reference button.cat .cat-visual::after {
    display:none!important;
    content:none!important;
}

html body.tish-paper #categories.tish-round-reference button.cat .cat-visual {
    display:grid!important;
    place-items:center!important;
    background:none!important;
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;
    clip-path:none!important;
    mask:none!important;
    -webkit-mask:none!important;
    padding:0!important;
    overflow:visible!important;
    filter:none!important;
    transform:none!important;
}

html body.tish-paper #categories.tish-round-reference button.cat .cat-visual img {
    width:100%!important;
    height:100%!important;
    object-fit:contain!important;
    background:none!important;
    border:0!important;
    border-radius:0!important;
    padding:0!important;
    filter:none!important;
    box-shadow:none!important;
    clip-path:none!important;
    transform:none!important;
}

html body.tish-paper #categories.tish-round-reference button.cat
.cat-visual:not(:has(img:not([hidden]))) {
    display:none!important;
}

.category-selected-image[hidden] {
    display:none!important;
}
</style>

@include('customer-menu.partials.category-selection-style')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-red-paper-v1.css') }}?v=102">

<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=152"></script>


<style>
/* TISH-UNIFIED-MENU-HEADER-FULLWIDTH-V29127281 */

html body.tish-paper.tish-paper-products .tish-products-custom-header {
    display:block!important;
    position:relative!important;
    width:calc(100% + 32px)!important;
    max-width:none!important;
    margin:6px -16px 12px!important;
    padding:0!important;
    border:0!important;
    border-radius:0!important;
    background:transparent!important;
    box-shadow:none!important;
    overflow:hidden!important;
}

html body.tish-paper.tish-paper-products .tish-products-custom-header-image {
    display:block!important;
    width:100%!important;
    min-width:100%!important;
    max-width:none!important;
    height:auto!important;
    max-height:none!important;
    object-fit:cover!important;
    object-position:center!important;
    margin:0!important;
    padding:0!important;
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;
    filter:none!important;
}

html body.tish-paper.tish-paper-products .tish-products-custom-header::before,
html body.tish-paper.tish-paper-products .tish-products-custom-header::after {
    display:none!important;
    content:none!important;
}

html body.tish-paper.tish-paper-products .tish-products-custom-header + .tish-paper-products-title {
    margin-top:10px!important;
    margin-bottom:10px!important;
}

@media (max-width: 768px) {
    html body.tish-paper.tish-paper-products .tish-products-custom-header {
        width:calc(100% + 24px)!important;
        margin:4px -12px 10px!important;
    }

    html body.tish-paper.tish-paper-products .tish-products-custom-header + .tish-paper-products-title {
        margin-top:8px!important;
        margin-bottom:8px!important;
    }
}
</style>









<style id="tish-mobile-card-v472">

@media screen and (max-width: 600px) {

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product:has(.product-body):has(.product-price-row) {
        box-sizing: border-box !important;
        min-width: 0 !important;
        min-height: clamp(172px, 50vw, 250px) !important;
    }

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product .product-media {
        width: 72% !important;
        height: clamp(70px, 22vw, 125px) !important;
        aspect-ratio: auto !important;
        margin-inline: auto !important;
        flex-shrink: 0 !important;
    }

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product .product-media img {
        width: 100% !important;
        height: 100% !important;
        object-fit: contain !important;
    }

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product .product-body {
        display: flex !important;
        flex-direction: column !important;
        justify-content: center !important;
        align-items: center !important;
        position: relative !important;
        inset: auto !important;
        width: 88% !important;
        max-width: 88% !important;
        height: auto !important;
        flex-shrink: 0 !important;
        gap: 3px !important;
        margin-inline: auto !important;
        padding: 3px 0 !important;
        text-align: center !important;
        transform: none !important;
    }

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product .product-body h3 {
        position: relative !important;
        inset: auto !important;
        display: -webkit-box !important;
        -webkit-box-orient: vertical !important;
        -webkit-line-clamp:unset!important;
        font-size: clamp(12px, 3.65vw, 18px) !important;
        line-height: 1.25 !important;
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        margin: 0 !important;
        padding: 0 !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        overflow: hidden !important;
        transform: none !important;
    }

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product .product-desc {
        position: relative !important;
        inset: auto !important;
        display: block !important;
        font-size: clamp(10px, 2.8vw, 13px) !important;
        line-height: 1.4 !important;
        width: 100% !important;
        height: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        white-space: nowrap !important;
        text-overflow: ellipsis !important;
        transform: none !important;
    }

    html body.tish-paper:is(.reference-home,.tish-paper-products)
    .product .product-price-row {
        box-sizing: border-box !important;
        width: 78% !important;
        min-height: 26px !important;
        height: auto !important;
        flex-shrink: 0 !important;
        margin-inline: auto !important;
        margin-top: 4px !important;
        gap: 4px !important;
    }
}

</style>
















<style id="tish-full-disc-cards-v51038">

/* TISH-FULL-DISC-CARDS-V51038 */

html body.tish-paper
.tish-circle-card[data-id]
.tish-circle-image,

html body.tish-paper
.tish-circle-card[data-id][data-studio]
.tish-circle-image {

    position:absolute!important;

    inset:0!important;

    width:100%!important;
    height:100%!important;

    overflow:hidden!important;

    background:transparent!important;

    -webkit-mask:
        url('/assets/tish-paper/paper/product-disc.webp')
        center / 100% 100% no-repeat!important;

    mask:
        url('/assets/tish-paper/paper/product-disc.webp')
        center / 100% 100% no-repeat!important;
}

html body.tish-paper
.tish-circle-card[data-id]
.tish-circle-image img.tish-circle-photo,

html body.tish-paper
.tish-circle-card[data-id][data-studio]
.tish-circle-image img.tish-circle-photo {

    position:absolute!important;
    inset:0!important;

    width:100%!important;
    height:100%!important;

    min-width:0!important;
    min-height:0!important;

    max-width:none!important;
    max-height:none!important;

    object-fit:cover!important;
    object-position:center!important;

    transform-origin:center center!important;

    transform:
        translateY(-13%)
        scale(1.02)!important;

    background:transparent!important;

    -webkit-mask:none!important;
    mask:none!important;

    mix-blend-mode:normal!important;

    margin:0!important;
    padding:0!important;

    border:0!important;
    border-radius:0!important;

    filter:none!important;
}

html body.tish-paper
.tish-circle-card[data-id]
.tish-circle-image::before,

html body.tish-paper
.tish-circle-card[data-id]
.tish-circle-image::after {

    display:none!important;
    content:none!important;
}

/* Preserve transparent cutout images. */

html body.tish-paper
.tish-circle-card[data-id]
.tish-circle-image img.tish-photo-cutout {

    object-fit:contain!important;

    width:80%!important;
    height:49%!important;

    inset:12% 10% auto 10%!important;

    transform:none!important;
}

</style>

</head>
<body class="crisp-customer-menu tish-paper tish-paper-products">
@include('customer-menu.partials.brand-watermark')
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['pageTitle' => 'المنيو الكامل', 'pageSubtitle' => $location->name])

<main class="menu-area" id="menu">
 <div class="shell">
  <div class="tish-paper-products-header">
   
   {{-- TISH-UNIFIED-MENU-HEADER-V2912728 --}}
   {{-- TISH-UNIFIED-MENU-HEADER-FULLWIDTH-V29127281 --}}

   @if(!empty($theme['header_image']))
    <div class="tish-products-custom-header">
     <img
        class="tish-products-custom-header-image"
        src="{{ $theme['header_image'] }}"
        alt="{{ $branding['name'] ?? 'TISH' }}"
        fetchpriority="high"
        decoding="async"
      loading="lazy" decoding="async">
    </div>
   @else
<div class="tish-paper-products-hero-row">
    <div class="tish-paper-products-brand">
     <img src="{{ asset('assets/tish-paper/brand/telephone.webp') }}" alt="" class="tish-paper-products-booth" loading="lazy" decoding="async">
     <div class="tish-paper-products-brandline">
      <img src="{{ asset('assets/tish-paper/brand/slogan.svg') }}" alt="Hear it, Feel it!" class="tish-paper-products-slogan" loading="lazy" decoding="async">

     </div>
    </div>
    <img src="{{ asset('assets/tish-paper/brand/logo-disc.webp') }}" alt="{{ $branding['name'] ?? 'Tish' }}" class="tish-paper-products-logo" loading="lazy" decoding="async">
   </div>
   
   @endif

   <div class="tish-paper-products-title">
    <img src="{{ asset('assets/tish-paper/decor/lightning.svg') }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
    <h1>{{ match(request()->query('meal')) {
        'breakfast' => \App\Support\CustomerMenuLanguage::isEnglish() ? 'Breakfast' : 'وجبات الفطور',
        'lunch' => \App\Support\CustomerMenuLanguage::isEnglish() ? 'Lunch' : 'وجبات الغداء',
        default => \App\Support\CustomerMenuLanguage::isEnglish() ? 'All products' : 'كل الأصناف',
    } }}</h1>
   </div>
  </div>
  <div class="tools">
   <div class="search"><i class="fa-solid fa-magnifying-glass"></i><input id="searchInput" type="search" placeholder="{{ \App\Support\CustomerMenuCopy::searchPlaceholder() }}" autocomplete="off" value="{{ $initialSearch }}"></div>
   <button class="filter-square" type="button" id="openFilters" aria-label="تصفية الأصناف"><i class="fa-solid fa-sliders"></i></button>
  </div>

  @include('customer-menu.partials.meal-schedules')
{{-- TISH-UNIFIED-MEAL-CARDS-V29127285 --}}





<script>
/* Hide only the redundant section heading on products page. */
(function () {
    function hideMealSectionHeading() {
        const section = document.getElementById('tishMealSchedule');
        if (!section) return;

        section.querySelectorAll('h1,h2,h3,h4,strong,span').forEach(el => {
            if (el.closest('.tish-meal-card')) return;

            const label = el.textContent.trim().replace(/\s+/g,' ');

            if ([
                'وجبات اليوم',
                "Today's meals",
                "Today’s meals",
                'Meals today',
                'Daily meals'
            ].includes(label)) {
                el.style.setProperty('display','none','important');

                const parent = el.parentElement;

                if (
                    parent &&
                    parent !== section &&
                    !parent.querySelector('a,button,input,.tish-meal-card') &&
                    parent.textContent.trim().replace(/\s+/g,' ') === label
                ) {
                    parent.style.setProperty('display','none','important');
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hideMealSectionHeading);
    } else {
        hideMealSectionHeading();
    }
})();
</script>

  <div class="categories tish-round-reference" id="categories">
   <button class="cat {{ $initialCategory === 'all' || $initialCategory === '' ? 'active' : '' }}" type="button" data-cat="all"><span class="cat-visual">
@include('customer-menu.partials.category-icon', [
    'category' => ['icon_key' => 'tish-all']
])
</span><b>الكل</b></button>
   @foreach(($categories ?? []) as $category)
    <button class="cat {{ (string) $initialCategory === (string) $category['id'] ? 'active' : '' }}" type="button" data-cat="{{ $category['id'] }}">
     <span class="cat-visual">
@include('customer-menu.partials.category-icon', [
    'category' => $category
])
</span>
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

@include('customer-menu.partials.bottom-nav', ['activeNav' => 'menu'])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')
<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51033"></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-motion-v10.js') }}?v=11"></script>


<script>
window.TishMenuNavigation = (() => {

    const path = location.pathname.replace(/\/+$/, '');
    const key = 'tish-menu-navigation-v1:' + path;
    const url = new URL(location.href);

    let saved = null;

    try {
        if (url.searchParams.get('menu_return') === '1') {
            saved = JSON.parse(sessionStorage.getItem(key) || 'null');
        } else {
            saved = history.state?.tishMenu || null;
        }
    } catch (_) {}

    if (saved && Date.now() - saved.savedAt > 7200000) {
        saved = null;
    }

    if (url.searchParams.has('menu_return')) {
        url.searchParams.delete('menu_return');
        history.replaceState(history.state,'',url);
    }

    function save(state) {
        const snapshot = {
            ...state,
            scrollY: window.scrollY,
            savedAt: Date.now()
        };

        try {
            sessionStorage.setItem(key, JSON.stringify(snapshot));

            history.replaceState({
                ...(history.state || {}),
                tishMenu: snapshot
            }, '', location.href);
        } catch (_) {}
    }

    function productLink(value, state) {
        const target = new URL(value, location.origin);

        target.searchParams.set(
            'menu_from',
            path.endsWith('/products') ? 'products' : 'home'
        );

        return target.toString();
    }

    function restoreScroll() {
        if (!saved) return;

        const restore = () => {
            window.scrollTo({
                top: Number(saved.scrollY) || 0,
                behavior: 'instant'
            });
        };

        requestAnimationFrame(() => {
            requestAnimationFrame(restore);
        });
    }

    return { saved, save, productLink, restoreScroll };

})();
</script>

<script>
const CM = window.CustomerMenu;
const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
const PRODUCT_URL_BASE = @json(route('customer-menu.product.show', [$location->code, '__ID__']));
const popularSet = new Set(Array.from(@json($popularProductIds ?? [])).map(String));
function productUrl(id) { 
    return window.TishMenuNavigation.productLink(
        PRODUCT_URL_BASE.replace('__ID__', encodeURIComponent(id))
    );
 }

const activeMeal = @json(request()->query('meal') === 'breakfast' ? 'breakfast' : (request()->query('meal') === 'lunch' ? 'lunch' : ''));
let activeCat = @json($initialCategory ?: 'all');
let priceRange = 'all';
let sortMode = 'default';

const nav = window.TishMenuNavigation;
const savedNav = nav.saved || {};

activeCat = String(savedNav.category || activeCat || 'all');

if (!Array.from(document.querySelectorAll('[data-cat]'))
    .some(b => b.dataset.cat === activeCat)) {
    activeCat = 'all';
}

priceRange = savedNav.priceRange || priceRange;
sortMode = savedNav.sortMode || sortMode;

document.querySelectorAll('[data-cat]').forEach(b => {
    b.classList.toggle('active', b.dataset.cat === activeCat);
});

document.querySelectorAll('[data-price]').forEach(b => {
    b.classList.toggle('active', b.dataset.price === priceRange);
});

document.querySelectorAll('[data-sort]').forEach(b => {
    b.classList.toggle('active', b.dataset.sort === sortMode);
});

const savedSearch = document.getElementById('searchInput');

if (savedSearch && savedNav.search !== undefined) {
    savedSearch.value = savedNav.search;
}

window.addEventListener('pagehide', () => nav.save({
    category: activeCat,
    search: savedSearch?.value || '',
    priceRange,
    sortMode
}));

nav.restoreScroll();



function renderCard(p) {
    return window.TishProductCircleCard.render(p, {
        productUrl: productUrl,
        isPopular: popularSet.has(String(p.id)),
    });
}

function priceMatches(price) {
    if (priceRange === 'all') return true;
    const [min, max] = priceRange.split('-').map(Number);
    return price >= min && price <= max;
}

function revealMenuCards() {
    window.TishPaperMotion?.observe(document.getElementById('productGrid'));
}


    document.addEventListener(
        'tish:availability-changed',
        () => renderProducts()
    );

    // TISH-MEAL-CATALOG-V2874
function tishMealHasCategory(cat) {
    if (!activeMeal || String(cat) === 'all') return true;
    return CM.PRODUCTS.some(p => p.mealPeriod === activeMeal &&
        String(p.category) === String(cat));
}
function renderProducts() {
    // A stale category from a different meal must not hide every meal item.
    if (activeMeal && !tishMealHasCategory(activeCat)) {
        activeCat = 'all';
        document.querySelectorAll('#categories [data-cat]').forEach(btn =>
            btn.classList.toggle('active', btn.dataset.cat === 'all'));
    }
    const q = document.getElementById('searchInput').value.trim().toLowerCase();
    let rows = CM.PRODUCTS.filter(p =>
        (!activeMeal || p.mealPeriod === activeMeal) &&
        (activeCat === 'all' || p.category === String(activeCat)) &&
        priceMatches(Number(p.price)) &&
        (!q || (p.name + ' ' + p.description + ' ' + p.category_name).toLowerCase().includes(q))
    );

    if (sortMode === 'price_asc') rows = rows.slice().sort((a, b) => a.price - b.price);
    if (sortMode === 'price_desc') rows = rows.slice().sort((a, b) => b.price - a.price);

    document.getElementById('resultCount').textContent = menuF('عدد {count} أصناف', {count: rows.length});
    document.getElementById('productGrid').innerHTML = rows.length
        ? rows.map(renderCard).join('')
        : `<div class="empty">${activeMeal && !CM.PRODUCTS.some(p => p.mealPeriod === activeMeal) ? 'لا توجد أصناف منشورة لهذه الوجبة.' : 'لا توجد أصناف مطابقة للتصفية الحالية.'}</div>`;

    document.getElementById('openFilters').classList.toggle('has-filters', priceRange !== 'all' || sortMode !== 'default');
    revealMenuCards();
}

document.addEventListener('click', e => {
    const fav = e.target.closest('[data-fav]');
    if (fav) {
        e.preventDefault(); e.stopPropagation();
        CM.toggleFavorite(fav.dataset.fav);
        window.TishPaperMotion?.syncFavorites(fav.dataset.fav, CM.isFavorite(fav.dataset.fav));
        return;
    }

    const add = e.target.closest('[data-add]');
    if (add) {
        e.preventDefault(); e.stopPropagation();
        const p = CM.product(add.dataset.add);
        if (!p || add.disabled) return;
        if (CM.mealUnavailable(p)) { CM.mealToast(p); return; }
        if (!p.available) return;
        window.TishProductCircleCard.addFromButton(add, p, productUrl(p.id));
        return;
    }
});

document.getElementById('categories').addEventListener('click', e => {
    const btn = e.target.closest('[data-cat]');
    if (!btn) return;
    // A category outside the meal scope is a request for the normal catalogue.
    // Reload the server's unrestricted list instead of guessing missing products.
    if (activeMeal && !tishMealHasCategory(btn.dataset.cat)) {
        const url = new URL(location.href);
        url.searchParams.delete('meal');
        url.searchParams.delete('search');
        url.searchParams.delete('q');
        url.searchParams.set('category', btn.dataset.cat);
        url.hash = 'categories';
        location.assign(url.href);
        return;
    }
    activeCat = btn.dataset.cat;
    document.querySelectorAll('.cat').forEach(x => x.classList.toggle('active', x === btn));
    renderProducts();
});

document.getElementById('searchInput').addEventListener('input', renderProducts);

// filter sheet
const filterOverlay = document.getElementById('filterOverlay');
document.getElementById('openFilters').addEventListener('click', () => filterOverlay.classList.add('open'));
document.getElementById('closeFilters').addEventListener('click', () => filterOverlay.classList.remove('open'));
document.getElementById('applyFilters').addEventListener('click', () => { filterOverlay.classList.remove('open'); renderProducts(); });
filterOverlay.addEventListener('click', e => { if (e.target === filterOverlay) filterOverlay.classList.remove('open'); });

document.getElementById('priceChips').addEventListener('click', e => {
    const chip = e.target.closest('[data-price]'); if (!chip) return;
    priceRange = chip.dataset.price;
    document.querySelectorAll('#priceChips .chip').forEach(c => c.classList.toggle('active', c === chip));
});
document.getElementById('sortChips').addEventListener('click', e => {
    const chip = e.target.closest('[data-sort]'); if (!chip) return;
    sortMode = chip.dataset.sort;
    document.querySelectorAll('#sortChips .chip').forEach(c => c.classList.toggle('active', c === chip));
});
document.getElementById('resetFilters').addEventListener('click', () => {
    priceRange = 'all'; sortMode = 'default';
    document.querySelectorAll('#priceChips .chip').forEach(c => c.classList.toggle('active', c.dataset.price === 'all'));
    document.querySelectorAll('#sortChips .chip').forEach(c => c.classList.toggle('active', c.dataset.sort === 'default'));
    renderProducts();
});

renderProducts();
</script>
<script src="{{ asset('assets/js/customer-menu/tish-smart-shadow-v7.js') }}?v=7" defer></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-studio-v8.js') }}?v=8" defer></script>
@include('customer-menu.partials.smart-product-builder')














<!-- TISH-MOBILE-CARD-V5044 -->

<style id="tish-mobile-card-v5044">

@media(max-width:600px){

    /* One paper disc. Full-size image canvas. */

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-image{

        position:absolute!important;

        inset:0!important;

        width:100%!important;
        height:100%!important;

        max-width:none!important;
        max-height:none!important;

        margin:0!important;
        padding:0!important;

        background:transparent!important;
        background-image:none!important;

        overflow:hidden!important;

        transform:none!important;
        scale:none!important;

        -webkit-mask:
            url('/assets/tish-paper/paper/product-disc.webp')
            center/100% 100% no-repeat!important;

        mask:
            url('/assets/tish-paper/paper/product-disc.webp')
            center/100% 100% no-repeat!important;

        z-index:2!important;
    }

    /* Restore original desktop image proportions. */

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-image img{

        position:absolute!important;

        inset:auto!important;

        top:-6%!important;
        left:0!important;

        width:100%!important;
        height:100%!important;

        min-width:0!important;
        min-height:0!important;

        max-width:none!important;
        max-height:none!important;

        object-fit:cover!important;
        object-position:center!important;

        transform:none!important;
        translate:none!important;
        scale:none!important;

        margin:0!important;
        padding:0!important;

        background:transparent!important;

        mix-blend-mode:normal!important;

        filter:none!important;

        -webkit-mask-image:linear-gradient(
            to bottom,
            #000 0%,
            #000 82%,
            transparent 100%
        )!important;

        mask-image:linear-gradient(
            to bottom,
            #000 0%,
            #000 82%,
            transparent 100%
        )!important;

        opacity:1!important;
    }

    /* No duplicate decorative layers. */

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-image::before,

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-image::after{

        display:none!important;
        content:none!important;
    }

    /* Keep information above the image. */

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-info{

        top:65%!important;
        height:15%!important;

        z-index:4!important;
    }

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-name{

        color:#fff0d8!important;
        font-weight:900!important;
    }

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-category{

        color:#f1d8bb!important;
    }

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-favorite{

        z-index:10!important;
    }

    html body.tish-paper
    :is(#productGrid,#featuredSection)
    .tish-circle-card .tish-circle-badge{

        z-index:9!important;
    }
}

</style>
<!-- TISH-MOBILE-CARD-V5044-END -->


@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
