{{-- TISH-TABLE-ACCOUNT-V37 --}}
@extends(request()->boolean('print')
    ? 'restaurant.tables.account-print-v37'
    : 'layouts.app')
@section('title', 'حساب جلسة الطاولة')
@section('page-title', 'حساب جلسة الطاولة')
@section('content')
{{-- TISH-TABLE-PRINT-V37.1 --}}
@unless(request()->boolean('print'))
@php
    $money = fn (int $cents) => '₪ ' . number_format($cents / 100, 2);
@endphp

<div class="table-account" dir="rtl">

    <div class="ta37-brand">
        <strong>TISH</strong>
        <span>TABLE ACCOUNT STATEMENT</span>
        <small>{{ $location->name }}</small>
    </div>

    <div class="table-account-head">
        <div>
            <h1>كشف حساب الطاولة {{ $table->displayName() }}</h1>
            <p>جلسة #{{ $session->id }} · بدأت {{ $session->opened_at?->copy()?->timezone(\App\Support\ArabicDate::timezone())?->format('Y-m-d H:i') }} · {{ $session->guest_count }} ضيوف</p>
            <p class="table-account-note">كشف تجميعي للزيارة، وليس فاتورة ضريبية جديدة. كل فاتورة أصلية محفوظة بشكل مستقل.</p>
            @if($session->restaurant_dining_group_id)
                @can('restaurant_pos.use')
                    <a class="btn btn-outline" href="{{ route('restaurant.pos.groups.account', ['restaurantDiningGroup' => $session->restaurant_dining_group_id, 'location_id' => $location->id]) }}">كشف حساب المجموعة المرتبطة</a>
                @elsecan('restaurant_tables.view')
                    <a class="btn btn-outline" href="{{ route('restaurant.tables.groups.show', ['restaurantDiningGroup' => $session->restaurant_dining_group_id, 'location_id' => $location->id]) }}">كشف حساب المجموعة المرتبطة</a>
                @endcan
            @endif

        </div>
        <div class="table-account-actions">
            @can('restaurant_pos.use')
                <a class="btn btn-gold" href="{{ route('restaurant.pos.index', ['location_id' => $location->id, 'table_id' => $table->id]) }}">+ طلب إضافي لنفس الجلسة</a>
            @endcan
            @can('restaurant_tables.view')
                <a class="btn btn-outline" href="{{ route('restaurant.tables.index', ['location_id' => $location->id]) }}">رجوع للطاولات</a>
            @endcan
            
            <a class="ta37-print-button"
               href="{{ request()->fullUrlWithQuery(['print'=>1,'paper'=>80,'preview'=>0]) }}"
               target="_blank"
               rel="noopener">
                <svg viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.8">
                    <path d="M6 8V3h12v5M6 17H4V9h16v8h-2M6 14h12v7H6z"/>
                </svg>
                طباعة كشف الحساب
            </a>

            <a class="ta37-small-paper"
               href="{{ request()->fullUrlWithQuery(['print'=>1,'paper'=>58,'preview'=>0]) }}"
               target="_blank"
               rel="noopener">
                طباعة 58mm
            </a>

        </div>
    </div>
    <div class="table-account-totals">
        <div><span>إجمالي الطلبات</span><strong>{{ $money($account['total_cents']) }}</strong></div>
        <div><span>المدفوع والمسوّى</span><strong>{{ $money($account['paid_cents']) }}</strong></div>
        <div class="{{ $account['outstanding_cents'] ? 'has-due' : 'settled' }}"><span>المتبقي</span><strong>{{ $money($account['outstanding_cents']) }}</strong></div>
    </div>
    @if($account['requires_review'])
        <p role="alert" class="table-account-warning">يوجد طلب بدون فاتورة فعّالة. يجب مراجعته قبل إخلاء الطاولة.</p>
    @endif
    
    @php

        $ta37Rows = collect($account['rows']);

        $ta37Invoices = new
            \Illuminate\Database\Eloquent\Collection(
                $ta37Rows->pluck('invoice')->filter()->all()
            );

        $ta37Invoices->loadMissing('items');

        $ta37UnissuedOrders = new
            \Illuminate\Database\Eloquent\Collection(
                $ta37Rows->filter(
                    fn ($row) => !$row['invoice']
                )->pluck('order')->all()
            );

        $ta37UnissuedOrders->loadMissing('items');

    @endphp

    <div class="ta37-list-heading">
        <div>
            <h2>طلبات الجلسة</h2>
            <small>جميع الطلبات والفواتير المرتبطة بالطاولة</small>
        </div>
        <span>{{ $ta37Rows->count() }} طلب</span>
    </div>

    <div class="table-account-list">
        @forelse($account['rows'] as $row)
            <article class="table-account-row">
                <div><strong>طلب {{ $row['order']->order_number }}</strong>
                    <small>{{ $row['order']->created_at?->copy()?->timezone(\App\Support\ArabicDate::timezone())?->format('Y-m-d H:i') }}</small></div>
                <div><span>الفاتورة</span><strong>{{ $row['invoice']?->invoice_number ?? 'قيد المراجعة' }}</strong></div>
                <div><span>المبلغ</span><strong>{{ $money($row['total_cents']) }}</strong></div>
                <div><span>المدفوع</span><strong>{{ $money($row['paid_cents']) }}</strong></div>
                <div><span>المتبقي</span><strong>{{ $money($row['outstanding_cents']) }}</strong></div>
            

                <div class="ta37-items">

                    @php

                        $ta37Invoice = $row['invoice'];

                        $ta37Lines = $ta37Invoice
                            ? $ta37Invoice->items
                            : $row['order']->items;

                        $ta37Financial = $ta37Invoice
                            ?: $row['order'];

                        $ta37Due = (int)$row['outstanding_cents'];

                        $ta37Review = $row['requires_review'];

                    @endphp

                    <div class="ta37-items-heading">

                        <strong>تفاصيل الأصناف</strong>

                        @if($ta37Review)
                            <span class="ta37-state review">
                                قيد المراجعة
                            </span>
                        @elseif($ta37Due === 0)
                            <span class="ta37-state paid">
                                مسوّى
                            </span>
                        @else
                            <span class="ta37-state due">
                                متبقي للتحصيل
                            </span>
                        @endif

                    </div>

                    <table class="ta37-items-table">

                        <thead>
                            <tr>
                                <th>الصنف</th>
                                <th>الكمية</th>
                                <th>السعر</th>
                                <th>الإجمالي</th>
                            </tr>
                        </thead>

                        <tbody>

                        @forelse($ta37Lines as $line)

                            @php
                                $lineName = $ta37Invoice
                                    ? $line->description
                                    : $line->product_name;

                                $lineQty = rtrim(
                                    rtrim(
                                        number_format(
                                            (float)$line->quantity,
                                            3,'.',''
                                        ),
                                        '0'
                                    ),
                                    '.'
                                );
                            @endphp

                            <tr>
                                <td>{{ $lineName }}</td>
                                <td>{{ $lineQty }}</td>
                                <td>
                                    <bdi>{{ number_format((float)$line->unit_price,2) }}</bdi>
                                </td>
                                <td>
                                    <bdi>{{ number_format((float)$line->line_total,2) }}</bdi>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="4">
                                    لا توجد تفاصيل أصناف متاحة.
                                </td>
                            </tr>

                        @endforelse

                        </tbody>

                    </table>

                    <div class="ta37-order-financial">

                        <div>
                            <span>المجموع الفرعي</span>
                            <bdi>
                                {{ number_format((float)$ta37Financial->subtotal,2) }} ₪
                            </bdi>
                        </div>

                        @if((float)$ta37Financial->discount_amount > 0)

                            <div>
                                <span>خصم الطلب</span>
                                <bdi>
                                    − {{ number_format((float)$ta37Financial->discount_amount,2) }} ₪
                                </bdi>
                            </div>

                        @endif

                        @if((float)($row['order']->channel_discount_amount ?? 0) > 0)

                            <div>
                                <span>خصم قناة البيع</span>
                                <bdi>
                                    − {{ number_format((float)$row['order']->channel_discount_amount,2) }} ₪
                                </bdi>
                            </div>

                        @endif

                        @if((float)$ta37Financial->tax_amount > 0)

                            <div>
                                <span>الضريبة</span>
                                <bdi>
                                    {{ number_format((float)$ta37Financial->tax_amount,2) }} ₪
                                </bdi>
                            </div>

                        @endif

                        @if((float)($row['order']->delivery_fee ?? 0) > 0)

                            <div>
                                <span>رسوم التوصيل</span>
                                <bdi>
                                    {{ number_format((float)$row['order']->delivery_fee,2) }} ₪
                                </bdi>
                            </div>

                        @endif

                        <div class="ta37-line-total">
                            <span>إجمالي الطلب</span>
                            <bdi>{{ $money($row['total_cents']) }}</bdi>
                        </div>

                    </div>

                </div>

            </article>

        @empty
            <p>لم يتم تسجيل طلبات في هذه الجلسة بعد.</p>
        @endforelse
    </div>
    <p class="table-account-note">يعرض هذا الكشف جميع الطلبات المرتبطة بالجلسة وفق قيم الفواتير الحالية. إغلاق الجلسة يتطلب تسوية جميع طلباتها وتأكيد مغادرة الضيوف.</p>
</div>
<style>
.table-account{max-width:1160px;margin:20px auto;padding:15px;color:var(--text,#34242a)}
.table-account-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap}
.table-account h1{font-size:clamp(1.3rem,3vw,1.9rem);margin:0 0 8px}
.table-account-head p{margin:6px 0}
.table-account-note{font-size:.9rem;color:var(--text-muted,#766b65);line-height:1.8}
.table-account-actions{display:flex;flex-wrap:wrap;gap:8px}
.table-account-totals{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:22px 0}
.table-account-totals>div{padding:19px;border:1px solid var(--border,#e4d5cb);border-radius:13px;background:var(--surface,#fff);display:grid;gap:8px}
.table-account-totals strong{font-size:1.3rem;font-variant-numeric:tabular-nums;direction:ltr;text-align:right}
.table-account-totals .has-due{border-color:#ba6b55}.table-account-totals .settled{border-color:#39916f}
.table-account-list{display:grid;gap:10px}
.table-account-row{display:grid;grid-template-columns:1.5fr 1.4fr repeat(3,1fr);gap:10px;align-items:center;padding:14px;border:1px solid var(--border,#e4d5cb);border-radius:12px;background:var(--surface,#fff)}
.table-account-row>div{display:grid;gap:5px;min-width:0;overflow-wrap:anywhere}
.table-account-row span,.table-account-row small{font-size:.78rem;color:var(--text-muted,#766b65)}
.table-account-row strong{font-variant-numeric:tabular-nums}
.table-account-warning{padding:12px;background:#fff1e9;border:1px solid #c67c59;border-radius:9px}
@media(max-width:750px){.table-account-totals{grid-template-columns:1fr}.table-account-row{grid-template-columns:repeat(2,minmax(0,1fr))}.table-account-row>div:first-child{grid-column:1/-1}}
@media print{.table-account-actions{display:none}.table-account{max-width:100%;margin:0}.table-account-row,.table-account-totals>div{break-inside:avoid}}


/* TISH TABLE ACCOUNT V37 */

.table-account {
    --ta37-primary:#861537;
    --ta37-border:#e9e2e5;

    width:100%;
    max-width:1250px!important;

    padding:18px!important;

    color:#30232a;
}

.table-account .ta37-brand {
    display:none;
}

.table-account-head {
    background:#fff;

    padding:22px;

    border:1px solid var(--ta37-border);
    border-radius:16px;

    align-items:center!important;
}

.table-account-head h1 {
    color:var(--ta37-primary);
    font-weight:850;
}

.table-account-actions {
    align-items:center;
}

.ta37-print-button,
.ta37-small-paper {
    display:inline-flex;

    align-items:center;
    justify-content:center;

    gap:7px;
    min-height:42px;

    padding:9px 15px;

    border-radius:9px;

    background:var(--ta37-primary);
    color:white!important;

    font-size:13px;
    font-weight:800;

    text-decoration:none;
}

.ta37-print-button svg {
    width:19px;
    height:19px;
}

.ta37-small-paper {
    color:var(--ta37-primary)!important;

    background:#fff;

    border:1px solid var(--ta37-border);
}

.table-account-totals {
    gap:12px!important;
    margin:16px 0 24px!important;
}

.table-account-totals>div {
    min-height:105px;

    padding:15px 18px!important;

    border-radius:14px!important;

    background:white!important;
}

.table-account-totals>div:first-child strong {
    color:var(--ta37-primary);
}

.table-account-totals>div:nth-child(2) strong {
    color:#15803d;
}

.table-account-totals>div:last-child.has-due {
    background:#fff1f3!important;
    border-color:#e7a7b9!important;
}

.table-account-totals>div:last-child.has-due strong {
    color:#be123c;
}

.table-account-totals>div:last-child.settled {
    background:#f1faf4!important;
}

.table-account-totals strong {
    font-size:clamp(19px,2.2vw,30px)!important;
}

.ta37-list-heading {
    display:flex;

    align-items:center;
    justify-content:space-between;

    margin-bottom:13px;
}

.ta37-list-heading h2 {
    font-size:19px;
    margin:0 0 5px;
}

.ta37-list-heading small {
    color:#81737a;
}

.ta37-list-heading>span {
    padding:7px 12px;

    background:#fce8ef;
    color:var(--ta37-primary);

    border-radius:20px;

    font-size:12px;
    font-weight:800;
}

.table-account-row {
    border-color:var(--ta37-border)!important;

    gap:15px!important;

    padding:17px!important;

    border-radius:14px!important;
}

.table-account-row>div:first-child strong {
    color:var(--ta37-primary);
}

.table-account-row>div:nth-child(4) strong {
    color:#15803d;
}

.table-account-row>div:nth-child(5) strong {
    color:#be123c;
}

.table-account-row>.ta37-items {
    grid-column:1/-1;

    display:block!important;

    border-top:1px solid var(--ta37-border);

    padding-top:12px;
}

.ta37-items-heading {
    display:flex;
    align-items:center;
    justify-content:space-between;

    gap:8px;
    margin-bottom:10px;
}

.ta37-items-heading>strong {
    font-size:14px;
}

.ta37-state {
    border-radius:20px;

    padding:5px 10px;

    font-size:11px!important;
    font-weight:800;
}

.ta37-state.paid {
    color:#166534!important;
    background:#e6f5eb;
}

.ta37-state.due {
    color:#be123c!important;
    background:#fce8ee;
}

.ta37-state.review {
    color:#925d10!important;
    background:#fff4dc;
}

.ta37-items-table {
    border-collapse:collapse;

    width:100%;
    table-layout:fixed;

    text-align:right;

    font-size:13px;
}

.ta37-items-table th {
    padding:9px 7px;

    background:#f7f3f5;

    color:#77626c;
    font-size:11px;
}

.ta37-items-table th:first-child {
    width:49%;
}

.ta37-items-table th:nth-child(2) {
    width:15%;
}

.ta37-items-table th:nth-child(3),
.ta37-items-table th:nth-child(4) {
    width:18%;
}

.ta37-items-table td {
    padding:9px 7px;

    border-bottom:1px solid #f1edef;

    overflow-wrap:anywhere;
}

.ta37-items-table th:not(:first-child),
.ta37-items-table td:not(:first-child) {
    text-align:center;

    font-variant-numeric:tabular-nums;
}

.ta37-order-financial {
    display:grid;

    gap:4px;

    width:min(100%,350px);

    margin:12px auto 0 0;
}

.ta37-order-financial>div {
    display:flex;

    justify-content:space-between;
    align-items:center;

    gap:12px;

    padding:5px 6px;
}

.ta37-order-financial .ta37-line-total {
    border-top:1px solid var(--ta37-border);

    font-weight:800;

    color:var(--ta37-primary);
}

@media(max-width:750px) {

    .table-account {
        padding:8px!important;
        margin:8px auto!important;
    }

    .table-account-head {
        padding:12px;
    }

    .table-account-totals {
        grid-template-columns:repeat(
            3,minmax(0,1fr)
        )!important;

        gap:5px!important;
    }

    .table-account-totals>div {
        min-width:0;
        min-height:80px;

        padding:9px 6px!important;

        font-size:11px;
    }

    .table-account-totals strong {
        font-size:16px!important;
    }

    .table-account-row {
        gap:9px!important;
        padding:10px!important;
    }

    .ta37-items-table {
        font-size:11px;
    }

    .ta37-items-table th,
    .ta37-items-table td {
        padding:7px 3px;
    }

    .table-account-actions {
        width:100%;
    }

}

</style>
@endunless
@endsection
