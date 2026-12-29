@extends('layouts.app')
@section('title', $expense->expense_number)
@section('page-title', 'تفاصيل المصروف')

@section('content')
<div class="page-header">
    <div><h1 class="page-heading">{{ $expense->expense_number }}</h1><p class="page-subheading">{{ $expense->location?->name }} — {{ $expense->expense_date?->format('d/m/Y') }}</p></div>
    <div class="page-header-actions">
        @if($expense->isEditable()) @can('expenses.update')<a class="btn btn-outline" href="{{ route('costing.expenses.edit',$expense) }}">تعديل</a>@endcan @endif
        <a class="btn btn-ghost" href="{{ route('costing.expenses.index') }}">رجوع</a>
    </div>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-bottom:1rem">
    <div class="stat-card"><div class="stat-info"><div class="stat-label">القيمة</div><div class="stat-value">₪{{ number_format((float)$expense->amount,2) }}</div></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">الحالة</div><div class="stat-value" style="font-size:1rem">{{ $expense->status?->label() }}</div></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">النوع</div><div class="stat-value" style="font-size:1rem">{{ $expense->category?->name }}</div></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">الفترة المالية</div><div class="stat-value" style="font-size:1rem">{{ $expense->financialPeriod?->name ?? 'لم يدخل الحسابات' }}</div></div></div>
</div>

<div class="card"><div class="card-body">
    <div class="details-grid">
        <div><strong>البائع:</strong> {{ $expense->payee ?: '—' }}</div>
        <div><strong>مصدر الدفع:</strong> {{ $expense->paidFrom() }}</div>
        <div><strong>رقم الفاتورة:</strong> {{ $expense->reference_number ?: '—' }}</div>
        <div><strong>سجّله:</strong> {{ $expense->creator?->display_name ?? 'غير مسجل' }}</div>
        <div><strong>تاريخ الإنشاء:</strong> {{ $expense->created_at?->copy()?->timezone(\App\Support\ArabicDate::timezone())?->format('d/m/Y H:i') }}</div>
    </div>
    <hr style="margin:1rem 0;border:0;border-top:1px solid var(--border)">
    <div><strong>الملاحظة:</strong><p style="margin-top:.5rem;white-space:pre-wrap">{{ $expense->description }}</p></div>

    @if($expense->rejection_reason)<div class="alert alert-danger" style="margin-top:1rem"><strong>سبب الرفض:</strong> {{ $expense->rejection_reason }}</div>@endif
    @if($expense->void_reason)<div class="alert alert-warning" style="margin-top:1rem"><strong>سبب الإلغاء:</strong> {{ $expense->void_reason }}@if(! $expense->entered_by_mistake && ! $expense->paid_by_owner && $expense->payment_method_id)<div>دُفع المبلغ فعلًا، وهو مسجّل ذمةً يجب استردادها.</div>@endif</div>@endif
</div></div>

@php $status = $expense->statusValue(); @endphp
@if(! in_array($status, ['void'], true))
<div class="card" style="margin-top:1rem"><div class="card-body" style="display:flex;flex-wrap:wrap;gap:.75rem">
    @if($status === 'draft')
        @can('expenses.submit')<form method="POST" action="{{ route('costing.expenses.submit',$expense) }}">@csrf<button class="btn btn-gold">إرسال للموافقة</button></form>@endcan
    @elseif($status === 'submitted')
        @can('expenses.approve')
        <form method="POST" action="{{ route('costing.expenses.review',$expense) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-gold">موافقة</button></form>
        <form method="POST" action="{{ route('costing.expenses.review',$expense) }}" style="display:flex;gap:.5rem;flex-wrap:wrap">@csrf<input type="hidden" name="decision" value="reject"><input class="form-input" name="reason" required minlength="3" placeholder="سبب الرفض" aria-label="سبب الرفض" style="width:auto"><button class="btn btn-danger">رفض</button></form>
        @endcan
    @elseif($status === 'approved')
        @can('expenses.post')<form method="POST" action="{{ route('costing.expenses.post',$expense) }}">@csrf<button class="btn btn-gold">إدخال في الحسابات</button></form>@endcan
    @elseif($status === 'posted')
        @can('expenses.void')
        <form method="POST" action="{{ route('costing.expenses.void',$expense) }}" style="display:grid;gap:.75rem">@csrf
            <strong>إلغاء المصروف</strong>
            @if($expense->payment_method_id)
                <label><input type="radio" name="mistake" value="1" required> سُجّل بالخطأ، ولم يُدفع أي مبلغ</label>
                <label><input type="radio" name="mistake" value="0" required> دُفع المبلغ فعلًا، ويجب استرداده</label>
            @else
                <input type="hidden" name="mistake" value="1">
            @endif
            <div style="display:flex;gap:.5rem;flex-wrap:wrap"><input class="form-input" name="reason" required minlength="3" placeholder="السبب" aria-label="سبب الإلغاء" style="width:auto"><button class="btn btn-danger">إلغاء المصروف</button></div>
        </form>
        @endcan
    @elseif($status === 'rejected')
        <span>المصروف مرفوض. عدّله ثم أرسله من جديد.</span>
    @endif
</div></div>
@endif
@endsection
