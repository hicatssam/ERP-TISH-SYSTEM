{{-- TISH-POS-INLINE-REFUND-V291274381 --}}

@can('payments.refund')
    @can('view',$order)

        @if(
            \App\Support\TishCashierMode::opens(auth()->user(), 'payments.refund')
            && \App\Support\PosPermissions::allows(
                auth()->user(),'orders.details'
            )
            && in_array($order->order_source,[
                'restaurant_pos','customer_menu'
            ],true)
            && (
                $order->order_source !== 'customer_menu'
                || \App\Support\PosPermissions::allows(
                    auth()->user(),'qr.view'
                )
            )
            && (
                auth()->user()->isAdmin()
                || (int)(auth()->user()->primaryLocation()?->id ?? 0)
                    === (int)$order->location_id
            )
        )

            @foreach($order->payments as $rfPayment)

                @continue(
                    $rfPayment->orderTypeValue() !== 'order'
                    || (int)$rfPayment->order_id !== (int)$order->id
                    || (int)$rfPayment->location_id !== (int)$order->location_id
                    || $rfPayment->paymentMethod?->isSalesChannel()
                )

                @can('view',$rfPayment)

                    @php
                        $rfHistory = $rfPayment->refunds;
                        $rfUsed = round((float)$rfHistory->sum('amount'),2);
                        $rfAvailable = round(max(
                            0,(float)$rfPayment->amount-$rfUsed
                        ),2);
                    @endphp

                    @if(
                        $rfAvailable > 0
                        && in_array($rfPayment->statusValue(),[
                            'confirmed','corrected'
                        ],true)
                        && $order->getRawOriginal('payment_arrangement')
                            !== 'complimentary'
                    )

                        @can('refund',$rfPayment)

                            <div class="tir-entry">

                                <small>
                                    {{ $rfPayment->paymentMethod?->name_ar
                                        ?: $rfPayment->paymentMethod?->name
                                        ?: 'دفعة' }}
                                    — المتاح للاسترداد:
                                    <bdi>₪{{ number_format($rfAvailable,2) }}</bdi>
                                </small>

                                <button type="button"
                                    class="tir-open"
                                    data-tir-payment="{{ $rfPayment->id }}"
                                    data-tir-location="{{ $order->location_id }}"
                                    data-tir-order="{{ $order->order_number }}"
                                    data-tir-amount="{{ $rfPayment->amount }}"
                                    data-tir-refunded="{{ $rfUsed }}"
                                    data-tir-source="{{ route('orders.show',['order' => $order, 'pos_refund' => $rfPayment->id]) }}"
                                    data-tir-action="{{ route('payments.refund',$rfPayment) }}"
                                    data-tir-status="{{ route('restaurant.pos.refund-status',$rfPayment) }}">

                                    ↶ استرداد مبلغ

                                </button>

                            </div>

                        @endcan

                    @endif

                    @if($rfHistory->isNotEmpty())

                        <details class="tir-history">

                            <summary>
                                الاستردادات السابقة —
                                ₪{{ number_format($rfUsed,2) }}
                            </summary>

                            @foreach($rfHistory->sortByDesc('id') as $rf)

                                <div class="tir-history-row">

                                    <strong>
                                        ₪{{ number_format((float)$rf->amount,2) }}
                                    </strong>

                                    <small>
                                        {{ $rf->processed_at?->copy()
                                            ->timezone('Asia/Gaza')
                                            ->format('d/m/Y H:i') }}
                                    </small>

                                    <p>السبب: {{ $rf->reason }}</p>

                                </div>

                            @endforeach

                        </details>

                    @endif

                @endcan

            @endforeach

        @endif

    @endcan
@endcan
