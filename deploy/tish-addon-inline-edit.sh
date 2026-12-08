#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
C=app/Http/Controllers/Admin/TishProductAddonController.php
V=resources/views/admin/products/addons-center.blade.php
E=resources/views/admin/products/partials/tish-addon-inline.blade.php
A=app/Http/Controllers/Admin/TishAddonCenterController.php
R=routes/web.php
L=resources/views/layouts/app.blade.php
B=$(mktemp -d /root/tish-addon-edit-XXXXXXXX)
for f in "$C" "$V" "$R" "$L" "$A"; do test -f "$f"; mkdir -p "$B/$(dirname "$f")"; cp -a "$f" "$B/$f"; done
test ! -e "$E"
rollback(){ trap - ERR; set +e; for f in "$C" "$V" "$R" "$L" "$A"; do cp -a "$B/$f" "$f"; done; rm -f "$E"; sudo -u user php artisan route:cache; sudo -u user php artisan view:clear; echo "ROLLBACK: $B"; exit 1; }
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
                        if (!empty($config['tish_replaced_by'])) self::reject('هذه نسخة قديمة. حدّث الصفحة.');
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
                        $oldConfig = $previous->configuration ?? [];
                        $oldConfig['tish_replaced_by'] = $item->id;
                        $previous->update(['is_active'=>false,'configuration'=>$oldConfig]);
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

p=Path('app/Http/Controllers/Admin/TishAddonCenterController.php');s=p.read_text()
anchor="$q=Modifier::with("
if s.count(anchor)!=1: raise SystemExit('Unexpected center query')
s=s.replace(anchor,"$q=Modifier::whereNull('configuration->tish_replaced_by')->with(")
anchor="return view('admin.products.addons-center',compact('addons','locations','location','estimates','products'));"
if s.count(anchor)!=1: raise SystemExit('Unexpected center view')
s=s.replace(anchor,"""$raws=Product::query()->where('is_raw_material',true)->where('is_active',true)->orderBy('name_ar')->get();
  return view('admin.products.addons-center',compact('addons','locations','location','estimates','products','raws'));""")
p.write_text(s)
p=Path('resources/views/admin/products/addons-center.blade.php');s=p.read_text()
anchor='>فتح المحرر</a>'
if s.count(anchor)!=1: raise SystemExit('Unexpected center link')
s=s.replace(anchor,'''>محرر المنتج</a>@if($a->group?->productLinks->count()===1 && $link->product_variant_id===null && $a->ingredientAdjustments->count()===1)<button type="button" class="ac-btn" onclick="document.getElementById('ac-edit-{{ $a->id }}').hidden=!document.getElementById('ac-edit-{{ $a->id }}').hidden">تعديل</button>@endif''')
anchor='@empty<tr><td colspan="8">'
if s.count(anchor)!=1: raise SystemExit('Unexpected table end')
s=s.replace(anchor,'''@if($a->group?->productLinks->count()===1 && $a->group->productLinks->first()->product && $a->group->productLinks->first()->product_variant_id===null && $a->ingredientAdjustments->count()===1)
<tr id="ac-edit-{{ $a->id }}" hidden><td colspan="8">@include('admin.products.partials.tish-addon-inline',['modifier'=>$a,'product'=>$a->group->productLinks->first()->product])</td></tr>
@endif
@empty<tr><td colspan="8">''')
s=s.replace('<div class="ac" dir="rtl">','''<div class="ac" dir="rtl">
@if(session('tish_addon_status'))<div class="ac-panel" role="status">{{ session('tish_addon_status') }}</div>@endif
@if($errors->any())<div class="ac-panel" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif''')
s=s.replace('تعديل ونشر ونسخ وتعطيل الإضافات يتم من محرر المنتج الحالي وفق ضوابطه. الإضافات المنشورة لا تعدل مباشرة.','يمكن تعديل الإضافة من الصف نفسه. تحفظ الإصدارات السابقة داخلياً لحماية الطلبات.')
p.write_text(s)
p=Path('resources/views/layouts/app.blade.php');s=p.read_text()
s=s.replace("request()->routeIs('products.*') ? 'active' : ''","(request()->routeIs('products.*') && !request()->routeIs('products.addons.*')) ? 'active' : ''")
p.write_text(s)
PY
cat > "$E" <<'BLADE'
@php
$adj=$modifier->ingredientAdjustments->first();
$layer=$modifier->configuration['tish_builder_layer']??[];
@endphp
<form method="POST" action="{{ route('products.tish-addons.store',$product) }}" enctype="multipart/form-data" class="ac-panel" style="display:grid;gap:12px">
@csrf
<input type="hidden" name="operation" value="save">
<input type="hidden" name="central_revision" value="1">
<input type="hidden" name="modifier_id" value="{{ $modifier->id }}">
<strong>تعديل {{ $modifier->name_ar ?: $modifier->name }}</strong>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px">
<label>الاسم العربي<input class="form-input" name="name_ar" required maxlength="180" value="{{ $modifier->name_ar }}"></label>
<label>الاسم الإنجليزي<input class="form-input" name="name" required maxlength="180" value="{{ $modifier->name }}"></label>
<label>السعر ₪<input class="form-input" type="number" name="price_delta" min="0" max="10000" step=".01" required value="{{ number_format((float)$modifier->price_delta,2,'.','') }}"></label>
<label>الحد الأقصى<input class="form-input" type="number" name="max_quantity" min="1" max="20" required value="{{ $modifier->max_quantity }}"></label>
<label>المادة الخام<select class="form-input" name="ingredient_product_id" required onchange="const f=this.form;f.quantity_input_unit.options[1].disabled=this.selectedOptions[0].dataset.unit!=='kg';f.quantity_input_unit.value='stock';f.quantity_delta.value=''"><option value="">اختر المادة</option>@foreach($raws as $raw)<option data-unit="{{ $raw->unit }}" value="{{ $raw->id }}" @selected($adj->ingredient_product_id==$raw->id)>{{ $raw->name_ar ?: $raw->name }} — {{ $raw->unit }}</option>@endforeach</select></label>
<label>وحدة الإدخال<select class="form-input" name="quantity_input_unit" onchange="this.form.quantity_delta.value=''"><option value="stock">وحدة المخزون</option><option value="g" @disabled($adj->ingredientProduct?->unit!=='kg')>غرام</option></select></label>
<label>كمية الاستهلاك<input class="form-input" type="number" name="quantity_delta" min=".001" step=".001" required value="{{ $adj->stockQuantityDelta() }}"></label>
<label>صورة الطبقة<input type="file" name="layer" accept="image/png,image/webp"></label>
</div>
@foreach(['x'=>0,'y'=>0,'width'=>100,'height'=>100] as $key=>$default)
<input type="hidden" name="{{ $key }}" value="{{ $layer[$key]??$default }}">
@endforeach
<small>90 غرام = 0.090 كيلو. حالة التفعيل الحالية محفوظة. الإضافة المنشورة تحفظ بإصدار جديد داخلياً.</small>
<div class="ac-flex"><button class="btn btn-primary" type="submit">حفظ التعديلات</button><button class="btn btn-outline" type="button" onclick="this.closest('tr').hidden=true">إلغاء</button></div>
</form>
BLADE
chown user:user "$E"
php -l "$C"
php -l "$A"
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
trap - ERR
echo "SUCCESS: INLINE ADDON EDIT DEPLOYED | BACKUP: $B"
