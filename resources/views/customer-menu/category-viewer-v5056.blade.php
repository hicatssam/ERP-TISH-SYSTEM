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
@include('customer-menu.partials.css', ['bundle' => 'item'])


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
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
</head>
<body class="crisp-customer-menu tish-paper tish-category-viewer">
@include('customer-menu.partials.season')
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
<script type="application/json" id="tvData">{!! json_encode(['current'=>$tvCurrent,'ids'=>$tvIds,'ingredients'=>$tvIngredients,'descriptions'=>$tvDescriptions,'english'=>$tvEnglish,
    'sections'=>(object)collect($suggestions ?? [])->only($tvIds->all())->all(),'withheld'=>(object)\App\Support\TishLinkedProductsV5087::withheld($tvIds->all())],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
{{-- TISH-LINKED-PRODUCTS-V5087 --}}
<script type="application/json" id="tishLinkedProducts5087">{!! json_encode(\App\Support\TishLinkedProductsV5087::menu((int)$location->id),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@include('customer-menu.partials.menu-back')
<script defer src="{{ asset('assets/js/customer-menu/tish-category-v5056.js') }}?v=510553"></script>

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
