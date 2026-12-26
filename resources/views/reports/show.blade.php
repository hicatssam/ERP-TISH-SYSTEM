@extends('layouts.app')

@section('title', $title)

@section('page-title', $title)

@section('content')
@if(in_array($type, ['inventory', 'low-stock', 'outstanding'], true))
    <div class="alert alert-info">هذا التقرير يعرض الرصيد الحالي وقت استخراج التقرير، ولا يعيد بناء رصيد تاريخي للفترة المختارة.</div>
@endif

@php
    $currencySymbol = app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'];
    $enumValue = static function ($value) {
        return $value instanceof \BackedEnum
            ? $value->value
            : $value;
    };

    $statusLabel = static function ($status): string {
        $status = (string) $status;

        return match ($status) {
            // Orders
            'draft'                  => 'مسودة',
            'pending'                => 'قيد الانتظار',
            'confirmed'              => 'مؤكد',
            'completed'              => 'مكتمل',
            'cancelled',
            'canceled'               => 'ملغي',

            // Cake orders
            'pending_factory_review' => 'قيد مراجعة المصنع',
            'accepted'               => 'مقبول',
            'scheduled'              => 'مجدول',
            'in_preparation'         => 'قيد التجهيز',
            'decorating',
            'in_decoration'          => 'قيد التزيين',
            'quality_check'          => 'فحص الجودة',
            'ready'                  => 'جاهز',
            'sent_to_branch',
            'dispatched_to_branch'   => 'خرج للتوصيل',
            'received_by_branch',
            'received_at_branch'     => 'استلمه الفرع',
            'ready_for_customer',
            'ready_for_pickup'       => 'جاهز للتسليم',
            'delivered'              => 'تم التسليم',
            'rejected'               => 'مرفوض',

            // Invoices / payments
            'active'                 => 'نشطة',
            'void',
            'voided'                 => 'ملغاة',
            'pending_verification'   => 'بانتظار التحقق',
            'pending_payment_verification' => 'بانتظار التحقق من الدفع',
            'paid'                   => 'مدفوع',
            'partial',
            'partially_paid'         => 'مدفوع جزئياً',
            'unpaid'                 => 'غير مدفوع',
            'refunded'               => 'مستردة',
            'corrected'              => 'مصححة',
            'failed'                 => 'فشلت',

            // Cash session / generic
            'open'                   => 'مفتوح',
            'closed'                 => 'مغلق',
            'approved'               => 'معتمد',
            'submitted'              => 'مرسل',
            'in_progress'            => 'قيد التنفيذ',
            'ready_for_dispatch'     => 'جاهز للإرسال',
            'out_for_delivery'       => 'خرج للتوصيل',
            'received_at_branch'     => 'استلمه الفرع',
            'fulfilled'              => 'مكتمل',

            default                  => $status !== '' ? $status : '—',
        };
    };

    $statusBadgeClass = static function ($status): string {
        $status = (string) $status;

        return match ($status) {
            'completed',
            'delivered',
            'active',
            'paid',
            'approved',
            'fulfilled'
                => 'badge-active',

            'cancelled',
            'canceled',
            'rejected',
            'void',
            'voided',
            'failed'
                => 'badge-inactive',

            default
                => 'badge-pending',
        };
    };
@endphp


{{-- ── Page Header ── --}}

<div class="page-header">

    <div class="page-header-text">

        <h1 class="page-heading">{{ $title }}</h1>

        <p class="page-subheading">

            الفترة: {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}

            @if($type === 'cake-production')
                · حسب تاريخ التسليم / الاحتياج
            @endif

        </p>

    </div>
@include('reports.partials.report-actions')

{{-- ── Row-count warning banner (shown via JS) ── --}}

<div id="export-count-banner" style="display:none;margin-bottom:.75rem">

    <div id="export-count-inner" style="

        display:flex;align-items:center;gap:.6rem;

        padding:.6rem 1rem;border-radius:8px;font-size:.85rem;font-weight:500;

        background:rgba(234,179,8,.12);border:1px solid rgba(234,179,8,.4);color:#92400e;

    ">

        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:1rem;height:1rem;flex-shrink:0"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>

        <span id="export-count-text"></span>

    </div>

</div>

{{-- ── Filters ── --}}

<div class="filter-row">

    <form id="report-filter-form" method="GET" action="{{ route('reports.show', $type) }}">

        <div class="filter-grid">

            <div class="filter-group" style="min-width:150px">

                <label class="filter-label">من تاريخ</label>

                <input type="date" name="date_from" id="filter-date-from" class="form-input" value="{{ $dateFrom }}">

            </div>

            <div class="filter-group" style="min-width:150px">

                <label class="filter-label">إلى تاريخ</label>

                <input type="date" name="date_to" id="filter-date-to" class="form-input" value="{{ $dateTo }}">

            </div>

            @if($type === 'cake-production')
            <div class="filter-group" style="min-width:185px">
                <label class="filter-label" for="filter-cake-mode">نوع التقرير</label>
                <select name="mode" id="filter-cake-mode" class="form-input">
                    <option value="plan" @selected($cakeMode === 'plan')>خطة العمل المفتوحة</option>
                    <option value="all" @selected($cakeMode === 'all')>جميع الطلبات (السجل)</option>
                </select>
            </div>
            @endif

            @if($locations->count() > 0)

            <div class="filter-group">

                <label class="filter-label">الفرع / الموقع</label>

                <select name="location_id" id="filter-location-id" class="form-input">

                    <option value="">الكل</option>

                    @foreach($locations as $loc)

                    <option value="{{ $loc->id }}" {{ $locationId == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>

                    @endforeach

                </select>

            </div>

            @endif

            <div class="filter-group" style="justify-content:flex-end;min-width:auto">

                <label class="filter-label">&nbsp;</label>

                <button type="submit" class="btn btn-gold">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>

                    تطبيق

                </button>

            </div>

        </div>

    </form>

</div>

@push('scripts')

<script>

(function () {

    const reportType  = @json($type);

    const countBase   = @json(route('reports.count', ['type' => $type]));

    const xlsxBase    = @json(route('reports.export.xlsx', ['type' => $type]));

    const pdfBase     = @json(route('reports.export.pdf',  ['type' => $type]));
    const printBase   = @json(route('reports.print', ['type' => $type]));

    const banner      = document.getElementById('export-count-banner');

    const bannerText  = document.getElementById('export-count-text');

    const btnXlsx     = document.getElementById('btn-export-xlsx');

    const btnPdf      = document.getElementById('btn-export-pdf');
    const btnPrint    = document.getElementById('btn-print-report');

    const elFrom      = document.getElementById('filter-date-from');

    const elTo        = document.getElementById('filter-date-to');

    const elLocation  = document.getElementById('filter-location-id');
    const elMode = document.getElementById('filter-cake-mode');

    let debounce;

    function buildParams() {

        const p = new URLSearchParams();

        if (elFrom?.value)     p.set('date_from',   elFrom.value);

        if (elTo?.value)       p.set('date_to',     elTo.value);

        if (elLocation?.value) p.set('location_id', elLocation.value);
        if (reportType === 'cake-production' && elMode?.value) p.set('mode', elMode.value);

        return p;

    }

    function updateExportLinks(params) {

        const qs = params.toString();

        if (btnXlsx) btnXlsx.href = xlsxBase + (qs ? '?' + qs : '');

        if (btnPdf)  btnPdf.href  = pdfBase  + (qs ? '?' + qs : '');
        if (btnPrint) btnPrint.href = printBase + (qs ? '?' + qs : '');

    }

    function fetchCount() {

        const params = buildParams();

        updateExportLinks(params);

        fetch(countBase + '?' + params.toString(), {

            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }

        })

        .then(r => r.ok ? r.json() : null)

        .then(data => {

            if (!data) { banner.style.display = 'none'; return; }

            const count    = data.count;

            const xlsxCap  = data.xlsx_cap;

            const pdfCap   = data.pdf_cap;

            const fmtCount = count.toLocaleString('ar');

            if (data.exceeds_xlsx_cap) {

                bannerText.textContent =

                    '⚠ عدد الصفوف تقريباً ' + fmtCount +

                    ' — سيتم اقتصاص ملف Excel على ' + xlsxCap.toLocaleString('ar') + ' صف' +

                    ' وملف PDF على ' + pdfCap.toLocaleString('ar') + ' صف.';

                banner.style.display = 'block';

            } else if (data.exceeds_pdf_cap) {

                bannerText.textContent =

                    '⚠ عدد الصفوف تقريباً ' + fmtCount +

                    ' — سيتم اقتصاص ملف PDF على ' + pdfCap.toLocaleString('ar') + ' صف. ملف Excel يدعم كامل البيانات.';

                banner.style.display = 'block';

            } else {

                banner.style.display = 'none';

            }

        })

        .catch(() => { banner.style.display = 'none'; });

    }

    function onFilterChange() {

        clearTimeout(debounce);

        debounce = setTimeout(fetchCount, 400);

    }

    [elFrom, elTo, elLocation, elMode].forEach(el => {

        if (el) el.addEventListener('change', onFilterChange);

    });

    // Run immediately on page load with current filter values.

    fetchCount();

})();

</script>

@endpush

@if($type === 'cake-production')
<style>
.cake-v2-controls { display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:14px;margin:0 0 14px;background:#fbfcfe;border:1px solid #e0e5ec;border-radius:10px;direction:rtl; }
.cake-v2-control-label { font-weight:700;font-size:.85rem;color:#23364b; }
.cake-v2-controls input[type=search] { flex:1;min-width:180px;max-width:420px; }
.cake-v2-review-toggle { display:inline-flex;align-items:center;gap:7px;font-size:.85rem;font-weight:600;white-space:nowrap;cursor:pointer; }
.cake-v2-review-toggle input { accent-color:#b48b33; }
.cake-v2-control-buttons { display:flex;gap:6px;flex-wrap:wrap; }
.cake-v2-control-buttons .btn { white-space:nowrap; }
#cake-v2-search-status { font-size:.82rem;font-weight:700;color:#19324c; }
.cake-v2-filter-note { flex-basis:100%;color:#5a6779;font-size:.76rem;line-height:1.65; }
@media print { .cake-v2-controls { display:none!important; } }
</style>
@push('scripts')
<script>
(function () {
    function initCakeV2Controls() {
        const search = document.getElementById('cake-v2-search');
        const review = document.getElementById('cake-v2-review');
        const status = document.getElementById('cake-v2-search-status');
        const groups = Array.from(document.querySelectorAll('[data-cake-section]'));
        if (!search || !review || !status || groups.length === 0) return;

        const normalize = (value) => String(value || '')
            .normalize('NFKC')
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .toLocaleLowerCase('ar');

        function applyFilters() {
            const term = normalize(search.value.trim());
            let matches = 0;
            let visiblePieces = 0;
            groups.forEach(group => {
                let groupMatches = 0;
                group.querySelectorAll('[data-cake-spec-row]').forEach(row => {
                    const text = normalize(row.dataset.cakeSearch);
                    const show = (!term || text.includes(term))
                        && (!review.checked || row.dataset.cakeReview === '1');
                    row.style.display = show ? '' : 'none';
                    if (show) {
                        matches++;
                        groupMatches++;
                        visiblePieces += Number(row.dataset.cakeTotal || 0);
                    }
                });
                group.style.display = groupMatches > 0 ? '' : 'none';
                if (groupMatches && (term || review.checked)) {
                    const details = group.querySelector('details');
                    if (details) details.open = true;
                }
            });
            status.textContent = matches + ' تشكيلة · ' + visiblePieces + ' قطعة ضمن النتائج الظاهرة';
        }

        search.addEventListener('input', applyFilters);
        review.addEventListener('change', applyFilters);
        document.getElementById('cake-v2-expand')?.addEventListener('click', () => {
            groups.forEach(group => { const details = group.querySelector('details'); if (details) details.open = true; });
        });
        document.getElementById('cake-v2-collapse')?.addEventListener('click', () => {
            groups.forEach(group => { const details = group.querySelector('details'); if (details) details.open = false; });
        });
        document.getElementById('cake-v2-reset')?.addEventListener('click', () => {
            search.value = '';
            review.checked = false;
            applyFilters();
        });
        applyFilters();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCakeV2Controls);
    } else {
        initCakeV2Controls();
    }
})();
</script>
@endpush
@endif

@if($type === 'cake-production')
<div style="padding:14px 17px;background:#f7f8fa;border:1px solid #e6e8ed;border-right:4px solid #bd9134;border-radius:11px;color:#273b52;margin-bottom:17px;line-height:1.85">
    <strong>{{ $cakeMode === 'plan' ? 'خطة العمل المفتوحة' : 'سجل الطلبات الكامل' }}</strong>
    <div style="font-size:.85rem;margin-top:3px">
        @if($cakeMode === 'plan')
            يعرض الطلبات المفتوحة وقيد التحضير بحسب أقرب تاريخ حاجة، ولا يشمل الجاهزة أو المكتملة أو المستلمة.
            <strong>هذه كميات الطلبات المفتوحة وليست رصيد الإنتاج المتبقي بعد خصم ما تم تصنيعه.</strong>
        @else
            يعرض الطلبات السارية خلال الفترة، بما فيها الطلبات التي تم تجهيزها أو استلامها، للمراجعة التاريخية.
        @endif
        المحجوز للعملاء جزء من طلبات الفروع وليس كمية إضافية؛ الإجمالي = المعرض + المحجوز + الطلبات الخاصة.
        الطلبات الخاصة متعددة الطوابق تُحسب طلبًا واحدًا، ولا تُحوّل تلقائيًا إلى عدة قطع.
        <strong>المواصفات غير المحددة تُعرض للمراجعة ولا يجري تخمينها.</strong>
    </div>
</div>
@endif

{{-- ── Summary KPIs ── --}}

@if(!empty($summary))

<div class="stats-grid" style="grid-template-columns:repeat({{ min(count($summary), 4) }},1fr);margin-bottom:1rem">

    @foreach($summary as $label => $value)

    <div class="stat-card stat-gold">

        <div class="stat-info" style="width:100%">

            <div class="stat-value" style="font-size:1.2rem">{{ $value }}</div>

            <div class="stat-label">{{ $label }}</div>

        </div>

    </div>

    @endforeach

</div>

@endif

{{-- ── Data Table ── --}}

<div class="card">

    <div class="card-header">

        <span class="card-title">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>

            {{ $type === 'cake-production' ? ($cakeMode === 'plan' ? 'خطة الكيك حسب موعد الحاجة والمواصفات' : 'تجميع طلبات الكيك حسب المواصفات') : 'بيانات التقرير' }}

        </span>

        @if(method_exists($data, 'total'))

        <span style="font-size:.78rem;color:var(--text-muted)">{{ number_format($data->total()) }} سجل</span>

        @endif

    </div>

    @if(($data instanceof \Illuminate\Pagination\LengthAwarePaginator && $data->isEmpty()) || ($data instanceof \Illuminate\Support\Collection && $data->isEmpty()))

    <div class="card-body">

        <div class="empty-state">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>

            <h3>لا توجد بيانات</h3>

            <p>لم يتم العثور على بيانات للفترة والمعايير المحددة</p>

        </div>

    </div>

    @else

    @if($type === 'cake-production')
        <div class="cake-v2-controls" role="search" aria-label="البحث ضمن تشكيلات إنتاج الكيك">
            <label for="cake-v2-search" class="cake-v2-control-label">ابحث في التشكيلات</label>
            <input id="cake-v2-search" type="search" class="form-input"
                   placeholder="ابحث بالنكهة، النوع، الشكل أو الحجم..." autocomplete="off">
            <label for="cake-v2-review" class="cake-v2-review-toggle">
                <input id="cake-v2-review" type="checkbox">
                المواصفات الناقصة فقط
            </label>
            <div class="cake-v2-control-buttons">
                <button type="button" id="cake-v2-expand" class="btn btn-sm btn-outline">فتح الكل</button>
                <button type="button" id="cake-v2-collapse" class="btn btn-sm btn-outline">طيّ الكل</button>
                <button type="button" id="cake-v2-reset" class="btn btn-sm btn-outline">مسح البحث</button>
            </div>
            <span id="cake-v2-search-status" role="status" aria-live="polite"></span>
            <small class="cake-v2-filter-note">البحث ضمن تشكيلات الصفحة الحالية فقط (حتى 100 تشكيلة). الإجماليات لا تتغير بالتصفية السريعة؛ استخدم فلاتر الأعلى لتحديث بيانات التقرير والتصدير.</small>
        </div>
        @include('reports.partials.cake-production-groups', ['cakeRows' => $data, 'cakeMode' => $cakeMode, 'cakePrint' => false])
    @else
    @if($type === 'invoices')
    <style>
        .tish-invoice-report {width:100%;overflow-x:auto}
        .tish-invoice-report table {width:100%;min-width:1100px}
        .tish-invoice-report th {white-space:nowrap}
        .tish-invoice-report td {vertical-align:middle;line-height:1.8}
        .tish-invoice-report td:nth-child(7),
        .tish-invoice-report td:nth-child(8),
        .tish-invoice-report td:nth-child(9) {
            white-space:pre-line;
            min-width:130px;
            overflow-wrap:anywhere;
        }
    </style>
    <div style="padding:10px 16px;font-size:.8rem;color:var(--text-muted)">
        تفاصيل الدفعات حتى وقت استخراج التقرير.
        الحساب غير محدد: لم يسجل حساب الاستلام أو تعذر التحقق منه.
    </div>

    <style>
        /* TISH-INVOICE-REPORT-POLISH-V29127231 */
        .tish-invoice-report table {
            min-width: 1180px;
        }

        .tish-invoice-report th,
        .tish-invoice-report td {
            text-align: center;
            vertical-align: middle;
        }

        .tish-invoice-report td:nth-child(7),
        .tish-invoice-report td:nth-child(8),
        .tish-invoice-report td:nth-child(9) {
            font-size: .93rem;
            line-height: 1.9;
            padding-top: 14px;
            padding-bottom: 14px;
        }

        .tish-invoice-report td:nth-child(7) {
            min-width: 130px;
            font-weight: 600;
        }

        .tish-invoice-report td:nth-child(8) {
            min-width: 170px;
            color: #5c4c4c;
        }

        .tish-invoice-report td:nth-child(9) {
            min-width: 220px;
            color: #4a3e3e;
        }

        .tish-invoice-report td:nth-child(2),
        .tish-invoice-report td:nth-child(3) {
            font-weight: 600;
        }

        .tish-invoice-report tr:hover td {
            background: rgba(165, 24, 64, 0.03);
        }
    </style>
    @endif
    <div class="table-wrap {{ $type === 'invoices' ? 'tish-invoice-report' : '' }}" style="border:none;border-radius:0">

        <table class="data-table">

            @if(!empty($columns))

            <thead>

                <tr>

                    @foreach($columns as $col)

                    <th>{{ $col }}</th>

                    @endforeach

                </tr>

            </thead>

            @endif

            <tbody>

            @foreach($data as $row)

            <tr>

                @foreach($rowFormatter($row) as $value)
                    {{-- The minus sign stays before the number --}}
                    <td @if(str_starts_with((string) $value, '-')) dir="ltr" style="text-align:right" @endif>{{ $value }}</td>
                @endforeach

            </tr>

            @endforeach

            </tbody>

        </table>

    </div>





    @endif

    <div>

    {{ $data->withQueryString()->links() }}

    </div>

    @endif

</div>




@endsection
