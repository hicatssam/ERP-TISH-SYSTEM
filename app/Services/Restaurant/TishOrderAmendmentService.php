<?php

namespace App\Services\Restaurant;

use App\Models\Order;
use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use App\Services\Orders\OrderService;
use App\Services\Kitchen\KitchenTicketService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Invoices\InvoiceService;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Requests\Finance\RefundPaymentRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class TishOrderAmendmentService
{
    // TISH-ORDER-AMENDMENT-V39.9

    private function requireCondition(
        bool $condition,
        string $message
    ): void {
        if (!$condition) {
            throw ValidationException::withMessages([
                'amendment' => $message,
            ]);
        }
    }

    private function money($value): float
    {
        return round((float)$value, 2);
    }

    private function sameMoney($a, $b): bool
    {
        return abs(
            $this->money($a) - $this->money($b)
        ) < 0.005;
    }

    /**
     * How this employee can take a served item back from the cashier screen:
     * null when it does not concern them or the kitchen is not done yet.
     */
    public static function returnOptions(Order $order, $actor): ?array
    {
        $status = $order->statusValue();

        if (! $actor || ! $order->isRestaurantOrder()
            || ! in_array($status, ['confirmed', 'completed'], true)
            || ! $order->invoice?->isActive()
            || ! ($actor->isAdmin() || (
                $actor->checkPermissionTo('restaurant_orders.amend', 'web')
                && $actor->checkPermissionTo('restaurant_orders.correct_delivery', 'web')
                && ($actor->can('restaurant_pos.use') || $actor->can('orders.view'))
                && (int) ($actor->primaryLocation()?->id ?? 0) === (int) $order->location_id
            ))) {
            return null;
        }

        $tickets = $order->kitchenTickets;
        if ($tickets->contains(fn ($ticket) => in_array($ticket->statusValue(), ['queued', 'preparing', 'ready'], true))
            || ($status === 'confirmed' && (
                ! $tickets->contains(fn ($ticket) => $ticket->statusValue() === 'served')
                || ! $actor->can('complete', $order)
            ))) {
            return null;
        }

        $blocked = match (true) {
            $order->getRawOriginal('payment_arrangement') === 'complimentary'
                || $order->items->contains(fn ($item) => (bool) $item->is_complimentary)
                => 'على هذا الطلب ضيافة معتمدة، فلا يُرجع منه صنف من هنا.',
            abs((float) $order->total_amount - (float) $order->subtotal) > 0.004
                || abs((float) $order->discount_amount) > 0.004
                => $status === 'confirmed'
                    ? 'على هذا الطلب خصم أو رسوم. أزل الخصم من السلة أولًا ثم أرجع الصنف.'
                    : 'على هذا الطلب خصم أو رسوم، فيحتاج الإرجاع تسوية من المسؤول.',
            $status === 'completed' && $order->completed_at?->copy()->timezone('Asia/Gaza')->toDateString()
                !== now('Asia/Gaza')->toDateString()
                => 'هذا الطلب من يوم سابق، فيحتاج الإرجاع تسوية من المسؤول.',
            default => null,
        };

        return [
            'url' => route('orders.delivery-correction', $order),
            'blocked' => $blocked,
            // Taking an item back closes the order to further additions.
            'completes' => $status === 'confirmed',
            'can_refund' => $actor->isAdmin() || $actor->can('payments.refund'),
            'total' => (float) $order->total_amount,
            'paid' => (float) $order->invoice->paid_amount,
        ];
    }

    public function amend(Request $request, Order $order): Order
    {
        $actor = $request->user();

        abort_unless(
            $actor && (
                $actor->isAdmin()
                || $actor->checkPermissionTo(
                    'restaurant_orders.amend','web'
                )
            ),
            403
        );

        abort_unless(
            $actor->isAdmin()
            || (
                (int)($actor->primaryLocation()?->id ?? 0)
                    === (int)$order->location_id
                && (
                    $actor->can('restaurant_pos.use')
                    || $actor->can('orders.view')
                )
            ),
            403
        );

        $data = $request->validate([
            'amend_item_id' => ['required','integer'],
            'new_quantity' => [
                'required','numeric','min:0',
                'max:999999','decimal:0,3',
            ],
            'expected_quantity' => [
                'required','numeric','gt:0',
            ],
            'expected_total' => [
                'required','numeric','min:0',
            ],
            'amend_reason' => [
                'required','string','min:8','max:500',
            ],
            'amend_preparation' => [
                'required','in:queued,prepared',
            ],
            'amend_confirmed' => ['accepted'],
            'refund_cash_confirmed' => ['nullable','boolean'],
            'complete_order' => ['nullable','boolean'],
            'expected_refund' => ['nullable','numeric','min:0'],
            'amend_key' => ['required','uuid'],
        ]);

        return DB::transaction(function () use (
            $order, $actor, $data, $request
        ) {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless(
                $actor->isAdmin()
                || (int)($actor->primaryLocation()?->id ?? 0)
                    === (int)$locked->location_id,
                403
            );

            $this->requireCondition(
                $locked->isRestaurantOrder()
                && in_array(
                    $locked->statusValue(),
                    ['confirmed','completed'],
                    true
                ),
                'الطلب غير قابل للتعديل بهذه العملية.'
            );

            // Serialize retries by locking the parent order.
            $previousLog = ActivityLog::query()
                ->where('action','restaurant.order.amended')
                ->where('record_type','orders')
                ->where('record_id',$locked->id)
                ->where(
                    'metadata->request_key',
                    $data['amend_key']
                )->first();

            if ($previousLog) {
                $saved = $previousLog->metadata;

                $this->requireCondition(
                    (int)($saved['item_id'] ?? 0)
                        === (int)$data['amend_item_id']
                    && abs(
                        (float)($saved['new_quantity'] ?? -1)
                        - (float)$data['new_quantity']
                    ) < 0.0001
                    && ($saved['reason'] ?? null)
                        === trim($data['amend_reason']),
                    'بيانات المحاولة تغيرت. افتح الطلب مجددًا.'
                );

                return $locked->fresh();
            }

            $items = $locked->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $item = $items->firstWhere(
                'id',(int)$data['amend_item_id']
            );

            $this->requireCondition(
                $item !== null,
                'الصنف غير موجود في الطلب.'
            );

            $oldQty = (float)$item->quantity;
            $newQty = round(
                (float)$data['new_quantity'],3
            );

            $oldTotal = $this->money(
                $locked->total_amount
            );

            $this->requireCondition(
                $oldQty > 0
                && $newQty >= 0
                && $newQty < $oldQty,
                'اختر كمية أقل من الكمية الحالية.'
            );

            $this->requireCondition(
                abs(
                    $oldQty -
                    (float)$data['expected_quantity']
                ) < 0.0001
                && $this->sameMoney(
                    $oldTotal,$data['expected_total']
                ),
                'تغير الطلب. حدّث الصفحة قبل الحفظ.'
            );

            $this->requireCondition(
                $newQty > 0
                || $items->filter(
                    fn($i)=>(float)$i->quantity>0
                )->count() > 1,
                'إلغاء آخر صنف يتطلب عملية إلغاء الطلب كاملًا.'
            );

            $invoice = $locked->invoice()
                ->lockForUpdate()
                ->first();

            $this->requireCondition(
                $invoice && $invoice->isActive(),
                'لا توجد فاتورة نشطة مرتبطة بالطلب.'
            );

            $this->requireCondition(
                $this->sameMoney(
                    $invoice->total_amount,$oldTotal
                )
                && $this->sameMoney(
                    $locked->subtotal,$oldTotal
                )
                && $this->sameMoney(
                    $invoice->subtotal,$oldTotal
                )
                && $this->sameMoney(
                    $locked->discount_amount,0
                )
                && $this->sameMoney(
                    $locked->tax_amount,0
                )
                && $this->sameMoney(
                    $invoice->discount_amount,0
                )
                && $this->sameMoney(
                    $invoice->tax_amount,0
                )
                && $this->sameMoney(
                    $items->sum('line_total'),$oldTotal
                ),
                'الطلب يحتوي على خصومات أو ضرائب أو فروق تحتاج تسوية إدارية.'
            );

            $this->requireCondition(
                !$invoice->customerPaymentAllocations()->exists(),
                'توجد دفعات حساب عميل مرتبطة بالفاتورة. يلزم مراجعتها أولًا.'
            );

            if ($locked->restaurant_table_session_id) {
                $session = $locked->restaurantTableSession;

                $this->requireCondition(
                    $session && $session->isOpen(),
                    'جلسة الطاولة مغلقة؛ يلزم تسوية الحساب إداريًا.'
                );
            }

            $invoiceItems = $invoice->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $linkedLines = $invoiceItems->where(
                'order_item_id',$item->id
            );

            $this->requireCondition(
                $linkedLines->count() === 1
                && $this->sameMoney(
                    $invoiceItems->sum('line_total'),
                    $oldTotal
                ),
                'تعذر مطابقة الصنف مع بند فاتورة فريد.'
            );

            $invoiceItem = $linkedLines->first();

            $this->requireCondition(
                abs(
                    (float)$invoiceItem->quantity - $oldQty
                ) < 0.0001
                && $this->sameMoney(
                    $invoiceItem->line_total,
                    $item->line_total
                )
                && $this->sameMoney(
                    $item->discount_amount,0
                )
                && $this->sameMoney(
                    $invoiceItem->discount_amount,0
                ),
                'توجد فروق في بيانات الصنف والفاتورة.'
            );

            $oldLine = $this->money($item->line_total);

            $newLine = $this->money(
                $oldLine * $newQty / $oldQty
            );

            $reduction = $this->money(
                $oldLine - $newLine
            );

            $newTotal = $this->money(
                $oldTotal - $reduction
            );

            $this->requireCondition(
                $newTotal > 0 && $reduction > 0,
                'يجب أن يبقى إجمالي الطلب موجبًا.'
            );

            $payments = $locked->payments()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $this->requireCondition(
                !$payments->contains(
                    fn($p)=>$p->statusValue()
                        === 'pending_verification'
                ),
                'توجد دفعة بانتظار التحقق.'
            );

            $paid = 0.0;
            $refundable = [];

            foreach ($payments as $payment) {
                if (!in_array(
                    $payment->statusValue(),
                    ['confirmed','corrected','refunded'],
                    true
                )) continue;

                $net = $this->money(max(
                    0,
                    (float)$payment->amount
                    - (float)$payment->refunds()->sum('amount')
                ));

                $paid += $net;

                if ($net > 0) {
                    $refundable[] = [
                        'payment'=>$payment,
                        'net'=>$net,
                    ];
                }
            }

            $paid = $this->money($paid);

            $this->requireCondition(
                $this->sameMoney(
                    $paid,$invoice->paid_amount
                ),
                'صافي المدفوع لا يطابق الفاتورة. راجع التحصيل.'
            );

            $refundAmount = $this->money(max(
                0,$paid-$newTotal
            ));

            $oldCost = $item->cost_total_snapshot;

            $before = [
                'item_id'=>$item->id,
                'product_name'=>$item->product_name,
                'quantity'=>$oldQty,
                'line_total'=>$oldLine,
                'order_total'=>$oldTotal,
                'invoice_total'=>$invoice->total_amount,
                'paid'=>$paid,
                'cost'=>$oldCost,
                'modifiers'=>$item->modifiers()
                    ->get()->toArray(),
            ];

            // ====================================
            // PATH A: unprepared kitchen line.
            // ====================================

            if ($data['amend_preparation'] === 'queued') {

                $this->requireCondition(
                    $locked->statusValue() === 'confirmed'
                    && $newQty === 0.0
                    && $payments->isEmpty(),
                    'قبل التحضير: الإلغاء الكامل متاح للطلب المؤكد دون دفعات.'
                );

                $this->requireCondition(
                    $items->every(
                        fn($i)=>
                            $this->sameMoney(
                                $i->discount_amount,0
                            )
                            && $this->sameMoney(
                                $i->line_total,
                                (float)$i->quantity
                                    * (float)$i->unit_price
                            )
                    ),
                    'توجد بنود سعرية تحتاج مراجعة.'
                );

                $updated = app(
                    KitchenTicketService::class
                )->cancelQueuedLine(
                    $locked,
                    $item->id,
                    trim($data['amend_reason']),
                    $actor,
                    app(OrderService::class)
                );

                $this->requireCondition(
                    $this->sameMoney(
                        $updated->total_amount,$newTotal
                    )
                    && $this->sameMoney(
                        $updated->invoice?->total_amount,
                        $newTotal
                    )
                    && (float)$item->fresh()->quantity === 0.0,
                    'فشل التحقق من تسوية الطلب والفاتورة.'
                );

                $stockAction = 'native_queued_cancellation';

            } else {

                // ====================================
                // PATH B: prepared, completed order.
                // Keep the original physical consumption.
                // ====================================

                // An order the kitchen has fully served is completed by the
                // return itself, once every check below has passed.
                $completing = $locked->statusValue() === 'confirmed'
                    && !empty($data['complete_order'])
                    && $locked->kitchenTickets()
                        ->where('status','served')->exists();

                abort_unless(
                    !$completing || $actor->can('complete',$locked),
                    403
                );

                $this->requireCondition(
                    ($completing || $locked->statusValue() === 'completed')
                    && !$locked->activeKitchenTickets()->exists(),
                    'للصنف المحضّر يلزم أن يكون الطلب مكتملًا وتذاكر المطبخ منتهية.'
                );

                // Prevent accidental historical adjustments.
                $this->requireCondition(
                    $completing || $locked->completed_at
                    && $locked->completed_at->copy()
                        ->timezone('Asia/Gaza')->toDateString()
                    === now('Asia/Gaza')->toDateString(),
                    'تعديل طلب من يوم سابق يحتاج تسوية إدارية منفصلة.'
                );

                // ====================================
                // Native cash refund, only if necessary.
                // ====================================

                if ($refundAmount > 0) {

                    abort_unless(
                        $actor->isAdmin()
                        || $actor->can('payments.refund'),
                        403,
                        'يلزم موظف لديه صلاحية الاسترداد.'
                    );

                    $this->requireCondition(
                        count($refundable) === 1,
                        'الطلب يحتوي على دفعات متعددة؛ يلزم تسوية مالية يدوية.'
                    );

                    $payment = $refundable[0]['payment'];

                    $method = PaymentMethod::query()
                        ->active()
                        ->find($payment->payment_method_id);

                    abort_unless(
                        $actor->can('refund',$payment),
                        403
                    );

                    $this->requireCondition(
                        $method
                        && $method->type === 'cash'
                        && $refundable[0]['net'] >= $refundAmount,
                        'الاسترداد التلقائي هنا متاح لدفعة نقدية واحدة فقط.'
                    );

                    $this->requireCondition(
                        !empty($data['refund_cash_confirmed'])
                        && isset($data['expected_refund'])
                        && $this->sameMoney(
                            $data['expected_refund'],
                            $refundAmount
                        ),
                        'أكد مبلغ الاسترداد النقدي الفعلي: ₪'
                            .number_format($refundAmount,2)
                    );

                    $refundData = [
                        'amount'=>$refundAmount,
                        'payment_method_id'=>$method->id,
                        'reason'=>trim($data['amend_reason']),
                    ];

                    // Use the existing refund implementation.
                    // It retains cash-day and accounting guards.
                    $refundRequest = RefundPaymentRequest::create(
                        '/payments/'.$payment->id.'/refund',
                        'POST',
                        $refundData
                    );

                    $refundRequest->setContainer(app());

                    $refundRequest->setRedirector(
                        app('redirect')
                    );

                    $refundRequest->setUserResolver(
                        fn()=>$actor
                    );

                    $refundRequest->setLaravelSession(
                        $request->session()
                    );

                    $validator = Validator::make(
                        $refundData,
                        $refundRequest->rules()
                    );

                    $validator->validate();

                    $refundRequest->setValidator($validator);

                    app(PaymentController::class)->refund(
                        $refundRequest,$payment
                    );
                }

                // Preserve stock consumption and its costs.
                // Only the commercial quantity is reduced.

                $updates = [
                    'quantity'=>$newQty,
                    'line_total'=>$newLine,
                ];

                if ($item->net_revenue_snapshot !== null) {
                    $updates['net_revenue_snapshot'] = $newLine;
                }

                if (
                    $oldCost !== null
                    && $item->gross_profit_snapshot !== null
                ) {
                    $updates['gross_profit_snapshot'] =
                        $this->money($newLine-(float)$oldCost);
                }

                $item->update($updates);

                foreach ($item->modifiers()->get() as $modifier) {
                    $modifier->update([
                        'total_delta_snapshot'=>$this->money(
                            (float)$modifier->total_delta_snapshot
                                * $newQty / $oldQty
                        ),
                    ]);
                }

                // Retain zero-quantity rows for audit and FK links.
                // Customer print views exclude those rows.

                $invoiceItem->update([
                    'quantity'=>$newQty,
                    'line_total'=>$newLine,
                ]);

                $locked->update([
                    'subtotal'=>$newTotal,
                    'total_amount'=>$newTotal,
                ]);

                $invoice->refresh();

                $invoice->update([
                    'subtotal'=>$newTotal,
                    'total_amount'=>$newTotal,
                ]);

                app(
                    FinancialPostingService::class
                )->saleAdjustment(
                    $invoice->fresh(),
                    $oldTotal,
                    $actor
                );

                $invoice = app(
                    InvoiceService::class
                )->syncPaymentAmounts(
                    $invoice->fresh()
                );

                $expectedPaid = $this->money(
                    $paid-$refundAmount
                );

                $this->requireCondition(
                    $this->sameMoney(
                        $invoice->paid_amount,$expectedPaid
                    )
                    && $this->sameMoney(
                        $invoice->remaining_amount,
                        max(0,$newTotal-$expectedPaid)
                    ),
                    'فشل التحقق من صافي المدفوع والمتبقي.'
                );

                // The refund has just written its own status.
                $locked->refresh();
                $locked->update([
                    'payment_status'=>$expectedPaid <= 0
                        ? 'payment_pending'
                        : (
                            $expectedPaid >= $newTotal
                            ? 'paid'
                            : 'partially_paid'
                        ),
                ]);

                $this->requireCondition(
                    $item->fresh()->cost_total_snapshot
                        === $oldCost,
                    'لا يجوز عكس تكلفة الصنف المحضّر.'
                );

                if ($completing) {
                    app(OrderService::class)->completeOrder(
                        $locked->fresh(),$actor
                    );
                }

                $updated = $locked->fresh();

                $stockAction = 'prepared_cost_retained';
            }

            // This log is mandatory, not best-effort.
            // Failure rolls back the whole amendment.

            ActivityLog::query()->create([
                'user_id'=>$actor->id,
                'action'=>'restaurant.order.amended',
                'module'=>'restaurant',
                'record_type'=>'orders',
                'record_id'=>$locked->id,
                'old_values'=>$before,
                'new_values'=>[
                    'item_id'=>$item->id,
                    'product_name'=>$item->product_name,
                    'quantity'=>$newQty,
                    'line_total'=>$newLine,
                    'order_total'=>$newTotal,
                    'reduction'=>$reduction,
                    'cash_refund'=>$refundAmount,
                ],
                'metadata'=>[
                    'location_id'=>$locked->location_id,
                    'order_number'=>$locked->order_number,
                    'request_key'=>$data['amend_key'],
                    'item_id'=>$item->id,
                    'new_quantity'=>$newQty,
                    'reason'=>trim($data['amend_reason']),
                    'preparation'=>$data['amend_preparation'],
                    'stock_action'=>$stockAction,
                ],
                'ip_address'=>$request->ip(),
                'created_at'=>now(),
            ]);

            return $updated->fresh();
        });
    }
}
