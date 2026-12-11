<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">

<style>
/* TISH-QR-PDF-DESIGN-V29127393 */

body{
    font-family:cairo;
    font-size:10pt;
    color:#30252a;
}

h1{
    font-size:21pt;
    color:#871235;
    margin:0;
}

h2{
    font-size:13pt;
    color:#871235;
    margin:10px 0 6px;
}

table{
    width:100%;
    border-collapse:collapse;
    font-size:9pt;
}

td,th{
    border:1px solid #e2d9dd;
    padding:6px;
    vertical-align:middle;
}

th{
    background:#871235;
    color:#ffffff;
    font-weight:bold;
    text-align:center;
}

tbody tr:nth-child(even){
    background:#faf5f7;
}

.meta{
    font-size:8.5pt;
    color:#655960;
    line-height:1.5;
}

.report-brand td{
    border:0;
    padding:0;
    background:#ffffff;
}

.report-meta td{
    background:#f8f4f5;
    border:1px solid #e6dade;
    padding:6px 9px;
}

.report-stats td{
    width:25%;
    border:1px solid #ddcbd2;
    background:#ffffff;
    padding:10px 5px;
    text-align:center;
}

.metric-label{
    font-size:8pt;
    color:#75646c;
}

.metric-value{
    font-size:17pt;
    font-weight:bold;
    color:#871235;
}

.section-heading{
    color:#871235;
    font-size:12pt;
    font-weight:bold;
    margin:12px 0 6px;
}

.report-note{
    font-size:8pt;
    color:#75646c;
    line-height:1.5;
}
</style>

</head>
<body>

@php
    $val = fn($v)=>$v instanceof \BackedEnum
        ? $v->value : (string)$v;

    $statuses = [
        'draft'=>'جديد',
        'confirmed'=>'مؤكد',
        'completed'=>'مكتمل',
        'cancelled'=>'ملغى',
        'paid'=>'مدفوع',
        'unpaid'=>'غير مدفوع',
        'partial'=>'جزئي',
        'pending_verification'=>'بانتظار التحقق',
        'rejected'=>'مرفوض',
        'refunded'=>'مسترد'
    ];
@endphp


@php

    $activeOrders = $orders->filter(
        fn($order) => $val($order->status) !== 'cancelled'
    );

    $orderTotal = $activeOrders->sum(
        fn($order) => (float)$order->total_amount
    );

    $confirmedTotal = $activeOrders->sum(
        fn($order) => (float)$rows[$order->id]['confirmed_gross']
    );

    $pendingTotal = $activeOrders->sum(
        fn($order) => (float)$rows[$order->id]['pending']
    );

    $cancelledCount = $orders->count() - $activeOrders->count();

    $filterLabels = [
        'q' => 'البحث',
        'status' => 'حالة الطلب',
        'method' => 'معرف طريقة الدفع',
        'payment_status' => 'حالة الدفع',
        'service' => 'نوع الخدمة',
    ];

    $activeFilters = [];

    foreach($filterLabels as $key=>$label){

        if(isset($filters[$key]) && $filters[$key] !== ''){

            $activeFilters[] = $label.': '.
                ($statuses[$filters[$key]] ?? $filters[$key]);
        }
    }

@endphp

<table class="report-brand">

    <tr>

        <td style="width:75%;text-align:right">

            <h1>تقرير طلبات QR</h1>

            <div style="font-size:12pt;color:#871235;font-weight:bold">
                TISH RESTAURANT
            </div>

            <div class="meta">
                سجل طلبات المنيو الإلكتروني
                <br>
                {{ $location->name }}
            </div>

        </td>

        <td style="width:25%;text-align:center">

            <img
                src="{{ public_path('assets/tish-qr-report-logo.png') }}"
                style="width:29mm;height:auto">

        </td>

    </tr>

</table>

<div style="border-bottom:2px solid #871235;margin:8px 0 10px"></div>

<table class="report-meta">

    <tr>

        <td style="width:50%">
            <b>الفترة المحددة</b><br>

            {{ $filters['from'] ?? 'دون بداية محددة' }}

            إلى

            {{ $filters['to'] ?? 'دون نهاية محددة' }}
        </td>

        <td style="width:50%">
            <b>تاريخ إصدار التقرير</b><br>

            {{ $exportedAt->format('d/m/Y H:i') }}
        </td>

    </tr>

    <tr>

        <td>
            <b>الموظف المسؤول</b><br>

            {{ $actor->name ?: ($actor->username ?: '#'.$actor->id) }}
        </td>

        <td>
            <b>الفرع</b><br>

            {{ $location->name }} — {{ $location->code }}
        </td>

    </tr>

</table>

<div class="meta" style="margin:6px 0 10px">

    الفلاتر:

    {{ $activeFilters
        ? implode(' | ',$activeFilters)
        : 'جميع الحالات وطرق الدفع والخدمات' }}

</div>

<table class="report-stats">

    <tr>

        <td>

            <span class="metric-label">عدد الطلبات</span>

            <br>

            <span class="metric-value">
                {{ $orders->count() }}
            </span>

        </td>

        <td>

            <span class="metric-label">قيمة الطلبات</span>

            <br>

            <span class="metric-value">
                {{ number_format($orderTotal,2) }}
            </span>

        </td>

        <td>

            <span class="metric-label">دفعات مؤكدة إجمالية</span>

            <br>

            <span class="metric-value">
                {{ number_format($confirmedTotal,2) }}
            </span>

        </td>

        <td>

            <span class="metric-label">بانتظار التحقق</span>

            <br>

            <span class="metric-value">
                {{ number_format($pendingTotal,2) }}
            </span>

        </td>

    </tr>

</table>

<div class="report-note" style="margin-top:6px">

    جميع المبالغ بالشيكل.
    الطلبات الملغاة: {{ $cancelledCount }}.

    الإجماليات المالية تستثني الطلبات الملغاة.
    الدفعات المؤكدة قبل خصم المرتجعات والتصحيحات.

</div>

<div class="section-heading">

    كشف الطلبات الإلكترونية — {{ $orders->count() }} طلب

</div>

<table>
    <thead>
        <tr>
            <th style="width:22%">الطلب والتاريخ</th>
            <th style="width:17%">العميل</th>
            <th style="width:11%">الحالة</th>
            <th style="width:17%">طريقة الدفع</th>
            <th style="width:11%">الإجمالي</th>
            <th style="width:11%">المؤكد</th>
            <th style="width:11%">متبقي الفاتورة</th>
        </tr>
    </thead>
    <tbody>
        @foreach($orders as $order)
            @php
                $row=$rows[$order->id];
                $invoice=$row['invoice'];
            @endphp
            <tr>
                <td>
                    {{ $order->order_number }}<br>
                    {{ $order->created_at?->copy()->timezone('Asia/Gaza')->format('d/m/Y H:i') }}
                </td>
                <td>{{ $order->guest_name ?: 'عميل إلكتروني' }}</td>
                <td>
                    {{ $statuses[$val($order->status)] ?? $val($order->status) }}
                    <br>
                    <small>
                        {{ $statuses[$val($order->payment_status)] ?? $val($order->payment_status) }}
                    </small>
                </td>
                <td>
                    @forelse($row['payments'] as $p)
                        {{ $p->name_ar ?: ($p->name ?: 'غير محددة') }}<br>
                        {{ $statuses[$p->status] ?? $p->status }}<br>
                    @empty
                        لا توجد دفعات
                    @endforelse
                </td>
                <td>{{ number_format((float)$order->total_amount,2) }}</td>
                <td>{{ number_format($row['confirmed_gross'],2) }}</td>
                <td>{{ $invoice ? number_format((float)$invoice->remaining_amount,2) : '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if(!empty($filters['order_id']))

    @foreach($orders as $order)

        <h2>تفاصيل الطلب {{ $order->order_number }}</h2>

        <p>
            الهاتف: {{ $order->guest_phone ?: '—' }}<br>
            العنوان: {{ $order->delivery_address ?: '—' }}<br>
            الخدمة: {{ $val($order->restaurant_service_type) }}<br>
            ملاحظات: {{ $order->notes ?: '—' }}
        </p>

        <table>
            <thead>
                <tr>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>سعر الوحدة</th>
                    <th>الخصم</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            {{ $item->product_name }}
                            {{ $item->variant_name_snapshot }}
                            {{ $item->kitchen_notes }}
                        </td>
                        <td>{{ (float)$item->quantity }}</td>
                        <td>{{ $item->unit_price }}</td>
                        <td>{{ $item->discount_amount }}</td>
                        <td>{{ $item->line_total }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p>
            المجموع الفرعي: {{ $order->subtotal }} ₪<br>
            الخصم: {{ $order->discount_amount }} ₪<br>
            الضريبة: {{ $order->tax_amount }} ₪<br>
            الإجمالي: {{ $order->total_amount }} ₪
        </p>

        <h2>تفاصيل الدفع</h2>

        <table>
            <thead>
                <tr><th>الطريقة</th><th>المبلغ</th><th>الحالة</th></tr>
            </thead>
            <tbody>
                @foreach($rows[$order->id]['payments'] as $p)
                    <tr>
                        <td>{{ $p->name_ar ?: $p->name }}</td>
                        <td>{{ $p->amount }}</td>
                        <td>{{ $statuses[$p->status] ?? $p->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

    @endforeach

@endif

<p class="meta">
    جميع المبالغ بالشيكل.
    الدفعات المؤكدة إجمالية قبل المرتجعات والتصحيحات.
    هذا تقرير تشغيلي وليس فاتورة ضريبية أو سند قبض.
</p>

</body>
</html>
