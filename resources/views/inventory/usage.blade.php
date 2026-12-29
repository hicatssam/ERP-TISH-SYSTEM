@extends('layouts.app')
@section('title', 'استهلاك المواد')
@section('page-title', 'استهلاك المواد')

@push('styles')
<style>
.us-date{width:auto;min-height:44px}
.us-panel h2{padding:12px 14px;border-bottom:1px solid var(--border);font-size:.98rem;font-weight:800}
.us-row{display:flex;gap:14px;align-items:center;justify-content:space-between;min-height:44px;padding:8px 14px;border-bottom:1px solid var(--border)}
.us-row:last-child{border:0}
.us-row small{display:block;color:var(--text-muted);font-size:.78rem}
.us-row a{color:inherit}
@media (max-width:720px){
  .us-table thead{display:none}
  .us-table tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 12px;padding:11px 12px;border-bottom:1px solid var(--border)}
  .iv .us-table td{padding:0;border:0}
  .us-table td:first-child{grid-column:1/-1}
  .us-table td[data-label]::before{content:attr(data-label) ": ";color:var(--text-muted);font-size:.78rem}
}
</style>
@endpush

@php
    $qty = fn (float $n, string $unit): string => \App\Support\SmartNumber::format($n, 3).' '.\App\Support\StockUnit::label($unit);
    $money = fn ($n): string => '₪'.\App\Support\SmartNumber::format((float) $n, 2);
    $percent = $revenue > 0 ? (int) floor($known / $revenue * 100) : 0;
    $noRecipe = $dishes->filter(fn (array $dish): bool => $dish['problem'] !== null && $dish['unpriced'] === []);
@endphp

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $location->id])
<div class="iv">
    <div class="iv-head">
        <div><h1>استهلاك المواد</h1><p>الكمية المتوقع استهلاكها من كل مادة حسب المبيعات والوصفات، والكمية المخصومة فعلًا، ونتيجة الجرد.</p></div>
        <form class="iv-row iv-noprint" method="GET">
            @if($locations->count() > 1)<select class="form-select us-date" name="location_id" aria-label="الموقع">
                @foreach($locations as $option)<option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>@endforeach
            </select>@endif
            <input class="form-input us-date" type="date" name="date_from" value="{{ $from }}" aria-label="من">
            <input class="form-input us-date" type="date" name="date_to" value="{{ $to }}" aria-label="إلى">
            <button class="btn btn-outline">عرض</button>
        </form>
    </div>

    @if($costs)
    <div class="iv-stats">
        <div class="iv-stat"><span>مبيعات الأصناف</span><strong class="iv-num">{{ $money($revenue) }}</strong></div>
        <div class="iv-stat"><span>تكلفتها حسب الوصفات</span><strong class="iv-num">{{ $money($cost) }}</strong><span>للأصناف المعروفة تكلفتها فقط</span></div>
        <div class="iv-stat"><span>التكلفة معروفة لـ</span><strong class="iv-num {{ $percent >= 100 ? 'iv-good' : 'iv-warn' }}">{{ $percent }}%</strong><span>من المبيعات</span></div>
        <div class="iv-stat"><span>حصة المواد من البيع</span><strong class="iv-num">{{ $known > 0 ? round($cost / $known * 100).'%' : '—' }}</strong><span>للمعروف فقط</span></div>
    </div>
    @if($unpriced->isNotEmpty() || $noRecipe->isNotEmpty())
    <section class="iv-panel us-panel"><h2>ما ينقص لمعرفة التكلفة كاملة</h2>
        @foreach($unpriced->take(8) as $row)
            <div class="us-row"><span><a href="{{ route('inventory.item', ['product' => $row['product_id'], 'location_id' => $location->id]) }}">{{ $row['name'] }}</a><small>بلا سعر شراء</small></span><span class="iv-muted">في أصناف مباعة بقيمة <b class="iv-num">{{ $money($row['revenue']) }}</b></span></div>
        @endforeach
        @foreach($noRecipe->take(8) as $row)
            <div class="us-row"><span><a href="{{ route('inventory.menu', ['location_id' => $location->id]) }}">{{ $row['name'] }}</a><small>{{ $row['problem'] }}</small></span><span class="iv-muted">بيع بقيمة <b class="iv-num">{{ $money($row['revenue']) }}</b></span></div>
        @endforeach
    </section>
    @endif
    @endif

    <section class="iv-panel us-panel"><h2>المواد ({{ $materials->count() }})</h2>
        @if($materials->isEmpty())<div class="iv-empty"><strong>لا توجد مبيعات بوصفات في هذه الأيام</strong></div>
        @else
        <table class="iv-table us-table">
            <thead><tr><th>المادة</th><th>حسب الوصفات</th><th>المخصوم في النظام</th><th>هدر مسجّل</th><th>فرق الجرد</th>@if($costs)<th>التكلفة</th>@endif</tr></thead>
            <tbody>@foreach($materials as $row)
                @php $missing = round($row['expected'] - $row['deducted'], 3); $count = $counted[$row['product_id']] ?? null; @endphp
                <tr>
                    <td><a href="{{ route('inventory.item', ['product' => $row['product_id'], 'location_id' => $location->id]) }}" style="color:inherit;font-weight:700;text-decoration:none">{{ $row['name'] }}</a></td>
                    <td data-label="حسب الوصفات">{{ $qty($row['expected'], $row['unit']) }}</td>
                    <td data-label="المخصوم">{{ $qty($row['deducted'], $row['unit']) }}@if($missing > 0.001)<div class="iv-muted iv-warn">{{ $qty($missing, $row['unit']) }} لم تُخصم</div>@endif</td>
                    <td data-label="هدر">{{ $row['wasted'] > 0 ? $qty($row['wasted'], $row['unit']) : '—' }}</td>
                    <td data-label="الجرد">@if($count)<span class="{{ $count['quantity'] < 0 ? 'iv-bad' : 'iv-good' }}">{{ $count['quantity'] < 0 ? 'ناقص' : 'زائد' }} {{ $qty(abs($count['quantity']), $row['unit']) }}</span>@else<span class="iv-muted">بدون فرق</span>@endif</td>
                    @if($costs)<td data-label="التكلفة">{{ $row['cost'] === null ? 'بلا سعر' : $money($row['cost']) }}</td>@endif
                </tr>
            @endforeach</tbody>
        </table>
        @endif
    </section>
    <p class="iv-muted">«لم تُخصم» تعني أن أصنافًا بيعت قبل تجهيز وصفتها. هذه الصفحة للعرض فقط، ولا تغيّر الرصيد.</p>
</div>
@endsection
