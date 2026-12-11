
<!doctype html>
<html lang="ar" dir="rtl">
<head>

<meta charset="utf-8">
<meta name="viewport"
      content="width=device-width,initial-scale=1">

@include('layouts.print.fonts')

<title>كشف حساب الطاولة - TISH</title>

@php

    $theme = app(
        \App\Services\PrintThemeService::class
    )->settings();

    $logo = app(
        \App\Services\PrintThemeService::class
    )->customerInvoiceLogoSource();

    $businessName = $theme['business_name'] ?: 'TISH Restaurant';

    if (preg_match('/^tish\s+resturant$/i',trim($businessName))) {
        $businessName = 'TISH Restaurant';
    }

    $paperWidth = request()->integer('paper') === 58 ? 58 : 80;

    // Match safe widths of existing customer receipt.
    $contentWidth = $paperWidth === 58 ? 46 : 64;

    $currency = $theme['currency_symbol'] ?? '₪';

    $money = fn($value) => number_format((float)$value,2);

    $cents = fn($value) => number_format(((int)$value)/100,2);

    $qty = fn($value) => rtrim(
        rtrim(number_format((float)$value,3,'.',''),'0'),
        '.'
    );

    $rows = collect($account['rows']);

    $invoices = new \Illuminate\Database\Eloquent\Collection(
        $rows->pluck('invoice')->filter()->all()
    );

    $invoices->loadMissing('items');

    $unissued = new \Illuminate\Database\Eloquent\Collection(
        $rows->filter(fn($row) => !$row['invoice'])
             ->pluck('order')->all()
    );

    $unissued->loadMissing('items');

@endphp

<style>

/* TISH-TABLE-PRINT-V37.1 */

@page {
    size:auto;
    margin:2mm;
}

* {
    box-sizing:border-box;
}

html,body {
    margin:0;
    padding:0;

    color:#111;
    background:#eee;

    font-family:Cairo,Arial,Tahoma,sans-serif;
}

.toolbar {
    display:flex;

    align-items:center;
    justify-content:center;
    flex-wrap:wrap;

    gap:6px;
    padding:10px;
}

.toolbar a,
.toolbar button {
    border:0;
    border-radius:7px;

    padding:8px 12px;

    background:#861537;
    color:#fff;

    font:inherit;
    font-size:12px;

    cursor:pointer;
    text-decoration:none;
}

.receipt {
    width:{{ $contentWidth }}mm;

    max-width:100%;
    margin:10px auto;

    padding:2mm 0;

    background:white;
    color:#000;

    font-size:10px;
    line-height:1.3;

    font-weight:700;

    -webkit-print-color-adjust:exact;
    print-color-adjust:exact;

    font-variant-numeric:tabular-nums;
}

.center {
    text-align:center;
}

.logo {
    display:block;

    max-width:23mm;
    max-height:15mm;

    width:auto;
    height:auto;

    object-fit:contain;

    margin:0 auto 2px;
}

h1 {
    font-size:15px;
    line-height:1.25;

    margin:2px 0;
}

.doc-title {
    font-size:11px;
    margin:1px 0;
}

.en {
    font-family:Arial,sans-serif;
    font-size:8px;
}

.meta {
    margin:4px 0;

    padding:3px 0;

    border-block:1px solid #111;
}

.line {
    display:flex;

    align-items:baseline;
    justify-content:space-between;

    gap:4px;

    padding:1px 0;
}

.line > * {
    min-width:0;
}

.line bdi {
    text-align:left;
    direction:ltr;
    flex-shrink:0;
}

.order-label {
    margin:4px 0 1px;

    font-size:8.5px;
    line-height:1.2;

    border-bottom:1px dotted #555;
}

.order-label bdi {
    display:inline-block;
}

.invoice-ref {
    font-size:8px;
    font-weight:600;
}

table {
    width:100%;

    border-collapse:collapse;
    table-layout:fixed;

    font-size:9px;
    line-height:1.25;
}

thead {
    background:#111;
    color:#fff;
}

th {
    padding:3px 1px;
    font-size:8px;
}

th:first-child {
    width:49%;
    text-align:right;
}

th:nth-child(2) {
    width:11%;
}

th:nth-child(3),
th:nth-child(4) {
    width:20%;
}

td {
    padding:2px 1px;

    vertical-align:middle;

    border-bottom:1px dotted #bbb;

    overflow-wrap:anywhere;
}

td:not(:first-child) {
    text-align:center;
    direction:ltr;
}

td.amount {
    white-space:nowrap;
    font-size:8.5px;
}

tr {
    break-inside:avoid;
}

.order-adjustments {
    font-size:9px;
    padding:1px 0 2px;
}

.order-net {
    font-size:9px;

    padding:2px 0;

    border-bottom:1px solid #111;
}

.summary {
    border-top:1px solid #111;

    margin:5px 0 0;
    padding:3px 0;
}

.summary .line {
    font-size:10px;
    padding:1px 0;
}

.summary .grand-total {
    font-size:12px;

    border-bottom:1px solid #111;
    padding:3px 0;
}

.summary .remaining {
    font-size:14px;

    border-block:1px solid #111;

    margin:2px 0;
    padding:3px 0;
}

.review {
    border:1px solid #111;

    font-size:9px;
    padding:3px;

    margin:3px 0;
}

.receipt-footer {
    text-align:center;

    font-size:9px;
    line-height:1.4;

    padding:4px 0 0;
}

@if($paperWidth === 58)

.receipt {
    font-size:9px;
}

table {
    font-size:8px;
}

th,
td.amount {
    font-size:7.5px;
}

th:first-child {
    width:43%;
}

th:nth-child(2) {
    width:13%;
}

th:nth-child(3),
th:nth-child(4) {
    width:22%;
}

@endif

@media print {

    html,body {
        margin:0!important;
        padding:0!important;

        background:white!important;
    }

    .toolbar {
        display:none!important;
    }

    .receipt {
        margin:0 auto!important;
        padding:0!important;
    }
}


.ta37-date-grid {
    display:grid;
    grid-template-columns:40% 33% 27%;
    direction:rtl;
    align-items:center;
    text-align:center;
    border-top:1px solid #111;
    padding:3px 0 1px;
    margin-top:3px;
    font-size:8.5px;
    font-weight:700;
    gap:0;
}

.ta37-date-grid > div,
.ta37-date-grid > bdi {
    min-width:0;
    line-height:1.25;
}

.ta37-date-grid .en {
    font-size:7px;
}

@if($paperWidth === 58)
.ta37-date-grid {
    font-size:7px;
}
.ta37-date-grid .en {
    font-size:6px;
}
@endif


</style>
</head>

<body>

<div class="toolbar">

    <button type="button" id="ta37Print">
        طباعة الكشف
    </button>

    <a href="{{ request()->fullUrlWithQuery([
        'paper'=>$paperWidth === 80 ? 58 : 80,
        'preview'=>1
    ]) }}">
        {{ $paperWidth === 80 ? '58mm' : '80mm' }}
    </a>

    <a href="{{ request()->fullUrlWithQuery([
        'print'=>0,
        'preview'=>0,
        'tish_direct'=>0
    ]) }}">
        رجوع لكشف الحساب
    </a>

</div>

<main class="receipt" id="tishTableReceipt">

    @if($logo)
        <img class="logo"
             src="{{ $logo }}"
             alt="TISH">
    @endif

    <h1 class="center">{{ $businessName }}</h1>

    <p class="center doc-title">
        كشف حساب الطاولة /
        <span class="en">Table Account</span>
    </p>

    <div class="meta">

        <div class="line">
            <span>الفرع / Branch</span>
            <bdi>{{ $location->name }}</bdi>
        </div>

        <div class="line">
            <span>الطاولة / Table</span>
            <bdi>{{ $table->displayName() }}</bdi>
        </div>

        <div class="line">
            <span>الجلسة / Session</span>
            <bdi>#{{ $session->id }}</bdi>
        </div>

        {{-- TISH-TABLE-DATE-V37.3 --}}

        @php
            $receiptDate = now()->timezone('Asia/Gaza');

            $arabicDays = [
                'Sunday'=>'الأحد',
                'Monday'=>'الاثنين',
                'Tuesday'=>'الثلاثاء',
                'Wednesday'=>'الأربعاء',
                'Thursday'=>'الخميس',
                'Friday'=>'الجمعة',
                'Saturday'=>'السبت',
            ];
        @endphp

        <div class="ta37-date-grid">

            <div>
                {{ $arabicDays[$receiptDate->format('l')] }}
                / <span class="en">{{ $receiptDate->format('l') }}</span>
            </div>

            <bdi>{{ $receiptDate->format('d/m/Y') }}</bdi>

            <div>
                <bdi>{{ $receiptDate->format('h:i') }}</bdi>
                {{ $receiptDate->format('A') === 'AM' ? 'صباحاً' : 'مساءً' }}
                / <span class="en">{{ $receiptDate->format('A') }}</span>
            </div>

        </div>

    </div>

    @if($account['requires_review'])

        <div class="review">
            يوجد طلب غير مفوتر يحتاج مراجعة.
        </div>

    @endif

    @forelse($rows as $row)

        @php

            $invoice = $row['invoice'];

            $order = $row['order'];

            $lines = $invoice
                ? $invoice->items
                : $order->items;

            $financial = $invoice ?: $order;

            $discount = (float)($financial->discount_amount ?? 0);

            $channelDiscount = (float)($order->channel_discount_amount ?? 0);

            $tax = (float)($financial->tax_amount ?? 0);

            $delivery = (float)($order->delivery_fee ?? 0);

        @endphp

        <div class="order-label">

            <div class="line">
                <bdi>{{ $order->order_number }}</bdi>
                <bdi>{{ $order->created_at?->copy()->timezone('Asia/Gaza')->format('H:i') }}</bdi>
            </div>

            <div class="invoice-ref">

                فاتورة:

                <bdi>
                    {{ $invoice?->invoice_number ?? 'قيد المراجعة' }}
                </bdi>

            </div>

        </div>

        <table>

            @if($loop->first)

                <thead>
                    <tr>
                        <th>الصنف</th>
                        <th>ع</th>
                        <th>السعر</th>
                        <th>الإجمالي</th>
                    </tr>
                </thead>

            @endif

            <tbody>

            @foreach($lines as $item)

                @continue((float)$item->quantity <= 0)

                <tr>

                    <td>
                        {{ $invoice
                            ? $item->description
                            : $item->product_name }}
                    </td>

                    <td>{{ $qty($item->quantity) }}</td>

                    <td class="amount">
                        {{ $money($item->unit_price) }}
                    </td>

                    <td class="amount">
                        {{ $money($item->line_total) }}
                    </td>

                </tr>

            @endforeach

            </tbody>

        </table>

        @if(
            $discount > 0 ||
            $channelDiscount > 0 ||
            $tax > 0 ||
            $delivery > 0
        )

            <div class="order-adjustments">

                @if($discount > 0)

                    <div class="line">
                        <span>خصم الطلب</span>
                        <bdi>−{{ $money($discount) }}</bdi>
                    </div>

                @endif

                @if($channelDiscount > 0)

                    <div class="line">
                        <span>خصم القناة</span>
                        <bdi>−{{ $money($channelDiscount) }}</bdi>
                    </div>

                @endif

                @if($tax > 0)

                    <div class="line">
                        <span>الضريبة</span>
                        <bdi>{{ $money($tax) }}</bdi>
                    </div>

                @endif

                @if($delivery > 0)

                    <div class="line">
                        <span>التوصيل</span>
                        <bdi>{{ $money($delivery) }}</bdi>
                    </div>

                @endif

            </div>

        @endif

        {{-- Avoid repeating a single invoice's grand total. --}}

        @if($rows->count() > 1)

            <div class="line order-net">

                <span>إجمالي الطلب</span>

                <bdi>{{ $cents($row['total_cents']) }}</bdi>

            </div>

        @endif

    @empty

        <p class="center">
            لا توجد طلبات في الجلسة.
        </p>

    @endforelse

    <div class="summary">

        <div class="line grand-total">

            <span>الإجمالي / Total</span>

            <bdi>{{ $currency }}{{ $cents($account['total_cents']) }}</bdi>

        </div>

        <div class="line">

            <span>المدفوع / Paid</span>

            <bdi>{{ $currency }}{{ $cents($account['paid_cents']) }}</bdi>

        </div>

        <div class="line remaining">

            <span>المتبقي / Due</span>

            <bdi>{{ $currency }}{{ $cents($account['outstanding_cents']) }}</bdi>

        </div>

    </div>

    <div class="receipt-footer">

        @if(!$account['requires_review'])

            @if((int)$account['outstanding_cents'] === 0)

                <strong>تمت التسوية / Settled</strong>

            @endif

        @endif

        <div>كشف تجميعي — ليس فاتورة جديدة</div>

        <strong>شكراً لزيارتكم</strong>

    </div>

</main>

<script>

(() => {

    let printing=false;

    async function printReceipt(){

        if(printing)return;

        printing=true;

        try{

            await Promise.race([

                Promise.all([

                    document.fonts?.ready || Promise.resolve(),

                    ...Array.from(document.images).map(
                        img=>img.decode?.().catch(()=>{}) ||
                            Promise.resolve()
                    )

                ]),

                new Promise(resolve=>setTimeout(resolve,2500))

            ]);

            window.focus();
            window.print();

        }catch(error){

            printing=false;

            console.error(
                'TISH table receipt print failed',
                error
            );

        }
    }

    document.getElementById('ta37Print')
        .addEventListener('click',printReceipt);

    window.addEventListener('afterprint',()=>{

        printing=false;

        // Compatible with the existing POS direct-print engine.

        if(window.parent!==window &&
           window.name==='tish-pos-print-frame'){

            window.parent.postMessage(
                {type:'tish-pos-print-finished'},
                window.location.origin
            );
        }
    });

    const params=new URLSearchParams(location.search);

    if(params.get('preview')!=='1'){

        window.addEventListener(
            'load',
            printReceipt,
            {once:true}
        );
    }

})();

</script>

</body>
</html>
