<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $branding['name'] ?? config('app.name') }} - {{ $location->name }}</title>
@include('customer-menu.partials.meta-description')
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.pwa-head')
<script src="{{ asset('assets/js/customer-menu/branch-entry.js') }}?v=13" defer
        data-branch-code="{{ $location->code }}"
        data-branch-entry-url="{{ route('customer-menu.index', ['choose' => 1]) }}"></script>
@php
    $cmSetting = static fn (string $key, mixed $default = null): mixed =>
        \App\Models\SystemSetting::get($key, $default);

    $showSearch = (bool) $cmSetting('customer_menu_show_search', true);
    $showCategories = (bool) $cmSetting('customer_menu_show_categories', true);
    $showDescriptions = (bool) $cmSetting('customer_menu_show_descriptions', true);
    $showFeatured = (bool) $cmSetting('customer_menu_show_featured', true);
    $featuredTitle = (string) $cmSetting('customer_menu_featured_title', 'الأكثر طلباً');
    $featuredLimit = max(2, min(8, (int) $cmSetting('customer_menu_featured_limit', 4)));
    $homeTitle = \App\Support\CustomerMenuCopy::homeTitle();
    $homeSubtitle = \App\Support\CustomerMenuCopy::homeSubtitle();
    $introMode = 'off';
    $introTitle = (string) $cmSetting('customer_menu_intro_title', 'أهلاً بك');


    $coverImage = \App\Models\SystemSetting::assetUrl('customer_menu_cover_image')
        ?: ($theme['cover'] ?? null);
    $overlay = max(0, min(90, (int) $cmSetting('customer_menu_cover_overlay', 48)));
    $cardRadius = max(0, min(40, (int) $cmSetting('customer_menu_product_card_radius', 18)));
    $contentWidth = max(360, min(1700, (int) $cmSetting('customer_menu_content_width', 980)));
    $sectionGap = max(20, min(100, (int) $cmSetting('customer_menu_section_gap', 34)));
    $imageFit = in_array($cmSetting('customer_menu_image_fit', 'cover'), ['cover', 'contain'], true)
        ? $cmSetting('customer_menu_image_fit', 'cover')
        : 'cover';
    $imageRatio = match ((string) $cmSetting('customer_menu_card_image_ratio', '4-3')) {
        '1-1' => '1 / 1',
        '3-4' => '3 / 4',
        default => '4 / 3',
    };
    $shadow = match ((string) $cmSetting('customer_menu_product_card_shadow', 'soft')) {
        'none' => 'none',
        'deep' => '0 18px 44px rgba(27, 19, 22, .16)',
        default => '0 10px 28px rgba(27, 19, 22, .08)',
    };
    
@endphp
<style>
.reference-home{
 --home-radius:{{ $cardRadius }}px;
 --home-shadow:{{ $shadow }};
 --home-image-ratio:{{ $imageRatio }};
 --home-image-fit:{{ $imageFit }};
 --home-overlay:{{ $overlay / 100 }};
 --home-width:{{ $contentWidth }}px;
 --home-gap:{{ $sectionGap }}px;
 --home-intro-align:{{ $cmSetting('customer_menu_intro_align','center') === 'right' ? 'right' : 'center' }};
}
</style>
@include('customer-menu.partials.css', ['bundle' => 'home'])
<script>
(function () {
    const branch = @json($location->code);
    const mode = @json($introMode);
    if (mode === 'off') return;
    try {
        const key = 'tish_menu_intro_seen_' + branch + '_reel_v2';
        const visited = sessionStorage.getItem(key) === '1'
            || (mode === 'first_visit' && localStorage.getItem(key) === '1');
        if (visited) document.documentElement.classList.add('cm-skip-menu-intro');
    } catch (error) { /* Private browsing: normal intro remains available. */ }
})();
</script>


<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=153"></script>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.querySelector(
        'body.tish-paper.reference-home .menu-area'
    );

    if (!root) return;

    const labels = new Set([
        'وجبات اليوم',
        "Today's Meals",
        'Today’s Meals',
        'Daily Meals'
    ]);

    root.querySelectorAll(
        'h1,h2,h3,h4,h5,h6,div,span,p,b,strong'
    ).forEach(function (el) {
        if (el.children.length !== 0) return;

        const value = el.textContent
            .replace(/\s+/g, ' ')
            .trim();

        if (labels.has(value) &&
            !el.closest('#productGrid,#featuredGrid,#categories')) {
            el.classList.add(
                'tish-daily-meals-heading-hidden'
            );
        }
    });
});
</script>


</head>
<body class="crisp-customer-menu reference-home tish-paper">
@php
 $floatingBrandingEnabled = true;
@endphp
@include('customer-menu.partials.brand-watermark')

@if(false)

<!-- TISH-INTRO-24H-FIX-V2 -->
<script>
(function () {
    const key = 'tish_intro_last_shown_v1';
    const interval = 86400000;
    try {
        const last = Number(localStorage.getItem(key) || 0);
        if (last > 0 && Date.now() >= last &&
            Date.now() - last < interval) {
            document.documentElement.classList.add(
                'cm-skip-menu-intro'
            );
        }
    } catch (e) {}
})();
</script>
<div id="intro" class="intro tish-reel-intro" role="dialog" aria-modal="true" aria-label="{{ $introTitle }}" data-mode="{{ $introMode }}">
 <div class="tish-booth-panel tish-booth-panel--left" aria-hidden="true"></div>
 <div class="tish-booth-panel tish-booth-panel--right" aria-hidden="true"></div>
 <video id="introReel" class="intro-reel" data-src="{{ asset('assets/tish-paper/intro/menu-reel.mp4?v=137') }}" preload="metadata" playsinline aria-hidden="true" hidden></video>
 <button class="intro-skip" id="introSkip" type="button">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Skip to menu' : 'تصفح المنيو مباشرة' }}</button>
 <script>
  if (!document.documentElement.classList.contains('cm-skip-menu-intro')
      && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      const reel = document.getElementById('introReel');
      reel.src = reel.dataset.src;

      try {
          localStorage.setItem(
              'tish_intro_last_shown_v1',
              String(Date.now())
          );
      } catch (e) {}

  }
 </script>
 <div class="intro-box">
  <button class="intro-enter intro-enter--paper" id="introEnter" type="button" hidden>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Order now' : 'اطلب الآن' }}</button>
 </div>
</div>
@endif

<div class="app crisp-menu-app">
<main class="menu-area" tabindex="-1">
 <div class="shell">

  <div class="reference-masthead {{ !empty($theme['header_image']) ? 'is-illustrated' : '' }}"
       style="--masthead-height:{{ $theme['header_height'] ?? 340 }}px;--masthead-overlay:{{ ($theme['header_overlay'] ?? 15) / 100 }}">
   @if(!empty($theme['header_image']))
    <img class="reference-masthead-image" src="{{ $theme['header_image'] }}" @if(!empty($theme['header_image_srcset'])) srcset="{{ $theme['header_image_srcset'] }}" sizes="(max-width:760px) 60vw, 760px" @endif alt="" fetchpriority="low"
         style="object-position:{{ $theme['header_position'] ?? 'center' }}" loading="lazy" decoding="async">
   @endif
  {{-- Supplied TISH Drive hero replaces the old London-style header artwork.
       Keep cart/favorites as real links and preserve their badge IDs for JS sync. --}}
  <div class="tish-drive-firstfold {{ !empty($theme['header_image']) ? 'tish-custom-hero' : 'tish-default-hero' }}" aria-label="{{ $branding['name'] }}">
   <nav class="tish-drive-hero-actions" aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Quick actions' : 'أزرار المنيو' }}">
    <a class="icon-btn tish-drive-hero-cart"
       href="{{ route('customer-menu.cart', $location->code) }}"
       aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Cart' : 'السلة' }}">
     <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><span class="badge" id="cartBadgeTop">0</span>
    </a>
    <a class="icon-btn tish-drive-hero-fav"
       href="{{ route('customer-menu.favorites', $location->code) }}"
       aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Favorites' : 'المفضلة' }}">
     <i class="fa-regular fa-heart" aria-hidden="true"></i><span class="badge" id="favBadgeTop">0</span>
    </a>
   </nav>
   <img class="tish-drive-hero-art"
        src="{{ !empty($theme['header_image']) ? $theme['header_image'] : asset('assets/tish-paper/brand/tish-drive-hero-clean.svg') }}"
        alt="{{ $branding['name'] }} — Hear it. Feel it."
        @if(!empty($theme['header_image_srcset'])) srcset="{{ $theme['header_image_srcset'] }}" sizes="(max-width:760px) 60vw, 760px" @endif
        width="630" height="360" fetchpriority="high" style="--tish-upload-position:{{ $theme['header_position'] ?? 'center' }};@if(($theme['header_position'] ?? 'center') === 'center')--tish-upload-position-phone:center 20%;@endif" decoding="async">
   {{-- Preserve admin-editable brand identity for assistive technologies and
        customer header customization, while the supplied art is visual. --}}
   <span class="tish-drive-hero-sr">{{ $branding['name'] }}@if(!empty($branding['tagline'])) — {{ $branding['tagline'] }}@endif</span>

  </div>
  <div class="reference-home-copy" data-install-slot><h1>{{ $homeTitle ?: (($branding['name'] ?? '') ?: config('app.name')) }}</h1><p>{{ $homeSubtitle }}</p></div>


  @if($showSearch)
  <div class="tools">
   <div class="search"><i class="fa-solid fa-magnifying-glass"></i><input id="searchInput" type="search" placeholder="{{ \App\Support\CustomerMenuCopy::searchPlaceholder() }}" autocomplete="off"></div>
   <button class="filter-square" type="button" id="openFullMenu" aria-label="فلترة الأصناف"><i class="fa-solid fa-sliders"></i></button>
  </div>
  @endif


  @include('customer-menu.partials.meal-schedules')

  @if($showCategories)
  @php
    $categoryPriority = ['برجر لحم', 'برجر دجاج', 'برجر نباتي', 'الفرايز'];
    $homeCategories = collect($categories ?? [])->sortBy(static function ($category) use ($categoryPriority) {
        $priority = array_search(trim($category['name']), $categoryPriority, true);
        return $priority === false ? count($categoryPriority) : $priority;
    });
  @endphp
  <section class="reference-section" aria-labelledby="categoriesTitle">
   <div class="reference-section-head">
    <div>
     <h2 id="categoriesTitle">التصنيفات</h2>
    </div>
    <button class="reference-see-all" type="button" data-show-all>عرض الكل <i class="fa-solid fa-chevron-left"></i></button>
   </div>
   <div class="categories tish-round-reference" id="categories">
    <button class="cat active" type="button" data-cat="all">
     <span class="cat-visual">
<img class="tish-all-icon tish-all-icon-ivory"
     src="{{ asset('assets/tish-paper/light-1/all-ivory-v291279.webp') }}"
     alt="" loading="eager" decoding="async">
<img class="tish-all-icon tish-all-icon-red"
     src="{{ asset('assets/tish-paper/light-1/all-red-v291279.webp') }}"
     alt="" loading="eager" decoding="async">
</span>
     <b>الكل</b>
    </button>
    @foreach($homeCategories as $category)
     
     <button class="cat" type="button" data-cat="{{ $category['id'] }}" data-cat-name="{{ $category['name'] }}">
      <span class="cat-visual">
@include('customer-menu.partials.category-icon', [
    'category' => $category
])
</span>
      <b>{{ $category['name'] }}</b>
     </button>
    @endforeach
   </div>
  </section>
  @endif


  @if(($theme['show_hero'] ?? true) && ($banners->isNotEmpty() || $coverImage))
  <div id="homePromotion" class="tish-paper-banner-frame">
   <section class="reference-hero tish-paper-top-ads" aria-label="إعلانات المنيو">
   @if($banners->isNotEmpty())
    <div class="banner-track" id="bannerTrack">
     @foreach($banners as $banner)
      @if($banner['link_url'])
       <a href="{{ $banner['link_url'] }}" class="banner-slide {{ ($banner['artwork_only'] ?? false) ? 'banner-artwork-only' : '' }}" @if($loop->first) data-banner-active @else inert @endif
          @unless(str_starts_with($banner['link_url'], '#')) target="_blank" rel="noopener" @endunless>
      @else
       <article class="banner-slide {{ ($banner['artwork_only'] ?? false) ? 'banner-artwork-only' : '' }}" @if($loop->first) data-banner-active @else inert @endif>
      @endif
        <img src="{{ $banner['image'] }}" @if($banner['image_srcset']) srcset="{{ $banner['image_srcset'] }}" sizes="(max-width:760px) 60vw, 900px" @endif alt="{{ $banner['title'] ?: 'إعلان من ' . $branding['name'] }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" fetchpriority="{{ $loop->first ? 'auto' : 'low' }}">
        @if(!($banner['artwork_only'] ?? false) && ($banner['title'] || $banner['subtitle'] || $banner['badge_text'] || $banner['cta_text']))
        <div class="banner-copy">
         @if($banner['badge_text'])<span class="tag">{{ $banner['badge_text'] }}</span>@endif
         @if($banner['title'])<h2>{{ $banner['title'] }}</h2>@endif
         @if($banner['subtitle'])<p>{{ $banner['subtitle'] }}</p>@endif
         @if($banner['cta_text'])<span class="banner-cta">{{ $banner['cta_text'] }} <i class="fa-solid fa-arrow-left"></i></span>@endif
        </div>
        @endif
      @if($banner['link_url'])
       </a>
      @else
       </article>
      @endif
     @endforeach
    </div>
    @if($banners->count() > 1)
     <div class="banner-dots" id="bannerDots">
      @foreach($banners as $index => $banner)
       <button type="button" class="{{ $index === 0 ? 'active' : '' }}" data-banner-dot="{{ $index }}" aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Slide ' . ($index + 1) : 'العرض ' . ($index + 1) }}"></button>
      @endforeach
     </div>
    @endif
   @else
    <article class="reference-hero-fallback tish-paper-cover-banner" @if($coverImage) style="background-image:linear-gradient(90deg,rgba(8,4,5,.12),rgba(8,4,5,.78)),url('{{ $coverImage }}')" @endif>
     <div class="banner-copy">
      <span class="tag">اختيارات اليوم</span>
      <h2>{{ $branding['tagline'] ?: 'مذاق استثنائي' }}</h2>
      <p>اختار صنفك المفضل واطلبه مباشرة من المنيو.</p>
      <span class="banner-cta" data-scroll-menu>اطلب الآن <i class="fa-solid fa-arrow-left"></i></span>
     </div>
    </article>
   @endif
  </section>
  </div>
  @endif
  </div>{{-- /reference-masthead --}}


  @if($showFeatured)
  <section class="reference-section" id="featuredSection" aria-labelledby="featuredTitle">
   <div class="reference-section-head">
    <div class="reference-section-copy">
     <i class="fa-solid fa-star reference-section-icon"></i>
     <div><h2 id="featuredTitle">{{ $featuredTitle }}</h2><p>اختيارات مميزة من المنيو</p></div>
    </div>
    <a class="reference-see-all" href="{{ route('customer-menu.products', $location->code) }}">عرض الكل <i class="fa-solid fa-chevron-left"></i></a>
   </div>
   <div class="cm-featured-showcase" id="featuredShowcase"
        role="region" aria-roledescription="carousel" aria-label="{{ $featuredTitle }}" tabindex="0">
     <button class="cm-showcase-nav cm-showcase-prev" type="button" data-showcase-prev
             aria-label="الصنف السابق" aria-controls="featuredGrid">
       <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
     </button>
     <div class="cm-showcase-stage" id="featuredGrid" aria-live="off"></div>
     <button class="cm-showcase-nav cm-showcase-next" type="button" data-showcase-next
             aria-label="الصنف التالي" aria-controls="featuredGrid">
       <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
     </button>
     <div class="cm-showcase-dots" id="featuredDots" aria-label="صفحات الأصناف المميزة"></div>
   </div>
  </section>
  @endif

  <section class="reference-section catalog-section" id="menuCatalog" aria-labelledby="catalogTitle">
   <div class="reference-section-head">
    <div><h2 id="catalogTitle">كل الأصناف</h2><p id="catalogSubtitle">كل اللي بتحبه بمكان واحد</p></div>
    <a class="reference-see-all" href="{{ route('customer-menu.products', $location->code) }}">المنيو كامل <i class="fa-solid fa-chevron-left"></i></a>
   </div>
   <div class="grid" id="productGrid"></div>
  </section>
  {{-- Install prompt is available via the browser; duplicate in-menu install control removed. --}}
 </div>
</main>
</div>

@if($showCategories)
@include('customer-menu.partials.category-bar', ['barCategories' => $homeCategories])
@endif
@include('customer-menu.partials.bottom-nav', ['activeNav' => 'home'])
@include('customer-menu.partials.cart-engine')
<script src="{{ asset('assets/js/customer-menu/tish-menu-cinematic.js') }}?v=2"></script>
<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51034"></script>
<script src="{{ asset('assets/js/customer-menu/menu-search.js') }}?v=1"></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-motion-v10.js') }}?v=11"></script>
<script src="{{ asset('assets/js/customer-menu/featured-carousel.js') }}?v=3"></script>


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
(function () {
    const CM = window.CustomerMenu;
    const productUrlBase = @json(route('customer-menu.product.show', [$location->code, '__ID__']));
    const productsUrl = @json(route('customer-menu.products', $location->code));
    const featuredLimit = @json($featuredLimit);
    const popularProductIds = @json($popularProductIds ?? []);
    const salesRanking = @json($salesRanking ?? []);
    const popularSet = new Set(Array.from(popularProductIds).map(String));
    const showDescriptions = @json($showDescriptions);
    
    const nav = window.TishMenuNavigation;

    const savedNav = nav.saved || {};

    let activeCat = String(savedNav.category || 'all');

    if (!Array.from(document.querySelectorAll('[data-cat]'))
        .some(b => b.dataset.cat === activeCat)) {
        activeCat = 'all';
    }

    document.querySelectorAll('[data-cat]').forEach(b => {
        b.classList.toggle('active', b.dataset.cat === activeCat);
    });

    const savedSearch = document.getElementById('searchInput');

    if (savedSearch && savedNav.search !== undefined) {
        savedSearch.value = savedNav.search;
    }

    window.addEventListener('pagehide', () => nav.save({
        category: activeCat,
        search: savedSearch?.value || ''
    }));

    nav.restoreScroll();


    function productUrl(id) {
        
        return nav.productLink(
            productUrlBase.replace('__ID__', encodeURIComponent(id))
        );

    }

    // Shared ProductCircleCard for homepage catalog and popular carousel.
    function renderCard(product) {
        return window.TishProductCircleCard.render(product, {
            productUrl: productUrl,
            isPopular: popularSet.has(String(product.id)),
        });
    }

    function filteredProducts() {
        const input = document.getElementById('searchInput');
        const rows = CM.PRODUCTS.filter(product => activeCat === 'all' || product.category === String(activeCat));

        return CM.sortByState(window.TishMenuSearch.filter(rows, input ? input.value : ''));
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    function animateVisibleCards() {
        window.TishPaperMotion?.observe(document.getElementById('featuredGrid'));
        window.TishPaperMotion?.observe(document.getElementById('productGrid'));
    }

    // Best sellers that can be ordered now, then other orderable items, then
    // items whose meal has not started. At most two from one category, unless
    // there is nothing else left to show.
    function pickFeatured(products, ranking, limit) {
        const rank = new Map(ranking.map((id, index) => [String(id), index]));
        const group = p => CM.mealUnavailable(p) ? 2 : (rank.has(String(p.id)) ? 0 : 1);
        const rows = products.filter(p => p.available).map((p, index) => [p, group(p), rank.get(String(p.id)) ?? Infinity, index])
            .sort((a, b) => a[1] - b[1] || (a[2] === b[2] ? 0 : a[2] - b[2]) || a[3] - b[3])
            .map(row => row[0]);
        const used = {};
        const picked = rows.filter(p => (used[p.category] = (used[p.category] || 0) + 1) <= 2);

        return picked.concat(rows.filter(p => !picked.includes(p))).slice(0, limit);
    }

    document.addEventListener(
        'tish:availability-changed',
        () => render()
    );

    function render() {
        const rows = filteredProducts();
        const featured = pickFeatured(CM.PRODUCTS, salesRanking, featuredLimit);
        const featuredGrid = document.getElementById('featuredGrid');
        const featuredSection = document.getElementById('featuredSection');
        const hasFocus = activeCat !== 'all' || Boolean(document.getElementById('searchInput')?.value.trim());

        if (featuredGrid) {
            featuredGrid.innerHTML = featured.length
                ? featured.map(function (product) {
                    return '<div class="cm-showcase-slide" data-showcase-slide data-offset="outside">' +
                        renderCard(product) + '</div>';
                }).join('')
                : '<div class="cm-featured-empty">لا توجد أصناف مميزة متاحة حالياً.</div>';
        }
        if (featuredSection) featuredSection.hidden = hasFocus;
        const promotion = document.getElementById('homePromotion');
        if (promotion) promotion.hidden = hasFocus;
        window.CustomerMenuFeaturedCarousel?.refresh();

        document.getElementById('productGrid').innerHTML = rows.length
            ? rows.map(function (product) { return renderCard(product, false); }).join('')
            : '<div class="empty tish-empty-search"><p>لا توجد أصناف مطابقة لبحثك.</p><button type="button" data-clear-search>امسح البحث واعرض كل الأصناف</button></div>';

        const selected = document.querySelector('[data-cat].active');
        document.getElementById('catalogTitle').textContent = activeCat === 'all'
            ? 'كل الأصناف'
            : (selected?.dataset.catName || 'الأصناف');
        document.getElementById('catalogSubtitle').textContent = window.CustomerMenuI18n.itemCount(rows.length);
        animateVisibleCards();
    }

    document.addEventListener('click', function (event) {
        const favorite = event.target.closest('[data-fav]');
        if (favorite) {
            event.preventDefault();
            CM.toggleFavorite(favorite.dataset.fav);
            window.TishPaperMotion?.syncFavorites(favorite.dataset.fav, CM.isFavorite(favorite.dataset.fav));
            return;
        }

        const add = event.target.closest('[data-add]');
        if (add) {
            event.preventDefault();
            const product = CM.product(add.dataset.add);
            if (!product || add.disabled) return;
            if (CM.mealUnavailable(product)) { CM.mealToast(product); return; }
            if (!product.available) return;
            const image = add.closest('.tish-circle-card')?.querySelector('.tish-circle-photo');
            if (window.TishProductCircleCard.addFromButton(add, product, productUrl(product.id))) {
                window.TishMenuCinematic?.flyToCart(image, add);
            }
            return;
        }

        const clear = event.target.closest('[data-clear-search]');
        if (clear) {
            const input = document.getElementById('searchInput');
            if (input) input.value = '';
        }

        if (clear || event.target.closest('[data-show-all]')) {
            activeCat = 'all';
            document.querySelectorAll('[data-cat]').forEach(function (button) {
                button.classList.toggle('active', button.dataset.cat === 'all');
            });
            render();
            document.getElementById('menuCatalog').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        if (event.target.closest('[data-scroll-menu]')) {
            document.getElementById('menuCatalog').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    document.getElementById('categories')?.addEventListener('click', function (event) {
        const button = event.target.closest('[data-cat]');
        if (!button) return;
        activeCat = button.dataset.cat;
        document.querySelectorAll('[data-cat]').forEach(function (item) {
            item.classList.toggle('active', item === button);
        });
        render();
        document.getElementById('menuCatalog').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.getElementById('searchInput')?.addEventListener('input', render);
    document.getElementById('openFullMenu')?.addEventListener('click', function () {
        const query = document.getElementById('searchInput')?.value.trim() || '';
        window.location.href = productsUrl + (query ? '?q=' + encodeURIComponent(query) : '');
    });

    const track = document.getElementById('bannerTrack');
    const dots = Array.from(document.querySelectorAll('[data-banner-dot]'));
    const slides = track ? Array.from(track.querySelectorAll('.banner-slide')) : [];
    let bannerIndex = 0;
    let bannerTimer = null;

    function showBanner(index) {
        if (!slides.length) return;
        bannerIndex = (index + slides.length) % slides.length;
        slides.forEach(function (slide, slideIndex) {
            const active = slideIndex === bannerIndex;
            slide.toggleAttribute('data-banner-active', active);
            slide.inert = !active;
            if (active) { const image = slide.querySelector('img'); if (image) image.loading = 'eager'; }
        });
        dots.forEach(function (dot, dotIndex) { dot.classList.toggle('active', dotIndex === bannerIndex); });
    }

    if (track && slides.length > 1) {
        showBanner(0);
        const hero = track.closest('.reference-hero');
        let hovered = false;
        let focused = false;

        function syncBannerTimer() {
            clearInterval(bannerTimer);
            bannerTimer = null;
            if (reducedMotion.matches || document.hidden || hovered || focused) return;
            bannerTimer = setInterval(function () { showBanner(bannerIndex + 1); }, 5500);
        }

        if (hero) {
            hero.addEventListener('mouseenter', function () { hovered = true; syncBannerTimer(); });
            hero.addEventListener('mouseleave', function () { hovered = false; syncBannerTimer(); });
            hero.addEventListener('focusin', function () { focused = true; syncBannerTimer(); });
            hero.addEventListener('focusout', function () {
                window.setTimeout(function () {
                    focused = hero.contains(document.activeElement);
                    syncBannerTimer();
                }, 0);
            });
        }
        document.addEventListener('visibilitychange', syncBannerTimer);
        if (typeof reducedMotion.addEventListener === 'function') {
            reducedMotion.addEventListener('change', syncBannerTimer);
        } else if (typeof reducedMotion.addListener === 'function') {
            reducedMotion.addListener(syncBannerTimer);
        }
        dots.forEach(function (dot, index) {
            dot.addEventListener('click', function () {
                showBanner(index);
                syncBannerTimer();
            });
        });
        // Swipe the actual promo banner (touch or mouse drag), keeping dots and
        // autoplay functional. Ignore vertical scrolling and accidental link taps.
        let gesture = null;
        let suppressBannerClick = false;
        track.style.touchAction = 'pan-y';
        track.addEventListener('pointerdown', function (event) {
            if (event.button !== 0 && event.pointerType === 'mouse') return;
            gesture = { x: event.clientX, y: event.clientY };
        });
        track.addEventListener('pointerup', function (event) {
            if (!gesture) return;
            const deltaX = event.clientX - gesture.x;
            const deltaY = event.clientY - gesture.y;
            gesture = null;
            if (Math.abs(deltaX) < 45 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.25) return;
            suppressBannerClick = true;
            showBanner(bannerIndex + (deltaX < 0 ? 1 : -1));
            syncBannerTimer();
        });
        track.addEventListener('pointercancel', function () { gesture = null; });
        track.addEventListener('click', function (event) {
            if (!suppressBannerClick) return;
            event.preventDefault();
            event.stopPropagation();
            suppressBannerClick = false;
        }, true);

        syncBannerTimer();
    }

    function revealFirstProduct() {
        const section = document.querySelector('#featuredSection:not([hidden]):has(.tish-circle-card)')
            || document.getElementById('menuCatalog');
        window.TishMenuCinematic?.revealFirstCard(section);
    }

    const intro = document.getElementById('intro');
    if (intro) {
        const mode = intro.dataset.mode;
        const key = 'tish_menu_intro_seen_' + CM.LOCATION_CODE + '_reel_v2';
        const hasSeenIntro = function () {
            try {
                return sessionStorage.getItem(key) === '1'
                    || (mode === 'first_visit' && localStorage.getItem(key) === '1');
            } catch (error) { return false; }
        };
        const hideIntro = function () {
            try {
                sessionStorage.setItem(key, '1');
                if (mode === 'first_visit') localStorage.setItem(key, '1');
            } catch (error) { /* Storage may be disabled. */ }
            document.documentElement.classList.remove('cm-intro-open');
            intro.querySelector('video')?.pause();
            const opening = window.TishMenuCinematic?.openBooth(intro);
            if (opening) {
                opening.then(() => {
                    intro.remove();
                    revealFirstProduct();
                });
            } else {
                intro.classList.add('hide');
                window.setTimeout(() => intro.remove(), 500);
                revealFirstProduct();
            }
            document.querySelector('main.menu-area')?.focus({preventScroll:true});
        };
        if (hasSeenIntro() || document.documentElement.classList.contains('cm-skip-menu-intro')) {
            intro.remove();
        } else {
            const reel = document.getElementById('introReel');
            const enter = document.getElementById('introEnter');
            let startupTimeout;
            let revealDeadline;
            let revealed = false;
            let dismissed = false;
            let frameObserver;
            // The complete slogan first appears at this cue in menu-reel.mp4.
            const orderButtonCue = 6.2;

            function alignOrderButton() {
                if (!reel.videoWidth || !reel.videoHeight || !reel.clientWidth || !reel.clientHeight) return;

                // Match the stained-glass pane, above “Hear it / Feel it”;
                // object-fit:cover with object-position:center bottom may crop edges.
                const scale = Math.max(reel.clientWidth / reel.videoWidth, reel.clientHeight / reel.videoHeight);
                const fittedWidth = reel.videoWidth * scale;
                const fittedHeight = reel.videoHeight * scale;
                const preferredX = (reel.clientWidth - fittedWidth) / 2 + fittedWidth * .66;
                const preferredY = reel.clientHeight - fittedHeight + fittedHeight * .59;
                const halfWidth = enter.offsetWidth / 2;
                const halfHeight = enter.offsetHeight / 2;
                const insetX = halfWidth + 10;
                const insetY = halfHeight + 12;
                intro.style.setProperty('--intro-order-x',
                    Math.max(insetX, Math.min(reel.clientWidth - insetX, preferredX)) + 'px');
                intro.style.setProperty('--intro-order-y',
                    Math.max(insetY, Math.min(reel.clientHeight - insetY, preferredY)) + 'px');
            }

            function revealOrderButton() {
                if (revealed || dismissed) return;
                revealed = true;
                window.clearTimeout(startupTimeout);
                window.clearTimeout(revealDeadline);
                enter.hidden = false;
                alignOrderButton();
                enter.focus({preventScroll:true});
            }

            document.documentElement.classList.add('cm-intro-open');
            const dismissIntro = () => {
                if (dismissed) return;
                dismissed = true;
                window.clearTimeout(startupTimeout);
                window.clearTimeout(revealDeadline);
                frameObserver?.disconnect();
                hideIntro();
            };
            enter.addEventListener('click', dismissIntro, {once:true});
            document.getElementById('introSkip')?.addEventListener('click', dismissIntro, {once:true});

            if (reducedMotion.matches) {
                revealOrderButton();
            } else {
                reel.addEventListener('playing', () => {
                    window.clearTimeout(startupTimeout);
                    intro.classList.add('has-reel-frame');
                    alignOrderButton();
                });
                reel.addEventListener('loadedmetadata', alignOrderButton, {once:true});
                if ('ResizeObserver' in window) {
                    frameObserver = new ResizeObserver(alignOrderButton);
                    frameObserver.observe(reel);
                }

                function checkOrderButtonCue(time) {
                    if (time >= orderButtonCue && !dismissed) {
        enter.click();
    }
                }

                if (typeof reel.requestVideoFrameCallback === 'function') {
                    const watchFrame = (_, frame) => {
                        checkOrderButtonCue(frame.mediaTime);
                        if (!revealed && !dismissed) reel.requestVideoFrameCallback(watchFrame);
                    };
                    reel.requestVideoFrameCallback(watchFrame);
                } else {
                    reel.addEventListener('timeupdate', () => checkOrderButtonCue(reel.currentTime));
                }
                
// TISH-AUTO-ENTRY-V13
reel.loop = false;

reel.addEventListener('ended', () => {
    if (!dismissed) enter.click();
}, {once:true});

if (reel.ended && !dismissed) {
    enter.click();
}

                reel.addEventListener('error', () => {
                    reel.hidden = true;
                    intro.classList.remove('has-reel-frame');
                    revealOrderButton();
                }, {once:true});
                reel.hidden = false;
                

// TISH-AUDIO-V137

let audioAttempt = 0;

reel.defaultMuted = false;
reel.removeAttribute('muted');
reel.muted = false;
reel.volume = 1;

function enableIntroAudio(event){

    if(!event.isTrusted || dismissed ||
       !intro.isConnected)return;

    if(event.target.closest('#introSkip,#introEnter'))return;

    if(!reel.muted && !reel.paused)return;

    const attempt = ++audioAttempt;

    reel.muted = false;
    reel.defaultMuted = false;
    reel.volume = 1;

    if(reel.readyState >= 1){
        reel.currentTime = 0;
    }

    clearTimeout(revealDeadline);

    revealDeadline = setTimeout(
        revealOrderButton,8500
    );

    reel.play().then(()=>{

        if(attempt !== audioAttempt)return;

        console.info('[TISH] Intro audio enabled');

        removeIntroAudioListeners();

    }).catch(error=>{

        if(attempt !== audioAttempt || dismissed)return;

        console.warn('[TISH] Audio:',error.name);

        reel.muted = true;
        reel.play().catch(()=>{});
    });
}

function removeIntroAudioListeners(){

    document.removeEventListener(
        'click',enableIntroAudio,true
    );

    document.removeEventListener(
        'keydown',enableIntroAudio,true
    );
}

document.addEventListener(
    'click',enableIntroAudio,true
);

document.addEventListener(
    'keydown',enableIntroAudio,true
);

reel.addEventListener('pause',()=>{
    if(dismissed)removeIntroAudioListeners();
});

reel.addEventListener(
    'ended',removeIntroAudioListeners,{once:true}
);

if (!reel.src) reel.src = reel.dataset.src;
                startupTimeout = window.setTimeout(revealOrderButton, 3000);
                revealDeadline = window.setTimeout(revealOrderButton, 8500);
                // Try audible playback first.
                const initialAudioAttempt = ++audioAttempt;

                reel.play().catch(async (error) => {

                    if (dismissed ||
                        initialAudioAttempt !== audioAttempt)return;

                    console.warn(
                        '[TISH] Initial autoplay:',error.name
                    );

                    reel.muted = true;

                    try {
                        await reel.play();
                        return;
                    } catch (_) {}

                    if(initialAudioAttempt !== audioAttempt)return;

                    if (dismissed) return;
                    if (reel.error) {
                        revealOrderButton();
                        return;
                    }
                    revealOrderButton();
                });
            }
        }
    }

    render();
    if (intro?.isConnected) {
        const firstPhoto = document.querySelector('#featuredGrid [data-offset="0"] img.tish-circle-photo, #productGrid .tish-circle-card:first-child img.tish-circle-photo');
        if (firstPhoto) firstPhoto.loading = 'eager';
    } else {
        revealFirstProduct();
    }
})();
</script>
@include('customer-menu.partials.pwa-install')

<script>
// TISH-MENU-PRELOAD-V2
(function () {

    const CM = window.CustomerMenu;

    if (!CM || !Array.isArray(CM.PRODUCTS)) return;

    const connection = navigator.connection;

    if (connection?.saveData) return;

    if (['slow-2g','2g'].includes(connection?.effectiveType)) {
        return;
    }

    const urls = new Set();

    for (const product of CM.PRODUCTS) {

        const source = product.cutoutImage;

        if (!source) continue;

        try {
            const url = new URL(source, location.origin);

            if (url.origin !== location.origin) continue;

            if (!/^\/menu-assets\/menu-cutouts\/[a-f0-9]{40}\.v1-[0-9]+-[0-9]+\/webp$/.test(url.pathname)) {
                continue;
            }

            urls.add(url.href);

        } catch (_) {}
    }

    const queue = Array.from(urls);

    if (!queue.length) return;

    const workers = 3;

    let cursor = 0;
    let completed = 0;
    let failed = 0;

    function loadNext() {

        if (cursor >= queue.length) return;

        const source = queue[cursor++];

        const image = new Image();

        image.decoding = 'async';
        image.fetchPriority = 'low';

        image.onload = () => {
            completed++;
            loadNext();
        };

        image.onerror = () => {
            failed++;
            loadNext();
        };

        image.src = source;
    }

    function start() {

        for (let i = 0; i < workers; i++) {
            loadNext();
        }

    }

    window.TishMenuPreload = {
        status: () => ({
            total: queue.length,
            started: cursor,
            completed,
            failed
        })
    };

    setTimeout(start, 150);

})();
</script>

<script src="{{ asset('assets/js/customer-menu/tish-smart-shadow-v7.js') }}?v=7" defer></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-studio-v8.js') }}?v=8" defer></script>
@include('customer-menu.partials.smart-product-builder')


<!-- TISH-MOBILE-CARD-V5044 -->

@include('customer-menu.partials.css', ['bundle' => 'home-2'])
<!-- TISH-MOBILE-CARD-V5044-END -->


@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'navigation'])
</body>
</html>
