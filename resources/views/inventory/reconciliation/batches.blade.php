@extends('layouts.app')

@section('content')
<div dir="rtl" class="container-fluid">
<style>
.rcb{background:white;border:1px solid #ead9df;
border-radius:12px;padding:16px;margin-bottom:12px}
.rcb h3{color:#851337}
.rcb input{width:100%;min-width:90px;padding:8px;
border:1px solid #ddd;border-radius:6px}
.rcb table{width:100%;border-collapse:collapse}
.rcb td,.rcb th{padding:8px;border-bottom:1px solid #eee}
.rcb th{background:#851337;color:white}
.rcb button,.rcb .action{background:#851337;color:white;
padding:9px 14px;border:0;border-radius:6px;cursor:pointer}
.rcb .warn{color:#b42318}
</style>

<div class="rcb">
<a href="{{ route('inventory.reconciliation.index',
['document'=>$row->reconciliation_id]) }}">
العودة إلى مستند الجرد
</a>

<h3>{{ $row->name_ar ?: $row->name }}</h3>

<p>
وحدة القياس: {{ $row->unit_name ?: $row->unit }}
— الرصيد الدفتري: {{ $row->book_quantity }}
</p>

<p>تسجيل الدفعات الفعلية فقط، دون ترحيل المخزون.</p>

@foreach($errors->all() as $error)
<p class="warn">{{ $error }}</p>
@endforeach
</div>

<div class="rcb">
<h3>الدفعات الموجودة في النظام</h3>

<div style="overflow:auto">
<table>
<thead>
<tr>
<th>الدفعة</th>
<th>المتاح الدفتري</th>
<th>التكلفة</th>
<th>الصلاحية</th>
</tr>
</thead>
<tbody>
@foreach($existing as $b)
<tr>
<td>{{ $b->batch_number }}</td>
<td>{{ $b->available_quantity }}</td>
<td>{{ $b->base_unit_cost }}</td>
<td>{{ $b->expiry_date ?: 'غير محددة' }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
</div>

<div class="rcb">
<h3>الدفعات الفعلية</h3>

<form method="POST"
action="{{ route('inventory.reconciliation.batches.update',
['item'=>$row->id]) }}">
@csrf
@method('PUT')

<input type="hidden" name="revision"
value="{{ $row->revision }}">

<div style="overflow:auto">
<table>
<thead>
<tr>
<th>رقم الدفعة</th>
<th>الكمية الفعلية</th>
<th>تكلفة الوحدة ₪</th>
<th>الإنتاج</th>
<th>الصلاحية</th>
<th>حذف</th>
</tr>
</thead>
<tbody id="rcb-rows"></tbody>
</table>
</div>

<p>
مجموع الكميات: <strong id="rcb-total">0</strong>
—
القيمة المدخلة: <strong id="rcb-value">0</strong> ₪
</p>

<button type="button" id="rcb-add">إضافة دفعة جديدة</button>
<button type="submit">حفظ مسودة الدفعات</button>
</form>
</div>

<script>
(function(){
const existing = @json($existing);
const saved = @json($saved);
const body = document.getElementById('rcb-rows');

let index = 0;

function total(){
 let q=0,v=0;
 body.querySelectorAll('tr').forEach(row=>{
  const qty=Number(row.querySelector('[data-qty]').value||0);
  const cost=Number(row.querySelector('[data-cost]').value||0);
  q+=qty;
  v+=qty*cost;
 });
 document.getElementById('rcb-total').textContent=q.toFixed(3);
 document.getElementById('rcb-value').textContent=v.toFixed(2);
}

function add(data={}){
 const n=index++;
 const tr=document.createElement('tr');

 function field(name,type,value,attrs={}){
  const td=document.createElement('td');
  const input=document.createElement('input');

  input.name=`batches[${n}][${name}]`;
  input.type=type;
  input.value=value??'';

  Object.entries(attrs).forEach(([k,v])=>
   input.setAttribute(k,v)
  );

  input.addEventListener('input',total);
  td.appendChild(input);
  tr.appendChild(td);

  return input;
 }

 const number=field('batch_number','text',
 data.batch_number,{required:'required',maxlength:'100'});

 if(data.existing_batch_id){
  const hidden=document.createElement('input');
  hidden.type='hidden';
  hidden.name=`batches[${n}][existing_batch_id]`;
  hidden.value=data.existing_batch_id;
  number.parentNode.appendChild(hidden);
 }

 field('actual_quantity','number',data.actual_quantity,
 {min:'0',step:'0.001',required:'required','data-qty':''});

 field('verified_unit_cost','number',data.verified_unit_cost,
 {min:'0',step:'0.0001','data-cost':''});

 field('manufacturing_date','date',data.manufacturing_date);
 field('expiry_date','date',data.expiry_date);

 const td=document.createElement('td');
 const btn=document.createElement('button');
 btn.type='button';
 btn.textContent='حذف';
 btn.onclick=()=>{tr.remove();total();};
 td.appendChild(btn);
 tr.appendChild(td);

 body.appendChild(tr);
 total();
}

if(saved.length){
 saved.forEach(add);
}else{
 existing.forEach(b=>add({
  existing_batch_id:b.id,
  batch_number:b.batch_number,
  manufacturing_date:b.manufacturing_date,
  expiry_date:b.expiry_date
 }));
}

if(!body.children.length) add();

document.getElementById('rcb-add')
 .addEventListener('click',()=>add());

})();
</script>
</div>
@endsection
