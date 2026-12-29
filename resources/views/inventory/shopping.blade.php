@extends('layouts.app')
@section('title', 'قائمة الشراء')
@section('page-title', 'قائمة الشراء')

@push('styles')
<style>
.sh-table input[type=checkbox]{width:22px;height:22px;accent-color:var(--iv-main)}
.sh-table input[type=number]{width:112px;min-height:44px}
.sh-table tr.is-off{opacity:.5}
.sh-table .sh-group th{background:transparent;color:var(--text);font-size:.92rem;padding-top:16px}
.sh-bar{position:sticky;bottom:0;z-index:5;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:12px 14px;border:1px solid var(--border);border-radius:14px;background:var(--surface);box-shadow:0 -4px 18px rgba(0,0,0,.08)}
@media (max-width:720px){
  .sh-table thead{display:none}
  .sh-table tr[data-buy]{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:4px 10px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--border)}
  .iv .sh-table tr[data-buy] td{padding:0;border:0}
  .iv .sh-table .iv-only-wide{display:none}
  .sh-table .sh-group,.sh-table .sh-group th{display:block}
  .sh-table input[type=number]{width:92px}
  .sh-bar .btn{flex:1 1 auto}
}
@media print{.sh-bar .btn,.sh-table td:first-child,.sh-table th:first-child,.sh-table tr.is-off{display:none}.sh-table input{border:0;padding:0}}
</style>
@endpush

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
    // Nothing was ever sold from these and nobody asked for an alert, so they are not ticked.
    $known = fn (array $row): bool => $row['daily'] > 0 || $row['minimum'] > 0;
    $groups = array_filter([
        'نفدت' => $rows->filter(fn ($row) => $known($row) && $row['available'] <= 0),
        'قاربت على النفاد' => $rows->filter(fn ($row) => $known($row) && $row['available'] > 0),
        'بلا رصيد، ولا يوجد استهلاك مسجل لها' => $rows->reject($known),
    ], fn ($group) => $group->isNotEmpty());
@endphp

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $location->id])
<div class="iv">
    <div class="iv-head">
        <div><h1>قائمة الشراء</h1><p>المواد التي نفدت، أو وصلت حد التنبيه، أو تكفي {{ \App\Services\Inventory\TishCurrentStockService::BUY_WITHIN_DAYS }} أيام فأقل. الكمية المقترحة تكفي أسبوعاً، ويمكنك تغييرها.</p></div>
        @if($locations->count() > 1)
            <select class="form-select iv-noprint" style="width:auto" aria-label="الفرع" onchange="location.href='{{ route('inventory.shopping') }}?location_id='+this.value">
                @foreach($locations as $option)<option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>@endforeach
            </select>
        @endif
    </div>

    @if($toMake->isNotEmpty())<div class="iv-panel" style="padding:14px">للتحضير داخل المطعم، وليس للشراء: <strong>{{ $toMake->map(fn ($row) => $row['name'].' (باقي '.$fmt($row['available']).' '.$row['unit'].')')->implode('، ') }}</strong> <a class="iv-noprint" href="{{ route('inventory.prepared', ['location_id' => $location->id]) }}">افتح التحضير</a></div>@endif

    <div class="iv-panel">
        @if($rows->isEmpty())
            <div class="iv-empty"><strong>لا يوجد شيء للشراء الآن</strong>لتصلك المواد هنا قبل أن تنفد، افتح أي مادة من صفحة المخزون واكتب «حد التنبيه».</div>
        @else
        <table class="iv-table sh-table" id="shTable">
            <thead><tr><th></th><th>المادة</th><th>الباقي</th><th>يكفي</th><th>الكمية للشراء</th><th>التكلفة التقريبية</th></tr></thead>
            <tbody>
            @foreach($groups as $title => $group)
                <tr class="sh-group"><th colspan="6">{{ $title }} ({{ $group->count() }})</th></tr>
                @foreach($group as $row)
                    <tr data-buy="{{ $row['product_id'] }}" data-name="{{ $row['name'] }}" data-unit="{{ $row['unit'] }}" data-cost="{{ $row['cost'] }}" data-pack="{{ $row['pack']['size'] ?? '' }}" data-pack-name="{{ $row['pack']['name'] ?? '' }}" @class(['is-off' => ! $known($row)])>
                        <td><input type="checkbox" @checked($known($row)) aria-label="شراء {{ $row['name'] }}"></td>
                        <td><span class="iv-item">
                            @if($row['image'])<img class="iv-pic iv-only-wide" src="{{ $row['image'] }}" alt="" loading="lazy">@endif
                            <span><strong>{{ $row['name'] }}</strong><small><span class="iv-only-phone">الباقي <span class="iv-num">{{ $fmt($row['available']) }}</span> {{ $row['unit'] }} · </span>{{ $row['cost'] > 0 ? '₪'.$fmt($row['cost']).' / '.$row['unit'] : 'بلا تكلفة مسجلة' }}</small></span></span></td>
                        <td class="iv-only-wide {{ $row['available'] <= 0 ? 'iv-bad' : 'iv-warn' }}"><strong class="iv-num">{{ $fmt($row['available']) }}</strong> {{ $row['unit'] }}</td>
                        <td class="iv-only-wide">{{ $row['days_left'] === null || $row['available'] <= 0 ? '—' : \App\Services\Inventory\TishCurrentStockService::daysLabel($row['days_left']) }}</td>
                        <td><input class="form-input" type="number" min="0" step="{{ $row['whole'] ? '1' : '0.001' }}" inputmode="decimal" value="{{ $row['buy_quantity'] > 0 ? $fmt($row['buy_quantity']) : '' }}" aria-label="كمية {{ $row['name'] }}"> <small class="iv-only-wide">{{ $row['unit'] }}</small><small class="iv-muted" style="display:block" data-in-packs></small></td>
                        <td class="iv-only-wide iv-num" data-line-cost>—</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
        @endif
    </div>

    @if($rows->isNotEmpty())
        <div class="sh-bar">
            <span><strong id="shCount"></strong> <span class="iv-muted" id="shTotal"></span></span>
            <div class="iv-row">
                <button type="button" class="btn btn-outline" id="shCopy">نسخ القائمة</button>
                <a class="btn btn-outline" id="shShare" target="_blank" rel="noopener noreferrer">إرسال واتساب</a>
                <button type="button" class="btn btn-ghost" onclick="window.print()">طباعة</button>
                @if(\App\Http\Controllers\Procurement\QuickReceiptController::allows(auth()->user()))
                    <button type="button" class="btn btn-gold" id="shReceive">وصلت البضاعة</button>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const table = document.getElementById('shTable');
    if (!table) return;
    const $ = (id) => document.getElementById(id);
    const rows = [...table.querySelectorAll('[data-buy]')];
    const box = (row) => row.querySelector('[type=checkbox]');
    const input = (row) => row.querySelector('[type=number]');
    const chosen = () => rows.filter((row) => box(row).checked);
    // The supplier is asked for whole packages, when the quantity is one.
    const packs = (row) => {
        const count = Math.round(Number(input(row).value) / Number(row.dataset.pack) * 1e6) / 1e6;
        return Number(row.dataset.pack) > 0 && count >= 1 && Number.isInteger(count) ? `${count} ${row.dataset.packName}` : '';
    };
    const text = () => ['طلبية ' + new Date().toLocaleDateString('ar-EG-u-nu-latn', {day: 'numeric', month: 'long'}) + ' — ' + @json($location->name),
        ...chosen().map((row) => `- ${row.dataset.name}${input(row).value ? ': ' + (packs(row) ? `${packs(row)} (${input(row).value} ${row.dataset.unit})` : input(row).value + ' ' + row.dataset.unit) : ''}`)].join('\n');

    function paint() {
        let total = 0, unpriced = 0;
        rows.forEach((row) => {
            const cost = Number(row.dataset.cost) * Number(input(row).value);
            row.classList.toggle('is-off', !box(row).checked);
            row.querySelector('[data-in-packs]').textContent = packs(row);
            row.querySelector('[data-line-cost]').textContent = cost > 0 ? '₪' + cost.toFixed(2) : '—';
            if (box(row).checked) { total += cost; if (!(cost > 0)) unpriced++; }
        });
        const count = chosen().length;
        $('shCount').textContent = count ? `${count} مادة` : 'لم تختر أي مادة';
        $('shTotal').textContent = !count ? '' : `حوالي ₪${total.toFixed(0)}${unpriced ? `، دون ${unpriced} بلا كمية أو سعر` : ''}`;
        $('shShare').href = 'https://wa.me/?text=' + encodeURIComponent(text());
        [$('shCopy'), $('shReceive')].forEach((button) => { if (button) button.disabled = !count; });
    }
    table.addEventListener('input', (event) => {
        const row = event.target.closest('[data-buy]');
        if (event.target.type === 'number' && Number(event.target.value) > 0) box(row).checked = true;
        paint();
    });
    $('shShare').addEventListener('click', (event) => { if (!chosen().length) event.preventDefault(); });
    $('shCopy').addEventListener('click', async () => {
        try { await navigator.clipboard.writeText(text()); window.showToast?.('نُسخت القائمة.'); }
        catch (error) { window.prompt('انسخ القائمة:', text()); }
    });
    $('shReceive')?.addEventListener('click', () => {
        const query = new URLSearchParams({location_id: @json($location->id)});
        chosen().forEach((row) => query.set(`need[${row.dataset.buy}]`, input(row).value || ''));
        location.href = @json(route('procurement.receive')) + '?' + query;
    });
    paint();
})();
</script>
@endpush
