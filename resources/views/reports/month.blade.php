@extends('layouts.app')
@section('title', 'تقرير الشهر')
@section('page-title', 'تقرير الشهر')

@push('styles')
<style>
.mo-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;align-items:start}
.mo-panel h2{display:flex;gap:10px;align-items:baseline;justify-content:space-between;padding:12px 14px;border-bottom:1px solid var(--border);font-size:.98rem;font-weight:800}
.mo-panel h2 a,.mo-more{color:var(--iv-main);font-size:.8rem;font-weight:700;text-decoration:none}
.mo-row{display:flex;gap:14px;align-items:center;justify-content:space-between;min-height:42px;padding:7px 14px;border-bottom:1px solid var(--border)}
.mo-row:last-child{border:0}
.mo-row>span:first-child{min-width:0;overflow-wrap:anywhere}
.mo-row small{display:block;color:var(--text-muted);font-size:.78rem;line-height:1.5}
.mo-row b{flex:0 0 auto}
.mo-sum{background:rgba(138,21,56,.05);font-weight:800}
.mo-none{padding:14px;color:var(--text-muted);font-size:.88rem}
.mo-date{width:auto;min-height:44px}
.mo-share{display:block;height:5px;margin-top:4px;border-radius:9px;background:rgba(128,128,128,.16)}
.mo-share i{display:block;height:100%;border-radius:9px;background:var(--iv-main)}
.mo-chart{position:relative;padding:14px}
.mo-cols{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:2px;height:150px;border-bottom:1px solid var(--border)}
.mo-col{display:flex;align-items:flex-end;justify-content:center;min-width:0;border:0;padding:0;background:none;cursor:default}
.mo-col i{display:block;width:100%;max-width:24px;border-radius:4px 4px 0 0;background:var(--iv-main)}
.mo-col:hover i,.mo-col:focus-visible i{opacity:.72}
.mo-col:focus-visible{outline:2px solid var(--iv-main);outline-offset:1px}
.mo-axis{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:2px;margin-top:4px;color:var(--text-muted);font-size:.7rem;text-align:center}
.mo-axis span{white-space:nowrap;overflow:visible;min-width:0;display:grid;justify-content:center}
.mo-tip{min-height:1.5em;margin:0 0 6px;color:var(--text-mid);font-size:.84rem;font-weight:700}
.mo-wide{grid-column:1/-1}
@media (max-width:900px){.mo-grid{grid-template-columns:minmax(0,1fr)}}
@media (max-width:720px){.iv-head form{width:100%}.iv-head form .mo-date{flex:1 1 130px;min-width:0}.mo-dishes thead{display:none}
  .mo-dishes tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 12px;padding:9px 14px;border-bottom:1px solid var(--border)}.iv .mo-dishes td{padding:0;border:0}
  .mo-dishes td:nth-child(3){text-align:end}}
@media print{.mo-panel{break-inside:avoid}}
</style>
@endpush

@php
    $money = fn ($amount): string => '₪'.\App\Support\SmartNumber::format((float) $amount, 2);
    $signed = fn (float $amount): string => ($amount < 0 ? '−' : '+').' '.$money(abs($amount));
    $here = ['location_id' => $location->id];
    $period = ['date_from' => $report['from'], 'date_to' => $report['to']] + $here;
    $go = fn (string $route, array $with = []) => \Illuminate\Support\Facades\Route::has($route) ? route($route, $with) : null;
    $sales = $report['sales'];
    $best = $report['days']->sortByDesc('amount')->first();
    $worked = $report['days']->where('invoices', '>', 0);
    $books = $withProfit ? $report['profit']['books'] : null;
    $sure = $withProfit && $books && $report['profit']['is_profit_reliable'];
    $given = ['discounts' => 'خصومات', 'free' => 'ضيافة', 'cancelled' => 'طلبات ملغاة', 'removed' => 'أصناف محذوفة بعد الإرسال', 'waste' => 'هدر وتلف'];
@endphp

@section('content')
@include('partials.iv-style')
<div class="iv">
    <div class="iv-head">
        <div><h1>{{ $title }}</h1><p>{{ $location->name }}{{ $report['open'] ? ' — من أول الشهر حتى الآن' : '' }}</p></div>
        <form class="iv-row iv-noprint" method="GET" action="{{ route('reports.month') }}">
            @if($locations->count() > 1)
                <select class="form-select mo-date" name="location_id" aria-label="الفرع" onchange="this.form.submit()">
                    @foreach($locations as $option)<option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>@endforeach
                </select>
            @endif
            <a class="btn btn-outline" href="{{ route('reports.month', ['month' => $previous] + $here) }}">السابق</a>
            <input class="form-input mo-date" type="month" name="month" value="{{ $month }}" max="{{ $now }}" aria-label="الشهر" onchange="if (this.value) this.form.submit()">
            @if($next)<a class="btn btn-outline" href="{{ route('reports.month', ['month' => $next] + $here) }}">التالي</a>@endif
        </form>
    </div>
    <div class="iv-noprint">@include('reports.partials.native-actions', ['nativeReport' => 'month', 'nativeParams' => ['month' => $month] + $here])</div>

    <div class="iv-stats">
        <div class="iv-stat"><span>المبيعات</span><strong class="iv-num">{{ $money($sales['total']) }}</strong>
            @if($report['change'] !== null)<span class="{{ $report['change'] < 0 ? 'iv-bad' : 'iv-good' }}">{{ $report['change'] === 0 ? 'مثل' : ($report['change'] > 0 ? 'أعلى ' : 'أقل ').abs($report['change']).'% من' }} {{ $report['open'] ? 'نفس الأيام من الشهر الماضي' : 'الشهر الماضي' }}</span>@endif</div>
        <div class="iv-stat"><span>الفواتير</span><strong class="iv-num">{{ number_format($sales['invoices']) }}</strong><span>متوسط الفاتورة {{ $money($sales['average']) }}</span></div>
        <div class="iv-stat"><span>متوسط اليوم</span><strong class="iv-num">{{ $worked->isEmpty() ? '—' : $money(round($worked->avg('amount'), 0)) }}</strong><span>{{ $worked->count() }} يوم عمل</span></div>
        @if($withProfit)
            <div class="iv-stat"><span>{{ $sure && $books['net'] < 0 ? 'الخسارة' : 'صافي الربح' }}</span>
                @if($sure)<strong class="iv-num {{ $books['net'] < 0 ? 'iv-bad' : 'iv-good' }}">{{ $money(abs($books['net'])) }}</strong><span>{{ $report['missing'] === [] ? 'بعد كل المصروفات' : 'توجد بيانات ناقصة أدناه' }}</span>
                @elseif($report['estimate'] !== null)<strong class="iv-num">{{ $signed($report['estimate']) }}</strong><span>تقديري، من وصفات وأسعار اليوم</span>
                @else<strong>غير معروف</strong><span>التكلفة ناقصة</span>@endif</div>
        @else
            <div class="iv-stat"><span>لم يُدفع بعد</span><strong class="iv-num">{{ $money($sales['remaining']) }}</strong></div>
        @endif
    </div>

    <section class="iv-panel mo-panel"><h2>المبيعات كل يوم</h2>
        <div class="mo-chart" data-chart>
            <p class="mo-tip" aria-live="polite" data-default="{{ $best && $best['amount'] > 0 ? 'أفضل يوم: '.\App\Support\ArabicDate::date($best['date']).'، '.$money($best['amount']) : 'لا مبيعات بعد' }}"></p>
            <div class="mo-cols">@foreach($report['days'] as $day)<button type="button" class="mo-col" data-tip="{{ \App\Support\ArabicDate::date($day['date']) }}: {{ $money($day['amount']) }}، {{ $day['invoices'] }} فاتورة" aria-label="{{ $day['date'] }}: {{ $money($day['amount']) }}"><i style="height:{{ $best['amount'] > 0 ? round($day['amount'] / $best['amount'] * 100, 1) : 0 }}%"></i></button>@endforeach</div>
            <div class="mo-axis" aria-hidden="true">@foreach($report['days'] as $day)<span>{{ $loop->first || ($loop->iteration % 5 === 0) ? $loop->iteration : '' }}</span>@endforeach</div>
        </div>
    </section>

    <div class="mo-grid">
        @if($withProfit)
        <section class="iv-panel mo-panel"><h2>{{ $sure ? 'كيف حُسب الربح' : 'المسجّل في الدفاتر' }}
                @if($go('costing.profitability'))@can('costing.view')<a class="iv-noprint" href="{{ route('costing.profitability', $period) }}">التفاصيل</a>@endcan @endif</h2>
            @if($books)
                @forelse($books['lines'] as $line)
                    <div class="mo-row"><span>{{ $line['code'] === '6300' ? 'الهدر وفرق الجرد' : $line['name'] }}</span><b class="iv-num">{{ $signed($line['amount']) }}</b></div>
                @empty<p class="mo-none">لا شيء مسجّل لهذا الشهر.</p>@endforelse
                <div class="mo-row mo-sum"><span>{{ $sure && $books['net'] < 0 ? 'الخسارة' : 'صافي الربح' }}</span><b class="{{ $sure ? 'iv-num' : '' }}">{{ $sure ? $money(abs($books['net'])) : 'غير معروف، التكلفة ناقصة' }}</b></div>
            @endif
            @if($report['estimate'] !== null)<div class="mo-row"><span>تقدير الربح<small>تكلفة المواد {{ $money($report['usage']['cost']) }} من وصفات وأسعار اليوم، وبعد المصروفات المسجّلة</small></span><b class="iv-num">{{ $signed($report['estimate']) }}</b></div>@endif
            @if($report['setup'] > 0)<div class="mo-row"><span>مجموع تأسيس المشروع<small>لكل الأشهر، وغير مخصوم من الربح</small></span><b class="iv-num">{{ $money($report['setup']) }}</b></div>@endif
        </section>

        <section class="iv-panel mo-panel"><h2>{{ $report['missing'] === [] ? 'المصروفات حسب النوع' : 'ما ينقص ليكون الربح صحيحًا' }}</h2>
            @foreach($report['missing'] as $gap)
                <div class="mo-row"><span class="iv-warn">{{ $gap['text'] }}</span>@if($go($gap['route']))<a class="btn btn-outline btn-sm iv-noprint" href="{{ $go($gap['route'], $gap['route'] === 'payroll.index' ? [] : $period) }}">افتح</a>@endif</div>
            @endforeach
            @if($report['missing'] !== [] && $report['expenses']->isNotEmpty())<div class="mo-row mo-sum"><span>المصروفات حسب النوع</span><b class="iv-num">{{ $money($report['expenses']->sum('amount')) }}</b></div>@endif
            @foreach($report['expenses'] as $row)<div class="mo-row"><span>{{ $row['name'] }}</span><b class="iv-num">{{ $money($row['amount']) }}</b></div>@endforeach
        </section>
        @endif

        <section class="iv-panel mo-panel mo-wide"><h2>الأصناف <span class="iv-muted">{{ $report['dishes']->count() }} صنف</span></h2>
            @if($report['dishes']->isEmpty())<p class="mo-none">لا مبيعات في هذا الشهر.</p>@else
            <table class="iv-table mo-dishes"><thead><tr><th>الصنف</th><th>الكمية</th><th>المبيعات</th>@if($withProfit)<th>تكلفة المواد</th><th>ربح الصنف</th>@endif</tr></thead><tbody>
                @foreach($report['dishes'] as $dish)
                    <tr @if($loop->index >= 15) data-rest hidden @endif><td><strong>{{ $dish['name'] }}</strong></td><td>{{ \App\Support\SmartNumber::format($dish['quantity'], 3) }}</td><td class="iv-num">{{ $money($dish['revenue']) }}</td>
                        @if($withProfit)<td class="iv-muted">@if($dish['cost'] === null){{ $dish['problem'] }}@else تكلفة <span class="iv-num">{{ $money($dish['cost']) }}</span>@endif</td>
                            <td>@if($dish['cost'] !== null)<b class="iv-num {{ $dish['revenue'] < $dish['cost'] ? 'iv-bad' : 'iv-good' }}">{{ $signed($dish['revenue'] - $dish['cost']) }}</b>@endif</td>@endif</tr>
                @endforeach
            </tbody></table>
            @if($report['dishes']->count() > 15)<button type="button" class="mo-row mo-more iv-noprint" style="width:100%;border:0;background:none;cursor:pointer" data-all>كل الأصناف ({{ $report['dishes']->count() }})</button>@endif
            @endif
        </section>

        <section class="iv-panel mo-panel"><h2>حسب التصنيف</h2>
            @forelse($report['categories'] as $row)<div class="mo-row"><span style="flex:1">{{ $row['name'] }}<span class="mo-share"><i style="width:{{ $row['amount'] > 0 ? max(1, round($row['amount'] / max(0.01, $report['categories']->max('amount')) * 100)) : 0 }}%"></i></span></span><b class="iv-num">{{ $money($row['amount']) }}</b></div>
            @empty<p class="mo-none">لا مبيعات.</p>@endforelse
        </section>

        <section class="iv-panel mo-panel"><h2>أيام الأسبوع <span class="iv-muted">متوسط اليوم</span></h2>
            @forelse($report['weekdays'] as $row)<div class="mo-row"><span style="flex:1">{{ $row['name'] }}<span class="mo-share"><i style="width:{{ max(1, round($row['average'] / max(0.01, $report['weekdays']->max('average')) * 100)) }}%"></i></span></span><b class="iv-num">{{ $money($row['average']) }}</b></div>
            @empty<p class="mo-none">لا مبيعات.</p>@endforelse
        </section>

        @php $peak = $report['hours']->sortByDesc('amount')->first(); $hour = fn (int $h): string => ($h % 12 ?: 12).($h < 12 ? ' ص' : ' م'); @endphp
        <section class="iv-panel mo-panel mo-wide"><h2>ساعات البيع</h2>
            <div class="mo-chart" data-chart>
                <p class="mo-tip" aria-live="polite" data-default="{{ $peak['amount'] > 0 ? 'أكثر ساعة بيع: '.$hour($peak['hour']).'، '.$money($peak['amount']) : 'لا مبيعات بعد' }}"></p>
                <div class="mo-cols" style="height:110px">@foreach($report['hours'] as $row)<button type="button" class="mo-col" data-tip="الساعة {{ $hour($row['hour']) }}: {{ $money($row['amount']) }}، {{ $row['invoices'] }} فاتورة" aria-label="الساعة {{ $hour($row['hour']) }}: {{ $money($row['amount']) }}"><i style="height:{{ $peak['amount'] > 0 ? round($row['amount'] / $peak['amount'] * 100, 1) : 0 }}%"></i></button>@endforeach</div>
                <div class="mo-axis" aria-hidden="true">@foreach($report['hours'] as $row)<span>{{ $row['hour'] % 3 === 0 ? $hour($row['hour']) : '' }}</span>@endforeach</div>
            </div>
        </section>

        <section class="iv-panel mo-panel"><h2>ما دخل الصندوق والحسابات</h2>
            @forelse($report['money'] as $row)<div class="mo-row"><span>{{ $row['name'] }}</span><b class="iv-num">{{ $money($row['amount']) }}</b></div>
            @empty<p class="mo-none">لم يدخل شيء.</p>@endforelse
            @if($report['money']->count() > 1)<div class="mo-row mo-sum"><span>المجموع</span><b class="iv-num">{{ $money($report['money']->sum('amount')) }}</b></div>@endif
            @if($report['returned'] > 0)<div class="mo-row"><span>أُعيد للزبائن<small>مطروح من المبالغ أعلاه</small></span><b class="iv-num">{{ $money($report['returned']) }}</b></div>@endif
            @if($sales['remaining'] > 0)<div class="mo-row"><span><a style="color:inherit" href="{{ route('reports.show', ['type' => 'outstanding'] + $here) }}">لم يُدفع بعد من فواتير الشهر</a></span><b class="iv-num iv-warn">{{ $money($sales['remaining']) }}</b></div>@endif
        </section>

        <section class="iv-panel mo-panel"><h2>المبيعات حسب البائع</h2>
            @forelse($report['sellers'] as $row)<div class="mo-row"><span>{{ $row['name'] }}<small>{{ $row['invoices'] }} فاتورة</small></span><b class="iv-num">{{ $money($row['amount']) }}</b></div>
            @empty<p class="mo-none">لا مبيعات.</p>@endforelse
            @foreach($report['drawers'] as $row)<div class="mo-row"><span>صندوق {{ $row['name'] }}<small>فرق {{ $row['count'] }} وردية</small></span><b class="{{ $row['amount'] < 0 ? 'iv-bad' : 'iv-warn' }}">{{ $row['amount'] < 0 ? 'ناقص' : 'زائد' }} <span class="iv-num">{{ $money(abs($row['amount'])) }}</span></b></div>@endforeach
        </section>

        <section class="iv-panel mo-panel mo-wide"><h2>خصومات وإلغاءات وهدر، ومن نفّذها</h2>
            @foreach($given as $list => $name)
                @continue($report['given'][$list]->isEmpty())
                <div class="mo-row"><span>{{ $name }}<small>{{ $report['given'][$list]->groupBy(fn ($row) => $row['by'] ?? 'غير مسجّل')->map(fn ($rows, $by) => $by.' '.$rows->count().' ('.$money($rows->sum('amount')).')')->implode('، ') }}</small></span><b class="iv-num">{{ $money($report['given'][$list]->sum('amount')) }}</b></div>
            @endforeach
            @if(collect($given)->keys()->every(fn ($list) => $report['given'][$list]->isEmpty()))<p class="mo-none">لا خصومات ولا إلغاءات ولا هدر.</p>@endif
        </section>
    </div>
</div>
<script>
document.querySelectorAll('[data-chart]').forEach((chart) => {
    const tip = chart.querySelector('.mo-tip'), rest = () => { tip.textContent = tip.dataset.default; };
    const show = (event) => { const column = event.target.closest('[data-tip]'); if (column) tip.textContent = column.dataset.tip; };
    rest();
    ['pointerover', 'focusin', 'click'].forEach((name) => chart.addEventListener(name, show));
    chart.addEventListener('pointerleave', rest);
    chart.addEventListener('focusout', rest);
});
document.querySelector('[data-all]')?.addEventListener('click', (event) => {
    document.querySelectorAll('[data-rest]').forEach((row) => { row.hidden = false; });
    event.currentTarget.hidden = true;
});
</script>
@endsection
