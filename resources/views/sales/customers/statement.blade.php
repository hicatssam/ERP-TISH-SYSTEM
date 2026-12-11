@extends('layouts.app')

@section('title', 'كشف حساب العميل')

@section('content')

@php
    $rows = collect($statement['rows'] ?? []);
    $scope = $statement['location_id'] ?? null;

    $filters = request()->only([
        'location_id',
        'date_from',
        'date_to'
    ]);

    $cards = [
        'الرصيد السابق' => $statement['opening_balance'] ?? 0,
        'إجمالي المدين' => $statement['period_debit'] ?? 0,
        'إجمالي الدائن' => $statement['period_credit'] ?? 0,
        'الرصيد الختامي' => $statement['closing_balance'] ?? 0,
        'المستحق الحالي' => $summary['balance'] ?? 0,
        'المتأخر الحالي' => $summary['overdue'] ?? 0,
    ];
@endphp

<div class="page-actions">
    <div class="page-actions-title">
        كشف حساب: {{ $customer->name }}
    </div>

    <div class="action-btns">
    @can('payments.record')
        <button class="btn btn-gold"
                type="button"
                onclick="document.getElementById('csPaymentDialog').showModal()">
            + تسجيل دفعة
        </button>
    @endcan


        
        <a class="btn btn-outline"
           target="_blank"
           rel="noopener"
           href="{{ route('customers.statement.print',
                array_merge(['customer'=>$customer], $filters)) }}">
            طباعة الكشف
        </a>

        <a class="btn btn-ghost"
           href="{{ route('customers.show', $customer) }}">
            رجوع
        </a>

        <a class="btn btn-gold"
           href="{{ route('customers.statement.pdf',
              array_merge(['customer'=>$customer], $filters)) }}">
            تنزيل كشف PDF
        </a>
    </div>
</div>

<div class="card" style="margin-bottom:1rem">
    <div class="card-body">

        <form method="GET" class="cs-filters" id="csFilterForm">

            @if(collect($locations ?? [])->isNotEmpty())
                <div class="form-group">
                    <label class="form-label">الفرع</label>

                    <select name="location_id" class="form-input">
                        <option value="">كل الفروع</option>

                        @foreach($locations as $location)
                            <option value="{{ $location->id }}"
                                @selected($scope == $location->id)>
                                {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="form-group">
                <label class="form-label">من</label>
                <input type="date"
                       name="date_from"
                       class="form-input"
                       value="{{ request('date_from') }}">
            </div>

            <div class="form-group">
                <label class="form-label">إلى</label>
                <input type="date"
                       name="date_to"
                       class="form-input"
                       value="{{ request('date_to') }}">
            </div>

            <button class="btn btn-outline" type="submit">
                عرض
            </button>

            <a class="btn btn-ghost"
               href="{{ route('customers.statement',
                   ['customer'=>$customer,'location_id'=>$scope]) }}">
                إزالة الفترة
            </a>

        <div class="cs-quick-periods">
        <button type="button" data-period="today">اليوم</button>
        <button type="button" data-period="month">هذا الشهر</button>
        <button type="button" data-period="last-month">الشهر السابق</button>
        <button type="button" data-period="all">كامل الفترة</button>
    </div>
    </form>

    </div>
</div>

<div class="cs-period">
        <span>النطاق:
            {{ collect($locations ?? [])->firstWhere('id',$scope)?->name
                ?? ($scope ? 'الفرع المحدد' : 'كل الفروع') }}
        </span>
        <span>من: {{ request('date_from') ?: 'بداية الحساب' }}</span>
        <span>إلى: {{ request('date_to') ?: 'حتى الآن' }}</span>
        <span>العملة: شيكل ₪</span>
    </div>

    <div class="card" style="margin-bottom:1rem">
    <div class="card-body cs-info">

        <div>
            <span>اسم العميل</span>
            <strong>{{ $customer->name }}</strong>
        </div>

        <div>
            <span>الهاتف</span>
            <strong dir="ltr" class="cs-phone">{{ $customer->phone ?: '—' }}</strong>
        </div>

        <div>
            <span>نوع العميل</span>
            <strong>{{ $customer->typeLabel() }}</strong>
        </div>

        <div>
            <span>عدد الحركات</span>
            <strong>{{ $rows->count() }}</strong>
        </div>

    </div>
</div>

<div class="cs-summary">

    @foreach($cards as $label => $amount)

        <div class="cs-summary-card
        {{ $label === 'الرصيد الختامي' ? 'cs-closing' : '' }}
        {{ $label === 'المستحق الحالي' ? 'cs-due' : '' }}
        {{ $label === 'إجمالي الدائن' && $amount > 0 ? 'cs-paid' : '' }}
        {{ $label === 'المتأخر الحالي' && $amount > 0 ? 'cs-overdue' : '' }}">
            <span>{{ $label }}</span>

            <strong dir="ltr">
                {{ number_format((float)$amount,2) }} ₪
            </strong>
        </div>

    @endforeach

</div>

<div class="cs-table-heading">
        <strong>الحركات المالية</strong>
        <span>عدد الحركات: {{ $rows->count() }}</span>
    </div>

    <div class="table-wrap">

    <table class="data-table">

        <thead>
            <tr>
                <th>#</th>
                <th>التاريخ</th>
                <th>الفرع</th>
                <th>الحركة</th>
                <th>المرجع</th>
                <th>البيان</th>
                <th>مدين</th>
                <th>دائن</th>
                <th>الرصيد</th>
            </tr>
        </thead>

        <tbody>

            @if(abs((float)($statement['opening_balance'] ?? 0)) > 0.0001)
                <tr>
                    <td colspan="6">
                        <strong>الرصيد الافتتاحي قبل الفترة</strong>
                    </td>

                    <td>—</td>
                    <td>—</td>

                    <td class="cs-number">
                        {{ number_format((float)$statement['opening_balance'],2) }}
                    </td>
                </tr>
            @endif

            @forelse($rows as $row)

                <tr>

                    <td>{{ $loop->iteration }}</td>

                    <td dir="ltr">
                        <span class="cs-fixed-date" dir="ltr">
    {{ ($row['date'] ?? null) instanceof \DateTimeInterface
        ? \Carbon\Carbon::instance($row['date'])->timezone('Asia/Gaza')->format('d/m/Y H:i')
        : ($row['date'] ?? '—') }}
</span>
                    </td>

                    <td>{{ $row['location'] ?? '—' }}</td>

                    <td>{{ $row['type_label'] ?? 'حركة' }}</td>

                    <td dir="ltr">
                        
@if(($row['type'] ?? '') === 'invoice'
    && !empty($row['url'])
    && auth()->user()->can('invoices.view'))

    <a href="{{ $row['url'] }}"
       class="cs-invoice-link"
       target="_blank"
       rel="noopener">
        {{ $row['reference'] ?? '—' }}
    </a>

@else
    {{ $row['reference'] ?? '—' }}
@endif

                    </td>

                    <td>{{ $row['description'] ?? '—' }}</td>

                    <td class="cs-number">
                        {{ (float)($row['debit'] ?? 0)
                            ? number_format((float)$row['debit'],2)
                            : '—' }}
                    </td>

                    <td class="cs-number">
                        {{ (float)($row['credit'] ?? 0)
                            ? number_format((float)$row['credit'],2)
                            : '—' }}
                    </td>

                    <td class="cs-number">
                        <strong>
                            {{ number_format((float)($row['balance'] ?? 0),2) }}
                        </strong>
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="9">
                        <div class="empty-state-sm">
                            لا توجد حركات ضمن الفترة المختارة.
                        </div>
                    </td>
                </tr>

            @endforelse

        </tbody>

    <tfoot class="cs-totals">
        <tr>
            <td colspan="6">
                <strong>إجماليات الفترة</strong>
            </td>
            <td class="cs-number">
                {{ number_format((float)($statement['period_debit'] ?? 0),2) }}
            </td>
            <td class="cs-number">
                {{ number_format((float)($statement['period_credit'] ?? 0),2) }}
            </td>
            <td class="cs-number">
                {{ number_format((float)($statement['closing_balance'] ?? 0),2) }}
            </td>
        </tr>
    </tfoot>

    </table>

</div>

<style>

.cs-filters {
    display:flex;
    flex-wrap:wrap;
    align-items:end;
    gap:.75rem;
}

.cs-info {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:1rem;
}

.cs-info span,
.cs-summary-card span {
    display:block;
    color:var(--text-muted);
    font-size:.8rem;
}

.cs-info strong {
    display:block;
    margin-top:.35rem;
}

.cs-summary {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:1rem;
    margin-bottom:1rem;
}

.cs-summary-card {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:1rem;
    padding:1rem 1.15rem;
    border:1px solid var(--border-light);
    border-radius:.75rem;
    background:#fff;
}

.cs-summary-card strong,
.cs-number {
    font-variant-numeric:tabular-nums;
}

.cs-number {
    direction:ltr;
    text-align:center;
    white-space:nowrap;
}

@media(max-width:768px) {
    .cs-summary,
    .cs-info {
        grid-template-columns:1fr;
    }

    .cs-filters {
        flex-direction:column;
        align-items:stretch;
    }
}


/* TISH-CUSTOMER-STATEMENT-V2 */

.cs-info .cs-phone {
    text-align:right;
    unicode-bidi:isolate;
}

.cs-summary-card {
    min-height:85px;
    flex-direction:column;
    align-items:flex-start;
    justify-content:center;
    gap:.5rem;
    border-color:var(--border-light);
}

.cs-summary-card strong {
    font-size:1.45rem;
    font-weight:800;
}

.cs-summary-card.cs-closing {
    border-inline-start:4px solid #88132f;
    background:#fff7f9;
}

.cs-closing strong,
.cs-due strong {
    color:#88132f;
}

.cs-paid strong {
    color:#16845b;
}

.cs-overdue strong {
    color:#b42318;
}

.cs-period {
    display:flex;
    flex-wrap:wrap;
    gap:1.25rem;
    color:var(--text-muted);
    font-size:.8rem;
    margin-bottom:.8rem;
}

.cs-table-heading {
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:.85rem .25rem;
}

.cs-table-heading span {
    color:var(--text-muted);
    font-size:.8rem;
}

.cs-totals td {
    background:#f9edf1!important;
    color:#88132f!important;
    border-top:2px solid #88132f!important;
    font-weight:800!important;
    padding:1rem!important;
}


/* TISH-CUSTOMER-STATEMENT-V3 */

.cs-summary {
    gap:.65rem;
}

.cs-summary-card {
    min-height:65px;
    padding:.65rem .95rem;
    gap:.25rem;
}

.cs-summary-card strong {
    font-size:1.25rem;
}

.cs-quick-periods {
    display:flex;
    flex-wrap:wrap;
    gap:.4rem;
    margin-inline-start:auto;
    align-items:center;
}

.cs-quick-periods button {
    cursor:pointer;
    font:inherit;
    font-size:.75rem;
    color:#88132f;
    border:1px solid #ead6dd;
    background:#fff;
    padding:.55rem .8rem;
    border-radius:8px;
    transition:background .15s,color .15s;
}

.cs-quick-periods button:hover,
.cs-quick-periods button.active {
    background:#88132f;
    border-color:#88132f;
    color:#fff;
}

.cs-table-heading {
    padding:.45rem .25rem;
}

@media(max-width:768px) {

    .cs-summary {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }

    .cs-quick-periods {
        margin-inline-start:0;
    }

    .cs-quick-periods button {
        flex:1;
    }
}

@media print {

    .cs-filters,
    .action-btns,
    aside,
    .sidebar,
    .topbar,
    .app-sidebar,
    .app-header,
    nav {
        display:none!important;
    }

    body,
    main,
    .main-content,
    .app-content {
        background:#fff!important;
        margin:0!important;
        padding:0!important;
    }

    .cs-summary-card {
        break-inside:avoid;
    }

    .table-wrap {
        overflow:visible!important;
    }

    .data-table thead {
        display:table-header-group;
    }

    .data-table tr {
        break-inside:avoid;
    }
}


/* TISH-CUSTOMER-STATEMENT-V31 */

.cs-invoice-link {
    color:#88132f!important;
    font-weight:700;
    text-decoration:none;
    border-bottom:1px dashed currentColor;
    padding-bottom:2px;
}

.cs-invoice-link:hover {
    color:#dc1748!important;
    border-bottom-style:solid;
}

.cs-fixed-date {
    white-space:nowrap;
    font-variant-numeric:tabular-nums;
}

@media print {
    .cs-invoice-link {
        color:#000!important;
        border:0!important;
    }
}

</style>

<script>
(function(){

    const form = document.getElementById('csFilterForm');

    if(!form) return;

    const from = form.querySelector('[name="date_from"]');
    const to = form.querySelector('[name="date_to"]');

    const today = new Date();

    function iso(date){

        const year = date.getFullYear();
        const month = String(date.getMonth()+1).padStart(2,'0');
        const day = String(date.getDate()).padStart(2,'0');

        return `${year}-${month}-${day}`;
    }

    const y = today.getFullYear();
    const m = today.getMonth();

    const periods = {
        today:[iso(today),iso(today)],
        month:[iso(new Date(y,m,1)),iso(today)],
        'last-month':[
            iso(new Date(y,m-1,1)),
            iso(new Date(y,m,0))
        ],
        all:['','']
    };

    form.querySelectorAll('[data-period]').forEach(button=>{

        const range = periods[button.dataset.period];

        if(!range) return;

        if(from.value===range[0] && to.value===range[1]){
            button.classList.add('active');
        }

        button.addEventListener('click',()=>{

            from.value=range[0];
            to.value=range[1];

            form.requestSubmit();
        });
    });

})();
</script>

@include('sales.customers.partials.account-payment-v4')

@endsection
