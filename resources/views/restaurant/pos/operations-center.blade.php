<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>TISH — المراقبة التشغيلية</title>
<style>
*{box-sizing:border-box}
body{
    margin:0;
    padding:18px;
    background:#f8f5f6;
    color:#30252a;
    font:13px Tahoma,Arial,sans-serif;
}
.panel{
    padding:15px;
    background:white;
    border:1px solid #eadfe4;
    border-radius:12px;
    margin-bottom:12px;
}
h1,h2{color:#871235;margin:0 0 12px}
h1{font-size:22px}
h2{font-size:16px}
.muted{font-size:11px;color:#786970;line-height:1.8}
.grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(145px,1fr));
    gap:10px;
    margin-bottom:12px;
}
.metric{
    background:white;
    padding:16px;
    border:1px solid #eadfe4;
    border-radius:12px;
}
.metric strong{
    display:block;
    margin-top:9px;
    color:#871235;
    font-size:27px;
}
.toolbar{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    flex-wrap:wrap;
}
.btn{
    border:1px solid #a31240;
    border-radius:8px;
    padding:10px 12px;
    color:#871235;
    background:#fff;
    text-decoration:none;
    cursor:pointer;
    font:inherit;
}
.table-wrap{overflow:auto}
table{
    width:100%;
    border-collapse:collapse;
    min-width:620px;
}
td,th{
    padding:11px;
    border-bottom:1px solid #eee5e8;
    text-align:right;
}
th{background:#871235;color:white}
tr:nth-child(even){background:#fcf9fa}
.tag{
    display:inline-block;
    border-radius:6px;
    padding:5px 8px;
    background:#f0e7eb;
    margin:2px;
}
.warning{color:#a21f30;font-weight:bold}
.age-track{
    height:5px;
    background:#eee5e8;
    border-radius:5px;
    overflow:hidden;
    margin-top:6px;
    max-width:130px;
}
.age-fill{height:100%;background:#a31240}
@@media(max-width:600px){
    body{padding:8px}
}
</style>
</head>
<body>

@php
    $services=[
        'dine_in'=>'داخل المطعم',
        'takeaway'=>'سفري',
        'delivery'=>'توصيل',
        'outdoor'=>'سيارة',
    ];

    $states=[
        'pending'=>'بانتظار التحضير',
        'queued'=>'في الانتظار',
        'preparing'=>'قيد التحضير',
        'in_progress'=>'قيد التنفيذ',
        'ready'=>'جاهز',
        'served'=>'تم التسليم',
        'completed'=>'مكتمل',
        'cancelled'=>'ملغى',
    ];
@endphp

<header class="panel toolbar">

    <div>
        <h1>المراقبة التشغيلية</h1>

        <span class="muted">
            TISH — {{ $location->name }}
            | آخر تحديث:
            {{ $now->timezone('Asia/Gaza')->format('H:i:s') }}
        </span>
    </div>

    <button type="button"
        class="btn"
        id="refreshOperations">
        تحديث الآن
    </button>

</header>

<div class="grid">

    @if($canKitchen)

        <div class="metric">
            الطلبات المؤكدة المعروضة بالمطبخ
            <strong>{{ $kitchen->count() }}</strong>
        </div>

        <div class="metric">
            طلبات تحتاج مراجعة الوقت
            <strong>
                {{ $kitchen->where('review',true)->count() }}
            </strong>
        </div>

    @endif

    @if($canStock)

        <div class="metric">
            تنبيهات المخزون المباشر المعروضة
            <strong>{{ $stock->count() }}</strong>
        </div>

    @endif

</div>

@if($canKitchen)

<section class="panel">

    <div class="toolbar">

        <h2>متابعة طلبات المطبخ</h2>

        @if(\App\Support\TishCashierMode::opens(auth()->user(), 'kitchen.tickets.index'))
        <a class="btn"
            href="{{ route('kitchen.tickets.index',[
                'location_id'=>$location->id
            ]) }}"
            target="_blank" rel="noopener">
            إدارة المطبخ ↗
        </a>
        @endif

    </div>

    <p class="muted">
        يعرض أقدم 50 طلبًا مؤكدًا لها تذاكر مطبخ.
        التنبيه عند مرور {{ $reviewMinutes }} دقيقة
        على الإرسال مع بقاء تذكرة قيد الانتظار أو التحضير.
        هذا مؤشر متابعة وليس حكمًا على زمن التحضير الفعلي.
    </p>

    <div class="table-wrap">

        <table>
        <thead>
            <tr>
                <th>رقم الطلب</th>
                <th>الخدمة</th>
                <th>حالة تذاكر المطبخ</th>
                <th>منذ الإرسال</th>
                <th>المتابعة</th>
                <th>التفاصيل</th>
            </tr>
        </thead>
        <tbody>

        @forelse($kitchen as $row)

            <tr>

                <td>
                    <strong>{{ $row['number'] }}</strong>
                    <div class="muted">
                        {{ $row['source']==='customer_menu'
                            ? 'QR' : 'الكاشير' }}
                    </div>
                </td>

                <td>
                    {{ $services[$row['service']]
                        ?? $row['service'] }}
                </td>

                <td>
                    @foreach($row['states'] as $state)
                        <span class="tag">
                            {{ $states[$state] ?? $state }}
                        </span>
                    @endforeach
                </td>

                <td>

                    @if($row['age']!==null)

                        {{ $row['age'] }} دقيقة

                        <div class="age-track">
                            <div class="age-fill"
                                style="width:{{ min(
                                    100,
                                    $row['age']/$reviewMinutes*100
                                ) }}%">
                            </div>
                        </div>

                    @else
                        —
                    @endif

                </td>

                <td>

                    @if($row['review'])
                        <span class="warning">
                            يحتاج متابعة
                        </span>
                    @else
                        —
                    @endif

                </td>

                <td>
                    <a class="btn"
                        href="{{ route('orders.show',$row['id']) }}"
                        target="_blank" rel="noopener">
                        فتح الطلب
                    </a>
                </td>

            </tr>

        @empty

            <tr>
                <td colspan="6" style="text-align:center">
                    لا توجد طلبات مؤكدة مرتبطة بتذاكر مطبخ.
                </td>
            </tr>

        @endforelse

        </tbody>
        </table>

    </div>

</section>

@endif

@if($canStock)

<section class="panel">

    <div class="toolbar">

        <h2>تنبيهات المخزون المباشر</h2>

        @if(\App\Support\TishCashierMode::opens(auth()->user(), 'inventory.index'))
        <a class="btn"
            href="{{ route('inventory.index',[
                'location_id'=>$location->id
            ]) }}"
            target="_blank" rel="noopener">
            إدارة المخزون ↗
        </a>
        @endif

    </div>

    <p class="muted">
        الأصناف المضبوطة على الخصم المباشر فقط،
        بكميات مسجلة لا تتجاوز {{ $lowStockLimit }}
        أو دون سجل مخزون.
        الكمية المسجلة ليست بالضرورة الكمية الصالحة للبيع.
    </p>

    <div class="table-wrap">

        <table>
        <thead>
            <tr>
                <th>الصنف</th>
                <th>الكمية المسجلة</th>
                <th>المحجوز</th>
                <th>التالف</th>
                <th>التنبيه</th>
            </tr>
        </thead>
        <tbody>

        @forelse($stock as $item)

            <tr>

                <td>
                    <strong>
                        {{ $item->name_ar ?: $item->name }}
                    </strong>
                </td>

                <td>
                    {{ $item->quantity===null
                        ? '—'
                        : number_format((float)$item->quantity,3) }}
                </td>

                <td>
                    {{ $item->reserved_quantity===null
                        ? '—'
                        : number_format((float)$item->reserved_quantity,3) }}
                </td>

                <td>
                    {{ $item->damaged_quantity===null
                        ? '—'
                        : number_format((float)$item->damaged_quantity,3) }}
                </td>

                <td class="warning">

                    @if($item->quantity===null)
                        لا يوجد سجل مخزون
                    @elseif((float)$item->quantity<=0)
                        الكمية المسجلة صفر أو أقل
                    @else
                        كمية منخفضة
                    @endif

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="5" style="text-align:center">
                    لا توجد تنبيهات ضمن الأصناف المشمولة.
                </td>
            </tr>

        @endforelse

        </tbody>
        </table>

    </div>

</section>

@endif

<script>
document.getElementById('refreshOperations')
    .addEventListener('click',()=>location.reload());

setInterval(()=>{
    if(document.visibilityState==='visible'){
        location.reload();
    }
},30000);
</script>

</body>
</html>
