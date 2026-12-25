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
@include('customer-menu.partials.meta-description', ['description' => $product['description'] ?? ''])
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'item-classic'])
@include('customer-menu.partials.pwa-head')


{{-- TISH-UNIFIED-CARD-V12 --}}


<script defer src="/assets/js/customer-menu/tish-compact-price-v15.js?v=153"></script>


<!-- TISH-SMART-MEAL-V5050 -->
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'gallery'])
@include('customer-menu.partials.css', ['bundle' => 'beef-rail'])
@include('customer-menu.partials.css', ['bundle' => 'beef-rail-2'])
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])
@include('customer-menu.partials.css', ['bundle' => 'builder'])
@include('customer-menu.partials.css', ['bundle' => 'meal-builder'])
@include('customer-menu.partials.css', ['bundle' => 'item-classic-2'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
@include('customer-menu.partials.css', ['bundle' => 'item-classic-3'])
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
          <img src="{{ $addOn['cutout_image'] ?: $addOn['image_small'] }}" data-fallback="{{ $addOn['cutout_image'] ? $addOn['image'] : '' }}" alt="{{ $addOn['name'] }}" loading="lazy" onerror="if(this.dataset.fallback){const f=this.dataset.fallback;this.dataset.fallback='';this.src=f;}else{this.style.display='none';}">
         @else
          <span class="tish-addon-placeholder"><i class="fa-solid fa-utensils" aria-hidden="true"></i></span>
         @endif
        </a>
        <div class="tish-addon-info">
         <span class="tish-addon-type">{{ $addOn['category'] }}</span>
         <strong>{{ $addOn['name'] }}</strong>
         <div class="tish-addon-actions">
          <span class="tish-addon-price">{{ str_replace('.00', '', number_format($addOn['price'], 2, '.', '')) }} {{ $menuCurrencySymbol }}</span>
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
    <div class="detail-price" id="detailPrice">{{ str_replace('.00', '', number_format($product['price'], 2)) }} {{ $menuCurrencySymbol }}</div>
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

<script src="{{ asset('assets/js/customer-menu/tish-product-circle-card-v8.js') }}?v=51034"></script>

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

@include('customer-menu.partials.menu-back')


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




{{-- TISH-FIXED-MEAL-V500-START --}}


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


{{-- TISH-PAPER-NAV-V503-START --}}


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


{{-- TISH-MOBILE-UX-V5031-END --}}


<!-- TISH-CIRCULAR-STICKERS-V5039 -->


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
