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
@include('customer-menu.partials.meta-description', ['description' => $product['description'] ?? ''])
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.pwa-head')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-category-v5056.css') }}?v=510547">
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

<style id="tish-paper-addon-tabs-v50903">
/* TISH-PAPER-ADDON-TABS-V50903 */
html body.tish-paper.tish-category-viewer .tv5070-cat-nav {
    gap:5px!important;
    padding:6px 5px 10px!important;
    align-items:center;
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button {
    flex:0 0 auto;
    min-height:44px;
    padding:10px 17px!important;
    border:0!important;
    border-radius:0!important;
    background:transparent url('{{ asset("assets/tish-paper/light-1/category-ivory.webp") }}') center/100% 100% no-repeat!important;
    color:#503326!important;
    box-shadow:none!important;
    text-shadow:none!important;
    font-weight:800!important;
    line-height:1.5;
    white-space:nowrap;
    filter:drop-shadow(0 2px 1px rgba(80,49,26,.15));
    transition:filter .15s ease,transform .15s ease;
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button[aria-pressed="true"] {
    background:transparent url('{{ asset("assets/tish-paper/light-1/category-red.webp") }}') center/100% 100% no-repeat!important;
    color:#fff5de!important;
    text-shadow:0 1px 1px #68150980!important;
    filter:drop-shadow(0 2px 1px rgba(80,25,15,.18));
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button:focus-visible {
    outline:2px solid #ad190f!important;
    outline-offset:2px;
}
@media(hover:hover) and (pointer:fine){
    html body.tish-paper.tish-category-viewer .tv5070-cat-nav button:hover {
        filter:brightness(1.035) drop-shadow(0 2px 2px rgba(80,49,26,.22));
        transform:translateY(-1px);
    }
}
@media(max-width:600px){
    html body.tish-paper.tish-category-viewer .tv5070-cat-nav button {
        padding:9px 13px!important;
        font-size:12px!important;
    }
}
@media(prefers-reduced-motion:reduce){
    html body.tish-paper.tish-category-viewer .tv5070-cat-nav button {transition:none!important;transform:none!important}
}
</style>


<style id="tish-paper-checkout-v50904">
/* TISH-PAPER-CHECKOUT-V50904 */
html body.tish-paper.tish-category-viewer{
 --t50904-cream:transparent url('{{ asset("assets/tish-paper/light-1/category-ivory.webp") }}?v=5a6c99bdf965') center/100% 100% no-repeat;
 --t50904-red:transparent url('{{ asset("assets/tish-paper/light-1/category-red.webp") }}?v=0179fc3e0b07') center/100% 100% no-repeat;
 --t50904-cut:polygon(0.5% 5%,4% 2%,8% 4%,12% 1%,17% 3%,23% 1%,28% 3%,34% 1%,40% 3%,46% 1%,52% 3%,59% 1%,65% 3%,71% 1%,77% 3%,83% 1%,89% 3%,95% 1%,99% 5%,98.7% 18%,100% 27%,98.5% 37%,99.5% 47%,98.5% 59%,100% 70%,98.8% 83%,99% 95%,95% 98%,89% 96%,83% 99%,77% 97%,71% 99%,65% 97%,59% 99%,53% 97%,47% 99%,41% 97%,35% 99%,29% 97%,23% 99%,17% 97%,11% 99%,6% 97%,1% 95%,1.5% 82%,0% 71%,1.5% 59%,0% 46%,1.5% 34%,0% 22%);
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav{
 gap:5px!important;padding:8px 3px 10px!important;
 margin-block:4px 6px!important;
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button{
 background:var(--t50904-cream)!important;
 min-height:44px;padding:10px 15px!important;
 color:#503326!important;clip-path:var(--t50904-cut);
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button[aria-pressed=true]{
 background:var(--t50904-red)!important;color:#fff4de!important;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-section{
 margin-block:0!important;padding-block:12px 13px!important;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-heading{
 margin-block:0 8px!important;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-heading h2{
 font-size:clamp(15px,2.2vw,19px)!important;line-height:1.45;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-card-price{
 box-sizing:border-box;display:inline-flex!important;align-items:center;justify-content:center;
 min-width:53px;max-width:100%;padding:2px 6px!important;
 background:var(--t50904-cream)!important;clip-path:var(--t50904-cut);
 color:#991b13!important;font-weight:850!important;line-height:1.2!important;
 font-variant-numeric:tabular-nums;white-space:nowrap;
}
/* Preserve the fixed dock's original JS-measured position and reserved height. */
html body.tish-paper.tish-category-viewer #tvCheckout{
 box-sizing:border-box!important;isolation:isolate;
 border:0!important;border-radius:0!important;
 background:transparent!important;box-shadow:none!important;
 padding:10px 15px 11px!important;
 color:#4f3023!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout[hidden]{display:none!important}
html body.tish-paper.tish-category-viewer #tvCheckout::before,
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 content:"";position:absolute;pointer-events:none;clip-path:var(--t50904-cut);
}
html body.tish-paper.tish-category-viewer #tvCheckout::before{
 z-index:-2;inset:2px 1px -3px;
 background:#9d7b51;opacity:.35;
}
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 z-index:-1;inset:0;
 background:var(--t50904-cream);
}
/* The contents remain in the original order; flex is responsive in RTL/LTR. */
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{
 display:flex!important;align-items:center!important;justify-content:space-between!important;
 gap:12px!important;margin:0 0 7px!important;padding:0!important;
 min-height:54px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{
 display:flex!important;flex:1 1 auto;min-width:0;gap:2px!important;
 align-items:flex-start!important;justify-content:center;
 border-inline-end:1px dashed #a67f5373;
 padding-inline-end:12px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box small{
 color:#674a35!important;font-weight:750!important;
 font-size:12px!important;line-height:1.35!important;margin:0!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{
 box-sizing:border-box;display:inline-flex!important;align-items:center;justify-content:center;
 position:relative;min-width:108px;max-width:100%;min-height:35px;
 padding:5px 12px!important;margin:0!important;
 background:var(--t50904-red)!important;clip-path:var(--t50904-cut);
 border:0!important;border-radius:0!important;box-shadow:none!important;
 color:#fff4df!important;text-shadow:0 1px 1px #64110c80!important;
 font-size:clamp(22px,3.9vw,28px)!important;font-weight:900!important;
 line-height:1.2!important;font-variant-numeric:tabular-nums;
 white-space:nowrap;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal{
 color:transparent!important;text-shadow:none!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout .tv-price-box::after{
 color:#fff4df!important;z-index:2;inset-inline-start:24px;inset-inline-end:auto;bottom:3px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{
 flex:0 0 auto;display:flex!important;align-items:center!important;
 gap:6px!important;padding:0!important;background:transparent!important;border:0!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button{
 box-sizing:border-box;display:grid!important;place-items:center;
 width:44px!important;height:44px!important;min-width:44px!important;
 padding:0!important;margin:0!important;
 background:var(--t50904-cream)!important;clip-path:var(--t50904-cut);
 border:0!important;border-radius:0!important;
 box-shadow:none!important;color:#ad190f!important;
 font-size:22px!important;font-weight:900!important;line-height:1!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvQty{
 min-width:24px;text-align:center;font-size:18px!important;
 color:#39251d!important;font-weight:900!important;
 font-variant-numeric:tabular-nums;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy{
 box-sizing:border-box;display:flex!important;align-items:center;justify-content:center;
 gap:8px;width:100%!important;min-height:44px;
 padding:9px 12px!important;margin:0!important;
 background:var(--t50904-red)!important;clip-path:var(--t50904-cut);
 border:0!important;border-radius:0!important;box-shadow:none!important;
 color:#fff4df!important;font-size:15px!important;font-weight:850!important;
 line-height:1.4!important;text-shadow:0 1px 1px #64110c70;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:disabled{
 opacity:.45!important;cursor:not-allowed!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:focus-visible,
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button:focus-visible{
 outline:2px solid #6b2c16!important;outline-offset:-5px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:not(:disabled):active{
 filter:brightness(.92);
}
@media(min-width:1000px){
 html body.tish-paper.tish-category-viewer #tvLayout .tv-detail{min-width:0!important}
 html body.tish-paper.tish-category-viewer #tvSections .tv-rail{gap:10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout{padding:11px 18px 12px!important}
}
@media(max-width:759px){
 html body.tish-paper.tish-category-viewer #tvCheckout{
   width:calc(100% - 12px)!important;max-width:480px!important;
   left:0!important;right:0!important;margin-inline:auto!important;
 }
 html body.tish-paper.tish-category-viewer .tv5070-cat-nav button{padding-inline:12px!important;font-size:12px!important}
 html body.tish-paper.tish-category-viewer #tvSections .tv-section{padding-block:9px 10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{min-width:98px;font-size:23px!important}
}
@media(max-width:360px){
 html body.tish-paper.tish-category-viewer #tvCheckout{padding-inline:10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{gap:6px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{padding-inline-end:6px}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{gap:3px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{min-width:85px;padding-inline:8px!important;font-size:20px!important}
}
@media(prefers-reduced-motion:reduce){
 html body.tish-paper.tish-category-viewer #tvCheckout button{transition:none!important}
}
</style>

<style id="tish-paper-assets-lite-v50905">
/* TISH-PAPER-ASSETS-LITE-V50905 */
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button,
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy,
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button,
html body.tish-paper.tish-category-viewer #tvSections .tv-card-price{clip-path:none}
</style>

<style id="tish-paper-final-polish-v50906">
/* TISH-PAPER-FINAL-POLISH-V50906 */
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal * {
 color:#fff5df!important;
 -webkit-text-fill-color:#fff5df!important;
 text-shadow:0 1px 2px #65140b!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal * {
 color:transparent!important;
 -webkit-text-fill-color:transparent!important;
 text-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy {
 color:#fff5df!important;
 -webkit-text-fill-color:#fff5df!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button {
 color:#a51b12!important;
 -webkit-text-fill-color:#a51b12!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvQty {
 color:#39251d!important;
 -webkit-text-fill-color:#39251d!important;
}
</style>





<style id="tish-menu-card-consistency-v50908">
/* TISH-MENU-CARD-CONSISTENCY-V50908 */
.tish-category-products-grid,
.tish-addon-grid,
.tish-related-grid,
.tish-side-grid,
.tish-drinks-grid{
    align-items:start;
}

.tish-category-product-card,
.tish-addon-card,
.tish-related-card,
.tish-side-card{
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:flex-start;
    text-align:center;
    min-height: 320px;
}

.tish-category-product-card .product-disc,
.tish-addon-card .product-disc,
.tish-related-card .product-disc,
.tish-side-card .product-disc,
.tish-category-product-card .addon-disc,
.tish-addon-card .addon-disc,
.tish-related-card .addon-disc,
.tish-side-card .addon-disc{
    width: 164px;
    height: 164px;
    min-width: 164px;
    min-height: 164px;
    max-width: 164px;
    max-height: 164px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin: 0 auto 12px auto;
    overflow:hidden;
    position:relative;
}

.tish-category-product-card .product-disc img,
.tish-addon-card .product-disc img,
.tish-related-card .product-disc img,
.tish-side-card .product-disc img,
.tish-category-product-card .addon-disc img,
.tish-addon-card .addon-disc img,
.tish-related-card .addon-disc img,
.tish-side-card .addon-disc img{
    max-width: 88px;
    max-height: 88px;
    width: auto;
    height: auto;
    object-fit: contain;
    object-position: center center;
    display:block;
    margin:auto;
}

.tish-category-product-card .product-name,
.tish-addon-card .product-name,
.tish-related-card .product-name,
.tish-side-card .product-name,
.tish-category-product-card .addon-name,
.tish-addon-card .addon-name,
.tish-related-card .addon-name,
.tish-side-card .addon-name{
    min-height: 52px;
    max-width: 170px;
    display:flex;
    align-items:flex-start;
    justify-content:center;
    text-align:center;
    line-height:1.25;
    font-size: 15px;
    font-weight: 700;
    margin: 0 auto 8px auto;
}

.tish-category-product-card .product-price,
.tish-addon-card .product-price,
.tish-related-card .product-price,
.tish-side-card .product-price,
.tish-category-product-card .addon-price,
.tish-addon-card .addon-price,
.tish-related-card .addon-price,
.tish-side-card .addon-price{
    min-height: 34px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin: 0 auto 10px auto;
}

.tish-category-product-card .product-actions,
.tish-addon-card .product-actions,
.tish-related-card .product-actions,
.tish-side-card .product-actions,
.tish-category-product-card .addon-actions,
.tish-addon-card .addon-actions,
.tish-related-card .addon-actions,
.tish-side-card .addon-actions{
    min-height: 52px;
    display:flex;
    align-items:center;
    justify-content:center;
    margin-top:auto;
}

.tish-category-product-card .add-btn,
.tish-addon-card .add-btn,
.tish-related-card .add-btn,
.tish-side-card .add-btn{
    width: 42px;
    height: 42px;
    min-width: 42px;
    min-height: 42px;
    border-radius:50%;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}

@media (max-width: 900px){
    .tish-category-product-card,
    .tish-addon-card,
    .tish-related-card,
    .tish-side-card{
        min-height: 290px;
    }

    .tish-category-product-card .product-disc,
    .tish-addon-card .product-disc,
    .tish-related-card .product-disc,
    .tish-side-card .product-disc,
    .tish-category-product-card .addon-disc,
    .tish-addon-card .addon-disc,
    .tish-related-card .addon-disc,
    .tish-side-card .addon-disc{
        width: 144px;
        height: 144px;
        min-width: 144px;
        min-height: 144px;
        max-width: 144px;
        max-height: 144px;
    }

    .tish-category-product-card .product-disc img,
    .tish-addon-card .product-disc img,
    .tish-related-card .product-disc img,
    .tish-side-card .product-disc img,
    .tish-category-product-card .addon-disc img,
    .tish-addon-card .addon-disc img,
    .tish-related-card .addon-disc img,
    .tish-side-card .addon-disc img{
        max-width: 78px;
        max-height: 78px;
    }

    .tish-category-product-card .product-name,
    .tish-addon-card .product-name,
    .tish-related-card .product-name,
    .tish-side-card .product-name,
    .tish-category-product-card .addon-name,
    .tish-addon-card .addon-name,
    .tish-related-card .addon-name,
    .tish-side-card .addon-name{
        min-height: 48px;
        font-size: 14px;
        max-width: 150px;
    }
}
</style>


<style id="tish-paper-clean-dock-v50909">
/* TISH-PAPER-CLEAN-DOCK-V50909 */
html body.tish-paper.tish-category-viewer #tvCheckout{
 background:none!important;border:0!important;box-shadow:none!important;
 padding:16px 24px 16px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout::before{
 content:none!important;display:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 background:var(--t50904-cream)!important;
 clip-path:none!important;opacity:1!important;inset:0!important;
 box-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{
 align-items:center!important;gap:10px!important;
 margin:0 0 7px!important;min-height:54px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{
 flex:0 1 auto;align-items:center!important;
 border:0!important;padding:0!important;gap:2px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box small{
 text-align:center;line-height:1.35!important;
 color:#503326!important;-webkit-text-fill-color:#503326!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal{
 color:transparent!important;-webkit-text-fill-color:transparent!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{
 align-items:center!important;justify-content:center!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy{
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
 text-align:center;align-items:center!important;justify-content:center!important;
}
/* Phones: total, quantity and the button share one low row. */
@media(max-width:759px){
 html body.tish-paper.tish-category-viewer #tvCheckout:not([hidden]){
  display:flex!important;align-items:center;gap:8px!important;padding:9px 15px 11px!important;
 }
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{display:contents!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{flex:0 0 auto!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box small{
  position:absolute!important;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;
 }
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{min-width:74px;min-height:40px;padding:4px 8px!important;font-size:17px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{gap:0!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button{width:38px!important;min-width:38px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy{flex:1 1 0;width:auto!important;min-width:0;min-height:46px;padding:6px 8px!important;font-size:14px!important;line-height:1.25!important}
}
@media(max-width:360px){
 html body.tish-paper.tish-category-viewer #tvCheckout:not([hidden]){gap:5px!important;padding-inline:11px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{min-width:66px;font-size:15px!important}
}
</style>


<style id="tish-hide-product-arrows-v50910">
/* TISH-HIDE-PRODUCT-ARROWS-V50910 */
html body.tish-category-viewer .tv5070-nav{display:none!important}
</style>


<style id="tish-notice-style-v50990">

.tish50990-notice[hidden] {
    display:none!important;
}

.tish50990-notice {
    position:relative;
    isolation:isolate;
    box-sizing:border-box;
    display:flex;
    align-items:center;
    gap:10px;
    width:100%;
    min-height:82px;
    margin:9px 0 13px;
    padding:12px 12px;
    color:#7d190f;
    filter:drop-shadow(0 4px 3px #62401e30);
}

.tish50990-notice::before {
    content:"";
    position:absolute;
    inset:0;
    z-index:-1;
    background:#f1dac1 url('/assets/tish-paper/light-1/category-ivory.webp') center/100% 100%;
    clip-path:polygon(
        2% 4%,9% 1%,16% 3%,23% 0%,
        31% 2%,40% 1%,49% 3%,59% 0%,
        69% 2%,78% 1%,88% 3%,97% 0%,
        100% 14%,98% 31%,100% 49%,
        98% 65%,100% 81%,97% 97%,
        88% 98%,80% 96%,72% 99%,
        62% 97%,52% 100%,42% 97%,
        32% 99%,21% 96%,11% 99%,
        1% 95%,3% 80%,0% 65%,
        2% 49%,0% 30%
    );
}

.tish50990-info {
    width:25px;
    height:25px;
    flex:0 0 25px;
    align-self:flex-start;
    display:grid;
    place-items:center;
    border-radius:50%;
    background:#a61910;
    color:#fff2df;
    font:bold 19px Georgia,serif;
}

.tish50990-copy {
    flex:1;
    min-width:0;
    text-align:start;
}

.tish50990-title {
    display:block;
    color:#94190f;
    font-size:clamp(14px,2vw,19px);
    font-weight:900;
    line-height:1.45;
    overflow-wrap:anywhere;
}

.tish50990-body {
    display:block;
    color:#573023;
    font-size:12px;
    font-weight:700;
    margin-top:3px;
    line-height:1.5;
    overflow-wrap:anywhere;
}

.tish50990-art {
    flex:0 0 64px;
    width:64px;
    height:76px;
    object-fit:contain;
    transform:rotate(-8deg);
}

@media(max-width:480px) {
    .tish50990-notice {
        min-height:66px;
        gap:7px;
        padding:8px 10px;
        margin:6px 0 9px;
    }

    .tish50990-art {
        flex-basis:48px;
        width:48px;
        height:58px;
    }

    .tish50990-info {
        width:21px;
        height:21px;
        flex-basis:21px;
        font-size:16px;
    }

    .tish50990-title {
        font-size:14px;
    }

    .tish50990-body {
        font-size:11px;
    }
}

</style>


<style id="tish-ingredients-v50992">

/* TISH-RESTORE-INGREDIENTS-V50992 */

#tvIngredients[hidden] {
    display:none!important;
}

#tvIngredients:not([hidden]) {
    display:block!important;
    width:100%;
    box-sizing:border-box;
    margin:5px 0 7px!important;
    padding:5px 0!important;
    background:transparent!important;
    border:0!important;
    box-shadow:none!important;
}

#tvIngredients summary {
    list-style:none;
    text-align:center;
    font-size:14px!important;
    font-weight:850!important;
    color:#573823!important;
    padding:2px 0 5px!important;
    pointer-events:none;
}

#tvIngredients summary::-webkit-details-marker {
    display:none;
}

#tvIngredients summary::marker {
    content:"";
}

#tvTags {
    display:flex!important;
    flex-wrap:wrap!important;
    justify-content:center!important;
    gap:5px!important;
    padding:0!important;
    margin:0!important;
}

#tvIngredients .tv-tag {
    background:#e8d4b8
    url('/assets/tish-paper/light-1/category-ivory.webp')
    center/100% 100%!important;
    border:0!important;
    border-radius:4px!important;
    padding:4px 8px!important;
    font-size:12px!important;
    font-weight:700!important;
    color:#573823!important;
    line-height:1.3!important;
    white-space:normal!important;
    box-shadow:none!important;
}

@media(max-width:480px) {

    #tvIngredients:not([hidden]) {
        margin:3px 0 5px!important;
        padding:3px 0!important;
    }

    #tvIngredients summary {
        font-size:13px!important;
    }

    #tvIngredients .tv-tag {
        font-size:11px!important;
        padding:3px 6px!important;
    }
}

</style>


<style id="tish-product-transition-v51036">

/* TISH-PRODUCT-TRANSITION-V51036 */

@media (prefers-reduced-motion: no-preference) {

    @view-transition {
        navigation: auto;
    }

    ::view-transition-old(root),
    ::view-transition-new(root) {
        animation-duration: 180ms;
    }
}

</style>

<script>
(function(){

    'use strict';

    window.addEventListener('pagereveal', function(event){

        const transition = event.viewTransition;

        if(!transition) return;

        transition.ready.catch(function(error){

            if(error.name !== 'InvalidStateError' &&
               error.name !== 'AbortError'){

                console.error(
                    'TISH product transition:',
                    error
                );
            }

        });

    });

})();
</script>


<style id="tish-direct-addons-v510543">
.tv5070-cat-nav button[data-tish-addon-nav-hidden="1"]{
    display:none!important;
}
</style>


<style id="tish-image-recovery-v510552">

/* TISH-IMAGE-RECOVERY-V510552 */

/* Main product image */

html body.tish-category-viewer
#tvStage .tv-disc-face {
    isolation:isolate!important;
}

html body.tish-category-viewer
#tvStage .tv-card-art {
    z-index:1!important;
    opacity:1!important;
    visibility:visible!important;
    -webkit-mask-image:none!important;
    mask-image:none!important;
    clip-path:none!important;
}

html body.tish-category-viewer
#tvStage .tv-card-art > img {
    opacity:1!important;
    visibility:visible!important;
    mix-blend-mode:normal!important;
    -webkit-mask-image:none!important;
    mask-image:none!important;
    clip-path:none!important;
    filter:none!important;
}

/* Product title stays above image */

html body.tish-category-viewer
#tvStage .tv-card-caption {
    z-index:3!important;
}

/* Add-on product images */

html body.tish-category-viewer
#tvSections .tv-disc {
    position:relative!important;
    isolation:isolate!important;
    overflow:hidden!important;
}

html body.tish-category-viewer
#tvSections .tv-disc > img {

    position:absolute!important;
    inset:0!important;

    width:100%!important;
    height:100%!important;

    max-width:none!important;
    max-height:none!important;

    padding:0!important;
    margin:0!important;

    object-fit:contain!important;
    object-position:center!important;

    opacity:1!important;
    visibility:visible!important;

    z-index:1!important;

    transform:none!important;
    filter:none!important;
    mix-blend-mode:normal!important;

    -webkit-mask-image:none!important;
    mask-image:none!important;
    clip-path:none!important;
}

/* Keep selected mark above image */

html body.tish-category-viewer
#tvSections .tv-card.selected .tv-disc::after {
    z-index:3!important;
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
<div id="tishNoticeRoot50990">
<div class="tish50990-notice" hidden>
    <span class="tish50990-info" aria-hidden="true">i</span>
    <div class="tish50990-copy">
        <strong class="tish50990-title"></strong>
        <small class="tish50990-body"></small>
    </div>
    <img class="tish50990-art tish50990-custom-art"
        alt="" hidden>
    
<svg class="tish50990-art tish50990-default-art"
viewBox="0 0 80 90" aria-hidden="true">
<g fill="#edb538" stroke="#c58b20" stroke-width="1">
<rect x="13" y="12" width="8" height="48" rx="2" transform="rotate(-15 17 40)"/>
<rect x="24" y="4" width="8" height="54" rx="2"/>
<rect x="35" y="11" width="8" height="50" rx="2"/>
<rect x="45" y="3" width="8" height="57" rx="2" transform="rotate(6 49 30)"/>
<rect x="56" y="15" width="8" height="47" rx="2" transform="rotate(15 60 35)"/>
</g>
<path d="M10 39 Q40 48 70 39 L61 85 H20Z" fill="#ae1b10"/>
<text x="40" y="70" fill="#fff0d6"
font-size="16" font-weight="bold"
font-style="italic" text-anchor="middle">TISH</text>
</svg>

</div>
</div>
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
{{-- TISH-LINKED-PRODUCTS-V5087 --}}
<script type="application/json" id="tishLinkedProducts5087">{!! json_encode(\App\Support\TishLinkedProductsV5087::menu((int)$location->id),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@include('customer-menu.partials.menu-back')
<script defer src="{{ asset('assets/js/customer-menu/tish-category-v5056.js') }}?v=510548"></script>

<?php
/* TISH-PRODUCT-NOTICE-V50990 */

$pnPublic = [
    'enabled'=>(bool)\App\Models\SystemSetting::get(
        'customer_menu_notice_enabled',false
    ),
    'products'=>array_values(array_filter(explode(',',(string)
        \App\Models\SystemSetting::get(
            'customer_menu_notice_products',''
        )
    ))),
    'title_ar'=>(string)\App\Models\SystemSetting::get(
        'customer_menu_notice_title_ar',''
    ),
    'title_en'=>(string)\App\Models\SystemSetting::get(
        'customer_menu_notice_title_en',''
    ),
    'body_ar'=>(string)\App\Models\SystemSetting::get(
        'customer_menu_notice_body_ar',''
    ),
    'body_en'=>(string)\App\Models\SystemSetting::get(
        'customer_menu_notice_body_en',''
    ),
    'image'=>\App\Models\SystemSetting::assetUrl(
        'customer_menu_notice_image'
    )
];
?>

<script type="application/json" id="tishNoticeData50990">
<?php echo json_encode(
    $pnPublic,
    JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT
    |JSON_INVALID_UTF8_SUBSTITUTE
); ?>
</script>

</body></html>
{{-- TISH-EXPLICIT-SAUCES-V50902 --}}
