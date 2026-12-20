<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Favorites' : 'المفضلة' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-favorites-paper.css') }}?v=2">
@include('customer-menu.partials.pwa-head')

{{-- TISH-UNIFIED-CARD-V12 --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-circle-card-v8.css') }}?v=9">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-layout-v10.css') }}?v=51031">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-red-paper-v1.css') }}?v=102">

<style>
#favoritesItems:has(.tish-circle-card),
#tishRelatedCards {
    display:grid!important;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:18px;
    align-items:start;
    width:100%;
}

#favoritesItems .tish-circle-card,
#tishRelatedCards .tish-circle-card {
    width:100%;
    min-width:0;
    margin:0;
}

@media(max-width:767px) {
    #favoritesItems:has(.tish-circle-card),
    #tishRelatedCards {
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:10px;
    }
}

#favoritesItems,
#tishRelatedCards {
    padding-bottom:20px;
}
</style>

<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=152"></script>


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
<body class="crisp-customer-menu tish-paper tish-favorites-page">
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

<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51033"></script>


<script>
const CM = window.CustomerMenu;
const PRODUCT_URL_BASE = @json(route('customer-menu.product.show', [$location->code, '__ID__']));
const PRODUCTS_URL = @json(route('customer-menu.products', $location->code));

const items = document.getElementById('favoritesItems');
const feedback = document.getElementById('favoritesFeedback');
const english = @json(\App\Support\CustomerMenuLanguage::isEnglish());
const copy = english
    ? {add:'Add to cart', options:'Choose options', remove:'Remove from favorites', unavailable:'Unavailable', empty:'No favorites yet', browse:'Browse the menu', added:'Added to cart', removed:'Removed from favorites'}
    : {add:'إضافة للسلة', options:'اختر التفاصيل', remove:'إزالة من المفضلة', unavailable:'غير متوفر حاليًا', empty:'ما عندك أصناف بالمفضلة بعد', browse:'تصفّح المنيو', added:'تمت الإضافة للسلة', removed:'تمت الإزالة من المفضلة'};


    document.addEventListener(
        'tish:availability-changed',
        () => renderFavorites()
    );

    function renderFavorites() {
    const rows = CM.favorites().map(id => CM.product(id)).filter(Boolean);
    items.innerHTML = rows.length
        ? 
rows.map(product =>
    window.TishProductCircleCard.render(product,{
        productUrl: id => PRODUCT_URL_BASE.replace(
            '__ID__',encodeURIComponent(id)
        )
    })
).join('')

        : `<div class="favorite-empty"><i class="fa-regular fa-heart" aria-hidden="true"></i><h2>${copy.empty}</h2><a class="favorite-action" href="${CM.esc(PRODUCTS_URL)}">${copy.browse}</a></div>`;
}

items.addEventListener('click', event => {
    const favorite = event.target.closest('button[data-fav]');
    if (favorite) {
        const index = Array.from(items.querySelectorAll('button[data-fav]')).indexOf(favorite);
        CM.toggleFavorite(favorite.dataset.fav);
        renderFavorites();
        const remaining = items.querySelectorAll('button[data-fav]');
        const next = remaining[Math.min(index, remaining.length - 1)] || items.querySelector('.favorite-action');
        next?.focus({preventScroll:true});
        feedback.textContent = copy.removed;
        return;
    }

    const add = event.target.closest('button[data-add]');
    
if (add) {
    const product = CM.product(add.dataset.add);
    if (!product || !product.available) return;

    const url = PRODUCT_URL_BASE.replace(
        '__ID__',encodeURIComponent(product.id)
    );

    if(product.requiresChoices || product.isVariantProduct) {
        window.location.href = url;
        return;
    }

    if (!window.TishProductCircleCard.addFromButton(
        add,product,url
    )) return;

        feedback.textContent = copy.added;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            add.animate?.([{scale:'1'}, {scale:'.95'}, {scale:'1.04'}, {scale:'1'}], {duration:280});
        }
    }
});

renderFavorites();
</script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>
</html>
