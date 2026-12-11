@if(auth()->user()?->isAdmin() && auth()->user()?->can('products.update'))
@php($centralAddons = \App\Http\Controllers\Admin\TishCentralAddonLinksController::panel())
<section class="tcad-panel" data-old-family="{{ old('family', '') }}" dir="rtl" aria-labelledby="tcad-title">
    <div class="tcad-header">
        <div><h3 id="tcad-title">الربط المركزي للإضافات</h3><p>اختر المنتجات المطلوبة وحدد سعرها عند الحاجة. الحفظ يطبق على الكتالوج العام.</p></div>
        
        {{-- TISH-SUPPLY-CENTER-BUTTON-V21.1 --}}
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">

            <a href="{{ route('tish.supply-center.index') }}"
               style="display:inline-flex;align-items:center;
               padding:10px 16px;background:#801831;color:#fff;
               border-radius:9px;text-decoration:none;
               font-weight:700;white-space:nowrap">
                الربط المركزي للمستلزمات
            </a>

            <span class="tcad-chip">{{ count($centralAddons) }} تعريفات حسب الاسم والمادة</span>
        </div>

    </div>


    
{{-- TISH-ADDON-IMAGE-CARDS-V25.3 / TISH-UNIFIED-ADDON-CENTER-V25.4 --}}

@if(count($centralAddons))

<div class="tish-images-v253">

    <div class="tai-header">

        <div>
            <h3>الإدارة المركزية للإضافات</h3>
            <p>
                تحكم بصورة الإضافة وسعرها والمنتجات المرتبطة بها
                من البطاقة نفسها.
            </p>
        </div>

        <span>V25.4</span>

    </div>

    <div class="tai-grid">

        @foreach($centralAddons as $imageAddon)

        <article class="tai-card"
            data-tish-image-family="{{ $imageAddon['key'] }}">

            <div class="tai-preview">

                <img
                    data-tish-image-preview
                    alt="{{ $imageAddon['name'] }}"
                    @if(!empty($imageAddon['image_path']))
                        src="{{ url($imageAddon['image_path']) }}"
                    @else
                        hidden
                    @endif
                >

                <span data-tish-image-empty
                    @if(!empty($imageAddon['image_path']))
                        hidden
                    @endif
                >
                    لا توجد صورة
                </span>

            </div>

            <div class="tai-name">
                {{ $imageAddon['name'] }}
            </div>

            <div class="tai-meta">

                <strong>
                    {{ number_format((float)$imageAddon['source_price'],2) }} ₪
                </strong>

                <span>
                    {{ collect($imageAddon['products'])->where('active',true)->count() }}
                    منتجات مرتبطة
                </span>

            </div>

            <div class="tai-status">

                {{ !empty($imageAddon['image_path'])
                    ? 'صورة محفوظة'
                    : 'لم ترفع صورة بعد' }}

            </div>

            <label class="tai-label"
                for="tai-file-{{ $imageAddon['key'] }}">
                اختيار صورة
            </label>

            <input
                id="tai-file-{{ $imageAddon['key'] }}"
                type="file"
                name="central_image"
                form="tai-form-{{ $imageAddon['key'] }}"
                accept="image/png,image/webp,image/jpeg"
                data-tish-image-file
                required
            >

            <small data-tish-image-message>
                PNG / WebP / JPG — 2 MB
            </small>

            <div class="tai-actions">

            <button
                type="submit"
                form="tai-form-{{ $imageAddon['key'] }}"
                data-tish-image-save
                data-addon-name="{{ $imageAddon['name'] }}"
                onclick="return confirm('حفظ صورة: '+this.dataset.addonName+'؟')"
            >
                حفظ الصورة
            </button>

            <button type="button"
                class="tai-manage"
                data-tish-manage-family="{{ $imageAddon['key'] }}"
                aria-expanded="false"
                hidden>

                الربط والأسعار

            </button>

            </div>

        </article>

        @endforeach

    </div>

</div>

<style>

.tish-images-v253{
    margin:16px 0;
    padding:18px;
    border:1px solid #e5d7dd;
    background:#fff;
    border-radius:14px;
}

.tish-images-v253 .tai-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    margin-bottom:16px;
}

.tish-images-v253 .tai-header h3{
    color:#801831;
    font-size:18px;
    margin:0 0 6px;
}

.tish-images-v253 .tai-header p{
    color:#82747b;
    font-size:13px;
    margin:0;
}

.tish-images-v253 .tai-header>span{
    color:#801831;
    background:#f7edf0;
    border-radius:6px;
    padding:5px 8px;
    font-size:12px;
}

.tish-images-v253 .tai-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:12px;
}

.tish-images-v253 .tai-card{
    display:flex;
    flex-direction:column;
    gap:9px;
    min-width:0;
    border:1px solid #e5d7dd;
    border-radius:12px;
    padding:12px;
    background:#fff;
}

.tish-images-v253 .tai-preview{
    height:125px;
    background:#faf7f8;
    border:1px dashed #e1d3d9;
    border-radius:8px;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
    color:#92848b;
    font-size:13px;
}

.tish-images-v253 .tai-preview img{
    width:100%;
    height:100%;
    object-fit:contain;
}

.tish-images-v253 [hidden]{
    display:none!important;
}

.tish-images-v253 .tai-name{
    font-weight:700;
    color:#38232d;
    min-height:24px;
}

.tish-images-v253 .tai-status{
    color:#82747b;
    font-size:12px;
}

.tish-images-v253 .tai-label{
    font-size:12px;
    font-weight:600;
}

.tish-images-v253 input[type=file]{
    box-sizing:border-box;
    width:100%;
    min-width:0;
    border:1px solid #e1d3d9;
    border-radius:7px;
    padding:7px;
    font-size:11px;
}

.tish-images-v253 small{
    font-size:11px;
    color:#82747b;
    overflow-wrap:anywhere;
}

.tish-images-v253 button{
    background:#801831;
    border:0;
    color:white;
    border-radius:8px;
    padding:10px;
    font-weight:700;
    cursor:pointer;
    width:100%;
    margin-top:auto;
}

@media(max-width:900px){
    .tish-images-v253 .tai-grid{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:520px){
    .tish-images-v253 .tai-grid{
        grid-template-columns:1fr;
    }
}



/* TISH V25.4 compact addon cards */

.tish-images-v253{
    padding:12px;
    margin:10px 0;
}

.tish-images-v253 .tai-grid{
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:10px;
}

.tish-images-v253 .tai-card{
    display:grid;
    grid-template-columns:82px minmax(0,1fr);
    gap:7px 12px;
    padding:12px;
    align-items:center;
}

.tish-images-v253 .tai-preview{
    grid-column:1;
    grid-row:1 / span 3;
    height:82px;
    width:82px;
    align-self:start;
    font-size:10px;
}

.tish-images-v253 .tai-name,
.tish-images-v253 .tai-meta,
.tish-images-v253 .tai-status{
    grid-column:2;
    min-height:0;
}

.tish-images-v253 .tai-name{
    font-size:14px;
}

.tish-images-v253 .tai-meta{
    display:flex;
    align-items:center;
    gap:8px;
    flex-wrap:wrap;
    font-size:11px;
    color:#82747b;
}

.tish-images-v253 .tai-meta strong{
    color:#801831;
    font-size:13px;
}

.tish-images-v253 .tai-label,
.tish-images-v253 input[type=file],
.tish-images-v253 small,
.tish-images-v253 .tai-actions{
    grid-column:1 / -1;
}

.tish-images-v253 .tai-actions{
    display:flex;
    gap:7px;
    align-items:stretch;
}

.tish-images-v253 .tai-actions button{
    margin:0;
    flex:1;
    width:auto;
    padding:8px;
    font-size:12px;
}

.tish-images-v253 .tai-actions .tai-manage{
    background:#fff;
    color:#801831;
    border:1px solid #801831;
}

.tish-images-v253 .tai-actions
.tai-manage[aria-expanded=true]{
    background:#801831;
    color:#fff;
}

.tish-images-v253 .tai-card.tai-selected{
    border-color:#801831;
    background:#fffafb;
}

.tai-settings-title{
    display:flex;
    align-items:center;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:10px;
    margin:14px 0;
    padding:12px;
    background:#f7edf0;
    border-radius:8px;
    color:#801831;
}

.tai-settings-title[hidden],
[data-tish-legacy-selector][hidden]{
    display:none!important;
}

.tai-settings-title button{
    border:1px solid #801831;
    border-radius:6px;
    background:white;
    color:#801831;
    padding:7px 12px;
    cursor:pointer;
}

.tcad-panel > .tcad-header{
    position:sticky;
    top:0;
    background:white;
    z-index:5;
}

@media(max-width:680px){
    .tish-images-v253 .tai-grid{
        grid-template-columns:1fr;
    }
}


</style>

<script>
(function(){

    // Every preview belongs only to its own card.
    // No shared select, image element, or family variable.

    const panels=document.querySelectorAll(
        '.tish-images-v253'
    );

    panels.forEach(panel=>{

        if(panel.dataset.taiReady)return;

        panel.dataset.taiReady='1';

        panel.querySelectorAll('.tai-card').forEach(card=>{

            const input=card.querySelector(
                '[data-tish-image-file]'
            );

            const preview=card.querySelector(
                '[data-tish-image-preview]'
            );

            const empty=card.querySelector(
                '[data-tish-image-empty]'
            );

            const message=card.querySelector(
                '[data-tish-image-message]'
            );

            const saved=preview.getAttribute('src')||'';

            let temporary=null;

            input.addEventListener('change',()=>{

                if(temporary){
                    URL.revokeObjectURL(temporary);
                    temporary=null;
                }

                const file=input.files[0];

                if(!file){

                    preview.hidden=!saved;
                    empty.hidden=!!saved;

                    if(saved){
                        preview.src=saved;
                    }else{
                        preview.removeAttribute('src');
                    }

                    message.textContent=
                        'PNG / WebP / JPG — 2 MB';

                    return;
                }

                if(file.size>2*1024*1024){

                    input.value='';

                    preview.hidden=!saved;
                    empty.hidden=!!saved;

                    if(saved){
                        preview.src=saved;
                    }else{
                        preview.removeAttribute('src');
                    }

                    message.textContent=
                        'حجم الصورة أكبر من 2 MB';

                    return;
                }

                temporary=URL.createObjectURL(file);

                preview.src=temporary;
                preview.hidden=false;
                empty.hidden=true;

                message.textContent=
                    'صورة جديدة — لم تحفظ بعد';

            });

        });

    });

})();
</script>

@endif


    @if($errors->any())
        <div class="tcad-alert" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif
    @if(session('tish_addon_status'))
        <div class="tcad-success" role="status">{{ session('tish_addon_status') }}</div>
    @endif
    <div class="tcad-select" data-tish-legacy-selector><label for="tcad-family">اختر الإضافة</label><select id="tcad-family" class="form-control">
        <option value="">اختر من المكتبة الحالية</option>
        @foreach($centralAddons as $family)
            <option value="{{ $family['key'] }}">{{ $family['name'] }} — {{ number_format((float)$family['source_price'],2) }} ₪ — {{ rtrim(rtrim(number_format((float)$family['quantity'],6,'.',''),'0'),'.') }} {{ $family['unit'] }}</option>
        @endforeach
    </select></div>
    <div class="tai-settings-title"
        id="tai-settings-title"
        hidden>
        <strong data-tish-settings-name></strong>
        <button type="button"
            data-tish-close-settings>
            العودة إلى الإضافات
        </button>
    </div>

    @foreach($centralAddons as $family)
        <form class="tcad-form" data-family="{{ $family['key'] }}" data-family-name="{{ $family['name'] }}" method="POST" action="{{ route('products.addons.central.store') }}" hidden>
            @csrf
            <input type="hidden" name="family" value="{{ $family['key'] }}">
            <input type="hidden" name="snapshot" value="{{ $family['token'] }}">
            <div class="tcad-header"><div><h4>{{ $family['name'] }}</h4><p>المادة #{{ $family['material_id'] }} · {{ number_format((float)$family['source_price'],2) }} ₪ (سعر مرجعي)</p></div><strong class="tcad-count" aria-live="polite"></strong></div>
            @if($family['excluded_active'])
                <p class="tcad-alert">{{ $family['excluded_active'] }} روابط مفعلة على منتجات غير مؤهلة هنا؛ تبقى دون تغيير.</p>
            @endif
            <div class="tcad-tools">
                <input type="search" class="form-control tcad-search" placeholder="بحث عن منتج أو فئة" aria-label="بحث عن منتج أو فئة">
                <button type="button" class="tcad-btn" data-select="all">تحديد النتائج الظاهرة</button>
                <button type="button" class="tcad-btn" data-select="none">إلغاء تحديد النتائج</button>
            </div>
            <div class="tcad-products">
                @foreach($family['products'] as $product)
                    <label class="tcad-product" data-search="{{ $product['name'] }} {{ $product['category'] }}" data-category="{{ $product['category'] }}" data-existing="{{ $product['price'] !== null ? '1' : '0' }}">
                        <input type="checkbox" name="products[]" value="{{ $product['id'] }}" data-original="{{ $product['active'] ? '1' : '0' }}" @checked($product['active']) @disabled($product['reason'])>
                        <span class="tcad-product-copy"><strong>{{ $product['name'] }}</strong><small>{{ $product['category'] }}</small>
                        @if($product['reason'])<small class="tcad-alert">{{ $product['reason'] }}</small>@endif</span>
                        <span class="tcad-product-price">{{ $product['price'] !== null ? number_format((float)$product['price'],2).' ₪' : 'رابط جديد' }}</span>
                    </label>
                @endforeach
            </div>
            <div class="tcad-price"><label><input type="checkbox" name="sync_price" value="1" class="tcad-sync"> توحيد سعر البيع للمنتجات المحددة</label>
                <input type="number" name="price" min="0" max="10000" step="0.01" value="{{ number_format((float)$family['source_price'],2,'.','') }}" class="form-control tcad-price-input" disabled aria-label="سعر البيع الجديد">
                <small>بدون التحديد، تبقى الأسعار الحالية. تعديل سعر إضافة منشورة ينشئ نسخة جديدة ويحفظ القديمة.</small>
            </div>
            <div class="tcad-review" aria-live="polite"></div>
            <label class="tcad-confirm"><input type="checkbox" name="confirmed" value="1" required> أوافق على التغييرات العامة؛ قد تتطلب السلات المفتوحة إعادة اختيار الإضافات.</label>
            <div class="tcad-footer"><button type="submit" class="tcad-primary" disabled>حفظ روابط المنتجات</button><small>الطلبات السابقة محفوظة؛ التوفر يُفحص عند الطلب.</small></div>
        </form>
    @endforeach
</section>

{{-- Independent image upload forms --}}

@foreach($centralAddons as $imageAddon)

<form
    hidden
    id="tai-form-{{ $imageAddon['key'] }}"
    method="POST"
    action="{{ route('products.addons.central.store') }}"
    enctype="multipart/form-data"
    data-tish-independent-image-form
>
    @csrf

    <input type="hidden"
        name="operation"
        value="central_image">

    <input type="hidden"
        name="image_family"
        value="{{ $imageAddon['key'] }}:{{ $imageAddon['image_token'] }}">

</form>

@endforeach


<link rel="stylesheet" href="{{ asset('assets/css/admin/tish-central-addon-links-v3.css') }}?v=6">
<script defer src="{{ asset('assets/js/admin/tish-central-addon-links-v3.js') }}?v=6"></script>


<script>
(function(){

    function initialize(){

        const select=document.getElementById(
            'tcad-family'
        );

        const wrapper=document.querySelector(
            '[data-tish-legacy-selector]'
        );

        const buttons=Array.from(
            document.querySelectorAll(
                '[data-tish-manage-family]'
            )
        );

        const heading=document.getElementById(
            'tai-settings-title'
        );

        if(!select||!wrapper||!buttons.length||!heading){
            return;
        }

        if(select.dataset.tishUnifiedReady)return;

        const options=new Set(
            Array.from(select.options)
                .map(option=>option.value)
        );

        function findForm(key){

            return Array.from(
                document.querySelectorAll(
                    'form.tcad-form'
                )
            ).find(
                form=>form.dataset.family===key
            );
        }

        // Do not hide the original selector if any
        // addon cannot be resolved to its own form.

        if(!buttons.every(button=>
            options.has(button.dataset.tishManageFamily)
            && findForm(button.dataset.tishManageFamily)
        )){
            return;
        }

        select.dataset.tishUnifiedReady='1';

        let current=null;

        function updateSelection(){

            const key=select.value;

            const form=key ? findForm(key) : null;

            buttons.forEach(button=>{

                const selected=
                    button.dataset.tishManageFamily===key;

                button.setAttribute(
                    'aria-expanded',
                    String(selected)
                );

                button.closest('.tai-card')
                    ?.classList.toggle(
                        'tai-selected',
                        selected
                    );

            });

            heading.hidden=!form;

            if(form){

                heading.querySelector(
                    '[data-tish-settings-name]'
                ).textContent=
                    'إعدادات: '+form.dataset.familyName;
            }
        }

        function choose(key){

            // Preserve original link management
            // JavaScript and its validation.

            select.value=key;

            select.dispatchEvent(
                new Event('change',{
                    bubbles:true
                })
            );

            updateSelection();
        }

        select.addEventListener(
            'change',
            updateSelection
        );

        buttons.forEach(button=>{

            button.hidden=false;

            button.addEventListener('click',()=>{

                current=button;

                const key=button.dataset.tishManageFamily;

                choose(key);

                requestAnimationFrame(()=>{

                    const form=findForm(key);

                    if(!form||
                        form.hidden||
                        !form.getClientRects().length){

                        // Compatibility fallback.

                        wrapper.hidden=false;

                        wrapper.scrollIntoView({
                            block:'nearest',
                            behavior:'smooth'
                        });

                        return;
                    }

                    heading.scrollIntoView({
                        block:'start',
                        behavior:'smooth'
                    });

                });

            });

        });

        heading.querySelector(
            '[data-tish-close-settings]'
        ).addEventListener('click',()=>{

            choose('');

            if(current){

                current.closest('.tai-card')
                    ?.scrollIntoView({
                        block:'center',
                        behavior:'smooth'
                    });
            }

        });

        wrapper.hidden=true;

        updateSelection();
    }

    if(document.readyState==='complete'){

        initialize();

    }else{

        window.addEventListener(
            'load',
            initialize,
            {once:true}
        );
    }

})();
</script>



@endif
