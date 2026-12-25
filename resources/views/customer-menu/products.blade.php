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


</head>
<body class="crisp-customer-menu tish-paper tish-paper-products">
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

@include('customer-menu.partials.category-bar', ['barCategories' => $categories ?? []])
@include('customer-menu.partials.bottom-nav', ['activeNav' => 'menu'])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')
<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51034"></script>
<script src="{{ asset('assets/js/customer-menu/menu-search.js') }}?v=1"></script>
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
    let rows = CM.sortByState(window.TishMenuSearch.filter(CM.PRODUCTS.filter(p =>
        (!activeMeal || p.mealPeriod === activeMeal) &&
        (activeCat === 'all' || p.category === String(activeCat)) &&
        priceMatches(Number(p.price))
    ), document.getElementById('searchInput').value));

    if (sortMode === 'price_asc') rows = rows.slice().sort((a, b) => a.price - b.price);
    if (sortMode === 'price_desc') rows = rows.slice().sort((a, b) => b.price - a.price);

    // Fries and drinks belong to no meal: offer them under the lunch meals.
    let sides = activeMeal === 'lunch' && activeCat === 'all'
        ? window.TishMenuSearch.filter(CM.PRODUCTS.filter(p => !p.mealPeriod && p.available && priceMatches(Number(p.price))),
            document.getElementById('searchInput').value)
        : [];
    if (sortMode === 'price_asc') sides = sides.slice().sort((a, b) => a.price - b.price);
    if (sortMode === 'price_desc') sides = sides.slice().sort((a, b) => b.price - a.price);

    document.getElementById('resultCount').textContent = window.CustomerMenuI18n.itemCount(rows.length + sides.length);
    document.getElementById('productGrid').innerHTML = rows.length || sides.length
        ? rows.map(renderCard).join('') + (sides.length ? '<h3 class="tish-goes-with">يناسب وجبتك</h3>' + sides.map(renderCard).join('') : '')
        : `<div class="empty tish-empty-search"><p>${activeMeal && !CM.PRODUCTS.some(p => p.mealPeriod === activeMeal) ? 'لا توجد أصناف منشورة لهذه الوجبة.' : 'لا توجد أصناف مطابقة للتصفية الحالية.'}</p><button type="button" data-clear-search>امسح البحث واعرض كل الأصناف</button></div>`;

    document.getElementById('openFilters').classList.toggle('has-filters', priceRange !== 'all' || sortMode !== 'default');
    revealMenuCards();
}

function showEverything() {
    if (activeMeal) {
        const url = new URL(location.href);
        url.search = '';
        url.hash = '';
        location.assign(url.href);
        return;
    }
    document.getElementById('searchInput').value = '';
    activeCat = 'all';
    document.querySelectorAll('#categories [data-cat]').forEach(btn =>
        btn.classList.toggle('active', btn.dataset.cat === 'all'));
    document.getElementById('resetFilters').click();
}

document.addEventListener('click', e => {
    if (e.target.closest('[data-clear-search]')) { showEverything(); return; }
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

@include('customer-menu.partials.css', ['bundle' => 'menu-2'])
<!-- TISH-MOBILE-CARD-V5044-END -->


@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
