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
<td>@foreach($a->group?->productLinks ?? [] as $link)<div>{{ $link->product?->name_ar ?: $link->product?->name ?? 'غير متوفر' }}</div>@endforeach</td><td>{{ $a->is_active?'مفعلة':(($a->configuration['tish_published']??false)?'معطلة':'غير مفعلة / مسودة') }}</td><td>@foreach($a->group?->productLinks ?? [] as $link)@if($link->product)<a class="ac-btn" href="{{ route('products.edit',$link->product) }}" >محرر المنتج</a><a class="ac-btn" href="{{ route('products.addons.edit',$a) }}">تعديل الإضافة</a>@endif @endforeach
@if($a->group?->productLinks->count()===1 && $a->group->productLinks->first()->product && $a->group->productLinks->first()->product_variant_id===null)
@if(!\Illuminate\Support\Facades\DB::table('order_item_modifiers')->where('modifier_id',$a->id)->exists())
<form data-central-addon-delete method="POST" action="{{ route('products.tish-addons.store',$a->group->productLinks->first()->product) }}" onsubmit="return confirm('هل تريد حذف هذه الإضافة؟')" style="display:inline-block">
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
@include('admin.products.partials.tish-addons-catalog-v2')


<div style="margin-top:12px">{{ $addons->links() }}</div></div>
<div class="ac-panel ac-sub">التكلفة تقديرية للمواد فقط، وليست صافي الربح. تعديل ونشر ونسخ وتعطيل الإضافات يتم من محرر المنتج الحالي وفق ضوابطه. الإضافات المنشورة لا تعدل مباشرة.</div>
</div>
@endsection
