@extends('layouts.app')
@section('title','تعديل الإضافة')
@section('content')
@php
$a=$modifier->ingredientAdjustments->first();
$layer=$modifier->configuration['tish_builder_layer']??[];
@endphp
<div dir="rtl" style="max-width:850px;margin:auto;padding:20px">
<h2>تعديل {{ $modifier->name_ar ?: $modifier->name }}</h2>
<p>{{ $product->name_ar }} — {{ $modifier->is_active?'مفعلة':'معطلة' }}</p>
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form method="POST" action="{{ route('products.tish-addons.store',$product) }}" enctype="multipart/form-data" style="display:grid;gap:14px">
@csrf
<input type="hidden" name="operation" value="save">
<input type="hidden" name="central_revision" value="1">
<input type="hidden" name="modifier_id" value="{{ $modifier->id }}">
<label>الاسم العربي<input class="form-input" name="name_ar" required maxlength="180" value="{{ old('name_ar',$modifier->name_ar) }}"></label>
<label>الاسم الإنجليزي<input class="form-input" name="name" required maxlength="180" value="{{ old('name',$modifier->name) }}"></label>
<label>سعر البيع ₪<input class="form-input" type="number" name="price_delta" min="0" max="10000" step=".01" required value="{{ old('price_delta',number_format((float)$modifier->price_delta,2,'.','')) }}"></label>
<label>الحد الأقصى للكمية<input class="form-input" type="number" name="max_quantity" min="1" max="20" required value="{{ old('max_quantity',$modifier->max_quantity) }}"></label>
<label>المادة الخام<select class="form-input" name="ingredient_product_id" id="ac-raw" required>@foreach($raws as $raw)<option data-unit="{{ $raw->unit }}" value="{{ $raw->id }}" @selected(old('ingredient_product_id',$a->ingredient_product_id)==$raw->id)>{{ $raw->name_ar ?: $raw->name }} — {{ $raw->unit }}</option>@endforeach</select></label>
<label>وحدة الإدخال<select class="form-input" name="quantity_input_unit" id="ac-unit"><option value="stock">وحدة المخزون</option><option value="g" @selected(old('quantity_input_unit')==='g')>غرام (للكيلو فقط)</option></select></label>
<label>كمية الاستهلاك لكل إضافة<input class="form-input" type="number" name="quantity_delta" min=".001" step=".001" required value="{{ old('quantity_delta',$a->stockQuantityDelta()) }}"></label>
<p>مثال: 90 غرام = 0.090 كيلو. اختر الوحدة قبل إدخال الرقم.</p>
@if(!empty($layer['image']) && str_starts_with($layer['image'],'/assets/tish-paper/builder/'))<img src="{{ $layer['image'] }}" alt="" style="width:100px;object-fit:contain">@endif
<label>تغيير صورة الطبقة (اختياري)<input type="file" name="layer" accept="image/png,image/webp"></label>
@foreach(['x'=>0,'y'=>0,'width'=>100,'height'=>100] as $key=>$default)
<input type="hidden" name="{{ $key }}" value="{{ old($key,$layer[$key]??$default) }}">
@endforeach
<p>الإضافة المنشورة تستبدل بإصدار جديد تلقائياً مع حفظ النسخة القديمة للطلبات السابقة. حالة التفعيل لا تتغير.</p>
<button class="btn btn-primary" type="submit">حفظ التعديلات</button>
<a href="{{ route('products.addons.index') }}">إلغاء والعودة</a>
</form>
<script>
const raw=document.getElementById('ac-raw'), unit=document.getElementById('ac-unit');
function sync(){const kg=raw.selectedOptions[0]?.dataset.unit==='kg';unit.options[1].disabled=!kg;if(!kg)unit.value='stock';}
raw.addEventListener('change',sync);sync();
</script>
</div>
@endsection
