        <div id="rbServerOrdersList">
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
                        <span>{{ $order->customer?->name ?? 'عميل نقدي' }}</span>
                    </div>
                </a>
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
                @if($order->invoice && ((int) $order->created_by === (int) auth()->id() || auth()->user()?->can('invoices.view')))
                    <a class="rb-reprint-link" href="{{ route('restaurant.pos.orders.invoice-print', $order) }}"
                       target="_blank" rel="noopener" aria-label="إعادة طباعة فاتورة الطلب {{ $order->order_number }}">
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
