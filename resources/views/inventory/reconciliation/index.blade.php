@extends('layouts.app')

@section('content')
<div class="tish-reconciliation">
<style>

.tish-reconciliation *{box-sizing:border-box}
.tish-reconciliation{margin:0;background:#f5f6f8;color:#20242b;font:15px Arial,sans-serif}
.tish-reconciliation main{max-width:1500px;margin:auto;padding:24px}
.tish-reconciliation .panel{background:white;border:1px solid #ddd;border-radius:12px;padding:20px;margin-bottom:16px}
.tish-reconciliation .cards{display:flex;gap:12px;flex-wrap:wrap}
.tish-reconciliation .metric{flex:1;min-width:130px;background:#f6f7f9;padding:16px;border-radius:8px}
.tish-reconciliation .metric strong{display:block;font-size:26px;margin-top:8px}
.tish-reconciliation button, .tish-reconciliation .btn{background:#252d3a;color:white;border:0;border-radius:7px;padding:10px 16px;cursor:pointer;text-decoration:none}
.tish-reconciliation input, .tish-reconciliation select{padding:9px;border:1px solid #ccd1d8;border-radius:6px;width:100%;font:inherit}
.tish-reconciliation table{width:100%;border-collapse:collapse;min-width:1050px}
.tish-reconciliation th, .tish-reconciliation td{padding:10px;border-bottom:1px solid #e6e8ec;text-align:right}
.tish-reconciliation th{background:#eef0f4}
.tish-reconciliation .negative{color:#b42318;font-weight:bold}
.tish-reconciliation .good{color:#187744}
.tish-reconciliation .notice{background:#fff5dd;padding:12px;border-radius:7px}
.tish-reconciliation .toolbar{display:flex;gap:12px;margin:16px 0}
.tish-reconciliation .scroll{overflow:auto}
.tish-reconciliation small{color:#666}

.tish-reconciliation /* tish-v34-ui */
body{
 background:#faf5f6;
 font-family:Arial,Tahoma,sans-serif;
 font-size:14px;
}
.tish-reconciliation main{max-width:100%;padding:20px}
.tish-reconciliation .panel{
 border-color:#ead9df;
 box-shadow:0 2px 8px #8513370a;
}
.tish-reconciliation h1, .tish-reconciliation h2{color:#851337}
.tish-reconciliation button, .tish-reconciliation .btn{
 background:#851337;
 font-weight:600;
}
.tish-reconciliation button:hover{background:#a51a43}
.tish-reconciliation button:disabled{opacity:.5;cursor:not-allowed}
.tish-reconciliation th{
 background:#851337;
 color:white;
 position:sticky;
 top:0;
 z-index:2;
}
.tish-reconciliation td{padding:8px}
.tish-reconciliation input:focus, .tish-reconciliation select:focus{
 outline:2px solid #b74c70;
 outline-offset:1px;
}
.tish-reconciliation .metric{
 background:#fff;
 border:1px solid #ead9df;
}
.tish-reconciliation .metric strong{color:#851337}
.tish-reconciliation .scroll{max-height:68vh;overflow:auto}
.tish-reconciliation tr.item:hover{background:#fff8fa}
.tish-reconciliation tr.dirty{background:#fff4dc}
.tish-reconciliation tr.saved{background:#edf9f1}
.tish-reconciliation tr.failed{background:#ffe7e7}
.tish-reconciliation .v34-toolbar{
 display:flex;
 gap:12px;
 flex-wrap:wrap;
 align-items:center;
 padding:12px;
 margin-bottom:12px;
 border:1px solid #ead9df;
 background:#fff;
 border-radius:8px;
}
.tish-reconciliation .v34-stat{font-weight:bold;color:#851337}
.tish-reconciliation .v34-status{display:block;font-size:12px;margin-top:5px}
.tish-reconciliation .v34-nav{display:flex;gap:10px;flex-wrap:wrap}
.tish-reconciliation .v34-nav a{
 color:#851337;
 text-decoration:none;
 border:1px solid #ead9df;
 padding:8px 12px;
 border-radius:6px;
}



/* tish-v342 */

.tish-reconciliation{
 background:transparent;
 font-family:inherit;
 color:inherit;
}

.tish-reconciliation main{
 padding:0;
 max-width:100%;
}

.tish-reconciliation .panel{
 padding:16px;
 border-radius:12px;
 margin-bottom:12px;
}

.tish-reconciliation h1{
 font-size:24px;
 font-weight:800;
 margin:4px 0 12px;
}

.tish-reconciliation h2{
 font-size:19px;
 margin:0 0 14px;
}

.tish-reconciliation .cards{
 display:grid;
 grid-template-columns:repeat(4,minmax(0,1fr));
 gap:10px;
}

.tish-reconciliation .metric{
 padding:12px;
 min-width:0;
}

.tish-reconciliation .metric strong{
 font-size:24px;
}

.tish-reconciliation .notice{
 font-size:13px;
 line-height:1.8;
}

.tish-reconciliation .toolbar{
 margin:12px 0;
}

.tish-reconciliation .toolbar input{
 flex:2;
}

.tish-reconciliation .toolbar select{
 flex:1;
}

.tish-reconciliation .v34-toolbar{
 position:sticky;
 top:0;
 z-index:5;
 box-shadow:0 3px 10px #00000008;
}

.tish-reconciliation .scroll{
 max-height:65vh;
 border:1px solid #ead9df;
 border-radius:9px;
}

.tish-reconciliation table{
 font-size:13px;
 min-width:1050px;
}

.tish-reconciliation th{
 white-space:nowrap;
 padding:12px 8px;
}

.tish-reconciliation td{
 padding:8px 6px;
 vertical-align:middle;
}

.tish-reconciliation td:first-child{
 min-width:170px;
}

.tish-reconciliation input[type=number]{
 min-width:95px;
 text-align:center;
 font-variant-numeric:tabular-nums;
}

.tish-reconciliation tr.item:nth-child(even){
 background:#fcfafb;
}

.tish-reconciliation tr.item.dirty{
 background:#fff4dc;
}

.tish-reconciliation tr.item.saved{
 background:#edf9f1;
}

.tish-reconciliation tr.item.failed{
 background:#ffe7e7;
}

.tish-reconciliation tr[hidden]{
 display:none !important;
}

.tish-reconciliation .v342-progress{
 margin:14px 0;
}

.tish-reconciliation .v342-track{
 height:8px;
 border-radius:8px;
 background:#eee5e8;
 overflow:hidden;
 margin-top:8px;
}

.tish-reconciliation .v342-fill{
 background:#851337;
 height:100%;
 width:0%;
 transition:width .2s;
}

.tish-reconciliation .v342-label{
 display:flex;
 justify-content:space-between;
 font-weight:600;
 font-size:13px;
}

@media(max-width:768px){
 .tish-reconciliation .cards{
  grid-template-columns:repeat(2,minmax(0,1fr));
 }
 .tish-reconciliation .panel{
  padding:10px;
 }
 .tish-reconciliation .toolbar{
  flex-direction:column;
 }
}


/* tish-v35-workspace */

.tish-reconciliation{
 font-size:13px;
}

.tish-reconciliation .panel{
 padding:12px;
 margin-bottom:8px;
 box-shadow:none;
}

.tish-reconciliation .panel:first-of-type{
 padding:10px 14px;
}

.tish-reconciliation h1{
 font-size:21px;
 margin:0 0 6px;
}

.tish-reconciliation h2{
 font-size:16px;
 margin:0 0 8px;
}

.tish-reconciliation .notice{
 padding:6px 10px;
 margin:6px 0;
 font-size:11px;
}

.tish-reconciliation .cards{
 gap:8px;
}

.tish-reconciliation .metric{
 padding:8px 12px;
 display:flex;
 align-items:center;
 justify-content:space-between;
 min-height:46px;
}

.tish-reconciliation .metric strong{
 margin:0;
 font-size:21px;
}

.tish-reconciliation .v342-progress{
 margin:8px 0;
}

.tish-reconciliation .v342-track{
 height:5px;
 margin-top:4px;
}

.tish-reconciliation .toolbar{
 margin:8px 0;
 gap:8px;
}

.tish-reconciliation input,
.tish-reconciliation select{
 padding:6px 9px;
 min-height:34px;
}

.tish-reconciliation .v34-toolbar{
 padding:8px;
 margin-bottom:8px;
 gap:8px;
}

.tish-reconciliation button{
 padding:7px 12px;
 font-size:12px;
}

.tish-reconciliation .scroll{
 max-height:72vh;
}

.tish-reconciliation table{
 min-width:720px;
 font-size:12px;
}

.tish-reconciliation th{
 padding:8px;
}

.tish-reconciliation td{
 padding:5px 8px;
}

.tish-reconciliation td:first-child{
 min-width:160px;
}

.tish-reconciliation td small{
 font-size:10px;
}

.tish-reconciliation input[type=number]{
 min-width:85px;
 max-width:150px;
}

.tish-reconciliation .v35-switch{
 display:flex;
 gap:4px;
 align-items:center;
}

.tish-reconciliation .v35-switch button{
 background:#fff;
 color:#851337;
 border:1px solid #dfc8d0;
}

.tish-reconciliation .v35-switch button.active{
 background:#851337;
 color:white;
}

.tish-reconciliation.v35-quick
table th:nth-child(3),
.tish-reconciliation.v35-quick
table td:nth-child(3),
.tish-reconciliation.v35-quick
table th:nth-child(6),
.tish-reconciliation.v35-quick
table td:nth-child(6),
.tish-reconciliation.v35-quick
table th:nth-child(7),
.tish-reconciliation.v35-quick
table td:nth-child(7),
.tish-reconciliation.v35-quick
table th:nth-child(8),
.tish-reconciliation.v35-quick
table td:nth-child(8){
 display:none;
}

.tish-reconciliation .v35-negative{
 background:#fff0f0;
 color:#b42318;
 border-radius:4px;
 font-weight:700;
}

.tish-reconciliation .v35-counted{
 color:#187744;
 font-weight:600;
}

.tish-reconciliation .v35-documents{
 margin:6px 0;
 font-size:12px;
}

@media(max-width:768px){
 .tish-reconciliation .metric{
  padding:8px;
 }
 .tish-reconciliation .metric strong{
  font-size:18px;
 }
 .tish-reconciliation table{
  min-width:580px;
 }
}


/* tish-v3511 */

.tish-reconciliation .v3511-review{
 display:flex;
 flex-wrap:wrap;
 gap:6px;
 margin:6px 0;
}

.tish-reconciliation .v3511-review span{
 border:1px solid #ead8bd;
 background:#fff8ed;
 border-radius:5px;
 padding:4px 8px;
 font-size:11px;
}

.tish-reconciliation .v3511-flags{
 display:flex;
 flex-wrap:wrap;
 gap:3px;
}

.tish-reconciliation .v3511-flags span{
 color:#925022;
 font-size:10px;
 background:#fff3df;
 padding:2px 4px;
 border-radius:3px;
}


/* tish-v36 */
.tish-reconciliation .v36-batch-link{
 color:#851337;
 border:1px solid #e6cbd5;
 padding:3px 6px;
 display:inline-block;
 border-radius:5px;
 font-size:11px;
 text-decoration:none;
}


.tish-reconciliation .tish-v38-plan{
 background:#851337;
 color:white;
 border-radius:6px;
 padding:8px 12px;
 text-decoration:none;
 font-size:12px;
 display:inline-flex;
 align-items:center;
}

</style>

<main>
<div class="panel">



<h1>الجرد والتسوية التأسيسية</h1>
<p class="notice">
وضع المسودة فقط — لا يتم تعديل المخزون أو تكاليف المبيعات.
البيع بالسالب مستمر.
</p>

@if(session('saved'))
<p class="good">{{ session('saved') }}</p>
@endif

@foreach($errors->all() as $error)
<p class="negative">{{ $error }}</p>
@endforeach

<form method="POST"
 action="{{ route('inventory.reconciliation.store') }}">
@csrf
<button>إنشاء أو استكمال مسودة الجرد</button>
</form>

@foreach($documents as $d)
<p>
<a href="{{ route('inventory.reconciliation.index',['document'=>$d->id]) }}">
مستند #{{ $d->id }} — {{ ['draft'=>'مسودة','approved'=>'معتمد','cancelled'=>'ملغى'][$d->status] ?? $d->status }}
— {{ $d->created_at }}
</a>
</p>
@endforeach
</div>

@if($document)
@php
$counted = $items->whereNotNull('actual_quantity')->count();
@endphp
<div class="panel">
<h2>مستند الجرد #{{ $document->id }}</h2>
<div class="cards">
<div class="metric">إجمالي الأصناف<strong>{{ $items->count() }}</strong></div>
<div class="metric">تم جردها<strong>{{ $counted }}</strong></div>
<div class="metric">لم تُجرد<strong>{{ $items->count()-$counted }}</strong></div>
<div class="metric">أرصدة سالبة<strong>{{ $items->where('book_quantity','<',0)->count() }}</strong></div>
</div>



@if($review)
<div class="v3511-review">
@foreach([
    'deferred'=>'استهلاك مؤجل',
    'expired'=>'صلاحية منتهية',
    'missing_expiry'=>'صلاحية مجهولة',
    'changed_balance'=>'رصيد متغير',
    'cost_review'=>'تكلفة تحتاج مراجعة',
    'batch_review'=>'دفعات تحتاج مراجعة'
] as $key=>$label)
@if($review['summary'][$key] > 0)
<span>
{{ $label }}:
<strong>{{ $review['summary'][$key] }}</strong>
</span>
@endif
@endforeach
</div>
@endif
<div class="v342-progress">

 <div class="v342-label">
  <span>نسبة إنجاز الجرد المحفوظ</span>
  <span id="v342-progress-text">0%</span>
 </div>
 <div class="v342-track">
  <div class="v342-fill" id="v342-progress-fill"></div>
 </div>
</div>
<div class="toolbar">

<input id="search" placeholder="ابحث باسم المادة أو رقمها">
<select id="filter">
<option value="all">جميع المواد</option>
<option value="pending">لم تُجرد</option>
<option value="counted">تم الجرد</option>
<option value="negative">رصيد سالب</option>
<option value="deferred">استهلاك مؤجل</option>
<option value="cost">تكلفة مفقودة</option>
</select>
</div>



<div class="v34-toolbar">
@if($document)
<a class="tish-v38-plan"
href="{{ route('inventory.reconciliation.plan',
['document'=>$document->id]) }}">
معاينة خطة التسوية
</a>
@endif

<div class="v35-switch">
 <button type="button"
 id="v35-quick" class="active">
 الجرد السريع
 </button>
 <button type="button"
 id="v35-details">
 جميع التفاصيل
 </button>
</div>

<button type="button" id="v34-save-all">
حفظ جميع التعديلات
</button>
<span class="v34-stat">
غير محفوظة: <span id="v34-dirty">0</span>
</span>
<span class="v34-stat">
قيمة المواد المدخلة:
<span id="v34-value">0.00</span> ₪
</span>
<span id="v34-message" role="status"></span>
</div>
<div class="scroll">

<table>
<thead>
<tr>
<th>المادة</th>
<th>الرصيد الدفتري</th>
<th>الاستهلاك المؤجل</th>
<th>الكمية الفعلية</th>
<th>الفرق</th>
<th>التكلفة الدفترية</th>
<th>التكلفة المدخلة</th>
<th>ملاحظات</th>
<th>حفظ</th>
</tr>
</thead>
<tbody>
@foreach($items as $i)
<tr class="item"
 data-name="{{ $i->name_ar }} {{ $i->name }} {{ $i->product_id }}"
 data-counted="{{ $i->actual_quantity !== null ? 1 : 0 }}"
 data-book="{{ $i->book_quantity }}"
 data-deferred="{{ $i->deferred_quantity }}"
 data-cost="{{ $i->book_unit_cost }}">
<td>
<strong>{{ $i->name_ar ?: $i->name }}</strong>
<br>

<small>
#{{ $i->product_id }} —
{{ $i->unit_name ?: $i->unit }}
</small>


@if(!$i->tracks_batch && !$i->tracks_expiry)
<button type="button"
class="v391-recount"
data-item="{{ $i->id }}"
style="font-size:11px;margin-top:4px">
تأكيد إعادة الجرد
</button>
@endif

@if($i->tracks_batch || $i->tracks_expiry)
<div style="margin-top:4px">
<a class="v36-batch-link"
href="{{ route('inventory.reconciliation.batches.show',
['item'=>$i->id]) }}">
إدارة الدفعات والصلاحية
</a>
</div>
@endif

@if($review && isset($review['rows'][$i->id]))
@php
$r = $review['rows'][$i->id];
@endphp
<div class="v3511-flags">
@if($r['tracked'])
<span>دفعات</span>
@endif
@foreach($r['flags'] as $flag)
@if($flag !== 'not_counted')
<span>{{ [
 'deferred_review'=>'مؤجل',
 'balance_changed'=>'رصيد متغير',
 'expired_stock'=>'منتهي',
 'missing_expiry'=>'صلاحية مجهولة',
 'cost_required'=>'تكلفة مطلوبة',
 'batch_review'=>'مراجعة دفعات',
 'reserved_conflict'=>'تعارض حجز',
 'stock_state_review'=>'مراجعة المخزون'
][$flag] ?? $flag }}</span>
@endif
@endforeach
</div>
@endif

</td>
<td class="{{ $i->book_quantity < 0 ? 'negative' : '' }}">
{{ $i->book_quantity }}
</td>
<td>{{ $i->deferred_quantity }}</td>
<td>
<input form="item-{{ $i->id }}" name="actual_quantity"
 type="number" min="0"
 step="{{ $i->allow_decimal !== null &&
 !$i->allow_decimal ? '1' : '0.001' }}"
 data-tqc-unit="{{ $i->unit }}"
 @if($i->tracks_batch || $i->tracks_expiry)
 readonly
 title="تعديل الكمية من محرر الدفعات"
 @endif
 
 class="actual" 
 value="{{ $i->actual_quantity }}" placeholder="لم يجرد">
</td>
<td class="difference">
{{ $i->actual_quantity !== null
 ? number_format($i->actual_quantity-$i->book_quantity,3)
 : '—' }}
</td>
<td>{{ $i->book_unit_cost }}</td>
<td>
<input form="item-{{ $i->id }}" name="verified_unit_cost"
 type="number" min="0" step="0.0001"
 value="{{ $i->verified_unit_cost }}" placeholder="غير محددة">
</td>
<td>
<input form="item-{{ $i->id }}" name="notes"
 maxlength="1000" value="{{ $i->notes }}">
</td>
<td>
<form id="item-{{ $i->id }}" method="POST"
 action="{{ route('inventory.reconciliation.update',['item'=>$i->id]) }}">
@csrf
@method('PUT')
<input type="hidden" name="revision" value="{{ $i->revision }}">
<button>حفظ</button>
</form>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>
@endif
</main>
<script>
const search = document.getElementById('search');
const filter = document.getElementById('filter');

function applyFilters(){
 const q = search.value.trim().toLowerCase();
 const f = filter.value;
 document.querySelectorAll('.item').forEach(r=>{
  const d=r.dataset;
  const matches =
   f==='all' ||
   (f==='pending' && d.counted==='0') ||
   (f==='counted' && d.counted==='1') ||
   (f==='negative' && Number(d.book)<0) ||
   (f==='deferred' && Number(d.deferred)>0) ||
   (f==='cost' && Number(d.cost)<=0);
  r.hidden=!(matches && d.name.toLowerCase().includes(q));
 });
}
if(search && filter){
 search.addEventListener('input',applyFilters);
 filter.addEventListener('change',applyFilters);
}
document.querySelectorAll('.actual').forEach(input=>{
 input.addEventListener('input',()=>{
  const row=input.closest('tr');
  row.querySelector('.difference').textContent=
   input.value===''?'—':
   (Number(input.value)-Number(row.dataset.book)).toFixed(3);
 });
});
</script>

<script>
(function(){
 const rows = [...document.querySelectorAll('tr.item')];
 const saveAll = document.getElementById('v34-save-all');

 if(!saveAll) return;

 const dirty = new Set();
 let busy = false;

 const fields = row => [
  row.querySelector('[name="actual_quantity"]'),
  row.querySelector('[name="verified_unit_cost"]'),
  row.querySelector('[name="notes"]')
 ];

 function signature(row){
  return JSON.stringify(fields(row).map(e=>e.value));
 }

 function refresh(){
  document.getElementById('v34-dirty').textContent=dirty.size;

  let total=0;

  rows.forEach(row=>{
   const [q,c]=fields(row);

   if(q.value!=='' && c.value!=='' &&
      q.validity.valid && c.validity.valid &&
      Number(q.value)>=0 && Number(c.value)>=0){
    total+=Number(q.value)*Number(c.value);
   }
  });

  document.getElementById('v34-value').textContent=
   total.toLocaleString('en-US',{
    minimumFractionDigits:2,
    maximumFractionDigits:2
   });

  saveAll.disabled=busy || dirty.size===0;
 }

 rows.forEach(row=>{
  row.dataset.original=signature(row);

  fields(row).forEach(input=>{
   input.addEventListener('input',()=>{
    if(signature(row)===row.dataset.original){
     dirty.delete(row);
     row.classList.remove('dirty');
    }else{
     dirty.add(row);
     row.classList.remove('saved','failed');
     row.classList.add('dirty');
    }

    refresh();
   });
  });

  const form=row.querySelector('form');

  const status=document.createElement('span');
  status.className='v34-status';
  form.appendChild(status);

  form.addEventListener('submit',async e=>{
   e.preventDefault();

   if(busy) return;

   await saveRows([row]);
  });
 });

 async function saveRow(row){
  const form=row.querySelector('form');
  const status=row.querySelector('.v34-status');

  if(!fields(row).every(e=>e.reportValidity())){
   throw new Error('راجع القيم المدخلة');
  }

  const payload=new FormData(form);

  fields(row).forEach(e=>{
   payload.set(e.name,e.value);
  });

  const submitted=signature(row);

  status.textContent='جاري الحفظ...';

  const response=await fetch(form.action,{
   method:'POST',
   body:payload,
   credentials:'same-origin',
   headers:{
    'Accept':'application/json',
    'X-Requested-With':'XMLHttpRequest'
   }
  });

  if(!response.ok){
   throw new Error('HTTP '+response.status);
  }

  if(!response.redirected){
   throw new Error('لم يتم تأكيد الحفظ');
  }

  const html=await response.text();

  const doc=new DOMParser().parseFromString(
   html,'text/html'
  );

  const fresh=doc.getElementById(form.id);

  if(!fresh){
   throw new Error('تعذر تأكيد المستند المحفوظ');
  }

  const revision=fresh.querySelector('[name="revision"]');

  if(!revision ||
     Number(revision.value)!==
     Number(form.querySelector('[name="revision"]').value)+1){
   throw new Error('تعذر تأكيد إصدار الحفظ');
  }

  form.querySelector('[name="revision"]').value=
   revision.value;

  row.dataset.original=submitted;

  row.dataset.counted=
   JSON.parse(submitted)[0]===''?'0':'1';

  if(signature(row)===submitted){
   dirty.delete(row);
   row.classList.remove('dirty','failed');
   row.classList.add('saved');
  }

  status.textContent='تم الحفظ';
 }

 async function saveRows(selected){
  if(busy) return;

  busy=true;
  refresh();

  let success=0;
  let failed=0;

  const message=document.getElementById('v34-message');

  try{
   for(const row of selected){
    try{
     await saveRow(row);
     success++;
    }catch(error){
     failed++;
     dirty.add(row);
     row.classList.add('failed');
     row.querySelector('.v34-status').textContent=
      error.message;
    }

    message.textContent=
     'تم حفظ '+success+' — تعذر '+failed;
   }
  }finally{
   busy=false;
   refresh();
  }
 }

 saveAll.addEventListener('click',()=>{
  saveRows([...dirty]);
 });

 window.addEventListener('beforeunload',e=>{
  if(dirty.size || busy){
   e.preventDefault();
   e.returnValue='';
  }
 });

 refresh();
})();
</script>


</div>

<script>
(function(){
 const rows=[...document.querySelectorAll(
  '.tish-reconciliation tr.item'
 )];

 const progress=document.getElementById(
  'v342-progress-fill'
 );

 if(!progress) return;

 function updateProgress(){
  const done=rows.filter(
   r=>r.dataset.counted==='1'
  ).length;

  const total=rows.length;

  const percentage=total?
   (done/total*100).toFixed(1):'0.0';

  progress.style.width=percentage+'%';

  document.getElementById(
   'v342-progress-text'
  ).textContent=done+' / '+total+
   ' — '+percentage+'%';

  const metrics=document.querySelectorAll(
   '.tish-reconciliation .metric strong'
  );

  if(metrics.length===4){
   metrics[1].textContent=done;
   metrics[2].textContent=total-done;
  }
 }

 const observer=new MutationObserver(
  updateProgress
 );

 rows.forEach(row=>{
  observer.observe(row,{
   attributes:true,
   attributeFilter:['data-counted']
  });
 });

 updateProgress();
})();
</script>


<script>
(function(){
 const root=document.querySelector(
  '.tish-reconciliation'
 );

 const quick=document.getElementById(
  'v35-quick'
 );

 const details=document.getElementById(
  'v35-details'
 );

 if(!root || !quick || !details) return;

 function mode(isQuick){
  root.classList.toggle(
   'v35-quick',isQuick
  );

  quick.classList.toggle(
   'active',isQuick
  );

  details.classList.toggle(
   'active',!isQuick
  );

  quick.setAttribute(
   'aria-pressed',String(isQuick)
  );

  details.setAttribute(
   'aria-pressed',String(!isQuick)
  );
 }

 quick.addEventListener(
  'click',()=>mode(true)
 );

 details.addEventListener(
  'click',()=>mode(false)
 );

 mode(true);

 const rows=[...root.querySelectorAll(
  'tr.item'
 )];

 rows.forEach(row=>{
  const book=row.children[1];

  if(Number(row.dataset.book)<0){
   book.classList.add('v35-negative');
  }

  const actual=row.querySelector(
   '[name="actual_quantity"]'
  );

  function paint(){
   actual.classList.toggle(
    'v35-counted',
    row.dataset.counted==='1'
   );
  }

  const observer=new MutationObserver(paint);

  observer.observe(row,{
   attributes:true,
   attributeFilter:['data-counted']
  });

  paint();

  actual.addEventListener('keydown',e=>{
   if(e.key!=='Enter') return;

   e.preventDefault();

   const visible=rows.filter(
    r=>!r.hidden
   );

   const next=visible[
    visible.indexOf(row)+1
   ];

   if(next){
    const input=next.querySelector(
     '[name="actual_quantity"]'
    );

    input.focus();
    input.select();
   }
  });
 });
})();
</script>


<script defer src="{{ asset(
'assets/js/tish-quantity-calculator-v12-20261220-174345.js'
) }}"></script>


<script>
(function(){
 document.addEventListener('click',function(e){
  const btn=e.target.closest('.v391-recount');
  if(!btn)return;

  const form=document.getElementById(
   'item-'+btn.dataset.item
  );

  if(!form)return;

  const qty=document.querySelector(
   '[form="item-'+btn.dataset.item+'"][name="actual_quantity"]'
  );

  if(!qty || qty.value===''){
   alert('أدخل الكمية الفعلية أولاً');
   return;
  }

  if(!confirm(
   'هل أعدت عد المادة فعلياً الآن؟'
  ))return;

  let hidden=form.querySelector('[name="recount"]');

  if(!hidden){
   hidden=document.createElement('input');
   hidden.type='hidden';
   hidden.name='recount';
   form.appendChild(hidden);
  }

  hidden.value='1';

  if(!form.reportValidity()){
   hidden.remove();
   return;
  }

  HTMLFormElement.prototype.submit.call(form);
 });
})();
</script>


{{-- TISH V402 APPROVAL PANEL --}}

@if(isset($document) && $document && $document->status === 'draft')

<section id="tish-approval-panel" dir="rtl">

<style>
#tish-approval-panel {
    margin: 16px 0;
    padding: 18px;
    border: 1px solid #d1d5db;
    border-radius: 12px;
    background: #fff;
    color: #1f2937;
}
#tish-approval-panel .approval-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin: 12px 0;
}
#tish-approval-panel .approval-stat {
    padding: 10px 16px;
    background: #f3f4f6;
    border-radius: 8px;
}
#tish-approval-panel .approval-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}
#tish-approval-panel button {
    padding: 10px 18px;
    border: 0;
    border-radius: 7px;
    background: #166534;
    color: white;
    cursor: pointer;
}
#tish-approval-panel button:disabled {
    opacity: .45;
    cursor: not-allowed;
}
#tish-approval-panel .approval-warning {
    padding: 12px;
    background: #fffbeb;
    color: #92400e;
    border-radius: 8px;
}
#tish-approval-panel .approval-list {
    max-height: 280px;
    overflow: auto;
    margin-top: 12px;
}
#tish-approval-panel .approval-item {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 9px;
    border-bottom: 1px solid #eee;
}
</style>

@php
    $approvalEnabled = config(
        'inventory_reconciliation.posting_enabled',
        false
    );

    $approvalItems = collect($items ?? []);

    $approvalPosted = $approvalItems
        ->where('status', 'posted')->count();

    $approvalCounted = $approvalItems
        ->where('status', 'counted')
        ->whereNotNull('actual_quantity');

    $approvalRemaining = $approvalItems->count()
        - $approvalPosted;
@endphp


<h3>اعتماد وترحيل الجرد</h3>

@if($errors->has('approval'))
    <div class="approval-warning" role="alert">
        {{ $errors->first('approval') }}
    </div>
@endif

<p class="approval-warning">
    راجع الكميات المحفوظة وأعد تحميل الصفحة بعد
    الحفظ الجماعي وقبل الاعتماد.
    الاستهلاك المؤجل لا يُخصم مرة أخرى إذا تمت
    تغطيته فعلياً بالجرد.
</p>


<div class="approval-stats">

    <div class="approval-stat">
        إجمالي المواد:
        <strong>{{ $approvalItems->count() }}</strong>
    </div>

    <div class="approval-stat">
        مواد مجرودة:
        <strong>{{ $approvalCounted->count() }}</strong>
    </div>

    <div class="approval-stat">
        تم ترحيلها:
        <strong>{{ $approvalPosted }}</strong>
    </div>

    <div class="approval-stat">
        متبقية:
        <strong>{{ $approvalRemaining }}</strong>
    </div>

</div>

@if(!$approvalEnabled)
    <div class="approval-warning">
        الترحيل النهائي معطل مؤقتاً لحين اكتمال
        اختبارات سلامة المخزون والتسوية.
        يمكنك حفظ الجرد ومراجعته دون تغيير الأرصدة.
    </div>
@endif

<form method="POST"
      id="tish-approval-form"
      action="{{ route('inventory.reconciliation.approve', [
          'document' => $document->id
      ]) }}">

    @csrf

    <div class="approval-list">

        
        @forelse($approvalCounted as $approvalItem)

            @php
                $pendingRows = app(
                    \App\Services\Inventory\ReconciliationDeferredService::class
                )->pendingRows(
                    (int)$document->location_id,
                    (int)$approvalItem->product_id
                );
            @endphp

            <input type="hidden"
                   name="revisions[{{ $approvalItem->id }}]"
                   value="{{ $approvalItem->revision }}">


            <label class="approval-item">

                <input type="checkbox"
                       name="items[]"
                       value="{{ $approvalItem->id }}"
                       @disabled(!$approvalEnabled)>

                <span>
                    {{ $approvalItem->name_ar
                        ?: $approvalItem->name }}
                </span>

                <strong>
                    {{ $approvalItem->actual_quantity }}
                </strong>


            </label>

            @if(count($pendingRows))
                <details class="approval-warning"
                         style="margin:8px 0">

                    <summary>
                        استهلاك مؤجل يحتاج مراجعة
                        ({{ count($pendingRows) }} سجل)
                    </summary>

                    <table style="width:100%;margin:10px 0">
                        <thead>
                            <tr>
                                <th>الطلب</th>
                                <th>السجل</th>
                                <th>الكمية المؤجلة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingRows as $row)
                                <tr>
                                    <td>{{ $row['order_id'] }}</td>
                                    <td>{{ $row['consumption_id'] }}</td>
                                    <td>{{ $row['pending_quantity'] }}</td>
                                </tr>

                                <input type="hidden"
                                    name="deferred[{{ $approvalItem->id }}][{{ $loop->index }}][consumption_id]"
                                    value="{{ $row['consumption_id'] }}">

                                <input type="hidden"
                                    name="deferred[{{ $approvalItem->id }}][{{ $loop->index }}][pending_quantity]"
                                    value="{{ $row['pending_quantity'] }}">
                            @endforeach
                        </tbody>
                    </table>

                    <label>
                        <input type="checkbox"
                            name="deferred_confirmed[{{ $approvalItem->id }}]"
                            value="1"
                            @disabled(!$approvalEnabled)>

                        أؤكد أن الجرد الفعلي لهذه المادة
                        يشمل الاستهلاك المؤجل المعروض.
                    </label>

                    <p>
                        لا يسمح بتسوية الطلبات غير المكتملة.
                    </p>

                </details>
            @endif

        @empty

            <p>لا توجد مواد مجرودة للاعتماد حالياً.</p>

        @endforelse

    </div>

    <p style="margin-top:14px">

        <label>
            <input type="checkbox"
                   name="confirmed"
                   value="1"
                   required
                   @disabled(!$approvalEnabled)>

            أؤكد مراجعة الكميات الفعلية والتكاليف
            والدفعات قبل الترحيل.
        </label>

    </p>

    <div class="approval-actions">

        <button type="submit"
                name="mode"
                value="selected"
                @disabled(
                    !$approvalEnabled ||
                    $approvalCounted->isEmpty()
                )>
            اعتماد المواد المحددة
        </button>

        <button type="submit"
                name="mode"
                value="all"
                @disabled(
                    !$approvalEnabled ||
                    $approvalRemaining === 0 ||
                    $approvalCounted->count()
                        !== $approvalRemaining
                )>
            اعتماد جميع المواد المتبقية
        </button>

    </div>

</form>

<script>
(function () {

    const form = document.getElementById(
        'tish-approval-form'
    );

    if (!form) return;

    form.addEventListener('submit', function (event) {

        const mode = event.submitter?.value;

        const selected = form.querySelectorAll(
            'input[name="items[]"]:checked'
        );

        if (mode === 'selected' && !selected.length) {
            event.preventDefault();
            alert('حدد مادة واحدة على الأقل.');
            return;
        }

        if (!confirm(
            'هل أنت متأكد من اعتماد الجرد وترحيل الأرصدة؟'
        )) {
            event.preventDefault();
        }
    });

})();
</script>

</section>

@endif


@endsection
