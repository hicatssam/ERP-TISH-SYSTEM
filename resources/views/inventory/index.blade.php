@extends('layouts.app')
@section('title', 'المخزون')
@section('page-title', 'المخزون')

@push('styles')
<style>
.iv-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;padding-top:12px}
.iv-filters label{display:grid;gap:4px;font-size:.8rem;color:var(--text-muted)}
.iv-filters .iv-check{display:flex;gap:8px;align-items:center;min-height:44px;align-self:end}
.iv-tools{padding:12px}
.iv-results{display:grid;gap:12px;transition:opacity .12s}
.iv-results[aria-busy=true]{opacity:.5}
.iv-stock tbody tr{cursor:pointer}
.iv-stock tbody tr:hover{background:rgba(138,21,56,.035)}
.iv-open{all:unset;cursor:pointer;display:block;min-width:0}
.iv-open:focus-visible{outline:2px solid var(--iv-main);outline-offset:4px;border-radius:6px}
.iv-stock td:last-child{text-align:end;white-space:nowrap}
.iv-item .iv-rise{display:block;color:var(--iv-bad)}
.iv-foot{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
.iv-sheet{position:fixed;inset:0 auto 0 0;width:min(470px,100vw);height:100dvh;max-width:none;max-height:none;margin:0;padding:0;border:0;background:var(--surface);color:inherit;box-shadow:12px 0 44px rgba(0,0,0,.24)}
.iv-sheet::backdrop{background:rgba(20,8,12,.5)}
@media (max-width:720px){
  .iv-stock thead{display:none}
  .iv-stock tbody tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 10px;align-items:center;padding:11px 12px;border-bottom:1px solid var(--border)}
  .iv-stock tr:last-child{border-bottom:0}
  .iv .iv-stock td{padding:0;border:0}
  .iv .iv-stock .iv-only-wide{display:none}
  .iv-tools>.iv-row{flex-wrap:nowrap}
  .iv .iv-stats{display:block}
  .iv-stats a{display:none}
  .iv-stats div{display:flex;align-items:center;justify-content:space-between}
  .iv-stock .iv-left{text-align:end}
  .iv-stock .iv-bar{margin-inline-start:auto;width:76px}
  .iv-sheet{inset:auto 0 0;width:100vw;height:auto;max-height:92dvh;border-radius:18px 18px 0 0;box-shadow:0 -12px 44px rgba(0,0,0,.24)}
}
@media print{.iv-stock td:last-child,.iv-stock th:last-child,.iv-sheet{display:none}.iv-stock tr{break-inside:avoid}}
</style>
@endpush

@php
    $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ','), '0'), '.');
    $states = [
        'available' => ['متوفر', 'iv-good'], 'low' => ['قارب على النفاد', 'iv-warn'], 'out' => ['نفد', 'iv-bad'],
        'expired' => ['منتهي الصلاحية', 'iv-bad'], 'undated' => ['بلا تاريخ صلاحية', 'iv-warn'], 'mismatch' => ['الدفعات لا تطابق', 'iv-bad'],
    ];
    $chips = [
        'all' => ['الكل', $summary['total']], 'buy' => ['يحتاج شراء', $summary['buy']], 'out' => ['نفد', $summary['out']],
        'low' => ['قارب على النفاد', $summary['low']], 'available' => ['متوفر', $summary['available']],
        'dearer' => ['ارتفع سعرها', $summary['dearer']], 'unknown_cost' => ['بلا تكلفة', $summary['unknown_cost']], 'negative' => ['رصيد سالب', $summary['negative']],
        'expired' => ['منتهي الصلاحية', $summary['expired']], 'undated' => ['بلا تاريخ صلاحية', $summary['undated']],
        'mismatch' => ['الدفعات لا تطابق', $summary['mismatch']], 'missing' => ['لم يدخل بعد', $summary['missing']],
    ];
    $alwaysShown = ['all', 'buy', 'out', 'low', 'available'];
    $at = fn (string $value) => request()->fullUrlWithQuery(['stock' => $value, 'page' => null]);
    $canWriteOff = auth()->user()->can('adjust', \App\Models\Inventory::class);
    $extraFilters = $kind !== 'all' || $categoryId || $sort !== 'alerts' || $perPage !== 50 || request()->boolean('include_inactive');
@endphp

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $location?->id])
<div class="iv" id="iv">
    <div class="iv-head">
        <div>
            <h1>المخزون</h1>
            <p>{{ $showAllLocations ? 'كل الفروع' : $location?->name }}</p>
        </div>
        <div class="iv-row iv-noprint">
            @if(\App\Http\Controllers\Procurement\QuickReceiptController::allows(auth()->user()))
                <a class="btn btn-gold" href="{{ route('procurement.receive') }}">+ استلام بضاعة</a>
            @endif
            <details class="iv-more">
                <summary class="btn btn-outline">المزيد</summary>
                <div class="iv-menu">
                    <button type="button" data-iv-export>تنزيل القائمة (Excel)</button>
                    <button type="button" onclick="window.print()">طباعة القائمة</button>
                    @if(auth()->user()->isAdmin() && auth()->user()->can('products.view') && auth()->user()->can('products.update'))
                        <a href="{{ route('products.raw-images.index') }}">صور المواد الخام</a>
                    @endif
                </div>
            </details>
        </div>
    </div>

    <form class="iv-panel iv-tools iv-noprint" id="ivForm" method="GET" action="{{ route('inventory.index') }}">
        <input type="hidden" name="stock" value="{{ $state }}">
        <div class="iv-row">
            <input class="form-input iv-search" type="search" name="q" value="{{ $search }}" placeholder="ابحث باسم المادة أو الباركود" aria-label="ابحث عن مادة" autocomplete="off">
            <button type="button" class="btn btn-outline" id="ivFilterButton" aria-expanded="{{ $extraFilters ? 'true' : 'false' }}" aria-controls="ivFilters">تصفية</button>
        </div>
        <div class="iv-filters" id="ivFilters" @unless($extraFilters) hidden @endunless>
            @if($locations->count() > 1)
                <label>الفرع
                    <select name="location_id" class="form-select">
                        <option value="">كل الفروع</option>
                        @foreach($locations as $loc)<option value="{{ $loc->id }}" @selected($location?->id === $loc->id)>{{ $loc->name }}</option>@endforeach
                    </select>
                </label>
            @endif
            <label>النوع
                <select name="kind" class="form-select">
                    @foreach(['all' => 'كل الأنواع', 'raw' => 'مواد خام', 'semi' => 'نصف مصنعة', 'finished' => 'منتجات جاهزة', 'supply' => 'مستلزمات'] as $value => $label)
                        <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>الفئة
                <select name="category_id" class="form-select">
                    <option value="">كل الفئات</option>
                    @foreach($categories as $id => $name)@if($id)<option value="{{ $id }}" @selected($categoryId === (int) $id)>{{ $name }}</option>@endif @endforeach
                </select>
            </label>
            <label>الترتيب
                <select name="sort" class="form-select">
                    @foreach(['alerts' => 'الأهم أولاً', 'name' => 'الاسم', 'value_desc' => 'الأعلى قيمة', 'available_desc' => 'الأكثر كمية'] as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>في الصفحة
                <select name="per_page" class="form-select">@foreach([30, 50, 100] as $n)<option @selected($perPage === $n)>{{ $n }}</option>@endforeach</select>
            </label>
            <label class="iv-check"><input type="checkbox" name="include_inactive" value="1" @checked(request()->boolean('include_inactive'))> مع المواد المتوقفة</label>
        </div>
        <noscript><button class="btn btn-gold">بحث</button></noscript>
    </form>

    <div class="iv-results" id="ivResults" aria-live="polite" aria-busy="false">
        <div class="iv-stats">
            <a class="iv-stat" data-iv-go href="{{ $at('buy') }}"><span>يحتاج شراء</span><strong class="{{ $summary['buy'] ? 'iv-warn' : 'iv-good' }}">{{ $summary['buy'] }}</strong></a>
            <a class="iv-stat" data-iv-go href="{{ $at('out') }}"><span>نفد</span><strong class="{{ $summary['out'] ? 'iv-bad' : 'iv-good' }}">{{ $summary['out'] }}</strong></a>
            <a class="iv-stat" data-iv-go href="{{ $at('available') }}"><span>متوفر</span><strong>{{ $summary['available'] }}</strong></a>
            <div class="iv-stat"><span>قيمة المخزون{{ $summary['unknown_cost'] ? ' (ناقصة)' : '' }}</span><strong class="iv-num" style="text-align:right">₪{{ number_format($summary['value'], 0) }}</strong></div>
        </div>

        <div class="iv-chips iv-noprint" role="group" aria-label="حالة المادة">
            @foreach($chips as $value => [$label, $count])
                @continue(! $count && $state !== $value && ! in_array($value, $alwaysShown, true))
                <a class="iv-chip" data-iv-go href="{{ $at($value) }}" @if($state === $value) aria-current="true" @endif>{{ $label }} <b>{{ $count }}</b></a>
            @endforeach
        </div>

        <div class="iv-panel">
            @if($paginator->isEmpty())
                <div class="iv-empty">
                    <strong>{{ $summary['total'] ? 'لا توجد مواد في هذه القائمة' : ($search !== '' ? 'لا توجد مادة بهذا الاسم' : 'لا توجد مواد بعد') }}</strong>
                    @if($search === '' && ! $summary['total']) أضف المواد الخام من كتالوج المنتجات، ثم اكتب كمياتها من صفحة الجرد. @endif
                </div>
            @else
            <table class="iv-table iv-stock">
                <thead><tr>
                    <th>المادة</th>
                    @if($showAllLocations)<th>الفرع</th>@endif
                    <th>الباقي</th><th>يكفي</th><th>تكلفة الوحدة</th><th>القيمة</th><th>الحالة</th><th></th>
                </tr></thead>
                <tbody>
                @foreach($paginator as $row)
                    @php
                        [$label, $tone] = $states[$row['state']];
                        // Full at twice the alert level; without a level, at two weeks of use.
                        $full = $row['minimum'] > 0 ? $row['minimum'] * 2 : $row['daily'] * 14;
                        $itemUrl = route('inventory.item', ['product' => $row['product_id'], 'location_id' => $row['location_id']]);
                    @endphp
                    <tr data-iv-item="{{ $itemUrl }}">
                        <td>
                            <button type="button" class="iv-open"><span class="iv-item">
                                @if($row['image'])<img class="iv-pic" src="{{ $row['image'] }}" alt="" loading="lazy" decoding="async">@else<span class="iv-pic" aria-hidden="true">{{ mb_substr($row['name'], 0, 1) }}</span>@endif
                                <span><strong>{{ $row['name'] }}</strong><small>{{ $row['category'] }}{{ $row['active'] ? '' : ' · متوقفة' }}</small>
                                    @if($row['rise'])<small class="iv-rise">{{ \App\Services\Procurement\PurchasePriceService::describe($row['rise'], $row['unit']) }}</small>@endif</span>
                            </span></button>
                        </td>
                        @if($showAllLocations)<td class="iv-only-wide">{{ $row['location'] }}</td>@endif
                        <td class="iv-left {{ $tone }}">
                            <strong class="iv-num">{{ $fmt($row['available']) }}</strong> <small>{{ $row['unit'] }}</small>
                            @if($full > 0 && $row['available'] > 0)<span class="iv-bar" aria-hidden="true"><i style="width:{{ min(100, round($row['available'] / $full * 100)) }}%"></i></span>@endif
                            @if($row['on_hand'] < 0)<small style="display:block">في النظام <span class="iv-num">{{ $fmt($row['on_hand']) }}</span></small>@endif
                        </td>
                        <td class="iv-only-wide">
                            @if($row['days_left'] === null || $row['available'] <= 0)<span class="iv-muted">—</span>
                            @else<span class="{{ $row['days_left'] <= \App\Services\Inventory\TishCurrentStockService::BUY_WITHIN_DAYS ? 'iv-bad' : '' }}">{{ \App\Services\Inventory\TishCurrentStockService::daysLabel($row['days_left']) }}</span>@endif
                        </td>
                        <td class="iv-only-wide iv-muted">@if($row['cost'] > 0)<span class="iv-num">₪{{ $fmt($row['cost']) }}</span>@else<span class="iv-warn">بلا تكلفة</span>@endif</td>
                        <td class="iv-only-wide"><span class="iv-num">₪{{ number_format($row['value'], 2) }}</span></td>
                        <td class="iv-only-wide"><span class="iv-tag {{ $tone }}">{{ $label }}</span></td>
                        <td class="iv-only-wide">
                            @can('inventory.count')<button type="button" class="btn btn-outline btn-sm" data-iv-tab="count">جرد</button>@endcan
                            @if($canWriteOff && $row['on_hand'] > 0 && $row['kind'] !== 'finished')<button type="button" class="btn btn-ghost btn-sm" data-iv-tab="off">هدر</button>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </div>
        @if($paginator->hasPages())
            <div class="iv-foot iv-noprint" data-iv-pages>
                <span class="iv-muted">{{ $paginator->firstItem() }} – {{ $paginator->lastItem() }} من {{ $paginator->total() }}</span>
                {{ $paginator->links() }}
            </div>
        @endif
    </div>
    <dialog class="iv-sheet" id="ivSheet" aria-label="تفاصيل المادة"></dialog>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('ivForm');
    const sheet = document.getElementById('ivSheet');
    const results = () => document.getElementById('ivResults');
    const csrf = @json(csrf_token());
    let request, timer, itemUrl = '';

    // Search, filters, chips and pages replace the list only, so typing is never interrupted.
    async function load(url, push = true) {
        request?.abort();
        const mine = request = new AbortController();
        results().setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {signal: mine.signal, headers: {'X-Requested-With': 'XMLHttpRequest'}});
            const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('ivResults');
            if (!response.ok || !fresh) return location.assign(url);
            results().replaceWith(fresh);
            if (push) history.replaceState(null, '', url);
            form.elements.stock.value = new URL(url, location.href).searchParams.get('stock') || 'all';
        } catch (error) {
            if (error.name !== 'AbortError') { results().setAttribute('aria-busy', 'false'); window.showToast?.('لا يوجد اتصال. حاول مرة ثانية.', 'error'); }
        }
    }
    const address = () => {
        const query = new URLSearchParams([...new FormData(form)].filter(([, value]) => value !== ''));
        return form.action + '?' + query;
    };
    form.addEventListener('submit', (event) => { event.preventDefault(); clearTimeout(timer); load(address()); });
    form.addEventListener('input', (event) => { clearTimeout(timer); timer = setTimeout(() => load(address()), event.target.name === 'q' ? 250 : 0); });
    document.getElementById('ivFilterButton').addEventListener('click', (event) => {
        const box = document.getElementById('ivFilters');
        box.hidden = !box.hidden;
        event.currentTarget.setAttribute('aria-expanded', String(!box.hidden));
    });

    async function open(url, tab) {
        itemUrl = url;
        const response = await fetch(url, {headers: {'X-Requested-With': 'XMLHttpRequest'}}).catch(() => null);
        if (!response?.ok || response.redirected) return window.showToast?.('تعذر فتح المادة. حدّث الصفحة وحاول مرة ثانية.', 'error');
        if (itemUrl !== url) return;
        sheet.innerHTML = await response.text();
        if (!sheet.open) sheet.showModal();
        sheet.scrollTop = 0;
        if (tab) show(tab);
    }
    function show(tab) {
        sheet.querySelectorAll('[data-pane]').forEach((pane) => { pane.hidden = pane.dataset.pane !== tab; });
        sheet.querySelectorAll('[data-show]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.show === tab)));
        sheet.querySelector(`[data-pane="${tab}"] input:not([type=hidden]):not([type=radio])`)?.focus();
    }

    document.getElementById('iv').addEventListener('click', (event) => {
        const go = event.target.closest('[data-iv-go], [data-iv-pages] a');
        if (go) {
            event.preventDefault();
            load(go.href);
            if (go.closest('[data-iv-pages]')) form.scrollIntoView({block: 'start'});
            return;
        }
        const row = event.target.closest('[data-iv-item]');
        if (row) open(row.dataset.ivItem, event.target.closest('[data-iv-tab]')?.dataset.ivTab);
        if (event.target.closest('[data-iv-export]')) csv();
    });
    document.addEventListener('click', (event) => {
        document.querySelectorAll('.iv-more[open]').forEach((menu) => { if (!menu.contains(event.target) || event.target.closest('.iv-menu')) menu.open = false; });
    });

    sheet.addEventListener('click', (event) => {
        if (event.target === sheet || event.target.closest('[data-close]')) return sheet.close();
        const button = event.target.closest('[data-show]');
        if (button) show(button.getAttribute('aria-pressed') === 'true' ? '' : button.dataset.show);
    });
    ['tish:dated', 'tish:pack'].forEach((name) => document.addEventListener(name, async (event) => {
        await open(itemUrl);
        const done = sheet.querySelector('[data-done]');
        done.textContent = event.detail.message;
        done.hidden = false;
    }));
    // Cartons and what is loose beside them, in the unit the system keeps.
    const typed = (count) => count.elements.actual_quantity.value !== '' || !!count.elements.packs?.value;
    const actual = (count) => Math.round((Number(count.elements.packs?.value || 0) * Number(count.dataset.pack) + Number(count.elements.actual_quantity.value)) * 1000) / 1000;
    // The cost and the expiry date matter only when the count adds stock.
    sheet.addEventListener('input', (event) => {
        const count = event.target.closest('[data-count]');
        if (!count || !['actual_quantity', 'packs'].includes(event.target.name)) return;
        const difference = actual(count) - Number(count.dataset.quantity);
        const isTyped = typed(count);
        // The balance it will become comes first: the difference alone was taken for the total.
        const total = `${actual(count)} ${count.dataset.unit}`;
        count.querySelector('[data-difference]').textContent = !isTyped ? '' : `المجموع ${total} — ` + (Math.abs(difference) < 0.0005 ? 'مطابق للنظام'
            : `${difference > 0 ? 'زيادة' : 'نقص'} ${Math.round(Math.abs(difference) * 1000) / 1000} عن النظام`);
        count.querySelector('[type=submit]').textContent = isTyped ? `حفظ الجرد: ${total}` : 'حفظ الجرد';
        count.querySelectorAll('[data-when-more]').forEach((box) => { box.hidden = !(isTyped && difference > 0.0005) && !(box.dataset.whenMore === 'cost' && isTyped && !Number(count.dataset.cost)); });
    });
    sheet.addEventListener('submit', async (event) => {
        event.preventDefault();
        const target = event.target;
        const button = target.querySelector('[type=submit]');
        const error = target.querySelector('[data-error]');
        const values = Object.fromEntries(new FormData(target));
        if (target.matches('[data-count]') && !typed(target)) { error.textContent = 'اكتب العدد الموجود.'; return; }
        const body = target.matches('[data-count]') ? {
            location_id: Number(values.location_id),
            items: [{product_id: Number(values.product_id), actual_quantity: actual(target), seen_quantity: Number(target.dataset.quantity),
                seen_pending: Number(target.dataset.pending), unit_cost: values.unit_cost || null, expiry_date: values.expiry_date || null}],
        } : values;
        error.textContent = '';
        button.disabled = true;
        try {
            const response = await fetch(target.action, {method: 'POST', body: JSON.stringify(body),
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf}});
            const data = await response.json().catch(() => ({}));
            if (response.ok) {
                await Promise.all([open(itemUrl), load(location.href, false)]);
                const done = sheet.querySelector('[data-done]');
                done.textContent = data.message;
                done.hidden = false;
                return;
            }
            error.textContent = response.status === 409 ? 'تغيّر رصيد المادة الآن. أغلق النافذة وافتحها ثم تأكد من العدد.'
                : response.status === 419 ? 'انتهت الجلسة. حدّث الصفحة.'
                : Object.values(data.errors || {})[0]?.[0] || data.message || 'لم يتم الحفظ، ولم يتغير الرصيد.';
        } catch (failure) {
            error.textContent = 'لا يوجد اتصال. تأكد من الرصيد قبل إعادة المحاولة.';
        }
        button.disabled = false;
    });

    function csv() {
        // A leading = + @ would run as a formula in a spreadsheet.
        const cell = (text) => { text = text.replace(/\s+/g, ' ').trim(); if (/^[=+@]/.test(text) || (/^-/.test(text) && isNaN(text))) text = "'" + text; return '"' + text.replace(/"/g, '""') + '"'; };
        const lines = [...document.querySelectorAll('.iv-stock tr')].map((row) => [...row.cells].slice(0, -1).map((box) => cell(box.querySelector('strong')?.closest('.iv-item') ? box.querySelector('strong').textContent : box.innerText)).join(','));
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\uFEFF' + lines.join('\r\n')], {type: 'text/csv;charset=utf-8'}));
        link.download = 'stock-' + new Date().toISOString().slice(0, 10) + '.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    }
})();
</script>
@endpush
