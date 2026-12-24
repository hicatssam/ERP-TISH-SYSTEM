<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TISH — المركز المالي</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    padding:18px;
    background:#f8f4f6;
    color:#30252a;
    font-family:Tahoma,Arial,sans-serif;
    font-size:13px;
}
header,.panel{
    border:1px solid #eadfe4;
    background:white;
    border-radius:12px;
    padding:16px;
    margin-bottom:12px;
}
h1{color:#871235;font-size:22px;margin:0 0 8px}
h2{color:#871235;font-size:15px;margin:0 0 12px}
.muted{font-size:11px;color:#786970;line-height:1.8}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
    gap:9px;
}
.metric{
    padding:14px;
    border:1px solid #eadfe4;
    border-radius:10px;
    background:#fff;
}
.metric strong{
    display:block;
    margin-top:8px;
    font-size:23px;
    color:#871235;
}
input,select{
    width:100%;
    height:38px;
    margin-top:5px;
    border:1px solid #ded4d9;
    border-radius:7px;
    padding:7px;
    background:white;
    color:inherit;
    font:inherit;
}
label{font-weight:bold}
button,.btn{
    display:inline-block;
    border:1px solid #a31240;
    border-radius:8px;
    background:#a31240;
    color:white;
    text-decoration:none;
    text-align:center;
    padding:10px;
    font:inherit;
    cursor:pointer;
}
.btn.light{
    background:white;
    color:#871235;
    border-color:#eadfe4;
}
.filters{align-items:end}
.table-wrap{overflow:auto;padding:0}
table{
    width:100%;
    min-width:850px;
    border-collapse:collapse;
}
th,td{
    padding:11px;
    text-align:right;
    border-bottom:1px solid #eee5e8;
}
th{background:#871235;color:#fff}
tr:nth-child(even){background:#fcf9fa}
.tag{
    display:inline-block;
    padding:6px;
    border-radius:6px;
    background:#eee5e8;
}
.tag.confirmed{background:#e3f4e8;color:#16683b}
.tag.pending_verification{background:#fff1d9;color:#805414}
.tag.rejected{background:#fbe4e7;color:#a21f30}
.pages{
    display:flex;
    justify-content:space-between;
    align-items:center;
}
@@media(max-width:600px){
    body{padding:8px}
}
</style>
</head>
<body>

@php
    $states=[
        'confirmed'=>'مؤكدة',
        'pending_verification'=>'بانتظار التحقق',
        'rejected'=>'مرفوضة',
        'refunded'=>'مستردة',
        'corrected'=>'مصححة',
    ];

    $orderLink = fn(array $filters=[]) =>
        route('restaurant.pos.order-center',
            array_merge([
                'location_id'=>$location->id
            ],$filters));
@endphp

<header>
    <h1>المركز المالي للكاشير</h1>
    <span class="muted">
        TISH — {{ $location->name }}
    </span>
</header>

<section class="panel">

    <h2>العمليات المالية</h2>

    <div class="grid">

        <a class="btn light"
            href="{{ $orderLink([
                'arrangement'=>'on_account'
            ]) }}">
            الطلبات على الحساب
        </a>

        <a class="btn light"
            href="{{ $orderLink([
                'arrangement'=>'complimentary'
            ]) }}">
            طلبات الضيافة
        </a>

        @if(auth()->user()->can('cash_sessions.manage') && \App\Support\TishCashierMode::opens(auth()->user(), 'cash-sessions.index'))
            <a class="btn light"
                href="{{ route('cash-sessions.index',[
                    'location_id'=>$location->id
                ]) }}"
                target="_blank" rel="noopener">
                إدارة الوردية
            </a>
        @endif

        @if(auth()->user()->can('expenses.view') && \App\Support\TishCashierMode::opens(auth()->user(), 'costing.expenses.index'))
            <a class="btn light"
                href="{{ route('costing.expenses.index',[
                    'location_id'=>$location->id
                ]) }}"
                target="_blank" rel="noopener">
                المصروفات
            </a>
        @endif

        @if(auth()->user()->can('customers.view') && \App\Support\TishCashierMode::opens(auth()->user(), 'customers.index'))
            <a class="btn light"
                href="{{ route('customers.index',[
                    'location_id'=>$location->id
                ]) }}"
                target="_blank" rel="noopener">
                حسابات العملاء
            </a>
        @endif

        @if(auth()->user()->isAdmin())
            <a class="btn light"
                href="{{ route('incoming-bank-transfers.index',[
                    'location_id'=>$location->id
                ]) }}"
                target="_blank" rel="noopener">
                إدارة الحوالات الواردة
            </a>

            <a class="btn light"
                href="{{ route('payments.index',[
                    'location_id'=>$location->id
                ]) }}"
                target="_blank" rel="noopener">
                إدارة الدفعات
            </a>
        @endif

    </div>

</section>

<section class="panel">

    <h2>فلاتر الدفعات</h2>

    <form method="GET" class="grid filters">

        <input type="hidden"
            name="location_id"
            value="{{ $location->id }}">

        <label>
            البحث
            <input type="search" name="q"
                value="{{ $filters['q'] ?? '' }}"
                placeholder="الطلب أو حساب الاستلام">
        </label>

        <label>
            حالة الدفعة
            <select name="status">
                <option value="">الكل</option>

                @foreach($states as $value=>$name)
                    <option value="{{ $value }}"
                        @selected(($filters['status'] ?? '')===$value)>
                        {{ $name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            طريقة الدفع
            <select name="method">
                <option value="">الكل</option>

                @foreach($methods as $method)
                    <option value="{{ $method->id }}"
                        @selected((int)($filters['method'] ?? 0)===(int)$method->id)>
                        {{ $method->name_ar ?: $method->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            حساب الاستلام
            <select name="account">
                <option value="">الكل</option>

                @foreach($accounts as $account)
                    <option value="{{ $account->id }}"
                        @selected((int)($filters['account'] ?? 0)===(int)$account->id)>
                        {{ $account->name }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            مصدر الطلب
            <select name="source">
                <option value="">الكل</option>

                <option value="restaurant_pos"
                    @selected(($filters['source'] ?? '')==='restaurant_pos')>
                    الكاشير
                </option>

                @if($canQr)
                    <option value="customer_menu"
                        @selected(($filters['source'] ?? '')==='customer_menu')>
                        QR
                    </option>
                @endif

            </select>
        </label>

        <label>
            من تاريخ تسجيل الدفعة
            <input type="date" name="from"
                value="{{ $filters['from'] ?? '' }}">
        </label>

        <label>
            إلى تاريخ
            <input type="date" name="to"
                value="{{ $filters['to'] ?? '' }}">
        </label>

        <button type="submit">عرض الدفعات</button>

        <a class="btn light"
            href="{{ route('restaurant.pos.finance-center',[
                'location_id'=>$location->id
            ]) }}">
            مسح الفلاتر
        </a>

    </form>

</section>

<section class="panel">

    <h2>ملخص الدفعات المعروضة في الصفحة</h2>

    <div class="grid">

        <div class="metric">
            عدد الدفعات المعروضة
            <strong>{{ $summary['count'] }}</strong>
        </div>

        <div class="metric">
            إجمالي الدفعات المؤكدة
            <strong>
                {{ number_format($summary['confirmed'],2) }} ₪
            </strong>
        </div>

        <div class="metric">
            بانتظار التحقق
            <strong>
                {{ number_format($summary['pending'],2) }} ₪
            </strong>
        </div>

    </div>

    <p class="muted">
        الإجماليات تخص الصفحة الحالية فقط وتستثني
        الطلبات الملغاة. المبالغ المؤكدة إجمالية قبل
        المرتجعات والتصحيحات وليست رصيد الصندوق.
    </p>

</section>

<section class="panel table-wrap">

<table>
<thead>
<tr>
    <th>الطلب</th>
    <th>تاريخ التسجيل</th>
    <th>المصدر</th>
    <th>طريقة الدفع</th>
    <th>حساب الاستلام</th>
    <th>المبلغ</th>
    <th>حالة الدفعة</th>
    <th>التفاصيل</th>
</tr>
</thead>

<tbody>

@forelse($rows as $row)

<tr>

    <td>
        <strong>{{ $row->order_number }}</strong>

        @if($row->order_status==='cancelled')
            <div class="muted">طلب ملغى</div>
        @endif
    </td>

    <td>
        {{ \Carbon\Carbon::parse(
            $row->created_at,
            config('app.timezone')
        )->timezone('Asia/Gaza')->format('d/m/Y H:i') }}
    </td>

    <td>
        {{ $row->order_source==='customer_menu'
            ? 'QR' : 'الكاشير' }}
    </td>

    <td>
        {{ $row->method_name_ar
            ?: ($row->method_name ?: 'غير مسجلة') }}
    </td>

    <td>
        @if($row->method_type==='cash')
            —
        @else
            <strong>
                {{ $row->account_name ?: 'غير مسجل' }}
            </strong>

            @if($row->holder_name
                && $row->holder_name!==$row->account_name)
                <div class="muted">
                    {{ $row->holder_name }}
                </div>
            @endif
        @endif
    </td>

    <td>
        <strong>
            {{ number_format((float)$row->amount,2) }} ₪
        </strong>
    </td>

    <td>
        <span class="tag {{ $row->status }}">
            {{ $states[$row->status] ?? $row->status }}
        </span>
    </td>

    <td>
        <a class="btn light"
            href="{{ route('orders.show',$row->order_id) }}"
            target="_blank" rel="noopener">
            تفاصيل الطلب
        </a>
    </td>

</tr>

@empty

<tr>
    <td colspan="8"
        style="text-align:center;padding:30px">
        لا توجد دفعات مطابقة.
    </td>
</tr>

@endforelse

</tbody>
</table>

</section>

<div class="panel pages">

    @if($rows->previousPageUrl())
        <a class="btn light"
            href="{{ $rows->previousPageUrl() }}">
            السابق
        </a>
    @else
        <span></span>
    @endif

    <span>
        صفحة {{ $rows->currentPage() }}
        من {{ $rows->lastPage() }}
    </span>

    @if($rows->nextPageUrl())
        <a class="btn light"
            href="{{ $rows->nextPageUrl() }}">
            التالي
        </a>
    @else
        <span></span>
    @endif

</div>

</body>
</html>
