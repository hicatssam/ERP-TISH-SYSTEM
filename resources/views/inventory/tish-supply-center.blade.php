<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TISH | الربط المركزي للمستلزمات</title>

<style>
:root{
--brand:#801831;
--bg:#f7f5f5;
--border:#e7dfe2;
--ink:#271821;
--muted:#756b70;
}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);font-family:Tahoma,Arial,sans-serif;color:var(--ink);line-height:1.7}
header{background:var(--brand);color:#fff;padding:20px 28px;display:flex;align-items:center;justify-content:space-between;gap:15px}
header a{color:white;text-decoration:none}
main{max-width:1150px;margin:24px auto;padding:0 16px 40px}
h1{font-size:23px;margin:0}
h2{font-size:17px;margin:0 0 12px}
.panel{background:white;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:14px}
.muted{font-size:13px;color:var(--muted)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.stat{padding:15px;border:1px solid var(--border);border-radius:10px;background:#faf7f8}
.stat b{display:block;font-size:24px}
.tabs{display:flex;gap:10px;flex-wrap:wrap}
.tabs a{padding:10px 18px;border-radius:8px;border:1px solid var(--border);text-decoration:none;color:var(--ink)}
.tabs a.active{background:var(--brand);color:white}
.groups{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.group{border:1px solid var(--border);border-radius:10px;padding:14px}
.group-title{font-weight:bold;border-bottom:1px solid var(--border);padding-bottom:10px;margin-bottom:8px}
.item{display:block;padding:7px}
.item:hover{background:#faf4f6}
input[type=checkbox]{accent-color:var(--brand);width:17px;height:17px;vertical-align:middle;margin-left:8px}
input[type=number]{padding:10px;border:1px solid #d7c9ce;border-radius:8px;width:120px;font:inherit}
button{background:var(--brand);border:0;border-radius:8px;color:#fff;padding:12px 25px;cursor:pointer;font:inherit}
button:disabled{opacity:.5;cursor:not-allowed}
.notice{background:#fffaf0;border:1px solid #eadab5;padding:12px 16px;border-radius:9px;margin-bottom:14px}
.success{background:#f0faf3;border:1px solid #b7d8c0;padding:12px;border-radius:9px;margin-bottom:14px}
.error{background:#fff2f4;border:1px solid #e4b7c0;padding:12px;border-radius:9px;margin-bottom:14px}
.flex{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.types{display:flex;gap:20px;flex-wrap:wrap;margin-top:14px}
.sticky{position:sticky;bottom:0;box-shadow:0 -3px 15px #0000000d}
@media(max-width:650px){.groups{grid-template-columns:1fr}h1{font-size:18px}header{padding:15px}.sticky{position:static}}
</style>

</head>
<body>

<header>
<div>
<h1>الربط المركزي للمستلزمات</h1>
<small>TISH ERP — الفرع الرئيسي</small>
</div>
<a href="{{ url('/product-addons') }}">العودة إلى إدارة الإضافات</a>
</header>

<main>

@if(session('success'))
<div class="success">{{ session('success') }}</div>
@endif

@if($errors->any())
<div class="error">
@foreach($errors->all() as $error)
<div>{{ $error }}</div>
@endforeach
</div>
@endif

<div class="notice">
إدارة قواعد المستلزمات والاستهلاك التلقائي.
القاعدة المفعلة تطبق عند تأكيد الطلبات الجديدة.
القواعد غير المفعلة لا تؤثر على المبيعات.
الطلبات المؤكدة سابقًا تحتفظ بسجل استهلاكها الأصلي.
</div>

<section class="panel">
<div class="flex">
<div>
<h2>اختر المستلزم</h2>
<div class="tabs">
@foreach($materials as $m)
<a
class="{{ (int)$material->id===(int)$m->id?'active':'' }}"
href="{{ route('tish.supply-center.index',['material'=>$m->id]) }}"
>{{ $m->name_ar }}</a>
@endforeach
</div>
</div>
<strong>
{{ $rule && $rule->enabled ? 'قاعدة مفعلة' : ($rule ? 'مسودة محفوظة' : 'مسودة جديدة') }}
</strong>
</div>
</section>

<section class="panel">
<div class="stats">
<div class="stat">
<span class="muted">الرصيد الحالي</span>
<b>{{ number_format((float)$material->quantity,0) }}</b>
قطعة
</div>
<div class="stat">
<span class="muted">تكلفة القطعة</span>
<b>{{ number_format((float)$material->unit_cost,4) }}</b>
شيكل
</div>
<div class="stat">
<span class="muted">تكلفة المستلزم لكل صنف</span>
<b id="totalCost">0.0000</b>
شيكل
</div>
<div class="stat">
<span class="muted">حالة المستلزم</span>
<b style="font-size:16px">
{{ $material->is_active && $linked ? 'جاهز' : 'يحتاج تجهيزًا' }}
</b>
</div>
</div>
</section>

@php
$chosen = array_map('intval',(array)old('product_ids',$selected));
$chosenTypes = (array)old('service_types',$selectedTypes);
$labels = [
'dine_in'=>'داخل المطعم',
'dinein'=>'داخل المطعم',
'takeaway'=>'سفري',
'take_away'=>'سفري',
'delivery'=>'توصيل',
'outdoor'=>'خارجي',
];
@endphp

{{-- TISH-SUPPLY-CENTER-V24 --}}
@if($rule)
<section class="panel">
<div class="flex">

<div>

<h2>التحكم بالاستهلاك التلقائي</h2>

<strong style="color:{{ $rule->enabled ? '#278658' : '#756b70' }}">
{{ $rule->enabled ? '● القاعدة مفعلة' : '○ القاعدة غير مفعلة' }}
</strong>

<p class="muted">
{{ $rule->enabled
    ? 'عطّل القاعدة أولاً إذا أردت تعديل الأصناف أو الكميات.'
    : 'يمكن تفعيل القاعدة المحفوظة بعد التحقق من المستلزم والرصيد والتكلفة.' }}
</p>

</div>

<form method="POST"
action="{{ route('tish.supply-center.save') }}">

@csrf

<input type="hidden" name="material_id"
value="{{ $material->id }}">

<input type="hidden" name="rule_action"
value="{{ $rule->enabled ? 'disable' : 'enable' }}">

<button type="submit"
style="{{ $rule->enabled ? 'background:#5e5358' : 'background:#278658' }}"
onclick="return confirm('هل تريد تغيير حالة الاستهلاك التلقائي لهذه القاعدة؟')">

{{ $rule->enabled
    ? 'تعطيل الاستهلاك التلقائي'
    : 'تفعيل الاستهلاك التلقائي' }}

</button>

</form>

</div>

<p class="muted">
تنبيه: نجاح تكلفة المستلزم لا يعوض نقص تكاليف مكونات الوجبة.
</p>

</section>
@endif

<form id="supplyForm" method="POST" action="{{ route('tish.supply-center.save') }}">

@csrf

<input type="hidden" name="material_id" value="{{ $material->id }}">

<section class="panel">
<h2>كمية الاستهلاك ونوع الطلب</h2>

<label>عدد القطع لكل صنف مباع</label>

<input id="quantity" name="quantity" type="number"
min="1" max="1000" required
value="{{ old('quantity',$qty) }}"
data-cost="{{ (float)$material->unit_cost }}">

<div class="types">
@foreach($types as $type)
<label>
<input type="checkbox" name="service_types[]"
value="{{ $type }}" @checked(in_array($type,$chosenTypes,true))>
{{ $labels[$type] ?? $type }}
</label>
@endforeach
</div>
</section>

<section class="panel">

<div class="flex">
<div>
<h2>ربط الأصناف والفئات</h2>
<p class="muted">حدد فئة كاملة أو أصنافًا منفردة.</p>
</div>
<strong id="selectedCount">0 صنف</strong>
</div>

<div class="groups">

@foreach($groups as $category=>$items)
<div class="group">

<div class="group-title flex">
<label>
<input type="checkbox" class="group-toggle">
{{ $category }}
</label>
<small>{{ count($items) }} أصناف</small>
</div>

@foreach($items as $p)
<label class="item">
<input class="product-check" type="checkbox"
name="product_ids[]" value="{{ $p->id }}"
@checked(in_array((int)$p->id,$chosen,true))>
{{ $p->name_ar ?: $p->name }}
</label>
@endforeach

</div>
@endforeach

</div>
</section>

<section class="panel sticky flex">
<div>
<strong>معاينة القاعدة</strong>
<div class="muted" id="summary"></div>
</div>

<button type="submit"
@disabled(($rule && $rule->enabled)||!$types||$groups->isEmpty())>
حفظ المسودة
</button>

</section>

</form>
</main>

<script>
(function(){
const form=document.getElementById('supplyForm');
const qty=document.getElementById('quantity');

function refresh(){
    const n=form.querySelectorAll('.product-check:checked').length;
    const t=form.querySelectorAll('input[name="service_types[]"]:checked').length;
    const q=Number(qty.value)||0;

    document.getElementById('selectedCount').textContent=n+' صنف';
    document.getElementById('totalCost').textContent=(q*Number(qty.dataset.cost)).toFixed(4);
    document.getElementById('summary').textContent=q+' قطعة لكل صنف · '+n+' صنف · '+t+' نوع طلب';

    document.querySelectorAll('.group').forEach(g=>{
        const all=[...g.querySelectorAll('.product-check')];
        const checked=all.filter(x=>x.checked).length;
        const toggle=g.querySelector('.group-toggle');
        toggle.checked=all.length>0&&checked===all.length;
        toggle.indeterminate=checked>0&&checked<all.length;
    });
}

document.querySelectorAll('.group-toggle').forEach(toggle=>{
    toggle.addEventListener('change',()=>{
        toggle.closest('.group').querySelectorAll('.product-check')
            .forEach(x=>x.checked=toggle.checked);
        refresh();
    });
});

form.addEventListener('change',refresh);
qty.addEventListener('input',refresh);
refresh();
})();
</script>

</body>
</html>
