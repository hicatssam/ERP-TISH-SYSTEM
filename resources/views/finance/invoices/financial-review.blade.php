@extends('layouts.app')
@section('title', 'الاعتماد المالي')
@section('content')
<div class="page-actions"><div class="page-actions-title">الاعتماد المالي — طلبات المطعم</div>
<a class="btn btn-outline" href="{{ route('invoices.index') }}">الفواتير</a></div>
<p>المراجعة المالية مستقلة عن المطبخ والقيود المحاسبية. أي تغيير في البيانات يعيد الفاتورة للمراجعة.</p>
@if(session('success')) <p role="status">{{ session('success') }}</p> @endif
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<form method="GET" class="filter-row">
<input class="form-input" name="search" value="{{ request('search') }}" placeholder="رقم الفاتورة">
<button class="btn btn-outline">بحث</button></form>
<form method="POST" action="{{ route('invoices.financial-review.store') }}">
@csrf
<div class="table-wrap"><table class="data-table">
<thead><tr><th>تحديد</th><th>الفاتورة</th><th>الفرع</th><th>الموظف</th><th>الإجمالي</th><th>المدفوع</th><th>المتبقي</th><th>الدفعات</th><th>الاعتماد</th></tr></thead>
<tbody>
@forelse($invoices as $invoice)
@php($row = $rows[$invoice->id])
<tr>
<td><input type="checkbox" aria-label="تحديد {{ $invoice->invoice_number }}" name="reviews[{{ $invoice->id }}]" value="{{ $row['hash'] }}"></td>
<td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->invoice_number }}</a></td>
<td>{{ $invoice->location?->name }}</td><td>{{ $invoice->issuedBy?->name }}</td>
<td>{{ $invoice->total_amount }}</td><td>{{ $invoice->paid_amount }}</td><td>{{ $invoice->remaining_amount }}</td>
<td><details><summary>{{ count($row['snapshot']['payments']) }} دفعات</summary>
@foreach($row['snapshot']['payments'] as $payment)
<div>{{ $payment['amount'] }} — {{ \App\Enums\PaymentStatus::tryFrom($payment['status'])?->label() ?? $payment['status'] }}</div>
@endforeach
</details></td>
<td>{{ ['approved'=>'معتمدة ماليًا','returned'=>'معادة للمراجعة','pending'=>'بانتظار الاعتماد'][$row['status']] }}
@if($row['review'])<div>{{ $row['review']->created_at }}</div><div>{{ $row['review']->reason }}</div>@endif</td>
</tr>
@empty<tr><td colspan="9">لا توجد فواتير.</td></tr>@endforelse
</tbody></table></div>
<label for="review-reason">سبب الإعادة للمراجعة</label>
<textarea id="review-reason" class="form-input" name="reason" maxlength="1000">{{ old('reason') }}</textarea>
<button class="btn btn-primary" name="decision" value="approved" type="submit">اعتماد المحدد</button>
<button class="btn btn-outline" name="decision" value="returned" type="submit">إعادة المحدد للمراجعة</button>
</form>
{{ $invoices->links() }}
@endsection
