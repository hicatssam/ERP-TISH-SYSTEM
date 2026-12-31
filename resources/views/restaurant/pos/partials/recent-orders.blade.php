{{-- TISH-THERMAL-REPRINT-V39.3 --}}
        <div id="rbServerOrdersList">
            
            {{-- TISH-ORDER-DETAILS-V39.2 --}}

            @php
                if ($recentOrders instanceof \Illuminate\Database\Eloquent\Collection) {
                    $recentOrders->loadMissing('items.modifiers');
                }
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

                @php
                    // Opened in the cart, where items are added, lowered, removed and paid.
                    $opensInCart = \App\Services\Restaurant\PosUnifiedEditService::opensInCart($order, auth()->user());
                    $reducesInCart = $opensInCart && \App\Services\Restaurant\PosUnifiedEditService::reducesInCart($order, auth()->user());
                @endphp
                <div class="rb-server-order-wrapper">
                <a
                    href="{{ route('orders.show', $order) }}"
                    @if($opensInCart)
                        title="فتح الطلب في السلة"
                        data-unified-edit-url="{{ route('restaurant.pos.orders.unified-edit.snapshot',$order) }}"
                        data-unified-edit-order="{{ $order->id }}"
                    @endif
                    class="rb-server-order-card"
                    data-server-order
                    data-status="{{ $statusValue }}"
                    data-channel="{{ $channelText }}"
                    data-search="{{ strtolower($order->order_number . ' ' . ($order->customer?->name ?? '') . ' ' . ($order->restaurantTable?->displayName() ?? '') . ' ' . $order->sales_channel_reference) }}"
                >
                    <div class="rb-server-order-top">
                        <strong>{{ $order->order_number }}</strong>
                        <span>{{ $statusLabel }}</span>
                    </div>
                    <div class="rb-server-order-meta">
                        <span>{{ $order->restaurant_service_type?->label() ?? '—' }}</span>
                        <span>{{ $order->restaurantTable?->displayName() ?? 'بدون طاولة' }}</span>
                        <span class="rb-order-customer-name">{{ $order->customer?->name ?? 'عميل نقدي' }}</span>
                        @if($channel && $channel->type !== \App\Enums\SalesChannelType::Direct)
                            <span>{{ $channel->name }}@if($order->sales_channel_reference) — <bdi>{{ $order->sales_channel_reference }}</bdi>@endif</span>
                        @endif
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
                            <span data-v50966-original-total>الإجمالي النهائي</span><bdi>₪{{ number_format((float) $order->total_amount, 2) }}</bdi>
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
                @if($opensInCart)
                    <button type="button"
                        class="rb-btn rb-btn-primary"
                        style="width:100%;margin:6px 0"
                        data-unified-edit-url="{{ route('restaurant.pos.orders.unified-edit.snapshot',$order) }}"
                        data-unified-edit-order="{{ $order->id }}">
                        فتح في السلة
                    </button>
                @endif

                {{-- TISH-APPEND-V36 --}}
                @can('update',$order)
                    @can('orders.create')
                        @if(
                            ! $opensInCart
                            && $statusValue==='confirmed'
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
                @if(! $opensInCart
                    && $order->isRestaurantOrder()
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


                @if($order->invoice && auth()->user() && \App\Support\PosInvoiceAccess::allows(auth()->user(), $order))
                    <a class="rb-reprint-link" href="{{ route('restaurant.pos.orders.invoice-print', [
                            'order' => $order,
                            'format' => 'thermal',
                            'width' => 80
                        ]) }}"
                       data-pos-print aria-label="إعادة طباعة فاتورة الطلب {{ $order->order_number }}">
                        <span aria-hidden="true">🖨</span> إعادة طباعة الفاتورة
                    </a>
                    <button type="button" class="rb-reprint-link" data-invoice-share="{{ route('restaurant.pos.orders.invoice-print', $order) }}"
                            aria-label="مشاركة فاتورة الطلب {{ $order->order_number }}">مشاركة الفاتورة</button>
                @endif

                @if($order->kitchenTickets->contains(fn ($ticket) => $ticket->statusValue() !== 'cancelled')
                    && auth()->user()
                    && \App\Support\PosPermissions::allows(auth()->user(), 'kitchen.print')
                    && \App\Support\PosInvoiceAccess::allows(auth()->user(), $order))
                    <a class="rb-reprint-link" href="{{ route('restaurant.pos.orders.kitchen-print', [
                            'order' => $order,
                            'format' => 'thermal',
                            'width' => 80
                        ]) }}"
                       data-pos-print aria-label="طباعة فاتورة المطبخ للطلب {{ $order->order_number }}">
                        <span aria-hidden="true">🖨</span> طباعة فاتورة المطبخ
                    </a>
                @endif

                {{-- TISH-POS-CANCEL-V50950 --}}
{{-- TISH-DIRECT-CANCEL-V50965 --}}
                @if(
                    $order->isRestaurantOrder()
                    && in_array(
                        $statusValue,
                        ['draft','confirmed'],
                        true
                    )
                    && auth()->user()?->can('orders.cancel')
                )
                    @can('cancel',$order)

                        <a class="tish-pos-cancel-link" data-tish-direct-cancel="1"
                           href="{{ route('orders.show',[
                               'order'=>$order,
                               'pos_cancel'=>1
                           ]) }}"
                           style="display:flex;
                           align-items:center;
                           justify-content:center;
                           gap:7px;
                           margin:5px 10px;
                           padding:11px;
                           border:1px solid #b42336;
                           border-radius:8px;
                           background:#fff0f2;
                           color:#b42336;
                           font-weight:850;
                           text-decoration:none">

                            <svg width="18" height="18"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="m9 9 6 6m0-6-6 6"/>
                            </svg>

                            إلغاء الطلب بالكامل

                        </a>

                    @endcan
                @endif

                @if(! $reducesInCart && $statusValue === 'confirmed' && $order->kitchenTickets->isNotEmpty())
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


<style id="tish-compact-actions-v50951">

/* TISH-POS-COMPACT-ACTIONS-V50951 */

.tish50951-grid {
    display:grid!important;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:7px;
    padding:7px;
    margin:5px 0;
    direction:rtl;
    align-items:stretch;
    container-type:inline-size;
}

.tish50951-grid > .tish50951-card {
    width:100%!important;
    min-width:0!important;
    max-width:none!important;
    min-height:68px!important;
    height:auto!important;
    margin:0!important;
    padding:8px 4px!important;
    display:flex!important;
    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;
    gap:6px!important;
    border:1px solid #ead1d9!important;
    border-radius:10px!important;
    background:#fcf0f4!important;
    color:#98143c!important;
    font-size:11px!important;
    font-weight:800!important;
    line-height:1.35!important;
    text-align:center!important;
    text-decoration:none!important;
    white-space:normal!important;
    overflow-wrap:anywhere;
    box-sizing:border-box!important;
    transition:background .15s,
        border-color .15s,
        transform .15s;
}

.tish50951-grid > .tish50951-primary {
    background:#98143c!important;
    color:white!important;
    border-color:#98143c!important;
}

.tish50951-grid > .tish50951-danger {
    background:#fff0f0!important;
    color:#b42336!important;
    border-color:#e7b0b0!important;
}

.tish50951-grid > .tish50951-card:hover {
    transform:translateY(-1px);
    border-color:#98143c!important;
    filter:brightness(.97);
}

.tish50951-grid > .tish50951-card:active {
    transform:scale(.97);
}

.tish50951-card svg {
    width:19px!important;
    height:19px!important;
    flex-shrink:0;
}

.tish50951-card[hidden] {
    display:none!important;
}

.tish50951-card:disabled {
    opacity:.5;
    cursor:not-allowed;
}

@container (max-width:290px) {
    .tish50951-grid > .tish50951-card {
        font-size:10px!important;
        min-height:64px!important;
    }
}

@media(max-width:360px) {
    .tish50951-grid {
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(prefers-reduced-motion:reduce) {
    .tish50951-card {
        transition:none!important;
    }
}



/* TISH-POS-UX-V50961 */

.tish50951-grid {
    grid-template-columns:repeat(3,minmax(0,1fr))!important;
    gap:6px!important;
    padding:6px!important;
    margin:3px 0!important;
}

.tish50951-grid > .tish50951-card {
    min-height:54px!important;
    padding:7px 4px!important;
    border-radius:9px!important;
    gap:4px!important;
    box-shadow:none!important;
    font-size:12px!important;
    font-weight:750!important;
}

.tish50951-grid > .tish50951-card svg {
    width:18px!important;
    height:18px!important;
    margin:0!important;
}

.tish50951-grid > .tish50951-card[data-v50961-label] {
    font-size:0!important;
    line-height:0!important;
}

.tish50951-grid > .tish50951-card[data-v50961-label]::after {
    content:attr(data-v50961-label);
    font-size:12px;
    line-height:1.3;
    font-weight:750;
    color:inherit;
    text-align:center;
}

.tish50951-card[data-v50961-kind="print"] > span[aria-hidden="true"],
.tish50951-card[data-v50961-kind="kitchen"] > span[aria-hidden="true"] {
    display:none!important;
}

.tish50951-card[data-v50961-kind="line"] {
    background:#fff8f0!important;
    border-color:#ead9c5!important;
    color:#925820!important;
}

.tish50951-grid > .tish50951-card:hover {
    transform:none!important;
    box-shadow:0 2px 6px #98143c12!important;
}

.tish50951-card:focus-visible {
    outline:2px solid #98143c!important;
    outline-offset:2px;
}

@media(max-width:340px) {
    .tish50951-grid {
        grid-template-columns:repeat(2,minmax(0,1fr))!important;
    }
}



/* TISH-POS-UX-V50962 */

.tish50951-grid {
    display:grid!important;
    grid-template-columns:repeat(6,minmax(0,1fr))!important;
    gap:7px!important;
    padding:7px!important;
    margin:3px 0!important;
    align-items:stretch!important;
}

.tish50951-grid > .tish50951-card {
    grid-column:span 2;
    min-height:64px!important;
    padding:9px 4px!important;
    border-radius:9px!important;
    gap:6px!important;
    box-shadow:none!important;
}

.tish50951-grid > .tish50951-card[data-v50961-label]::after {
    font-size:13px!important;
    line-height:1.35!important;
    font-weight:750!important;
}

.tish50951-grid > .tish50951-card svg {
    width:21px!important;
    height:21px!important;
    flex-shrink:0!important;
}

.tish50951-grid >
.tish50951-card[data-v50961-kind="cancel"],

.tish50951-grid >
.tish50951-card[data-v50961-kind="line"] {
    grid-column:span 3!important;
    min-height:43px!important;
    flex-direction:row!important;
    align-items:center!important;
    justify-content:center!important;
    padding:9px 5px!important;
}

.tish50951-grid >
.tish50951-card[data-v50961-kind="cancel"] {
    background:#fff2f3!important;
    border-color:#e8bfc6!important;
    color:#a92136!important;
}

.tish50951-grid >
.tish50951-card[data-v50961-kind="line"] {
    background:#fffbf5!important;
    border-color:#e8d9bf!important;
    color:#895b24!important;
}

.tish50951-grid >
.tish50951-card[data-v50961-kind="cancel"] svg,

.tish50951-grid >
.tish50951-card[data-v50961-kind="line"] svg {
    width:17px!important;
    height:17px!important;
}

.tish50951-grid:not(
    :has([data-v50961-kind="line"])
) > [data-v50961-kind="cancel"],

.tish50951-grid:not(
    :has([data-v50961-kind="cancel"])
) > [data-v50961-kind="line"] {
    grid-column:1/-1!important;
}

.tish50951-grid > .tish50951-card:hover {
    transform:none!important;
    filter:brightness(.97);
}

.tish50951-card:focus-visible {
    outline:2px solid #98143c!important;
    outline-offset:2px!important;
}

@container (max-width:290px) {
    .tish50951-grid >
    .tish50951-card[data-v50961-label]::after {
        font-size:11px!important;
    }
}



/* TISH-FINAL-ORDER-CARDS-V50964 */

.tish50951-grid {
    grid-template-columns:repeat(6,minmax(0,1fr))!important;
    gap:7px!important;
    padding:8px!important;
    margin:0!important;
    align-items:stretch!important;
}

.tish50951-grid > .tish50951-card {
    grid-column:span 2;
    min-height:62px!important;
    padding:8px 5px!important;
    border-radius:10px!important;
    gap:5px!important;
    box-shadow:none!important;
}

.tish50951-card[data-v50961-kind="complete"] {
    background:#e7f3eb!important;
    color:#185b39!important;
    border-color:#9dbfaa!important;
}

.tish50951-card[data-v50961-kind="complete"]:hover {
    background:#dceee2!important;
}

.tish50951-grid > .tish50951-card svg {
    width:21px!important;
    height:21px!important;
}

.tish50951-grid >
.tish50951-card[data-v50961-label]::after {
    font-size:13px!important;
    font-weight:750!important;
    line-height:1.35!important;
}

.tish50951-grid >
.tish50951-card[data-v50961-kind="cancel"],

.tish50951-grid >
.tish50951-card[data-v50961-kind="line"] {
    grid-column:span 3!important;
    min-height:43px!important;
    flex-direction:row!important;
    padding:8px 5px!important;
}

.tish50951-grid:not(
    :has([data-v50961-kind="line"])
) > [data-v50961-kind="cancel"],

.tish50951-grid:not(
    :has([data-v50961-kind="cancel"])
) > [data-v50961-kind="line"] {
    grid-column:1/-1!important;
}

/* Fill remaining space when fewer actions
   are available for a particular order. */

.tish50951-grid[data-v50964-remainder="1"]
> .tish50951-card[data-v50964-last="1"] {
    grid-column:1/-1;
}

.tish50951-grid[data-v50964-remainder="2"]
> .tish50951-card[data-v50964-last="1"] {
    grid-column:span 3;
}



/* TISH-FINAL-ORDER-UX-V50966 */

.rb-server-order-wrapper {
    margin-bottom:10px!important;
    border-radius:12px!important;
}

.rb-server-order-wrapper
.rb-server-order-card {
    padding:10px 12px!important;
}

.rb-server-order-wrapper
.rb-server-order-top strong {
    font-size:15px!important;
    font-weight:850!important;
}

.rb-server-order-wrapper
.rb-server-order-meta {
    font-size:12px!important;
    gap:6px!important;
}

.rb-server-order-wrapper
.rb-order-customer-name {
    font-size:13px!important;
    font-weight:750!important;
}

.rb-server-order-wrapper
.t392-order-info {
    margin:4px 9px 6px!important;
    padding:8px 10px!important;
    border-radius:8px!important;
    background:#faf7f8!important;
}

.rb-server-order-wrapper
.t392-order-info > div:first-child {
    padding-bottom:5px!important;
}

.tish50951-grid {
    grid-template-columns:repeat(6,minmax(0,1fr))!important;
    gap:6px!important;
    padding:7px!important;
}

.tish50951-grid > .tish50951-card {
    grid-column:span 2;
    min-height:62px!important;
}

.tish50951-grid
[data-v50966-status-container] {
    display:contents!important;
}

.tish50951-grid
[data-v50966-status-container]
[data-status-feedback] {
    grid-column:1/-1!important;
    grid-row:auto;
    padding:7px;
    color:#98143c;
    font-size:12px;
}

.tish50951-grid
[data-v50966-status-container]
[data-status-feedback]:empty {
    display:none!important;
}

.tish50951-grid
[data-v50966-status-container]
.tish50951-card {
    grid-column:span 2;
    min-width:0!important;
    width:100%!important;
    min-height:62px!important;
    margin:0!important;
    padding:8px 5px!important;
    display:flex!important;
    flex-direction:column!important;
    justify-content:center!important;
    align-items:center!important;
    gap:5px!important;
    background:#e7f3eb!important;
    color:#185b39!important;
    border:1px solid #9dbfaa!important;
    border-radius:10px!important;
    font-size:0!important;
    text-align:center!important;
    box-shadow:none!important;
}

.tish50951-grid
[data-v50966-status-container]
.tish50951-card::after {
    content:attr(data-v50961-label);
    color:inherit;
    font-size:13px;
    font-weight:750;
    line-height:1.3;
}

.tish50951-grid
[data-v50966-status-container]
.tish50951-card:disabled {
    opacity:.5!important;
    cursor:not-allowed!important;
}

.tish50951-grid
[data-v50966-status-container]
.tish50951-card svg {
    width:21px!important;
    height:21px!important;
    flex-shrink:0!important;
}

.tish50951-grid
[data-v50966-span="2"] {
    grid-column:span 2!important;
}

.tish50951-grid
[data-v50966-span="3"] {
    grid-column:span 3!important;
}

.tish50951-grid
[data-v50966-span="6"] {
    grid-column:1/-1!important;
}

[data-v50966-duplicate="1"] {
    display:none!important;
}

/* The same compact buttons on every order, whatever its status. */
.rb-server-order-wrapper .tish50951-grid .tish50951-card[data-v50961-kind] {
    min-height:46px!important;
    flex-direction:row!important;
    gap:6px!important;
    padding:8px 5px!important;
}
.rb-server-order-wrapper .tish50951-grid .tish50951-card[data-v50966-span="2"] {
    grid-column:span 2!important;
}
.rb-server-order-wrapper .tish50951-grid .tish50951-card[data-v50966-span="3"] {
    grid-column:span 3!important;
}
.rb-server-order-wrapper .tish50951-grid .tish50951-card:is([data-v50961-kind="open"],[data-v50961-kind="payment"],[data-v50961-kind="append"],[data-v50961-kind="complete"]) {
    order:-1;
}
.rb-server-order-wrapper .tish50951-card[data-v50961-kind="table"] > span {
    display:none!important;
}
.rb-server-order-wrapper .tir-entry {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:8px;
    margin:0 7px 7px;
    padding:6px 10px;
}
.rb-server-order-wrapper .tir-entry small {
    margin:0;
}
.rb-server-order-wrapper .tir-open {
    width:auto;
    flex:0 0 auto;
    font-size:13px;
}

</style>


<script id="tish-compact-actions-js-v50951">
(() => {
    'use strict';

    const icons = {
        open: '<path d="M3 4h2l2 11h11l2-8H6M9 20h.01M17 20h.01"/>',
        complete: '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',

        payment: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M16 15h2"/>',
        append: '<path d="M4 7h16l1 14H3L4 7zM8 7V5a4 4 0 0 1 8 0v2M12 11v6M9 14h6"/>',
        note: '<path d="M4 4h16v12H9l-5 4V4zM9 10h6M12 7v6"/>',
        edit: '<path d="m15 5 4 4M4 20l5-1L20 8l-4-4L5 15l-1 5z"/>',
        print: '<path d="M7 8V3h10v5M7 17H4V9h16v8h-3M7 14h10v7H7z"/>',
        share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4"/>',
        kitchen: '<path d="M7 11a4 4 0 1 1 2-7 4 4 0 0 1 6 0 4 4 0 1 1 2 7v9H7v-9zM7 16h10"/>',
        cancel: '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>',
        line: '<path d="M4 6h9M4 12h7M4 18h7m3-5 6 6m0-6-6 6"/>',
        table: '<path d="M4 8h14l-3-3M20 16H6l3 3"/>',
        both: '<path d="M8 3h9l3 3v11H8zM8 7H4v14h12v-4"/>'
    };
    // The previous invoices show the same pictures on their own buttons.
    window.tishActionIcons = icons;

    function kind(el) {

        if (
            el.textContent.trim()
                .replace(/\s+/g,' ') === 'إكمال الطلب'
        ) {
            return 'complete';
        }


        const text = el.textContent.trim();

        if (el.matches('button[data-unified-edit-url]'))
            return 'open';

        if (el.hasAttribute('data-queued-cancel-order'))
            return 'line';

        if (el.hasAttribute('data-transfer-order'))
            return 'table';

        if (text.includes('إلغاء الطلب بالكامل'))
            return 'cancel';

        if (el.hasAttribute('data-tish-append-url'))
            return 'append';

        if (el.hasAttribute('data-tish-open-notes'))
            return 'note';

        if (text.includes('تعديل ومتابعة الطلب'))
            return 'edit';

        if (el.hasAttribute('data-invoice-share'))
            return 'share';

        if (text.includes('إعادة طباعة الفاتورة'))
            return 'print';

        if (text.includes('طباعة فاتورة المطبخ'))
            return 'kitchen';

        if (text.includes('إضافة دفعة'))
            return 'payment';

        return null;
    }

    function decorate(el, type) {

        const labelsV50961 = {
            open: 'فتح في السلة',
            complete: 'إكمال الطلب',
            payment: 'إضافة دفعة',
            append: 'إضافة صنف',
            note: 'ملاحظة',
            edit: 'تعديل الطلب',
            print: 'طباعة الفاتورة',
            share: 'مشاركة الفاتورة',
            kitchen: 'فاتورة المطبخ',
            cancel: 'إلغاء الطلب',
            line: 'إلغاء عنصر',
            table: 'نقل الطاولة'
        };

        const originalLabelV50961 = el.textContent.trim();

        if (!el.hasAttribute('aria-label')) {
            el.setAttribute(
                'aria-label',
                originalLabelV50961
            );
        }

        el.title = originalLabelV50961;

        el.dataset.v50961Label =
            labelsV50961[type] || originalLabelV50961;

        el.dataset.v50961Kind = type;


        el.classList.add('tish50951-card');

        if (['open', 'payment', 'append'].includes(type))
            el.classList.add('tish50951-primary');

        if (type === 'cancel')
            el.classList.add('tish50951-danger');

        if (!el.querySelector('svg')) {
            const svg = document.createElementNS(
                'http://www.w3.org/2000/svg','svg'
            );

            svg.setAttribute('viewBox','0 0 24 24');
            svg.setAttribute('fill','none');
            svg.setAttribute('stroke','currentColor');
            svg.setAttribute('stroke-width','1.7');
            svg.setAttribute('stroke-linecap','round');
            svg.setAttribute('stroke-linejoin','round');
            svg.setAttribute('aria-hidden','true');
            svg.innerHTML = icons[type];

            el.prepend(svg);
        }
    }

    function compact() {
        const seeds = document.querySelectorAll(
            'button[data-unified-edit-url],'+
            '[data-tish-append-url],'+
            '[data-queued-cancel-order]'
        );

        const parents = new Set();

        // Only this list is arranged here: other cards that open an order lay out their own buttons.
        seeds.forEach(el => {
            if (el.closest('.rb-server-order-wrapper') && !el.closest('.tish50951-grid'))
                parents.add(el.parentElement);
        });

        // Completed, QR and view-only orders have none of those, and get the same buttons.
        document.querySelectorAll('.rb-server-order-wrapper').forEach(wrapper => {
            if (!wrapper.querySelector('.tish50951-grid')) parents.add(wrapper);
        });

        parents.forEach(parent => {
            if (!parent) return;

            const actions = [...parent.children]
                .filter(el =>
                    el.matches('a,button')
                    && !el.hidden
                    && kind(el)
                );

            if (!actions.length || (actions.length < 2 && !parent.matches('.rb-server-order-wrapper'))) return;

            const grid = document.createElement('div');
            grid.className = 'tish50951-grid';

            if(actions[0]&&actions[0].parentNode===parent){try{parent.insertBefore(grid,actions[0]);}catch(e){parent.appendChild(grid);}}else{parent.appendChild(grid);}

            const orderedActionsV50962 = [
                ...['open','payment','append','note',
                    'edit','print','share','kitchen','table','complete']
                    .flatMap(type => actions.filter(
                        el => kind(el) === type
                    )),
                ...actions.filter(el =>
                    !['open','payment','append','note','edit',
                      'print','share','kitchen','table','complete','cancel','line']
                        .includes(kind(el))
                ),
                ...actions.filter(el =>
                    ['cancel','line'].includes(kind(el))
                )
            ];

            orderedActionsV50962.forEach(el => {
                decorate(el,kind(el));
                grid.appendChild(el);
            });

            const normalActionsV50964 =
                orderedActionsV50962.filter(el =>
                    !['cancel','line'].includes(kind(el))
                );

            const remainderV50964 =
                normalActionsV50964.length % 3;

            grid.dataset.v50964Remainder =
                String(remainderV50964);

            if (remainderV50964) {
                normalActionsV50964
                    .slice(-remainderV50964)
                    .forEach(el => {
                        el.dataset.v50964Last='1';
                    });
            }
        });
    }



    // TISH-FINAL-ORDER-UX-V50966

    function finishOrderCardsV50966() {

        document.querySelectorAll(
            '.rb-server-order-wrapper'
        ).forEach(wrapper => {

            const grid = wrapper.querySelector(
                '.tish50951-grid'
            );

            if (!grid) return;

            const status = wrapper.querySelector(
                '[data-status-actions]'
            );

            if (
                status
                && !status.hasAttribute(
                    'data-v50966-status-container'
                )
                && !status.dataset.busy
            ) {

                const children = [...status.children];

                const button = children.find(el =>
                    el.matches(
                        'button[data-pos-status="complete"],'+
                        'button[data-pos-status="serve_complete"]'
                    )
                );

                const feedback = children.find(el =>
                    el.hasAttribute(
                        'data-status-feedback'
                    )
                );

                // Never move verification, kitchen waiting,
                // or unrelated status controls.

                if (
                    button
                    && feedback
                    && children.length === 2
                    && !button.disabled
                    && !button.hidden
                ) {

                    decorate(button,'complete');

                    if (
                        button.dataset.posStatus
                        === 'serve_complete'
                    ) {
                        button.dataset.v50961Label =
                            'تسليم وإكمال';
                    }

                    status.dataset.v50966StatusContainer =
                        '1';

                    const cancellation =
                        [...grid.children].find(el =>
                            ['cancel','line'].includes(
                                el.dataset.v50961Kind
                            )
                        );

                    // Preserve the actual button, its
                    // feedback and original status parent.

                    const _ref=cancellation&&cancellation.parentNode===grid?cancellation:null;try{grid.insertBefore(status,_ref);}catch(e){grid.appendChild(status);}
                }
            }

            // Remove old remainder rules and distribute
            // only actions available for this order.

            delete grid.dataset.v50964Remainder;

            const normal = [];
            const destructive = [];

            [...grid.children].forEach(el => {

                if (
                    el.hasAttribute(
                        'data-v50966-status-container'
                    )
                ) {

                    const button = el.querySelector(
                        '[data-pos-status]'
                    );

                    if (button && !button.hidden) {
                        normal.push(button);
                    }

                } else if (
                    el.classList.contains(
                        'tish50951-card'
                    ) && !el.hidden
                ) {

                    if (
                        ['cancel','line'].includes(
                            el.dataset.v50961Kind
                        )
                    ) {
                        destructive.push(el);
                    } else {
                        normal.push(el);
                    }
                }
            });

            // One size for every order: main actions first, two in a row, the rest three in a row.
            const main = normal.filter(el =>
                ['open','payment','append','complete'].includes(el.dataset.v50961Kind));

            [...normal, ...destructive].forEach(el => {
                delete el.dataset.v50964Last;
                el.dataset.v50966Span = main.length === 2 && main.includes(el) ? '3' : '2';
            });

            // Hide only an identical duplicated total.
            // Keep discounts and orders without a
            // separate payment summary unchanged.

            const label = wrapper.querySelector(
                '[data-v50966-original-total]'
            );

            const totalRow = label?.parentElement;

            if (totalRow) {

                delete totalRow.dataset.v50966Duplicate;

                const amount = totalRow
                    .querySelector('bdi')
                    ?.textContent.trim();

                const normalize = value =>
                    String(value || '')
                        .replace(/[\s,\u200e\u200f]/g,'');

                const duplicate = [...wrapper.querySelectorAll(
                    'span,small'
                )].some(el => {

                    if (
                        totalRow.contains(el)
                        || el.closest('.tish50951-grid')
                        || el.textContent.trim() !== 'الإجمالي'
                    ) return false;

                    const parent = el.parentElement;

                    if (!parent || !amount) return false;

                    const value = [...parent.children]
                        .find(child =>
                            child !== el
                            && normalize(child.textContent)
                                === normalize(amount)
                        );

                    return Boolean(value);
                });

                if (duplicate) {

                    const group = totalRow.parentElement;

                    totalRow.dataset.v50966Duplicate='1';

                    if (
                        group
                        && group.children.length === 1
                    ) {
                        group.dataset.v50966Duplicate='1';
                    }
                }
            }
        });
    }


    let scheduled = false;

    function schedule() {
        if (scheduled) return;

        scheduled = true;

        requestAnimationFrame(() => {
            scheduled = false;
            compact();
            finishOrderCardsV50966();
        });
    }

    function start() {
        compact();
        finishOrderCardsV50966();

        if (!window.tish50951Observer) {
            window.tish50951Observer =
                new MutationObserver(schedule);

            window.tish50951Observer.observe(
                document.body,
                {childList:true,subtree:true}
            );
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',start,{once:true}
        );
    } else {
        start();
    }
})();
</script>

