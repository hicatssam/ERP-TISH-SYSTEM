@extends('layouts.app')

@section('content')
<div dir="rtl" class="container-fluid">
<style>
.rp-panel{background:white;border:1px solid #ead9df;
padding:14px;border-radius:10px;margin-bottom:12px}
.rp-panel h3{color:#851337}
.rp-grid{display:grid;
grid-template-columns:repeat(auto-fit,minmax(140px,1fr));
gap:8px}
.rp-metric{padding:10px;background:#faf7f8;border-radius:7px}
.rp-metric strong{display:block;font-size:22px;color:#851337}
.rp-table{width:100%;border-collapse:collapse;font-size:12px}
.rp-table th{background:#851337;color:white;padding:9px}
.rp-table td{padding:8px;border-bottom:1px solid #eee}
.rp-flag{display:inline-block;padding:3px 5px;margin:2px;
background:#fff0dc;color:#8a481d;border-radius:4px}
.rp-ok{color:#087443}
.rp-action{display:inline-block;background:#851337;color:white;
padding:8px 12px;border-radius:6px;text-decoration:none}
</style>

<div class="rp-panel">
<a href="{{ route('inventory.reconciliation.index',
['document'=>$plan['document']->id]) }}">
العودة إلى الجرد
</a>

<h3>معاينة خطة تسوية المخزون</h3>

<p>
المستند #{{ $plan['document']->id }}
— {{ $plan['generated_at'] }}
</p>

<p>معاينة فقط — الترحيل الفعلي غير مفعل.</p>

<div class="rp-grid">
@foreach([
'total'=>'إجمالي الأصناف',
'counted'=>'تم جردها',
'not_counted'=>'لم تجرد',
'ready_for_review'=>'اجتازت التحقق الأولي',
'blocked'=>'تحتاج مراجعة',
'movement_conflicts'=>'تعارض الحركات',
'deferred_conflicts'=>'تعارض الاستهلاك',
'batch_conflicts'=>'تعارض الدفعات',
'deferred_candidates'=>'سجلات مؤجلة للمراجعة',
'cost_revaluation'=>'إعادة تقييم التكلفة'
] as $key=>$label)
<div class="rp-metric">
{{ $label }}
<strong>{{ $plan['summary'][$key] }}</strong>
</div>
@endforeach
</div>
</div>

<div class="rp-panel">
<h3>الأثر المالي التقديري للأصناف المجرودة ذات التكلفة</h3>

<div class="rp-grid">
@foreach([
'book_value'=>'القيمة الدفترية',
'target_value'=>'القيمة المستهدفة',
'quantity_value_effect'=>'أثر فرق الكمية',
'revaluation_effect'=>'أثر إعادة التقييم'
] as $key=>$label)
<div class="rp-metric">
{{ $label }}
<strong>{{ $plan['summary'][$key] }} ₪</strong>
</div>
@endforeach
</div>
</div>

<div class="rp-panel">
<h3>تفاصيل التسوية</h3>

<input id="rp-search" placeholder="البحث عن مادة"
style="padding:8px;border:1px solid #ddd;border-radius:6px">

<select id="rp-filter" style="padding:8px">
<option value="all">جميع المواد</option>
<option value="counted">المواد المجرودة</option>
<option value="blocked">تحتاج مراجعة</option>
<option value="ready">اجتازت التحقق الأولي</option>
</select>

<div style="overflow:auto;margin-top:10px">
<table class="rp-table">
<thead>
<tr>
<th>المادة</th>
<th>الوحدة</th>
<th>الرصيد الحالي</th>
<th>الفعلي</th>
<th>فرق الكمية</th>
<th>التكلفة الحالية</th>
<th>التكلفة المستهدفة</th>
<th>المؤجل</th>
<th>الحالة</th>
</tr>
</thead>
<tbody>
@foreach($plan['rows'] as $row)
<tr class="rp-row"
data-name="{{ $row['name'] }}"
data-counted="{{ $row['actual_quantity'] !== null ? 1 : 0 }}"
data-blocked="{{ count($row['flags']) ? 1 : 0 }}">
<td>{{ $row['name'] }}</td>
<td>{{ $row['unit'] }}</td>
<td>{{ $row['current_quantity'] }}</td>
<td>{{ $row['actual_quantity'] ?? '—' }}</td>
<td>{{ $row['difference'] ?? '—' }}</td>
<td>{{ $row['current_cost'] }}</td>
<td>{{ $row['target_cost'] ?? '—' }}</td>
<td>{{ $row['pending_deferred'] }}</td>
<td>
@forelse($row['flags'] as $flag)
<span class="rp-flag">{{ [
'not_counted'=>'لم يجرد',
'missing_count_timestamp'=>'توقيت الجرد مفقود',
'movement_conflict'=>'إعادة جرد بسبب حركة أو تغير تكلفة',
'missing_deferred_snapshot'=>'لقطة المؤجل مفقودة',
'deferred_conflict'=>'تغير الاستهلاك المؤجل',
'stock_state_conflict'=>'حجز أو تالف أو تحويل',
'invalid_unit_precision'=>'دقة وحدة غير صحيحة',
'batch_conflict'=>'تغير الدفعات',
'invalid_batch'=>'دفعة غير صالحة',
'missing_expiry'=>'صلاحية مفقودة',
'expired_batch_review'=>'مراجعة دفعة منتهية',
'batch_cost_required'=>'تكلفة دفعة مطلوبة',
'batch_total_mismatch'=>'مجموع الدفعات غير مطابق',
'missing_inventory_snapshot'=>'لقطة المخزون مفقودة',
'unexpected_batches'=>'دفعات غير متوقعة',
'cost_required'=>'تكلفة مطلوبة',
'deferred_confirmation_required'=>'تأكيد المؤجل قبل الاعتماد'
][$flag] ?? $flag }}</span>
@empty
<span class="rp-ok">اجتازت التحقق الأولي</span>
@endforelse
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>

<script>
(function(){
 const search=document.getElementById('rp-search');
 const filter=document.getElementById('rp-filter');

 function apply(){
  const q=search.value.trim().toLowerCase();
  const mode=filter.value;

  document.querySelectorAll('.rp-row').forEach(row=>{
   const match=row.dataset.name.toLowerCase().includes(q);
   const status=
    mode==='all' ||
    (mode==='counted' && row.dataset.counted==='1') ||
    (mode==='blocked' && row.dataset.blocked==='1') ||
    (mode==='ready' && row.dataset.blocked==='0');

   row.hidden=!(match && status);
  });
 }

 search.addEventListener('input',apply);
 filter.addEventListener('change',apply);
})();
</script>
</div>
@endsection
