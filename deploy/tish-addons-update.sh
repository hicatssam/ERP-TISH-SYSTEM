#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
C=app/Http/Controllers/Admin/TishAddonCenterController.php
V=resources/views/admin/products/addons-center.blade.php
R=routes/web.php
L=resources/views/layouts/app.blade.php
php -l app/Http/Controllers/Admin/TishProductAddonController.php
php -l "$R"
B=$(mktemp -d /root/tish-addons-center-XXXXXXXX)
for f in "$C" "$V" "$R" "$L"; do if [ -e "$f" ]; then mkdir -p "$B/$(dirname "$f")"; cp -a "$f" "$B/$f"; fi; done
rollback(){ trap - ERR; set +e; for f in "$C" "$V" "$R" "$L"; do if [ -e "$B/$f" ]; then cp -a "$B/$f" "$f"; else rm -f "$f"; fi; done; sudo -u user php artisan route:cache; sudo -u user php artisan view:clear; echo "ROLLBACK: $B"; exit 1; }
trap rollback ERR
cat > "$C" <<'PHP'
<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Modifier;
use App\Models\Product;
use App\Services\Production\RecipeCostService;
use App\Services\Production\ProductionContextService;
use Illuminate\Http\Request;
class TishAddonCenterController extends Controller {
 public function index(Request $request, RecipeCostService $costs, ProductionContextService $context) {
  abort_unless($request->user()?->isAdmin() && $request->user()->can('products.update'),403);
  $v=$request->validate(['q'=>'nullable|string|max:180','status'=>'nullable|in:active,inactive','location_id'=>'nullable|integer|min:1']);
  $q=Modifier::with(['group.productLinks.product','ingredientAdjustments.ingredientProduct']);
  if (!empty($v['q'])) { $term=$v['q']; $q->where(fn($s)=>$s->where('name','like',"%{$term}%")->orWhere('name_ar','like',"%{$term}%")->orWhereHas('group.productLinks.product',fn($p)=>$p->where(fn($p)=>$p->where('name','like',"%{$term}%")->orWhere('name_ar','like',"%{$term}%")))); }
  if (!empty($v['status'])) $q->where('is_active',$v['status']==='active');
  $addons=$q->orderBy('modifier_group_id')->orderBy('sort_order')->orderBy('id')->paginate(30)->withQueryString();
  $locations=collect(); $location=null; $estimates=[];
  if ($request->user()->can('recipes.cost.view')) {
   $locations=$context->selectableLocations($request->user());
   if ($locations->isNotEmpty()) $location=$context->resolveLocation($request->user(),isset($v['location_id'])?(int)$v['location_id']:null);
   if ($location) foreach($addons as $a) { $sum=0; $complete=$a->ingredientAdjustments->isNotEmpty(); foreach($a->ingredientAdjustments as $adj){ $info=$costs->currentUnitCost((int)$adj->ingredient_product_id,$location->id); if($info['unit_cost']<=0 || !$adj->ingredientProduct) $complete=false; $sum+=$adj->stockQuantityDelta()*$info['unit_cost']; } $estimates[$a->id]=$complete?round($sum,4):null; }
  }
  $products=Product::query()->where('is_raw_material',false)->where('is_active',true)->orderBy('name_ar')->get(['id','name','name_ar']);
  return view('admin.products.addons-center',compact('addons','locations','location','estimates','products'));
 }
}
PHP
cat > "$V" <<'BLADE'
@extends('layouts.app')
@section('title','إدارة الإضافات')
@section('content')
<style>
.ac{display:grid;gap:16px}.ac-panel{border:1px solid var(--border,#ddd);background:var(--card-bg,transparent);padding:16px;border-radius:12px}.ac-flex{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.ac-table{width:100%;border-collapse:collapse}.ac-table td,.ac-table th{padding:12px;border-bottom:1px solid var(--border,#ddd);text-align:right;vertical-align:top}.ac-sub{opacity:.75;font-size:12px}.ac-img{width:55px;height:55px;object-fit:contain}.ac-btn{display:inline-block;margin:3px;padding:7px 12px;border-radius:8px;background:#8d153b;color:white!important;text-decoration:none}.ac-scroll{overflow:auto}.ac-input{padding:8px;border:1px solid var(--border,#ccc);border-radius:8px;background:transparent;color:inherit}
</style>
<div class="ac" dir="rtl">
<div class="page-actions"><div class="page-actions-title">إدارة الإضافات</div></div>
<div class="ac-panel"><strong>إضافة جديدة أو نسخ إضافة إلى منتج</strong><div class="ac-flex" style="margin-top:10px"><select id="ac-product" class="ac-input"><option value="">اختر المنتج</option>@foreach($products as $p)<option value="{{ route('products.edit',$p) }}">{{ $p->name_ar ?: $p->name }}</option>@endforeach</select><a id="ac-open" class="ac-btn" href="{{ route('products.index') }}">فتح محرر المنتج</a></div><script>document.getElementById('ac-product').addEventListener('change',function(){document.getElementById('ac-open').href=this.value || @json(route('products.index'));});</script></div>
<div class="ac-panel"><form method="GET" class="ac-flex"><input class="ac-input" name="q" value="{{ request('q') }}" placeholder="بحث عن إضافة أو منتج"><select class="ac-input" name="status"><option value="">جميع الحالات</option><option value="active" @selected(request('status')==='active')>مفعلة</option><option value="inactive" @selected(request('status')==='inactive')>غير مفعلة</option></select>@if($locations->isNotEmpty())<select class="ac-input" name="location_id">@foreach($locations as $l)<option value="{{ $l->id }}" @selected($location?->id==$l->id)>{{ $l->name_ar ?? $l->name ?? $l->id }}</option>@endforeach</select>@endif<button class="btn btn-primary">بحث</button><a href="{{ route('products.addons.index') }}">إعادة ضبط</a><span>{{ $addons->total() }} إضافة</span></form></div>
<div class="ac-panel ac-scroll"><table class="ac-table"><thead><tr><th>الإضافة</th><th>السعر ₪</th><th>المواد والاستهلاك</th>@if($location)<th>تكلفة المواد ₪</th><th>فرق السعر والتكلفة ₪</th>@endif<th>المنتج</th><th>الحالة</th><th>الإدارة</th></tr></thead><tbody>
@forelse($addons as $a)
@php($img=$a->configuration['tish_builder_layer']['image']??null)
<tr><td>@if(is_string($img)&&str_starts_with($img,'/assets/tish-paper/builder/'))<img class="ac-img" src="{{ $img }}" alt="">@endif<div><strong>{{ $a->name_ar ?: $a->name }}</strong></div><div class="ac-sub">{{ $a->name }} · #{{ $a->id }}</div></td><td>{{ number_format((float)$a->price_delta,2) }}</td><td>@forelse($a->ingredientAdjustments as $adj)<div>{{ $adj->ingredientProduct?->name_ar ?: $adj->ingredientProduct?->name ?: 'مادة غير متوفرة' }}: {{ $adj->stockQuantityDelta() }} {{ $adj->ingredientProduct?->unit ?: $adj->unit_snapshot }}</div>@empty غير مرتبطة @endforelse</td>
@if($location)@php($cost=$estimates[$a->id]??null)<td>{{ $cost===null?'غير مكتملة':number_format($cost,4) }}</td><td>{{ $cost===null?'—':number_format((float)$a->price_delta-$cost,4) }}</td>@endif
<td>@foreach($a->group?->productLinks ?? [] as $link)<div>{{ $link->product?->name_ar ?: $link->product?->name ?? 'غير متوفر' }}</div>@endforeach</td><td>{{ $a->is_active?'مفعلة':(($a->configuration['tish_published']??false)?'معطلة':'غير مفعلة / مسودة') }}</td><td>@foreach($a->group?->productLinks ?? [] as $link)@if($link->product)<a class="ac-btn" href="{{ route('products.edit',$link->product) }}">فتح المحرر</a>@endif @endforeach</td></tr>
@empty<tr><td colspan="8">لا توجد إضافات مطابقة</td></tr>@endforelse
</tbody></table><div style="margin-top:12px">{{ $addons->links() }}</div></div>
<div class="ac-panel ac-sub">التكلفة تقديرية للمواد فقط، وليست صافي الربح. تعديل ونشر ونسخ وتعطيل الإضافات يتم من محرر المنتج الحالي وفق ضوابطه. الإضافات المنشورة لا تعدل مباشرة.</div>
</div>
@endsection
BLADE
python3 - <<'PY'
from pathlib import Path
import re
r=Path('routes/web.php');s=r.read_text(); marker="->name('products.addons.index');"
if marker not in s:
 if '?>' in s: raise SystemExit('Unexpected PHP closing tag')
 r.write_text(s.rstrip()+"\n\n"+r"""Route::get('/product-addons', [\App\Http\Controllers\Admin\TishAddonCenterController::class,'index'])->middleware(['auth','location.scope','password.changed','can:products.update'])->name('products.addons.index');"""+'\n')
l=Path('resources/views/layouts/app.blade.php');s=l.read_text()
if "route('products.addons.index')" not in s:
 m=list(re.finditer(r'''<a\s+href=["']\{\{\s*route\('products\.index'\)\s*\}\}["'][^>]*>.*?</a>''',s,re.S))
 if len(m)!=1: raise SystemExit('Product navigation anchor ambiguous')
 i=m[0].end();s=s[:i]+'''
@can('products.update')
@if(auth()->user()?->isAdmin())
<a href="{{ route('products.addons.index') }}" class="nav-item {{ request()->routeIs('products.addons.index') ? 'active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/></svg><span>إدارة الإضافات</span></a>
@endif
@endcan
'''+s[i:];l.write_text(s)
PY
chown user:user "$C" "$V"
php -l "$C"
php -l "$R"
sudo -u user php artisan route:cache
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
sudo -u user php artisan route:list --path=product-addons -vv
trap - ERR
echo "SUCCESS: ADDON CENTER DEPLOYED | BACKUP: $B"
