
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
</head>
<body data-mode="customer">
<section class="receipt customer-copy table-bill"
    data-document="table-bill"
    data-total-cents="{{ $bill['total'] }}"
    data-due-cents="{{ $bill['due'] }}"
    data-lines="{{ count($bill['lines']) }}">

@if($logo)<img class="logo" src="{{ $logo }}" alt="TISH">@endif
<h1>{{ $theme['business_name']?:'TISH' }}</h1>
<h2>كشف حساب — {{ $bill['table'] }}</h2>
<p class="stamp"><bdi>{{ $bill['date'] }}</bdi></p>

@if($bill['review'])
<p class="paid-note">الحساب بحاجة إلى مراجعة</p>
@endif

<table>
<thead><tr>
<th>الصنف</th><th>عدد</th><th>سعر</th><th>مجموع</th>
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

@if($bill['discount']!==0 || $bill['tax']!==0 || $bill['subtotal']!==$bill['total'])
<div class="line"><span>المجموع الفرعي</span><bdi>{{ $money($bill['subtotal']) }}</bdi></div>
@endif

@if($bill['discount']!==0)
<div class="line"><span>الخصم</span><bdi>{{ $money($bill['discount']) }}</bdi></div>
@endif

@if($bill['tax']!==0)
<div class="line"><span>الضريبة</span><bdi>{{ $money($bill['tax']) }}</bdi></div>
@endif

<div class="line total">
<span>{{ $bill['paid']===0 && $bill['due']===$bill['total']?'الإجمالي المستحق':'الإجمالي' }}</span>
<bdi>{{ $money($bill['total']) }} {{ $currency }}</bdi>
</div>

@if($bill['paid']>0 && $bill['due']===0 && !$bill['review'] && $bill['paid']===$bill['total'])
<p class="paid-note">مدفوع بالكامل</p>
@elseif($bill['paid']!==0 || $bill['due']!==$bill['total'])
<div class="line"><span>المدفوع</span><bdi>{{ $money($bill['paid']) }}</bdi></div>
<div class="line"><span>المتبقي</span><bdi>{{ $money($bill['due']) }}</bdi></div>
@endif

</div>
</section>
</body>
</html>
