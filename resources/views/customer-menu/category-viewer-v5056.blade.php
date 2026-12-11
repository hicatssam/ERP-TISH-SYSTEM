<?php
$tvItems = collect($menuItems ?? []);
$tvCurrent = (int) data_get($product, 'product_id', data_get($product, 'id'));
$tvCurrentRow = $tvItems->first(fn($x) => (int) data_get($x,'product_id',data_get($x,'id')) === $tvCurrent);
$tvCategory = data_get($tvCurrentRow,'category_id',data_get($tvCurrentRow,'category.id'));
$tvIds = $tvItems->filter(fn($x) => $tvCategory !== null && (string) data_get($x,'category_id',data_get($x,'category.id')) === (string) $tvCategory)->map(fn($x) => (int) data_get($x,'product_id',data_get($x,'id')))->filter()->unique()->values();
$tvEnglish = \App\Support\CustomerMenuLanguage::isEnglish();
$tvIngredients = \App\Models\Product::query()->whereIn('id',$tvIds)->pluck($tvEnglish?'ingredients_en':'ingredients_ar','id');
$tvDescriptions = \App\Models\Product::query()->whereIn('id',$tvIds)->pluck($tvEnglish?'description_en':'description','id')->map(fn($value) => trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
?>
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $product['name'] }} - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.pwa-head')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-category-v5056.css') }}?v=5068">
<style id="tish-product-price-ink-v5081">

/* V5081 — shared dark price ink with the cart; preserve motion and controls. */
html body.tish-category-viewer #tvSections .tv-card-price,
html body.tish-category-viewer #tvTotal,
html body.tish-category-viewer .tv-tag-value{
 color:#86150f!important;
 -webkit-text-fill-color:#86150f!important;
 font-variant-numeric:tabular-nums!important;
}
html body.tish-category-viewer #tvSections .tv-card-price{
 font-weight:900!important;white-space:nowrap!important;line-height:1.4!important;
}
html body.tish-category-viewer .tv-price-row{min-width:0!important;align-items:center!important}
html body.tish-category-viewer .tv-price-box{min-width:0!important;max-width:100%!important;flex:1 1 auto!important}
html body.tish-category-viewer .tv-price-box small{color:#60442d!important;font-weight:600!important}
html body.tish-category-viewer #tvTotal{
 font-weight:900!important;font-size:clamp(24px,6vw,30px)!important;
 white-space:nowrap!important;direction:ltr!important;unicode-bidi:isolate!important;
 line-height:1.3!important;
}
html body.tish-category-viewer .tv-qty{flex:0 0 auto!important}
@media(forced-colors:active){
 html body.tish-category-viewer #tvSections .tv-card-price,
 html body.tish-category-viewer #tvTotal,
 html body.tish-category-viewer .tv-tag-value{-webkit-text-fill-color:currentColor!important}
}

</style>
</head>
<body class="crisp-customer-menu tish-paper tish-category-viewer">
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['backUrl'=>route('customer-menu.products',$location->code)])
<main class="menu-area"><div class="shell" id="tvRoot">
<div id="tvFallback" role="status">
<p>{{ $tvEnglish?'Preparing product viewer…':'جاري تجهيز الوجبات…' }}</p>
<a href="{{ request()->fullUrlWithQuery(['tish3d'=>0]) }}">{{ $tvEnglish?'Open standard product page':'فتح صفحة المنتج العادية' }}</a>
</div>
<div id="tvLayout" hidden>
<section class="tv-preview">
<div class="tv-stage" id="tvStage" aria-label="{{ $tvEnglish?'Swipe to browse products':'اسحب للتنقل بين المنتجات' }}"></div>
<div class="tv-indicator"><span id="tvCounter"></span><div id="tvDots" class="tv-dots"></div><small>{{ $tvEnglish?'Swipe to browse':'اسحب لتصفح المنتجات' }}</small></div>
</section>
<section class="tv-detail">
<h1 id="tvName"></h1>
<div id="tvSold" hidden></div>
<div id="tvVariants"></div>
<div id="tvDescription"></div>
<details id="tvIngredients"><summary>{{ $tvEnglish?'Ingredients':'مكونات الوجبة' }}</summary><div id="tvTags"></div></details>
<div id="tvSections"></div><p id="tvNotice" role="status"></p><button type="button" id="tvRetry" hidden>{{ $tvEnglish?'Retry availability check':'إعادة التحقق من التوفر' }}</button>
<a id="tvStandard" class="tv-standard" href="{{ request()->fullUrlWithQuery(['tish3d'=>0]) }}">{{ $tvEnglish?'Standard view':'العرض العادي' }}</a>
</section>
</div>
</div></main>
</div>
<section id="tvCheckout" hidden>
<div class="tv-price-row"><div class="tv-price-box"><small>{{ $tvEnglish?'Order total':'إجمالي الطلب' }}</small><strong id="tvTotal" dir="ltr" aria-live="polite"></strong></div><div class="tv-qty"><button id="tvMinus" type="button" aria-label="−">−</button><b id="tvQty">1</b><button id="tvPlus" type="button" aria-label="+">+</button></div></div>
<button id="tvBuy" type="button">{{ $tvEnglish?'Add to cart':'إضافة للسلة' }}</button>
</section>
@include('customer-menu.partials.bottom-nav', ['activeNav'=>'menu','showStickyCart'=>false])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')
<script type="application/json" id="tvData">{!! json_encode(['current'=>$tvCurrent,'ids'=>$tvIds,'ingredients'=>$tvIngredients,'descriptions'=>$tvDescriptions,'english'=>$tvEnglish],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
<script defer src="{{ asset('assets/js/customer-menu/tish-category-v5056.js') }}?v=5075"></script>
</body></html>