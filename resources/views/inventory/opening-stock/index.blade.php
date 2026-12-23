@extends('layouts.app')

@section('title', 'لوحة وسجل المخزون الافتتاحي')

@section('content')
<style>
    .os-page {
        width: 100%;
        max-width: 100%;
        margin: 0;
        padding: 14px 20px 28px;
        direction: rtl;
        box-sizing: border-box;
        font-family: inherit;
        color: #111827;
    }

    .os-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 1px solid #e5e7eb;
    }
    .os-header h4 {
        margin: 0 0 4px 0;
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.01em;
    }
    .os-subtitle {
        font-size: 13.5px;
        color: #475569;
    }
    .os-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .os-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 16px;
        border-radius: 9px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        transition: all 0.15s ease;
        white-space: nowrap;
        box-sizing: border-box;
    }
    .os-btn:hover { transform: translateY(-1px); opacity: 0.94; }
    .os-btn-primary {
        background: #b91c3b;
        color: #fff;
        box-shadow: 0 2px 6px rgba(185, 28, 59, 0.2);
    }
    .os-btn-outline {
        background: #fff;
        color: #1e293b;
        border-color: #cbd5e1;
    }
    .os-btn-outline:hover { background: #f8fafc; }
    .os-btn-dark {
        background: #0f172a;
        color: #fff;
    }

    .os-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 18px;
        width: 100%;
    }
    @media (max-width: 1100px) {
        .os-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .os-stats-grid { grid-template-columns: 1fr; }
    }
    .os-stat-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 92px;
        box-sizing: border-box;
    }
    .os-stat-label {
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 10px;
    }
    .os-stat-value {
        font-size: 26px;
        font-weight: 800;
        color: #0f172a;
        direction: ltr;
        text-align: right;
        font-variant-numeric: tabular-nums;
        line-height: 1.15;
    }
    .os-stat-value.is-danger { color: #dc2626; }
    .os-stat-value.is-success { color: #059669; }

    .os-filter-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        margin-bottom: 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        width: 100%;
        box-sizing: border-box;
    }
    .os-filter-grid {
        display: grid;
        grid-template-columns: 1.1fr 1.8fr 0.9fr 0.9fr auto;
        gap: 12px;
        align-items: end;
    }
    @media (max-width: 1100px) {
        .os-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .os-filter-grid { grid-template-columns: 1fr; }
    }
    .os-field label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 6px;
    }
    .os-input {
        width: 100%;
        height: 38px;
        padding: 6px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        background: #fff;
        color: #0f172a;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .os-input:focus {
        outline: none;
        border-color: #b91c3b;
        box-shadow: 0 0 0 3px rgba(185, 28, 59, 0.12);
    }
    .os-filter-btns {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .os-table-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        width: 100%;
    }
    .os-table-wrap {
        width: 100%;
        overflow-x: auto;
    }
    .os-table {
        width: 100%;
        min-width: 1050px;
        border-collapse: collapse;
        font-size: 13.5px;
        text-align: right;
    }
    .os-table thead th {
        background: #f8fafc;
        color: #1e293b;
        font-weight: 800;
        font-size: 13px;
        padding: 13px 12px;
        border-bottom: 1.5px solid #e2e8f0;
        white-space: nowrap;
    }
    .os-table tbody td {
        padding: 12px 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
        line-height: 1.45;
    }
    .os-table tbody tr:hover { background: #f8fafc; }
    .os-table tbody tr.is-expired { background: #fef2f2; }
    .os-table tbody tr.is-expired:hover { background: #fee2e2; }
    .os-nowrap { white-space: nowrap; }
    .os-num {
        white-space: nowrap;
        direction: ltr;
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-weight: 600;
        color: #0f172a;
    }
    .os-num-muted {
        color: #64748b;
        font-weight: 500;
    }
    .os-product-cell {
        min-width: 170px;
    }
    .os-product-name {
        font-weight: 700;
        font-size: 14px;
        color: #0f172a;
        margin-bottom: 2px;
    }
    .os-meta {
        font-size: 12px;
        color: #64748b;
        line-height: 1.35;
    }
    .os-note-col {
        min-width: 240px;
        max-width: 340px;
        font-size: 13px;
        color: #334155;
    }
    .os-ref-key {
        display: inline-block;
        margin-top: 3px;
        font-size: 11px;
        color: #64748b;
        background: #f1f5f9;
        padding: 1px 6px;
        border-radius: 5px;
        direction: ltr;
        word-break: break-all;
    }
    .os-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .os-badge-danger { background: #fee2e2; color: #991b1b; }
    .os-badge-neutral { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .os-alert-success {
        padding: 12px 16px;
        background: #ecfdf5;
        border: 1px solid #10b981;
        color: #065f46;
        border-radius: 10px;
        margin-bottom: 16px;
        font-size: 13.5px;
        font-weight: 600;
    }
    .os-empty {
        text-align: center;
        padding: 40px 16px;
        color: #64748b;
        font-size: 14px;
    }
    .os-pagination {
        padding: 12px 16px;
        border-top: 1px solid #e2e8f0;
        background: #fff;
    }
</style>

<div class="os-page">
    <div class="os-header">
        <div>
            <h4>المخزون الافتتاحي</h4>
            <div class="os-subtitle">إدارة الأرصدة الافتتاحية والدفعات</div>
        </div>
        <div class="os-actions">
            <a href="{{ route('inventory.opening-stock.create') }}" class="os-btn os-btn-primary">+ تسجيل رصيد افتتاحي</a>
            @if (\Illuminate\Support\Facades\Route::has('stock-requests.index'))
                <a href="{{ route('stock-requests.index') }}" class="os-btn os-btn-outline">طلبات المخزون</a>
            @endif
        </div>
<div class="tish-v11-tools">

    <a class="btn btn-outline"
       href="{{ route('inventory.index') }}">
       المخزون الحالي
    </a>

    <button type="button"
            class="btn btn-outline"
            data-tish-export>
        CSV
    </button>

    <button type="button"
            class="btn btn-outline"
            data-tish-print>
        طباعة
    </button>

</div>
    </div>

    @if (session('success'))
        <div class="os-alert-success">{{ session('success') }}</div>
    @endif

    <div class="os-stats-grid">
        <div class="os-stat-card">
            <div class="os-stat-label">الحركات المسجلة</div>
            <div class="os-stat-value">{{ number_format((int) ($stats->movements_count ?? 0)) }}</div>
        </div>
        
        <div class="os-stat-card">
            <div class="os-stat-label">إجمالي قيمة الإدخالات (₪)</div>
            <div class="os-stat-value">{{ number_format((float) ($stats->total_cost ?? 0), 2) }} ₪</div>
        </div>
        <div class="os-stat-card">
            <div class="os-stat-label">دفعات افتتاحية منتهية برصيد</div>
            <div class="os-stat-value {{ ($expiredBatchesCount ?? 0) > 0 ? 'is-danger' : 'is-success' }}">
                {{ (int) ($expiredBatchesCount ?? 0) }}
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('inventory.opening-stock.index') }}" class="os-filter-card">
        <div class="os-filter-grid">
            <div class="os-field">
                <label>الفرع / الموقع</label>
                <select name="location_id" class="os-input">
                    <option value="">كل الفروع</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((int) ($filters['location_id'] ?? 0) === (int) $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="os-field">
                <label>بحث (منتج / SKU / رقم دفعة / مرجع)</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="os-input" placeholder="مثال: كولا أو OPEN-">
            </div>
            <div class="os-field">
                <label>من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="os-input">
            </div>
            <div class="os-field">
                <label>إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="os-input">
            </div>
            <div class="os-filter-btns">
                <button type="submit" class="os-btn os-btn-dark">تصفية</button>
                <a href="{{ route('inventory.opening-stock.index') }}" class="os-btn os-btn-outline">إعادة</a>
            </div>
        </div>
    </form>

    <div class="os-table-card">
        

<div class="os-table-wrap">
            <table class="tish-opening-v11-table os-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>التاريخ</th>
                        <th>الفرع</th>
                        <th>المنتج</th>
                        <th>الدفعة</th>
                        <th>الصلاحية</th>
                        <th>الكمية</th>
                        <th>الرصيد (قبل → بعد)</th>
                        <th>تكلفة الوحدة</th>
                        <th>الإجمالي</th>
                        <th>ملاحظة / مرجع</th>
       <th class="os-detail-column">التفاصيل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $row)
                        @php
                            $isExpired = !empty($row->expiry_date) && \Illuminate\Support\Carbon::parse($row->expiry_date)->lt(today()) && (float) $row->available_quantity > 0;
                            $unitLabels = [
                                'piece' => 'حبة',
                                'kg' => 'كغم',
                                'g' => 'غرام',
                                'gram' => 'غرام',
                                'liter' => 'لتر',
                                'ml' => 'مل',
                                'box' => 'علبة',
                                'pack' => 'رزمة',
                                'carton' => 'كرتونة',
                                'cup' => 'كوب',
                                'dish' => 'طبق',
                            ];
                            $unitLabel = $unitLabels[$row->product_unit] ?? $row->product_unit;
                        @endphp
                        <tr class="{{ $isExpired ? 'is-expired' : '' }}">
                            <td class="os-num os-num-muted">{{ $row->id }}</td>
                            <td class="os-nowrap" style="font-size:12.5px;color:#334155;">{{ $row->created_at }}</td>
                            <td class="os-nowrap">{{ $row->location_name }}</td>
                            <td class="os-product-cell">
                                <div class="os-product-name">{{ $row->product_name_ar ?: $row->product_name }}</div>
                                <div class="os-meta">{{ $row->product_sku }} · {{ $row->product_unit }}</div>
                            </td>
                            <td class="os-nowrap" style="font-size:12.5px;">{{ $row->batch_number ?: ($row->inventory_batch_id ? '#' . $row->inventory_batch_id : '—') }}</td>
                            <td class="os-nowrap">
                                @if ($row->expiry_date)
                                    <span class="os-badge {{ $isExpired ? 'os-badge-danger' : 'os-badge-neutral' }}">{{ $row->expiry_date }}</span>
                                @else
                                    <span class="os-meta">—</span>
                                @endif
                            </td>
                            <td class="os-num">
        {{ rtrim(rtrim(number_format((float) $row->quantity, 3, '.', ''), '0'), '.') }}
        <small class="os-unit-label">{{ $unitLabel }}</small>
    </td>
                            <td class="os-num">
                                <span class="os-num-muted">{{ number_format((float) $row->balance_before, 3) }}</span>
                                →
                                <strong>{{ number_format((float) $row->balance_after, 3) }}</strong>
                            </td>
                            <td class="os-num">{{ number_format((float) ($row->base_unit_cost ?? $row->unit_cost ?? 0), 4) }}</td>
                            <td class="os-num" style="color:#0f172a;font-weight:800;">{{ number_format((float) ($row->base_total_cost ?? $row->total_cost ?? 0), 2) }}</td>
                            <td class="os-note-col">
                                <div>{{ $row->note ?: '—' }}</div>
                                <span class="os-ref-key">{{ $row->idempotency_key }}</span>
                            </td>
    <td class="os-detail-column">
        <details class="os-details">
            <summary>عرض التفاصيل</summary>

            <div class="os-details-content">

                <div class="os-details-title">
                    {{ $row->product_name_ar ?: $row->product_name }}
                </div>

                <dl>
                    <dt>رقم الحركة</dt>
                    <dd>#{{ $row->id }}</dd>

                    <dt>التاريخ</dt>
                    <dd>{{ $row->created_at }}</dd>

                    <dt>الموقع</dt>
                    <dd>{{ $row->location_name }}</dd>

                    <dt>رقم الدفعة</dt>
                    <dd>{{ $row->batch_number ?: ($row->inventory_batch_id ? '#' . $row->inventory_batch_id : '—') }}</dd>

                    <dt>تاريخ الإنتاج</dt>
                    <dd>{{ $row->manufacturing_date ?: '—' }}</dd>

                    <dt>تاريخ الصلاحية</dt>
                    <dd>{{ $row->expiry_date ?: '—' }}</dd>

                    <dt>الرصيد السابق</dt>
                    <dd>{{ number_format((float) $row->balance_before, 3) }} {{ $unitLabel }}</dd>

                    <dt>الرصيد بعد الحركة</dt>
                    <dd>{{ number_format((float) $row->balance_after, 3) }} {{ $unitLabel }}</dd>
                </dl>

                <div class="os-detail-note">
                    <strong>الملاحظات</strong>
                    <div>{{ $row->note ?: '—' }}</div>
                </div>

                <div class="os-detail-note">
                    <strong>مرجع الحركة</strong>
                    <div class="os-ref-key">
                        {{ $row->idempotency_key ?: '—' }}
                    </div>
                </div>

            </div>
        </details>
    </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="os-empty">لا توجد حركات مخزون افتتاحي مطابقة للفلتر.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <div class="os-pagination">
                {{ $movements->links() }}
            </div>
        @endif
    </div>
</div>

<style>
/* TISH-INVENTORY-V11 */

.tish-v11-alert-grid {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:12px;
    margin:14px 0;
}

.tish-v11-alert {
    display:flex;
    flex-direction:column;
    gap:7px;
    background:#fff;
    border:1px solid #e5dce0;
    border-radius:12px;
    padding:14px;
    color:#202938;
    text-decoration:none!important;
    transition:border-color .15s,background .15s;
}

.tish-v11-alert:hover {
    border-color:#881337;
    background:#fff8fa;
}

.tish-v11-alert strong {
    font-size:24px;
    font-weight:800;
    font-variant-numeric:tabular-nums;
}

.tish-v11-alert small {
    font-size:11px;
    color:#64748b;
}

.tish-v11-tools {
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:8px;
    margin:14px 0;
}

.tish-v11-tools .btn {
    min-height:36px;
    border-radius:8px;
    padding:7px 13px;
    cursor:pointer;
}

#tivV18 .tiv-stock-scroll {
    max-height:70vh;
    overflow:auto!important;
    border:1px solid #e5dce0;
    border-radius:10px;
}

#tivV18 .tiv-stock-main > thead > tr > th {
    position:sticky;
    top:0;
    z-index:4;
    background:#881337!important;
    color:white!important;
    padding:12px 9px!important;
    white-space:nowrap;
}

#tivV18 .tiv-stock-main > tbody > tr:not(.tiv-details):hover {
    background:#fff4f7;
}

#tivV18 .tiv-stock-main > tbody > tr > td {
    padding:11px 9px!important;
}

#tivV18 .tiv-number {
    font-variant-numeric:tabular-nums;
    font-weight:600;
}

#tivV18 .tiv-product strong {
    font-size:14px;
    font-weight:750;
}

#tivV18 .tiv-tabs {
    display:flex;
    flex-wrap:wrap;
    gap:7px;
    padding:10px 0;
}

#tivV18 .tiv-tab {
    padding:8px 12px;
    border-radius:8px;
    font-size:12px;
}

#tivV18 .tiv-tab.active {
    background:#881337!important;
    color:white!important;
    border-color:#881337!important;
}

#tivV18 input,
#tivV18 select {
    min-height:36px;
    border-radius:8px;
}

.tish-opening-v11-table {
    border-collapse:separate;
    border-spacing:0;
}

.tish-opening-v11-table > thead > tr > th {
    background:#881337!important;
    color:white!important;
    white-space:nowrap;
    padding:12px 8px!important;
}

.tish-opening-v11-table > tbody > tr > td {
    padding:12px 8px!important;
}

.tish-opening-v11-table > tbody > tr:hover {
    background:#fff4f7;
}

.tish-v11-reference {
    max-width:220px;
    overflow-wrap:anywhere;
}

.tish-v11-reference summary {
    cursor:pointer;
    color:#881337;
    font-size:12px;
    font-weight:600;
}

.tish-v11-units {
    font-size:15px!important;
    line-height:1.6!important;
    white-space:normal!important;
}

@media(max-width:900px) {
    .tish-v11-alert-grid {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:480px) {
    .tish-v11-alert-grid {
        gap:7px;
    }
    .tish-v11-alert {
        padding:10px;
    }
    .tish-v11-alert strong {
        font-size:20px;
    }
}

@media print {
    .tish-v11-tools,
    #tivV18 form,
    #tivV18 .tiv-tabs,
    #tivV18 .tiv-footer,
    [data-inv-toggle] {
        display:none!important;
    }

    #tivV18 .tiv-stock-scroll {
        max-height:none!important;
        overflow:visible!important;
    }

    table {
        font-size:10px!important;
    }

    tr {
        break-inside:avoid;
    }
}
</style>



<script>
(function(){
    const isOpening =
        location.pathname.replace(/\/+$/,'') === '/opening-stock';

    const root = document.getElementById('tivV18');

    const table = isOpening
        ? document.querySelector('.tish-opening-v11-table')
        : root?.querySelector('.tiv-stock-main');

    if(!table) return;

    function safeCSV(value){
        let text = String(value ?? '')
            .replace(/\s+/g,' ')
            .trim();

        // Protect spreadsheet users from formula injection.
        if(/^[=+@\-]/.test(text)){
            if(!/^-?\d+(\.\d+)?$/.test(text)){
                text = "'" + text;
            }
        }

        return '"' + text.replace(/"/g,'""') + '"';
    }

    function exportPage(){
        const lines = [];

        Array.from(table.rows).forEach(row=>{
            if(row.hidden ||
               row.classList.contains('tiv-details')){
                return;
            }

            const cells = Array.from(row.cells).filter(
        cell => !cell.classList.contains('os-detail-column')
    );

            if(!cells.length) return;

            lines.push(
                cells.map(cell=>
                    safeCSV(cell.textContent)
                ).join(',')
            );
        });

        const blob = new Blob(
            ['\uFEFF'+lines.join('\r\n')],
            {type:'text/csv;charset=utf-8;'}
        );

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href=url;
        link.download=(
            isOpening?'opening-stock':'current-stock'
        )+'-'+new Date().toISOString().slice(0,10)+'.csv';

        document.body.appendChild(link);
        link.click();
        link.remove();

        setTimeout(()=>URL.revokeObjectURL(url),1000);
    }

    document.querySelectorAll('[data-tish-export]')
        .forEach(button=>{
            button.addEventListener('click',exportPage);
        });

    document.querySelectorAll('[data-tish-print]')
        .forEach(button=>{
            button.addEventListener('click',()=>window.print());
        });
})();
</script>


<style>
/* TISH-OPENING-V12 */

.os-page {
    padding:8px 12px 20px!important;
}

.os-header {
    gap:10px!important;
    margin-bottom:12px!important;
    padding-bottom:10px!important;
}

.os-header h4 {
    font-size:23px!important;
    margin-bottom:3px!important;
}

.os-subtitle {
    font-size:12px!important;
}

.os-actions {
    gap:6px!important;
}

.os-btn {
    height:35px!important;
    padding:0 12px!important;
    font-size:12px!important;
}

.os-btn-primary {
    background:#881337!important;
    color:white!important;
}

.os-stats-grid {
    grid-template-columns:repeat(3,minmax(0,1fr))!important;
    gap:10px!important;
    margin-bottom:12px!important;
}

.os-stat-card {
    min-height:76px!important;
    padding:12px 15px!important;
    border-radius:10px!important;
    box-shadow:none!important;
}

.os-stat-label {
    font-size:12px!important;
    margin-bottom:5px!important;
}

.os-stat-value {
    font-size:23px!important;
}

.os-filter-card {
    padding:10px!important;
    margin-bottom:12px!important;
    box-shadow:none!important;
}

.os-filter-grid {
    gap:8px!important;
}

.os-field label {
    font-size:11px!important;
    margin-bottom:4px!important;
}

.os-input {
    height:35px!important;
    font-size:12px!important;
}

.os-header .tish-v11-tools {
    margin:0!important;
    gap:6px!important;
}

.os-header .tish-v11-tools .btn {
    min-height:34px!important;
    font-size:12px!important;
    padding:6px 10px!important;
}

.os-table-card {
    border-radius:10px!important;
    box-shadow:none!important;
}

.os-table {
    min-width:660px!important;
    font-size:13px!important;
}

.os-table thead th {
    background:#881337!important;
    color:white!important;
    padding:11px 12px!important;
}

.os-table tbody td {
    padding:10px 12px!important;
}

.os-table tbody tr:nth-child(even) {
    background:#fcf7f8;
}

.os-table tbody tr.is-expired {
    background:#fef2f2!important;
}

.os-product-cell {
    min-width:150px!important;
}

.os-unit-label {
    color:#64748b;
    font-size:11px;
    margin-inline-start:4px;
}

.os-details summary {
    display:inline-block;
    padding:7px 10px;
    border:1px solid #881337;
    border-radius:7px;
    color:#881337;
    background:white;
    cursor:pointer;
    font-size:12px;
    font-weight:700;
    white-space:nowrap;
}

.os-details[open] summary {
    background:#881337;
    color:white;
}

.os-details-content {
    margin-top:10px;
    min-width:220px;
    max-width:340px;
    white-space:normal;
    text-align:right;
    padding:12px;
    border:1px solid #e5dce0;
    border-radius:9px;
    background:#fff;
}

.os-details-title {
    font-size:14px;
    font-weight:800;
    color:#881337;
    margin-bottom:10px;
}

.os-details-content dl {
    display:grid;
    grid-template-columns:1fr 1.2fr;
    gap:8px;
    font-size:12px;
    margin:0;
}

.os-details-content dt {
    color:#64748b;
}

.os-details-content dd {
    margin:0;
    font-weight:600;
    overflow-wrap:anywhere;
}

.os-detail-note {
    border-top:1px solid #e2e8f0;
    margin-top:10px;
    padding-top:8px;
    font-size:12px;
    overflow-wrap:anywhere;
}

.os-detail-note strong {
    display:block;
    margin-bottom:4px;
}

/* Hide secondary columns on screen only. */

@media screen {
    .os-table tr > :nth-child(1),
    .os-table tr > :nth-child(2),
    .os-table tr > :nth-child(3),
    .os-table tr > :nth-child(5),
    .os-table tr > :nth-child(8),
    .os-table tr > :nth-child(11) {
        display:none!important;
    }
}

@media(max-width:700px) {
    .os-page {
        padding:6px!important;
    }

    .os-stats-grid {
        gap:5px!important;
    }

    .os-stat-card {
        padding:9px!important;
        min-height:70px!important;
    }

    .os-stat-value {
        font-size:17px!important;
    }

    .os-stat-label {
        font-size:10px!important;
    }

    .os-header .tish-v11-tools {
        width:100%;
    }
}

@media print {
    .os-header .os-actions,
    .os-header .tish-v11-tools,
    .os-filter-card,
    .os-detail-column,
    .os-pagination {
        display:none!important;
    }

    .os-table-wrap {
        overflow:visible!important;
    }

    .os-table {
        min-width:0!important;
        font-size:9px!important;
    }

    .os-table td,
    .os-table th {
        padding:4px!important;
        white-space:normal!important;
    }
}
</style>


<div dir="rtl" style="padding:12px">
    <a class="btn btn-primary"
       href="{{ route('inventory.opening-stock.create') }}">
        إدارة المسودات
    </a>
</div>
@endsection
