<div data-tish-order-preview dir="rtl">
    @php
        $previewLabel = static function ($value) {
            if (is_object($value) && method_exists($value, 'label')) return $value->label();
            return $value instanceof \BackedEnum ? $value->value : ($value ?: '—');
        };
        $previewMoney = static fn ($amount) => '₪' . number_format((float) $amount, 2);
    @endphp
    <div class="topv-head">
        <div><small>رقم الطلب</small><h2 dir="ltr">{{ $order->order_number }}</h2></div>
        <div class="topv-status"><span>{{ $previewLabel($order->status) }}</span><span>{{ $previewLabel($order->payment_status) }}</span></div>
    </div>
{{-- TISH-POS-PREVIEW-ACTIONS-V2892 --}}
@php
    $topvActor = auth()->user();
    $topvState = $order->statusValue();
    $topvPending = $order->payments->contains(fn ($p) => $p->isPendingVerification());
    $topvArrangement = $order->payment_arrangement instanceof \BackedEnum ? $order->payment_arrangement->value : $order->payment_arrangement;
    $topvPaymentState = $order->payment_status instanceof \BackedEnum ? $order->payment_status->value : $order->payment_status;
    // TISH-POS-PREVIEW-KITCHEN-STATUS-V2923
    $topvTickets = $order->kitchenTickets->toBase()->map(fn ($t) => $t->statusValue());
    $topvWaiting = $topvTickets->intersect(['queued','preparing'])->isNotEmpty();
    $topvReady = $topvTickets->contains('ready');
    $topvCanReview = $topvActor->can('payments.verify') && $order->payments->contains(fn ($p) =>
        $p->isPendingVerification() && $topvActor->can('view', $p) && $topvActor->can('verify', $p));
    $topvCanRefund = $topvActor->can('payments.refund') && $order->payments->contains(fn ($p) =>
        $topvActor->can('view', $p) && $topvActor->can('refund', $p)
        && ($p->location_payment_account_id !== null || in_array((string) $p->paymentMethod?->type, ['bank_transfer','electronic_wallet'], true)));
@endphp
<div class="topv-actions" data-topv-actions>
    @if($order->invoice && $order->isRestaurantOrder() && ((int) $order->created_by === (int) auth()->id() || $topvActor->can('invoices.view')))
        <a class="topv-btn" href="{{ route('restaurant.pos.orders.invoice-print', $order) }}" target="_blank" rel="noopener">طباعة الفاتورة</a>
    @endif
    @if($topvState === 'draft')
        @can('update', $order)
            <button type="button" class="topv-btn" data-topv-manage="{{ route('orders.edit', $order) }}">تعديل الطلب</button>
        @endcan
    @endif
    @if($order->isRestaurantOrder() && !$topvPending && $topvState === 'draft' && (!in_array($topvArrangement,['pay_now','pending_verification'],true) || $topvPaymentState === 'paid'))
        @can('confirm', $order)
            <button type="button" class="topv-btn topv-primary" data-topv-status="confirm" data-topv-url="{{ route('restaurant.pos.orders.status', $order) }}" data-topv-token="{{ csrf_token() }}">تأكيد الطلب وإرساله للمطبخ</button>
        @endcan
    @endif
    @if($order->isRestaurantOrder() && !$topvPending && $topvState === 'confirmed' && !$topvWaiting)
        @can('complete', $order)
            @if($topvReady)
                @can('kitchen.ticket.serve')
                    <button type="button" class="topv-btn topv-primary" data-topv-status="serve_complete" data-topv-url="{{ route('restaurant.pos.orders.status', $order) }}" data-topv-token="{{ csrf_token() }}">تسليم وإكمال الطلب</button>
                @endcan
            @else
                <button type="button" class="topv-btn topv-primary" data-topv-status="complete" data-topv-url="{{ route('restaurant.pos.orders.status', $order) }}" data-topv-token="{{ csrf_token() }}">إكمال الطلب</button>
            @endif
        @endcan
    @endif
    @if($topvCanReview && !$order->isCustomerMenuOrder())
        <button type="button" class="topv-btn" data-topv-manage="{{ route('orders.show', $order) }}#tishPosManagePayments">مراجعة واعتماد أو رفض الحوالات</button>
    @endif
    @if($topvCanReview && $order->isCustomerMenuOrder())
        <small>حوالة QR معلقة: استخدم شاشة اعتماد حوالات QR الأصلية للمطابقة والتحقق.</small>
    @endif
    @if(\App\Http\Controllers\Restaurant\OrderSalesChannelController::offers($order, $topvActor))
        <button type="button" class="topv-btn" data-topv-manage="{{ route('orders.show', $order) }}#order-sales-channel">تغيير قناة البيع</button>
    @endif
    @if($topvCanRefund)
        <button type="button" class="topv-btn" data-topv-manage="{{ route('orders.show', $order) }}#tishPosManagePayments">استرداد حوالة</button>
    @endif
</div>
    <div class="topv-meta">
        <div><small>العميل</small><strong>{{ $order->customer?->name ?: ($order->guest_name ?: 'عميل نقدي') }}</strong></div>
        <div><small>الفرع</small><strong>{{ $order->location?->name ?? '—' }}</strong></div>
        <div><small>نوع الخدمة</small><strong>{{ $previewLabel($order->restaurant_service_type) }}</strong></div>
        @if($order->restaurantTable)
            <div><small>الطاولة</small><strong>{{ $order->restaurantTable->displayName() }}</strong></div>
        @endif
        @if($order->invoice)
            <div><small>الفاتورة</small><strong>{{ $order->invoice->invoice_number }}</strong></div>
        @endif
        @if($order->salesChannel)
            <div><small>قناة البيع</small><strong>{{ $order->salesChannel->name }}</strong></div>
            @if($order->sales_channel_reference)<div><small>رقم الطلب عند القناة</small><strong><bdi>{{ $order->sales_channel_reference }}</bdi></strong></div>@endif
        @endif
    </div>
    @if(filled($order->notes))
        <div class="topv-note"><strong>ملاحظات الطلب</strong><div>{{ $order->notes }}</div></div>
    @endif
    <h3>أصناف الطلب</h3>
    <div class="topv-table-wrap">
        <table class="topv-table">
            <thead><tr><th>الصنف</th><th>الكمية</th><th>سعر الوحدة</th><th>الإجمالي</th></tr></thead>
            <tbody>
            
{{-- TISH-ORDER-RECEIPT-V7 --}}

@forelse($order->items as $item)

    @php
        $receiptQty = (float) $item->quantity;

        $receiptAddonUnit = (float) $item->modifiers
            ->sum('total_delta_snapshot');

        $receiptBaseUnit = round(
            (float) $item->unit_price - $receiptAddonUnit, 2
        );

        $receiptBaseLine = round(
            (float) $item->line_total
            - ($receiptAddonUnit * $receiptQty), 2
        );

        $receiptFormatQty = static fn ($qty) =>
            rtrim(rtrim(number_format(
                (float) $qty, 3, '.', ''
            ), '0'), '.');
    @endphp

    <tr class="tish-v7-main-row">
        <td>
            <strong>
                {{ $item->product_name
                    ?: ($item->product?->name_ar
                    ?: ($item->product?->name ?: 'صنف')) }}
            </strong>

            @if(filled($item->variant_name_snapshot))
                <small>{{ $item->variant_name_snapshot }}</small>
            @endif

            @if(filled($item->kitchen_notes))
                <small>{{ $item->kitchen_notes }}</small>
            @endif

            @if((float)$item->discount_amount > 0)
                <small>
                    خصم الصنف:
                    <bdi>{{ $previewMoney($item->discount_amount) }}</bdi>
                </small>
            @endif
        </td>

        <td>
            <bdi>{{ $receiptFormatQty($receiptQty) }}</bdi>
        </td>

        <td>
            <bdi>{{ $previewMoney($receiptBaseUnit) }}</bdi>
        </td>

        <td>
            <bdi>{{ $previewMoney($receiptBaseLine) }}</bdi>
        </td>
    </tr>

    @foreach($item->modifiers as $addon)

        @php
            $receiptAddonQty =
                (float) $addon->quantity * $receiptQty;

            $receiptAddonLine =
                (float) $addon->total_delta_snapshot * $receiptQty;
        @endphp

        <tr class="tish-v7-addon-row">
            <td>
                + {{ $addon->modifier_name_snapshot }}
            </td>

            <td>
                <bdi>{{ $receiptFormatQty($receiptAddonQty) }}</bdi>
            </td>

            <td>
                <bdi>{{ $previewMoney($addon->price_delta_snapshot) }}</bdi>
            </td>

            <td>
                <bdi>{{ $previewMoney($receiptAddonLine) }}</bdi>
            </td>
        </tr>

    @endforeach

@empty
                <tr><td colspan="4">لا توجد أصناف.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="topv-totals">
        <div><span>المجموع الفرعي</span><bdi>{{ $previewMoney($order->subtotal) }}</bdi></div>
        <div class="topv-discount"><span>خصم الطلب</span><bdi>{{ $previewMoney($order->discount_amount) }}</bdi></div>
        @if((float)($order->channel_discount_amount ?? 0) != 0)
            <div class="topv-discount"><span>خصم قناة البيع</span><bdi>{{ $previewMoney($order->channel_discount_amount) }}</bdi></div>
        @endif
        @if((float)($order->delivery_fee ?? 0) != 0)
            <div><span>رسوم التوصيل</span><bdi>{{ $previewMoney($order->delivery_fee) }}</bdi></div>
        @endif
        @if((float)$order->tax_amount != 0)
            <div><span>الضريبة</span><bdi>{{ $previewMoney($order->tax_amount) }}</bdi></div>
        @endif
        <div class="topv-final"><strong>الإجمالي النهائي</strong><strong><bdi>{{ $previewMoney($order->total_amount) }}</bdi></strong></div>
        @if($order->invoice)
            <div><span>المدفوع حسب الفاتورة</span><bdi>{{ $previewMoney($order->invoice->paid_amount) }}</bdi></div>
            <div><span>المتبقي حسب الفاتورة</span><bdi>{{ $previewMoney($order->invoice->remaining_amount) }}</bdi></div>
        @endif
    </div>
    <h3>الدفعات المسجلة</h3>
    <div class="topv-table-wrap"><table class="topv-table">
        <thead><tr><th>طريقة الدفع</th><th>المبلغ المسجل</th><th>الحالة</th></tr></thead>
        <tbody>
        @forelse($order->payments as $payment)
            <tr><td>{{ $payment->paymentMethod?->name_ar ?: ($payment->paymentMethod?->name ?: '—') }}</td>
                <td><bdi>{{ $previewMoney($payment->amount) }}</bdi></td><td>{{ $previewLabel($payment->status) }}</td></tr>
        @empty
            <tr><td colspan="3">لا توجد دفعات مسجلة.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($order->kitchenTickets->isNotEmpty())
        <h3>حالة المطبخ</h3>
        <div class="topv-meta">
            @foreach($order->kitchenTickets as $ticket)
                <div><small>{{ $ticket->station?->name ?? 'المطبخ' }}</small><strong>{{ $previewLabel($ticket->status) }}</strong></div>
            @endforeach
        </div>
    @endif
</div>
