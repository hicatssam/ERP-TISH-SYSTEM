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

        <span>V50.79</span>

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


            {{-- TISH-ADDON-CENTER-FULL-EDIT-V5075 --}}
            @php($editableAddons = collect($imageAddon['products'])->filter(fn($row) => !empty($row['edit_modifier_id'])))
            <details class="tish-full-edit-v5075">
                <summary>تعديل / تعطيل / حذف حسب المنتج</summary>
                <p>اختر المنتج المرتبط. يتم التعديل من محرر الإضافة الحالي، مع الاحتفاظ بتاريخ الطلبات السابقة.</p>
                <div class="tish-full-edit-meta-v5075">
                    <span>المادة الخام #{{ $imageAddon['material_id'] }}</span>
                    <span>الاستهلاك: {{ $imageAddon['quantity'] }} {{ $imageAddon['unit'] }}</span>
                </div>
                @forelse($editableAddons as $editRow)
                    <div class="tish-full-edit-row-v5075">
                        <div>
                            <strong>{{ $editRow['name'] }}</strong>
                            <small>{{ $editRow['active'] ? 'مفعلة' : 'غير مفعلة' }} · {{ number_format((float)$editRow['price'],2) }} ₪</small>
                        </div>
                        <a href="{{ route('products.addons.edit', ['modifier'=>$editRow['edit_modifier_id']]) }}">تعديل البيانات</a>
                        {{-- TISH-ADDON-CONTROLS-V50783 --}}
                        @php($actionId = 'tish50783-'.$imageAddon['key'].'-'.$editRow['edit_modifier_id'])
                        <div class="tish-addon-actions-v5078">
                            <button type="submit" form="{{ $actionId }}-toggle">
                                {{ $editRow['active'] ? 'تعطيل لهذا المنتج' : 'إعادة التفعيل' }}
                            </button>
                            <details>
                                <summary>حذف من هذا المنتج</summary>
                                <small>الحذف غير متاح إذا استُخدمت النسخة في طلب سابق. يمكنك تعطيلها.</small>
                                <label><input type="checkbox" form="{{ $actionId }}-delete" name="confirm_delete" value="1" required> أؤكد الحذف</label>
                                <button type="submit" form="{{ $actionId }}-delete" class="tish-addon-delete-v5078">تأكيد الحذف</button>
                            </details>
                        </div>

                    </div>
                @empty
                    <p>لا توجد نسخة مؤهلة للتعديل المباشر. راجع محرر المنتج أو الروابط الحالية.</p>
                @endforelse
            </details>
                @if(!empty($imageAddon['token']) && collect($imageAddon['products'])->contains(fn($row) => !empty($row['active']) && empty($row['reason'])))
                    <div class="tish-addon-bulk-v5078 tish-bulk-visible-v50783">
                        <strong>تعطيل الإضافة من جميع المنتجات المؤهلة</strong>
                        <small>الروابط المستثناة أو التي تحتاج مراجعة تبقى دون تغيير.</small>
                        <label><input type="checkbox" name="confirmed" value="1" form="tish50783-{{ $imageAddon['key'] }}-bulk" required> أؤكد تعطيل الروابط المؤهلة</label>
                        <button type="submit" form="tish50783-{{ $imageAddon['key'] }}-bulk">تعطيل الكل المؤهل</button>
                    </div>
                @endif

        </article>

        @endforeach

    </div>

</div>


<style>
.tai-card .tish-full-edit-v5075{grid-column:1/-1;border:1px solid #e5d7dd;border-radius:8px;padding:10px;background:#fff}
.tish-full-edit-v5075 summary{cursor:pointer;font-weight:700;color:#801831}
.tish-full-edit-v5075 p{font-size:12px;color:#65565d;margin:8px 0}
.tish-full-edit-meta-v5075{display:flex;gap:8px;flex-wrap:wrap;font-size:12px;color:#65565d}
.tish-full-edit-row-v5075{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 0;border-top:1px solid #eee}
.tish-full-edit-row-v5075 strong,.tish-full-edit-row-v5075 small{display:block}
.tish-full-edit-row-v5075 a{display:inline-block;color:#801831;border:1px solid #801831;padding:6px 10px;border-radius:6px;text-decoration:none;white-space:nowrap;font-size:12px}
</style>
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


{{-- TISH-ADDON-CONTROLS-V50783: independent forms, outside card and settings forms --}}
@foreach($centralAddons as $formAddon)
    @foreach(collect($formAddon['products'])->filter(fn($row) => !empty($row['edit_modifier_id'])) as $formRow)
        @php($formId = 'tish50783-'.$formAddon['key'].'-'.$formRow['edit_modifier_id'])
        <form hidden id="{{ $formId }}-toggle" method="POST" action="{{ route('products.tish-addons.store', ['product'=>$formRow['id']]) }}">
            @csrf
            <input type="hidden" name="central_revision" value="1">
            <input type="hidden" name="modifier_id" value="{{ $formRow['edit_modifier_id'] }}">
            <input type="hidden" name="operation" value="{{ $formRow['active'] ? 'disable' : 'publish' }}">
            <input type="hidden" name="confirm_publish" value="1">
        </form>
        <form hidden id="{{ $formId }}-delete" method="POST" action="{{ route('products.tish-addons.store', ['product'=>$formRow['id']]) }}">
            @csrf
            <input type="hidden" name="central_revision" value="1">
            <input type="hidden" name="modifier_id" value="{{ $formRow['edit_modifier_id'] }}">
            <input type="hidden" name="operation" value="delete">
        </form>
    @endforeach
    @if(!empty($formAddon['token']) && collect($formAddon['products'])->contains(fn($row) => !empty($row['active']) && empty($row['reason'])))
        <form hidden id="tish50783-{{ $formAddon['key'] }}-bulk" method="POST" action="{{ route('products.addons.central.store') }}">
            @csrf
            <input type="hidden" name="family" value="{{ $formAddon['key'] }}">
            <input type="hidden" name="snapshot" value="{{ $formAddon['token'] }}">
        </form>
    @endif
@endforeach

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




{{-- TISH-MAIN-ADDON-CARDS-V5079 --}}
@php($tish5079Raw = \App\Models\Product::query()->where('is_raw_material',true)->where('is_active',true)->orderBy('name_ar')->get(['id','name','name_ar','unit'])->map(fn($p)=>['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'unit'=>$p->getRawOriginal('unit')])->values())
<style>
.ta86-card .tish5079-head{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
.ta86-card .tish5079-img{width:50px;height:50px;object-fit:contain;background:#faf5f6;border-radius:7px}
.ta86-card .tish5079-state{font-size:12px;font-weight:700;color:#267241}
.ta86-card .tish5079-state.off{color:#a52020}
.ta86-card .tish5079-controls{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
.ta86-card .tish5079-controls button{border:1px solid #d8bcc6;border-radius:7px;padding:8px 4px;background:#fff;color:#801831;font:inherit;font-size:12px;cursor:pointer}
.ta86-card .tish5079-controls button.danger{color:#a52020;border-color:#e2b2b2}
#tish5079-dialog{position:fixed!important;inset:0!important;margin:auto!important;height:fit-content;box-sizing:border-box;width:min(520px,94vw);max-height:88vh;overflow:auto;border:1px solid #d7bec8;border-radius:14px;padding:18px;color:#36262e;background:#fff;direction:rtl}
#tish5079-dialog::backdrop{background:#24121c88}
#tish5079-dialog form{display:grid;gap:10px}
#tish5079-dialog input:not([type=checkbox]),#tish5079-dialog select{box-sizing:border-box;width:100%;padding:8px;border:1px solid #d7bec8;border-radius:6px}
#tish5079-dialog label{display:block;font-size:13px}
#tish5079-dialog button{padding:10px;border:1px solid #801831;border-radius:7px;background:#801831;color:white;font:inherit;cursor:pointer}
#tish5079-dialog button.cancel{background:#fff;color:#801831}
#tish5079-dialog h3{margin:0;color:#801831}
#tish5079-dialog p{margin:0;font-size:13px;line-height:1.6}
.ta86 .tish5079-notice{padding:9px;background:#f7edf0;color:#801831;border-radius:7px}
</style>
<script>
;(()=>{
 'use strict';
 const families={{ \Illuminate\Support\Js::from($centralAddons) }};
 // TISH-ADDON-CONSISTENCY-V5081
 window.TishAddonFamiliesV5081=families.map(f=>({key:f.key,name:f.name,member_ids:f.member_ids||[]}));
 const materials={{ \Illuminate\Support\Js::from($tish5079Raw) }};
 const post={{ \Illuminate\Support\Js::from(route('products.addons.central.store')) }};
 const csrf={{ \Illuminate\Support\Js::from(csrf_token()) }};
 const message={{ \Illuminate\Support\Js::from(session('tish_addon_status','')) }};
 const errors={{ \Illuminate\Support\Js::from($errors->all()) }};
 const norm=s=>String(s??'').normalize('NFKC').replace(/[\u064B-\u065F\u0670\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/\s+/g,' ').trim().toLowerCase();
 const el=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n;};
 const eligible=f=>(f.products||[]).filter(p=>p.edit_modifier_id&&!p.reason);
 const dialog=el('dialog');dialog.id='tish5079-dialog';
 function hidden(form,name,value){const i=el('input');i.type='hidden';i.name=name;i.value=value;form.append(i);}
 function show(f,op){
   const rows=eligible(f),active=rows.filter(p=>p.active);
   const target=op==='card_disable'?active:op==='card_enable'?rows.filter(p=>!p.active):rows;
   if(!target.length)return;
   dialog.replaceChildren();
   const form=el('form');form.method='POST';form.action=post;
   // TISH-ADDON-DIALOG-V50791: this dialog already explicitly confirms scope.
   // Use the supported local opt-out; do not change global protection.
   form.dataset.confirmBypass='1';

   hidden(form,'_token',csrf);hidden(form,'family',f.key);hidden(form,'snapshot',f.token);hidden(form,'operation',op);
   const titles={card_disable:'تعطيل الإضافة',card_enable:'تفعيل النسخ الموجودة',card_delete:'حذف الإضافة',card_edit:'تعديل المعلومات المركزية'};
   form.append(el('h3','',titles[op]+' — '+f.name));
   form.append(el('p','','المادة #'+f.material_id+' · '+f.quantity+' '+f.unit));
   form.append(el('p','','النطاق: '+target.length+' نسخة مؤهلة في كامل الكتالوج (بغض النظر عن فلتر الصفحة). '+target.map(p=>p.name).join('، ')));
   if(f.excluded_active)form.append(el('p','','روابط نشطة مستثناة: '+f.excluded_active+'، لن تعدّل.'));
   if(op==='card_delete')form.append(el('p','','إذا ارتبطت أي نسخة بطلب سابق، يرفض النظام الحذف كله. لا تُحذف المواد الخام أو الطلبات.'));
   if(op==='card_enable'){
     form.append(el('p','','اختر المنتجات المراد تفعيلها. لن تتغير الروابط الأخرى.'));
     target.forEach(p=>{
       const l=el('label'),i=el('input');i.type='checkbox';i.name='enable_ids[]';i.value=p.edit_modifier_id;
       l.append(i,document.createTextNode(' '+p.name));form.append(l);
     });
   }
   if(op==='card_edit'){
     form.append(el('p','','اترك أي حقل فارغًا للحفاظ على قيمته لكل منتج. تغيير المادة يتطلب كمية جديدة بوحدة المخزون.'));
     const field=(label,name,type,placeholder,min,max,step)=>{
       const l=el('label','',label),i=el('input');i.name=name;i.type=type;i.placeholder=placeholder||'';
       if(min!==undefined)i.min=min;if(max!==undefined)i.max=max;if(step!==undefined)i.step=step;
       l.append(i);form.append(l);
     };
     field('الاسم العربي','card_name_ar','text',f.name);
     field('الاسم الإنجليزي','card_name','text','دون تغيير');
     field('سعر البيع ₪','card_price','number',String(f.source_price),0,10000,'.01');
     const l=el('label','','المادة الخام'),sel=el('select');sel.name='card_material';
     const first=el('option','','دون تغيير (#'+f.material_id+')');first.value='';sel.append(first);
     materials.forEach(m=>{const o=el('option','',m.name+' — '+(m.unit||'')+' (#'+m.id+')');o.value=m.id;sel.append(o);});
     l.append(sel);form.append(l);
     field('كمية الاستهلاك بوحدة المادة','card_quantity','number',String(f.quantity),'.001',10000,'.001');
     field('الحد الأقصى للكمية','card_max','number','دون تغيير',1,20,1);
     const c=el('label','','نوع الإضافة'),s=el('select');s.name='card_category';
     for(const [value,title] of [['','دون تغيير'],['auto','تصنيف تلقائي'],['addon','إضافة عادية'],['sauce','صوص']]){const o=el('option','',title);o.value=value;s.append(o);}
     c.append(s);form.append(c);
     const qty=form.elements.namedItem('card_quantity');
     sel.addEventListener('change',()=>{qty.required=!!sel.value;});
   }
   const label=el('label'),check=el('input');check.type='checkbox';check.name='confirmed';check.value='1';check.required=true;
   label.append(check,document.createTextNode(' أؤكد النطاق والتغييرات'));form.append(label);
   const submit=el('button','',titles[op]);submit.type='submit';
   const cancel=el('button','cancel','إلغاء');cancel.type='button';cancel.onclick=()=>dialog.close();
   form.append(submit,cancel);
   form.addEventListener('submit',event=>{
     if(op==='card_enable'&&!form.querySelector('input[name="enable_ids[]"]:checked')){
       event.preventDefault();alert('اختر منتجًا واحدًا على الأقل.');return;
     }
     if(!check.checked || !form.checkValidity() || form.dataset.tishSubmitting==='1'){
       event.preventDefault();return;
     }
     form.dataset.tishSubmitting='1';submit.disabled=true;
   });
   dialog.append(form);dialog.showModal();
 }
 function init(){
   if(!document.body||document.getElementById(dialog.id))return;
   document.body.append(dialog);
   const enhance=()=>{
     const panel=document.querySelector('.ta86');
     if(panel&&(message||errors.length)&&!panel.querySelector('.tish5079-notice')){
       const notice=el('div','tish5079-notice',errors.length?errors.join(' — '):message);notice.setAttribute('role','status');panel.prepend(notice);
     }
     document.querySelectorAll('.ta86-grid .ta86-card').forEach(card=>{
       if(card.dataset.tish5079)return;
       const title=card.querySelector('h4');if(!title)return;
       card.dataset.tish5079='1';
       const match=families.filter(f=>f.key===card.dataset.addonFamily);
       if(match.length!==1){
         card.append(el('small','ta86-warning','التحكم الجماعي يحتاج تعريفًا مركزيًا واحدًا مطابقًا؛ استخدم إدارة المنتجات.'));
         return;
       }
       const f=match[0],rows=eligible(f),active=rows.filter(p=>p.active).length;
       if(!rows.length)return;
       const info=el('div','tish5079-head');
       if(typeof f.image_path==='string'&&/^\/assets\/tish-paper\/builder\/[a-z0-9_.-]+\.(?:png|webp|jpe?g)$/i.test(f.image_path)){
         const img=el('img','tish5079-img');img.src=f.image_path;img.alt=f.name;img.loading='lazy';info.append(img);
       }
       const state=active===0?'معطلة':active===rows.length?'مفعلة':'مفعلة جزئيًا';
       info.append(el('span','tish5079-state '+(active?'':'off'),state+' · '+active+' من '+rows.length+' روابط مؤهلة'));
       if(f.excluded_active)info.append(el('small','ta86-warning','روابط مفعلة مستثناة: '+f.excluded_active));
       title.parentElement.after(info);
       const controls=el('div','tish5079-controls');
       const add=(op,label,cls)=>{const b=el('button',cls,label);b.type='button';b.onclick=()=>show(f,op);controls.append(b);};
       const safeAll=(f.member_ids||[]).every(id=>rows.some(p=>Number(p.edit_modifier_id)===Number(id)));
       if(safeAll)add('card_edit','تعديل');
       else card.append(el('small','ta86-warning','نسخ متعددة أو روابط تحتاج مراجعة؛ التعديل والحذف الجماعيان غير متاحين حتى مراجعتها من السجلات.'));
       if(active)add('card_disable','تعطيل');
       if(active<rows.length)add('card_enable','تفعيل');
       if(safeAll)add('card_delete','حذف','danger');
       card.append(controls);
     });
   };
   new MutationObserver(enhance).observe(document.body,{childList:true,subtree:true});
   enhance();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
</script>

@endif


<style>
.tai-card .tish-full-edit-row-v5075{flex-wrap:wrap}
.tai-card .tish-addon-actions-v5078{display:flex;align-items:flex-start;gap:6px;flex-wrap:wrap;width:100%}
.tai-card .tish-addon-actions-v5078 form,.tai-card .tish-addon-bulk-v5078 form{margin:0}
.tai-card .tish-addon-actions-v5078 button,.tai-card .tish-addon-bulk-v5078 button{width:auto;padding:6px 10px;margin:0;font-size:12px;background:#fff;color:#801831;border:1px solid #801831}
.tai-card .tish-addon-actions-v5078 summary{padding:6px;color:#a52020}
.tai-card .tish-addon-actions-v5078 details[open]{flex-basis:100%}
.tai-card .tish-addon-actions-v5078 details form,.tai-card .tish-addon-bulk-v5078 form{display:grid;gap:8px;padding:8px;background:#fff7f7;border-radius:6px}
.tai-card .tish-addon-actions-v5078 label,.tai-card .tish-addon-bulk-v5078 label{font-size:12px}
.tai-card .tish-addon-actions-v5078 .tish-addon-delete-v5078{background:#a52020;color:white}
.tai-card .tish-addon-bulk-v5078{grid-column:1/-1;margin-top:10px;border-top:1px solid #ead5db;padding-top:8px}
</style>


<style>
.tish-images-v253 .tish-bulk-visible-v50783{display:grid;gap:6px;grid-column:1/-1;background:#fff6f6;padding:10px;border:1px solid #d4a5ae;border-radius:8px}
.tish-images-v253 .tish-bulk-visible-v50783 strong{font-size:13px;color:#801831}
.tish-images-v253 .tish-bulk-visible-v50783 label,.tish-images-v253 .tish-addon-actions-v5078 label{display:flex;align-items:center;gap:6px;cursor:pointer}
.tish-images-v253 .tish-bulk-visible-v50783 button{background:#801831;color:#fff;width:100%}
.tish-images-v253 .tish-addon-actions-v5078 details[open]{display:grid;gap:6px}
.tish-images-v253 .tish-addon-actions-v5078 button{display:inline-block;visibility:visible;opacity:1}
</style>
