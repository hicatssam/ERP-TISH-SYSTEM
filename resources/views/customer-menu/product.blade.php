{{-- TISH-CATEGORY-V5056 --}}
@if(request()->query('tish3d') === '1' || (request()->query('tish3d') !== '0' && is_file(storage_path('app/tish-category-v5056-enabled'))))
@include('customer-menu.category-viewer-v5056')
@else
@php($menuCurrencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'])
<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $product['name'] }} - {{ $branding['name'] ?? config('app.name') }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-paper.css') }}?v=121">
@include('customer-menu.partials.pwa-head')
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-menu-cinematic.css') }}">


<style>
.option-row.tish-stock-unavailable-v112 {
    opacity: .52;
    position: relative;
}

.tish-stock-label-v112 {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    color: #995b58;
    background: rgba(153,91,88,.08);
}
</style>

<style>
/* TISH-HIDE-INGREDIENTS-V39 */

        html body .tish-ingredients-simple {
            display:none!important;
        }

        /* TISH-INGREDIENT-CHIPS-V1 */
.tish-ingredients-simple {
    display: block !important;
    margin: 12px 0 18px !important;
    font-size: 13px !important;
    line-height: 1.6 !important;
}
.tish-ingredients-simple > strong {
    display: block;
    margin-bottom: 9px;
    color: #a3261d !important;
    font-weight: 800;
    font-size: 12px;
    letter-spacing: .025em;
}
.tish-ingredient-tags {
    display: flex !important;
    flex-wrap: wrap;
    gap: 7px;
    align-items: center;
}
.tish-ingredient-tag {
    display: inline-block;
    padding: 6px 11px;
    background: rgba(173, 117, 60, .12);
    color: #493526;
    border: 0;
    border-radius: 3px;
    box-shadow: none;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.5;
    white-space: normal !important;
    overflow-wrap: anywhere;
}
</style>


<style>
/* TISH-PRODUCT-HOVER-V1 */

@media (hover: hover) and (pointer: fine) {
    .detail-body button,
    .detail-body a,
    .detail-media .fav {
        transition: transform .22s ease,
                    filter .22s ease,
                    color .22s ease,
                    background-color .22s ease;
    }

    .detail-body button:hover:not(:disabled),
    .detail-body a:hover,
    .detail-media .fav:hover {
        transform: translateY(-2px);
        filter: brightness(1.09);
    }

    #detailMinus:hover:not(:disabled),
    #detailPlus:hover:not(:disabled) {
        transform: scale(1.12);
    }

    .detail-media .fav:hover {
        transform: scale(1.12) rotate(-6deg);
    }

    .tish-ingredient-tag {
        transition: transform .22s ease,
                    background-color .22s ease;
    }

    .tish-ingredient-tag:hover {
        transform: translateY(-2px);
        background-color: rgba(173,117,60,.2);
    }
}

.detail-body button:active:not(:disabled),
.detail-media .fav:active {
    transform: scale(.96);
}

@media (prefers-reduced-motion: reduce) {
    .detail-body button,
    .detail-body a,
    .detail-media .fav,
    .tish-ingredient-tag {
        transition: none !important;
        transform: none !important;
    }
}
</style>


<style>
/* TISH-QUANTITY-ICONS-V1 */
#detailMinus,
#detailPlus {
    font-size: 24px !important;
    font-weight: 700 !important;
    line-height: 1 !important;
    text-align: center !important;
}
</style>


{{-- TISH-UNIFIED-CARD-V12 --}}
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-circle-card-v8.css') }}?v=9">
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-product-layout-v10.css?v=152') }}?v=12">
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

<style>
/* TISH-RELATED-CAROUSEL-V122 */

body.tish-paper #relatedShowcase #tishRelatedCards {
    display:contents!important;
    padding:0!important;
}

body.tish-paper #relatedShowcase
.related-slide .tish-circle-card {
    width:100%!important;
    min-width:0!important;
    margin:0!important;
}

body.tish-paper #relatedShowcase
.related-controls {
    display:flex;
    justify-content:center;
    align-items:center;
    gap:14px;
    margin-top:16px;
}

body.tish-paper #relatedShowcase
#featuredDots {
    display:flex;
    align-items:center;
    gap:7px;
}

body.tish-paper #relatedShowcase
[hidden] {
    display:none!important;
}

body.tish-paper #relatedShowcase
.related-controls > button {
    width:38px;
    height:38px;
    border:0;
    border-radius:50%;
    color:#fff1d9;
    background:#9a170f;
}

body.tish-paper #relatedShowcase
.cm-showcase-dot {
    width:8px;
    height:8px;
    padding:0;
    border:0;
    border-radius:50%;
    background:#c6aa88;
}

body.tish-paper #relatedShowcase
.cm-showcase-dot[aria-current="true"] {
    background:#9a170f;
    width:20px;
    border-radius:8px;
}
</style>

<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=152"></script>

<style>
/* TISH-SLIDER-CONTROLS-V162 */

body.tish-paper .related-controls{
    display:flex!important;
    flex-direction:row!important;
    align-items:center!important;
    justify-content:center!important;

    gap:14px!important;
    width:100%!important;
    height:auto!important;
    min-height:44px!important;

    padding:4px 0!important;
    margin:12px auto 20px!important;
}

body.tish-paper .related-controls #featuredDots{
    display:flex!important;
    flex-direction:row!important;
    align-items:center!important;
    justify-content:center!important;

    gap:7px!important;
    width:auto!important;
    height:auto!important;
    min-height:0!important;

    margin:0!important;
    padding:0!important;
}

body.tish-paper .related-controls #featuredDots > *{
    display:block!important;

    width:8px!important;
    height:8px!important;
    min-width:8px!important;
    min-height:8px!important;
    max-height:8px!important;

    flex:0 0 auto!important;
    padding:0!important;
    margin:0!important;

    border:0!important;
    border-radius:20px!important;

    background:#b9a589!important;
    box-shadow:none!important;

    transform:none!important;
    transition:width .25s ease,
               background-color .25s ease!important;
}

body.tish-paper .related-controls #featuredDots >
:is(.active,.is-active,[aria-current="true"],
[aria-pressed="true"],[aria-selected="true"]){
    width:24px!important;
    background:#a3160d!important;
}

body.tish-paper .related-controls #featuredDots > *::before,
body.tish-paper .related-controls #featuredDots > *::after{
    content:none!important;
    display:none!important;
}

body.tish-paper .related-controls >
:is([data-showcase-prev],[data-showcase-next]){
    position:relative!important;

    width:36px!important;
    height:36px!important;
    min-width:36px!important;
    min-height:36px!important;

    flex:0 0 36px!important;

    margin:0!important;
    padding:0!important;

    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;

    background:transparent
      url('/assets/tish-paper/paper/nav-active.webp')
      center/100% 100% no-repeat!important;

    color:#fff0d9!important;

    transition:scale .18s ease!important;
}

body.tish-paper .related-controls >
:is([data-showcase-prev],[data-showcase-next]):active{
    scale:.88;
}

body.tish-paper .related-controls [hidden]{
    display:none!important;
}

body.tish-paper .related-controls button:focus-visible{
    outline:2px dashed #a3160d!important;
    outline-offset:4px!important;
}

@media(prefers-reduced-motion:reduce){
    body.tish-paper .related-controls *{
        transition:none!important;
    }
}
</style>

<!-- TISH-SMART-MEAL-V5050 -->
<link rel="stylesheet" href="{{ asset('assets/css/customer-menu/tish-smart-meal-v5050.css') }}?v=5057">
</head>
<body class="crisp-customer-menu tish-paper tish-product-page">
<div class="app crisp-menu-app">
@include('customer-menu.partials.topbar', ['backUrl' => route('customer-menu.products', $location->code)])

<main class="menu-area">
 <div class="shell">
  <div class="tish-detail-sheet">
  <div class="detail-media" id="detailMedia">
   @if(!empty($product['image']))
    <img src="{{ $product['cutout_image'] ?: $product['image'] }}" data-fallback="{{ $product['cutout_image'] ? $product['image'] : '' }}" alt="{{ $product['name'] }}" onerror="if(this.dataset.fallback){const original=this.dataset.fallback;this.dataset.fallback='';this.src=original;}else{this.remove();this.parentElement.insertAdjacentHTML('afterbegin', '<div class=&quot;product-placeholder&quot;>{{ mb_substr($product['name'], 0, 1) }}</div>');}">
   @else
    <div class="product-placeholder">{{ mb_substr($product['name'], 0, 1) }}</div>
   @endif
   @include('customer-menu.partials.product-gallery')
@include('customer-menu.partials.beef-product-rail')
   <button class="fav" type="button" id="detailFav" aria-label="أضف للمفضلة"><i class="fa-regular fa-heart"></i></button>
  </div>

  <div class="detail-body">
    <div id="tishBuilderSelected" role="status"
         aria-live="polite" hidden></div>

   @if(!$product['available'])<div class="sold-out">غير متوفر حالياً</div>@endif
   <h1>{{ $product['name'] }}</h1>
   {{-- TISH-DESCRIPTION-EN-MENU-V2 --}}
   <?php
       $tishDescIsEnglish = \App\Support\CustomerMenuLanguage::isEnglish();
       $tishDescValue = trim((string) ($product['description'] ?? ''));

       if ($tishDescIsEnglish) {
           $tishDescId = $product['product_id'] ?? request()->route('product');
           if (is_object($tishDescId)) {
               $tishDescId = $tishDescId->id ?? null;
           }

           $tishDescId = filter_var(
               $tishDescId, FILTER_VALIDATE_INT
           );

           $tishDescValue = $tishDescId
               ? trim((string) (\App\Models\Product::query()
                   ->whereKey($tishDescId)
                   ->value('description_en') ?? ''))
               : '';
       }
   ?>
   @if($tishDescValue !== '')
       <div class="detail-description">{{ $tishDescValue }}</div>
   @endif

   {{-- TISH-INGREDIENTS-SIMPLE-V2 --}}
   <?php
     $tishIngredientId = $product['product_id']
         ?? request()->route('product');

     if (is_object($tishIngredientId)) {
         $tishIngredientId = $tishIngredientId->id ?? null;
     }

     $tishIngredientId = filter_var(
         $tishIngredientId, FILTER_VALIDATE_INT
     );

     $tishIngredientEnglish =
         \App\Support\CustomerMenuLanguage::isEnglish();

     $tishIngredientColumn = $tishIngredientEnglish
         ? 'ingredients_en'
         : 'ingredients_ar';

     $tishIngredientText = '';

     if ($tishIngredientId) {
         $tishIngredientText = trim((string) (
             \App\Models\Product::query()
                 ->whereKey($tishIngredientId)
                 ->value($tishIngredientColumn) ?? ''
         ));
     }
   ?>

   @if($tishIngredientText !== '')
     <div class="tish-ingredients-simple" style="
         margin:8px 0 12px;
         padding:0;
         background:transparent;
         border:0;
         box-shadow:none;
         font-size:12px;
         line-height:1.8;
         color:#594433;
         overflow-wrap:anywhere;
     ">
       <strong style="color:#a3261d;font-weight:800;">
         {{ $tishIngredientEnglish ? 'Ingredients:' : 'المكونات:' }}
       </strong>
       
       {{-- TISH-INGREDIENT-CHIPS-V1 --}}
       <span class="tish-ingredient-tags">
         @foreach(explode(',', str_replace('،', ',', $tishIngredientText)) as $ingredient)
           @if(trim($ingredient) !== '')
             <span class="tish-ingredient-tag">{{ trim($ingredient) }}</span>
           @endif
         @endforeach
       </span>

     </div>
   @endif


   <div id="pickerContainer"></div>

   @if($addOnGroups->isNotEmpty())
  <section class="tish-complete-meal" aria-labelledby="tishCompleteTitle">
   <div class="tish-addons-heading">
    <span class="tish-addons-eyebrow"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'MAKE IT A MEAL' : 'كمّل وجبتك' }}</span>
    <h2 id="tishCompleteTitle">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Complete your order' : 'خلّي وجبتك كاملة!' }}</h2>
    <p>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Choose appetizers or drinks.' : 'اختار المقبلات والمشروبات حسب ذوقك.' }}</p>
   </div>
   <?php foreach ($addOnGroups as $addOnGroup): ?>
    <?php
     $addOnLabels = [
      'fries' => ['ar' => 'المقبلات', 'en' => 'Appetizers', 'icon' => 'fa-box-open'],
      'drinks' => ['ar' => 'المشروبات', 'en' => 'Drinks', 'icon' => 'fa-glass-water'],
      'sauces' => ['ar' => 'صوصات وتغميسات', 'en' => 'Sauces & dips', 'icon' => 'fa-bottle-droplet'],
     ];
     $addOnGroupLabel = $addOnLabels[$addOnGroup['type']];
     $addOnTitle = \App\Support\CustomerMenuLanguage::isEnglish() ? $addOnGroupLabel['en'] : $addOnGroupLabel['ar'];
    ?>
    <div class="tish-addon-group" data-addon-group="{{ $addOnGroup['type'] }}">
     <div class="tish-addon-group-title">
      <div class="tish-addon-category-label">
       <span class="tish-addon-category-icon"><i class="fa-solid {{ $addOnGroupLabel['icon'] }}" aria-hidden="true"></i></span>
       <h3>{{ $addOnTitle }}</h3>
      </div>
      
     </div>
     <div class="tish-addons-grid" id="tish-addon-{{ $addOnGroup['type'] }}">
      <?php foreach ($addOnGroup['items'] as $addOnIndex => $addOn): ?>
       <article class="tish-addon-card" >
        <a class="tish-addon-photo" href="{{ route('customer-menu.product.show', [$location->code, $addOn['product_id']]) }}" aria-label="{{ $addOn['name'] }}">
         @if(!empty($addOn['image']))
          <img src="{{ $addOn['cutout_image'] ?: $addOn['image'] }}" data-fallback="{{ $addOn['cutout_image'] ? $addOn['image'] : '' }}" alt="{{ $addOn['name'] }}" loading="lazy" onerror="if(this.dataset.fallback){const f=this.dataset.fallback;this.dataset.fallback='';this.src=f;}else{this.style.display='none';}">
         @else
          <span class="tish-addon-placeholder"><i class="fa-solid fa-utensils" aria-hidden="true"></i></span>
         @endif
        </a>
        <div class="tish-addon-info">
         <span class="tish-addon-type">{{ $addOn['category'] }}</span>
         <strong>{{ $addOn['name'] }}</strong>
         <div class="tish-addon-actions">
          <span class="tish-addon-price">{{ rtrim(rtrim(number_format($addOn['price'], 2, '.', ''), '0'), '.') }} {{ $menuCurrencySymbol }}</span>
          @if($addOn['requires_choices'])
           <a class="tish-addon-pick" href="{{ route('customer-menu.product.show', [$location->code, $addOn['product_id']]) }}" aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Choose options for' : 'اختيار تفاصيل' }} {{ $addOn['name'] }}">
            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
           </a>
          @else
           <button class="tish-addon-add" type="button" data-addon-id="{{ $addOn['product_id'] }}" aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Add' : 'أضف' }} {{ $addOn['name'] }}">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
           </button>
          @endif
         </div>
        </div>
       </article>
      <?php endforeach; ?>
     </div>
    </div>
   <?php endforeach; ?>
   <p class="tish-addons-feedback" id="tishAddonsFeedback" role="status" aria-live="polite"></p>
  </section>
  @endif
    <div id="tishMealSummary"
        role="status"
        aria-live="polite" hidden></div>

    <div class="detail-meta">
    <div class="detail-price" id="detailPrice">{{ number_format($product['price'], 2) }} {{ $menuCurrencySymbol }}</div>
    <div class="qty">
     <button type="button" id="detailMinus" aria-label="{{ __('تقليل الكمية') }}">−</button>
     <strong id="detailQty">1</strong>
     <button type="button" id="detailPlus" aria-label="{{ __('زيادة الكمية') }}">+</button>
    </div>
   </div>

   <div class="picker-error" id="pickerError" hidden></div>

   <button class="add-detail" id="detailAdd" type="button" {{ $product['available'] ? '' : 'disabled' }}>
    <i class="fa-solid fa-bag-shopping"></i> {{ $product['available'] ? 'إضافة للسلة' : 'غير متوفر حالياً' }}
   </button>
   <button class="detail-cart-link" id="detailOpenCart" type="button">
    <i class="fa-solid fa-basket-shopping"></i> عرض السلة <span id="detailCartCount">0</span>
   </button>
   
  </div>

  </div>

  @if($relatedItems->isNotEmpty())
   <section id="relatedShowcase" class="related-showcase" aria-labelledby="relatedTitle"
            aria-roledescription="carousel" data-autoplay-ms="3000" data-slide-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Show product' : 'عرض الصنف' }}">
    <div class="section-title">
     <h2 id="relatedTitle">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'You may also like' : 'قد يعجبك أيضًا' }}</h2>
     <button type="button" data-showcase-pause hidden aria-pressed="false"
             aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Pause automatic rotation' : 'إيقاف التبديل التلقائي' }}">
      <i class="fa-solid fa-pause" aria-hidden="true"></i>
     </button>
    </div>
    

{{-- TISH-RELATED-CAROUSEL-V122 --}}

<div class="related-row" id="featuredGrid">
    <div id="tishRelatedCards"></div>
</div>

<div class="related-controls">
    <button type="button" data-showcase-prev hidden
        aria-label="Previous product">
        <i class="fa-solid fa-chevron-right"></i>
    </button>

    <div id="featuredDots" hidden></div>

    <button type="button" data-showcase-next hidden
        aria-label="Next product">
        <i class="fa-solid fa-chevron-left"></i>
    </button>
</div>

</section>

  @endif
 </div>
</main>
</div>

@include('customer-menu.partials.bottom-nav', ['activeNav' => 'menu', 'showStickyCart' => false])
@include('customer-menu.partials.pwa-install')
@include('customer-menu.partials.cart-engine')

<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=20261129b"></script>

<script src="{{ asset('assets/js/customer-menu/tish-menu-cinematic.js') }}?v=2"></script>
@if($relatedItems->isNotEmpty())

@endif

<script>
const CM = window.CustomerMenu;
const menuT = text => window.CustomerMenuI18n.t(text);
const menuF = (key, values) => window.CustomerMenuI18n.format(key, values);
const PRODUCT_ID = @json($product['product_id']);
const PRODUCT = CM.product(PRODUCT_ID);

const TISH_BUILDER_LAYERS = {{ \Illuminate\Support\Js::from(
    \App\Http\Controllers\Admin\TishProductAddonController::visualLayers(
        (int)$product['product_id']
    )
) }};

function builderMoney(value){

    return CM.money(value)
        .replace(/(\d)\.00(?=\D|$)/g,'$1')
        .replace(/(\d\.\d)0(?=\D|$)/g,'$1');
}

let builderSignature=null;

function renderBuilderPreview(){

    const selected=modifierGroups.flatMap(group=>
        (group.modifiers||[])
            .filter(m=>selectedModifiers[m.id]>0)
            .map(m=>({
                id:m.id,
                name:m.name,
                qty:selectedModifiers[m.id]
            }))
    );

    const signature=JSON.stringify([
        selectedVariantId,selected
    ]);

    if(signature===builderSignature)return;

    builderSignature=signature;

    const labels=document.getElementById(
        'tishBuilderSelected'
    );

    labels.dataset.tishStickerSource='modifier';
    labels.replaceChildren();
    labels.hidden=!selected.length;

    selected.forEach(item=>{

        const chip=document.createElement('span');

        chip.textContent=item.name
            +(item.qty>1?' × '+item.qty:'');

        labels.append(chip);
    });

}

document.querySelectorAll('[data-addon-expand]').forEach(button => {
    button.addEventListener('click', () => {
        const group = button.closest('[data-addon-group]');
        if (!group) return;
        const expanded = button.getAttribute('aria-expanded') === 'true';
        group.querySelectorAll('[data-addon-extra]').forEach(card => { card.hidden = expanded; });
        button.setAttribute('aria-expanded', String(!expanded));
        const text = button.querySelector('span');
        if (text) text.textContent = expanded
            ? @json(\App\Support\CustomerMenuLanguage::isEnglish() ? 'Discover more' : 'اكتشف المزيد')
            : @json(\App\Support\CustomerMenuLanguage::isEnglish() ? 'Show less' : 'عرض أقل');
    });
});

const mealSelection=new Map();

const mealEnglish=document.documentElement.lang
    .toLowerCase().startsWith('en');

const mealText=(ar,en)=>mealEnglish?en:ar;

function mealSideAllowed(item){

    return !!(
        item
        && item.available
        && !item.requiresChoices
        && !item.isVariantProduct
        && !CM.mealUnavailable(item)
    );
}


window.TishBeefSideDraftV515 = {
    read: () => mealEntries().map(row => ({
        id: String(row.id),
        count: Number(row.count)
    }))
};

function mealEntries(){

    return Array.from(mealSelection.entries())
        .map(([id,count])=>({
            id,
            count,
            item:CM.product(id)
        }));
}

function mealSideTotal(){

    return mealEntries().reduce(
        (sum,row)=>sum+Number(row.item?.price||0)*row.count,
        0
    );
}

function renderMeal(){

    const section=document.querySelector('.tish-complete-meal');

    if(!section)return;

    const entries=mealEntries();

    for(const button of section.querySelectorAll(
        'button[data-addon-id]'
    )){

        const id=String(button.dataset.addonId);

        const count=mealSelection.get(id)||0;

        const card=button.closest('.tish-addon-card');

        if(!card)continue;

        let minus=card.querySelector('[data-meal-minus]');
        let label=card.querySelector('.tish-meal-count');

        if(!minus){

            minus=document.createElement('button');

            minus.type='button';
            minus.className='tish-meal-minus';
            minus.dataset.mealMinus=id;
            minus.textContent='−';

            minus.setAttribute(
                'aria-label',
                mealText('تقليل كمية الإضافة','Remove one side')
            );

            label=document.createElement('span');

            label.className='tish-meal-count';

            button.before(minus,label);
        }

        minus.hidden=count===0;
        label.hidden=count===0;
        label.textContent=String(count);

        button.disabled=
            !mealSideAllowed(CM.product(id))
            ||count>=5;

        button.setAttribute(
            'aria-label',
            mealText('زيادة كمية الإضافة','Add one side')
        );

        card.classList.toggle(
            'tish-meal-selected',count>0
        );
    }

    const summary=document.getElementById('tishMealSummary');

    if(summary){

        summary.replaceChildren();

        summary.hidden=entries.length===0;

        for(const row of entries){

            const chip=document.createElement('span');

            chip.textContent=
                (row.item?.name||row.id)
                +' × '+(row.count*qty);

            summary.append(chip);
        }
    }

    // Compose only existing approved cutout assets.
    // Never cut or regenerate the main product.

    const media=document.getElementById('detailMedia');

    if(media){

        const base=media.querySelector(':scope > img');

        let scene=document.getElementById('tishMealScene');

        if(!scene){

            scene=document.createElement('div');

            scene.id='tishMealScene';
            scene.setAttribute('aria-hidden','true');

            media.append(scene);
        }

        const variant=variants.find(
            v=>String(v.id)===String(selectedVariantId)
        );

        const cutout=PRODUCT.isVariantProduct
            ?variant?.cutout_image
            :PRODUCT.cutoutImage;

        const sameImage=(a,b)=>{

            if(!a||!b)return false;

            try{

                return new URL(a,location.href).href
                    ===new URL(b,location.href).href;

            }catch(_){

                return false;
            }
        };

        const canCompose=!!(
            base
            &&cutout
            &&sameImage(base.src,cutout)
            &&getComputedStyle(base).display!=='none'
            &&getComputedStyle(base).visibility!=='hidden'
        );

        const type=row=>
            section.querySelector(
                'button[data-addon-id="'+row.id+'"]'
            )?.closest('[data-addon-group]')
                ?.dataset.addonGroup||'';

        const order={fries:0,drinks:1,sauces:2};

        const visual=canCompose
            ?entries.filter(row=>
                row.item?.cutoutImage
                &&mealSideAllowed(row.item)
            ).sort((a,b)=>
                (order[type(a)]??3)-(order[type(b)]??3)
            ).slice(0,3)
            :[];

        if(base)base.classList.add('tish-meal-main');

        media.classList.toggle(
            'tish-meal-composed',visual.length>0
        );

        scene.hidden=!visual.length;

        const wanted=new Set(
            visual.map(row=>row.id)
        );

        for(const el of Array.from(scene.children)){

            if(!wanted.has(el.dataset.productId))el.remove();
        }

        visual.forEach((row,index)=>{

            let el=Array.from(scene.children)
                .find(node=>node.dataset.productId===row.id);

            if(!el){

                el=document.createElement('div');

                el.className='tish-meal-object';
                el.dataset.productId=row.id;

                const img=document.createElement('img');

                img.alt='';
                img.src=row.item.cutoutImage;

                img.addEventListener('error',()=>{

                    el.remove();

                    if(!scene.children.length){

                        media.classList.remove(
                            'tish-meal-composed'
                        );

                        scene.hidden=true;
                    }

                },{once:true});

                el.append(img);
                scene.append(el);
            }

            el.dataset.slot=String(index);
            el.dataset.type=type(row);
        });
    }

    document.getElementById('detailPrice').textContent=
        builderMoney((currentPrice()+mealSideTotal())*qty);
}

document.querySelector('.tish-complete-meal')
    ?.addEventListener('click',event=>{

    const minus=event.target.closest('[data-meal-minus]');
    const plus=event.target.closest('button[data-addon-id]');

    if(!minus&&!plus)return;

    const id=String(
        minus?.dataset.mealMinus||plus.dataset.addonId
    );

    if(!/^\d+$/.test(id))return;

    const item=CM.product(id);
    const old=mealSelection.get(id)||0;

    if(!minus&&!mealSideAllowed(item)){

        if(item&&CM.mealUnavailable(item))CM.mealToast(item);
        return;
    }

    const next=Math.max(
        0,Math.min(5,old+(minus?-1:1))
    );

    if(next===0){

        mealSelection.delete(id);

    }else{

        mealSelection.set(id,next);
    }

    renderMeal();

    pulseProductControl(minus||plus);
});

document.addEventListener(
    'tish:availability-changed',
    ()=>renderMeal()
);

document.addEventListener(
    'tish:product-image-changed',
    ()=>renderMeal()
);


let qty = 1;

// ---- selection state ----
let selectedVariantId = null;
const selectedModifiers = {}; // modifier_id -> quantity

const variants = PRODUCT.variants || [];
let modifierGroups = PRODUCT.modifierGroups || [];

if (PRODUCT.isVariantProduct && variants.length) {
    const def = variants.find(v => v.is_default) || variants[0];
    selectedVariantId = def.id;
}

function resetModifierChoices() {
    const variant = variants.find(v => String(v.id) === String(selectedVariantId));
    modifierGroups = variant?.modifier_groups ?? PRODUCT.modifierGroups ?? [];
    Object.keys(selectedModifiers).forEach(id => delete selectedModifiers[id]);
    modifierGroups.forEach(group => {
        (group.modifiers || []).forEach(m => { if (m.is_default) selectedModifiers[m.id] = 1; });
    });
}
resetModifierChoices();

// TISH-MODIFIER-STOCK-V11.2

const tishModifierStockV112 = new Map();

let tishModifierStockLoadedV112 = false;
let tishModifierStockBusyV112 = false;

function tishApplyModifierStockV112() {

    if (!tishModifierStockLoadedV112) return;

    const picker =
        document.getElementById('pickerContainer');

    if (!picker) return;

    picker.querySelectorAll(
        '.option-row[data-modifier]'
    ).forEach(row => {

        const id = Number(row.dataset.modifier);

        if (!Number.isInteger(id) || id<=0) return;

        const available =
            tishModifierStockV112.get(id) === true;

        row.classList.toggle(
            'tish-stock-unavailable-v112',
            !available
        );

        if (!available) {
            row.setAttribute('aria-disabled','true');
        } else {
            row.removeAttribute('aria-disabled');
        }

        let label = row.querySelector(
            '.tish-stock-label-v112'
        );

        if (!available && !label) {

            label = document.createElement('span');

            label.className =
                'tish-stock-label-v112';

            label.textContent =
                'غير متوفر حالياً';

            row.appendChild(label);
        }

        if (available && label) {

            label.remove();
        }
    });
}

async function tishRefreshModifierStockV112() {

    if (tishModifierStockBusyV112) return;

    tishModifierStockBusyV112 = true;

    try {

        const url = new URL(location.href);

        const match = url.pathname.match(
            /^(.*\/menu\/[^/]+)\/product\/[^/]+\/?$/
        );

        if (!match) return;

        url.pathname =
            match[1]+'/product-availability';

        url.search = '';
        url.hash = '';

        const response = await fetch(url,{

            credentials:'same-origin',

            cache:'no-store',

            headers:{
                'Accept':'application/json'
            }
        });

        if (!response.ok) return;

        const result = await response.json();

        if (
            !Array.isArray(
                result.modifier_availability
            )
        ) return;

        tishModifierStockV112.clear();

        result.modifier_availability.forEach(row => {

            tishModifierStockV112.set(
                Number(row.modifier_id),
                row.available === true
            );
        });

        tishModifierStockLoadedV112 = true;

        tishApplyModifierStockV112();

    } catch (_) {

        // Keep the normal ordering flow.
        // The server remains authoritative.

    } finally {

        tishModifierStockBusyV112 = false;
    }
}

function tishUnavailableSelectedV112() {

    if (!tishModifierStockLoadedV112) return [];

    return Object.entries(selectedModifiers)
        .filter(([id,count]) =>

            Number(count)>0 &&
            tishModifierStockV112.get(
                Number(id)
            )!==true
        )
        .map(([id])=>Number(id));
}

// Preserve the original visual builder, image
// rendering and existing selection handlers.

function tishBindModifierStockV112() {

    const picker =
        document.getElementById('pickerContainer');

    if (picker) {

        picker.addEventListener('click',event=>{

            if (!tishModifierStockLoadedV112) return;

            const row = event.target.closest(
                '.option-row[data-modifier]'
            );

            if (!row) return;

            const id = Number(
                row.dataset.modifier
            );

            if (
                tishModifierStockV112.get(id)===true
            ) return;

            // An already selected option must remain
            // removable through the original UI.

            if (Number(selectedModifiers[id]||0)>0) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

        },true);

        const observer = new MutationObserver(
            ()=>tishApplyModifierStockV112()
        );

        observer.observe(picker,{
            childList:true,
            subtree:true
        });
    }

    const add = document.getElementById('detailAdd');

    if (add) {

        add.addEventListener('click',event=>{

            if (
                tishUnavailableSelectedV112()
                    .length===0
            ) return;

            event.preventDefault();
            event.stopImmediatePropagation();

            alert(
                'إحدى الإضافات المختارة غير متوفرة حالياً. يرجى إزالتها قبل إضافة الوجبة.'
            );

        },true);
    }

    void tishRefreshModifierStockV112();

    document.addEventListener(
        'tish:availability-changed',
        ()=>void tishRefreshModifierStockV112()
    );

    window.setInterval(()=>{

        if (!document.hidden) {

            void tishRefreshModifierStockV112();
        }

    },30000);
}

if (document.readyState==='loading') {

    document.addEventListener(
        'DOMContentLoaded',
        tishBindModifierStockV112,
        {once:true}
    );

} else {

    tishBindModifierStockV112();
}



function updateMedia() {
    if (!PRODUCT.isVariantProduct) return;
    const v = variants.find(v => String(v.id) === String(selectedVariantId));
    if (window.TishProductGallery) { window.TishProductGallery.setVariant(v); return; }
    if (!v || !v.image) return;
    const picture = v.cutout_image || v.image;
    const media = document.getElementById('detailMedia');
    let img = media.querySelector('img');
    if (!img) {
        img = document.createElement('img');
        media.querySelector('.product-placeholder')?.remove();
        media.prepend(img);
    }
    if (img.getAttribute('src') === picture) return;
    img.dataset.fallback = v.cutout_image ? v.image : '';
    img.onerror = function () {
        if (this.dataset.fallback) {
            const original = this.dataset.fallback;
            this.dataset.fallback = '';
            this.src = original;
        } else {
            this.style.display = 'none';
        }
    };
    img.style.display = '';
    img.src = picture;
    img.alt = PRODUCT.name;
    document.dispatchEvent(new CustomEvent('tish:product-image-changed', { detail: { image: img } }));
}

function currentPrice() {
    let base = Number(PRODUCT.price);
    if (PRODUCT.isVariantProduct) {
        const v = variants.find(v => String(v.id) === String(selectedVariantId));
        if (v) base = Number(v.price);
    }
    modifierGroups.forEach(group => {
        (group.modifiers || []).forEach(m => {
            if (selectedModifiers[m.id]) base += Number(m.price_delta) * selectedModifiers[m.id];
        });
    });
    return base;
}

function updatePriceDisplay() {
    document.getElementById('detailPrice').textContent = builderMoney(currentPrice()*qty);
    updateMedia();
    renderBuilderPreview();
    renderMeal();
}


// TISH-PAPER-MODIFIERS-V4991

function tishDecorateFriesV4991(){

    const picker=document.getElementById('pickerContainer');

    if(!picker)return;

    const fries=CM.product(200);

    if(!fries)return;

    const raw=fries.image;

    if(typeof raw!=='string'||!raw)return;

    let url;

    try{
        url=new URL(raw,location.href);
        if(url.origin!==location.origin)return;
    }catch(e){
        return;
    }

    const names=new Set([
        'فرايز',
        'فرايس',
        'بطاطا',
        'بطاطس',
        'fries',
        'french fries'
    ]);

    picker.querySelectorAll(
        '.option-row[data-modifier]'
    ).forEach(row=>{

        const copy=row.querySelector('.opt-copy');

        const name=(copy?.textContent||'')
            .trim()
            .toLowerCase();

        if(!names.has(name))return;

        if(row.querySelector('.tish-modifier-art'))return;

        const img=document.createElement('img');

        img.className='tish-modifier-art';
        img.alt='';
        img.loading='lazy';
        img.decoding='async';
        img.width=88;
        img.height=88;

        img.addEventListener('error',()=>{

            img.remove();
            row.classList.remove('tish-photo-modifier');

        },{once:true});

        img.src=url.href;

        row.classList.add('tish-photo-modifier');
        row.appendChild(img);
    });
}


function renderPicker() {
    let html = '';

    if (PRODUCT.isVariantProduct && variants.length) {
        html += `<div class="picker-group">
          <div class="picker-group-head"><h4>الحجم / النوع</h4><span class="picker-required">مطلوب</span></div>
          ${variants.map(v => `
            <div class="option-row ${String(v.id) === String(selectedVariantId) ? 'selected' : ''}" data-variant="${v.id}">
              <span class="mark round"></span>
              <span class="opt-copy">${CM.esc(v.name)}</span>
              <span class="opt-price">${CM.money(v.price)}</span>
            </div>`).join('')}
        </div>`;
    }
    modifierGroups.forEach(group => {
        const isSingle = group.selection_type === 'single' || group.max === 1;
        const hint = group.required
            ? (group.max && group.max > 1 ? menuF('اختر من {min} إلى {max}', {min:group.min, max:group.max}) : 'اختيار مطلوب')
            : (group.max ? menuF('اختر حتى {max}', {max:group.max}) : 'اختياري');

        html += `<div class="picker-group" data-group="${group.id}" data-min="${group.min}" data-max="${group.max ?? ''}" data-required="${group.required ? 1 : 0}">
          <div class="picker-group-head">
            <h4>${CM.esc(group.name)}</h4>
            ${group.required ? `<span class="picker-required">${hint}</span>` : `<small>${hint}</small>`}
          </div>
          ${(group.modifiers || []).map(m => {
              const checked = !!selectedModifiers[m.id];
              const qtyNow = selectedModifiers[m.id] || 1;
              return `
              <div class="option-row ${checked ? 'selected' : ''}" tabindex="0" data-modifier="${m.id}" data-group="${group.id}" data-single="${isSingle ? 1 : 0}">
                <span class="mark ${isSingle ? 'round' : 'square'}"></span>
                <span class="opt-copy">${CM.esc(m.name)}</span>
                ${m.allow_quantity && checked ? `
                  <span class="modifier-qty">
                    <button type="button" data-qty-minus="${m.id}">−</button>
                    <span>${qtyNow}</span>
                    <button type="button" data-qty-plus="${m.id}" data-max="${m.max_quantity}">+</button>
                  </span>` : ''}
                <span class="opt-price ${Number(m.price_delta) ? 'has-cost' : ''}">${Number(m.price_delta) ? (Number(m.price_delta)>0?'+':'') + builderMoney(m.price_delta) : ''}</span>
              </div>`;
          }).join('')}
        </div>`;
    });

    document.getElementById('pickerContainer').innerHTML = html;
    tishDecorateFriesV4991();
    updatePriceDisplay();
}

function validateSelection() {
    if (PRODUCT.isVariantProduct && variants.length && !selectedVariantId) {
        return menuT('اختر الحجم/النوع أولاً.');
    }
    for (const group of modifierGroups) {
        const count = (group.modifiers || []).filter(m => selectedModifiers[m.id]).length;
        const min = group.required ? Math.max(1, group.min) : group.min;
        if (count < min) return menuF('مجموعة "{name}" تتطلب اختيار {min} على الأقل.', {name:group.name, min});
        if (group.max && count > group.max) return menuF('مجموعة "{name}" تسمح بحد أقصى {max}.', {name:group.name, max:group.max});
    }
    return null;
}

document.getElementById('pickerContainer').addEventListener('click', e => {
    const variantRow = e.target.closest('[data-variant]');
    if (variantRow) {
        selectedVariantId = variantRow.dataset.variant;
        resetModifierChoices();
        renderPicker();
        return;
    }

    const qtyMinus = e.target.closest('[data-qty-minus]');
    if (qtyMinus) {
        const id = qtyMinus.dataset.qtyMinus;
        selectedModifiers[id] = Math.max(1, (selectedModifiers[id] || 1) - 1);
        renderPicker();
        return;
    }

    const qtyPlus = e.target.closest('[data-qty-plus]');
    if (qtyPlus) {
        const id = qtyPlus.dataset.qtyPlus;
        const max = Number(qtyPlus.dataset.max || 20);
        selectedModifiers[id] = Math.min(max, (selectedModifiers[id] || 1) + 1);
        renderPicker();
        return;
    }

    const modRow = e.target.closest('[data-modifier]');
    if (modRow) {
        const id = modRow.dataset.modifier;
        const groupId = modRow.dataset.group;
        const isSingle = modRow.dataset.single === '1';

        if (selectedModifiers[id]) {
            delete selectedModifiers[id];
        } else {
            if (isSingle) {
                modifierGroups.find(g => String(g.id) === String(groupId))
                    ?.modifiers.forEach(m => delete selectedModifiers[m.id]);
            }
            selectedModifiers[id] = 1;
        }
        renderPicker();
    }
});

document.getElementById('pickerContainer')
    .addEventListener('keydown',event=>{

        const row=event.target.closest('[data-modifier]');

        if(!row||event.target!==row)return;

        if(!['Enter',' '].includes(event.key))return;

        event.preventDefault();

        const id=row.dataset.modifier;

        row.click();

        document.querySelectorAll(
            '#pickerContainer [data-modifier]'
        ).forEach(el=>{
            if(el.dataset.modifier===id)
                el.focus({preventScroll:true});
        });
    });

renderPicker();

document.getElementById('detailPlus').onclick = () => {
    qty=Math.min(50,qty+1);
    document.getElementById('detailQty').textContent=qty;
    updatePriceDisplay();
};
document.getElementById('detailMinus').onclick = () => {
    qty=Math.max(1,qty-1);
    document.getElementById('detailQty').textContent=qty;
    updatePriceDisplay();
};

document.getElementById('detailAdd').onclick = () => {
    if (CM.mealUnavailable(CM.product(PRODUCT_ID))) { CM.mealToast(CM.product(PRODUCT_ID)); return; }
    const error = validateSelection();
    const errorBox = document.getElementById('pickerError');
    if (error) { errorBox.textContent = error; errorBox.hidden = false; return; }
    errorBox.hidden = true;

    const modifiers = Object.entries(selectedModifiers).map(([modifier_id, quantity]) => ({ modifier_id: Number(modifier_id), quantity }));
    const sides=mealEntries();

    const unavailable=sides.some(row=>
        !mealSideAllowed(row.item)
        ||row.count*qty>50
    );

    if(unavailable){

        errorBox.textContent=mealText(
            'راجع توفر الإضافات والكميات المحددة.',
            'Check side availability and quantities.'
        );

        errorBox.hidden=false;
        return;
    }

    const ok=sides.length
        ?CM.addMealToCart([
            {
                id:PRODUCT_ID,
                quantity:qty,
                options:{
                    variantId:selectedVariantId,
                    modifiers
                }
            },
            ...sides.map(row=>({
                id:row.id,
                quantity:row.count*qty,
                options:{}
            }))
        ])
        :CM.addToCart(
            PRODUCT_ID,qty,{
                variantId:selectedVariantId,
                modifiers
            }
        );

    if(!ok){

        errorBox.textContent=mealText(
            'تعذر إضافة الوجبة. راجع توفر الأصناف وكمية السلة.',
            'Unable to add the meal. Check availability and cart quantities.'
        );

        errorBox.hidden=false;
        return;
    }

    mealSelection.clear();

    renderMeal();
    if (!ok) return;

    const btn = document.getElementById('detailAdd');
    window.TishMenuCinematic?.flyToCart(document.querySelector('#detailMedia img'), btn);
    pulseProductControl(btn);
    btn.innerHTML = `<i class="fa-solid fa-check"></i> تمت الإضافة`;
    setTimeout(() => { btn.innerHTML = '<i class="fa-solid fa-bag-shopping"></i> إضافة المزيد للسلة'; }, 900);
};

document.getElementById('detailOpenCart').onclick = () => {
    window.location.href = @json(route('customer-menu.cart', $location->code));
};

function pulseProductControl(button) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !button.animate) return;
    button.paperPulse?.cancel();
    button.paperPulse = button.animate([
        {scale: '1'}, {scale: '1.12', offset: .25}, {scale: '.97', offset: .48},
        {scale: '1.07', offset: .68}, {scale: '1'}
    ], {duration: 360, easing: 'ease-out'});
}

const favBtn = document.getElementById('detailFav');
function paintFav() {
    const active = CM.isFavorite(PRODUCT_ID);
    favBtn.classList.toggle('active', active);
    favBtn.setAttribute('aria-pressed', String(active));
    favBtn.innerHTML = `<i class="fa-${active ? 'solid' : 'regular'} fa-heart"></i>`;
}
favBtn.addEventListener('click', () => {
    CM.toggleFavorite(PRODUCT_ID);
    paintFav();
    pulseProductControl(favBtn);
});
paintFav();
</script>

<script>
// TISH-MENU-BACK-V2
(function () {

    const back = document.querySelector('.cm-unified-header-back');
    if (!back) return;

    const current = new URL(location.href);
    const base = current.pathname.split('/product/')[0];

    const from = current.searchParams.get('menu_from');

    let target = base + '/products';
    let previous = null;

    try {
        previous = new URL(document.referrer);
    } catch (_) {}

    if (from === 'home') {
        target = base;
    } else if (from === 'products') {
        target = base + '/products';
    } else if (
        previous &&
        previous.origin === location.origin &&
        previous.pathname === base
    ) {
        target = base;
    }

    const returnUrl = new URL(target, location.origin);
    returnUrl.searchParams.set('menu_return', '1');

    back.href = returnUrl.toString();

    back.addEventListener('click', function (event) {

        event.preventDefault();
        event.stopImmediatePropagation();

        if (
            previous &&
            previous.origin === location.origin &&
            previous.pathname === target &&
            history.length > 1
        ) {
            history.back();
        } else {
            location.assign(returnUrl.toString());
        }

    }, true);

})();
</script>


<script>
(function(){

    const root = document.getElementById('tishRelatedCards');
    if (!root) return;

    const cm = window.CustomerMenu;
    const card = window.TishProductCircleCard;

    const ids = @json($relatedItems->pluck('product_id')->values());

    const base = @json(route('customer-menu.product.show', [$location->code,'__ID__']));

    const url = id => base.replace(
        '__ID__',encodeURIComponent(id)
    );

    function render(){
        root.innerHTML = ids.map(id => cm.product(id))
            .filter(Boolean)
            .map(product =>
                '<div class="related-slide" data-showcase-slide>' +
                card.render(product,{productUrl:url}) +
                '</div>'
            ).join('');
    }

    root.addEventListener('click',function(e){

        const favorite = e.target.closest('[data-fav]');

        if(favorite){
            cm.toggleFavorite(favorite.dataset.fav);

            const liked = cm.isFavorite(favorite.dataset.fav);

            favorite.classList.toggle('active',liked);
            favorite.setAttribute('aria-pressed',String(liked));

            const icon = favorite.querySelector('i');
            if(icon) icon.className =
                (liked ? 'fa-solid' : 'fa-regular') + ' fa-heart';
            return;
        }

        const add = e.target.closest('[data-add]');

        if(add){
            const product = cm.product(add.dataset.add);

            if(!product || !product.available) return;

            if(product.requiresChoices || product.isVariantProduct){
                window.location.href = url(product.id);
                return;
            }

            card.addFromButton(add,product,url(product.id));
        }
    });

    document.addEventListener(
        'tish:availability-changed',function(){
            root.querySelectorAll('.tish-circle-card').forEach(el=>{
                const product = cm.product(el.dataset.id);
                if(!product) return;
                const button = el.querySelector('[data-add]');
                if(button) button.disabled = !product.available;
            });
        }
    );

    render();

})();
</script>

@if($relatedItems->isNotEmpty())
<script src="{{ asset('assets/js/customer-menu/featured-carousel.js') }}?v=122"></script>
@endif
@include('customer-menu.partials.smart-product-builder')
@include('customer-menu.partials.live-meal-builder')




<!-- TISH-STICKY-PREVIEW-V498 START -->
<style id="tish-sticky-preview-v498">
html body.tish-paper .tish-sticky-product-preview{
    position:fixed;
    top:10px;
    left:50%;
    transform:translateX(-50%) translateY(-14px);
    z-index:9998;
    width:min(92vw,430px);
    display:flex;
    align-items:center;
    gap:10px;
    padding:8px 10px;
    border-radius:16px;
    background:rgba(245,235,216,.96);
    border:1px solid rgba(133,84,44,.18);
    box-shadow:0 10px 24px rgba(49,29,16,.14);
    backdrop-filter:blur(6px);
    opacity:0;
    pointer-events:none;
    transition:opacity .22s ease, transform .22s ease;
    direction:rtl;
}

html body.tish-paper .tish-sticky-product-preview.is-visible{
    opacity:1;
    transform:translateX(-50%) translateY(0);
}

html body.tish-paper .tish-sticky-product-preview__circle{
    width:62px;
    height:62px;
    min-width:62px;
    border-radius:50%;
    background:#b50f0f;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    box-shadow:inset 0 0 0 1px rgba(255,255,255,.06);
}

html body.tish-paper .tish-sticky-product-preview__circle img{
    width:88%;
    height:88%;
    object-fit:contain;
    object-position:center;
    display:block;
}

html body.tish-paper .tish-sticky-product-preview__meta{
    min-width:0;
    flex:1 1 auto;
    display:flex;
    flex-direction:column;
    gap:2px;
}

html body.tish-paper .tish-sticky-product-preview__name{
    font-size:15px;
    font-weight:900;
    line-height:1.25;
    color:#2d1c14;
    white-space:nowrap;
    overflow:hidden;
    text-overflow:ellipsis;
}

html body.tish-paper .tish-sticky-product-preview__sub{
    font-size:11px;
    font-weight:700;
    color:#8c5b40;
    line-height:1.2;
}

html body.tish-paper .tish-sticky-product-preview__price{
    flex:0 0 auto;
    min-width:58px;
    text-align:center;
    padding:7px 10px;
    border-radius:10px;
    background:#b31313;
    color:#fff8ec;
    font-size:14px;
    font-weight:900;
    line-height:1;
    box-shadow:0 5px 12px rgba(112,0,0,.18);
    white-space:nowrap;
}

@media (min-width: 901px){
    html body.tish-paper .tish-sticky-product-preview{
        top:14px;
        width:min(430px,40vw);
    }
}

@media (max-width: 420px){
    html body.tish-paper .tish-sticky-product-preview{
        gap:8px;
        padding:7px 8px;
        border-radius:14px;
    }

    html body.tish-paper .tish-sticky-product-preview__circle{
        width:54px;
        height:54px;
        min-width:54px;
    }

    html body.tish-paper .tish-sticky-product-preview__name{
        font-size:14px;
    }

    html body.tish-paper .tish-sticky-product-preview__price{
        min-width:50px;
        padding:6px 8px;
        font-size:13px;
    }
}

@media (prefers-reduced-motion: reduce){
    html body.tish-paper .tish-sticky-product-preview{
        transition:none;
    }
}
</style>

<script id="tish-sticky-preview-v498-script">
(function(){

    function init(){

        if(window.__tishStickyPreviewV4981)return;

        const media=document.getElementById('detailMedia');
        const price=document.getElementById('detailPrice');
        const title=document.querySelector(
            '.tish-detail-sheet .detail-body h1'
        );

        if(!media || !price || !title)return;

        window.__tishStickyPreviewV4981=true;

        const wrap=document.createElement('button');

        wrap.type='button';
        wrap.className='tish-sticky-product-preview';
        wrap.hidden=true;
        wrap.setAttribute('aria-label',title.textContent.trim());

        wrap.innerHTML=`
            <div class="tish-sticky-product-preview__circle">
                <img alt="">
            </div>
            <div class="tish-sticky-product-preview__meta">
                <div class="tish-sticky-product-preview__name"></div>
                <div class="tish-sticky-product-preview__sub">
                    شاهد وجبتك
                </div>
            </div>
            <div class="tish-sticky-product-preview__price"></div>
        `;

        const img=wrap.querySelector('img');
        const name=wrap.querySelector(
            '.tish-sticky-product-preview__name'
        );
        const total=wrap.querySelector(
            '.tish-sticky-product-preview__price'
        );

        name.textContent=title.textContent.trim();

        document.body.appendChild(wrap);

        let pending=false;

        function update(){

            pending=false;

            const original=media.querySelector(':scope > img');

            const src=original?.currentSrc || original?.src;

            if(src && img.src!==src){
                img.src=src;
            }

            const value=price.textContent.trim();

            if(total.textContent!==value){
                total.textContent=value;
            }

            const show=!!src &&
                media.getBoundingClientRect().bottom<80;

            wrap.hidden=!show;

            wrap.classList.toggle('is-visible',show);
        }

        function schedule(){

            if(pending)return;

            pending=true;
            requestAnimationFrame(update);
        }

        new MutationObserver(schedule).observe(price,{
            childList:true,
            subtree:true,
            characterData:true
        });

        new MutationObserver(schedule).observe(media,{
            childList:true,
            subtree:true,
            attributes:true,
            attributeFilter:['src','srcset']
        });

        document.addEventListener(
            'scroll',schedule,
            {passive:true,capture:true}
        );

        window.addEventListener('resize',schedule,{passive:true});

        wrap.addEventListener('click',()=>{

            media.scrollIntoView({
                block:'start',
                behavior:matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches?'auto':'smooth'
            });
        });

        schedule();

        console.info('TISH STICKY PREVIEW V49.8.1 ACTIVE');
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',init);
    }else{
        init();
    }

})();
</script>
<!-- TISH-STICKY-PREVIEW-V498 END -->

<script defer src="{{ asset('assets/js/customer-menu/tish-smart-meal-v5050.js') }}?v=5055"></script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body>

</html>


<style id="tish-sticky-performance-v4981">

html body.tish-paper .tish-sticky-product-preview[hidden] {
    display:none!important;
}

html body.tish-paper .tish-sticky-product-preview.is-visible {
    pointer-events:auto;
    cursor:pointer;
    text-align:start;
    font-family:inherit;
    box-sizing:border-box;
    top:calc(env(safe-area-inset-top,0px) + 7px);
    background:#f2e4cb;
    backdrop-filter:none;
}

html body.tish-paper .tish-sticky-product-preview__circle {
    width:52px;
    height:52px;
    min-width:52px;
}

</style>


<style id="tish-paper-modifiers-v4991">

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row.tish-photo-modifier{

    display:grid!important;

    grid-template-columns:
        minmax(0,1fr) clamp(58px,15vw,88px) 28px;

    grid-template-areas:
        "copy photo mark"
        "price photo mark";

    grid-template-rows:auto auto;

    align-items:center!important;
    gap:3px 10px!important;

    width:100%!important;
    min-height:94px!important;

    padding:12px 15px!important;

    position:relative!important;
    isolation:isolate;

    border:0!important;
    border-radius:0!important;
    background:transparent!important;

    box-shadow:none!important;
    box-sizing:border-box!important;

    overflow:visible!important;

    filter:drop-shadow(0 3px 2px #50301b24);

    transition:transform .16s ease;

    cursor:pointer;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row.tish-photo-modifier::before{

    content:"";
    position:absolute;
    inset:0;
    z-index:-1;

    pointer-events:none;

    background:
        linear-gradient(#fff4df55,#dec39b22),
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/100% 100% no-repeat,
        #f2dfbf;

    clip-path:polygon(
        0 4%,7% 1%,14% 3%,23% 0%,
        35% 2%,47% 0%,58% 3%,
        71% 1%,82% 3%,96% 0%,
        100% 5%,98% 30%,100% 55%,
        98% 80%,100% 96%,89% 100%,
        78% 97%,65% 100%,52% 98%,
        38% 100%,25% 97%,12% 100%,
        1% 96%,3% 75%,0% 50%,2% 24%
    );

    box-shadow:none!important;
}

/* Red hand-drawn selection frame. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row.tish-photo-modifier::after{

    content:"";

    position:absolute;
    inset:5px;

    border:1px solid #89624455;
    border-radius:8px 5px 9px 6px;

    pointer-events:none;

    transition:border-color .16s ease;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row.tish-photo-modifier.selected::after{

    border:2px solid #ad190e;

    box-shadow:
        inset 0 0 0 1px #ad190e20,
        1px -1px 0 #ad190e30;
}

/* Keep the real product image. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-modifier-art{

    grid-area:photo;

    position:static!important;
    inset:auto!important;

    display:block!important;

    width:100%!important;
    height:auto!important;
    aspect-ratio:1;

    max-width:88px!important;
    max-height:88px!important;

    object-fit:contain!important;

    margin:0!important;
    padding:0!important;

    transform:none!important;

    pointer-events:none;
}

/* Existing text and price, not hard-coded. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-photo-modifier .opt-copy{

    grid-area:copy;

    position:static!important;
    transform:none!important;

    font-size:15px!important;
    font-weight:900!important;
    line-height:1.45!important;

    color:#42291b!important;
    text-align:start!important;

    min-width:0;
    overflow-wrap:anywhere;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-photo-modifier .opt-price{

    grid-area:price;

    position:static!important;
    transform:none!important;

    color:#ad190e!important;
    font-size:13px!important;
    font-weight:900!important;

    text-align:start!important;
    white-space:nowrap;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-photo-modifier .mark{

    grid-area:mark;

    position:static!important;

    width:25px!important;
    height:25px!important;

    margin:0!important;

    justify-self:center;
    align-self:center;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-photo-modifier .modifier-qty{

    grid-column:1/-1;
    grid-row:3;

    position:static!important;
    justify-self:start;

    margin-top:5px;
}

/* Single modifier: use the available space. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-photo-modifier:nth-child(2):last-child{

    grid-column:1/-1;
    max-width:none!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .tish-photo-modifier:active{

    transform:scale(.985);
}

@media(max-width:600px){

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .option-row.tish-photo-modifier{

        grid-template-columns:minmax(0,1fr) 64px 25px;

        min-height:80px!important;

        padding:9px 11px!important;
        gap:2px 8px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .tish-photo-modifier .opt-copy{

        font-size:14px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .tish-photo-modifier .opt-price{

        font-size:12px!important;
    }
}

@media(prefers-reduced-motion:reduce){

    #pickerContainer .tish-photo-modifier,
    #pickerContainer .tish-photo-modifier::after{

        transition:none!important;
    }
}

</style>



<style id="tish-circular-modifiers-v4992">

/* TISH circular paper modifiers — V49.9.2 */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group[data-group]{

    display:grid!important;

    grid-template-columns:
        repeat(auto-fill,minmax(min(100%,140px),1fr));

    align-items:start!important;
    justify-items:start;

    gap:12px!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group[data-group]
.picker-group-head{

    grid-column:1/-1;
    width:100%;
}

/* Circular paper card */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier]{

    display:grid!important;

    grid-template-columns:minmax(0,1fr)!important;

    grid-template-areas:
        "mark"
        "photo"
        "copy"
        "price"
        "qty"!important;

    grid-template-rows:
        18px minmax(0,1fr) auto auto auto!important;

    grid-column:auto!important;

    justify-items:center!important;
    align-items:center!important;

    width:min(100%,152px)!important;
    max-width:152px!important;

    height:auto!important;
    min-height:0!important;
    aspect-ratio:1!important;

    padding:10px 15px 15px!important;
    margin:0!important;

    gap:2px!important;

    position:relative!important;
    isolation:isolate;

    background:transparent!important;
    border:0!important;
    border-radius:50%!important;

    box-shadow:none!important;
    box-sizing:border-box!important;
    overflow:visible!important;

    filter:drop-shadow(0 3px 2px #51321c22);

    transition:transform .16s ease;
}

/* Natural paper disc */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier]::before{

    content:"";
    position:absolute;
    inset:0;

    z-index:-1;
    pointer-events:none;

    border-radius:49% 51% 48% 52% /
                  51% 48% 52% 49%!important;

    clip-path:none!important;

    background:
        linear-gradient(#f5e7cd55,#c39c6022),
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/160% 160% no-repeat,
        #f1dfc0!important;

    box-shadow:none!important;
}

/* Fine paper outline */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier]::after{

    content:"";

    position:absolute;
    inset:5px;

    border:1px solid #a9876055!important;

    border-radius:49% 51% 48% 52% /
                  51% 48% 52% 49%!important;

    pointer-events:none;
}

/* Selected paper disc */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier].selected::after{

    border:2px solid #ad190e!important;

    box-shadow:
        1px 0 0 #ad190e30,
        inset 0 0 0 1px #ad190e20;
}

/* Round food thumbnail */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.tish-modifier-art{

    grid-area:photo!important;

    position:static!important;

    width:64px!important;
    height:64px!important;

    max-width:64px!important;
    max-height:64px!important;

    aspect-ratio:1!important;

    object-fit:cover!important;
    border-radius:50%!important;

    margin:0!important;
    padding:0!important;

    transform:none!important;

    pointer-events:none;
}

/* Name */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.opt-copy{

    grid-area:copy!important;
    position:static!important;
    transform:none!important;

    width:100%!important;

    font-size:14px!important;
    font-weight:900!important;
    line-height:1.3!important;

    color:#42291b!important;
    text-align:center!important;

    white-space:normal!important;
    overflow-wrap:anywhere;
}

/* Price */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.opt-price{

    grid-area:price!important;
    position:static!important;
    transform:none!important;

    color:#ad190e!important;

    font-size:12px!important;
    font-weight:900!important;

    text-align:center!important;
    white-space:nowrap;
}

/* Original selection indicator */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.mark{

    grid-area:mark!important;

    position:static!important;
    transform:none!important;

    width:18px!important;
    height:18px!important;

    border-radius:50%!important;
    margin:0!important;
}

/* Preserve quantity controls */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.modifier-qty{

    grid-area:qty!important;

    position:static!important;
    justify-self:center!important;

    margin:2px 0 0!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]:has(.modifier-qty){

    aspect-ratio:auto!important;
    min-height:170px!important;
}

/* Text-only additions */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]:not(.tish-photo-modifier){

    grid-template-rows:
        18px 0 minmax(0,1fr) auto auto!important;
}

/* Subtle tap animation */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]:active{

    transform:scale(.96);
}

/* Mobile */

@media(max-width:600px){

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .picker-group[data-group]{

        grid-template-columns:
            repeat(auto-fill,minmax(min(100%,115px),1fr));

        gap:9px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .picker-group
    .option-row[data-modifier]{

        width:min(100%,128px)!important;
        max-width:128px!important;

        padding:7px 10px 11px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .option-row[data-modifier]
    .tish-modifier-art{

        width:52px!important;
        height:52px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .option-row[data-modifier]
    .opt-copy{

        font-size:12px!important;
    }
}

@media(prefers-reduced-motion:reduce){

    #pickerContainer .option-row[data-modifier]{

        transition:none!important;
        transform:none!important;
    }
}

</style>


<style id="tish-torn-circles-v4993">

html body.tish-paper #pickerContainer{
    --tish-torn-circle:polygon(99.15% 50.00%,98.79% 53.20%,98.52% 56.39%,98.28% 59.60%,95.87% 62.29%,94.88% 65.24%,95.27% 68.75%,93.75% 71.58%,92.45% 74.51%,91.06% 77.43%,87.74% 78.96%,85.62% 81.24%,84.54% 84.54%,82.08% 86.58%,79.87% 88.93%,77.51% 91.18%,73.84% 91.29%,70.96% 92.49%,68.64% 95.00%,65.59% 95.93%,62.70% 97.41%,59.69% 98.70%,56.24% 97.39%,53.10% 97.31%,50.00% 98.58%,46.84% 98.24%,43.59% 98.66%,40.29% 98.81%,37.60% 96.29%,34.74% 94.95%,31.45% 94.78%,28.69% 93.20%,25.48% 92.48%,22.30% 91.45%,20.74% 88.13%,18.64% 85.76%,15.79% 84.21%,13.91% 81.65%,11.14% 79.82%,8.49% 77.74%,8.26% 74.10%,7.24% 71.09%,5.36% 68.49%,4.71% 65.38%,2.76% 62.66%,1.00% 59.75%,2.08% 56.31%,2.30% 53.13%,1.72% 50.00%,2.43% 46.88%,1.61% 43.63%,0.99% 40.25%,3.19% 37.46%,4.59% 34.58%,5.40% 31.53%,7.38% 28.98%,7.83% 25.65%,8.46% 22.25%,11.47% 20.43%,13.82% 18.27%,15.85% 15.85%,18.75% 14.37%,20.44% 11.47%,22.27% 8.50%,25.67% 7.86%,28.64% 6.69%,31.50% 5.34%,34.80% 5.23%,37.46% 3.22%,40.28% 1.12%,43.64% 1.68%,46.83% 1.63%,50.00% 1.60%,53.09% 2.91%,56.30% 2.11%,59.70% 1.22%,62.63% 2.88%,65.64% 3.94%,68.56% 5.20%,70.85% 7.73%,74.09% 8.28%,77.57% 8.74%,79.71% 11.28%,82.19% 13.30%,84.37% 15.63%,85.41% 18.94%,88.12% 20.75%,91.14% 22.51%,92.26% 25.60%,93.92% 28.34%,95.02% 31.35%,94.60% 34.86%,96.31% 37.59%,98.38% 40.38%,98.34% 43.64%,99.01% 46.79%);
}

/* Cut paper, not a plastic card. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier]{

    background:none!important;
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;

    filter:drop-shadow(1px 3px 2px #57361d30);

    width:min(100%,142px)!important;
    max-width:142px!important;

    padding:13px 15px 15px!important;

    grid-template-rows:
        0 minmax(0,1fr) auto auto auto!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier]::before{

    inset:0!important;

    background:
        linear-gradient(#bc8e4b12,#b68b5026),
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/cover no-repeat,
        #e6cba4!important;

    clip-path:var(--tish-torn-circle)!important;

    border-radius:0!important;
    border:0!important;
    box-shadow:none!important;

    opacity:1!important;
}

/* Remove the old circular outlines. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier]::after{

    content:none!important;
    display:none!important;
}

/* Warm selected paper. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .picker-group
.option-row[data-modifier].selected::before{

    background:
        linear-gradient(#cb9b5d22,#ba80462b),
        url('/assets/tish-paper/paper/category-ivory.webp')
        center/cover no-repeat,
        #e6c79c!important;
}

/* Torn red disc behind the original photo. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.tish-modifier-art{

    width:72px!important;
    height:72px!important;

    max-width:72px!important;
    max-height:72px!important;

    border-radius:0!important;
    clip-path:var(--tish-torn-circle);

    object-fit:cover!important;

    background:#ad190e;
}

/* Small paper stamp. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.mark{

    position:absolute!important;

    top:12px!important;
    inset-inline-start:12px!important;
    inset-inline-end:auto!important;

    width:23px!important;
    height:23px!important;

    border-radius:0!important;
    clip-path:var(--tish-torn-circle);

    transform:rotate(-10deg)!important;

    background:#bb95622e!important;
    border:1px solid #b99a70!important;

    z-index:2;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.mark:not(.round):not(.square){

    box-shadow:none!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier].selected
.mark{

    background:#ad190e!important;
    border-color:#ad190e!important;
    color:#fff4df!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier].selected
.mark::after{

    border-color:#fff4df!important;
    color:#fff4df!important;
}

/* Printed typography. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.opt-copy{

    font-weight:900!important;
    color:#402b1d!important;
    line-height:1.4!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]
.opt-price{

    color:#a81910!important;
    font-weight:800!important;
}

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier].selected
.opt-copy{

    text-decoration:underline;
    text-decoration-color:#ad190e;
    text-decoration-thickness:1px;
    text-underline-offset:3px;
}

/* Text-only modifiers remain readable. */

html body.tish-paper:not(.tish-smart-ready)
#pickerContainer .option-row[data-modifier]:not(.tish-photo-modifier){

    grid-template-rows:
        0 0 minmax(0,1fr) auto auto!important;
}

/* Mobile compact sizing. */

@media(max-width:600px){

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .picker-group
    .option-row[data-modifier]{

        width:min(100%,125px)!important;
        max-width:125px!important;
        padding:11px 12px 13px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .option-row[data-modifier]
    .tish-modifier-art{

        width:58px!important;
        height:58px!important;
    }

    html body.tish-paper:not(.tish-smart-ready)
    #pickerContainer .option-row[data-modifier]
    .mark{

        width:20px!important;
        height:20px!important;
        top:9px!important;
        inset-inline-start:9px!important;
    }
}

</style>

{{-- TISH-FIXED-MEAL-V500-START --}}


<style id="tish-fixed-meal-v500">

@media(max-width:600px){

    html.tish-fixed-meal-v500,
    html.tish-fixed-meal-v500 body{
        overflow:hidden!important;
        overscroll-behavior:none;
    }

    html.tish-fixed-meal-v500
    body.tish-product-page main.menu-area{

        position:fixed!important;

        top:var(--tish-meal-top)!important;
        bottom:var(--tish-meal-bottom)!important;

        left:0!important;
        right:0!important;

        width:100%!important;
        height:auto!important;
        min-height:0!important;
        max-height:none!important;

        padding:0!important;
        margin:0!important;

        overflow:hidden!important;
        box-sizing:border-box!important;
    }

    html.tish-fixed-meal-v500
    main.menu-area > .shell{

        height:100%!important;
        min-height:0!important;

        padding:0!important;
        margin:0 auto!important;

        overflow:hidden!important;
        box-sizing:border-box!important;
    }

    html.tish-fixed-meal-v500
    .tish-detail-sheet{

        display:flex!important;
        flex-direction:column!important;

        height:100%!important;
        min-height:0!important;
        max-height:none!important;

        gap:0!important;
        padding:0!important;
        margin:0!important;

        overflow:hidden!important;
        box-sizing:border-box!important;
    }

    /* Original product stays permanently visible. */

    html.tish-fixed-meal-v500
    .tish-detail-sheet > #detailMedia{

        position:relative!important;
        flex:0 0 auto!important;

        width:var(--tish-meal-hero)!important;
        height:var(--tish-meal-hero)!important;

        max-width:100%!important;
        max-height:none!important;

        min-height:0!important;
        aspect-ratio:1!important;

        align-self:center!important;

        margin:5px auto 8px!important;

        box-sizing:border-box!important;
    }

    /* Only the meal options can scroll. */

    html.tish-fixed-meal-v500
    .tish-detail-sheet > .detail-body{

        display:block!important;

        flex:1 1 0!important;

        min-height:0!important;
        height:auto!important;
        max-height:none!important;

        width:100%!important;

        overflow-y:auto!important;
        overflow-x:hidden!important;

        overscroll-behavior-y:contain;
        -webkit-overflow-scrolling:touch;

        padding:14px 18px 24px!important;
        margin:0!important;

        border-top:1px dashed #aa876b77;

        box-sizing:border-box!important;

        scrollbar-width:thin;
        scrollbar-color:#ab8b65 transparent;
    }

    /* No duplicate miniature product. */

    html.tish-fixed-meal-v500
    .tish-sticky-product-preview,

    html.tish-fixed-meal-v500
    #tishMealPreviewLink{

        display:none!important;
    }

    /* Keep the selected paper stickers readable. */

    html.tish-fixed-meal-v500
    #detailMedia #tishPaperStickers{

        max-height:34%!important;
        z-index:7!important;
    }

    html.tish-fixed-meal-v500
    #detailMedia #tishPaperStickers
    .tish-sticker-name,

    html.tish-fixed-meal-v500
    #detailMedia #tishPaperStickers
    .tish-sticker-meta{

        position:relative!important;
        z-index:2!important;
        visibility:visible!important;
        opacity:1!important;

        text-align:center!important;
        line-height:1.4!important;
    }

    html.tish-fixed-meal-v500
    #detailMedia .tish-sticker-name{

        color:#42291b!important;
        font-size:11px!important;
    }

    html.tish-fixed-meal-v500
    #detailMedia .tish-sticker-meta{

        color:#a81910!important;
        font-size:10px!important;
    }

}

</style>


<script>


(function(){

    function init(){

        if(window.__tishFixedMealV500)return;

        const media=document.getElementById('detailMedia');

        const sheet=media?.closest('.tish-detail-sheet');

        const details=sheet?.querySelector(
            ':scope > .detail-body'
        );

        const main=sheet?.closest('main.menu-area');

        const shell=sheet?.parentElement;

        if(!media || !sheet || !details || !main || !shell){
            return;
        }

        window.__tishFixedMealV500=true;

        const root=document.documentElement;

        const mobile=matchMedia('(max-width:600px)');

        const header=main.previousElementSibling;

        const moved=[];

        let frame=0;
        let active=false;

        function moveSections(){

            [
                shell.querySelector(
                    ':scope > .tish-complete-meal'
                ),

                shell.querySelector(
                    ':scope > #relatedShowcase'
                )

            ].filter(Boolean).forEach(el=>{

                const marker=document.createComment(
                    'tish-v500-original-position'
                );

                el.before(marker);

                moved.push({el,marker});

                details.appendChild(el);

            });
        }

        function restoreSections(){

            moved.splice(0).forEach(({el,marker})=>{

                marker.replaceWith(el);

            });
        }

        function disable(){

            if(!active)return;

            active=false;

            root.classList.remove('tish-fixed-meal-v500');

            restoreSections();

            [
                '--tish-meal-top',
                '--tish-meal-bottom',
                '--tish-meal-hero'
            ].forEach(key=>main.style.removeProperty(key));

        }

        function layout(){

            frame=0;

            const dock=document.getElementById(
                'tishMealDock'
            );

            if(
                !mobile.matches
                || !dock
                || media.parentElement!==sheet
                || getComputedStyle(dock).position!=='fixed'
            ){

                disable();

                return;
            }

            observe(dock);

            if(!active){

                window.scrollTo(0,0);

            }

            const H=window.innerHeight;

            const dockRect=dock.getBoundingClientRect();

            const top=Math.max(
                0,
                Math.ceil(
                    header?.getBoundingClientRect().bottom || 0
                )
            );

            const bottom=Math.ceil(H-dockRect.top);

            const available=H-top-bottom;

            // Safe fallback for unusually short screens.

            if(
                dockRect.height<20
                || bottom<0
                || bottom>=H
                || available<250
            ){

                disable();

                return;
            }

            const hero=Math.floor(Math.min(

                300,

                window.innerWidth-46,

                available*.43,

                available-150

            ));

            main.style.setProperty(
                '--tish-meal-top',top+'px'
            );

            main.style.setProperty(
                '--tish-meal-bottom',bottom+'px'
            );

            main.style.setProperty(
                '--tish-meal-hero',hero+'px'
            );

            if(!active){

                moveSections();

                root.classList.add('tish-fixed-meal-v500');

                active=true;

                console.info(
                    'TISH FIXED PRODUCT V50.0 ACTIVE'
                );
            }
        }

        function schedule(){

            if(frame)return;

            frame=requestAnimationFrame(layout);
        }

        const observed=new WeakSet();

        const ro=typeof ResizeObserver!=='undefined'
            ? new ResizeObserver(schedule)
            : null;

        function observe(el){

            if(!el || observed.has(el))return;

            observed.add(el);

            ro?.observe(el);
        }

        observe(header);

        window.addEventListener(
            'resize',schedule,{passive:true}
        );

        window.addEventListener(
            'load',schedule,{once:true}
        );

        mobile.addEventListener?.('change',schedule);

        schedule();

        setTimeout(schedule,250);
        setTimeout(schedule,750);
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',init,{once:true}
        );

    }else{

        init();
    }

})();


</script>
{{-- TISH-FIXED-MEAL-V500-END --}}

<style id="tish-clean-paper-v5001">

/* Single natural paper layer */

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .picker-group
.option-row[data-modifier]{

    width:min(100%,148px)!important;
    max-width:148px!important;

    padding:12px 14px 16px!important;
    gap:2px!important;

    background:none!important;
    border:0!important;
    box-shadow:none!important;

    filter:drop-shadow(0 2px 2px #67472924);
}

/* Use only the clean inner portion of the texture. */

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .picker-group
.option-row[data-modifier]::before{

    inset:0!important;

    background-color:#eddbbd!important;

    background-image:
        linear-gradient(
            #ead7b72b,
            #dfc49b22
        ),
        url('/assets/tish-paper/paper/category-ivory.webp')!important;

    background-size:
        100% 100%,
        240% 240%!important;

    background-position:center!important;
    background-repeat:no-repeat!important;

    clip-path:var(--tish-torn-circle)!important;

    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;
}

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .picker-group
.option-row[data-modifier].selected::before{

    background-color:#e7cfa9!important;
    background-blend-mode:multiply,normal;
}

/* Remove duplicate borders and paper layers. */

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .picker-group
.option-row[data-modifier]::after{

    display:none!important;
    content:none!important;
}

/* Original food image */

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .option-row[data-modifier]
.tish-modifier-art{

    width:76px!important;
    height:76px!important;

    max-width:76px!important;
    max-height:76px!important;

    object-fit:cover!important;

    clip-path:var(--tish-torn-circle)!important;

    box-shadow:none!important;
    margin:0!important;
}

/* Compact typography */

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .option-row[data-modifier]
.opt-copy{

    font-size:15px!important;
    font-weight:900!important;
    line-height:1.25!important;

    margin:0!important;
    padding:0!important;

    text-decoration:none!important;
}

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .option-row[data-modifier]
.opt-price{

    font-size:13px!important;
    line-height:1.3!important;
    font-weight:800!important;

    margin:0!important;
    padding:0!important;

    color:#ae190e!important;
}

/* Selection stamp */

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .option-row[data-modifier]
.mark{

    position:absolute!important;
    top:12px!important;

    inset-inline-start:12px!important;
    inset-inline-end:auto!important;

    width:22px!important;
    height:22px!important;

    display:block!important;

    border:1px dashed #98734e!important;

    background:#ddc29c!important;
    box-shadow:none!important;

    clip-path:var(--tish-torn-circle)!important;

    opacity:1!important;
    visibility:visible!important;
    z-index:3!important;
}

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .option-row[data-modifier].selected
.mark{

    background:#ad190e!important;
    border:0!important;
}

html body.tish-paper:not(.tish-smart-ready).tish-product-page
#pickerContainer .option-row[data-modifier].selected
.mark::after{

    content:""!important;
    display:block!important;

    position:absolute!important;

    width:5px!important;
    height:9px!important;

    left:50%!important;
    top:44%!important;

    border:solid #fff3de!important;
    border-width:0 2px 2px 0!important;

    border-radius:0!important;
    background:none!important;

    transform:
        translate(-50%,-50%)
        rotate(45deg)!important;
}

/* Compact mobile version */

@media(max-width:600px){

    html body.tish-paper:not(.tish-smart-ready).tish-product-page
    #pickerContainer .picker-group
    .option-row[data-modifier]{

        width:min(100%,126px)!important;
        max-width:126px!important;

        padding:10px 12px 13px!important;
    }

    html body.tish-paper:not(.tish-smart-ready).tish-product-page
    #pickerContainer .option-row[data-modifier]
    .tish-modifier-art{

        width:61px!important;
        height:61px!important;
    }

    html body.tish-paper:not(.tish-smart-ready).tish-product-page
    #pickerContainer .option-row[data-modifier]
    .opt-copy{

        font-size:13px!important;
    }

    html body.tish-paper:not(.tish-smart-ready).tish-product-page
    #pickerContainer .option-row[data-modifier]
    .opt-price{

        font-size:12px!important;
    }
}

</style>

{{-- TISH-PAPER-NAV-V503-START --}}

<style id="tish-paper-navigation-v503">

body.tish-product-page #tishMealQuickNav{

    display:flex;
    align-items:stretch;
    justify-content:center;

    gap:5px;
    width:100%;

    padding:7px 0 10px;
    margin:0 0 13px;

    background:#efe0c5;

    border-bottom:1px dashed #ac8c6555;

    box-sizing:border-box;
    z-index:20;
}

#tishMealQuickNav[hidden]{
    display:none!important;
}

/* Paper navigation stays under the fixed product. */

html.tish-fixed-meal-v500
#tishMealQuickNav{

    position:sticky;
    top:0;

    box-shadow:0 4px 5px #77512d0d;
}

body.tish-product-page
#tishMealQuickNav button{

    position:relative;
    isolation:isolate;

    flex:1 1 0;
    min-width:0;
    min-height:54px;

    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;

    gap:5px;
    padding:6px 3px;

    background:none;
    border:0;
    border-radius:0;

    color:#64472e;

    font-family:inherit;
    font-weight:800;
    font-size:12px;
    line-height:1.3;

    cursor:pointer;
    touch-action:manipulation;

    -webkit-tap-highlight-color:transparent;

    transition:
        color .18s ease,
        transform .18s ease;
}

#tishMealQuickNav button::before{

    content:"";
    position:absolute;
    inset:0;

    z-index:-1;

    background:
        linear-gradient(#f2dfbf44,#d4b58d44),
        #e7cfaa;

    clip-path:polygon(
        0 5%,13% 1%,26% 4%,
        39% 0%,54% 3%,70% 1%,
        85% 4%,100% 0%,98% 38%,
        100% 70%,98% 97%,83% 94%,
        66% 100%,50% 96%,32% 99%,
        18% 96%,0 100%,2% 48%
    );
}

#tishMealQuickNav button[aria-current="location"]{

    color:#fff1d9;
}

#tishMealQuickNav button[aria-current="location"]::before{

    background:#ad190e;
}

#tishMealQuickNav button i{

    font-size:16px;
    pointer-events:none;
}

#tishMealQuickNav button span{

    white-space:normal;
    overflow-wrap:anywhere;
    pointer-events:none;
}

#tishMealQuickNav button:active{

    transform:scale(.96);
}

#tishMealQuickNav button:focus-visible{

    outline:2px solid #ad190e;
    outline-offset:2px;
}

.tish-quick-nav-section{

    scroll-margin-top:90px;
}

@media(max-width:360px){

    body.tish-product-page #tishMealQuickNav{

        gap:3px;
    }

    body.tish-product-page
    #tishMealQuickNav button{

        font-size:11px;
        min-height:48px;
    }
}

@media(prefers-reduced-motion:reduce){

    #tishMealQuickNav button{

        transition:none!important;
        transform:none!important;
    }
}

</style>

<script>

(function(){

    function init(){

        if(document.getElementById('tishMealQuickNav'))return;

        const details=document.querySelector(
            '.tish-detail-sheet .detail-body'
        );

        const picker=document.getElementById(
            'pickerContainer'
        );

        if(!details || !picker)return;

        const english=document.documentElement.lang
            .toLowerCase().startsWith('en');

        const reduced=matchMedia(
            '(prefers-reduced-motion: reduce)'
        );

        
        // TISH-UNIFIED-EXTRAS-V5034

        const definitions=[
            {
                key:'modifiers',
                label:english?'Extras':'الإضافات',
                icon:'fa-circle-plus',

                find:()=>picker.querySelector(
                    '.picker-group[data-group]:not([hidden])'
                ) || document.querySelector(
                    '.tish-addon-group:not([hidden])'
                )
            }
        ];


        const nav=document.createElement('nav');

        nav.id='tishMealQuickNav';

        // TISH-PINNED-NAME-V5031
        const heading=details.querySelector('h1');

        if(heading?.textContent.trim()){
            nav.dataset.productName=
                heading.textContent.trim();
        }


        nav.setAttribute(
            'aria-label',
            english?'Meal options':'أقسام الوجبة'
        );

        details.prepend(nav);

        let sections=[];
        let signature='';
        let frame=0;

        function independentScroll(){

            return document.documentElement
                .classList.contains('tish-fixed-meal-v500')
                && /auto|scroll/.test(
                    getComputedStyle(details).overflowY
                );
        }

        function activate(key){

            for(const button of nav.children){

                if(button.dataset.section===key){

                    button.setAttribute(
                        'aria-current','location'
                    );

                }else{

                    button.removeAttribute('aria-current');
                }
            }
        }

        function updateActive(){

            frame=0;

            if(nav.hidden || !sections.length)return;

            const threshold=independentScroll()
                ? nav.getBoundingClientRect().bottom+20
                : 110;

            let current=sections[0];

            for(const section of sections){

                if(
                    section.el.isConnected &&
                    section.el.getBoundingClientRect().top
                        <=threshold
                ){

                    current=section;
                }
            }

            if(
                independentScroll() &&
                details.scrollHeight>details.clientHeight+10 &&
                details.scrollHeight-details.scrollTop
                    -details.clientHeight<8
            ){

                // Select the last category only when
                // it is actually visible.
                const last=sections[sections.length-1];

                const bounds=details.getBoundingClientRect();
                const rect=last.el.getBoundingClientRect();
                const navBottom=nav.getBoundingClientRect().bottom;

                if(
                    rect.bottom>navBottom &&
                    rect.top<bounds.bottom
                ){
                    current=last;
                }
            }

            activate(current.key);
        }

        function schedule(){

            if(frame)return;

            frame=requestAnimationFrame(updateActive);
        }

        function goTo(key){

            const section=sections.find(s=>s.key===key);

            if(!section || !section.el.isConnected)return;

            const behavior=reduced.matches
                ?'auto':'smooth';

            if(
                independentScroll() &&
                details.contains(section.el)
            ){

                const root=details.getBoundingClientRect();
                const target=section.el.getBoundingClientRect();

                const top=details.scrollTop
                    +target.top-root.top
                    -nav.offsetHeight-12;

                details.scrollTo({
                    top:Math.max(0,top),
                    behavior
                });

            }else{

                section.el.scrollIntoView({
                    block:'start',
                    behavior
                });
            }

            activate(key);
            schedule();
        }

        function refresh(){

            const found=definitions.map(def=>({

                ...def,
                el:def.find()

            })).filter(item=>

                item.el &&
                !item.el.closest('[hidden]')

            );

            sections=found;

            for(const section of sections){

                section.el.classList.add(
                    'tish-quick-nav-section'
                );
            }

            nav.hidden=sections.length===0;

            const next=sections.map(s=>s.key).join('|');

            // Keep buttons stable when modifiers rerender.

            if(next!==signature){

                signature=next;
                nav.replaceChildren();

                for(const section of sections){

                    const button=document.createElement(
                        'button'
                    );

                    button.type='button';
                    button.dataset.section=section.key;

                    const icon=document.createElement('i');

                    icon.className=
                        'fa-solid '+section.icon;

                    icon.setAttribute('aria-hidden','true');

                    const label=document.createElement(
                        'span'
                    );

                    label.textContent=section.label;

                    button.append(icon,label);

                    button.addEventListener('click',()=>{

                        goTo(section.key);
                    });

                    nav.appendChild(button);
                }
            }

            schedule();
        }

        // Only watch actual modifier rerenders.

        new MutationObserver(refresh).observe(picker,{
            childList:true
        });

        details.addEventListener(
            'scroll',schedule,{passive:true}
        );

        window.addEventListener(
            'scroll',schedule,{passive:true}
        );

        window.addEventListener(
            'resize',schedule,{passive:true}
        );

        refresh();

        // Account for the existing fixed meal layout.

        requestAnimationFrame(refresh);
        window.addEventListener('load',refresh,{once:true});

        console.info('TISH PAPER NAV V50.3 ACTIVE');
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',init,{once:true}
        );

    }else{

        init();
    }

})();

</script>
{{-- TISH-PAPER-NAV-V503-END --}}

{{-- TISH-MOBILE-UX-V5031-START --}}


<style id="tish-mobile-ux-v5031">

/* Fix active navigation contrast on all screens. */

html body.tish-paper.tish-product-page
#tishMealQuickNav button[aria-current="location"],

html body.tish-paper.tish-product-page
#tishMealQuickNav button[aria-current="location"] i,

html body.tish-paper.tish-product-page
#tishMealQuickNav button[aria-current="location"] span{

    color:#fff3dc!important;
    -webkit-text-fill-color:#fff3dc!important;
    opacity:1!important;
}

html body.tish-paper.tish-product-page
#tishMealQuickNav button[aria-current="location"]::before{

    background:#ad190e!important;
}

@media(max-width:600px){

    /* Balance the fixed product and options area. */

    html.tish-fixed-meal-v500
    body.tish-product-page
    .tish-detail-sheet > #detailMedia{

        width:min(var(--tish-meal-hero),66vw)!important;
        height:min(var(--tish-meal-hero),66vw)!important;

        margin:3px auto 5px!important;
    }

    html.tish-fixed-meal-v500
    body.tish-product-page
    .tish-detail-sheet > .detail-body{

        padding:5px 14px 16px!important;
        border-top:0!important;
    }

    /* Compact paper navigation. */

    html.tish-fixed-meal-v500
    body.tish-product-page #tishMealQuickNav{

        flex-wrap:wrap;
        gap:5px;

        padding:4px 0 8px!important;
        margin:0 0 8px!important;

        background:#efe0c5!important;

        box-shadow:0 3px 3px #69432312;
    }

    html.tish-fixed-meal-v500
    #tishMealQuickNav[data-product-name]::before{

        content:attr(data-product-name);

        display:block;
        flex:0 0 100%;

        text-align:center;

        font-size:17px;
        font-weight:900;

        color:#39281c;
        line-height:1.4;

        padding-bottom:3px;
    }

    /* Keep the original semantic product heading. */

    html.tish-fixed-meal-v500
    .detail-body:has(
        > #tishMealQuickNav[data-product-name]:not([hidden])
    ) > h1{

        position:absolute!important;

        width:1px!important;
        height:1px!important;

        padding:0!important;
        margin:0!important;

        overflow:hidden!important;
        clip-path:inset(50%)!important;
        white-space:nowrap!important;
    }

    html.tish-fixed-meal-v500
    body.tish-product-page
    #tishMealQuickNav button{

        min-height:46px!important;
        gap:3px!important;
        padding:5px 4px!important;

        font-size:12px!important;
    }

    html.tish-fixed-meal-v500
    #tishMealQuickNav button i{

        font-size:16px!important;
    }

    /* Reduce empty spacing between sections. */

    html body.tish-paper.tish-product-page
    .tish-complete-meal{

        margin-top:12px!important;
        padding-top:0!important;
    }

    html body.tish-paper.tish-product-page
    .tish-addon-group{

        margin:10px 0 15px!important;
    }

    html body.tish-paper.tish-product-page
    .tish-addon-group-title{

        margin:0 0 8px!important;
        padding:4px 0 7px!important;
    }

    html body.tish-paper.tish-product-page
    .tish-addon-category-label h3{

        font-size:15px!important;
        line-height:1.4!important;
    }

    /* Compact side product paper cards. */

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addons-grid{

        display:grid!important;
        grid-template-columns:minmax(0,1fr)!important;
        gap:8px!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    article.tish-addon-card{

        display:grid!important;

        grid-template-columns:
            60px minmax(0,1fr)!important;

        grid-template-rows:auto!important;

        align-items:center!important;

        width:100%!important;
        max-width:none!important;

        min-height:80px!important;
        height:auto!important;
        aspect-ratio:auto!important;

        gap:9px!important;
        margin:0!important;
        padding:8px 10px!important;

        position:relative!important;
        isolation:isolate;

        background:none!important;
        border:0!important;
        border-radius:0!important;

        box-shadow:none!important;
        box-sizing:border-box!important;

        filter:drop-shadow(0 2px 1px #68452a20);
    }

    /* One clean paper layer, without black edges. */

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    article.tish-addon-card::before{

        content:""!important;

        position:absolute!important;
        inset:0!important;

        z-index:-1;
        pointer-events:none;

        background:
            linear-gradient(#f5e6cc22,#d4b68a22),
            url('/assets/tish-paper/paper/category-ivory.webp')
            center/260% 260% no-repeat,
            #f3e3c6!important;

        clip-path:polygon(
            0 4%,12% 1%,25% 4%,38% 0%,
            53% 3%,66% 0%,82% 3%,99% 1%,
            98% 37%,100% 66%,98% 97%,
            84% 95%,68% 100%,53% 97%,
            34% 100%,16% 97%,1% 100%
        );

        box-shadow:none!important;
        border:0!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    article.tish-addon-card::after{

        content:none!important;
        display:none!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    article.tish-addon-card[hidden]{

        display:none!important;
    }

    /* Real product image, name and controls. */

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-photo{

        grid-column:1!important;
        grid-row:1!important;

        position:relative!important;
        inset:auto!important;

        width:60px!important;
        height:60px!important;

        max-width:60px!important;
        max-height:60px!important;

        margin:0!important;
        padding:0!important;

        transform:none!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-photo img{

        width:100%!important;
        height:100%!important;

        object-fit:contain!important;
        border-radius:50%!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-info{

        position:static!important;

        grid-column:2!important;
        grid-row:1!important;

        min-width:0!important;
        width:100%!important;
        height:auto!important;

        padding:0!important;
        margin:0!important;

        text-align:start!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-info strong{

        display:block!important;
        position:static!important;

        color:#422c1d!important;
        font-size:14px!important;
        font-weight:900!important;
        line-height:1.35!important;

        white-space:normal!important;
        overflow-wrap:anywhere;

        text-align:start!important;

        margin:0!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-type{

        display:none!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-actions{

        display:flex!important;
        align-items:center!important;
        justify-content:flex-start!important;

        position:static!important;

        gap:5px!important;
        flex-wrap:wrap!important;

        margin:3px 0 0!important;
        padding:0!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    .tish-addon-price{

        margin-inline-end:auto!important;

        font-size:13px!important;
        font-weight:900!important;

        white-space:nowrap!important;
    }

    html body.tish-paper.tish-product-page
    :is(#tishMealOptions,.tish-complete-meal)
    :is(.tish-addon-add,.tish-meal-minus,.tish-addon-pick){

        min-width:44px!important;
        min-height:44px!important;

        width:44px!important;
        height:44px!important;

        flex-shrink:0!important;
        margin:0!important;
    }

    /* Clean and compact order dock. */

    html body.tish-product-page #tishMealDock{

        gap:4px!important;
    }

    html body.tish-product-page
    #tishMealDock .detail-meta{

        margin:0!important;
        padding-block:3px!important;
    }

    html body.tish-product-page
    #tishMealDock #detailAdd{

        min-height:44px!important;

        height:auto!important;
        padding-block:8px!important;
        margin:0!important;
    }

    html body.tish-product-page
    #tishMealDock #detailOpenCart{

        min-height:44px!important;
        margin:0!important;
        padding-block:4px!important;
    }

}

</style>


{{-- TISH-MOBILE-UX-V5031-END --}}


<style id="tish-focused-meal-v5032">

@media(max-width:600px){

    /* Keep the meal builder focused on the current meal. */

    html.tish-fixed-meal-v500
    body.tish-product-page
    #relatedShowcase{

        display:none!important;
    }

    /* Avoid scroll jumps when choices are rerendered. */

    html.tish-fixed-meal-v500
    body.tish-product-page
    .tish-detail-sheet > .detail-body{

        overflow-anchor:none;

        padding-bottom:22px!important;
    }

    /* Keep navigation visually separate from options. */

    html.tish-fixed-meal-v500
    #tishMealQuickNav{

        z-index:30!important;

        border-bottom:1px dashed #b69a7355!important;

        box-shadow:0 3px 4px #65401e0d!important;
    }

    /* Improve compact section spacing. */

    html.tish-fixed-meal-v500
    .tish-addon-group{

        margin-bottom:14px!important;
    }

    html.tish-fixed-meal-v500
    .tish-addon-group-title{

        align-items:center!important;
    }

    html.tish-fixed-meal-v500
    .tish-addon-discover{

        min-height:36px;
    }

}

</style>


<style id="tish-unified-extras-v5034">

html body.tish-paper.tish-product-page
#tishMealQuickNav button[data-section="modifiers"]{

    flex-direction:row!important;
    min-height:38px!important;

    gap:8px!important;
    padding:7px 12px!important;

    font-size:14px!important;
    font-weight:900!important;
}

html body.tish-paper.tish-product-page
#tishMealQuickNav button[data-section="modifiers"] i{

    font-size:15px!important;
}

</style>


<style id="tish-compact-order-v5036">

@media(max-width:600px){

    html body.tish-paper.tish-product-page
    #tishMealDock:has(>.detail-meta):has(>#detailAdd):has(>#detailOpenCart){

        display:grid!important;

        grid-template-columns:
            minmax(0,1fr) minmax(88px,.43fr)!important;

        grid-template-areas:
            "meta meta"
            "add cart"!important;

        grid-template-rows:auto auto!important;

        align-items:center!important;

        gap:4px 8px!important;

        padding:5px 12px 7px!important;

        min-height:0!important;
        height:auto!important;

        box-sizing:border-box!important;

        border-top:1px solid #ae90685c;

        background:#f2e3c7!important;
    }

    /* Price and quantity. */

    html body.tish-paper.tish-product-page
    #tishMealDock > .detail-meta{

        grid-area:meta!important;

        display:flex!important;

        align-items:center!important;
        justify-content:space-between!important;

        min-height:44px!important;

        width:100%!important;

        padding:0!important;
        margin:0!important;

        gap:8px!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailPrice{

        font-size:21px!important;
        font-weight:900!important;
        line-height:1.2!important;

        min-width:70px!important;

        padding:5px 10px!important;
        margin:0!important;

        white-space:nowrap!important;
    }

    /* Comfortable touch controls. */

    html body.tish-paper.tish-product-page
    #tishMealDock .qty{

        display:flex!important;

        align-items:center!important;

        gap:6px!important;
        padding:0!important;
        margin:0!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock :is(#detailPlus,#detailMinus){

        width:44px!important;
        height:44px!important;

        min-width:44px!important;
        min-height:44px!important;

        margin:0!important;
        padding:0!important;

        font-size:18px!important;

        touch-action:manipulation;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailQty{

        min-width:20px!important;

        font-size:15px!important;

        text-align:center!important;
        font-variant-numeric:tabular-nums;
    }

    /* Main purchase action. */

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailAdd{

        grid-area:add!important;

        display:flex!important;

        align-items:center!important;
        justify-content:center!important;

        gap:6px!important;

        width:100%!important;
        min-width:0!important;

        height:auto!important;
        min-height:46px!important;

        padding:8px 10px!important;
        margin:0!important;

        font-size:14px!important;
        font-weight:900!important;
        line-height:1.35!important;

        background-size:100% 100%!important;

        box-sizing:border-box!important;

        touch-action:manipulation;
    }

    /* Secondary cart action, beside the main button. */

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart{

        grid-area:cart!important;

        display:flex!important;

        align-items:center!important;
        justify-content:center!important;

        flex-wrap:wrap!important;

        gap:4px!important;

        width:100%!important;
        min-width:0!important;

        height:auto!important;
        min-height:46px!important;

        margin:0!important;
        padding:5px!important;

        background:#e5cda8!important;

        border:0!important;
        border-radius:3px 5px 4px 2px!important;

        color:#503521!important;

        font-size:11px!important;
        font-weight:800!important;
        line-height:1.25!important;

        box-shadow:none!important;
        box-sizing:border-box!important;

        touch-action:manipulation;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailCartCount{

        position:static!important;

        display:inline-flex!important;

        align-items:center!important;
        justify-content:center!important;

        min-width:19px!important;
        min-height:19px!important;

        padding:2px 4px!important;

        margin:0!important;

        border-radius:50%!important;

        background:#ad190e!important;
        color:#fff3df!important;

        font-size:10px!important;
        font-weight:900!important;

        box-sizing:border-box!important;
        transform:none!important;
    }

    /* Preserve validation messages. */

    html body.tish-paper.tish-product-page
    #tishMealDock:has(>#pickerError:not([hidden])){

        grid-template-areas:
            "meta meta"
            "error error"
            "add cart"!important;

        grid-template-rows:auto auto auto!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock > #pickerError{

        grid-area:error!important;

        font-size:12px!important;
        margin:0!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock > #pickerError[hidden]{

        display:none!important;
    }

    @media(max-width:360px){

        html body.tish-paper.tish-product-page
        #tishMealDock{

            padding-inline:8px!important;
            column-gap:5px!important;
        }

        html body.tish-paper.tish-product-page
        #tishMealDock > #detailAdd{

            font-size:13px!important;
        }
    }
}

</style>


<style id="tish-premium-order-v5037">

@media(max-width:600px){

    html body.tish-paper.tish-product-page
    #tishMealDock:has(>.detail-meta):has(>#detailAdd):has(>#detailOpenCart){

        grid-template-columns:
            minmax(0,1fr) 76px!important;

        gap:5px 8px!important;
        padding:6px 12px 8px!important;

        background:#f3e4ca!important;

        border-top:1px solid #b8987066;
        box-shadow:0 -3px 8px #6943260d!important;
    }

    /* Unified quantity control */

    html body.tish-paper.tish-product-page
    #tishMealDock .qty{

        background:#e5cba35c!important;

        border:1px solid #bd9d7344;
        border-radius:8px!important;

        gap:3px!important;
        padding:0!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock :is(#detailPlus,#detailMinus){

        width:44px!important;
        height:44px!important;

        background:transparent!important;
        box-shadow:none!important;
        border:0!important;

        color:#ad190e!important;
        font-size:20px!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailQty{

        font-size:17px!important;
        font-weight:900!important;

        min-width:24px!important;

        color:#39271b!important;
    }

    /* Clear printed price */

    html body.tish-paper.tish-product-page
    #tishMealDock #detailPrice{

        position:relative!important;

        display:flex!important;
        flex-direction:column!important;
        align-items:flex-end!important;

        width:auto!important;

        background:none!important;
        border:0!important;
        box-shadow:none!important;

        color:#ad190e!important;
        -webkit-text-fill-color:#ad190e!important;

        font-size:24px!important;
        font-weight:900!important;
        line-height:1.15!important;

        padding:0!important;
        margin:0!important;

        transform:none!important;
        clip-path:none!important;
        mask:none!important;
        -webkit-mask:none!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailPrice::before{

        content:"إجمالي الوجبة"!important;

        position:static!important;
        display:block!important;

        width:auto!important;
        height:auto!important;

        background:none!important;
        transform:none!important;

        font-size:10px!important;
        font-weight:700!important;

        color:#876344!important;
        -webkit-text-fill-color:#876344!important;
    }

    html[lang^="en"] body.tish-product-page
    #tishMealDock #detailPrice::before{

        content:"Meal total"!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailPrice::after{

        content:none!important;
        display:none!important;
    }

    /* Equal button height */

    html body.tish-paper.tish-product-page
    #tishMealDock > :is(#detailAdd,#detailOpenCart){

        height:46px!important;
        min-height:46px!important;
        max-height:none!important;

        margin:0!important;

        box-sizing:border-box!important;

        align-self:stretch!important;

        touch-action:manipulation;
    }

    /* Clean red torn-paper purchase button */

    

    

    

    html body.tish-product-page
    #tishMealDock > #detailAdd:disabled{

        opacity:.5!important;
        cursor:not-allowed;
    }

    /* Small cart shortcut */

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart{

        position:relative!important;

        background:#e4cba5!important;
        border:1px solid #b99b7344!important;

        border-radius:6px 4px 6px 3px!important;

        font-size:0!important;
        gap:5px!important;

        flex-wrap:nowrap!important;

        padding:4px!important;

        overflow:visible!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart i{

        display:inline-block!important;

        font-size:20px!important;
        color:#65432a!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock #detailCartCount{

        font-size:11px!important;
        min-width:20px!important;
        min-height:20px!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart:focus-visible,

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailAdd:focus-visible{

        outline:2px dashed #ad190e!important;
        outline-offset:2px;
    }
}

</style>


<style id="tish-authentic-paper-v5038">

@media(max-width:600px){

    html body.tish-paper.tish-product-page
    #tishMealDock{

        --dock-paper-edge:polygon(
            0 5%,5% 2%,11% 4%,18% 1%,
            25% 4%,33% 0%,41% 3%,49% 1%,
            57% 4%,65% 1%,73% 3%,82% 0%,
            91% 4%,99% 1%,98% 25%,
            100% 48%,98% 72%,100% 96%,
            92% 98%,83% 95%,74% 100%,
            65% 97%,56% 99%,47% 96%,
            38% 100%,29% 97%,20% 100%,
            10% 96%,0 99%,2% 75%,0 48%
        );

        background:#f1e2c7!important;

        border-top:1px dashed #b89a7455!important;
        box-shadow:0 -3px 5px #6942210c!important;

        padding:6px 11px 8px!important;
    }

    /* Natural torn paper quantity controls. */

    html body.tish-paper.tish-product-page
    #tishMealDock .qty,

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart{

        position:relative!important;
        isolation:isolate;

        background:none!important;
        border:0!important;
        border-radius:0!important;

        box-shadow:none!important;

        filter:drop-shadow(0 2px 1px #69422124);

        overflow:visible!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock .qty::before,

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart::before{

        content:""!important;

        position:absolute!important;
        inset:0!important;
        z-index:-1!important;

        width:auto!important;
        height:auto!important;

        background:
            linear-gradient(
                #c3a07114,#bd955d25
            ),
            url('/assets/tish-paper/paper/category-ivory.webp')
            center/260% 260% no-repeat,
            #e6cda7!important;

        clip-path:var(--dock-paper-edge)!important;

        border:0!important;
        border-radius:0!important;

        transform:none!important;

        pointer-events:none!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock .qty::after,

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailOpenCart::after{

        content:none!important;
        display:none!important;
    }

    /* Printed plus and minus signs. */

    html body.tish-paper.tish-product-page
    #tishMealDock :is(#detailPlus,#detailMinus){

        background:none!important;
        border:0!important;
        box-shadow:none!important;

        color:#a71910!important;

        font-size:20px!important;

        min-width:44px!important;
        min-height:44px!important;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock :is(#detailPlus,#detailMinus)::before,

    html body.tish-paper.tish-product-page
    #tishMealDock :is(#detailPlus,#detailMinus)::after{

        content:none!important;
        display:none!important;
    }

    /* Existing original red brush. */

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailAdd{

        min-height:46px!important;
        height:46px!important;

        background-size:100% 100%!important;

        font-size:15px!important;
        font-weight:900!important;

        color:#fff4df!important;

        transition:transform .14s ease;
    }

    html body.tish-paper.tish-product-page
    #tishMealDock > #detailAdd:not(:disabled):active{

        transform:scale(.985);
    }

    /* Keep total price clean and readable. */

    html body.tish-paper.tish-product-page
    #tishMealDock #detailPrice{

        font-size:25px!important;
        font-weight:900!important;

        color:#ad190e!important;
    }
}

@media(prefers-reduced-motion:reduce){

    #tishMealDock #detailAdd{
        transition:none!important;
    }
}

</style>


<!-- TISH-CIRCULAR-STICKERS-V5039 -->

<style id="tish-circular-stickers-v5039">

html body.tish-product-page
#detailMedia #tishPaperStickers[data-circular-ready="1"]{

    position:absolute!important;

    inset:0!important;

    width:100%!important;
    height:100%!important;

    max-width:none!important;
    max-height:none!important;

    display:block!important;

    margin:0!important;
    padding:0!important;

    overflow:visible!important;
    overflow-x:visible!important;
    overflow-y:visible!important;

    scrollbar-width:none!important;

    background:none!important;
    border:0!important;
    box-shadow:none!important;

    transform:none!important;
    mask:none!important;
    -webkit-mask:none!important;

    pointer-events:none!important;

    z-index:8!important;
}

#detailMedia #tishPaperStickers::-webkit-scrollbar{

    display:none!important;
}

html body.tish-product-page
#detailMedia #tishPaperStickers
[data-circular-sticker="1"]{

    position:absolute!important;

    left:var(--sticker-x)!important;
    top:var(--sticker-y)!important;

    right:auto!important;
    bottom:auto!important;

    display:inline-flex!important;

    align-items:center!important;
    justify-content:center!important;

    width:max-content!important;
    max-width:var(--sticker-width,42%)!important;

    min-width:0!important;

    height:auto!important;
    min-height:24px!important;

    padding:5px 9px!important;
    margin:0!important;

    flex:none!important;
    gap:3px!important;

    box-sizing:border-box!important;

    transform:
        translate(-50%,-50%)
        rotate(var(--sticker-angle,0deg))!important;

    white-space:normal!important;
    text-align:center!important;

    overflow:visible!important;

    pointer-events:none!important;

    color:#412c20!important;

    font-size:var(--sticker-font,12px)!important;
    font-weight:900!important;
    line-height:1.25!important;
}

html body.tish-product-page
#detailMedia #tishPaperStickers
[data-circular-sticker="1"] :is(
    .tish-sticker-name,
    .tish-sticker-meta
){

    position:static!important;

    display:inline!important;

    width:auto!important;
    max-width:none!important;

    height:auto!important;

    overflow:visible!important;

    white-space:normal!important;
    text-overflow:clip!important;

    font-size:inherit!important;

    color:#412c20!important;

    -webkit-text-fill-color:#412c20!important;

    opacity:1!important;
    visibility:visible!important;
}

#detailMedia #tishPaperStickers
[data-circular-empty="1"]{

    display:none!important;
}

@media(max-width:600px){

    html body.tish-product-page
    #detailMedia #tishPaperStickers
    [data-circular-sticker="1"]{

        font-size:var(--sticker-font,10px)!important;

        min-height:19px!important;

        padding:4px 7px!important;
    }
}

</style>

<script id="tish-circular-stickers-js-v5039">
(function(){

    let layer = null;
    let observer = null;
    let resize = null;
    let pending = false;

    const patterns = {

        1: [
            [50,88,-5]
        ],

        2: [
            [26,79,-7],
            [74,88,6]
        ],

        3: [
            [50,14,-5],
            [25,80,7],
            [74,88,-6]
        ],

        4: [
            [48,14,-7],
            [80,36,8],
            [24,80,6],
            [72,88,-5]
        ],

        5: [
            [48,13,-5],
            [80,31,7],
            [22,57,-8],
            [26,84,5],
            [72,89,-6]
        ],

        6: [
            [33,15,-6],
            [70,17,6],
            [18,43,-8],
            [83,54,7],
            [26,84,5],
            [72,89,-5]
        ]

    };

    function setAttr(el,key,value){

        if(el.getAttribute(key)!==value){
            el.setAttribute(key,value);
        }
    }

    function setVar(el,key,value){

        if(el.style.getPropertyValue(key)!==value){
            el.style.setProperty(key,value);
        }
    }

    function schedule(){

        if(pending)return;

        pending=true;

        requestAnimationFrame(()=>{

            pending=false;

            layout();
        });
    }

    function layout(){

        if(!layer || !layer.isConnected)return;

        setAttr(
            layer,
            'data-circular-ready',
            '1'
        );

        const items=[];

        [...layer.children].forEach(el=>{

            const content =
                (el.textContent||'').trim();

            if(!content){

                setAttr(el,'data-circular-empty','1');

                return;
            }

            el.removeAttribute('data-circular-empty');

            setAttr(el,'data-circular-sticker','1');

            items.push(el);
        });

        const count=items.length;

        const mobile=window.innerWidth<=600;

        items.forEach((el,index)=>{

            let pos=patterns[count]?.[index];

            if(!pos){

                const angle=
                    -Math.PI/2+
                    index*2*Math.PI/count;

                pos=[
                    50+36*Math.cos(angle),
                    51+39*Math.sin(angle),
                    index%2===0?-5:5
                ];
            }

            const font=mobile
                ? (count>6?9:10)
                : (count>6?10:13);

            setVar(
                el,'--sticker-x',pos[0]+'%'
            );

            setVar(
                el,'--sticker-y',pos[1]+'%'
            );

            setVar(
                el,'--sticker-angle',pos[2]+'deg'
            );

            setVar(
                el,'--sticker-font',font+'px'
            );

            setVar(
                el,'--sticker-width',
                count>6?'30%':'42%'
            );
        });
    }

    function connect(){

        const next=document.querySelector(
            '#detailMedia #tishPaperStickers'
        );

        if(!next)return;

        if(next===layer){

            schedule();
            return;
        }

        observer?.disconnect();
        resize?.disconnect();

        layer=next;

        observer=new MutationObserver(schedule);

        observer.observe(layer,{

            childList:true,
            subtree:true,
            characterData:true

        });

        if(window.ResizeObserver){

            resize=new ResizeObserver(schedule);

            resize.observe(layer.parentElement);
        }

        schedule();
    }

    function start(){

        const media=document.getElementById(
            'detailMedia'
        );

        if(!media)return;

        connect();

        new MutationObserver(connect)
            .observe(media,{

                childList:true,
                subtree:true

            });

        window.addEventListener(
            'resize',schedule,
            {passive:true}
        );
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',start,
            {once:true}
        );

    }else{

        start();
    }

})();
</script>

<!-- TISH-CIRCULAR-STICKERS-V5039-END -->


@endif
