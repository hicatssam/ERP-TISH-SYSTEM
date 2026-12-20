<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $branding['name'] ?? config('app.name') }} - {{ $location->name }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/floating-showcase.css') }}?v=2">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-reference-v3.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-card-fix-v4.css') }}?v=4">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-circle-v5.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-featured-showcase-v6.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-circle-card-v8.css') }}?v=9">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-layout-v10.css') }}?v=51031">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-motion-v10.css') }}?v=12">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-paper-polish-v13.css') }}?v=17">
@include('customer-menu.partials.pwa-head')
<script src="{{ asset('assets/js/customer-menu/branch-entry.js') }}?v=13"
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
    $introMode = (string) $cmSetting('customer_menu_intro_mode', 'first_visit');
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
 background:
  radial-gradient(circle at 8% 8%,color-mix(in srgb,var(--primary) 4%,transparent),transparent 28rem),
  var(--bg);
}
.reference-home .shell{width:min({{ $contentWidth }}px,calc(100% - 30px))}
.reference-home .menu-area{padding-bottom:112px}
body.tish-paper.reference-home .reference-masthead .tish-paper-banner-frame{
 background:none!important;
 filter:none!important;
}
body.tish-paper.reference-home .reference-masthead .tish-paper-banner-frame:has(.banner-artwork-only){
 padding:clamp(6px,1.35vw,16px)!important;
}
body.tish-paper.reference-home .reference-masthead .tish-paper-banner-frame .banner-slide.banner-artwork-only{
 aspect-ratio:3 / 1;
 min-height:0!important;
 display:grid;
 place-items:center;
}
body.tish-paper.reference-home .reference-masthead .tish-paper-banner-frame .banner-artwork-only img{
 display:block;
 width:100%;
 height:auto!important;
 max-height:100%;
 aspect-ratio:3 / 1;
 object-fit:contain!important;
}
body.tish-paper.reference-home .reference-brand-copy .reference-brand-name{display:block;font-size:clamp(.9rem,3.5vw,1.25rem);line-height:1.35;margin:0}
body.tish-paper.reference-home .reference-brand-copy p{font-size:.72rem;line-height:1.35;margin:2px 0 5px;color:var(--tish-paper-red)}
body.tish-paper.reference-home .reference-home-copy{margin-block:5px 9px}
body.tish-paper.reference-home .reference-home-copy h1{margin:0;font-size:clamp(1rem,4vw,1.35rem);line-height:1.4}
body.tish-paper.reference-home .reference-home-copy p{margin:1px 0 0;color:var(--muted);font-size:.78rem}
body.tish-paper.reference-home .reference-masthead::before{content:none!important}
body.tish-paper.reference-home .reference-header-row{gap:10px;min-height:72px}
body.tish-paper.reference-home .reference-brand{gap:8px;min-width:0}
body.tish-paper.reference-home .reference-brand-copy{min-width:0;overflow-wrap:anywhere}
body.tish-paper.reference-home .reference-actions{flex:0 0 auto}
body.tish-paper.reference-home .reference-logo-square{
 padding:0;background:transparent!important;
}
body.tish-paper.reference-home .reference-logo-square .reference-client-logo{
 border-radius:50%!important;
}
body.tish-paper.reference-home .reference-masthead .tish-paper-banner-frame .banner-slide,
body.tish-paper.reference-home .reference-masthead .tish-paper-banner-frame .tish-paper-cover-banner{
 aspect-ratio:3 / 1;min-height:clamp(118px,29vw,230px)!important;
}
body.tish-paper.reference-home .tish-home-install{display:flex;justify-content:center;margin:16px 0 30px}
body.tish-paper.reference-home .tish-home-install #pwaInstallBtn.tish-paper-pin-control:not([hidden]){
 position:relative!important;inset:auto!important;z-index:auto!important;
 width:auto!important;height:auto!important;min-width:112px!important;min-height:48px!important;
 max-width:none!important;flex-direction:row!important;gap:7px!important;padding:8px 14px!important;
}
/* Let the shared paper canvas show through the full masthead, including search. */
body.tish-paper.reference-home .reference-masthead.is-illustrated::after{
 display:none;
}
.reference-header{padding:20px 0 8px}
.reference-header-row{display:flex;align-items:center;justify-content:space-between;gap:16px}
.reference-brand{display:flex;align-items:center;gap:12px;min-width:0}
.reference-logo,.reference-logo-fallback{width:62px;height:62px;border-radius:18px;border:1px solid var(--line);background:var(--surface);box-shadow:0 8px 24px rgba(20,17,18,.07);flex:0 0 auto}
.reference-logo{object-fit:contain;padding:5px}
.reference-logo-fallback{display:grid;place-items:center;background:var(--primary);color:#fff;font-size:1.4rem;font-weight:900}


.reference-actions{display:flex;gap:10px;direction:ltr}
.reference-actions .icon-btn{width:58px;height:58px;border-radius:18px;display:grid;place-items:center;font-size:1.35rem;box-shadow:0 8px 24px rgba(20,17,18,.06)}
.reference-actions .badge{top:-4px;left:auto;right:-4px;min-width:24px;height:24px;font-size:.78rem;border:2px solid var(--bg)}
.reference-greeting{margin:22px 0 16px}
.reference-greeting h1{margin:0;font-size:clamp(2rem,7vw,3.2rem);line-height:1;font-weight:900;letter-spacing:-.045em}
.reference-greeting p{margin:10px 0 0;color:var(--muted);font-size:clamp(1.1rem,4vw,1.5rem);font-weight:500}
.reference-home .tools{gap:12px;margin:8px 0 16px}
.reference-home .search input{height:66px;padding-inline:58px 20px;border-radius:20px;font-size:1.1rem;box-shadow:0 8px 26px rgba(20,17,18,.045)}
.reference-home .search i{right:21px;font-size:1.35rem;color:var(--text)}
.reference-home .filter-square{width:66px;height:66px;border-radius:20px;font-size:1.25rem;box-shadow:0 8px 26px rgba(20,17,18,.045)}
.reference-hero{position:relative;overflow:hidden;margin:10px 0 0;border-radius:24px;background:#1b1214;box-shadow:0 14px 34px rgba(24,15,17,.14)}
body.tish-paper.reference-home #bannerTrack{
 display:grid!important;
 grid-template-columns:minmax(0,1fr);
 width:100%;
}
body.tish-paper.reference-home #bannerTrack > .banner-slide{
 grid-area:1 / 1;
 width:100%;
 min-width:0;
 visibility:hidden;
 opacity:0;
 pointer-events:none;
}
body.tish-paper.reference-home #bannerTrack > .banner-slide[data-banner-active]{
 z-index:1;
 visibility:visible;
 opacity:1;
 pointer-events:auto;
}
@media(prefers-reduced-motion:no-preference){
 body.tish-paper.reference-home #bannerTrack > .banner-slide[data-banner-active]{animation:tish-banner-appear 260ms ease-out}
}
@keyframes tish-banner-appear{from{opacity:0}to{opacity:1}}
.banner-slide{position:relative;min-width:100%;aspect-ratio:2.9/1;overflow:hidden;color:#fff;direction:rtl;display:block}
.banner-slide img{width:100%;height:100%;object-fit:cover}
.banner-slide::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(9,5,6,.12),rgba(9,5,6,var(--home-overlay)) 62%,rgba(9,5,6,.82))}
.banner-copy{position:absolute;z-index:2;inset:0;display:flex;flex-direction:column;align-items:flex-start;justify-content:center;padding:clamp(18px,5vw,44px);max-width:70%}
.banner-copy .tag{display:inline-flex;padding:8px 16px;border-radius:999px;background:var(--primary);color:#fff;font-size:.8rem;font-weight:900;margin-bottom:10px}
.banner-copy h2{margin:0;font-size:clamp(1.55rem,5vw,2.7rem);font-weight:900;line-height:1.1}
.banner-copy p{margin:10px 0 0;max-width:460px;color:rgba(255,255,255,.86);font-size:.92rem;line-height:1.7}
.banner-cta{display:inline-flex;align-items:center;gap:10px;margin-top:18px;padding:10px 18px;border-radius:999px;background:var(--primary);color:#fff;font-size:.9rem;font-weight:900}
.banner-cta i{transform:rotate(180deg)}
.banner-dots{display:flex;justify-content:center;gap:8px;padding:12px;background:var(--bg)}
.banner-dots button{width:10px;height:10px;padding:0;border:0;border-radius:50%;background:color-mix(in srgb,var(--muted) 24%,transparent);transition:.2s}
.banner-dots button.active{width:24px;border-radius:999px;background:var(--primary)}
.reference-hero-fallback{min-height:260px;background:linear-gradient(90deg,rgba(8,4,5,.12),rgba(8,4,5,.78)),var(--primary) center/cover no-repeat;display:flex;align-items:center;color:#fff;padding:32px}
.reference-section{margin-top:{{ $sectionGap }}px}
.reference-section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin-bottom:16px}
.reference-section-copy{display:flex;align-items:flex-start;gap:9px}
.reference-section-icon{color:var(--accent);font-size:1.4rem;margin-top:3px}
.reference-section-head h2{margin:0;font-size:clamp(1.35rem,4vw,1.8rem);font-weight:900}
.reference-section-head p{margin:4px 0 0;color:var(--muted);font-size:.88rem}
.reference-see-all{display:inline-flex;align-items:center;gap:8px;white-space:nowrap;border:1px solid var(--line);border-radius:999px;background:color-mix(in srgb,var(--primary) 3%,var(--surface));padding:10px 16px;color:var(--primary);font-size:.86rem;font-weight:900}
.reference-see-all i{font-size:.72rem}
.reference-home .categories{gap:12px;padding:2px 0 6px;scroll-snap-type:x proximity}
.reference-home .cat{min-width:96px;min-height:118px;padding:10px;border-radius:22px;color:var(--text);justify-content:center;scroll-snap-align:start;box-shadow:0 7px 22px rgba(20,17,18,.045)}
.reference-home .cat.active{background:color-mix(in srgb,var(--primary) 6%,var(--surface));color:var(--text);border:2px solid var(--primary)}
.cat-visual{width:64px;height:64px;border-radius:18px;display:grid;place-items:center;background:color-mix(in srgb,var(--category-color,var(--primary)) 11%,var(--surface));color:var(--category-color,var(--primary));overflow:hidden;font-size:1.7rem}
.reference-home .cat img{width:100%;height:100%;border-radius:0;object-fit:cover}
.reference-home .cat b{font-size:.86rem}
.reference-home .grid{gap:16px}
.reference-home .product{border-radius:var(--home-radius);box-shadow:var(--home-shadow);border-color:color-mix(in srgb,var(--text) 7%,transparent);overflow:hidden}
.reference-home .product-media{height:auto;aspect-ratio:var(--home-image-ratio);background:#f2eeeb}
.reference-home .product-media img{padding:0;object-fit:var(--home-image-fit);background:#f2eeeb}
.reference-home .fav{top:12px;left:12px;width:39px;height:39px;border-radius:12px;color:var(--text)}
.reference-home .product-body{padding:13px 14px 15px}
.reference-home .product h3{font-size:1rem;margin:0}
.reference-home .product-desc{min-height:2.8em;margin:6px 0 12px;font-size:.78rem;line-height:1.4}
.reference-home .price{color:var(--primary);font-size:1.02rem}
.reference-home .details{border-radius:12px;padding:10px 15px;font-size:.82rem}
.product-ribbon{position:absolute;z-index:3;top:12px;right:12px;padding:7px 11px;border-radius:999px;background:var(--primary);color:#fff;font-size:.7rem;font-weight:900;box-shadow:0 5px 16px rgba(0,0,0,.14)}
.catalog-section.is-focused{scroll-margin-top:18px}
.intro{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;background:var(--primary) center/cover no-repeat;transition:opacity .45s ease,visibility .45s ease}
.intro::before{content:"";position:absolute;inset:0;background:rgba(13,7,9,.48)}
.intro.hide{opacity:0;visibility:hidden;pointer-events:none}
.intro-box{position:relative;z-index:1;max-width:440px;text-align:{{ $cmSetting('customer_menu_intro_align','center') === 'right' ? 'right' : 'center' }};color:#fff;padding:28px}
.intro-logo{width:92px;height:92px;object-fit:contain;margin:0 auto 18px;border-radius:22px;background:#fff;padding:5px}
.intro-box small{display:block;margin-bottom:8px;color:rgba(255,255,255,.78);font-weight:800}
.intro-box h1{margin:0;font-size:2.25rem;font-weight:900}
.intro-box p{margin:10px 0 0;color:rgba(255,255,255,.82);line-height:1.7}
.intro-enter{margin-top:20px;border:0;border-radius:999px;background:#fff;color:var(--primary);padding:12px 22px;font-weight:900}
@media(max-width:700px){
 .reference-home .shell{width:min(100% - 24px,560px)}
 .reference-header{padding-top:14px}
 .reference-logo,.reference-logo-fallback{width:52px;height:52px;border-radius:15px}
 .reference-actions .icon-btn{width:50px;height:50px;border-radius:15px}

 .banner-slide{aspect-ratio:2.55/1;min-height:170px}
 .banner-copy{max-width:88%;padding:20px}
 .banner-copy p{font-size:.78rem}
 .reference-home .grid{gap:12px}
 .reference-home .product-body{padding:10px 10px 12px}
 .reference-home .product h3{font-size:.88rem}
 .reference-home .product-desc{font-size:.7rem}
 .reference-home .details{padding:9px 12px}
 .reference-home .price{font-size:.87rem}
}
@media(max-width:380px){
 .reference-brand{gap:7px}

 .reference-actions{gap:6px}
 .reference-actions .icon-btn{width:44px;height:44px}
 .reference-home .cat{min-width:84px}
}

/* Motion only: preserve the existing layout and configurable brand palette. */
@keyframes cmHeroEnter{from{opacity:.15;transform:translateY(30px) scale(.985)}to{opacity:1;transform:none}}
@keyframes cmSectionEnter{from{opacity:.1;transform:translateY(22px)}to{opacity:1;transform:none}}
.reference-home .reference-hero,.reference-home .reference-hero-fallback,.reference-home .reference-banner{animation:cmHeroEnter .85s cubic-bezier(.2,.75,.2,1) both}
.reference-home .reference-section-head{animation:cmSectionEnter .65s cubic-bezier(.2,.75,.2,1) both}

@keyframes cmIntroReveal{from{opacity:0;transform:translate3d(0,18px,0) scale(.94);filter:blur(5px)}to{opacity:1;transform:none;filter:blur(0)}}
@keyframes cmCardReveal{from{opacity:0;transform:translate3d(0,20px,0)}to{opacity:1;transform:none}}
@keyframes cmBannerCopyReveal{from{opacity:0;transform:translate3d(0,14px,0)}to{opacity:1;transform:none}}
.intro:not(.hide) .intro-logo{animation:cmIntroReveal .75s cubic-bezier(.2,.75,.2,1) both}
.intro:not(.hide) .intro-box small{animation:cmIntroReveal .6s .13s both}
.intro:not(.hide) .intro-box h1{animation:cmIntroReveal .7s .19s both}
.intro:not(.hide) .intro-box p{animation:cmIntroReveal .7s .29s both}
.intro:not(.hide) .intro-enter{animation:cmIntroReveal .65s .4s both;transition:transform .2s ease}
.intro-enter:active{transform:scale(.96)}
.reference-home .cat{transition:transform .28s cubic-bezier(.2,.75,.2,1),background-color .28s ease,border-color .28s ease,box-shadow .28s ease}
.reference-home .cat:active{transform:scale(.95)}
.reference-home .cat.active{transform:translateY(-3px)}
.reference-home .product.cm-reveal{animation:cmCardReveal .52s cubic-bezier(.2,.75,.2,1) both;animation-delay:var(--cm-delay,0ms)}
.reference-home .product-media img{transition:transform .55s cubic-bezier(.2,.75,.2,1)}
@media(hover:hover){.reference-home .product:hover .product-media img{transform:scale(1.045)}}
.reference-home .banner-slide .banner-copy{animation:cmBannerCopyReveal .55s ease both}
.reference-home .details{transition:transform .18s ease,box-shadow .25s ease}
.reference-home .details:active{transform:scale(.96)}
@media(prefers-reduced-motion:reduce){
 .intro:not(.hide) .intro-logo,.intro:not(.hide) .intro-box small,.intro:not(.hide) .intro-box h1,.intro:not(.hide) .intro-box p,.intro:not(.hide) .intro-enter,.reference-home .product.cm-reveal,.reference-home .banner-slide .banner-copy{animation:none!important}
 .reference-home .cat,.reference-home .product-media img,.reference-home .details,.reference-home .banner-track{transition:none!important}
 .reference-home .reference-hero,.reference-home .reference-hero-fallback,.reference-home .reference-banner,.reference-home .reference-section-head{animation:none!important}
 .reference-home .cat.active{transform:none}
}








/* TISH cinematic intro: seamless paper surroundings */
@media (min-width: 921px) {
  body.tish-paper #intro.tish-reel-intro {
    background:
      url('{{ asset('assets/tish-paper/paper/background.webp') }}')
      center center / cover no-repeat !important;
  }

  body.tish-paper #intro.tish-reel-intro .intro-reel {
    object-fit: contain !important;
    object-position: center center !important;
  }
}

/* TISH unified desktop intro */
@media (min-width: 921px) {
  body.tish-paper #intro.tish-reel-intro {
    position: fixed !important;
    inset: 0 !important;
    left: 50% !important;
    right: auto !important;
    width: 920px !important;
    max-width: 100vw !important;
    height: 100dvh !important;
    margin: 0 !important;
    transform: translateX(-50%) !important;
    background: #f5e4cd
      url('{{ asset('assets/tish-paper/paper/background.webp') }}')
      center top / 540px auto repeat !important;
    box-shadow: none !important;
  }

  body.tish-paper #intro.tish-reel-intro .intro-reel {
    width: 100% !important;
    height: 100% !important;
    object-fit: contain !important;
    object-position: center !important;
  }

  /* Hide the underlying menu during the intro */
  body.tish-paper:has(#intro:not(.hide):not(.tish-booth-opening)) > .app {
    visibility: hidden !important;
  }
}

</style>
<style>
/* Prevent an already-dismissed intro from flashing during navigation. */

html.cm-skip-menu-intro #intro{display:none!important}
html.cm-intro-open{overflow:hidden}
body.tish-paper #intro.tish-reel-intro{overflow:hidden;background:#f5e4cd;overscroll-behavior:contain}
#intro.tish-reel-intro::before{display:none}
#intro .intro-reel{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center bottom}
/* The CTA is an actual button, composited over the booth window.
   Keep the paper shape independent of the video, for every viewport. */
#intro.tish-reel-intro{
 --intro-order-x:65%;
 --intro-order-y:59%;
 --intro-order-width:clamp(110px,35vw,154px);
}
#intro.tish-reel-intro .intro-box{
 position:absolute;
 z-index:8;
 left:var(--intro-order-x);
 top:var(--intro-order-y);
 width:var(--intro-order-width);
 max-width:none;
 margin:0;
 padding:0;
 text-align:center;
 transform:translate(-50%,-50%);
 pointer-events:none;
}
#intro.tish-reel-intro .intro-enter{
 box-sizing:border-box;
 position:relative;
 display:inline-flex;
 justify-content:center;
 align-items:center;
 width:100%;
 height:auto;
 min-height:54px;
 padding:13px 17px;
 margin:0;
 border:0;
 border-radius:0;
 background:#f5e4cd url('{{ asset('assets/tish-paper/paper/category-ivory.webp') }}') center/100% 100% no-repeat;
 color:#a91f17;
 font:900 clamp(15px,4vw,20px)/1.25 Tajawal,Cairo,Arial,sans-serif;
 text-align:center;
 cursor:pointer;
 pointer-events:auto;
 box-shadow:none;
 filter:drop-shadow(0 5px 4px #2b120d4d);
 clip-path:polygon(0 8%,8% 5%,13% 0,22% 4%,30% 1%,39% 5%,48% 0,58% 4%,69% 1%,78% 5%,87% 1%,96% 5%,100% 13%,96% 24%,100% 35%,96% 46%,100% 59%,96% 70%,99% 81%,93% 96%,83% 93%,73% 100%,62% 95%,50% 99%,40% 95%,29% 100%,19% 94%,8% 98%,1% 90%,5% 79%,1% 67%,5% 55%,0 44%,4% 32%);
 transform-origin:center;
}
#intro.tish-reel-intro .intro-enter[hidden]{display:none!important}
#intro.tish-reel-intro .intro-skip{position:absolute;z-index:20;inset-inline-end:16px;top:max(16px,env(safe-area-inset-top));padding:9px 15px;border:1px solid #fff8e8;border-radius:8px;background:#28221de8;color:#fff8e8;font:inherit;font-weight:800;cursor:pointer}
#intro.tish-reel-intro .intro-skip:focus-visible{outline:2px solid #fff;outline-offset:3px}
#intro.tish-reel-intro .intro-enter:hover{
 filter:drop-shadow(0 8px 6px #2b120d66);
}
body.tish-paper #intro.tish-reel-intro .intro-enter:focus-visible{
 outline:3px solid #a91f17;
 outline-offset:4px;
}
@media(prefers-reduced-motion:no-preference){
 #intro.tish-reel-intro:not(.hide) .intro-enter:not([hidden]){
  animation:tish-paper-cta-appear 450ms cubic-bezier(.2,1,.3,1) both,
            tish-paper-cta-breathe 2.5s ease-in-out 450ms infinite;
 }
 #intro.tish-reel-intro .intro-enter:active{
  animation:none!important;
  transform:scale(.97);
 }
}
@keyframes tish-paper-cta-appear{
 0%{opacity:0;transform:translateY(13px) rotate(-3deg) scale(.85)}
 70%{opacity:1;transform:translateY(-3px) rotate(1deg) scale(1.04)}
 100%{opacity:1;transform:translateY(0) rotate(0) scale(1)}
}
@keyframes tish-paper-cta-breathe{
 0%,100%{transform:translateY(0) rotate(-.8deg)}
 50%{transform:translateY(-4px) rotate(.8deg)}
}
@media(max-width:420px){
 #intro.tish-reel-intro{--intro-order-width:clamp(108px,35vw,136px)}
 #intro.tish-reel-intro .intro-enter{min-height:51px;padding:12px 13px}
}
@media(prefers-reduced-motion:reduce){#intro.tish-reel-intro{transition:none}}

</style>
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
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-cinematic.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-drive-ui-fixes-v1.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-drive-home-hero-v1.css') }}?v=3">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-responsive-polish-v1.css') }}?v=4">

<style>
/* TISH-HOME-SEARCH-PAPER-UX-V1 */

/* Search container */
body.tish-paper .search {
    position: relative !important;
    min-width: 0 !important;
    background: transparent !important;
    border: 0 !important;
    outline: 0 !important;
    box-shadow: none !important;
}

/* Paper search field */
body.tish-paper .search input {
    box-sizing: border-box !important;
    width: 100% !important;
    min-height: 55px !important;
    height: 55px !important;

    padding: 0 52px 0 17px !important;

    border: 0 !important;
    outline: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;

    color: #39291f !important;
    font-size: 14px !important;
    line-height: normal !important;
    text-align: start !important;
    background-color: transparent !important;

    transition: filter .2s ease !important;
}

body.tish-paper .search input::placeholder {
    color: #806d59 !important;
    opacity: 1 !important;
}

body.tish-paper .search input:focus,
body.tish-paper .search input:focus-visible {
    outline: none !important;
    border: 0 !important;
    box-shadow: none !important;
    filter: brightness(1.025);
}

/* Center direct search icons or controls */
body.tish-paper .search > :is(
    .search-icon,
    .search-btn,
    button[type="submit"],
    i.fa-search,
    i.fa-magnifying-glass,
    svg
) {
    position: absolute !important;
    right: 13px !important;
    left: auto !important;
    top: 50% !important;
    transform: translateY(-50%) !important;
    margin: 0 !important;
    display: grid !important;
    place-items: center !important;
    color: #49382a !important;
}

/* Arabic layout */
html[dir="rtl"] body.tish-paper .search input {
    padding: 0 17px 0 52px !important;
}

html[dir="rtl"] body.tish-paper .search > :is(
    .search-icon,
    .search-btn,
    button[type="submit"],
    i.fa-search,
    i.fa-magnifying-glass,
    svg
) {
    left: 13px !important;
    right: auto !important;
}

/* Keyboard accessibility */
body.tish-paper .search:focus-within {
    filter: drop-shadow(0 2px 3px rgba(93,65,38,.12));
}

@media (hover:hover) and (pointer:fine) {
    body.tish-paper .search:hover input {
        filter: brightness(1.035);
    }
}

@media (max-width:480px) {
    body.tish-paper .search input {
        font-size: 13px !important;
        min-height: 52px !important;
        height: 52px !important;
    }
}
</style>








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


<style>
/* TISH HOME V1: one functional top-navigation row, separate from brand art.
   Scoped to the homepage; preserve original image, background, badges and links. */
html body.tish-paper.reference-home .reference-masthead .tish-drive-firstfold{
 display:flex!important;flex-direction:column!important;align-items:stretch!important;
 position:relative!important;isolation:isolate!important;line-height:normal!important;
 margin-bottom:10px!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions{
 position:relative!important;inset:auto!important;z-index:7!important;pointer-events:auto!important;
 box-sizing:border-box!important;display:flex!important;flex-direction:row!important;
 direction:ltr!important;align-items:center!important;justify-content:flex-end!important;
 gap:8px!important;width:calc(100% - 24px)!important;min-height:66px!important;
 height:auto!important;max-width:100%!important;padding:11px 1px 5px!important;margin:0 auto!important;
 background:none!important;overflow:visible!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .icon-btn,
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-future-alert{
 position:relative!important;inset:auto!important;top:auto!important;right:auto!important;left:auto!important;bottom:auto!important;
 display:grid!important;place-items:center!important;flex:0 0 44px!important;
 width:44px!important;height:44px!important;min-width:44px!important;min-height:44px!important;
 max-width:44px!important;margin:0!important;padding:0!important;
 border:0!important;border-radius:0!important;box-shadow:none!important;clip-path:none!important;
 background:transparent url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;
 color:#ad2117!important;filter:drop-shadow(0 3px 2px #54362240)!important;
 pointer-events:auto!important;transform:none!important;translate:none!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-future-alert::before{content:none!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .icon-btn i{
 font-size:20px!important;line-height:1!important;color:#ad2117!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-future-alert svg{width:23px!important;height:23px!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-future-alert[aria-pressed="false"]{color:#8b3026!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-future-alert{order:1!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-drive-hero-fav{order:2!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-drive-hero-cart{order:3!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .badge{
 position:absolute!important;top:-2px!important;right:-3px!important;left:auto!important;
 min-width:18px!important;height:18px!important;border:1.5px solid #fff4e6!important;
 background:#ac2017!important;color:white!important;font-size:10px!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .tish-drive-hero-fav .badge{display:grid!important}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .cm-language-switch{
 position:relative!important;inset:auto!important;order:0!important;flex:0 0 auto!important;
 min-width:70px!important;width:auto!important;min-height:40px!important;height:40px!important;
 margin:0 auto 0 0!important;padding:6px 12px!important;
 border:0!important;border-radius:0!important;box-shadow:none!important;
 background:transparent url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat!important;
 color:#27211d!important;filter:drop-shadow(0 3px 2px #54362235)!important;
 font:900 13px/1.3 "TISH Noto",Arial,sans-serif!important;pointer-events:auto!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions :is(button,a):focus-visible{
 outline:2px solid #ad2117!important;outline-offset:3px!important;
}
html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-art{
 display:block!important;width:100%!important;height:auto!important;aspect-ratio:630/360!important;
 object-fit:contain!important;margin:0!important;flex:none!important;
}
html body.tish-paper.reference-home .reference-home-copy{margin:11px 0 14px!important;text-align:start!important}
html body.tish-paper.reference-home .reference-home-copy h1{font-size:clamp(20px,5vw,27px)!important;line-height:1.35!important}
html body.tish-paper.reference-home .reference-home-copy p{font-size:clamp(12px,3.05vw,15px)!important;line-height:1.65!important;margin-top:3px!important}
html body.tish-paper.reference-home .tools{margin-bottom:19px!important;gap:8px!important}
html body.tish-paper.reference-home .tools .search input:focus-visible{outline:2px solid #9d6351!important;outline-offset:-4px!important}
html body.tish-paper.reference-home .reference-section{margin-top:17px!important;margin-bottom:20px!important}
html body.tish-paper.reference-home .reference-section-head{margin-bottom:9px!important;gap:8px!important}
html body.tish-paper.reference-home .reference-section-head h2{font-size:clamp(19px,4.5vw,26px)!important}
html body.tish-paper.reference-home #categories{
 direction:inherit!important;gap:8px!important;padding:7px 1px 10px!important;
 justify-content:flex-start!important;align-items:flex-start!important;
}
html body.tish-paper.reference-home #categories .cat{
 flex:0 0 clamp(67px,18.5vw,96px)!important;width:clamp(67px,18.5vw,96px)!important;
 min-height:102px!important;gap:6px!important;
}
html body.tish-paper.reference-home #categories .cat>b{
 font-size:clamp(11px,2.9vw,14px)!important;line-height:1.35!important;
 min-height:2.7em!important;white-space:normal!important;
}
html[dir="ltr"] body.tish-paper.reference-home .reference-see-all .fa-chevron-left{transform:rotate(180deg)}
html body.tish-paper.reference-home #homePromotion{margin-top:8px!important;margin-bottom:16px!important}
@media(max-width:365px){
 html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions{gap:5px!important;width:calc(100% - 18px)!important}
 html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions .cm-language-switch{min-width:62px!important;font-size:12px!important}
}
@media(min-width:601px){
 html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions{width:min(calc(100% - 24px),630px)!important}
}
@media(prefers-reduced-motion:reduce){
 html body.tish-paper.reference-home .reference-masthead .tish-drive-hero-actions :is(button,a){transition:none!important;scale:none!important}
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

<style>
#tishIntroSound{
    position:absolute;
    right:20px;
    top:max(20px,env(safe-area-inset-top));
    z-index:30;
    display:grid;
    place-items:center;
    width:48px;
    height:48px;
    padding:0;
    border:0;
    background:transparent
        url('/assets/tish-paper/paper/favorite-disc.webp')
        center/contain no-repeat;
    font-size:22px;
    cursor:pointer;
    filter:drop-shadow(0 3px 5px #0003);
}

#tishIntroSound:focus-visible{
    outline:2px dashed #a3160d;
    outline-offset:3px;
}
</style>

<style>
#tishIntroSound {
    display:none!important;
}
</style>

<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=152"></script>

<style>
/* TISH-MENU-BANNER-FULLWIDTH-V291273 */

/* الحاوية العامة للبانر */
.tish-menu-promo,
.tish-menu-banner,
.tish-menu-masthead,
.tishPromoCarousel,
.tishPromoSlider,
.tishPromoWrap {
    width: 100% !important;
    max-width: 1300px !important;
    margin-inline: auto !important;
    padding-inline: 0 !important;
}

/* أي wrapper داخلي */
.tish-menu-promo .swiper,
.tish-menu-banner .swiper,
.tish-menu-masthead .swiper,
.tishPromoCarousel .swiper,
.tishPromoSlider .swiper,
.tishPromoWrap .swiper,
.tish-menu-promo .swiper-wrapper,
.tish-menu-banner .swiper-wrapper,
.tish-menu-masthead .swiper-wrapper,
.tishPromoCarousel .swiper-wrapper,
.tishPromoSlider .swiper-wrapper,
.tishPromoWrap .swiper-wrapper,
.tish-menu-promo .swiper-slide,
.tish-menu-banner .swiper-slide,
.tish-menu-masthead .swiper-slide,
.tishPromoCarousel .swiper-slide,
.tishPromoSlider .swiper-slide,
.tishPromoWrap .swiper-slide {
    width: 100% !important;
    max-width: 1300px !important;
    margin-inline: auto !important;
    box-shadow: none !important;
    filter: none !important;
}

/* الصورة نفسها */
.tish-menu-promo img,
.tish-menu-banner img,
.tish-menu-masthead img,
.tishPromoCarousel img,
.tishPromoSlider img,
.tishPromoWrap img,
.tish-menu-promo picture img,
.tish-menu-banner picture img,
.tish-menu-masthead picture img,
.tishPromoCarousel picture img,
.tishPromoSlider picture img,
.tishPromoWrap picture img {
    display: block !important;
    width: 100% !important;
    max-width: 1300px !important;
    height: auto !important;
    object-fit: cover !important;
    margin-inline: auto !important;
    box-shadow: none !important;
    filter: none !important;
}

/* إزالة أي ظل أو pseudo shadow */
.tish-menu-promo::before,
.tish-menu-promo::after,
.tish-menu-banner::before,
.tish-menu-banner::after,
.tish-menu-masthead::before,
.tish-menu-masthead::after,
.tishPromoCarousel::before,
.tishPromoCarousel::after,
.tishPromoSlider::before,
.tishPromoSlider::after,
.tishPromoWrap::before,
.tishPromoWrap::after {
    box-shadow: none !important;
    filter: none !important;
}

/* جوال: خليه ماسك المساحة بشكل أفضل */
@media (max-width: 768px) {
    .tish-menu-promo,
    .tish-menu-banner,
    .tish-menu-masthead,
    .tishPromoCarousel,
    .tishPromoSlider,
    .tishPromoWrap {
        max-width: 100% !important;
        padding-inline: 0 !important;
    }

    .tish-menu-promo img,
    .tish-menu-banner img,
    .tish-menu-masthead img,
    .tishPromoCarousel img,
    .tishPromoSlider img,
    .tishPromoWrap img {
        width: 100% !important;
        max-width: 100% !important;
    }
}
</style>

<style>
/* TISH-MENU-BANNER-TEAR-V291278 — pronounced torn paper edge */
body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {
  --tish-promo-width: min(920px, 100vw);
  box-sizing: border-box !important;
  width: var(--tish-promo-width) !important;
  max-width: 920px !important;
  margin-inline: calc((100% - var(--tish-promo-width)) / 2) !important;
  padding-inline: 0 !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,
body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,
body.tish-paper.reference-home .reference-masthead #homePromotion .tish-paper-cover-banner {
  width: 100% !important;
  max-width: 100% !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion,
body.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,
body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,
body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide img {
  box-shadow: none !important;
  filter: none !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide::before,
body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide::after {
  background: none !important;
  box-shadow: none !important;
  filter: none !important;
  display: none !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide .banner-copy {
  background: transparent !important;
  box-shadow: none !important;
  text-shadow: none !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {
  aspect-ratio: 3 / 1 !important;
  min-height: 0 !important;
  overflow: hidden !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide img {
  display: block !important;
  width: 100% !important;
  height: 100% !important;
  max-width: none !important;
  max-height: none !important;
  object-fit: cover !important;
  object-position: center !important;
}
@media (max-width: 767px) {
  body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {
    --tish-promo-width: min(920px, calc(100vw - max(8px, env(safe-area-inset-left, 0px)) - max(8px, env(safe-area-inset-right, 0px))));
    margin-block: 8px 14px !important;
    padding: 0 !important;
  }
  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {
    aspect-ratio: 3 / 1 !important;
    min-height: 0 !important;
    background: transparent !important;
  }
  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide img {
    object-fit: contain !important;
    object-position: center !important;
    aspect-ratio: auto !important;
  }
  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerDots {
    padding: 7px 0 4px !important;
    margin: 0 !important;
  }
}
/* Paper backing stays within the existing promotion width. No drop shadow. */
body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {
  position: relative !important;
  isolation: isolate;
  background: none !important;
  padding: 12px 12px 18px !important;
  box-shadow: none !important;
  filter: none !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame::before {
  content: "" !important;
  position: absolute;
  inset: 0;
  z-index: -1;
  pointer-events: none;
  background-color: #f5e6cd;
  background-image: linear-gradient(rgba(255,250,234,.36), rgba(255,250,234,.58)), url("{{ asset('assets/tish-paper/paper/background.webp') }}");
  background-position: center;
  background-size: 100% auto;
  background-repeat: repeat-y;
  clip-path: polygon(0.5% 3%, 3% 1%, 6% 2%, 9% 0.5%, 12% 2%, 16% 0%, 20% 1.5%, 24% 0.5%, 28% 2%, 32% 0%, 36% 1.5%, 40% 0.5%, 44% 2%, 48% 0%, 52% 1.5%, 56% 0.5%, 60% 2%, 64% 0%, 68% 1.5%, 72% 0.5%, 76% 2%, 80% 0%, 84% 1.5%, 88% 0.5%, 92% 2%, 96% 0.5%, 99.5% 3%, 98.5% 13%, 100% 25%, 98.8% 37%, 100% 49%, 98.5% 61%, 99.8% 73%, 98.5% 85%, 99.5% 94%, 98.0% 99%, 96.0% 96%, 94.0% 100%, 92.0% 95%, 90.0% 98%, 88.0% 94%, 86.0% 99%, 84.0% 97%, 82.0% 100%, 80.0% 95%, 78.0% 99%, 76.0% 94%, 74.0% 98%, 72.0% 96%, 70.0% 100%, 68.0% 95%, 66.0% 98%, 64.0% 94%, 62.0% 99%, 60.0% 96%, 58.0% 100%, 56.0% 95%, 54.0% 98%, 52.0% 94%, 50.0% 99%, 48.0% 96%, 46.0% 100%, 44.0% 95%, 42.0% 98%, 40.0% 94%, 38.0% 99%, 36.0% 96%, 34.0% 100%, 32.0% 95%, 30.0% 98%, 28.0% 94%, 26.0% 99%, 24.0% 96%, 22.0% 100%, 20.0% 95%, 18.0% 98%, 16.0% 94%, 14.0% 99%, 12.0% 96%, 10.0% 100%, 8.0% 95%, 6.0% 98%, 4.0% 94%, 2.0% 99%, 0.5% 94%, 1.2% 83%, 0% 71%, 1.3% 59%, 0.2% 47%, 1.4% 35%, 0% 23%, 1.2% 12%);
  box-shadow: none !important;
  filter: none !important;
}
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide,
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerDots {
  background: transparent !important;
}
@media (max-width: 767px) {
  body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {
    padding: 9px 7px 14px !important;
  }
}
</style>
<style>
/* TISH-MENU-RED-TEAR-ALL-V291279 — only the actual slide and the All category */
body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {
  clip-path: polygon(0 0, 100% 0, 100% 96%, 98.8% 98.6%, 97.5% 96.8%, 96.3% 99.4%, 94.7% 98%, 93.1% 100%, 91.8% 97.7%, 90% 99.3%, 88.2% 96.9%, 86.7% 98.8%, 84.9% 97.9%, 83% 100%, 81.8% 98.3%, 79.9% 99.2%, 78.2% 96.7%, 76.7% 98.5%, 75% 97.6%, 73.1% 100%, 71.7% 98.5%, 70.2% 99.2%, 68.1% 96.5%, 66.6% 98.4%, 64.7% 100%, 63.1% 98.4%, 61.5% 99.5%, 59.8% 97.3%, 58.3% 99%, 56.4% 98%, 55% 100%, 53.6% 97.6%, 51.9% 98.8%, 50.1% 96.6%, 48.7% 98.5%, 47.1% 100%, 45.3% 98.4%, 43.8% 99.6%, 42% 97.6%, 40.1% 99%, 38.5% 98.2%, 36.9% 100%, 35.4% 97.5%, 33.6% 99.1%, 31.8% 96.8%, 30.2% 98.3%, 28.3% 100%, 26.7% 98.7%, 25% 99.4%, 23.3% 97.5%, 21.7% 99.3%, 20% 98.1%, 18.3% 100%, 16.7% 97.4%, 15% 99%, 13.4% 96.7%, 11.7% 98.5%, 10% 100%, 8.3% 98.3%, 6.7% 99.3%, 5.1% 97.2%, 3.3% 98.8%, 1.6% 97.6%, 0% 99%) !important;
}
body.tish-paper.reference-home #categories .cat[data-cat="all"] .cat-visual {
  background: transparent url("{{ asset('assets/tish-paper/categories/all-ivory-v291279.webp') }}") center / contain no-repeat !important;
  border: 0 !important;
  box-shadow: none !important;
  filter: none !important;
  padding: 0 !important;
  overflow: visible !important;
}
body.tish-paper.reference-home #categories .cat.active[data-cat="all"] .cat-visual {
  background-image: url("{{ asset('assets/tish-paper/categories/all-red-v291279.webp') }}") !important;
}
body.tish-paper.reference-home #categories .cat[data-cat="all"] .cat-visual > :is(i, img, svg),
body.tish-paper.reference-home #categories .cat[data-cat="all"] .cat-visual::before,
body.tish-paper.reference-home #categories .cat[data-cat="all"] .cat-visual::after,
body.tish-paper.reference-home #categories .cat[data-cat="all"]::before {
  display: none !important;
  content: none !important;
}
</style>

<style>
/* TISH-ALL-ICON-FIX-V2912710 */

html body.tish-paper.reference-home
#categories.tish-round-reference
button.cat[data-cat="all"] .cat-visual {
    display: grid !important;
    place-items: center !important;
    background: none !important;
    padding: 0 !important;
    border: 0 !important;
    box-shadow: none !important;
    filter: none !important;
    overflow: visible !important;
}

html body.tish-paper.reference-home
#categories.tish-round-reference
button.cat[data-cat="all"] .cat-visual > img.tish-all-icon {
    width: 100% !important;
    height: 100% !important;
    object-fit: contain !important;
    grid-area: 1 / 1 !important;
    background: none !important;
    border: 0 !important;
    padding: 0 !important;
    box-shadow: none !important;
    filter: none !important;
    opacity: 1 !important;
    visibility: visible !important;
}

html body.tish-paper.reference-home
#categories.tish-round-reference
button.cat[data-cat="all"] .cat-visual > img.tish-all-icon-ivory {
    display: block !important;
}

html body.tish-paper.reference-home
#categories.tish-round-reference
button.cat[data-cat="all"] .cat-visual > img.tish-all-icon-red {
    display: none !important;
}

html body.tish-paper.reference-home
#categories.tish-round-reference
button.cat.active[data-cat="all"] .cat-visual > img.tish-all-icon-ivory {
    display: none !important;
}

html body.tish-paper.reference-home
#categories.tish-round-reference
button.cat.active[data-cat="all"] .cat-visual > img.tish-all-icon-red {
    display: block !important;
}
</style>


<style>
/* TISH-MENU-UX-TYPOGRAPHY-V2912711 */

html body.tish-paper.reference-home {
    --tish-text-gap: 4px;
    --tish-content-gap: 12px;
    --tish-section-gap: 24px;
}

/* Section rhythm */
html body.tish-paper.reference-home
.reference-section {
    margin-block-start: var(--tish-section-gap) !important;
}

html body.tish-paper.reference-home
.reference-section-head {
    align-items: center !important;
    gap: 12px !important;
    margin-block-end: var(--tish-content-gap) !important;
}

html body.tish-paper.reference-home
.reference-section-head > div {
    min-width: 0 !important;
}

/* Heading hierarchy */
html body.tish-paper.reference-home
.reference-section-head h2 {
    font-size: clamp(20px, 4.8vw, 25px) !important;
    font-weight: 700 !important;
    line-height: 1.35 !important;
    margin: 0 !important;
}

html body.tish-paper.reference-home
.reference-section-head p {
    font-size: 13px !important;
    line-height: 1.6 !important;
    margin: 4px 0 0 !important;
}

html body.tish-paper.reference-home
.reference-section-copy {
    gap: 8px !important;
}

/* Section actions */
html body.tish-paper.reference-home
.reference-see-all {
    font-size: 12px !important;
    font-weight: 600 !important;
    line-height: 1.4 !important;
    gap: 5px !important;
    white-space: nowrap !important;
    flex-shrink: 0 !important;
    min-height: 44px !important;
    align-items: center !important;
}

/* Category labels */
html body.tish-paper.reference-home
#categories.tish-round-reference button.cat {
    gap: 6px !important;
}

html body.tish-paper.reference-home
#categories.tish-round-reference button.cat b {
    font-size: 13px !important;
    font-weight: 600 !important;
    line-height: 1.4 !important;
    margin: 0 !important;
    text-align: center !important;
}

/* Product typography */
html body.tish-paper.reference-home
:is(#productGrid,#featuredGrid)
:is(.product-name,.product-title,h3) {
    font-size: clamp(14px, 3.7vw, 17px) !important;
    line-height: 1.4 !important;
    font-weight: 700 !important;
    margin-block: 0 !important;
    overflow-wrap: anywhere !important;
}

html body.tish-paper.reference-home
:is(#productGrid,#featuredGrid) .product-desc {
    font-size: 12px !important;
    line-height: 1.6 !important;
    margin-block: 4px 8px !important;
}

html body.tish-paper.reference-home
:is(#productGrid,#featuredGrid)
:is(.product-price,.price) {
    line-height: 1.35 !important;
    font-weight: 700 !important;
    font-variant-numeric: tabular-nums;
}

/* Hide only the daily meals heading */
html body.tish-paper.reference-home
.tish-daily-meals-heading-hidden {
    display: none !important;
    margin: 0 !important;
    padding: 0 !important;
}

/* Search readability */
html body.tish-paper.reference-home
#searchInput {
    font-size: 16px !important;
    line-height: 1.5 !important;
}

/* Desktop */
@media (min-width: 768px) {
    html body.tish-paper.reference-home {
        --tish-section-gap: 28px;
        --tish-content-gap: 14px;
    }

    html body.tish-paper.reference-home
    #categories.tish-round-reference button.cat b {
        font-size: 14px !important;
    }

    html body.tish-paper.reference-home
    :is(#productGrid,#featuredGrid) .product-desc {
        font-size: 13px !important;
    }
}
</style>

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


<style>
/* TISH-DYNAMIC-MAIN-HERO-V2912714 */

/* Prevent the legacy masthead image from appearing twice */
html body.tish-paper.reference-home
.reference-masthead > .reference-masthead-image {
    display: none !important;
}

/* Uploaded image retains the existing hero width */
html body.tish-paper.reference-home
.reference-masthead .tish-custom-hero {
    position: relative !important;
    isolation: isolate !important;
    overflow: hidden !important;
}

/* Respect the configured image height and position */
html body.tish-paper.reference-home
.reference-masthead .tish-custom-hero
img.tish-drive-hero-art {
    display: block !important;
    width: 100% !important;
    height: var(--masthead-height, 340px) !important;
    max-height: 600px !important;
    aspect-ratio: auto !important;
    object-fit: cover !important;
    object-position: var(--tish-upload-position, center) !important;
}

/* Admin-controlled overlay */
html body.tish-paper.reference-home
.reference-masthead .tish-custom-hero::after {
    content: "" !important;
    display: block !important;
    position: absolute !important;
    inset: 0 !important;
    background: #000 !important;
    opacity: var(--masthead-overlay, 0) !important;
    pointer-events: none !important;
    z-index: 1 !important;
}

/* Preserve interactive hero buttons */
html body.tish-paper.reference-home
.reference-masthead .tish-custom-hero
.tish-drive-hero-actions {
    z-index: 3 !important;
}

@media(max-width:600px) {
    html body.tish-paper.reference-home
    .reference-masthead .tish-custom-hero
    img.tish-drive-hero-art {
        height: clamp(
            180px,
            calc(var(--masthead-height, 340px) * .62),
            360px
        ) !important;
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
<body class="crisp-customer-menu reference-home tish-paper">
@php
 $floatingBrandingEnabled = true;
@endphp
@include('customer-menu.partials.brand-watermark')

@if($introMode !== 'off')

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
    <img class="reference-masthead-image" src="{{ $theme['header_image'] }}" alt="" fetchpriority="high"
         style="object-position:{{ $theme['header_position'] ?? 'center' }}">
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
        width="630" height="360" fetchpriority="high" style="--tish-upload-position:{{ $theme['header_position'] ?? 'center' }};" >
   {{-- Preserve admin-editable brand identity for assistive technologies and
        customer header customization, while the supplied art is visual. --}}
   <span class="tish-drive-hero-sr">{{ $branding['name'] }}@if(!empty($branding['tagline'])) — {{ $branding['tagline'] }}@endif</span>

  </div>
  <div class="reference-home-copy"><h1>{{ $homeTitle }}</h1><p>{{ $homeSubtitle }}</p></div>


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
     src="{{ asset('assets/tish-paper/categories/all-ivory-v291279.webp') }}"
     alt="" loading="eager" decoding="async">
<img class="tish-all-icon tish-all-icon-red"
     src="{{ asset('assets/tish-paper/categories/all-red-v291279.webp') }}"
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
        <img src="{{ $banner['image'] }}" alt="{{ $banner['title'] ?: 'إعلان من ' . $branding['name'] }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" fetchpriority="{{ $loop->first ? 'auto' : 'low' }}">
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

@include('customer-menu.partials.bottom-nav', ['activeNav' => 'home'])
@include('customer-menu.partials.cart-engine')
<script src="{{ asset('assets/js/customer-menu/tish-menu-cinematic.js') }}?v=2"></script>
<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51033"></script>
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
    const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
    const productUrlBase = @json(route('customer-menu.product.show', [$location->code, '__ID__']));
    const productsUrl = @json(route('customer-menu.products', $location->code));
    const featuredLimit = @json($featuredLimit);
    const popularProductIds = @json($popularProductIds ?? []);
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
        const query = input ? input.value.trim().toLowerCase() : '';

        return CM.PRODUCTS.filter(function (product) {
            const inCategory = activeCat === 'all' || product.category === String(activeCat);
            const haystack = (product.name + ' ' + product.description + ' ' + product.category_name).toLowerCase();
            return inCategory && (!query || haystack.includes(query));
        });
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    function animateVisibleCards() {
        window.TishPaperMotion?.observe(document.getElementById('featuredGrid'));
        window.TishPaperMotion?.observe(document.getElementById('productGrid'));
    }

    function prioritizeBurgers(products) {
        const burgers = products.filter(product => /برجر|برغر|burger/i.test(product.category_name || ''));
        return burgers.concat(products.filter(product => !burgers.includes(product)));
    }

    
    document.addEventListener(
        'tish:availability-changed',
        () => render()
    );

    function render() {
        const rows = filteredProducts();
        const ranked = popularProductIds
            .map(function (id) { return CM.product(id); })
            .filter(function (product) { return product && product.available && !CM.mealUnavailable(product); });
        const fallback = CM.PRODUCTS.filter(function (product) {
            return product.available && !CM.mealUnavailable(product) && !ranked.some(function (rankedProduct) {
                return String(rankedProduct.id) === String(product.id);
            });
        });
        // A closed meal window affects ordering only, never discovery.
        const preview = CM.PRODUCTS.filter(function (product) {
            return product.available && CM.mealUnavailable(product);
        });
        const featured = prioritizeBurgers(ranked).concat(prioritizeBurgers(fallback), prioritizeBurgers(preview)).slice(0, featuredLimit);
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
            : '<div class="empty">لا توجد أصناف مطابقة لبحثك.</div>';

        const selected = document.querySelector('[data-cat].active');
        document.getElementById('catalogTitle').textContent = activeCat === 'all'
            ? 'كل الأصناف'
            : (selected?.dataset.catName || 'الأصناف');
        document.getElementById('catalogSubtitle').textContent = menuF('عدد {count} أصناف', {count:rows.length});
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

        if (event.target.closest('[data-show-all]')) {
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


@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'navigation'])
</body>
</html>
