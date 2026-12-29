@php
$inlineActor=auth()->user();
$inlineGroups=collect();
if($inlineActor && $inlineActor->isAdmin() && $inlineActor->can('products.update')){
    $inlineGroups=\App\Models\ProductModifierGroup::query()->where('product_id',$product->id)->whereNull('product_variant_id')->with(['group.productLinks','group.modifiers.ingredientAdjustments.ingredientProduct'])->get()->filter(fn($link)=>$link->group && $link->group->productLinks->count()===1);
}
$inlineItems=$inlineGroups->flatMap(fn($link)=>$link->group->modifiers)->filter(fn($m)=>empty($m->configuration['tish_replaced_by']) && !$inlineGroups->flatMap(fn($l)=>$l->group->modifiers)->contains(fn($candidate)=>(int)($candidate->configuration['tish_revision_of']??0)===(int)$m->id) && $m->ingredientAdjustments->count()===1 && $m->ingredientAdjustments->first()->ingredientProduct)->unique('id');
$inlineRaw=$inlineItems->isNotEmpty()?\App\Models\Product::query()->where('is_raw_material',true)->where('is_active',true)->orderBy('name_ar')->get():collect();
@endphp
@if($inlineItems->isNotEmpty())
<div id="tish-inline-addon-fallback" class="card" style="max-width:1000px;margin:16px 0;padding:16px" dir="rtl">
<h3>تعديل الإضافات الحالية</h3>
@if($errors->any() && old('product_inline'))<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@foreach($inlineItems as $inlineModifier)
@php
$inlineAdj=$inlineModifier->ingredientAdjustments->first();
$inlineLayer=$inlineModifier->configuration['tish_builder_layer']??[];
$inlineOld=(bool)old('product_inline') && (int)old('modifier_id')===$inlineModifier->id;
$inlineValue=fn($key,$default)=>$inlineOld?old($key,$default):$default;
@endphp
<details data-tish-inline-id="{{ $inlineModifier->id }}" style="border:1px solid var(--border,#ddd);border-radius:10px;padding:12px;margin:10px 0" @if($inlineOld) open @endif>
<summary style="cursor:pointer;font-weight:700;color:#8d153b">تعديل {{ $inlineModifier->name_ar ?: $inlineModifier->name }}</summary>
<form method="POST" action="{{ route('products.tish-addons.store',$product) }}" enctype="multipart/form-data" style="display:grid;gap:12px;margin-top:12px">
@csrf
<input type="hidden" name="operation" value="save">
<input type="hidden" name="central_revision" value="1">
<input type="hidden" name="product_inline" value="1">
<input type="hidden" name="modifier_id" value="{{ $inlineModifier->id }}">
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
<label>الاسم العربي<input class="form-input" name="name_ar" required maxlength="180" value="{{ $inlineValue('name_ar',$inlineModifier->name_ar) }}"></label>
<label>الاسم الإنجليزي<input class="form-input" name="name" required maxlength="180" value="{{ $inlineValue('name',$inlineModifier->name) }}"></label>
<label>سعر البيع ₪<input class="form-input" type="number" name="price_delta" min="0" max="10000" step=".01" required value="{{ $inlineValue('price_delta',number_format((float)$inlineModifier->price_delta,2,'.','')) }}"></label>
<label>أقصى كمية<input class="form-input" type="number" name="max_quantity" min="1" max="20" required value="{{ $inlineValue('max_quantity',$inlineModifier->max_quantity) }}"></label>
<label>المادة الخام<select class="form-input" name="ingredient_product_id" required onchange="const f=this.form;f.quantity_input_unit.options[1].disabled=this.selectedOptions[0].dataset.unit!=='kg';f.quantity_input_unit.value='stock';f.quantity_delta.value=''"><option value="">اختر المادة الخام</option>@foreach($inlineRaw as $raw)<option data-unit="{{ $raw->unit }}" value="{{ $raw->id }}" @selected($inlineValue('ingredient_product_id',$inlineAdj->ingredient_product_id)==$raw->id)>{{ $raw->name_ar ?: $raw->name }} — {{ \App\Support\StockUnit::label($raw->unit) }}</option>@endforeach</select></label>
<label>وحدة الإدخال<select class="form-input" name="quantity_input_unit" onchange="this.form.quantity_delta.value=''"><option value="stock">وحدة المخزون</option><option value="g" @selected($inlineValue('quantity_input_unit','stock')==='g') @disabled($inlineAdj->ingredientProduct?->unit!=='kg')>غرام (للكيلو)</option></select></label>
<label>الكمية المستهلكة<input class="form-input" type="number" name="quantity_delta" min=".001" step=".001" required value="{{ $inlineValue('quantity_delta',$inlineAdj->stockQuantityDelta()) }}"></label>
<label>تغيير صورة الإضافة<input type="file" name="layer" accept="image/png,image/webp"></label>
</div>
@foreach(['x'=>0,'y'=>0,'width'=>100,'height'=>100] as $inlineKey=>$inlineDefault)
<input type="hidden" name="{{ $inlineKey }}" value="{{ $inlineLayer[$inlineKey]??$inlineDefault }}">
@endforeach
@if($inlineAdj->ingredientProduct?->unit==='kg' && $inlineAdj->stockQuantityDelta()>10)<p style="color:#b45309">راجع الكمية الحالية: {{ $inlineAdj->stockQuantityDelta() }} كغ. إذا كانت المقصودة بالغرام اختر غرام وأدخل الرقم الصحيح.</p>@endif
<small>حالة التفعيل الحالية محفوظة. عند تعديل إضافة منشورة تحفظ نسخة سابقة داخلياً لحماية الطلبات.</small>
<div style="display:flex;gap:8px"><button class="btn btn-primary" type="submit">حفظ التعديلات</button><button class="btn btn-outline" type="button" onclick="this.closest('details').open=false">إلغاء</button></div>
</form>
</details>
@endforeach
</div>
<script>
(function(){
 const box=document.getElementById('tish-inline-addon-fallback');
 if(!box)return;
 const forms=Array.from(document.querySelectorAll('form')).filter(f=>!box.contains(f));
 for(const details of Array.from(box.querySelectorAll('details[data-tish-inline-id]'))){
   const id=details.dataset.tishInlineId;
   const f=forms.find(f=>{
     const input=f.querySelector('input[name="modifier_id"]');
     const op=f.querySelector('input[name="operation"]');
     return input && input.value===id && op && ['publish','disable'].includes(op.value) && f.action===details.querySelector('form').action;
   });
   if(f && !f.parentElement.closest('form')) f.insertAdjacentElement('afterend',details);
 }
 if(!box.querySelector('details') && !box.querySelector('[role="alert"]'))box.hidden=true;
})();
</script>
@endif
