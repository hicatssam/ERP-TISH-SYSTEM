@extends('layouts.app')
@section('title','إدارة الإضافات')
@section('content')
{{-- TISH-ADDON-CONSISTENCY-V5081 --}}
<style>
.ac{display:grid;gap:16px}.ac-panel{border:1px solid var(--border,#ddd);background:var(--card-bg,transparent);padding:16px;border-radius:12px}.ac-flex{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.ac-table{width:100%;border-collapse:collapse}.ac-table td,.ac-table th{padding:12px;border-bottom:1px solid var(--border,#ddd);text-align:right;vertical-align:top}.ac-sub{opacity:.75;font-size:12px}.ac-img{width:55px;height:55px;object-fit:contain}.ac-btn{display:inline-block;margin:3px;padding:7px 12px;border-radius:8px;background:#8d153b;color:white!important;text-decoration:none}.ac-scroll{overflow:auto}.ac-input{padding:8px;border:1px solid var(--border,#ccc);border-radius:8px;background:transparent;color:inherit}
</style>
<div class="ac" dir="rtl">
<div class="page-actions"><div class="page-actions-title">إدارة الإضافات</div></div>

@include('admin.products.partials.menu-sections')

{{-- TISH-CENTRAL-ADDON-CREATE-V5085 --}}
@php
    $create5085=\App\Http\Controllers\Admin\TishCentralAddonLinksController::createPanelV5085();
    $old5085=old('operation')==='create_family';
    $picked5085=(array)old('create_products',[]);
@endphp
<style>
.ac .t5085-top{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.ac .t5085-top h2{font-size:18px;margin:0 0 5px}
.ac .t5085-top p{margin:0;color:#82717a;font-size:13px}
.ac .t5085-open{border:0;background:#98143c;color:#fff;border-radius:9px;padding:12px 19px;font:inherit;font-weight:700;cursor:pointer}
.ac #t5085-form{margin-top:16px;border-top:1px solid #e8dce1;padding-top:16px}
.ac .t5085-columns{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px}
.ac .t5085-section{min-width:0;border:1px solid #e9e0e4;border-radius:11px;padding:15px}
.ac .t5085-section h3{margin:0 0 13px;font-size:16px;color:#801831}
.ac .t5085-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.ac .t5085-field{display:flex;flex-direction:column;gap:6px;min-width:0;font-size:13px;font-weight:600}
.ac .t5085-wide{grid-column:1/-1}
.ac .t5085-field input,.ac .t5085-field select,.ac .t5085-search{box-sizing:border-box;width:100%;min-width:0;border:1px solid #dcd1d6;border-radius:8px;background:transparent;color:inherit;padding:10px;font:inherit}
.ac .t5085-help{font-size:12px;font-weight:400;color:#82717a;line-height:1.65}
.ac .t5085-picktools{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:9px 0}
.ac .t5085-light{border:1px solid #dfcdd5;background:transparent;color:#98143c;border-radius:7px;padding:7px 10px;font:inherit;font-size:12px;cursor:pointer}
.ac .t5085-list{max-height:345px;overflow:auto;display:grid;gap:6px;overscroll-behavior:contain}
.ac .t5085-product{display:flex;align-items:center;gap:10px;padding:9px 10px;border:1px solid #e6dde1;border-radius:8px;cursor:pointer;font-size:13px}
.ac .t5085-product:has(input:checked){border-color:#98143c;background:#98143c09}
.ac .t5085-product input{accent-color:#98143c;width:17px;height:17px;flex-shrink:0}
.ac .t5085-product small{display:block;color:#82717a;font-size:11px}
.ac .t5085-product[data-blocked="1"]{opacity:.6;cursor:not-allowed}
.ac .t5085-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:15px;padding-top:14px;border-top:1px solid #e9e0e4}
.ac .t5085-count{font-weight:700;color:#801831}
.ac .t5085-status{border-radius:8px;padding:10px 12px;margin-top:10px;background:#f8edf1;color:#801831}
.ac #t5085-form [hidden],.ac #t5085-form[hidden]{display:none!important}
.ac #t5085-form button:disabled{opacity:.55;cursor:not-allowed}
.ac #t5085-form :focus-visible,.ac .t5085-open:focus-visible{outline:2px solid #98143c;outline-offset:2px}
@media(max-width:850px){.ac .t5085-columns{grid-template-columns:1fr}.ac .t5085-list{max-height:290px}}
@media(max-width:480px){.ac .t5085-fields{grid-template-columns:1fr}.ac .t5085-open{width:100%}.ac .t5085-foot button{width:100%}}
</style>
<section class="ac-panel" id="t5085-create">
    <div class="t5085-top">
        <div><h2>إنشاء وربط الإضافات</h2><p>أنشئ الإضافة مرة واحدة، وحدد الوجبات التي تظهر معها.</p></div>
        <button type="button" class="t5085-open" id="t5085-toggle" aria-controls="t5085-form" aria-expanded="{{ $old5085?'true':'false' }}">+ إضافة جديدة</button>
    </div>
    @if(session('tish_addon_status'))
        <div class="t5085-status" role="status">{{ session('tish_addon_status') }}</div>
    @endif
    @if($old5085 && $errors->any())
        <div class="t5085-status" role="alert">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
    @endif

{{-- TISH-ADDON-SOURCE-SWITCH-V50881 --}}
<div id="t50881-source" hidden aria-label="مصدر الإضافة">
    <strong>اختر مصدر الإضافة</strong>
    <div class="t50881-choices">
        <button type="button" data-t50881="product" aria-pressed="false" aria-controls="t50881-product">
            <span>منتج موجود بالنظام</span><small>اختر من جميع الفئات، دون إعادة تعريف المنتج أو وصفته.</small>
        </button>
        <button type="button" data-t50881="raw" aria-pressed="false" aria-controls="t5085-form">
            <span>إضافة مخصصة</span><small>اسم وسعر ومادة خام وكمية استهلاك.</small>
        </button>
    </div>
</div>
<style>
.ac #t50881-source{margin:14px 0 10px;padding:12px;background:#faf6f8;border:1px solid #eadde3;border-radius:10px}
.ac #t50881-source[hidden],.ac .t5087-details[hidden]{display:none!important}
.ac .t50881-choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-top:8px}
.ac .t50881-choices button{display:flex;flex-direction:column;align-items:flex-start;gap:4px;text-align:start;min-width:0;padding:12px;border:1px solid #decfd5;background:white;color:#38232c;border-radius:9px;cursor:pointer;font:inherit}
.ac .t50881-choices button span{font-weight:700;font-size:14px}
.ac .t50881-choices button small{font-size:12px;color:#74616a;line-height:1.6}
.ac .t50881-choices button[aria-pressed=true]{border-color:#98143c;background:#fff2f6;box-shadow:inset 0 -2px #98143c}
.ac .t50881-choices button:disabled{opacity:.55;cursor:not-allowed}
.ac .t50881-choices button:focus-visible{outline:2px solid #98143c;outline-offset:2px}
.ac .t5087-details.t50881-managed{border:0!important;padding:0!important;margin-top:12px!important}
.ac .t5087-details.t50881-managed>summary{display:none!important}
@media(max-width:550px){.ac .t50881-choices{grid-template-columns:1fr}}
</style>

    <form id="t5085-form" method="POST" enctype="multipart/form-data" action="{{ route('products.addons.central.store') }}" data-confirm-bypass="1" @if(!$old5085) hidden @endif>
        @csrf
        <input type="hidden" name="operation" value="create_family">
        <div class="t5085-columns">
            <div class="t5085-section">
                <h3>1. معلومات الإضافة</h3>
                <div class="t5085-fields">
                    <label class="t5085-field">الاسم بالعربية<input name="create_name_ar" required maxlength="180" value="{{ old('create_name_ar') }}" placeholder="مثال: صوص الثوم"></label>
                    <label class="t5085-field">الاسم بالإنجليزية<input name="create_name" required maxlength="180" value="{{ old('create_name') }}" placeholder="Garlic sauce" dir="ltr"></label>
                    <label class="t5085-field">التصنيف<select name="create_category" required><option value="addon" @selected(old('create_category')==='addon')>إضافة عادية</option><option value="sauce" @selected(old('create_category')==='sauce')>صوص</option></select></label>
                    <label class="t5085-field">سعر البيع ₪<input type="number" name="create_price" min="0" max="10000" step=".01" required value="{{ old('create_price') }}" placeholder="0.00"></label>
                    <label class="t5085-field t5085-wide">المادة الخام<select name="create_raw" id="t5085-raw" required><option value="">اختر المادة الخام</option>@foreach($create5085['raw'] as $raw5085)<option value="{{ $raw5085['id'] }}" data-unit="{{ $raw5085['unit'] }}" @selected((string)old('create_raw')===(string)$raw5085['id'])>{{ $raw5085['name'] }} — {{ $raw5085['unit'] }}</option>@endforeach</select></label>
                    <label class="t5085-field">كمية الاستهلاك <span id="t5085-unit" class="t5085-help">بوحدة المخزون</span><input type="number" name="create_qty" min=".001" max="10000" step=".001" required value="{{ old('create_qty') }}" placeholder="0.050"><span class="t5085-help" id="t5085-qty-help">الكمية لكل وحدة من الإضافة، لا لكل وجبة.</span></label>
                    <label class="t5085-field">أقصى كمية لكل وجبة<input type="number" name="create_max" min="1" max="20" step="1" required value="{{ old('create_max',1) }}"></label>
                    <label class="t5085-field t5085-wide">صورة الإضافة (اختياري)<input type="file" name="create_image" accept="image/png,image/webp,image/jpeg"><span class="t5085-help">PNG / WebP / JPG حتى 2MB و1600×1600.</span></label>
                </div>
            </div>
            <div class="t5085-section">
                <h3>2. اختيار الوجبات</h3>
                <input class="t5085-search" id="t5085-search" type="search" placeholder="ابحث عن وجبة أو تصنيف" aria-label="البحث عن وجبة">
                <div class="t5085-picktools">
                    <button type="button" class="t5085-light" id="t5085-all">تحديد النتائج الظاهرة</button>
                    <button type="button" class="t5085-light" id="t5085-none">إلغاء التحديد</button>
                    <span class="t5085-count" id="t5085-count" aria-live="polite">0 محددة</span>
                </div>
                <div class="t5085-list" id="t5085-list">
                @forelse($create5085['products'] as $meal5085)
                    <label class="t5085-product" data-blocked="{{ $meal5085['reason']?'1':'0' }}" data-meal-category="{{ $meal5085['category'] }}" data-search="{{ $meal5085['name'].' '.$meal5085['category'] }}">
                        <input type="checkbox" name="create_products[]" value="{{ $meal5085['id'] }}" @checked(in_array((string)$meal5085['id'],array_map('strval',$picked5085),true)) @disabled((bool)$meal5085['reason'])>
                        <span>{{ $meal5085['name'] }}<small>{{ $meal5085['reason']?:$meal5085['category'] }}</small></span>
                    </label>
                @empty
                    <p class="t5085-help">لا توجد وجبات مؤهلة للربط.</p>
                @endforelse
                </div>
                <p class="t5085-help">تظهر الإضافة كخيار للزبون فقط في الوجبات المحددة. يمكنك تعديل الروابط والأسعار لاحقًا من بطاقة الإضافة.</p>
            </div>
        </div>
        <div class="t5085-foot">
            <label class="t5085-field">حالة الإنشاء
                <select name="create_state" required><option value="draft" @selected(old('create_state','draft')==='draft')>حفظ مسودة — لا تظهر للبيع</option><option value="publish" @selected(old('create_state')==='publish')>حفظ ونشر للوجبات المحددة</option></select>
            </label>
            <label style="font-size:13px"><input type="checkbox" name="create_confirmed" value="1" required> أؤكد المعلومات والوجبات المحددة</label>
            <button type="submit" class="t5085-open" id="t5085-submit">حفظ الإضافة</button>
        </div>
    </form>

{{-- TISH-LINKED-PRODUCTS-V5087 --}}
@php
 $linked5087=\App\Support\TishLinkedProductsV5087::admin(auth()->user());
 $linkedSnapshots5087=$linked5087['snapshots']??[];
 $linkedOld5087=old('operation')==='linked_product_save';
@endphp
@if($linked5087['ready'])
<details class="t5087-details" style="margin-top:12px;border:1px solid #e5dbe0;padding:12px;border-radius:10px" @if($linkedOld5087) open @endif>
 <summary style="cursor:pointer;font-weight:700;color:#98143c">+ ربط منتج موجود بالوجبات</summary>
 <p class="t5085-help">اختر من جميع الفئات. يُضاف المنتج الأصلي إلى السلة كبند مستقل بسعره الفعلي في الفرع؛ لا تُنسخ الوصفة أو المادة الخام.</p>
 @if($linkedOld5087&&$errors->any())<div class="t5085-status" role="alert">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>@endif
 <form id="t5087-form" method="POST" action="{{ route('products.addons.central.store') }}" data-confirm-bypass="1">
  @csrf
  <input type="hidden" name="operation" value="linked_product_save">
  <input type="hidden" name="linked_snapshot" id="t5087-snapshot">
  <div class="t5085-columns">
   <div class="t5085-section">
    <h3>1. اختيار المنتج الأصلي</h3>
    <div class="t5085-fields">
     <label class="t5085-field t5085-wide">الفئة<select id="t5087-category"><option value="">جميع الفئات</option>@foreach(collect($linked5087['products'])->pluck('category')->unique()->sort() as $cat5087)<option value="{{ $cat5087 }}">{{ $cat5087 }}</option>@endforeach</select></label>
     <label class="t5085-field t5085-wide">المنتج<select name="linked_source" id="t5087-source" required><option value="">اختر المنتج</option>@foreach($linked5087['products'] as $p5087)<option value="{{ $p5087['id'] }}" data-category="{{ $p5087['category'] }}" data-price="{{ $p5087['price'] }}" data-eligible="{{ $p5087['eligible']?'1':'0' }}" @selected((string)old('linked_source')===(string)$p5087['id'])>{{ $p5087['name'] }} — {{ $p5087['eligible']?'متاح':'غير منشور' }}</option>@endforeach</select></label>
     <div class="t5085-field t5085-wide" id="t5087-info" role="status">اختر منتجًا لعرض روابطه الحالية.</div>
     <label class="t5085-field t5085-wide">حالة الربط<select name="linked_mode" id="t5087-mode"><option value="publish" @selected(old('linked_mode')==='publish')>حفظ ونشر الروابط المحددة</option><option value="draft" @selected(old('linked_mode')==='draft')>حفظ مسودة جديدة</option><option value="disable" @selected(old('linked_mode')==='disable')>تعطيل الروابط المنشورة</option></select></label>
    </div>
    <p class="t5085-help">عند النشر تُستبدل قائمة الوجبات المنشورة لهذا المنتج فقط. المنتجات الأخرى والإضافات المخصصة لا تتغير.</p>
   </div>
   <div class="t5085-section">
    <h3>2. الوجبات التي يظهر معها</h3>
    <input id="t5087-search" type="search" class="t5085-search" placeholder="بحث بالاسم أو الفئة">
    <div class="t5085-picktools">
     <button type="button" class="t5085-light" id="t5087-all">تحديد الظاهرة</button>
     <button type="button" class="t5085-light" id="t5087-none">إلغاء التحديد</button>
     <span class="t5085-count" id="t5087-count" aria-live="polite"></span>
    </div>
    <div class="t5085-list" id="t5087-list">
     @foreach($linked5087['products'] as $p5087)
      <label class="t5085-product" data-id="{{ $p5087['id'] }}" data-eligible="{{ $p5087['eligible']?'1':'0' }}" data-meal-category="{{ $p5087['category'] }}" data-search="{{ $p5087['name'].' '.$p5087['category'] }}"><input type="checkbox" name="linked_parents[]" value="{{ $p5087['id'] }}" @disabled(!$p5087['eligible'])><span>{{ $p5087['name'] }}<small>{{ $p5087['category'] }} @if(!$p5087['eligible']) · غير منشور @endif</small></span></label>
     @endforeach
    </div>
   </div>
  </div>
  <div class="t5085-foot">
   <label><input type="checkbox" name="linked_confirmed" value="1" required> أؤكد اختيار المنتج والوجبات وحالة الربط</label>
   <button class="t5085-open" id="t5087-submit" type="submit">حفظ ربط المنتج</button>
  </div>
 </form>
 <div style="margin-top:12px">
  <strong>المنتجات التي لها روابط</strong>
  <div class="t5085-picktools" id="t5087-existing">
   @foreach($linked5087['products'] as $p5087)
    @if(isset($linked5087['links'][$p5087['id']]))
     <button type="button" class="t5085-light" data-edit="{{ $p5087['id'] }}">{{ $p5087['name'] }} · {{ collect($linked5087['links'][$p5087['id']])->where('state','active')->count() }} مفعلة</button>
    @endif
   @endforeach
  </div>
 </div>
</details>
<style>.ac .t5087-details[open]>summary{margin-bottom:10px}.ac #t5087-form [hidden]{display:none!important}.ac #t5087-form button:disabled{opacity:.5;cursor:not-allowed}.ac #t5087-form .t5085-product[hidden]{display:none!important}</style>
<script>
(()=>{
 const f=document.getElementById('t5087-form');if(!f)return;
 const links={{ \Illuminate\Support\Js::from($linked5087['links']) }};
 const tokens={{ \Illuminate\Support\Js::from($linkedSnapshots5087) }};
 const empty={{ \Illuminate\Support\Js::from(\App\Support\TishLinkedProductsV5087::snapshot([])) }};
 const old={{ \Illuminate\Support\Js::from($linkedOld5087 ? array_values((array)old('linked_parents',[])) : null) }};
 const source=document.getElementById('t5087-source'),cat=document.getElementById('t5087-category'),mode=document.getElementById('t5087-mode'),search=document.getElementById('t5087-search'),submit=document.getElementById('t5087-submit');
 const rows=[...f.querySelectorAll('.t5085-product')];
 const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا');
 const checked=()=>rows.map(r=>r.querySelector('input')).filter(i=>i.checked&&!i.disabled);
 function filter(){const q=norm(search.value);const cat=document.getElementById('t5087-meal-category')?.value||'';rows.forEach(r=>{r.hidden=r.dataset.id===source.value||!norm(r.dataset.search).includes(q)||!!cat&&r.dataset.mealCategory!==cat;});}
 function update(){const n=checked().length;document.getElementById('t5087-count').textContent=n+' وجبة محددة';const e=source.selectedOptions[0];submit.disabled=!source.value||f.dataset.submitting==='1'||(mode.value==='disable'?!(links[source.value]||[]).length:(!n||e?.dataset.eligible!=='1'));}
 function load(useOld=false){
   const rr=links[source.value]||[],ids=useOld&&old!==null?old.map(String):rr.filter(r=>r.state==='active'||r.state==='draft').map(r=>String(r.parent));
   rows.forEach(r=>{const i=r.querySelector('input');i.disabled=r.dataset.eligible!=='1'||r.dataset.id===source.value;i.checked=!i.disabled&&ids.includes(r.dataset.id);});
   document.getElementById('t5087-snapshot').value=tokens[source.value]||empty;
   const e=source.selectedOptions[0];document.getElementById('t5087-info').textContent=source.value?'السعر الأساسي: '+e.dataset.price+' ₪ · السعر الفعلي حسب الفرع · '+rr.filter(r=>r.state==='active').length+' رابط منشور':'اختر منتجًا لعرض روابطه الحالية.';
   filter();update();
 }
 cat.addEventListener('change',()=>{for(const o of source.options)o.hidden=!!o.value&&!!cat.value&&o.dataset.category!==cat.value;if(source.selectedOptions[0]?.hidden){source.value='';load();}});
 source.addEventListener('change',()=>load());search.addEventListener('input',filter);f.addEventListener('change',update);
 document.getElementById('t5087-all').onclick=()=>{rows.filter(r=>!r.hidden).forEach(r=>{const i=r.querySelector('input');if(!i.disabled)i.checked=true;});update();};
 document.getElementById('t5087-none').onclick=()=>{rows.forEach(r=>r.querySelector('input').checked=false);update();};
 document.getElementById('t5087-existing').addEventListener('click',e=>{const b=e.target.closest('[data-edit]');if(!b)return;cat.value='';for(const o of source.options)o.hidden=false;source.value=b.dataset.edit;mode.value='publish';load();source.focus();});
 f.addEventListener('submit',e=>{if(f.dataset.submitting==='1'||submit.disabled||!f.checkValidity()){e.preventDefault();return;}f.dataset.submitting='1';submit.disabled=true;submit.textContent='جاري الحفظ...';});
 document.getElementById('t5085-create').addEventListener('tish:edit-linked-v5090',e=>{
   cat.value='';for(const o of source.options)o.hidden=false;
   source.value=String(e.detail.id);mode.value='publish';search.value='';
   const categoryFilter=document.getElementById('t5087-meal-category');if(categoryFilter)categoryFilter.value='';
   load();
   if(e.detail.mode==='enable'){
     const ids=(links[source.value]||[]).filter(r=>['active','disabled','draft'].includes(r.state)).map(r=>String(r.parent));
     rows.forEach(r=>{const i=r.querySelector('input');i.checked=!i.disabled&&ids.includes(r.dataset.id);});update();
   }else if(!(links[source.value]||[]).some(r=>['active','draft'].includes(r.state))){
     const ids=(links[source.value]||[]).filter(r=>r.state==='disabled').map(r=>String(r.parent));
     rows.forEach(r=>{const i=r.querySelector('input');i.checked=!i.disabled&&ids.includes(r.dataset.id);});update();
   }
   f.querySelector('[name=linked_confirmed]').checked=false;
 });
 load(true);
})();
</script>
@endif

    <details style="margin-top:12px">
        <summary style="cursor:pointer;font-size:13px;color:#801831">محرر المنتج والنسخ الفردي</summary>
        <div class="ac-flex" style="margin-top:10px">
            <select id="ac-product" class="ac-input"><option value="">اختر المنتج</option>@foreach($products as $p)<option value="{{ route('products.edit',$p) }}">{{ $p->name_ar ?: $p->name }}</option>@endforeach</select>
            <a id="ac-open" class="ac-btn" href="{{ route('products.index') }}">فتح محرر المنتج</a>
        </div>
    </details>
</section>
<script>
(()=>{
 const form=document.getElementById('t5085-form'),toggle=document.getElementById('t5085-toggle');
 if(!form||!toggle)return;
 const list=[...form.querySelectorAll('.t5085-product')],count=document.getElementById('t5085-count');
 const raw=document.getElementById('t5085-raw'),unit=document.getElementById('t5085-unit'),help=document.getElementById('t5085-qty-help');
 const submit=document.getElementById('t5085-submit');
 const checkboxes=()=>list.map(r=>r.querySelector('input')).filter(i=>!i.disabled);
 const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').trim();
 const update=()=>{const n=checkboxes().filter(i=>i.checked).length;count.textContent=n+' وجبة محددة';submit.disabled=n===0||form.dataset.submitting==='1';};
 toggle.addEventListener('click',()=>{if(toggle.dataset.tishUnified==='1')return;form.hidden=!form.hidden;toggle.setAttribute('aria-expanded',String(!form.hidden));toggle.textContent=form.hidden?'+ إضافة جديدة':'إغلاق نموذج الإضافة';if(!form.hidden)form.querySelector('[name=create_name_ar]').focus();});
 if(!form.hidden)toggle.textContent='إغلاق نموذج الإضافة';
 document.getElementById('t5085-search').addEventListener('input',e=>{const q=norm(e.target.value);const cat=document.getElementById('t5085-meal-category')?.value||'';list.forEach(r=>r.hidden=(!norm(r.dataset.search).includes(q)||!!cat&&r.dataset.mealCategory!==cat));});
 document.getElementById('t5085-all').addEventListener('click',()=>{list.filter(r=>!r.hidden).forEach(r=>{const i=r.querySelector('input');if(!i.disabled)i.checked=true;});update();});
 document.getElementById('t5085-none').addEventListener('click',()=>{checkboxes().forEach(i=>i.checked=false);update();});
 form.addEventListener('change',update);
 function showUnit(){const u=raw.selectedOptions[0]?.dataset.unit||'';unit.textContent=u||'بوحدة المخزون';help.textContent=u==='kg'?'50 غرام = 0.050 كيلوغرام.':'الكمية لكل وحدة من الإضافة، لا لكل وجبة.';}
 raw.addEventListener('change',showUnit);showUnit();update();
 form.addEventListener('submit',e=>{if(form.dataset.submitting==='1'||!checkboxes().some(i=>i.checked)||!form.checkValidity()){e.preventDefault();return;}form.dataset.submitting='1';submit.disabled=true;submit.textContent='جاري الحفظ...';});
 document.getElementById('ac-product').addEventListener('change',function(){document.getElementById('ac-open').href=this.value||@json(route('products.index'));});
})();
</script>


<style>
/* TISH-ADDON-POPUP-V50882 */
.ac #t50882-dialog{box-sizing:border-box;position:fixed;inset:0;margin:auto;width:min(1080px,calc(100% - 32px));max-width:none;max-height:calc(100dvh - 32px);height:auto;padding:0;border:1px solid #e6d9df;border-radius:17px;background:var(--card-bg,#fff);color:inherit;box-shadow:0 24px 90px #24101d45;overflow:hidden}
.ac #t50882-dialog:not([open]){display:none!important}
.ac #t50882-dialog[open]{display:flex;flex-direction:column;animation:t50882-in .18s ease-out}
.ac #t50882-dialog::backdrop{background:rgba(32,17,26,.55);backdrop-filter:blur(2px)}
.ac .t50882-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex:none;padding:17px 22px;border-bottom:1px solid #eee2e8}
.ac .t50882-head h2{font-size:20px;line-height:1.4;margin:0 0 4px;color:inherit}
.ac .t50882-head p{margin:0;font-size:13px;color:#82717a;line-height:1.5}
.ac .t50882-close{display:grid;place-items:center;flex:none;width:36px;height:36px;border:1px solid #e7dbe1;border-radius:9px;background:transparent;color:inherit;font:inherit;font-size:24px;line-height:1;cursor:pointer}
.ac #t50882-dialog #t50881-source{flex:none;margin:12px 20px 0;padding:10px 12px}
.ac #t50882-dialog .t50881-choices button{padding:9px 13px}
.ac .t50882-body{min-height:0;overflow:auto;overscroll-behavior:contain;padding:12px 20px 0;scrollbar-gutter:stable}
.ac #t50882-dialog #t5085-form{margin:0;padding:0;border:0}
.ac #t50882-dialog .t5087-details{margin:0!important}
.ac #t50882-dialog .t5085-columns{gap:12px;align-items:start}
.ac #t50882-dialog .t5085-section{padding:14px;background:transparent}
.ac #t50882-dialog .t5085-fields{gap:10px}
.ac #t50882-dialog .t5085-field{font-size:13px}
.ac #t50882-dialog .t5085-field input,.ac #t50882-dialog .t5085-field select,.ac #t50882-dialog .t5085-search{min-height:40px;padding:9px 10px}
.ac #t50882-dialog .t5085-list{max-height:clamp(140px,37dvh,380px);gap:5px;scrollbar-gutter:stable}
.ac #t50882-dialog .t5085-product{padding:8px 10px;min-height:43px;line-height:1.4}
.ac #t50882-dialog .t5085-product[hidden]{display:none!important}
.ac #t50882-dialog .t5085-product:has(input:disabled){opacity:.55;cursor:not-allowed}
.ac .t50882-meal-filters{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px}
.ac .t50882-meal-filters select{min-height:40px;min-width:0;width:100%;padding:8px;border:1px solid #dcd1d6;border-radius:8px;background:transparent;color:inherit;font:inherit;font-size:13px}
.ac #t50882-dialog .t5085-foot{position:sticky;bottom:0;z-index:2;background:var(--card-bg,#fff);margin:12px -20px 0;padding:12px 20px;border-top:1px solid #e9dce3;box-shadow:0 -5px 13px #38232c08;gap:10px}
.ac #t50882-dialog .t5085-foot>label{font-size:12px}
.ac #t50882-dialog .t5085-foot .t5085-open{margin-inline-start:auto}
.ac .t50882-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.ac .t50882-cancel{border:1px solid #dccdd4;border-radius:8px;background:transparent;color:inherit;font:inherit;font-weight:600;min-height:40px;padding:8px 15px;cursor:pointer}
.ac #t50882-dialog .t5085-status{margin:0 0 10px}
.ac #t50882-dialog #t5087-info{padding:10px 12px;border-radius:8px;background:#faf3f6;color:#781b39;font-weight:600;line-height:1.6}
.ac #t50882-dialog :is(button,select,input):focus-visible{outline:2px solid #98143c;outline-offset:2px}
html.t50882-open{overflow:hidden}
@keyframes t50882-in{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:none}}
@media(max-width:850px){.ac #t50882-dialog .t5085-columns{grid-template-columns:1fr}.ac #t50882-dialog .t5085-list{max-height:245px}}
@media(max-width:550px){.ac #t50882-dialog{width:100%;max-height:100dvh;height:100dvh;border:0;border-radius:0}.ac .t50882-head{padding:12px 14px}.ac .t50882-head h2{font-size:17px}.ac #t50882-dialog #t50881-source{margin:9px 12px 0;padding:8px}.ac #t50882-dialog .t50881-choices{grid-template-columns:repeat(2,minmax(0,1fr))}.ac #t50882-dialog .t50881-choices button{padding:8px}.ac #t50882-dialog .t50881-choices small{font-size:10px}.ac .t50882-body{padding:10px 12px 0}.ac #t50882-dialog .t5085-foot{margin-inline:-12px;padding:10px 12px;padding-bottom:max(10px,env(safe-area-inset-bottom))}.ac #t50882-dialog .t5085-foot>label{width:100%}.ac .t50882-actions{width:100%;flex-wrap:nowrap}.ac #t50882-dialog .t50882-actions button{width:auto;flex:1}.ac .t50882-meal-filters{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.ac #t50882-dialog[open]{animation:none}}
</style>

<script>
(()=>{
 const root=document.getElementById('t5085-create');
 const toggle=document.getElementById('t5085-toggle');
 const chooser=document.getElementById('t50881-source');
 const raw=document.getElementById('t5085-form');
 const linked=root?.querySelector('.t5087-details');
 if(!root||!toggle||!chooser||!raw)return;
 const buttons=[...chooser.querySelectorAll('[data-t50881]')];
 const product=buttons.find(b=>b.dataset.t50881==='product');
 const initial=!raw.hidden?'raw':linked?.open?'product':null;
 if(!linked){product.disabled=true;product.title='جدول ربط المنتجات غير جاهز';}
 else{linked.id='t50881-product';linked.classList.add('t50881-managed');}
 toggle.dataset.tishUnified='1';
 const dialog=document.createElement('dialog');
 const native=typeof dialog.showModal==='function';
 let body=null,head=null,close=null,rawAlert=null;
 let mode=null,last=linked?'product':'raw';
 function el(tag,cls,text){const e=document.createElement(tag);if(cls)e.className=cls;if(text)e.textContent=text;return e;}
 const submitting=()=>[raw,linked?.querySelector('form')].some(f=>f?.dataset.submitting==='1');
 if(native){
   dialog.id='t50882-dialog';dialog.dir='rtl';dialog.setAttribute('aria-labelledby','t50882-title');
   head=el('header','t50882-head');const titleBox=el('div');
   const title=el('h2','','إضافة جديدة');title.id='t50882-title';
   titleBox.append(title,el('p','','اختر المصدر ثم حدد الوجبات المرتبطة.'));
   close=el('button','t50882-close','×');close.type='button';close.setAttribute('aria-label','إغلاق النافذة');
   head.append(titleBox,close);body=el('div','t50882-body');
   root.append(dialog);dialog.append(head,chooser,body);
   rawAlert=root.querySelector('.t5085-status[role="alert"]');
   if(rawAlert&&!linked?.contains(rawAlert))body.append(rawAlert);else rawAlert=null;
   body.append(raw);
   if(linked){
     const existing=linked.querySelector('#t5087-existing')?.parentElement;
     const form=linked.querySelector('form');
     if(existing&&form)linked.insertBefore(existing,form);
     body.append(linked);
   }
   toggle.setAttribute('aria-haspopup','dialog');
   toggle.setAttribute('aria-controls',dialog.id);
   close.addEventListener('click',()=>{if(!submitting())dialog.close();});
   dialog.addEventListener('cancel',e=>{if(submitting())e.preventDefault();});
   dialog.addEventListener('close',()=>{
      document.documentElement.classList.remove('t50882-open');
      mode=null;toggle.setAttribute('aria-expanded','false');toggle.textContent='+ إضافة جديدة';toggle.focus({preventScroll:true});
   });
   for(const f of [raw,linked?.querySelector('form')].filter(Boolean)){
     const foot=f.querySelector('.t5085-foot'),submit=foot?.querySelector('button[type="submit"]');
     if(!submit)continue;
     const actions=el('div','t50882-actions');
     const cancel=el('button','t50882-cancel','إغلاق');cancel.type='button';
     cancel.addEventListener('click',()=>{if(!submitting())dialog.close();});
     foot.append(actions);actions.append(cancel,submit);
   }
 }else toggle.setAttribute('aria-controls','t50881-source t5085-form'+(linked?' t50881-product':''));
 function show(next,focus=false){
   if(next==='product'&&!linked)next='raw';
   mode=next;
   if(next)last=next;
   chooser.hidden=!next;
   raw.hidden=next!=='raw';
   if(rawAlert)rawAlert.hidden=next!=='raw';
   if(linked){linked.hidden=next!=='product';linked.open=next==='product';}
   toggle.setAttribute('aria-expanded',String(!!next));
   toggle.textContent=native?'+ إضافة جديدة':next?'إغلاق نموذج الإضافة':'+ إضافة جديدة';
   buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.t50881===next)));
   if(native&&next&&!dialog.open){
     dialog.showModal();document.documentElement.classList.add('t50882-open');
   }else if(native&&!next&&dialog.open){dialog.close();}
   if(body&&next)body.scrollTop=0;
   if(focus&&next)(next==='product'?document.getElementById('t5087-category'):raw.querySelector('[name=create_name_ar]'))?.focus({preventScroll:true});
 }
 // Exact category filters complement existing text filtering and bulk selection.
 for(const prefix of ['t5085','t5087']){
   const search=document.getElementById(prefix+'-search'),list=document.getElementById(prefix+'-list');
   if(!search||!list)continue;
   const cats=[...new Set([...list.querySelectorAll('[data-meal-category]')].map(r=>r.dataset.mealCategory).filter(Boolean))].sort((a,b)=>a.localeCompare(b,'ar'));
   const wrap=el('div','t50882-meal-filters'),select=el('select');
   select.id=prefix+'-meal-category';select.setAttribute('aria-label','تصفية الوجبات حسب الفئة');
   for(const cat of ['',...cats]){const o=el('option','',cat||'كل فئات الوجبات');o.value=cat;select.append(o);}
   search.before(wrap);wrap.append(search,select);
   select.addEventListener('change',()=>search.dispatchEvent(new Event('input',{bubbles:true})));
 }
 toggle.addEventListener('click',()=>{if(!submitting())show(native?last:mode?null:last,true);});
 root.addEventListener('tish:edit-linked-v5090',()=>{if(!submitting())show('product',true);});
 buttons.forEach(b=>b.addEventListener('click',()=>{if(!submitting())show(b.dataset.t50881,true);}));
 show(initial);
})();
</script>



<details class="ac-panel t5086-filters" @if(request()->filled('q') || request()->filled('status') || request()->filled('location_id')) open @endif>
<summary>فلاتر متقدمة <span class="t5086-scope">الفرع وحالة الرابط والبحث في السجلات</span><span class="t5086-scope">{{ $addons->total() }} رابطًا في النطاق الحالي</span></summary>
<form method="GET" class="ac-flex"><input class="ac-input" name="q" value="{{ request('q') }}" placeholder="بحث عن إضافة أو منتج"><select class="ac-input" name="status"><option value="">جميع الحالات</option><option value="active" @selected(request('status')==='active')>مفعلة</option><option value="inactive" @selected(request('status')==='inactive')>غير مفعلة</option></select>@if($locations->isNotEmpty())<select class="ac-input" name="location_id">@foreach($locations as $l)<option value="{{ $l->id }}" @selected($location?->id==$l->id)>{{ $l->name_ar ?? $l->name ?? $l->id }}</option>@endforeach</select>@endif<button class="btn btn-primary">بحث</button><a href="{{ route('products.addons.index') }}">إعادة ضبط</a></form></details>
<div class="ac-panel ac-scroll"><table class="ac-table"><thead><tr><th>الإضافة</th><th>السعر ₪</th><th>المواد والاستهلاك</th>@if($location)<th>تكلفة المواد ₪</th><th>فرق السعر والتكلفة ₪</th>@endif<th>المنتج</th><th>الحالة</th><th>الإدارة</th></tr></thead><tbody>
@forelse($addons as $a)
@php($img=$a->configuration['tish_builder_layer']['image']??null)
<tr data-addon-id="{{ $a->id }}"><td>@if(is_string($img)&&str_starts_with($img,'/assets/tish-paper/builder/'))<img class="ac-img" src="{{ $img }}" alt="">@endif<div><strong>{{ $a->name_ar ?: $a->name }}</strong></div><div class="ac-sub">{{ $a->name }} · #{{ $a->id }}</div></td><td>{{ number_format((float)$a->price_delta,2) }}</td><td>@forelse($a->ingredientAdjustments as $adj)<div>{{ $adj->ingredientProduct?->name_ar ?: $adj->ingredientProduct?->name ?: 'مادة غير متوفرة' }}: {{ $adj->stockQuantityDelta() }} {{ $adj->ingredientProduct?->unit ?: $adj->unit_snapshot }}</div>@empty غير مرتبطة @endforelse</td>
@if($location)@php($cost=$estimates[$a->id]??null)<td>{{ $cost===null?'غير مكتملة':number_format($cost,4) }}</td><td>{{ $cost===null?'—':number_format((float)$a->price_delta-$cost,4) }}</td>@endif
<td>@foreach($a->group?->productLinks ?? [] as $link)<div>{{ $link->product?->name_ar ?: $link->product?->name ?? 'غير متوفر' }}</div>@endforeach</td><td>{{ $a->is_active?'مفعلة':(($a->configuration['tish_published']??false)?'معطلة':'غير مفعلة / مسودة') }}</td><td>@foreach($a->group?->productLinks ?? [] as $link)@if($link->product)<a class="ac-btn" href="{{ route('products.edit',$link->product) }}" >محرر المنتج</a><a class="ac-btn" href="{{ route('products.addons.edit',$a) }}">تعديل الإضافة</a>@endif @endforeach
@if($a->group?->productLinks->count()===1 && $a->group->productLinks->first()->product && $a->group->productLinks->first()->product_variant_id===null)
@if(!\Illuminate\Support\Facades\DB::table('order_item_modifiers')->where('modifier_id',$a->id)->exists())
<form data-central-addon-delete method="POST" action="{{ route('products.tish-addons.store',$a->group->productLinks->first()->product) }}" style="display:inline-block">
@csrf
<input type="hidden" name="operation" value="delete">
<input type="hidden" name="modifier_id" value="{{ $a->id }}">
<input type="hidden" name="confirm_delete" value="1">
<input type="hidden" name="central_revision" value="1">
<button type="submit" class="btn btn-outline" style="color:#b91c1c;border-color:#b91c1c;margin:3px">حذف</button>
</form>
@endif
@endif
</td></tr>
@empty<tr><td colspan="8">لا توجد إضافات مطابقة</td></tr>@endforelse
</tbody></table>
@include('admin.products.partials.tish-central-addon-links-v3')

{{-- TISH-UNIFIED-ADDON-CATALOG-V5090 --}}
<script>
window.TishUnifiedAddonsV5090={{ \Illuminate\Support\Js::from([
 'products'=>$linked5087['products']??[],
 'links'=>$linked5087['links']??[],
 'snapshots'=>$linked5087['snapshots']??[],
 'action'=>route('products.addons.central.store'),
 'csrf'=>csrf_token(),
 'q'=>(string)request('q',''),
 'status'=>(string)request('status',''),
]) }};
</script>
<style>
.ac .ta86-tools{grid-template-columns:minmax(0,1fr) minmax(125px,190px) minmax(120px,180px) auto!important}
.ac .t5090-kind{display:inline-block;width:fit-content;padding:4px 8px;border-radius:6px;background:#f7edf1;color:#801831;font-size:11px;font-weight:650}
.ac .t5090-kind.linked{background:#eef4f0;color:#285c40}
.ac .t5090-linked-controls{display:flex;flex-wrap:wrap;gap:5px;margin-top:auto;padding-top:8px;border-top:1px solid var(--border,#eee1e6)}
.ac .t5090-linked-controls button{flex:1 1 65px;min-height:36px;border:1px solid #d8bcc6;border-radius:7px;background:transparent;color:#801831;font:inherit;font-size:12px;cursor:pointer}
.ac .t5090-linked-controls button.danger{color:#a52020;border-color:#e2b2b2}
.ac .t5090-linked-controls button:disabled{opacity:.5;cursor:not-allowed}
.ac #t5090-confirm{width:min(460px,calc(100% - 28px));max-height:85dvh;overflow:auto;border:1px solid #e5d5dd;border-radius:14px;background:var(--card-bg,#fff);color:inherit;padding:20px;box-sizing:border-box}
.ac #t5090-confirm::backdrop{background:#24121c88}
.ac #t5090-confirm form{display:grid;gap:12px}
.ac #t5090-confirm h3,.ac #t5090-confirm p{margin:0;line-height:1.65}
.ac #t5090-confirm .t5090-confirm-buttons{display:flex;justify-content:flex-end;gap:8px}
.ac #t5090-confirm button{min-height:40px;padding:8px 14px;border:1px solid #d8bcc6;border-radius:8px;background:transparent;color:inherit;font:inherit;cursor:pointer}
.ac #t5090-confirm button[type=submit]{background:#98143c;color:#fff;border-color:#98143c}
.ac #t5090-confirm button:disabled{opacity:.5;cursor:not-allowed}
@media(max-width:850px){.ac .ta86-tools{grid-template-columns:1fr 1fr!important}.ac .ta86-tools input{grid-column:1/-1}}
@media(max-width:480px){.ac .ta86-tools{grid-template-columns:1fr!important}}
</style>

@include('admin.products.partials.tish-addons-catalog-v2')


<div style="margin-top:12px">{{ $addons->links() }}</div></div>
<div class="ac-panel ac-sub">التكلفة تقديرية للمواد فقط، وليست صافي الربح. تعديل ونشر ونسخ وتعطيل الإضافات يتم من محرر المنتج الحالي وفق ضوابطه. الإضافات المنشورة لا تعدل مباشرة.</div>
</div>
<style>

/* TISH-ADDON-DASHBOARD-UX-V5086 */
.ac{gap:10px!important;min-width:0}
.ac .page-actions{margin:0!important;padding:0!important;min-height:0!important}
.ac .page-actions-title{font-size:20px;line-height:1.4}
.ac #t5085-create{padding:13px 16px;border-radius:12px}
.ac #t5085-create .t5085-top h2{font-size:16px;margin:0 0 3px}
.ac #t5085-create .t5085-top p{font-size:12px}
.ac #t5085-create .t5085-open{padding:10px 16px;min-height:40px}
.ac #t5085-create>details{margin-top:7px!important}
.ac .t5086-filters{padding:0 13px;border-radius:10px}
.ac .t5086-filters>summary{cursor:pointer;display:flex;align-items:center;gap:10px;min-height:42px;font-weight:650;font-size:13px;list-style:none}
.ac .t5086-filters>summary::-webkit-details-marker{display:none}
.ac .t5086-filters>summary:after{content:'+';margin-inline-start:auto;font-size:19px;color:#98143c}
.ac .t5086-filters[open]>summary:after{content:'−'}
.ac .t5086-filters .ac-flex{padding:0 0 12px;gap:8px}
.ac .t5086-filters .ac-input{min-height:38px;font-size:13px;max-width:100%}
.ac .t5086-filters .ac-flex>input[name=q]{flex:1 1 180px;min-width:0}
.ac .t5086-scope{font-size:11px;font-weight:400;color:var(--text-muted,#82717a)}
.ac .ta86{padding:13px!important;border-radius:12px!important}
.ac .ta86-intro{margin:0 0 9px!important;padding:0!important}
.ac .ta86-intro h3{font-size:17px!important;margin:0 0 4px!important}
.ac .ta86-intro p{font-size:12px!important;margin:0!important;line-height:1.5}
.ac .ta86-stats{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px!important;margin:9px 0!important}
.ac .ta86-stat{display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:space-between!important;text-align:start!important;gap:7px!important;padding:10px 12px!important;min-height:54px!important;height:auto!important;border-radius:9px!important}
.ac .ta86-stat span{font-size:12px!important;line-height:1.4}
.ac .ta86-stat strong{font-size:24px!important;line-height:1!important;font-variant-numeric:tabular-nums}
.ac .ta86-stat[aria-pressed=true]{border-color:#98143c!important;box-shadow:inset 0 -2px #98143c}
.ac .ta86-tools{display:grid!important;grid-template-columns:minmax(0,1fr) minmax(130px,230px) auto;gap:8px!important;margin:9px 0!important}
.ac .ta86-tools .ta86-input,.ac .ta86-tools .ta86-secondary{width:100%;min-width:0;min-height:39px!important;padding:8px 10px!important;font-size:13px!important}
.ac .ta86-result{font-size:11px!important;margin:7px 0 10px!important;line-height:1.6}
.ac .ta86-grid{display:grid!important;grid-template-columns:repeat(auto-fill,minmax(min(100%,290px),1fr));gap:10px!important;align-items:stretch}
.ac .ta86-card{min-width:0;padding:12px!important;border-radius:11px!important;display:flex!important;flex-direction:column!important;gap:9px!important;box-shadow:0 1px 5px #38232c06;transition:border-color .15s ease,box-shadow .15s ease}
.ac .ta86-card:hover{border-color:#b8758a!important;box-shadow:0 3px 12px #38232c0b}
.ac .ta86-card-head{align-items:flex-start!important;gap:7px!important;margin:0!important}
.ac .ta86-card h4{font-size:16px!important;line-height:1.5!important;margin:0!important;overflow-wrap:anywhere}
.ac .ta86-count{font-size:11px!important;white-space:normal!important;line-height:1.5}
.ac .ta86-card .tish5079-head{gap:7px;min-height:26px}
.ac .ta86-card .tish5079-img{width:42px;height:42px;border-radius:7px}
.ac .ta86-card .tish5079-state{font-size:11px}
.ac .ta86-facts{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px!important;margin:0!important}
.ac .ta86-facts>div{min-width:0;padding:8px!important;border-radius:7px!important;overflow-wrap:anywhere}
.ac .ta86-facts>div:last-child{grid-column:1/-1}
.ac .ta86-facts span{font-size:11px!important}
.ac .ta86-facts strong{font-size:13px!important;line-height:1.5!important}
.ac .ta86-chips{display:flex!important;flex-wrap:wrap!important;gap:4px!important;margin:0!important}
.ac .ta86-chip{font-size:11px!important;padding:4px 7px!important;line-height:1.4!important;white-space:normal!important}
.ac .ta86-warning{font-size:11px!important;padding:6px 8px!important;border-radius:6px!important}
.ac .ta86-card-actions{margin-top:auto!important;gap:6px!important}
.ac .ta86-card-actions button{min-height:36px!important;font-size:12px!important}
.ac .ta86-card .tish5079-controls{display:flex;flex-wrap:wrap;gap:5px;padding-top:8px;border-top:1px solid var(--border,#eee1e6)}
.ac .ta86-card .tish5079-controls button{flex:1 1 65px;min-height:34px;font-size:12px}
.ac :is(button,a,input,select,summary):focus-visible{outline:2px solid #98143c;outline-offset:2px}
@media(max-width:850px){.ac .ta86-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.ac .ta86-tools{grid-template-columns:minmax(0,1fr) auto}.ac .ta86-tools input{grid-column:1/-1}}
@media(max-width:480px){.ac .ta86-grid,.ac .ta86-tools{grid-template-columns:1fr}.ac .ta86-stat{padding:8px!important}.ac .ta86-stat strong{font-size:20px!important}.ac .t5086-scope{display:none}.ac .t5086-filters .ac-flex>*{max-width:100%}}
@media(prefers-reduced-motion:reduce){.ac .ta86-card{transition:none}}

</style>

<style id="tish-addon-ux-v50901">
/* TISH-UNIFIED-ADDON-UX-V50901 */
.ac .ta86{--addon-accent:#98143c;--addon-line:#e8dfe3;--addon-muted:#74666c}
.ac .ta86-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,270px),1fr))!important;gap:12px!important;align-items:stretch!important}
.ac .ta86-card{padding:13px!important;gap:7px!important;border-radius:12px!important;min-height:0!important;height:auto!important}
.ac .ta86-card>.ta86-card-head{order:0;display:flex;align-items:center!important;justify-content:space-between;gap:8px}
.ac .ta86-card h4{font-size:16px!important;font-weight:750;line-height:1.5!important}
.ac .ta86-card .ta86-count{font-size:11px!important;color:var(--addon-muted);flex-shrink:0}
.ac .ta86-card>.t5090-kind{order:1;font-size:11px;padding:3px 7px}
.ac .ta86-card>.tish5079-head,.ac .ta86-card>.tish5079-state{order:2;min-height:0!important;line-height:1.55;margin:0!important}
.ac .ta86-card .tish5079-head{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ac .ta86-card .tish5079-img{width:34px;height:34px;border-radius:7px}
.ac .ta86-card .tish5079-state{font-size:12px!important;font-weight:650}
.ac .ta86-card>.ta86-facts{order:3;display:grid!important;grid-template-columns:1fr 1fr!important;gap:0!important;border:1px solid var(--addon-line);border-radius:9px;padding:0!important;min-height:0!important}
.ac .ta86-card>.ta86-facts>div{display:flex;flex-direction:column;justify-content:flex-start;gap:3px;border:0!important;box-shadow:none!important;background:transparent!important;padding:9px 10px!important;min-height:0!important;border-radius:0!important;margin:0!important}
.ac .ta86-card>.ta86-facts>div+div{border-inline-start:1px solid var(--addon-line)!important}
.ac .ta86-card>.ta86-facts>div:last-child:not(:nth-child(2)){grid-column:1/-1;border-inline-start:0!important;border-top:1px solid var(--addon-line)!important;flex-direction:row;align-items:baseline;justify-content:space-between;gap:9px}
.ac .ta86-card>.ta86-facts>div:last-child:nth-child(2){grid-column:auto!important}
.ac .ta86-card>.ta86-facts>div:first-child{grid-column:auto!important}
.ac .ta86-card>.ta86-facts>div>span{font-size:11px!important;color:var(--addon-muted);line-height:1.5}
.ac .ta86-card>.ta86-facts>div>strong{font-size:13px!important;line-height:1.5}
.ac .ta86-card>.ta86-facts>div:first-child>strong{font-size:19px!important;color:var(--addon-accent);font-variant-numeric:tabular-nums}
.ac .ta86-card>.t50901-meals{order:4;min-width:0;display:grid;gap:5px;margin:1px 0}
.ac .t50901-meal-head{display:flex;align-items:center;justify-content:space-between;gap:8px}
.ac .t50901-meal-head strong{font-size:12px;font-weight:650}
.ac .t50901-more{border:0;background:transparent;color:var(--addon-accent);font:inherit;font-size:12px;font-weight:650;cursor:pointer;min-height:30px;padding:3px 0;text-align:start}
.ac .ta86-card .ta86-chips{display:flex!important;gap:5px!important;flex-wrap:wrap!important;justify-content:flex-start;align-items:center;min-height:0!important}
.ac .ta86-card .ta86-chip{font-size:11px!important;padding:4px 7px!important;border-radius:6px!important;line-height:1.5!important}
.ac .ta86-card .ta86-chip[hidden],.ac .t50901-more[hidden]{display:none!important}
.ac .ta86-card>.ta86-warning{order:5;font-size:11px!important;line-height:1.5;padding:5px 8px!important;margin:0!important}
.ac .ta86-card>.ta86-card-actions{order:6;margin-top:auto!important;padding-top:3px;display:flex!important;gap:5px!important}
.ac .ta86-card>.ta86-card-actions .ta86-action{flex:1 1 auto}
.ac .ta86-card>.ta86-card-actions .ta86-secondary{flex:0 0 auto}
.ac .ta86-card>.tish5079-controls,.ac .ta86-card>.t5090-linked-controls{order:7;display:flex!important;flex-wrap:wrap;gap:5px!important;padding-top:7px!important;border-top:1px solid var(--addon-line)!important}
.ac .ta86-card>.t5090-linked-controls{margin-top:auto!important}
.ac .ta86-card>.tish5079-controls button,.ac .ta86-card>.t5090-linked-controls button{flex:1 1 65px;min-height:35px!important;font-size:12px!important;border-radius:7px!important;padding:6px 8px!important}
.ac .ta86-card>.t5090-linked-controls .t50901-primary{flex:1 0 100%;background:var(--addon-accent)!important;border-color:var(--addon-accent)!important;color:white!important;font-weight:650;min-height:37px!important}
.ac .ta86-card .ta86-action{background:var(--addon-accent)!important;border-color:var(--addon-accent)!important;color:white!important}
.ac .ta86-card :is(button,a):focus-visible{outline:2px solid var(--addon-accent);outline-offset:2px}
.ac .ta86-stat strong{font-size:25px!important}
.ac .ta86-result{line-height:1.6!important}
@media(max-width:600px){.ac .ta86-grid{grid-template-columns:1fr!important}.ac .ta86-card{padding:12px!important}.ac .ta86-card h4{font-size:15px!important}.ac .ta86-card>.tish5079-controls button,.ac .ta86-card>.t5090-linked-controls button{min-height:42px!important}}
</style>

@endsection
