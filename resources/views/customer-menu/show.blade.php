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
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'meals'])
@include('customer-menu.partials.css', ['bundle' => 'category-bar'])
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'builder'])
@include('customer-menu.partials.css', ['bundle' => 'home-2'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body class="crisp-customer-menu reference-home tish-paper">
@include('customer-menu.partials.season')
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
   @if($yearArt = ($season = \App\Support\MenuSeason::current(request()))['art'] ?? null)
   {{-- The picture of the new year this season leads to, under both holiday looks. --}}
   <span class="season-scene season-scene--year"><span class="season-year"><img src="{{ asset($yearArt.'-720.webp') }}?v=2" srcset="{{ asset($yearArt.'-720.webp') }}?v=2 720w, {{ asset($yearArt.'-1200.webp') }}?v=2 1200w" sizes="(max-width:760px) 240px, 600px" width="720" height="360" alt="{{ $branding['name'] }} {{ $season['year'] }}" fetchpriority="high" decoding="async"></span></span>
   @elseif(($season['look'] ?? null) === 'christmas')
   {{-- The season's own picture instead of the uploaded one, which is not even downloaded. --}}
   <span class="season-scene" role="img" aria-label="{{ $branding['name'] }}"><span class="season-medal"></span></span>
   @else
   <img class="tish-drive-hero-art"
        src="{{ !empty($theme['header_image']) ? $theme['header_image'] : asset('assets/tish-paper/brand/tish-drive-hero-clean.svg') }}"
        alt="{{ $branding['name'] }} — Hear it. Feel it."
        @if(!empty($theme['header_image_srcset'])) srcset="{{ $theme['header_image_srcset'] }}" sizes="(max-width:760px) 60vw, 760px" @endif
        width="630" height="360" fetchpriority="high" style="--tish-upload-position:{{ $theme['header_position'] ?? 'center' }};@if(($theme['header_position'] ?? 'center') === 'center')--tish-upload-position-phone:center 20%;@endif" decoding="async">
   @endif
   @if(($season['look'] ?? null) === 'christmas')<span class="season-scene-glow" aria-hidden="true"></span>@endif
   {{-- Preserve admin-editable brand identity for assistive technologies and
        customer header customization, while the supplied art is visual. --}}
   <span class="tish-drive-hero-sr">{{ $branding['name'] }}@if(!empty($branding['tagline'])) — {{ $branding['tagline'] }}@endif</span>
   @if(($season['look'] ?? null) === 'new_year' && !$yearArt)<span class="season-corner season-corner--new_year" aria-hidden="true"></span>@endif

  </div>
  {{-- Only what the manager wrote. With nothing written the name is kept for screen readers and the pin button joins the search row. --}}
  @php
      $homeHeading = ($season['message'] ?? '') ?: $homeTitle;
      $homeCountdown = ($season['look'] ?? null) === 'new_year';
      $homeSilent = $homeHeading === '' && $homeSubtitle === '' && ! $homeCountdown;
  @endphp
  <div class="reference-home-copy{{ $season ? ' season-greeting' : '' }}{{ $homeSilent ? ' is-silent' : '' }}" @unless($homeSilent && $showSearch) data-install-slot @endunless>
   @if($homeHeading !== '')
   <h1>{{ $homeHeading }}</h1>
   @else
   <h1 class="tish-drive-hero-sr">{{ ($branding['name'] ?? '') ?: config('app.name') }}</h1>
   @endif
   @if($homeCountdown)
   <p data-season-midnight="{{ $season['midnight'] }}" data-season-left="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'to '.$season['year'] : 'باقي على '.$season['year'] }}" data-season-after="{{ $season['year'] }} ✨">{{ $season['year'] }} ✨</p>
   @elseif($homeSubtitle !== '')
   <p>{{ $homeSubtitle }}</p>
   @endif
  </div>


  @include('customer-menu.partials.hours')
  @include('customer-menu.partials.last-order')

  @if($showSearch)
  <div class="tools" @if($homeSilent) data-install-slot @endif>
   <div class="search"><i class="fa-solid fa-magnifying-glass"></i><input id="searchInput" type="search" placeholder="{{ \App\Support\CustomerMenuCopy::searchPlaceholder() }}" autocomplete="off"></div>
   <button class="filter-square" type="button" id="openFullMenu" aria-label="فلترة الأصناف"><i class="fa-solid fa-sliders"></i></button>
  </div>
  @endif


  {{-- The manager's banners come before the sections: under them, few customers scrolled far enough to see one. --}}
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
        {{-- Only the first banner opens with the page. The others are fetched once it has opened. --}}
        <img {{ $loop->first ? '' : 'data-' }}src="{{ $banner['image'] }}" @if($banner['image_srcset']) sizes="(max-width:760px) 60vw, 900px" {{ $loop->first ? '' : 'data-' }}srcset="{{ $banner['image_srcset'] }}" @endif alt="{{ $banner['title'] ?: 'إعلان من ' . $branding['name'] }}" loading="lazy" decoding="async" fetchpriority="low">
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
    <article class="reference-hero-fallback tish-paper-cover-banner" style="background-image:url('{{ $coverImage }}')">
    </article>
   @endif
  </section>
  @include('customer-menu.partials.season-string')
  </div>
  @endif

  @include('customer-menu.partials.meal-schedules')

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

  {{-- The dishes people order most come before the sections. --}}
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
   @php($ring = trim(view('customer-menu.partials.season-string', ['ring' => true])->render()))
   <div class="categories tish-round-reference" id="categories">
    <button class="cat active" type="button" data-cat="all">
     <span class="cat-visual">
<img class="tish-all-icon tish-all-icon-ivory"
     src="{{ asset('assets/tish-paper/light-1/all-ivory-v291279.webp') }}"
     alt="" loading="eager" decoding="async">
<img class="tish-all-icon tish-all-icon-red"
     src="{{ asset('assets/tish-paper/light-1/all-red-v291279.webp') }}"
     alt="" loading="eager" decoding="async">
{!! $ring !!}</span>
     <b>الكل</b>
    </button>
    @foreach($homeCategories as $category)
     
     <button class="cat" type="button" data-cat="{{ $category['id'] }}" data-cat-name="{{ $category['name'] }}">
      <span class="cat-visual">
@include('customer-menu.partials.category-icon', [
    'category' => $category
])
{!! $ring !!}</span>
      <b>{{ $category['name'] }}</b>
     </button>
    @endforeach
   </div>
  </section>
  @endif

  {{-- Filled by view-home.js while an item is still new. --}}
  <section class="reference-section tish-new-section" id="newSection" aria-labelledby="newTitle" hidden>
   <div class="reference-section-head">
    <div class="reference-section-copy">
     <i class="fa-solid fa-star reference-section-icon"></i>
     <div><h2 id="newTitle">جديد المنيو</h2><p>أصناف أضفناها قبل أيام</p></div>
    </div>
   </div>
   <div class="tish-new-row" id="newGrid"></div>
  </section>

  <section class="reference-section catalog-section" id="menuCatalog" aria-labelledby="catalogTitle">
   <div class="reference-section-head">
    <div><h2 id="catalogTitle">كل الأصناف</h2><p id="catalogSubtitle">كل ما تحبه في مكان واحد</p></div>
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
<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51036"></script>
<script src="{{ asset('assets/js/customer-menu/menu-search.js') }}?v=1"></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-motion-v10.js') }}?v=12"></script>
<script src="{{ asset('assets/js/customer-menu/featured-carousel.js') }}?v=4"></script>


@include('customer-menu.partials.js', ['script' => 'view-menu-navigation'])

@include('customer-menu.partials.js', ['script' => 'view-home', 'pageKey' => 'home', 'pageData' => [
    'productUrl' => route('customer-menu.product.show', [$location->code, '__ID__']),
    'productsUrl' => route('customer-menu.products', $location->code),
    'featuredLimit' => $featuredLimit,
    'popular' => $popularProductIds ?? [],
    'ranking' => $salesRanking ?? [],
    'descriptions' => $showDescriptions,
]])
@include('customer-menu.partials.pwa-install')

@include('customer-menu.partials.js', ['script' => 'view-menu-preload'])

<script src="{{ asset('assets/js/customer-menu/tish-smart-shadow-v7.js') }}?v=7" defer></script>
<script src="{{ asset('assets/js/customer-menu/tish-paper-studio-v8.js') }}?v=9" defer></script>
@include('customer-menu.partials.smart-product-builder')


<!-- TISH-MOBILE-CARD-V5044 -->

<!-- TISH-MOBILE-CARD-V5044-END -->


@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'navigation'])
</body>
</html>
