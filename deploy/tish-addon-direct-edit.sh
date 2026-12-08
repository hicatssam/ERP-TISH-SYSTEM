#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
C=app/Http/Controllers/Admin/TishProductAddonController.php
V=resources/views/admin/products/addons-center.blade.php
E=resources/views/admin/products/addon-edit.blade.php
R=routes/web.php
L=resources/views/layouts/app.blade.php
B=$(mktemp -d /root/tish-addon-edit-XXXXXXXX)
for f in "$C" "$V" "$R" "$L"; do test -f "$f"; mkdir -p "$B/$(dirname "$f")"; cp -a "$f" "$B/$f"; done
test ! -e "$E"
rollback(){ trap - ERR; set +e; for f in "$C" "$V" "$R" "$L"; do cp -a "$B/$f" "$f"; done; rm -f "$E"; sudo -u user php artisan route:cache; sudo -u user php artisan view:clear; echo "ROLLBACK: $B"; exit 1; }
trap rollback ERR
python3 - <<'PY'
from pathlib import Path
import re
p=Path('app/Http/Controllers/Admin/TishProductAddonController.php')
s=p.read_text()
# Only central-editor requests use revision behavior; existing workflow remains unchanged.
old="""self::reject(
                            'لا يمكن تعديل إضافة سبق نشرها. عطّلها وأنشئ إضافة جديدة للحفاظ على الطلبات السابقة.'
                        );"""
if s.count(old)!=1: raise SystemExit('Unexpected published guard')
s=s.replace(old,"""if (!$request->boolean('central_revision')) {
                            self::reject('لا يمكن تعديل إضافة سبق نشرها. استخدم إدارة الإضافات.');
                        }""")
anchor="$config=$item?->configuration ?? [];"
if s.count(anchor)!=1: raise SystemExit('Unexpected configuration anchor')
s=s.replace(anchor,"""$revision = $item && $request->boolean('central_revision') && (
                        $item->is_active || ($item->configuration['tish_published'] ?? false)
                        || DB::table('order_item_modifiers')->where('modifier_id',$item->id)->exists()
                    );
                    $previous = $revision ? $item : null;
                    if ($revision && $group->modifiers()->count() >= 50) {
                        self::reject('وصلت المجموعة إلى حد الإضافات. راجع المسؤول.');
                    }
                    $config=$item?->configuration ?? [];
                    if ($revision) {
                        $config['tish_revision_of'] = $previous->id;
                    }""")
old="""'is_active'=>false,
                        'configuration'=>$config,"""
if s.count(old)!=1: raise SystemExit('Unexpected values anchor')
s=s.replace(old,"""'is_active'=>$revision ? (bool)$previous->is_active : false,
                        'configuration'=>$config,""")
old="""if ($item) {

                        $item->update($values);"""
if s.count(old)!=1: raise SystemExit('Unexpected save anchor')
s=s.replace(old,"""if ($revision) {
                        $item = $group->modifiers()->create($values + [
                            'code'=>'TISH-'.Str::uuid(),
                            'sort_order'=>$previous->sort_order,
                        ]);
                        $previous->update(['is_active'=>false]);
                    } elseif ($item) {

                        $item->update($values);""")
# convert only explicit grams from central form, before existing validation
anchor="$v=$request->validate(["
if s.count(anchor)!=1: raise SystemExit('Unexpected validation anchor')
s=s.replace(anchor,"""if ($request->boolean('central_revision') && $request->input('quantity_input_unit') === 'g') {
                        $rawForConversion = Product::query()->findOrFail($request->integer('ingredient_product_id'));
                        $request->validate(['quantity_delta'=>'required|numeric|min:1|max:10000000|decimal:0,0']);
                        if ($rawForConversion->getRawOriginal('unit') !== 'kg') {
                            self::reject('الغرام متاح فقط للمادة المخزنة بالكيلو.');
                        }
                        $request->merge(['quantity_delta'=>number_format((float)$request->input('quantity_delta')/1000,3,'.','')]);
                    }
                    $v=$request->validate([""")
# redirect centrally only after successful save
anchor="""return redirect()
            ->route('products.edit',$product)
            ->with(
                'tish_addon_status',
                'تم حفظ إعداد الإضافة.'
            );"""
if s.count(anchor)!=1: raise SystemExit('Unexpected redirect anchor')
s=s.replace(anchor,"""return redirect()
            ->route($request->boolean('central_revision') ? 'products.addons.index' : 'products.edit',
                $request->boolean('central_revision') ? [] : $product)
            ->with('tish_addon_status','تم حفظ إعداد الإضافة.');""")
p.write_text(s)
p=Path('routes/web.php');s=p.read_text()
if 'products.addons.edit' in s: raise SystemExit('Edit route already exists')
s+=r"""
Route::get('/product-addons/{modifier}/edit', function (\Illuminate\Http\Request $request, \App\Models\Modifier $modifier) {
    abort_unless($request->user()?->isAdmin() && $request->user()->can('products.update'),403);
    $modifier->load(['group.productLinks.product','ingredientAdjustments.ingredientProduct']);
    $links=$modifier->group?->productLinks ?? collect();
    abort_unless($links->count()===1 && $links->first()->product && $links->first()->product_variant_id===null,409);
    $product=$links->first()->product;
    $adjustments=$modifier->ingredientAdjustments;
    abort_unless($adjustments->count()===1 && $adjustments->first()->ingredientProduct,409);
    $raws=\App\Models\Product::query()->where('is_raw_material',true)->where('is_active',true)->orderBy('name_ar')->get();
    return view('admin.products.addon-edit',compact('modifier','product','raws'));
})->middleware(['auth','location.scope','password.changed','can:products.update'])->name('products.addons.edit');
"""
p.write_text(s)
p=Path('resources/views/admin/products/addons-center.blade.php');s=p.read_text()
anchor='>فتح المحرر</a>'
if s.count(anchor)!=1: raise SystemExit('Unexpected center link')
s=s.replace(anchor,''' >محرر المنتج</a><a class="ac-btn" href="{{ route('products.addons.edit',$a) }}">تعديل الإضافة</a>''')
p.write_text(s)
p=Path('resources/views/layouts/app.blade.php');s=p.read_text()
s=s.replace("request()->routeIs('products.*') ? 'active' : ''","(request()->routeIs('products.*') && !request()->routeIs('products.addons.*')) ? 'active' : ''")
s=s.replace("request()->routeIs('products.addons.index') ? 'active' : ''","request()->routeIs('products.addons.*') ? 'active' : ''")
p.write_text(s)
PY
cat > "$E" <<'BLADE'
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
BLADE
chown user:user "$E"
php -l "$C"
php -l "$R"
sudo -u user php artisan route:cache
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
sudo -u user php artisan route:list --path=product-addons
trap - ERR
echo "SUCCESS: ADDON EDIT DEPLOYED | BACKUP: $B"
