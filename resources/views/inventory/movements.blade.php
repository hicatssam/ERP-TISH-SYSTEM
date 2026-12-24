@extends('layouts.app')
@section('title', 'حركات المخزون')
@section('page-title', 'حركات المخزون')

@push('styles')
<style>
.mv-tools{display:grid;gap:10px;padding:12px}
.mv-tools .form-input[type=date]{width:auto;min-height:44px}
.mv-table .mv-day th{background:transparent;color:var(--text);font-size:.92rem;padding-top:14px}
.mv-table .mv-by{white-space:nowrap}
@media (max-width:720px){
  .mv-table thead{display:none}
  .mv-table tr[data-move]{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;padding:9px 12px;border-bottom:1px solid var(--border)}
  .iv .mv-table tr[data-move] td{padding:0;border:0}
  .mv-table .mv-day,.mv-table .mv-day th{display:block}
  .mv-table td.mv-what{grid-area:1/1}.mv-table td.mv-size{grid-area:1/2;text-align:end}
  .mv-table td.mv-why{grid-area:2/1}.mv-table td.mv-left{grid-area:2/2;text-align:end}
  .mv-table td.mv-by{grid-column:1/-1;color:var(--text-muted);font-size:.76rem}
  .iv .mv-table .iv-only-wide{display:none}
  .mv-dates{display:grid;grid-template-columns:1fr 1fr;width:100%}
  .mv-dates .form-input{min-width:0;width:100%!important}
}
</style>
@endpush

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
    $today = \App\Support\BusinessTime::today();
    $yesterday = \App\Support\BusinessTime::now()->subDay()->toDateString();
    $week = \App\Support\BusinessTime::now()->subDays(6)->toDateString();
    $from = $filters['date_from'] ?? null;
    $to = $filters['date_to'] ?? null;
    $with = fn (array $change) => route('inventory.movements', array_filter(array_merge($filters, $change), fn ($value) => $value !== null && $value !== ''));
    $periods = [['كل الأيام', null, null], ['اليوم', $today, $today], ['أمس', $yesterday, $yesterday], ['آخر 7 أيام', $week, $today]];
    $showOrders = auth()->user()->isAdmin() || auth()->user()->can('orders.view');
@endphp

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $filters['location_id'] ?? null])
<div class="iv">
    <div class="iv-head">
        <div><h1>حركات المخزون</h1>
            <p>{{ $product ? ($product->name_ar ?: $product->name) : 'كل ما دخل وخرج، ومن سجّله' }}</p></div>
        @if($product)<a class="btn btn-outline iv-noprint" href="{{ $with(['product_id' => null]) }}">كل المواد</a>@endif
    </div>
    <div class="iv-panel mv-tools iv-noprint">
        <form method="GET" class="iv-row">
            @foreach(['group', 'reason', 'product_id'] as $name)@if(!empty($filters[$name]))<input type="hidden" name="{{ $name }}" value="{{ $filters[$name] }}">@endif @endforeach
            @unless($product)<input class="form-input iv-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ابحث باسم المادة" aria-label="ابحث باسم المادة">@endunless
            @if($locations->count() > 1)
                <select name="location_id" class="form-select" style="width:auto" aria-label="الفرع" onchange="this.form.requestSubmit()"><option value="">كل الفروع</option>
                    @foreach($locations as $loc)<option value="{{ $loc->id }}" @selected(($filters['location_id'] ?? null) == $loc->id)>{{ $loc->name }}</option>@endforeach</select>
            @endif
            <span class="iv-row mv-dates">
                <input class="form-input" type="date" name="date_from" value="{{ $from }}" max="{{ $today }}" aria-label="من تاريخ">
                <input class="form-input" type="date" name="date_to" value="{{ $to }}" max="{{ $today }}" aria-label="إلى تاريخ">
            </span>
            <button class="btn btn-gold" type="submit">عرض</button>
        </form>
        <div class="iv-chips" role="group" aria-label="الفترة">
            @foreach($periods as [$label, $start, $end])
                <a class="iv-chip" href="{{ $with(['date_from' => $start, 'date_to' => $end]) }}" @if($from === $start && $to === $end) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <div class="iv-chips" role="group" aria-label="نوع الحركة">
            <a class="iv-chip" href="{{ $with(['group' => null, 'reason' => null]) }}" @if(empty($filters['group']) && empty($filters['reason'])) aria-current="true" @endif>كل الأنواع</a>
            @foreach($groups as $value => $label)
                <a class="iv-chip" href="{{ $with(['group' => $value, 'reason' => null]) }}" @if(($filters['group'] ?? null) === $value) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="iv-panel">
        @if($movements->isEmpty())
            <div class="iv-empty"><strong>لا توجد حركات هنا</strong>غيّر الفترة أو نوع الحركة.</div>
        @else
        <table class="iv-table mv-table">
            <thead><tr><th>المادة</th><th>السبب</th><th>الكمية</th><th>الرصيد بعدها</th>@if($locations->count() > 1)<th>الفرع</th>@endif<th>الوقت والموظف</th></tr></thead>
            <tbody>
            @foreach($movements->groupBy(fn ($movement) => \App\Support\BusinessTime::localDate($movement->created_at)) as $day => $list)
                <tr class="mv-day"><th colspan="6">{{ \App\Support\ArabicDate::date($list->first()->created_at) }}</th></tr>
                @foreach($list as $movement)
                    @php $in = $movement->isIncrease(); $order = $movement->reference_type === 'orders' ? $orders->get($movement->reference_id) : null; @endphp
                    <tr data-move>
                        <td class="mv-what"><strong>{{ $movement->product?->name_ar ?: ($movement->product?->name ?? 'مادة محذوفة') }}</strong></td>
                        <td class="mv-why"><span class="iv-muted">{{ $movement->reason?->label() ?? '—' }}
                            @if($order) · @if($showOrders)<a href="{{ route('orders.show', $movement->reference_id) }}" dir="ltr">{{ $order }}</a>@else<span dir="ltr">{{ $order }}</span>@endif @endif
                            @if($movement->note && ! $order) · {{ \Illuminate\Support\Str::limit($movement->note, 60) }}@endif</span></td>
                        <td class="mv-size {{ $in ? 'iv-good' : 'iv-bad' }}"><strong class="iv-num">{{ $in ? '+' : '-' }}{{ $fmt($movement->quantity) }}</strong> <small>{{ \App\Support\StockUnit::label($movement->product?->unit) }}</small></td>
                        <td class="mv-left"><span class="iv-only-phone iv-muted">بقي </span><span class="iv-num {{ $movement->balance_after < 0 ? 'iv-bad' : '' }}">{{ $fmt($movement->balance_after) }}</span></td>
                        @if($locations->count() > 1)<td class="iv-only-wide">{{ $movement->location?->name }}</td>@endif
                        <td class="mv-by">{{ \App\Support\TishDisplayTime::format($movement->created_at, 'H:i') }}{{ $movement->creator ? ' · '.$movement->creator->display_name : '' }}</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
    <div class="iv-noprint">{{ $movements->links() }}</div>
    <p class="iv-muted iv-noprint">سجلات سابقة:
        <a href="{{ route('inventory.opening-stock.index') }}">الرصيد الافتتاحي</a>
        @can('inventory.count') · <a href="{{ route('stock-counts.index') }}">جلسات الجرد</a>@endcan</p>
</div>
@endsection
