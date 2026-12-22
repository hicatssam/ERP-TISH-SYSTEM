{{-- TISH-HOSPITALITY-HISTORY-UI-V1 --}}
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>مركز الطلبات — TISH</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    padding:20px;
    font-family:Tahoma,Arial,sans-serif;
    background:#f8f5f6;
    color:#30252a;
    font-size:13px;
}
header,.filters,.table-wrap,.pagination{
    background:#fff;
    border:1px solid #eadfe4;
    border-radius:12px;
    padding:16px;
    margin-bottom:12px;
}
h1{margin:0 0 8px;color:#871235;font-size:22px}
.muted{color:#786970;font-size:12px}
.filters{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(145px,1fr));
    gap:12px;
    align-items:end;
}
label{display:block;font-size:12px;font-weight:bold}
input,select{
    display:block;
    width:100%;
    margin-top:6px;
    height:39px;
    border:1px solid #ded4d9;
    border-radius:7px;
    background:#fff;
    padding:7px;
    font:inherit;
    color:inherit;
}
button,.btn{
    border:1px solid #a31240;
    background:#a31240;
    color:#fff;
    padding:10px 12px;
    border-radius:8px;
    text-decoration:none;
    font:inherit;
    cursor:pointer;
    text-align:center;
    display:inline-block;
}
.btn.light{
    background:#fff;
    color:#871235;
    border-color:#eadfe4;
}
.table-wrap{overflow:auto;padding:0}
table{
    border-collapse:collapse;
    width:100%;
    min-width:850px;
}
td,th{
    padding:12px;
    border-bottom:1px solid #eee5e8;
    text-align:right;
    vertical-align:middle;
}
th{
    color:#fff;
    background:#871235;
    position:sticky;
    top:0;
}
tr:nth-child(even){background:#fcf9fa}
.tag{
    display:inline-block;
    border-radius:6px;
    background:#f0e7eb;
    padding:5px 8px;
    font-size:11px;
    font-weight:bold;
}
.tag.completed{background:#e4f4e9;color:#16683b}
.tag.cancelled{background:#fce4e7;color:#a21f30}
.tag.confirmed{background:#fff1d9;color:#805414}
.tag.complimentary{background:#fff0dc;color:#8b4a15}
.money{white-space:nowrap;font-weight:bold}
.pagination{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
}
@@media(max-width:600px){
    body{padding:8px}
    header,.filters{padding:12px}
}
</style>
</head>
<body>

@php
    $sources = [
        'restaurant_pos'=>'الكاشير',
        'customer_menu'=>'QR',
    ];

    $services = [
        'dine_in'=>'داخل المطعم',
        'takeaway'=>'سفري',
        'delivery'=>'توصيل',
        'outdoor'=>'سيارة',
    ];

    $states = [
        'draft'=>'مسودة',
        'confirmed'=>'مؤكد',
        'completed'=>'مكتمل',
        'cancelled'=>'ملغى',
    ];

    $paymentStates = [
        'paid'=>'مسوّى بالكامل',
        'unpaid'=>'غير مدفوع',
        'partially_paid'=>'مدفوع جزئيًا',
        'pending_verification'=>'بانتظار التحقق',
        'refunded'=>'مسترد',
    ];

    $arrangements = [
        'pay_now'=>'دفع فوري',
        'deposit'=>'عربون',
        'partial_payment'=>'دفع جزئي',
        'pay_on_pickup'=>'عند الاستلام',
        'pending_verification'=>'بانتظار التحقق',
        'on_account'=>'على الحساب',
        'complimentary'=>'ضيافة',
    ];

    $filterGroups = [
        'source'=>['مصدر الطلب',$canQr
            ? $sources
            : ['restaurant_pos'=>'الكاشير']],
        'service'=>['نوع الخدمة',$services],
        'status'=>['حالة الطلب',$states],
        'arrangement'=>['ترتيب الدفع',$arrangements],
        'hospitality'=>[
            'نوع الضيافة',
            [
                'any'=>'جميع حسابات الضيافة',
                'full'=>'ضيافة كاملة',
                'partial'=>'ضيافة جزئية',
            ]
        ],
    ];
@endphp

<header>
    <h1>مركز الطلبات الموحد</h1>
    <span class="muted">
        TISH — {{ $location->name }} |
        {{ $orders->total() }} طلب مطابق
    </span>
</header>

<form method="GET" class="filters">

    <input type="hidden"
        name="location_id"
        value="{{ $location->id }}">

    <label>
        البحث
        <input type="search"
            name="q"
            maxlength="100"
            value="{{ $filters['q'] ?? '' }}"
            placeholder="رقم الطلب أو العميل">
    </label>

    @foreach($filterGroups as $key=>$group)

        <label>
            {{ $group[0] }}
            <select name="{{ $key }}">
                <option value="">الكل</option>
                @foreach($group[1] as $value=>$label)
                    <option value="{{ $value }}"
                        @selected(($filters[$key] ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </label>

    @endforeach

    <label>
        من تاريخ
        <input type="date"
            name="from"
            value="{{ $filters['from'] ?? '' }}">
    </label>

    <label>
        إلى تاريخ
        <input type="date"
            name="to"
            value="{{ $filters['to'] ?? '' }}">
    </label>

    <button type="submit">عرض الطلبات</button>

    <a class="btn light"
        href="{{ route('restaurant.pos.order-center',[
            'location_id'=>$location->id
        ]) }}">
        مسح الفلاتر
    </a>

</form>

<div class="table-wrap">

<table>
    <thead>
        <tr>
            <th>رقم الطلب والتاريخ</th>
            <th>العميل</th>
            <th>المصدر والخدمة</th>
            <th>حالة الطلب</th>
            <th>الدفع</th>
            <th>الإجمالي</th>
            <th>التفاصيل</th>
        </tr>
    </thead>

    <tbody>

        @forelse($orders as $order)

            @php
                $status = $order->getRawOriginal('status');
                $arrangement = $order->getRawOriginal('payment_arrangement');
                $paymentStatus = $order->getRawOriginal('payment_status');
                $service = $order->getRawOriginal('restaurant_service_type');
                $table = $tableNames[$order->restaurant_table_id] ?? null;

                $lineHospitality =
                    (float) $order->hospitality_line_value;

                $hospitalityValue = round(
                    $lineHospitality
                    + (
                        $arrangement === 'complimentary'
                        ? (float) $order->discount_amount
                        : 0
                    ),
                    2
                );
            @endphp

            <tr>
                <td>
                    <strong>{{ $order->order_number }}</strong>
                    <div class="muted">
                        {{ $order->created_at?->copy()
                            ->timezone('Asia/Gaza')
                            ->format('d/m/Y H:i') }}
                    </div>
                </td>

                <td>
                    {{ $order->guest_name
                        ?: ($order->customer?->name ?: 'عميل نقدي') }}
                </td>

                <td>
                    <strong>
                        {{ $sources[$order->order_source] ?? '—' }}
                    </strong>
                    <div class="muted">
                        {{ $services[$service] ?? ($service ?: '—') }}
                        @if($table)
                            — {{ $table }}
                        @endif
                    </div>
                </td>

                <td>
                    <span class="tag {{ $status }}">
                        {{ $states[$status] ?? $status }}
                    </span>
                </td>

                <td>

                    <span class="tag {{ $arrangement }}">
                        {{ $arrangements[$arrangement] ?? $arrangement }}
                    </span>

                    <div class="muted">
                        @if($arrangement === 'complimentary')
                            ضيافة دون تحصيل
                        @else
                            {{ $paymentStates[$paymentStatus]
                                ?? $paymentStatus }}
                        @endif
                    </div>

                </td>

                <td class="money">
                    {{ number_format((float)$order->total_amount,2) }} ₪

                    @if($hospitalityValue > 0)
                        <div class="muted">
                            {{ $arrangement === 'complimentary'
                                ? 'ضيافة كاملة'
                                : 'ضيافة جزئية' }}:
                            {{ number_format($hospitalityValue,2) }} ₪
                        </div>
                    @endif
                </td>

                <td>
                    <a class="btn light"
                        href="{{ route('orders.show',$order) }}"
                        target="_blank"
                        rel="noopener">
                        التفاصيل ↗
                    </a>
                </td>

            </tr>

        @empty

            <tr>
                <td colspan="7"
                    style="text-align:center;padding:35px">
                    لا توجد طلبات مطابقة للفلاتر المحددة.
                </td>
            </tr>

        @endforelse

    </tbody>
</table>

</div>

<div class="pagination">

    @if($orders->previousPageUrl())
        <a class="btn light"
            href="{{ $orders->previousPageUrl() }}">
            السابق
        </a>
    @else
        <span></span>
    @endif

    <span>
        صفحة {{ $orders->currentPage() }}
        من {{ $orders->lastPage() }}
    </span>

    @if($orders->nextPageUrl())
        <a class="btn light"
            href="{{ $orders->nextPageUrl() }}">
            التالي
        </a>
    @else
        <span></span>
    @endif

</div>

</body>
</html>
