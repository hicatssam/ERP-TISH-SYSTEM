@extends('layouts.app')
@section('title', 'المصروفات')
@section('page-title', 'المصروفات')

@section('content')
@php
    $money = fn (float|string $amount): string => '₪'.\App\Support\SmartNumber::format((float) $amount, 2);
    $kindUrl = fn (?string $kind): string => route('costing.expenses.index', array_filter(['kind' => $kind, 'location_id' => request('location_id')]));
@endphp
<div class="page-header">
    <div>
        <h1 class="page-heading">{{ $setup ? 'تأسيس المشروع' : 'المصروفات' }}</h1>
        <p class="page-subheading">{{ $setup ? 'كل ما دُفع لتجهيز المطعم. لا يُخصم من ربح أي شهر.' : 'محروقات وكهرباء وإيجار وغيرها، وتدخل في حساب الربح تلقائيًا.' }}</p>
    </div>
    <div class="page-header-actions">
        @can('expense_categories.manage')
            <a class="btn btn-ghost btn-sm" href="{{ route('costing.expense-categories.index') }}">أنواع المصروفات</a>
        @endcan
        @can('expenses.create')
            <button type="button" class="btn btn-gold" data-open-dialog="expense-create-dialog">+ مصروف جديد</button>
        @endcan
    </div>
</div>

@can('expenses.create')
<x-action-dialog id="expense-create-dialog" title="مصروف جديد">
    <form method="POST" action="{{ route('costing.expenses.store') }}">
        @csrf
        <input type="hidden" name="_modal" value="expense-create-dialog">
        @include('finance.expenses.fields', ['expense' => new \App\Models\Expense()])
        <div class="form-actions" style="display:flex;justify-content:flex-end;gap:.75rem">
            <button type="button" class="btn btn-ghost" data-close-dialog>إلغاء</button>
            <button type="submit" class="btn btn-gold">حفظ</button>
        </div>
    </form>
</x-action-dialog>
@endcan

<nav aria-label="نوع القائمة" style="display:flex;gap:.5rem;margin-bottom:1rem">
    <a class="btn {{ $setup ? 'btn-outline' : 'btn-gold' }}" href="{{ $kindUrl(null) }}" @if(! $setup) aria-current="page" @endif>مصروفات الشهر</a>
    <a class="btn {{ $setup ? 'btn-gold' : 'btn-outline' }}" href="{{ $kindUrl('setup') }}" @if($setup) aria-current="page" @endif>تأسيس المشروع</a>
</nav>

@if($waiting->isNotEmpty())
<div class="card" style="margin-bottom:1rem">
    <div class="card-header"><span class="card-title">بانتظار موافقة المدير ({{ $waiting->count() }})</span></div>
    <div class="card-body" style="display:grid;gap:.75rem">
        @foreach($waiting as $expense)
            <div style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between">
                <div><strong>{{ $money($expense->amount) }} · {{ $expense->category?->name }}</strong>
                    <div style="color:var(--text-muted);font-size:.82rem">{{ $expense->description }} · {{ $expense->paidFrom() }} · سجّله {{ $expense->creator?->display_name ?? '—' }} · {{ $expense->expense_date?->format('d/m/Y') }}</div></div>
                <div style="display:flex;gap:.5rem">
                    @can($expense->statusValue() === 'submitted' ? 'expenses.approve' : 'expenses.post')
                        <form method="POST" action="{{ $expense->statusValue() === 'submitted' ? route('costing.expenses.review', $expense) : route('costing.expenses.post', $expense) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-gold btn-sm">موافقة</button></form>
                    @endcan
                    <a class="btn btn-ghost btn-sm" href="{{ route('costing.expenses.show', $expense) }}">فتح</a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="card" style="margin-bottom:1rem">
    <div class="card-body">
        <form method="GET" class="filter-grid">
            @if($setup)<input type="hidden" name="kind" value="setup">@endif
            @if($locations->count() > 1)
                <div class="filter-group">
                    <label class="filter-label" for="filter-location">الفرع</label>
                    <select id="filter-location" name="location_id" class="form-input">
                        <option value="">كل الفروع</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected((int)request('location_id') === (int)$location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="filter-group"><label class="filter-label" for="filter-from">من</label><input id="filter-from" type="date" name="date_from" value="{{ $from }}" class="form-input"></div>
            <div class="filter-group"><label class="filter-label" for="filter-to">إلى</label><input id="filter-to" type="date" name="date_to" value="{{ $to }}" class="form-input"></div>
            <div class="filter-group">
                <label class="filter-label" for="filter-kind">النوع</label>
                <select id="filter-kind" name="category_id" class="form-input">
                    <option value="">كل الأنواع</option>
                    @foreach($categories->filter(fn ($category) => $category->isSetup() === $setup) as $category)
                        <option value="{{ $category->id }}" @selected((int)request('category_id') === (int)$category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group">
                <label class="filter-label" for="filter-status">الحالة</label>
                <select id="filter-status" name="status" class="form-input">
                    <option value="">كل الحالات</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group" style="justify-content:flex-end"><label class="filter-label">&nbsp;</label><button class="btn btn-outline">عرض</button></div>
        </form>
    </div>
</div>

@include('reports.partials.native-actions', ['nativeReport' => 'expenses'])

<div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-bottom:1rem">
    <div class="stat-card"><div class="stat-info"><div class="stat-label">{{ $setup ? 'مجموع التأسيس' : 'مجموع المصروفات' }}</div><div class="stat-value">{{ $money($total) }}</div></div></div>
    <div class="stat-card"><div class="stat-info"><div class="stat-label">منها بتمويل صاحب المشروع</div><div class="stat-value">{{ $money($owner) }}</div></div></div>
</div>

@if($kinds->isNotEmpty())
<div class="card" style="margin-bottom:1rem">
    <div class="card-header"><span class="card-title">حسب النوع</span></div>
    <div class="card-body" style="display:grid;gap:.8rem">
        @foreach($kinds as $id => $kind)
            <a href="{{ route('costing.expenses.index', array_merge(request()->except('page', 'category_id'), ['category_id' => $id])) }}" style="display:grid;gap:.3rem;color:inherit;text-decoration:none">
                <span style="display:flex;justify-content:space-between;gap:1rem"><span>{{ $kind['name'] }} <small style="color:var(--text-muted)">({{ $kind['count'] }})</small></span><strong>{{ $money($kind['amount']) }}</strong></span>
                <span aria-hidden="true" style="display:block;height:6px;border-radius:3px;background:var(--border)"><span style="display:block;height:6px;border-radius:3px;background:#b5173f;width:{{ $total > 0 ? max(1, round($kind['amount'] / $total * 100)) : 0 }}%"></span></span>
            </a>
        @endforeach
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><span class="card-title">التفصيل</span><span>{{ number_format($expenses->total()) }} سجل</span></div>
    <div class="table-wrap" style="border:0;border-radius:0">
        <table class="data-table">
            <thead><tr><th>التاريخ</th><th>النوع</th><th>المبلغ</th><th>الملاحظة</th><th>مصدر الدفع</th><th>سجّله</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            @forelse($expenses as $expense)
                <tr>
                    <td>{{ $expense->expense_date?->format('d/m/Y') }}</td>
                    <td>{{ $expense->category?->name ?? '—' }}</td>
                    <td><strong>{{ $money($expense->amount) }}</strong></td>
                    <td style="max-width:280px">{{ \Illuminate\Support\Str::limit($expense->description, 65) }}</td>
                    <td>{{ $expense->paidFrom() }}</td>
                    <td>{{ $expense->creator?->display_name ?? 'غير مسجل' }}</td>
                    <td><span class="badge {{ $expense->status?->badgeClass() }}">{{ $expense->status?->label() }}</span></td>
                    <td><a class="btn btn-ghost btn-sm" href="{{ route('costing.expenses.show', $expense) }}">فتح</a></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="empty-state"><h3>{{ $setup ? 'لم يُسجَّل شيء للتأسيس بعد' : 'لا توجد مصروفات في هذه الأيام' }}</h3></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:1rem">{{ $expenses->links() }}</div>
</div>
@endsection
