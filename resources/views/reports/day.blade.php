@extends('layouts.app')
@section('title', 'ملخص اليوم')
@section('page-title', 'ملخص اليوم')

@push('styles')
<style>
.dy-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:start}
.dy-panel h2{display:flex;gap:10px;align-items:baseline;justify-content:space-between;padding:12px 14px;border-bottom:1px solid var(--border);font-size:.98rem;font-weight:800}
.dy-panel h2 a,.dy-more{color:var(--iv-main);font-size:.8rem;font-weight:700;text-decoration:none}
.dy-panel h2 a:hover,.dy-row a:hover,.dy-more:hover{text-decoration:underline;text-underline-offset:3px}
.dy-row{display:flex;gap:14px;align-items:center;justify-content:space-between;min-height:44px;padding:8px 14px;border-bottom:1px solid var(--border)}
.dy-row:last-child{border:0}
.dy-row>span:first-child{min-width:0;overflow-wrap:anywhere}
.dy-row a:not(.dy-more){color:inherit;text-decoration:none}
.dy-row small{display:block;color:var(--text-muted);font-size:.78rem;line-height:1.5}
.dy-row b{flex:0 0 auto}
.dy-sum{background:rgba(138,21,56,.05);font-weight:800}
.dy-none{padding:14px;color:var(--text-muted);font-size:.88rem}
.dy-date{width:auto;min-height:44px}
@media (max-width:900px){.dy-grid{grid-template-columns:minmax(0,1fr)}}
@media (max-width:720px){.iv-head form{width:100%}.iv-head form .dy-date{flex:1 1 130px;min-width:0}}
@media print{.dy-panel{break-inside:avoid}}
</style>
@endpush

@php
    $user = auth()->user();
    $money = fn ($amount): string => '₪'.\App\Support\SmartNumber::format((float) $amount, 2);
    $total = fn (string ...$lists): float => collect($lists)->sum(fn (string $list) => $day[$list]->sum('amount'));
    $period = ['date_from' => $date, 'date_to' => $date, 'location_id' => $location->id];
    $here = ['location_id' => $location->id];
    $stockPages = $user->can('inventory.view');
    $orderPages = $user->can('orders.view');
    $short = -$day['counts']['differences']->where('amount', '<', 0)->sum('amount');
    $over = $day['counts']['differences']->where('amount', '>', 0)->sum('amount');
@endphp

@section('content')
@include('partials.iv-style')
<div class="iv">
    <div class="iv-head">
        <div><h1>{{ \App\Support\ArabicDate::date($date) }}</h1>
            <p>{{ $location->name }}{{ $date === $today ? ' — حتى الآن، '.\App\Support\ArabicDate::time(now()) : '' }}</p></div>
        <form class="iv-row iv-noprint" method="GET" action="{{ route('reports.day') }}">
            @if($locations->count() > 1)
                <select class="form-select dy-date" name="location_id" aria-label="الفرع" onchange="this.form.submit()">
                    @foreach($locations as $option)<option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>@endforeach
                </select>
            @endif
            <a class="btn btn-outline" href="{{ route('reports.day', ['date' => $previous] + $here) }}">السابق</a>
            <input class="form-input dy-date" type="date" name="date" value="{{ $date }}" max="{{ $today }}" aria-label="التاريخ" onchange="if (this.value) this.form.submit()">
            @if($next)<a class="btn btn-outline" href="{{ route('reports.day', ['date' => $next] + $here) }}">التالي</a>@endif
        </form>
    </div>

    <div class="iv-stats">
        <a class="iv-stat" href="{{ route('reports.show', ['type' => 'daily-sales'] + $period) }}"><span>المبيعات</span>
            <strong class="iv-num">{{ $money($day['sales']['total']) }}</strong>
            @if($day['change'] !== null)<span class="{{ $day['change'] < 0 ? 'iv-bad' : 'iv-good' }}">{{ \App\Services\Reports\DaySummaryService::change($day['change'], $date === $today) }}</span>@endif</a>
        <a class="iv-stat" href="{{ route('reports.show', ['type' => 'invoices'] + $period) }}"><span>الفواتير</span>
            <strong class="iv-num">{{ $day['sales']['invoices'] }}</strong><span>متوسط الفاتورة {{ $money($day['sales']['average']) }}</span></a>
        <a class="iv-stat" href="#given"><span>خصومات وضيافة</span>
            <strong class="iv-num">{{ $money($total('discounts', 'free')) }}</strong><span>{{ $day['discounts']->count() }} خصم، {{ $day['free']->count() }} ضيافة</span></a>
        <a class="iv-stat" href="#cancelled"><span>ملغى ومحذوف</span>
            <strong class="iv-num">{{ $money($total('cancelled', 'removed')) }}</strong><span>{{ $day['cancelled']->count() }} طلب، {{ $day['removed']->count() }} تعديل</span></a>
    </div>

    <div class="dy-grid">
        <section class="iv-panel dy-panel"><h2>ما دخل الصندوق والحسابات
                @if($user->isAdmin() || $user->can('financial.cash.view'))<a class="iv-noprint" href="{{ route('daily-cash.index', ['date' => $date] + $here) }}">اليومية النقدية</a>@endif</h2>
            @forelse($day['money'] as $row)
                <div class="dy-row"><span>{{ $row['name'] }}</span><b class="iv-num">{{ $money($row['amount']) }}</b></div>
            @empty<p class="dy-none">لم يدخل شيء.</p>@endforelse
            @if($day['money']->count() > 1)<div class="dy-row dy-sum"><span>المجموع</span><b class="iv-num">{{ $money($day['money']->sum('amount')) }}</b></div>@endif
            @if($day['returned'] > 0)<div class="dy-row"><span>أُعيد للزبائن<small>مطروح من المبالغ أعلاه</small></span><b class="iv-num">{{ $money($day['returned']) }}</b></div>@endif
            @if($day['sales']['remaining'] > 0)<div class="dy-row"><span>لم يُدفع بعد من فواتير هذا اليوم</span><b class="iv-num iv-warn">{{ $money($day['sales']['remaining']) }}</b></div>@endif
            @foreach($day['shifts'] as $row)
                <div class="dy-row"><span>وردية {{ $row['name'] }}<small>{{ $row['note'] ?: 'فرق الصندوق عند الإغلاق' }}</small></span>
                    <b class="{{ abs($row['amount']) < 0.01 ? 'iv-good' : ($row['amount'] < 0 ? 'iv-bad' : 'iv-warn') }}">@if(abs($row['amount']) < 0.01)مطابق@else{{ $row['amount'] < 0 ? 'ناقص' : 'زائد' }} <span class="iv-num">{{ $money(abs($row['amount'])) }}</span>@endif</b></div>
            @endforeach
        </section>

        <section class="iv-panel dy-panel"><h2>المواد @if($stockPages)<a class="iv-noprint" href="{{ route('inventory.shopping', $here) }}">قائمة الشراء</a>@endif</h2>
            @foreach($day['dearer'] as $row)
                <div class="dy-row"><span>{{ $row['name'] }}<small class="iv-bad">{{ $row['text'] }}</small><small>{{ $row['supplier'] }}</small></span><b class="iv-tag iv-bad">ارتفع سعرها</b></div>
            @endforeach
            @if($toBuy?->isNotEmpty())
                <div class="dy-row"><span>للشراء الآن<small>{{ $toBuy->take(8)->implode('، ') }}{{ $toBuy->count() > 8 ? '…' : '' }}</small></span><b class="iv-num iv-warn">{{ $toBuy->count() }}</b></div>
            @endif
            @if($recent && $day['counts']['asked'] > 0)
                <div class="dy-row"><span>@if($date === $today && $user->can('inventory.count'))<a href="{{ route('inventory.entry', ['show' => 'daily'] + $here) }}">الجرد اليومي</a>@else الجرد اليومي @endif
                    <small>{{ $day['counts']['counted'] }} مادة عُدّت في هذا اليوم</small></span>
                    <b class="iv-num {{ $day['counts']['done'] >= $day['counts']['asked'] ? 'iv-good' : 'iv-warn' }}">{{ $day['counts']['done'] }}/{{ $day['counts']['asked'] }}</b></div>
            @endif
            @foreach($day['counts']['differences']->take(6) as $row)
                <div class="dy-row"><span>{{ $row['title'] }}<small>{{ $row['quantity'] < 0 ? 'ناقص' : 'زائد' }} {{ \App\Support\StockUnit::number(abs($row['quantity'])) }} {{ $row['unit'] }} عند الجرد</small></span>
                    <b class="iv-num {{ $row['amount'] < 0 ? 'iv-bad' : '' }}">{{ $row['amount'] ? $money(abs($row['amount'])) : 'بلا سعر' }}</b></div>
            @endforeach
            @if($day['counts']['differences']->isNotEmpty())
                <div class="dy-row dy-sum"><span>فرق الجرد @if($stockPages)<small class="iv-noprint"><a class="dy-more" href="{{ route('inventory.movements', ['group' => 'count'] + $period) }}">كل حركات الجرد</a></small>@endif</span>
                    <b>@foreach(array_filter(['ناقص' => $short, 'زائد' => $over], fn ($amount) => $amount >= 0.01) ?: ['ناقص' => 0] as $word => $amount){{ $loop->first ? '' : '، ' }}{{ $word }} <span class="iv-num">{{ $money($amount) }}</span>@endforeach</b></div>
            @endif
            @if($day['dearer']->isEmpty() && ! $toBuy?->isNotEmpty() && $day['counts']['differences']->isEmpty() && ! ($recent && $day['counts']['asked'] > 0))<p class="dy-none">لا جرد ولا ارتفاع أسعار في هذا اليوم.</p>@endif
        </section>

        @foreach([
            ['given', 'خصومات وضيافة', ['discounts' => null, 'free' => 'ضيافة'], 'لا خصومات ولا ضيافة.', null],
            ['cancelled', 'طلبات ملغاة وأصناف محذوفة', ['cancelled' => 'طلب ملغى', 'removed' => null], 'لم يُلغَ شيء.', null],
            ['waste', 'هدر وتلف', ['waste' => null], 'لا هدر مسجّل.', $stockPages ? route('inventory.movements', ['group' => 'waste'] + $period) : null],
        ] as [$id, $title, $lists, $none, $details])
            @php $rows = collect($lists)->flatMap(fn (?string $tag, string $list) => $day[$list]->map(fn (array $row) => $row + ['tag' => $tag]))->sortByDesc('amount')->values(); @endphp
            <section class="iv-panel dy-panel" id="{{ $id }}"><h2>{{ $title }}
                    @if($details && $rows->isNotEmpty())<a class="iv-noprint" href="{{ $details }}">التفاصيل</a>@endif</h2>
                @forelse($rows as $row)
                    @if($loop->index === 8)<details><summary class="dy-row dy-more">كل الباقي ({{ $rows->count() - 8 }})</summary>@endif
                    <div class="dy-row"><span>@if($orderPages && isset($row['order_id']))<a href="{{ route('orders.show', $row['order_id']) }}">{{ $row['title'] }}</a>@else{{ $row['title'] }}@endif
                            <small>{{ implode(' · ', array_filter([$row['tag'], $row['reason'], $row['by']])) }}</small></span>
                        <b class="iv-num">{{ $row['amount'] ? $money($row['amount']) : 'بلا سعر' }}</b></div>
                    @if($loop->last && $rows->count() > 8)</details>@endif
                @empty<p class="dy-none">{{ $none }}</p>@endforelse
                @if($rows->count() > 1)<div class="dy-row dy-sum"><span>المجموع</span><b class="iv-num">{{ $money($rows->sum('amount')) }}</b></div>@endif
            </section>
        @endforeach
    </div>
</div>
@endsection
