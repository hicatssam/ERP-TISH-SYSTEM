{{-- TISH-HOSPITALITY-REPORT-UI-V1 --}}
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TISH — مركز التقارير</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    padding:18px;
    background:#f8f5f6;
    color:#30252a;
    font:13px Tahoma,Arial,sans-serif;
}
.panel,.metric{
    background:#fff;
    border:1px solid #eadfe4;
    border-radius:12px;
    padding:16px;
    margin-bottom:12px;
}
.brand{
    background:linear-gradient(120deg,#72112f,#a31240);
    color:white;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
}
.brand img{
    width:65px;
    max-height:70px;
    object-fit:contain;
    background:#fff;
    border-radius:8px;
    padding:5px;
}
h1{font-size:22px;margin:0 0 8px}
h2{font-size:16px;color:#871235;margin:0 0 14px}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
    gap:10px;
}
.metric strong{
    display:block;
    font-size:25px;
    color:#871235;
    margin-top:10px;
}
.muted{font-size:11px;color:#786970;line-height:1.8}
input{
    display:block;
    width:100%;
    padding:9px;
    margin-top:6px;
    border:1px solid #ded4d9;
    border-radius:7px;
    background:#fff;
    font:inherit;
}
.filters{align-items:end}
button,.btn{
    display:inline-block;
    border:1px solid #a31240;
    background:#a31240;
    color:white;
    text-decoration:none;
    font:inherit;
    padding:11px;
    border-radius:8px;
    cursor:pointer;
    text-align:center;
}
.btn.light{
    color:#871235;
    background:white;
    border-color:#eadfe4;
}
.report-link{
    display:flex;
    flex-direction:column;
    gap:8px;
    padding:15px;
    color:#30252a;
    border:1px solid #eadfe4;
    background:#faf7f8;
    border-radius:10px;
    text-decoration:none;
}
.report-link:hover{
    border-color:#a31240;
    background:#fff;
}
.report-link strong{color:#871235}
table{width:100%;border-collapse:collapse}
th,td{
    padding:12px;
    text-align:right;
    border-bottom:1px solid #eee5e8;
}
th{background:#871235;color:white}
@@media(max-width:600px){
    body{padding:8px}
}
</style>

</head>
<body>

@php
    $actor=auth()->user();

    $can=fn($permission)=>
        \App\Support\PosPermissions::allows(
            $actor,$permission
        );

    $params=[
        'location_id'=>$location->id,
        'from'=>$from,
        'to'=>$to,
    ];

    $links=[
        [
            'name'=>'طلبات QR — PDF',
            'desc'=>'الطلبات وطرق الدفع وحسابات الاستلام',
            'route'=>'restaurant.pos.qr-history',
            'params'=>$params+['embedded'=>1],
            'allowed'=>$can('qr.view')
                && $can('orders.details'),
            'internal'=>true,
        ],
        [
            'name'=>'سجل الطلبات الموحد',
            'desc'=>'الكاشير وQR وأنواع الخدمة',
            'route'=>'restaurant.pos.order-center',
            'params'=>$params,
            'allowed'=>true,
            'internal'=>true,
        ],
        [
            'name'=>'سجل حسابات الضيافة الكاملة',
            'desc'=>'الحسابات المحولة بالكامل إلى ضيافة',
            'route'=>'restaurant.pos.order-center',
            'params'=>$params+[
                'arrangement'=>'complimentary'
            ],
            'allowed'=>true,
            'internal'=>true,
        ],
        [
            'name'=>'سجل جميع حسابات الضيافة',
            'desc'=>'الضيافة الكاملة والجزئية والمختلطة',
            'route'=>'restaurant.pos.order-center',
            'params'=>$params+['hospitality'=>'any'],
            'allowed'=>true,
            'internal'=>true,
        ],
        [
            'name'=>'سجل الضيافة الجزئية',
            'desc'=>'الحسابات التي تحتوي على أصناف مجانية',
            'route'=>'restaurant.pos.order-center',
            'params'=>$params+['hospitality'=>'partial'],
            'allowed'=>true,
            'internal'=>true,
        ],
        [
            'name'=>'الطلبات على الحساب',
            'desc'=>'متابعة الطلبات المؤجلة',
            'route'=>'restaurant.pos.order-center',
            'params'=>$params+[
                'arrangement'=>'on_account'
            ],
            'allowed'=>true,
            'internal'=>true,
        ],
        [
            'name'=>'طرق الدفع وحسابات الاستلام',
            'desc'=>'الدفعات المؤكدة والمعلقة',
            'route'=>'restaurant.pos.finance-center',
            'params'=>$params,
            'allowed'=>
                \App\Http\Controllers\Restaurant\PosFinanceCenterController::allows($actor),
            'internal'=>true,
        ],
        [
            'name'=>'الورديات',
            'desc'=>'تقارير الإغلاق وتسليم الصندوق',
            'route'=>'cash-sessions.index',
            'params'=>['location_id'=>$location->id],
            'allowed'=>$actor->can('cash_sessions.manage'),
            'internal'=>false,
        ],
        [
            'name'=>'تقارير المبيعات والطلبات',
            'desc'=>'التقرير الأصلي المعتمد بالنظام',
            'route'=>'reports.show',
            'params'=>[
                'type'=>'orders',
                'location_id'=>$location->id,
            ],
            'allowed'=>$actor->can('reports.view'),
            'internal'=>false,
        ],
        [
            'name'=>'تقرير الفواتير',
            'desc'=>'الفواتير والبيانات المالية',
            'route'=>'reports.show',
            'params'=>[
                'type'=>'invoices',
                'location_id'=>$location->id,
            ],
            'allowed'=>$actor->can('reports.view')
                && $actor->can('invoices.view'),
            'internal'=>false,
        ],
        [
            'name'=>'المصروفات',
            'desc'=>'سجل المصروفات المعتمد',
            'route'=>'costing.expenses.index',
            'params'=>['location_id'=>$location->id],
            'allowed'=>$actor->can('expenses.view'),
            'internal'=>false,
        ],
        [
            'name'=>'حركات المخزون',
            'desc'=>'الصرف والإضافة والتحويلات',
            'route'=>'inventory.movements',
            'params'=>['location_id'=>$location->id],
            'allowed'=>$actor->can('inventory.view'),
            'internal'=>false,
        ],
    ];

    $serviceLabels=[
        'dine_in'=>'داخل المطعم',
        'takeaway'=>'سفري',
        'delivery'=>'توصيل',
        'outdoor'=>'سيارة',
        'unknown'=>'غير محدد',
    ];
@endphp

<header class="panel brand">

    <div>
        <h1>مركز التقارير الشامل</h1>
        TISH Restaurant — {{ $location->name }}
    </div>

    @if(is_file(public_path('assets/tish-qr-report-logo.png')))
        <img
            src="{{ asset('assets/tish-qr-report-logo.png') }}"
            alt="TISH">
    @endif

</header>

<section class="panel">

    <h2>الفترة الزمنية</h2>

    <form method="GET" class="grid filters">

        <input type="hidden"
            name="location_id"
            value="{{ $location->id }}">

        <label>
            من تاريخ
            <input type="date"
                name="from"
                required
                value="{{ $from }}">
        </label>

        <label>
            إلى تاريخ
            <input type="date"
                name="to"
                required
                value="{{ $to }}">
        </label>

        <button type="submit">عرض الملخص</button>

        <a class="btn light"
            href="{{ route('restaurant.pos.report-center',[
                'location_id'=>$location->id
            ]) }}">
            اليوم
        </a>

    </form>

    <p class="muted">
        نطاق الملخص:
        {{ $branchScope
            ? 'طلبات الفرع المسموح بعرضها'
            : 'الطلبات المسجلة بواسطة المستخدم الحالي فقط' }}.
        أقصى فترة 31 يومًا.
    </p>

</section>

@if($summary!==null)

<div class="grid">

    @foreach([
        [
            'قيمة الطلبات المعتمدة',
            number_format($summary['order_value'],2).' ₪'
        ],
        [
            'عدد الطلبات المعتمدة',
            $summary['approved_count']
        ],
        [
            'قيمة الضيافة',
            number_format($summary['hospitality_value'],2).' ₪'
        ],
        [
            'عدد طلبات الضيافة',
            $summary['hospitality_count']
        ],
        [
            'قيمة الضيافة الكاملة',
            number_format(
                $summary['full_hospitality_value'], 2
            ).' ₪'
        ],
        [
            'عدد حسابات الضيافة الكاملة',
            $summary['full_hospitality_count']
        ],
        [
            'قيمة الضيافة الجزئية',
            number_format(
                $summary['partial_hospitality_value'], 2
            ).' ₪'
        ],
        [
            'عدد حسابات الضيافة الجزئية',
            $summary['partial_hospitality_count']
        ],
        [
            'خصومات الطلبات غير الضيافة',
            number_format($summary['ordinary_discounts'],2).' ₪'
        ],
        [
            'الطلبات الملغاة',
            $summary['cancelled']
        ],
        [
            'المسودات المحفوظة',
            $summary['drafts']
        ],
    ] as [$label,$value])

        <div class="metric">
            {{ $label }}
            <strong>{{ $value }}</strong>
        </div>

    @endforeach

</div>

<section class="panel">

    <h2>الطلبات حسب نوع الخدمة</h2>

    <table>

        <thead>
            <tr>
                <th>الخدمة</th>
                <th>عدد الطلبات</th>
                <th>قيمة الطلبات</th>
            </tr>
        </thead>

        <tbody>

            @forelse($services as $key=>$row)

                <tr>
                    <td>
                        {{ $serviceLabels[$key] ?? $key }}
                    </td>
                    <td>{{ $row['count'] }}</td>
                    <td>
                        {{ number_format($row['value'],2) }} ₪
                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="3">
                        لا توجد طلبات معتمدة في الفترة.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <p class="muted">
        يعتمد الملخص على تاريخ إنشاء الطلب وحالته الحالية.
        قيمة الطلبات ليست صافي التحصيل أو الإيرادات المحاسبية
        بعد المرتجعات. الضيافة معروضة بصورة مستقلة.
        تشمل الضيافة الكاملة قيمة الأصناف المجانية السابقة
        والخصم النهائي للحساب دون تكرار الاحتساب.
    </p>

</section>

@else

<section class="panel">

    تجاوزت الفترة 1000 طلب.
    اختر فترة أقصر لعرض ملخص كامل،
    أو استخدم التقارير الأصلية أدناه.

</section>

@endif

<section class="panel">

    <h2>التقارير والعمليات المتاحة</h2>

    <div class="grid">

        @foreach($links as $link)

            @continue(
                !$link['allowed']
                || !\App\Support\TishCashierMode::opens($actor, $link['route'])
                || !\Illuminate\Support\Facades\Route::has(
                    $link['route']
                )
            )

            <a class="report-link"
                href="{{ route(
                    $link['route'],
                    $link['params']
                ) }}"
                @if(!$link['internal'])
                    target="_blank"
                    rel="noopener"
                @endif>

                <strong>{{ $link['name'] }}</strong>

                <span class="muted">
                    {{ $link['desc'] }}
                </span>

                <span class="muted">
                    {{ $link['internal']
                        ? 'فتح التقرير'
                        : 'فتح الصفحة الأصلية ↗' }}
                </span>

            </a>

        @endforeach

    </div>

    <p class="muted">
        التقارير الأصلية تطبق نطاقها وصلاحياتها وفلاترها
        بصورة مستقلة عن الملخص أعلاه.
    </p>

</section>

</body>
</html>
