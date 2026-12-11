@extends(request()->boolean('embedded') ? 'layouts.pos-embedded' : 'layouts.app')

@section('title','سجل طلبات QR')
@section('page-title','سجل طلبات QR')

@section('content')

@php
    $statusNames = [
        'draft'=>'طلب جديد',
        'confirmed'=>'مؤكد',
        'completed'=>'مكتمل',
        'cancelled'=>'ملغى',
        'confirmed_payment'=>'مدفوع',
        'pending_verification'=>'بانتظار التحقق',
        'paid'=>'مدفوع',
        'unpaid'=>'غير مدفوع',
        'partial'=>'مدفوع جزئيًا',
        'rejected'=>'مرفوض',
        'refunded'=>'مسترد',
    ];

    $serviceNames = [
        'dine_in'=>'طلب طاولة',
        'takeaway'=>'استلام من المطعم',
        'delivery'=>'توصيل',
        'outdoor'=>'استلام من السيارة',
    ];

    $value = fn($v) => $v instanceof \BackedEnum
        ? $v->value : (string)$v;

    $params = array_merge(
        $filters,['location_id'=>$location->id]
    );

    $embedded = request()->boolean('embedded');

    $baseParams = ['location_id'=>$location->id];

    if ($embedded) {
        $baseParams['embedded'] = 1;
    }
@endphp

<style>
.qrh{max-width:1500px;margin:auto;direction:rtl}
.qrh *{box-sizing:border-box}
.qrh-header,.qrh-actions{
    display:flex;align-items:center;
    justify-content:space-between;
    gap:10px;flex-wrap:wrap
}
.qrh-header{margin-bottom:20px}
.qrh-card{
    border:1px solid var(--border,#ddd);
    background:var(--surface);
    border-radius:12px;padding:16px;margin-bottom:14px
}
.qrh-filters{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
    gap:12px
}
.qrh label{display:block;font-size:13px;font-weight:700}
.qrh input,.qrh select{width:100%;margin-top:5px}
.qrh-btn{
    display:inline-flex;align-items:center;justify-content:center;
    gap:7px;padding:10px 14px;border-radius:8px;
    text-decoration:none!important;font:inherit;font-size:13px;
    border:1px solid var(--border,#ddd);
    background:var(--surface);color:var(--text);cursor:pointer
}
.qrh-red{background:#a31240!important;color:white!important}
.qrh-scroll{overflow-x:auto}
.qrh-table{
    border-collapse:collapse;width:100%;font-size:13px;
    min-width:680px
}
.qrh-table td,.qrh-table th{
    text-align:start;padding:12px 9px;
    border-bottom:1px solid var(--border,#ddd);
    vertical-align:top
}
.qrh-state{
    display:inline-block;padding:4px 9px;
    background:#8882;border-radius:6px;font-size:12px
}
.qrh-state[data-state="completed"]{background:#16865318;color:#168653}
.qrh-state[data-state="cancelled"]{background:#b91c1c18;color:#b91c1c}
.qrh-state[data-state="draft"]{background:#b7791f18;color:#b7791f}
.qrh-detail{line-height:1.8}
.qrh-detail summary{cursor:pointer;font-weight:800}
.qrh-small{font-size:12px;color:var(--text-muted,#777)}
.qrh-finance{
    display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));
    gap:8px;margin:12px 0
}
.qrh-finance>div{border:1px solid var(--border,#ddd);border-radius:8px;padding:10px}
.qrh-finance b{display:block;font-size:18px}
.qrh-empty{text-align:center;padding:30px}
</style>

<div class="qrh">

    <header class="qrh-header">
        <div>
            <h2>سجل طلبات المنيو الإلكتروني</h2>
            <p class="qrh-small">
                {{ $location->name }} · {{ $orders->total() }} طلب مطابق
            </p>
        </div>

        <div class="qrh-actions">
            @unless($embedded)
                <a class="qrh-btn"
                    href="{{ route('restaurant.pos.index',['location_id'=>$location->id]) }}">
                    العودة إلى الكاشير
                </a>
            @endunless

            @if($canExport)
                <a class="qrh-btn qrh-red"
                    href="{{ route('restaurant.pos.qr-history.pdf',$params) }}">
                    تحميل تقرير PDF
                </a>
            @endif
        </div>
    </header>

    <form class="qrh-card" method="GET"
        action="{{ route('restaurant.pos.qr-history') }}">

        <input type="hidden" name="location_id" value="{{ $location->id }}">

        @if($embedded)
            <input type="hidden" name="embedded" value="1">
        @endif

        <div class="qrh-filters">

            <label>بحث
                <input class="form-input" name="q"
                    placeholder="رقم الطلب، الاسم، الهاتف"
                    value="{{ $filters['q'] ?? '' }}">
            </label>

            <label>من تاريخ
                <input class="form-input" type="date"
                    name="from" value="{{ $filters['from'] ?? '' }}">
            </label>

            <label>إلى تاريخ
                <input class="form-input" type="date"
                    name="to" value="{{ $filters['to'] ?? '' }}">
            </label>

            <label>حالة الطلب
                <select class="form-input" name="status">
                    <option value="">جميع الحالات</option>
                    @foreach(['draft','confirmed','completed','cancelled'] as $state)
                        <option value="{{ $state }}"
                            @selected(($filters['status'] ?? '')===$state)>
                            {{ $statusNames[$state] }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>طريقة الدفع المسجلة
                <select class="form-input" name="method">
                    <option value="">جميع الطرق</option>
                    @foreach($methods as $method)
                        <option value="{{ $method->id }}"
                            @selected((string)($filters['method'] ?? '')===(string)$method->id)>
                            {{ $method->name_ar ?: $method->name }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>حالة الدفع
                <select class="form-input" name="payment_status">
                    <option value="">جميع الحالات</option>
                    @foreach($paymentStatuses as $state)
                        <option value="{{ $state }}"
                            @selected(($filters['payment_status'] ?? '')===$state)>
                            {{ $statusNames[$state] ?? $state }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>نوع الخدمة
                <select class="form-input" name="service">
                    <option value="">جميع الخدمات</option>
                    @foreach($serviceNames as $key=>$name)
                        <option value="{{ $key }}"
                            @selected(($filters['service'] ?? '')===$key)>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </label>

        </div>

        <div class="qrh-actions" style="margin-top:14px">
            <button class="qrh-btn qrh-red" type="submit">بحث وتصفية</button>

            <a class="qrh-btn"
                href="{{ route('restaurant.pos.qr-history',$baseParams) }}">
                مسح الفلاتر
            </a>
        </div>
    </form>

    @forelse($orders as $order)

        @php
            $row=$rows[$order->id];
            $invoice=$row['invoice'];
            $state=$value($order->status);
            $payState=$value($order->payment_status);
        @endphp

        <section class="qrh-card">
            <div class="qrh-header">
                <div>
                    <strong>{{ $order->order_number }}</strong>
                    <span class="qrh-state" data-state="{{ $state }}">
                        {{ $statusNames[$state] ?? $state }}
                    </span>

                    <div class="qrh-small">
                        {{ $order->created_at?->copy()->timezone('Asia/Gaza')->format('d/m/Y H:i') }}
                        · {{ $order->guest_name ?: 'عميل إلكتروني' }}
                        · {{ $order->guest_phone }}
                    </div>
                </div>

                <div class="qrh-actions">
                    <strong style="font-size:20px">
                        {{ number_format((float)$order->total_amount,2) }} ₪
                    </strong>

                    @if($canExport)
                        <a class="qrh-btn qrh-red"
                            href="{{ route('restaurant.pos.qr-history.pdf',['location_id'=>$location->id,'order_id'=>$order->id]) }}">
                            PDF
                        </a>
                    @endif
                </div>
            </div>

            <div>
                {{ $serviceNames[$value($order->restaurant_service_type)] ?? $value($order->restaurant_service_type) }}
                · {{ $statusNames[$payState] ?? $payState }}
                · {{ $row['payments']->pluck('name_ar')->filter()->unique()->implode(' / ') ?: 'راجع تفاصيل الدفع' }}
            </div>

            <div class="qrh-finance">
                <div>
                    <small>إجمالي الطلب</small>
                    <b>{{ number_format((float)$order->total_amount,2) }}</b>
                </div>
                <div>
                    <small>دفعات مؤكدة (إجمالية)</small>
                    <b>{{ number_format($row['confirmed_gross'],2) }}</b>
                </div>
                <div>
                    <small>بانتظار التحقق</small>
                    <b>{{ number_format($row['pending'],2) }}</b>
                </div>
                <div>
                    <small>المتبقي حسب الفاتورة</small>
                    <b>{{ $invoice ? number_format((float)$invoice->remaining_amount,2) : '—' }}</b>
                </div>
            </div>

            <details class="qrh-detail">

                <summary>عرض جميع تفاصيل الطلب والدفع</summary>

                <p>العنوان: {{ $order->delivery_address ?: '—' }}</p>
                <p>ملاحظات العميل: {{ $order->notes ?: '—' }}</p>
                <p>ترتيب الدفع: {{ $value($order->payment_arrangement) }}</p>
                <p>رقم الفاتورة: {{ $invoice->invoice_number ?? 'لم تصدر فاتورة فعالة' }}</p>

                <div class="qrh-scroll">
                    <table class="qrh-table">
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
                                        @if($item->kitchen_notes)
                                            <div class="qrh-small">{{ $item->kitchen_notes }}</div>
                                        @endif
                                    </td>
                                    <td>{{ (float)$item->quantity }}</td>
                                    <td>{{ $item->unit_price }}</td>
                                    <td>{{ $item->discount_amount }}</td>
                                    <td>{{ $item->line_total }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h4>المدفوعات المسجلة</h4>

                <div class="qrh-scroll">
                    <table class="qrh-table">
                        <thead>
                            <tr>
                                <th>طريقة الدفع</th>
                                <th>المبلغ</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($row['payments'] as $payment)
                                <tr>
                                    <td>{{ $payment->name_ar ?: ($payment->name ?: 'طريقة غير محددة') }}</td>
                                    <td>{{ number_format((float)$payment->amount,2) }} ₪</td>
                                    <td>{{ $payment->status==='confirmed' ? 'مؤكدة' : ($statusNames[$payment->status] ?? $payment->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3">لا توجد دفعات مسجلة لهذا الطلب حتى الآن.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="qrh-small">
                    الدفعات المؤكدة الإجمالية لا تخصم منها المرتجعات والتصحيحات.
                    مبالغ الفاتورة معروضة كما هي محفوظة في النظام.
                </p>

                <a class="qrh-btn"
                    href="{{ route('orders.show',$order) }}"
                    target="_blank" rel="noopener">
                    فتح الطلب الأصلي والإجراءات المالية
                </a>

            </details>
        </section>

    @empty

        <div class="qrh-card qrh-empty">لا توجد طلبات مطابقة للفلاتر.</div>

    @endforelse

    @if($embedded)

        <nav class="qrh-pagination" aria-label="صفحات الطلبات">

            @if($orders->previousPageUrl())
                <a class="qrh-btn"
                    href="{{ $orders->previousPageUrl() }}">
                    الصفحة السابقة
                </a>
            @endif

            <span>
                صفحة {{ $orders->currentPage() }}
                من {{ $orders->lastPage() }}
            </span>

            @if($orders->nextPageUrl())
                <a class="qrh-btn"
                    href="{{ $orders->nextPageUrl() }}">
                    الصفحة التالية
                </a>
            @endif

        </nav>

    @else

        {{ $orders->links() }}

    @endif

</div>

@endsection
