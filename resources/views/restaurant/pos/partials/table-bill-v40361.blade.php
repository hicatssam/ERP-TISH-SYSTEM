
@php
    $printTheme=app(\App\Services\PrintThemeService::class);
    $theme=$printTheme->settings();
    $logo=$printTheme->customerInvoiceLogoSource();
    $currency=$theme['currency_symbol']?:'₪';
    $money=fn($n)=>number_format($n/100,2,'.','');
    $qty=fn($n)=>rtrim(rtrim(number_format($n,3,'.',''),'0'),'.');
@endphp
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<title>كشف حساب {{ $bill['table'] }}</title>
@include('layouts.print.fonts')
@include('restaurant.pos.partials.table-bill-style-v40361')
<style>
html,body{margin:0!important;padding:0!important;background:white!important}
.receipt.table-bill{
    width:{{ $paperWidth===58?'46':'64' }}mm!important;
    margin:0 auto!important;padding:1mm!important;
    line-height:1.2!important;color:#000!important
}
.table-bill .logo{
    max-width:20mm!important;max-height:10mm!important;
    margin:0 auto 1px!important
}
.table-bill h1{font-size:14px!important;margin:0!important}
.table-bill h2{
    text-align:center;font-size:14px!important;
    margin:2px 0!important
}
.table-bill .stamp{
    text-align:center;font-size:9px!important;margin:1px 0 3px
}
.table-bill table{
    width:100%!important;table-layout:fixed;
    margin:2px 0!important;border-collapse:collapse
}
.table-bill th,.table-bill td{
    padding:2px 1px!important;
    font-size:{{ $paperWidth===58?'9':'10' }}px!important;
    line-height:1.2!important
}
.table-bill th:nth-child(1){width:46%!important}
.table-bill th:nth-child(2){width:12%!important}
.table-bill th:nth-child(3),.table-bill th:nth-child(4){width:21%!important}
.table-bill th{background:#111!important;color:#fff!important}
.table-bill .extras{font-size:8px!important;margin:0!important}
.table-bill .summary{margin:2px 0 0!important;padding:0!important}
.table-bill .line{padding:1px 0!important;margin:0!important}
.table-bill .total{
    font-size:14px!important;padding:4px 0!important;
    margin:2px 0 0!important;border-top:1px solid #111!important
}
.table-bill .paid-note{
    text-align:center;font-size:10px;font-weight:bold;margin-top:2px
}
.table-bill tr{break-inside:avoid}
@media print{
    .table-bill{box-shadow:none!important;border:0!important}
}


/* TISH-GROUPED-BILL-V4037 */

.table-bill .order-group-head td {
    padding:3px 1px 2px!important;
    background:#eeeeee!important;
    color:#111!important;
    border-top:1px solid #111!important;
    border-bottom:0!important;
    font-size:9px!important;
    font-weight:800!important;
}

.table-bill .order-group-label {
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:1px 4px;
    line-height:1.2;
}

.table-bill .order-group-label bdi {
    direction:ltr;
    white-space:nowrap;
}

.table-bill .order-group-label span {
    font-size:8px!important;
    white-space:nowrap;
}

.table-bill .order-group-total td {
    font-weight:800!important;
    font-size:9px!important;
    padding:2px 1px!important;
    border-bottom:1px solid #333!important;
}

@media print {
    .table-bill .order-group-head {
        break-after:avoid;
    }
    .table-bill .order-group-total {
        break-before:avoid;
    }
}

</style>

<style>
/* TISH-TABLE-BILL-INVOICE-STYLE-V3 */

.table-bill {
    font-family:Cairo,Arial,sans-serif!important;
    box-sizing:border-box!important;
    color:#000!important;
}

.table-bill .center {
    text-align:center;
}

.table-bill .doc-title {
    text-align:center;
    font-size:10px!important;
    font-weight:800;
    margin:1px 0!important;
}

.table-bill .meta {
    border-block:1px solid #111;
    padding:2px 0!important;
    margin:3px 0!important;
    font-size:9px!important;
}

.table-bill .meta .line {
    display:flex;
    justify-content:space-between;
    align-items:baseline;
    gap:3px;
}

.table-bill th {
    font-size:8.5px!important;
    font-weight:700!important;
    text-align:center;
    line-height:1.15!important;
    background:#111!important;
    color:#fff!important;
    print-color-adjust:exact;
    -webkit-print-color-adjust:exact;
}

.table-bill th:nth-child(1) {
    width:44%!important;
}

.table-bill th:nth-child(2) {
    width:14%!important;
}

.table-bill th:nth-child(3),
.table-bill th:nth-child(4) {
    width:21%!important;
}

.table-bill td {
    font-size:10px!important;
    border-bottom:1px dotted #777;
    vertical-align:middle;
    padding:2px 1px!important;
}

.table-bill td:nth-child(2) {
    text-align:center;
}

.table-bill .summary {
    font-size:10px!important;
}

.table-bill .summary .total {
    font-size:12px!important;
    border-block:1px solid #111!important;
    padding:2px 0!important;
}

.table-bill .paid-note {
    border:1px solid #111;
    padding:1px;
    margin:2px 0!important;
}

.table-bill .receipt-footer {
    text-align:center;
    border-top:1px solid #111;
    margin:3px 0 0!important;
    padding-top:2px!important;
}

.table-bill .tish580-header {
    margin-bottom:2px!important;
}

.table-bill .tish580-logo img.logo {
    max-width:100%!important;
    max-height:20mm!important;
}

</style>

</head>
<body data-mode="customer">
<section class="receipt customer-copy table-bill"
    data-document="table-bill"
    data-total-cents="{{ $bill['total'] }}"
    data-due-cents="{{ $bill['due'] }}"
    data-lines="{{ count($bill['lines']) }}">

{{-- TISH-COMPACT-INVOICE-V510580 --}}

<style>
.receipt.customer-copy .tish580-header {
    display:grid;
    grid-template-columns:
        minmax(0,1.2fr)
        minmax(0,.8fr)
        minmax(0,1fr);
    direction:ltr;
    align-items:center;
    gap:3px;
    width:100%;
    margin:0 0 5px;
    color:#111;
    break-inside:avoid;
}

.receipt.customer-copy .tish580-contact,
.receipt.customer-copy .tish580-address {
    min-width:0;
    font-size:9px;
    font-weight:700;
    line-height:1.5;
    border-top:3px double #111;
    padding-top:4px;
    overflow-wrap:anywhere;
}

.receipt.customer-copy .tish580-contact {
    direction:ltr;
    text-align:left;
}

.receipt.customer-copy .tish580-address {
    direction:rtl;
    text-align:right;
}

.receipt.customer-copy .tish580-name {
    font-size:11px;
    font-weight:900;
}

.receipt.customer-copy .tish580-logo {
    min-width:0;
    display:flex;
    justify-content:center;
    align-items:center;
}

.receipt.customer-copy .tish580-logo img.logo {
    display:block;
    width:auto!important;
    height:auto!important;
    max-width:100%!important;
    max-height:20mm!important;
    margin:0!important;
    object-fit:contain;
    filter:grayscale(1);
}

.receipt.customer-copy .tish580-contact a {
    color:inherit;
    text-decoration:none;
}

.receipt.customer-copy .tish580-header ~ h1 {
    display:none!important;
}

@if((int)$paperWidth === 58)

.receipt.customer-copy .tish580-header {
    grid-template-columns:minmax(0,1fr);
    gap:2px;
}

.receipt.customer-copy .tish580-logo {
    order:-1;
}

.receipt.customer-copy .tish580-logo img.logo {
    max-width:19mm!important;
    max-height:14mm!important;
}

.receipt.customer-copy .tish580-address,
.receipt.customer-copy .tish580-contact {
    text-align:center;
    border:0;
    padding:0;
    font-size:9px;
}

@endif

/* TISH-INVOICE-ICONS-V510581 */

.receipt.customer-copy .tish581-icon {
    display:inline-block;
    width:9px;
    height:9px;
    min-width:9px;
    flex:0 0 9px;
    vertical-align:middle;
    color:#000;
}

.receipt.customer-copy .tish581-contact {
    display:flex;
    align-items:center;
    justify-content:flex-start;
    gap:2px;
    direction:ltr;
    font-size:inherit;
    color:#000;
    text-decoration:none;
}

.receipt.customer-copy .tish581-location {
    display:flex;
    align-items:center;
    justify-content:flex-start;
    gap:2px;
    direction:rtl;
}

@if((int)$paperWidth === 58)

.receipt.customer-copy .tish581-contact,
.receipt.customer-copy .tish581-location {
    justify-content:center;
}

@endif

</style>

<div class="tish580-header">

    <div class="tish580-contact">

        <div>
            <a class="tish581-contact" href="tel:+972595060888"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 A19.8 19.8 0 0 1 3 5.2 2 2 0 0 1 5 3h3 a2 2 0 0 1 2 1.7l.5 3 a2 2 0 0 1-.6 2.1l-1.3 1.3 a16 16 0 0 0 5.4 5.4l1.3-1.3 a2 2 0 0 1 2.1-.6l3 .5a2 2 0 0 1 1.6 1.8z"/></svg>
                +972595060888
            </a>
        </div>

        <div>
            <a class="tish581-contact" href="https://www.letstish.com/menu"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4.5" ry="10"/><path d="M2 12h20"/></svg>
                www.letstish.com
            </a>
        </div>

        <div>
            <a class="tish581-contact" href="https://www.instagram.com/lets.tish/"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.8" fill="currentColor"/></svg>
                &#64;lets.tish
            </a>
        </div>

    </div>

    <div class="tish580-logo">
        @if($logo)
            <img class="logo"
                 src="{{ $logo }}"
                 alt="TISH">
        @endif
    </div>

    <div class="tish580-address">

        <div class="tish580-name">
            مطعم تش
        </div>

        <div class="tish581-location"><svg class="tish581-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="2.8"/></svg><span>غزة - الميناء</span></div>

        <div>شارع المؤسسات</div>

    </div>

</div>




<p class="center doc-title">
    كشف حساب / <span class="en">Table Bill</span>
</p>

<div class="meta">
    <div class="line">
        <span>الطاولة / Table</span>
        <bdi>{{ $bill['table'] }}</bdi>
    </div>
    <div class="line">
        <span>التاريخ / Date</span>
        <bdi>{{ $bill['date'] }}</bdi>
    </div>
</div>


@if($bill['review'])
<p class="paid-note">الحساب بحاجة إلى مراجعة</p>
@endif

<table>
<thead><tr>
<th>الصنف / <span class="en">Item</span></th>
<th>عدد / <span class="en">Qty</span></th>
<th>سعر / <span class="en">Price</span></th>
<th>مجموع / <span class="en">Total</span></th>
</tr></thead>
<tbody>

@foreach($bill['groups'] as $group)

    @if(count($bill['groups'])>1)

    <tr class="order-group-head"
        data-order-number="{{ $group['number'] }}"
        data-order-total-cents="{{ $group['total'] }}">
        <td colspan="4">
            <div class="order-group-label">
                <bdi>{{ $group['number'] }}</bdi>
                <span>{{ $group['time'] }}</span>
            </div>
        </td>
    </tr>

    @endif

    @foreach($group['lines'] as $item)

<tr>
<td>{{ $item['name'] }}
@if($item['extras'])
<div class="extras">{{ implode('، ',$item['extras']) }}</div>
@endif
</td>
<td>{{ $qty($item['qty']) }}</td>
<td class="amount">{{ $money($item['unit']) }}</td>
<td class="amount">{{ $money($item['total']) }}</td>
</tr>

    @endforeach

    @if(count($bill['groups'])>1)

    <tr class="order-group-total">
        <td colspan="3">مجموع الطلب</td>
        <td class="amount">{{ $money($group['total']) }}</td>
    </tr>

    @endif

@endforeach
</tbody>
</table>

<div class="summary">

<div class="line">
    <span>المجموع الفرعي / Subtotal</span>
    <bdi>{{ $money($bill['subtotal']) }}</bdi>
</div>

<div class="line">
    <span>الخصم / Discount</span>
    <bdi>{{ $money($bill['discount']) }}</bdi>
</div>

<div class="line">
    <span>الضريبة / Tax</span>
    <bdi>{{ $money($bill['tax']) }}</bdi>
</div>

<div class="line total">
    <span>الإجمالي / Grand Total</span>
    <bdi>{{ $money($bill['total']) }} {{ $currency }}</bdi>
</div>

<div class="line">
    <span>المدفوع / Net Paid</span>
    <bdi>{{ $money($bill['paid']) }}</bdi>
</div>

<div class="line" style="font-weight:900">
    <span>المتبقي / Balance Due</span>
    <bdi>{{ $money($bill['due']) }} {{ $currency }}</bdi>
</div>

@if(!$bill['review'])
    @if($bill['paid']>0 && $bill['due']===0 && $bill['paid']===$bill['total'])
        <p class="paid-note">مدفوع بالكامل / Paid</p>
    @elseif($bill['paid']===0 && $bill['due']>0 && $bill['due']===$bill['total'])
        <p class="paid-note">غير مدفوع / Unpaid</p>
    @elseif($bill['paid']>0 && $bill['due']>0)
        <p class="paid-note">مدفوع جزئياً / Partially Paid</p>
    @endif
@endif

</div>

<div class="line" style="
    border-top:1px dashed #111;
    padding:3px 0;
    margin-top:2px;
    display:flex;
    justify-content:space-between;
    font-size:10px;
    font-weight:700;
">
    <span>أصدر الكشف / Issued by</span>
    <bdi>{{ $bill['issued_by'] ?? 'غير مسجل' }}</bdi>
</div>

<p class="center receipt-footer">{{ $theme['footer_text'] ?: 'شكرًا لاختياركم TISH' }}@if(empty($theme['footer_text']))<span class="en" lang="en">Thank you for choosing TISH</span>@endif</p>


<style>
/* TISH-INVOICE-TYPOGRAPHY-V510584 */

.receipt.customer-copy .tish580-contact,
.receipt.customer-copy .tish580-address {
    font-size:10px !important;
    font-weight:700;
    line-height:1.4;
}

.receipt.customer-copy .tish580-name {
    font-size:12px !important;
    font-weight:900;
    line-height:1.35;
}

.receipt.customer-copy .tish581-icon {
    width:9px;
    height:9px;
    flex:0 0 9px;
}

.receipt.customer-copy .receipt-footer {
    font-size:11px !important;
    font-weight:800;
    line-height:1.3;
    padding-top:3px;
    margin-bottom:0;
}

@if((int)$paperWidth === 58)

.receipt.customer-copy .tish580-contact,
.receipt.customer-copy .tish580-address {
    font-size:9px !important;
}

.receipt.customer-copy .receipt-footer {
    font-size:10px !important;
}

@endif
</style>

{{-- TISH-INVOICE-SLOGAN-V510583 --}}
<div style="text-align:center;
            font-size:13px;
            font-weight:900;
            line-height:1.3;
            margin-top:1px;
            color:#000;
            direction:rtl;">
    مـبـنـشـبـهـش
</div>


</section>
</body>
</html>
