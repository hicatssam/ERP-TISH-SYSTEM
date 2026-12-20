<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>كشف حساب الطاولة — TISH</title>
<style>
@page{size:{{ $paperWidth }}mm auto;margin:2mm}
*{box-sizing:border-box}
body{
    margin:0;
    background:#eee;
    font:12px Arial,Tahoma,sans-serif;
    color:#111;
}
.toolbar{
    padding:12px;
    display:flex;
    gap:8px;
    justify-content:center;
    flex-wrap:wrap;
}
.toolbar button,.toolbar a{
    padding:10px 15px;
    border:1px solid #ccc;
    border-radius:7px;
    background:#fff;
    color:#111;
    text-decoration:none;
    cursor:pointer;
}
.receipt{
    width:{{ $paperWidth-4 }}mm;
    margin:10px auto;
    padding:2mm;
    background:white;
    font-size:11px;
    line-height:1.4;
}
.center{text-align:center}
.logo{
    display:block;
    max-width:22mm;
    max-height:15mm;
    margin:0 auto 3px;
}
h1{font-size:18px;margin:3px 0}
h2{font-size:12px;margin:4px 0}
.meta,.section{
    border-top:1px dashed #111;
    padding:4px 0;
    margin-top:4px;
}
.line{
    display:flex;
    justify-content:space-between;
    gap:6px;
    padding:2px 0;
}
table{width:100%;border-collapse:collapse;table-layout:fixed}
th,td{padding:3px 1px;overflow-wrap:anywhere}
th{background:#111;color:#fff;font-size:9px}
td{border-bottom:1px dotted #888}
th:first-child{width:44%}
th:nth-child(2){width:13%}
th:nth-child(3){width:20%}
th:nth-child(4){width:23%}
.total{font-size:13px;font-weight:bold}
.warning{border:1px solid #111;padding:4px}
small{font-size:9px}
@media print{
    body{background:white}
    .toolbar{display:none}
    .receipt{margin:0;padding:0}
    th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
    tr{break-inside:avoid}
}
</style>
</head>
<body>
@php
    $money = fn ($cents) => number_format($cents / 100, 2);
    $sections = isset($group)
        ? $account['summaries']
        : collect([['session'=>$session,'account'=>$account]]);
    $logo = \App\Models\SystemSetting::assetUrl('brand_logo');
@endphp

<div class="toolbar">
    <button onclick="window.print()">طباعة / Print</button>
    <a href="{{ request()->fullUrlWithQuery(['width'=>$paperWidth === 80 ? 58 : 80]) }}">
        {{ $paperWidth === 80 ? '58 mm' : '80 mm' }}
    </a>
    <button onclick="window.close()">إغلاق</button>
</div>

<main class="receipt">
    @if($logo)
        <img class="logo" src="{{ $logo }}" alt="TISH">
    @endif
    {{-- TISH-INVOICE-BRANDING-V510579 --}}
    <div style="text-align:center;font-size:10px;
                line-height:1.5;margin:4px 0;
                break-inside:avoid">

        <strong>مطعم تش</strong>

        <div>غزة - الميناء - شارع المؤسسات</div>

        <div dir="ltr">+972595060888</div>

        <div dir="ltr">www.letstish.com</div>

        <div dir="ltr">&#64;lets.tish</div>

    </div>


    <h1 class="center">TISH</h1>
    <h2 class="center">
        {{ isset($group) ? 'كشف حساب المجموعة' : 'كشف حساب الطاولة' }}
    </h2>
    <div class="center">TABLE ACCOUNT</div>

    <div class="meta">
        <div class="line">
            <span>الطاولة / Table</span>
            <strong>{{ isset($group) ? $group->name : $table->displayName() }}</strong>
        </div>
        <div class="line">
            <span>رقم الجلسة / Visit</span>
            <bdi>{{ isset($group) ? 'G-'.$group->id : $session->id }}</bdi>
        </div>
        <div class="line">
            <span>التاريخ / Date</span>
            <bdi>{{ now('Asia/Gaza')->format('d/m/Y H:i') }}</bdi>
        </div>
    </div>

    @foreach($sections as $entry)
        <div class="section">
            @if(isset($group))
                <h2>{{ $entry['session']->table?->displayName() }}</h2>
            @endif

            @forelse($entry['account']['rows'] as $row)
                <div class="line">
                    <strong>الطلب / Order</strong>
                    <bdi>{{ $row['order']->order_number }}</bdi>
                </div>
                @if($invoice = $row['invoice'])
                    <small>فاتورة / Invoice: {{ $invoice->invoice_number }}</small>
                    @php($invoice->loadMissing('items'))
                    <table>
                        <thead>
                            <tr>
                                <th>الصنف</th>
                                <th>عدد</th>
                                <th>سعر</th>
                                <th>مجموع</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->description ?: 'صنف' }}</td>
                                    <td>{{ rtrim(rtrim(number_format((float)$item->quantity,3,'.',''),'0'),'.') }}</td>
                                    <td>{{ number_format($item->unit_price,2) }}</td>
                                    <td>{{ number_format($item->line_total,2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if((float)$invoice->discount_amount>0)
                        <div class="line">
                            <span>الخصم</span>
                            <bdi>{{ number_format($invoice->discount_amount,2) }}</bdi>
                        </div>
                    @endif
                    @if((float)$invoice->tax_amount>0)
                        <div class="line">
                            <span>الضريبة</span>
                            <bdi>{{ number_format($invoice->tax_amount,2) }}</bdi>
                        </div>
                    @endif
                @else
                    <p class="warning">طلب بدون فاتورة فعالة — يحتاج مراجعة</p>
                @endif

                <div class="line total">
                    <span>إجمالي الطلب</span>
                    <bdi>₪{{ $money($row['total_cents']) }}</bdi>
                </div>
                <div class="line">
                    <span>المسدد</span>
                    <bdi>₪{{ $money($row['paid_cents']) }}</bdi>
                </div>
                <div class="line">
                    <span>المتبقي</span>
                    <bdi>₪{{ $money($row['outstanding_cents']) }}</bdi>
                </div>
            @empty
                <p>لا توجد طلبات مسجلة.</p>
            @endforelse
        </div>
    @endforeach

    <div class="section">
        <div class="line total">
            <span>الإجمالي / Total</span>
            <bdi>₪{{ $money($account['total_cents']) }}</bdi>
        </div>
        <div class="line">
            <span>المسدد / Settled</span>
            <bdi>₪{{ $money($account['paid_cents']) }}</bdi>
        </div>
        <div class="line total">
            <span>المتبقي / Balance</span>
            <bdi>₪{{ $money($account['outstanding_cents']) }}</bdi>
        </div>
    </div>

    @if($account['requires_review'])
        <p class="warning">الحساب يحتاج مراجعة قبل إغلاق الجلسة.</p>
    @endif

    <div class="section center">
        <small>
            كشف حساب مجمع — ليس فاتورة ضريبية جديدة
        </small>
        <div>Thank you for choosing TISH</div>
        <bdi>&#64;letstish</bdi>
    </div>
</main>
</body>
</html>
