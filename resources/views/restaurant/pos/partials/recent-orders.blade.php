{{-- TISH-THERMAL-REPRINT-V39.3 --}}
        <div id="rbServerOrdersList">
            
            {{-- TISH-ORDER-DETAILS-V39.2 --}}

            @php
                $recentOrders->loadMissing('items.modifiers');
            @endphp

            @forelse($recentOrders as $order)
                @php
                    $statusValue = $order->status instanceof \BackedEnum
                        ? $order->status->value
                        : (string) $order->status;

                    $statusLabel = method_exists($order->status, 'label')
                        ? $order->status->label()
                        : $statusValue;

                    $channel = $salesChannels->firstWhere('id', $order->sales_channel_id);
                    $channelText = strtolower(trim(
                        ($channel?->code ?? '') . ' ' . ($channel?->name ?? '')
                    ));
                @endphp

                <div class="rb-server-order-wrapper">
                <a
                    href="{{ route('orders.show', $order) }}"
                    class="rb-server-order-card"
                    data-server-order
                    data-status="{{ $statusValue }}"
                    data-channel="{{ $channelText }}"
                    data-search="{{ strtolower($order->order_number . ' ' . ($order->customer?->name ?? '') . ' ' . ($order->restaurantTable?->displayName() ?? '')) }}"
                >
                    <div class="rb-server-order-top">
                        <strong>{{ $order->order_number }}</strong>
                        <span>{{ $statusLabel }}</span>
                    </div>
                    <div class="rb-server-order-meta">
                        <span>{{ $order->restaurant_service_type?->label() ?? '—' }}</span>
                        <span>{{ $order->restaurantTable?->displayName() ?? 'بدون طاولة' }}</span>
                        <span class="rb-order-customer-name">{{ $order->customer?->name ?? 'عميل نقدي' }}</span>
                    </div>
                
                    {{-- TISH-POS-DISCOUNT-V2884A --}}
                    <div style="display:grid;gap:4px;margin-top:8px;padding-top:8px;border-top:1px solid var(--rb-border);font-size:.78rem">
                        @if((float) $order->discount_amount > 0 || (float) ($order->channel_discount_amount ?? 0) > 0)
                            <div style="display:flex;justify-content:space-between;gap:8px">
                                <span>المجموع الفرعي</span><bdi>₪{{ number_format((float) $order->subtotal, 2) }}</bdi>
                            </div>
                        @endif
                        @if((float) $order->discount_amount > 0)
                            <div style="display:flex;justify-content:space-between;gap:8px;color:#15803d;font-weight:700">
                                <span>خصم الطلب</span><bdi>₪{{ number_format((float) $order->discount_amount, 2) }}</bdi>
                            </div>
                        @endif
                        @if((float) ($order->channel_discount_amount ?? 0) > 0)
                            <div style="display:flex;justify-content:space-between;gap:8px;color:#15803d">
                                <span>خصم القناة</span><bdi>₪{{ number_format((float) $order->channel_discount_amount, 2) }}</bdi>
                            </div>
                        @endif
                        <div style="display:flex;justify-content:space-between;gap:8px;font-weight:800">
                            <span>الإجمالي النهائي</span><bdi>₪{{ number_format((float) $order->total_amount, 2) }}</bdi>
                        </div>
                    </div>
                </a>

                @php
                    $t392Items = $order->items;

                    $t392Arrival = $order->created_at
                        ?->copy()
                        ->timezone('Asia/Gaza');

                    $t392Qty = static function ($quantity) {
                        return rtrim(
                            rtrim(
                                number_format(
                                    (float) $quantity,
                                    3,
                                    '.',
                                    ''
                                ),
                                '0'
                            ),
                            '.'
                        );
                    };

                    $t392Preview = $t392Items
                        ->take(2)
                        ->map(fn ($item) =>
                            ($item->product_name ?: 'صنف')
                            .' ×'.$t392Qty($item->quantity)
                        )
                        ->implode('، ');

                    $t392Extra = max(
                        0,
                        $t392Items->count()-2
                    );
                @endphp

                <div class="t392-order-info"
                     dir="rtl"
                     style="
                        margin:7px 10px 9px;
                        padding:10px;
                        background:var(--rb-surface,#fff);
                        border:1px solid var(--rb-border,#e9dfe3);
                        border-radius:10px;
                        font-size:12px;
                     ">

                    {{-- Order arrival / creation time --}}

                    <div style="
                        display:flex;
                        align-items:center;
                        justify-content:space-between;
                        gap:8px;
                        padding-bottom:8px;
                        border-bottom:1px solid var(--rb-border,#eee);
                    ">

                        <span style="
                            display:flex;
                            align-items:center;
                            gap:6px;
                            color:#98143c;
                            font-weight:800;
                        ">

                            <svg width="16" height="16"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8"
                                 aria-hidden="true">

                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 7v5l3 2"/>

                            </svg>

                            وقت وصول الطلب

                        </span>

                        <strong style="font-size:12px">

                            @if($t392Arrival)

                                <bdi data-date-format="off">{{ $t392Arrival->format('g:i') }}</bdi>

                                {{ $t392Arrival->format('A') === 'AM'
                                    ? 'صباحًا'
                                    : 'مساءً' }}

                            @else

                                غير محدد

                            @endif

                        </strong>
                    </div>

                    @if($t392Arrival)

                        <div style="
                            font-size:10px;
                            color:#88747d;
                            text-align:left;
                            margin-top:5px;
                        ">
                            <bdi>{{ $t392Arrival->format('d/m/Y') }}</bdi>
                        </div>

                    @endif

                    {{-- Expandable order contents --}}

                    <details class="t392-order-contents"
                             style="margin-top:6px">

                        <summary style="
                            cursor:pointer;
                            color:#98143c;
                            font-weight:800;
                            padding:5px 0;
                            line-height:1.6;
                        ">

                            محتويات الطلب

                            <span style="
                                float:left;
                                font-size:10px;
                                background:#f8edf1;
                                border-radius:6px;
                                padding:2px 7px;
                            ">

                                {{ $t392Items->count() }} أصناف

                            </span>

                        </summary>

                        <div style="
                            display:grid;
                            gap:0;
                            margin-top:7px;
                        ">

                            @forelse($t392Items as $t392Item)

                                <div style="
                                    display:grid;
                                    grid-template-columns:32px minmax(0,1fr) auto;
                                    gap:8px;
                                    align-items:start;
                                    padding:9px 0;
                                    border-bottom:1px solid var(--rb-border,#eee);
                                ">

                                    <span style="
                                        background:#f8edf1;
                                        color:#98143c;
                                        border-radius:6px;
                                        padding:5px 3px;
                                        text-align:center;
                                        font-weight:900;
                                    ">
                                        <bdi>×{{ $t392Qty($t392Item->quantity) }}</bdi>
                                    </span>

                                    <div style="
                                        min-width:0;
                                        overflow-wrap:anywhere;
                                    ">

                                        <strong style="
                                            font-size:12px;
                                            line-height:1.5;
                                        ">

                                            {{ $t392Item->product_name ?: 'صنف' }}

                                        </strong>

                                        @if($t392Item->variant_name_snapshot)

                                            <div style="
                                                color:#88747d;
                                                font-size:11px;
                                                margin-top:3px;
                                            ">

                                                {{ $t392Item->variant_name_snapshot }}

                                            </div>

                                        @endif

                                        @foreach($t392Item->modifiers as $t392Modifier)

                                            <div style="
                                                font-size:11px;
                                                color:#98143c;
                                                margin-top:4px;
                                                line-height:1.5;
                                            ">

                                                + {{ $t392Modifier->modifier_name_snapshot }}

                                                <bdi>×{{ $t392Qty($t392Modifier->quantity) }}</bdi>

                                            </div>

                                        @endforeach

                                        @if($t392Item->kitchen_notes)

                                            <div style="
                                                font-size:11px;
                                                color:#88747d;
                                                margin-top:5px;
                                                white-space:pre-wrap;
                                            ">

                                                ملاحظة: {{ $t392Item->kitchen_notes }}

                                            </div>

                                        @endif

                                    </div>

                                    <bdi style="
                                        color:#98143c;
                                        font-weight:800;
                                        white-space:nowrap;
                                        font-size:11px;
                                    ">

                                        ₪{{ number_format(
                                            (float) $t392Item->line_total,
                                            2
                                        ) }}

                                    </bdi>

                                </div>

                            @empty

                                <small>
                                    لا توجد أصناف مسجلة.
                                </small>

                            @endforelse

                        </div>

                        @if($order->notes)

                            <div style="
                                margin-top:8px;
                                padding:8px;
                                border-radius:7px;
                                background:#f9f3f5;
                                font-size:11px;
                                line-height:1.6;
                                white-space:pre-wrap;
                                overflow-wrap:anywhere;
                            ">

                                <strong>ملاحظات الطلب:</strong>

                                {{ $order->notes }}

                            </div>

                        @endif

                    </details>

                    {{-- Compact preview remains visible --}}

                    <div style="
                        color:#88747d;
                        font-size:11px;
                        line-height:1.7;
                        margin-top:5px;
                        overflow-wrap:anywhere;
                    ">

                        {{ $t392Preview ?: 'لا توجد أصناف مسجلة' }}

                        @if($t392Extra > 0)

                            <strong style="color:#98143c">

                                +{{ $t392Extra }} أخرى

                            </strong>

                        @endif

                    </div>

                </div>


                @php
                    $ticketStates = $order->kitchenTickets->toBase()->map(fn ($ticket) => $ticket->statusValue());
                    $waitingKitchen = $ticketStates->intersect(['queued', 'preparing'])->isNotEmpty();
                    $readyKitchen = $ticketStates->contains('ready');
                @endphp
                <div class="rb-pos-status-actions" data-status-actions>
                    <small data-status-feedback role="status"></small>
                    @if($statusValue === 'draft' && $order->payments->contains(fn ($payment) => $payment->isPendingVerification()))
                        @if($order->order_source === 'restaurant_pos' && auth()->user()->can('payments.verify') && auth()->user()->can('confirm', $order))
                            @foreach($order->payments->filter(fn ($payment) => $payment->isPendingVerification()) as $payment)
                                <div data-legacy-payment style="display:grid;gap:6px;padding:10px;border:1px solid var(--rb-border);border-radius:8px">
                                    <strong>دفعة معلقة — {{ $payment->paymentMethod?->name ?? 'دفع إلكتروني' }}</strong>
                                    <small>المبلغ: ₪{{ number_format((float) $payment->amount, 2) }} | المرجع: {{ $payment->reference_number ?: 'بدون مرجع' }}</small>
                                    <label><input type="checkbox" data-receipt-confirm> أؤكد وصول المبلغ فعليًا</label>
                                    <button type="button" data-pos-status="approve_legacy" data-payment-id="{{ $payment->id }}" data-status-url="{{ route('restaurant.pos.orders.status', $order) }}">اعتماد الدفعة وتأكيد الطلب عند اكتمال الدفع</button>
                                    <details><summary>رفض الدفعة</summary>
                                        <textarea data-reject-reason minlength="8" maxlength="500" placeholder="سبب الرفض"></textarea>
                                        <button type="button" data-pos-status="reject_legacy" data-payment-id="{{ $payment->id }}" data-status-url="{{ route('restaurant.pos.orders.status', $order) }}">تأكيد رفض الدفعة</button>
                                    </details>
                                </div>
                            @endforeach
                        @else
                            <small>بانتظار اعتماد الدفعة من الموظف المخوّل.</small>
                        @endif
                    @elseif($statusValue === 'draft')
                        @can('confirm', $order)
                            <button type="button" data-pos-status="confirm" data-status-url="{{ route('restaurant.pos.orders.status', $order) }}">تأكيد الطلب وإرساله للمطبخ</button>
                        @endcan
                    @elseif($statusValue === 'confirmed')
                        @if($waitingKitchen)
                            <small>قيد التحضير في المطبخ</small>
                        @elseif($readyKitchen)
                            @can('complete', $order)
                                @can('kitchen.ticket.serve')
                                    <button type="button" data-pos-status="serve_complete" data-status-url="{{ route('restaurant.pos.orders.status', $order) }}">تسليم وإكمال الطلب</button>
                                @endcan
                            @endcan
                        @else
                            @can('complete', $order)
                                <button type="button" data-pos-status="complete" data-status-url="{{ route('restaurant.pos.orders.status', $order) }}">إكمال الطلب</button>
                            @endcan
                        @endif
                    @endif
                </div>
                @if($order->order_source === 'restaurant_pos'
                    && $order->restaurant_table_id
                    && in_array($statusValue, ['draft', 'confirmed'], true)
                    && ((int) $order->created_by === (int) auth()->id() || auth()->user()?->can('orders.update')))
                    <button type="button" class="rb-table-transfer-trigger"
                        data-transfer-order="{{ $order->id }}"
                        data-transfer-number="{{ $order->order_number }}"
                        data-transfer-table="{{ $order->restaurant_table_id }}">
                        <span aria-hidden="true">⇄</span> نقل الطلب إلى طاولة أخرى
                    </button>
                @endif


                {{-- TISH-TRANSFER-POLISH-V194 --}}
                @can('payments.record')
                    @if($order->order_source === 'restaurant_pos'
                        && $statusValue !== 'cancelled')
                        @php
                            $transferPaid = $order->payments
                                ->filter(fn ($p) => in_array(
                                    $p->statusValue(),
                                    ['confirmed','corrected','refunded'],true
                                ))
                                ->sum(fn ($p) => max(
                                    0,(float)$p->amount -
                                    (float)$p->refunds->sum('amount')
                                ));

                            $transferPending = $order->payments
                                ->filter(fn ($p) =>
                                    $p->statusValue() === 'pending_verification')
                                ->sum('amount');

                            $transferTotal = (float)$order->total_amount;

                            $transferRemaining = round(max(
                                0,$transferTotal -
                                $transferPaid -
                                $transferPending
                            ),2);
                        @endphp

                        @if($transferRemaining > 0 || $transferPending > 0)
                            <div class="tt-order-balance"
                                data-tish-transfer-summary>

                                <div>
                                    <small>الإجمالي</small>
                                    <strong>₪{{ number_format($transferTotal,2) }}</strong>
                                </div>

                                <div>
                                    <small>المدفوع</small>
                                    <strong style="color:#168044">₪{{ number_format($transferPaid,2) }}</strong>
                                </div>

                                <div>
                                    <small>المتاح للتحصيل</small>
                                    <strong style="color:#a51f17">₪{{ number_format($transferRemaining,2) }}</strong>
                                </div>

                                @if($transferPending > 0)
                                    <small style="grid-column:1/-1;color:#986411">
                                        بانتظار التحقق:
                                        ₪{{ number_format($transferPending,2) }}
                                    </small>
                                @endif
                            </div>
                        @endif

                        @if($transferRemaining > 0)
                            <button type="button"
                                class="rb-btn rb-btn-primary"
                                style="width:100%;margin:6px 0"
                                data-tish-transfer="{{ route('restaurant.pos.orders.collect-transfer',$order) }}"
                                data-location="{{ $order->location_id }}">
                                + إضافة دفعة —
                                ₪{{ number_format($transferRemaining,2) }}
                            </button>
                        @endif
                    @endif
                @endcan

                
                {{-- TISH-UNIFIED-EDIT-ENTRY-V1: reopen a saved unpaid order in the cart. --}}
                @can('update',$order)
                    @if($statusValue === 'confirmed'
                        && $order->order_source === 'restaurant_pos'
                        && $order->invoice?->isActive()
                        && $order->payments->isEmpty()
                        && $order->getRawOriginal('payment_arrangement') !== 'complimentary')
                        <button type="button"
                            class="rb-btn rb-btn-primary"
                            style="width:100%;margin:6px 0"
                            data-unified-edit-url="{{ route('restaurant.pos.orders.unified-edit.snapshot',$order) }}"
                            data-unified-edit-order="{{ $order->id }}">
                            تعديل الطلب والكميات
                        </button>
                    @endif
                @endcan

                {{-- TISH-APPEND-V36 --}}
                @can('update',$order)
                    @can('orders.create')
                        @if(
                            $statusValue==='confirmed'
                            && $order->order_source==='restaurant_pos'
                            && $order->invoice
                            && $order->invoice->isActive()
                        )
                            <button type="button"
                                class="rb-btn rb-btn-primary"
                                style="width:100%;margin:6px 0"
                                data-tish-append-url="{{ route('restaurant.pos.orders.append-item',$order) }}">
                                + إضافة صنف لنفس الفاتورة
                            </button>
                        @endif
                    @endcan
                @endcan

                @include('restaurant.pos.partials.refund-card')

{{-- TISH-POS-FOLLOWUP-NOTES-V29127311 --}}
                @if(in_array($statusValue, ['confirmed','completed'], true)
                    && (auth()->user()?->isAdmin() || auth()->user()?->can('restaurant_pos.orders.notes.create')))
                    @can('view', $order)
                        <a class="rb-reprint-link"
                           href="{{ route('orders.show', $order) }}"
                           data-tish-open-notes>
                            + إضافة ملاحظة
                        </a>
                    @endcan
                @endif

                
                {{-- TISH-ORDER-CORRECTION-V39.8 --}}
                @if($order->isRestaurantOrder()
                    && in_array($order->statusValue(), ['confirmed','completed'], true)
                    && auth()->user()
                    && (
                        auth()->user()->isAdmin()
                        || auth()->user()->checkPermissionTo(
                            'restaurant_orders.correct_delivery','web'
                        )
                    ))

                    <a href="{{ route('orders.delivery-correction',$order) }}"
                       target="_blank"
                       rel="noopener"
                       style="display:flex;align-items:center;justify-content:center;gap:7px;padding:11px;margin:5px 10px;border:1px solid #98143c;border-radius:8px;background:#fff0f4;color:#98143c;font-size:12px;font-weight:850;text-decoration:none">

                        <svg width="16" height="16" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="1.8" aria-hidden="true">
                            <path d="M12 20h9M16 4l4 4L8 20H4v-4z"/>
                        </svg>

                        تعديل ومتابعة الطلب

                    </a>

                @endif


                @if($order->invoice && ((int) $order->created_by === (int) auth()->id() || auth()->user()?->can('invoices.view')))
                    <a class="rb-reprint-link" href="{{ route('restaurant.pos.orders.invoice-print', [
                            'order' => $order,
                            'format' => 'thermal',
                            'width' => 80
                        ]) }}"
                       data-pos-print aria-label="إعادة طباعة فاتورة الطلب {{ $order->order_number }}">
                        <span aria-hidden="true">🖨</span> إعادة طباعة الفاتورة
                    </a>
                @endif
                @if($statusValue === 'confirmed' && $order->kitchenTickets->isNotEmpty())
                    @can('cancel', $order)
                        <button type="button" class="rb-queued-cancel-trigger"
                                data-queued-cancel-order="{{ $order->id }}">إلغاء عنصر قبل التحضير</button>
                    @endcan
                @endif
                </div>
            @empty
                <div class="rb-drawer-empty">لا توجد طلبات حديثة.</div>
            @endforelse
        </div>
