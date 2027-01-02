<?php

namespace App\Services\Restaurant;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PosUnifiedEditService
{
    // TISH-UNIFIED-EDIT-V1

    /**
     * An unpaid, confirmed cashier order is reopened in the cart itself.
     * Anything already paid, on account or complimentary keeps its own screens.
     */
    public static function opensInCart(Order $order, ?User $actor): bool
    {
        return $actor !== null
            && $order->order_source === 'restaurant_pos'
            && $order->statusValue() === 'confirmed'
            && ! in_array($order->getRawOriginal('payment_arrangement'), ['complimentary', 'on_account'], true)
            && (bool) $order->invoice?->isActive()
            && (float) $order->invoice->paid_amount <= 0.004
            && $order->payments->isEmpty()
            && ! $order->items->contains(fn ($item) => (bool) $item->is_complimentary)
            && $actor->can('view', $order)
            && $actor->can('update', $order)
            && \App\Support\TishPosNegativeStock::order($order, $actor);
    }

    /** Lines the kitchen has not started can then be taken off in the cart. */
    public static function reducesInCart(Order $order, User $actor): bool
    {
        return $actor->isAdmin() || (
            $actor->can('cancel', $order)
            && $actor->checkPermissionTo('restaurant_pos.kitchen.cancel_line', 'web')
            && $actor->checkPermissionTo('restaurant_pos.cancellation.restore', 'web')
        );
    }

    private function requireCondition(
        bool $condition,
        string $message
    ): void {
        if (!$condition) {
            throw ValidationException::withMessages([
                'order' => $message,
            ]);
        }
    }

    private function authorize(
        Order $order,
        User $actor
    ): void {
        abort_unless(
            $actor->can('restaurant_pos.use')
            && $actor->can('view', $order)
            && $actor->can('update', $order)
            && \App\Support\TishPosNegativeStock::order(
                $order,
                $actor
            ),
            403
        );

        $this->requireCondition(
            $order->isRestaurantOrder()
            && $order->statusValue() === 'confirmed',
            'الطلب غير متاح للتعديل المباشر.'
        );
    }

    public function snapshot(
        Order $order,
        User $actor
    ): array {
        return DB::transaction(function () use (
            $order,
            $actor
        ): array {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $this->authorize($locked, $actor);

            $invoice = $locked->invoice()
                ->lockForUpdate()
                ->first();

            $this->requireCondition(
                $invoice !== null && $invoice->isActive(),
                'لا توجد فاتورة نشطة مرتبطة بالطلب.'
            );

            $items = $locked->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $payments = $locked->payments()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $tickets = $locked->kitchenTickets()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $hasHospitality =
                $locked->getRawOriginal(
                    'payment_arrangement'
                ) === 'complimentary'
                || $items->contains(
                    fn ($item) => $item->is_complimentary
                );

            $hasPayments =
                $payments->isNotEmpty()
                || (float) $invoice->paid_amount > 0.004;

            $hasAllocations = $invoice
                ->customerPaymentAllocations()
                ->exists();

            $canReduce = self::reducesInCart($locked, $actor);

            $revision = [
                'order' => $locked->getRawOriginal(),
                'invoice' => $invoice->getRawOriginal(),
                'payments' => [],
                'tickets' => [],
                'items' => [],
                'invoice_items' => [],
                'allocations' => [],
            ];

            foreach ($payments as $payment) {
                $revision['payments'][] = [
                    'payment' => $payment->getRawOriginal(),
                    'refunds' => $payment->refunds()
                        ->orderBy('id')->get()->toArray(),
                ];
            }

            foreach ($tickets as $ticket) {
                $revision['tickets'][] = [
                    'ticket' => $ticket->getRawOriginal(),
                    'items' => $ticket->items()
                        ->orderBy('id')->get()->toArray(),
                ];
            }

            $revision['invoice_items'] = $invoice
                ->items()->orderBy('id')->get()->toArray();

            $revision['allocations'] = $invoice
                ->customerPaymentAllocations()
                ->orderBy('id')->get()->toArray();

            $result = [];

            foreach ($items as $item) {
                $modifiers = $item->modifiers()
                    ->orderBy('id')->get();

                $kitchenLines = $item
                    ->kitchenTicketItems()
                    ->orderBy('id')->get();

                $revision['items'][] = [
                    'item' => $item->getRawOriginal(),
                    'modifiers' => $modifiers->toArray(),
                    'kitchen' => $kitchenLines->toArray(),
                ];

                if ((float) $item->quantity <= 0) {
                    continue;
                }

                $queued = $kitchenLines->isNotEmpty()
                    && $kitchenLines->every(
                        function ($line) use ($tickets) {
                            $status = $line->status;

                            if ($status instanceof \BackedEnum) {
                                $status = $status->value;
                            }

                            $ticket = $tickets->firstWhere(
                                'id',
                                $line->kitchen_ticket_id
                            );

                            return $status === 'queued'
                                && $ticket
                                && $ticket->statusValue()
                                    === 'queued';
                        }
                    );


                // TISH-UNIFIED-EDIT-LINE-STATE-V1

                $kitchenStatuses = $kitchenLines->map(
                    fn ($line) => $line->status instanceof \BackedEnum
                        ? $line->status->value
                        : (string) $line->status
                )->unique()->values()->all();

                $kitchenState = match (true) {
                    in_array('served', $kitchenStatuses, true)
                        => 'served',
                    in_array('ready', $kitchenStatuses, true)
                        => 'ready',
                    in_array('preparing', $kitchenStatuses, true)
                        => 'preparing',
                    $queued => 'queued',
                    $kitchenLines->isEmpty()
                        => 'not_dispatched',
                    default => 'restricted',
                };

                $kitchenLabel = match ($kitchenState) {
                    'served' => 'تم التقديم',
                    'ready' => 'جاهز للتقديم',
                    'preparing' => 'قيد التحضير',
                    'queued' => 'بانتظار التحضير',
                    'not_dispatched' => 'لم يرسل للمطبخ',
                    default => 'يحتاج مراجعة حالة المطبخ',
                };

                $financiallyRestricted =
                    $hasHospitality
                    || $hasPayments
                    || $hasAllocations;

                $activeCount = $items->filter(
                    fn ($i) => (float) $i->quantity > 0
                )->count();

                $canCancel =
                    $queued
                    && $canReduce
                    && !$financiallyRestricted
                    && $activeCount > 1;

                $cancelReason = match (true) {
                    $hasHospitality =>
                        'يحتوي الحساب على ضيافة معتمدة.',
                    $hasPayments || $hasAllocations =>
                        'تجب تسوية التحصيل المرتبط بالحساب.',
                    !$canReduce =>
                        'لا تملك صلاحية إلغاء الصنف.',
                    $activeCount <= 1 =>
                        'لا يمكن حذف آخر صنف من الطلب.',
                    $kitchenState === 'served' =>
                        'تم تقديم الصنف؛ يحتاج إلى تصحيح مالي.',
                    $kitchenState === 'ready' =>
                        'تم تحضير الصنف؛ يحتاج إلى تسوية خاصة.',
                    $kitchenState === 'preparing' =>
                        'بدأ تحضير الصنف.',
                    !$queued =>
                        'حالة المطبخ لا تسمح بالإلغاء السريع.',
                    default => null,
                };

                $result[] = [
                    'kitchen_state' => $kitchenState,
                    'kitchen_statuses' => $kitchenStatuses,
                    'kitchen_label' => $kitchenLabel,
                    'cancel_block_reason' => $cancelReason,

                    'order_item_id' => (int) $item->id,
                    'product_id' => (int) $item->product_id,
                    'product_variant_id' =>
                        $item->product_variant_id,
                    'name' => $item->product_name,
                    'variant_name' =>
                        $item->variant_name_snapshot,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                    'discount_amount' =>
                        (float) $item->discount_amount,
                    'kitchen_notes' => $item->kitchen_notes,
                    'is_complimentary' =>
                        (bool) $item->is_complimentary,

                    'modifiers' => $modifiers->map(
                        fn ($modifier) => [
                            'modifier_id' =>
                                (int) $modifier->modifier_id,
                            'name' =>
                                $modifier->modifier_name_snapshot,
                            'quantity' =>
                                (int) $modifier->quantity,
                            'price_delta' =>
                                (float) $modifier->price_delta_snapshot,
                        ]
                    )->values()->all(),


                    'capabilities' => [
                        'change_quantity' =>
                            $tickets->isEmpty()
                            && !$financiallyRestricted
                            && $canReduce,

                        'cancel_queued' => $canCancel,

                        // Lowering only. More units are appended as a new
                        // line, so the kitchen prints just the extra units.
                        'reduce_quantity' =>
                            $queued
                            && $kitchenLines->count() === 1
                            && $canReduce
                            && !$financiallyRestricted,

                        'append_additional_quantity' =>
                            !$financiallyRestricted
                            && $actor->can('orders.create'),

                        'requires_financial_correction' =>
                            in_array(
                                $kitchenState,
                                ['preparing', 'ready', 'served'],
                                true
                            ),

                        'change_options' => false,
                    ],
                ];
            }

            $locked->setRelation('invoice', $invoice);
            $locked->setRelation('items', $items);
            $locked->setRelation('payments', $payments);

            $hospitalityEligible = !$hasPayments && !$hasAllocations
                && $locked->order_source === 'restaurant_pos'
                && $locked->restaurant_table_session_id
                && $locked->restaurantTableSession?->isOpen()
                && $locked->sales_channel_id
                && (float) $invoice->total_amount > 0
                && !in_array($locked->getRawOriginal('payment_arrangement'), ['complimentary', 'on_account'], true);
            foreach (['discount_amount', 'channel_discount_amount', 'channel_commission_amount', 'tax_amount', 'delivery_fee'] as $field) {
                $hospitalityEligible = $hospitalityEligible && (float) $locked->{$field} === 0.0;
            }
            $hospitalityEligible = $hospitalityEligible && (float) $invoice->discount_amount === 0.0
                && (float) $invoice->tax_amount === 0.0;
            $hospitalityModes = [];
            foreach (['append_item', 'convert_item', 'convert_order'] as $mode) {
                if ($hospitalityEligible && Hospitality\HospitalityPolicy::allows($actor, $mode)) {
                    $hospitalityModes[] = $mode;
                }
            }
            $canChangeChannel = \App\Http\Controllers\Restaurant\OrderSalesChannelController::offers($locked, $actor);

            return [
                'order_id' => (int) $locked->id,
                'sales_channel' => [
                    'id' => $locked->sales_channel_id,
                    'name' => $locked->salesChannel?->name,
                    'reference' => $locked->sales_channel_reference,
                    'url' => $canChangeChannel ? route('restaurant.pos.orders.channel', $locked) : null,
                    'options' => $canChangeChannel ? \App\Models\SalesChannel::forPos()->map(fn ($channel) => [
                        'id' => (int) $channel->id,
                        'name' => $channel->name,
                        'external' => $channel->type !== \App\Enums\SalesChannelType::Direct,
                    ])->values()->all() : [],
                ],
                'hospitality' => [
                    'modes' => $hospitalityModes,
                    'url' => route('restaurant.pos.orders.hospitality', $locked),
                    'append_url' => route('restaurant.pos.orders.append-item', $locked),
                    'total_cents' => (int) round((float) $invoice->total_amount * 100),
                ],
                'order_number' => $locked->order_number,
                'location_id' => (int) $locked->location_id,
                'status' => $locked->statusValue(),
                'invoice_id' => (int) $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'customer_id' => $locked->customer_id,
                'customer_name' => $locked->customer?->name,
                'notes' => $locked->notes,
                'discount_type' => (string) ($locked->discount_type ?: 'none'),
                'discount_value' => (float) $locked->discount_value,
                'channel_discount_type' => $locked->getRawOriginal('channel_discount_type'),
                'channel_discount_value' => (float) $locked->channel_discount_value,
                'channel_discount_amount' => (float) $locked->channel_discount_amount,
                'payment_arrangement' =>
                    $locked->getRawOriginal(
                        'payment_arrangement'
                    ),
                'subtotal' => (float) $locked->subtotal,
                'discount_amount' =>
                    (float) $locked->discount_amount,
                'total' => (float) $locked->total_amount,
                'paid' => (float) $invoice->paid_amount,
                'remaining' =>
                    (float) $invoice->remaining_amount,
                'has_hospitality' => $hasHospitality,
                'has_payments' => $hasPayments,
                'has_allocations' => $hasAllocations,
                'table' => $locked->restaurant_table_session_id && $locked->restaurantTable
                    ? ['id' => (int) $locked->restaurant_table_id, 'name' => $locked->restaurantTable->displayName()]
                    : null,
                'return' => TishOrderAmendmentService::returnOptions($locked, $actor),
                'items' => $result,

                'revision' => hash(
                    'sha256',
                    json_encode(
                        $revision,
                        JSON_THROW_ON_ERROR
                        | JSON_PRESERVE_ZERO_FRACTION
                    )
                ),
            ];
        }, 3);
    }

    /**
     * Customer, order discount and notes of an order that is still unpaid.
     * The price, invoice and ledger are updated by the ordinary order edit.
     */
    public function saveDetails(Order $order, User $actor, array $payload): array
    {
        $data = \Illuminate\Support\Facades\Validator::make($payload, [
            'revision' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'customer_id' => ['present', 'nullable', 'integer', 'min:1'],
            'notes' => ['present', 'nullable', 'string', 'max:1000'],
            'discount_type' => ['required', 'in:none,percentage,fixed'],
            'discount_value' => ['present', 'nullable', 'numeric', 'min:0', 'max:999999', 'decimal:0,2'],
            'discount_reason' => ['nullable', 'string', 'max:300'],
        ])->validate();

        $value = $data['discount_type'] === 'none' ? 0.0 : (float) $data['discount_value'];
        $type = $value > 0 ? $data['discount_type'] : 'none';
        $reason = trim((string) ($data['discount_reason'] ?? ''));

        return DB::transaction(function () use ($order, $actor, $data, $type, $value, $reason): array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $before = $this->snapshot($locked, $actor);

            $this->requireCondition(
                hash_equals($before['revision'], $data['revision']),
                'تغير الطلب منذ فتحه. افتحه من جديد ثم أعد المحاولة.'
            );
            $this->requireCondition(
                self::opensInCart($locked, $actor) && ! $before['has_payments']
                && ! $before['has_allocations'] && ! $before['has_hospitality'],
                'لا يتغير العميل أو الخصم من هنا بعد الدفع أو اعتماد الحساب.'
            );

            $customerId = $data['customer_id'] === null ? null : (int) $data['customer_id'];
            if ($customerId !== null && $customerId !== (int) $locked->customer_id
                && ! \App\Models\Customer::query()->availableAt((int) $locked->location_id)->whereKey($customerId)->exists()) {
                throw ValidationException::withMessages(['customer_id' => 'هذا العميل غير متاح في هذا الفرع.']);
            }

            $repriced = $type !== $before['discount_type'] || abs($value - $before['discount_value']) > 0.0004;
            if ($repriced) {
                $this->requireCondition(
                    (bool) $locked->sales_channel_id,
                    'لا يمكن خصم طلب بلا قناة بيع. راجع المسؤول المالي.'
                );
                if ($value > 0) {
                    // The same permission, limit and reason as on a new sale.
                    $discount = ['discount_type' => $type, 'discount_value' => $value];
                    \App\Support\PosPermissions::require($actor, 'discount.'.$type);
                    \App\Support\PosManagerDiscountGuard::assertAllowed($discount, $actor);
                    if (mb_strlen($reason) < 8) {
                        throw ValidationException::withMessages([
                            'discount_reason' => 'اكتب سبب الخصم (ثمانية أحرف على الأقل).',
                        ]);
                    }
                }
                $locked->forceFill(['discount_type' => $type, 'discount_value' => $value])->save();
            }

            app(\App\Services\Orders\OrderService::class)->updateOrder($locked, [
                'customer_id' => $customerId,
                'payment_arrangement' => $before['payment_arrangement'],
                'notes' => trim((string) $data['notes']) ?: null,
                // Unchanged quantities: only the price is worked out again.
                'items' => $repriced ? $locked->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'quantity' => (float) $item->quantity,
                    'kitchen_notes' => $item->kitchen_notes,
                ])->all() : [],
            ], $actor);

            $saved = Order::query()->findOrFail($locked->id);
            $after = $this->snapshot($saved, $actor);

            $this->requireCondition(
                abs($after['subtotal'] - $before['subtotal']) < 0.005
                && ($repriced || abs($after['total'] - $before['total']) < 0.005)
                && abs((float) $saved->invoice->total_amount - $after['total']) < 0.005
                && abs($after['remaining'] - $after['total']) < 0.005
                && $after['total'] >= 0,
                'فشل التحقق من التسوية المالية.'
            );

            \App\Models\ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'restaurant.pos.order_details_updated',
                'module' => 'restaurant',
                'record_type' => 'orders',
                'record_id' => $saved->id,
                'old_values' => \Illuminate\Support\Arr::only($before, ['customer_id', 'notes', 'discount_type', 'discount_value', 'total']),
                'new_values' => \Illuminate\Support\Arr::only($after, ['customer_id', 'notes', 'discount_type', 'discount_value', 'total']),
                'metadata' => [
                    'location_id' => $saved->location_id,
                    'manual_discount_reason' => $repriced && $value > 0 ? $reason : null,
                ],
                'created_at' => now(),
            ]);

            return ['ok' => true, 'snapshot' => $after];
        }, 3);
    }

    // TISH-UNIFIED-EDIT-SAVE-V1

    public function save(
        Order $order,
        User $actor,
        array $payload
    ): array {
        $data = \Illuminate\Support\Facades\Validator::make(
            $payload,
            [
                'revision' => [
                    'required',
                    'regex:/^[a-f0-9]{64}$/',
                ],
                'token' => ['required', 'uuid'],
                'cancel_items' => [
                    'sometimes', 'array', 'max:50',
                ],
                'cancel_items.*' => [
                    'required', 'integer', 'min:1', 'distinct',
                ],
                'reduce_items' => [
                    'sometimes', 'array', 'max:50',
                ],
                'reduce_items.*' => [
                    'required', 'array:order_item_id,quantity',
                ],
                'reduce_items.*.order_item_id' => [
                    'required', 'integer', 'min:1', 'distinct',
                ],
                'reduce_items.*.quantity' => [
                    'required', 'numeric', 'min:0.001',
                    'max:9999', 'decimal:0,3',
                ],
                'append_items' => [
                    'sometimes', 'array', 'max:50',
                ],
                'append_items.*' => [
                    'required', 'array:product_id,quantity,product_variant_id,modifiers,kitchen_notes',
                ],
                'append_items.*.product_id' => [
                    'required', 'integer', 'min:1',
                ],
                'append_items.*.quantity' => [
                    'required', 'numeric', 'min:0.001',
                    'max:9999', 'decimal:0,3',
                ],
                'append_items.*.product_variant_id' => [
                    'nullable', 'integer', 'min:1',
                ],
                'append_items.*.modifiers' => [
                    'sometimes', 'array', 'max:50',
                ],
                'append_items.*.modifiers.*' => [
                    'array:modifier_id,quantity',
                ],
                'append_items.*.modifiers.*.modifier_id' => [
                    'required', 'integer', 'min:1',
                ],
                'append_items.*.modifiers.*.quantity' => [
                    'required', 'integer', 'min:1', 'max:99',
                ],
                'append_items.*.kitchen_notes' => [
                    'nullable', 'string', 'max:500',
                ],
                'reason' => [
                    'required', 'string', 'min:8', 'max:500',
                ],
            ]
        )->validate();

        $token = strtolower($data['token']);

        // TISH-UNIFIED-EDIT-APPEND-V1
        $ids = array_map('intval', $data['cancel_items'] ?? []);
        sort($ids);

        // TISH-UNIFIED-EDIT-REDUCE-V1
        $reductions = [];
        foreach ($data['reduce_items'] ?? [] as $row) {
            $reductions[(int) $row['order_item_id']] =
                round((float) $row['quantity'], 3);
        }
        ksort($reductions);

        $this->requireCondition(
            array_intersect($ids, array_keys($reductions)) === [],
            'لا يمكن إلغاء الصنف وتخفيض كميته في نفس العملية.'
        );

        $appendItems = array_values($data['append_items'] ?? []);

        $this->requireCondition(
            $ids !== [] || $reductions !== [] || $appendItems !== [],
            'لا توجد تعديلات للحفظ.'
        );

        $this->requireCondition(
            mb_strlen(trim($data['reason'])) >= 8,
            'يرجى إدخال سبب واضح للتعديل.'
        );

        $fingerprint = [
            (int) $actor->id,
            $data['revision'],
            $ids,
            trim($data['reason']),
            $appendItems,
        ];
        // Added only when used, so attempts saved before this feature
        // still replay with their original hash.
        if ($reductions !== []) {
            $fingerprint[] = $reductions;
        }
        $hash = hash('sha256', json_encode(
            $fingerprint, JSON_THROW_ON_ERROR
        ));

        return DB::transaction(function () use (
            $order, $actor, $data, $token, $ids, $reductions, $hash, $appendItems
        ): array {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $this->authorize($locked, $actor);

            $meta = $locked->public_order_meta ?? [];

            if (is_string($meta)) {
                $meta = json_decode(
                    $meta, true, 512, JSON_THROW_ON_ERROR
                );
            }

            $this->requireCondition(
                is_array($meta),
                'بيانات الطلب الداخلية غير صالحة.'
            );

            $previous =
                $meta['pos_unified_edits'][$token] ?? null;

            if ($previous !== null) {
                abort_unless(
                    (int) $previous['user_id']
                        === (int) $actor->id,
                    403
                );

                $this->requireCondition(
                    hash_equals($previous['hash'], $hash),
                    'تغيرت بيانات محاولة الحفظ السابقة.'
                );

                return [
                    'ok' => true,
                    'replayed' => true,
                    'appended_item_ids' =>
                        $previous['appended_item_ids'] ?? [],
                    'token' => $token,
                    'snapshot' => $this->snapshot(
                        $locked, $actor
                    ),
                ];
            }

            $before = $this->snapshot($locked, $actor);

            $this->requireCondition(
                hash_equals(
                    $before['revision'],
                    $data['revision']
                ),
                'تغير الطلب منذ فتحه. حدّث بيانات الطلب.'
            );

            $this->requireCondition(
                count($ids) < count($before['items']),
                'لا يمكن حذف جميع الأصناف من وضع التعديل.'
            );

            $this->requireCondition(
                !$before['has_payments']
                && !$before['has_allocations']
                && !$before['has_hospitality'],
                'يحتاج هذا الحساب إلى إجراءات التسوية المخصصة.'
            );

            if ($appendItems !== []) {
                abort_unless(
                    $actor->can('orders.create'),
                    403
                );
            }

            $items = collect($before['items'])
                ->keyBy('order_item_id');

            foreach ($ids as $id) {
                $line = $items->get($id);

                $this->requireCondition(
                    $line !== null
                    && $line['capabilities']['cancel_queued'],
                    'يوجد صنف لا يمكن إلغاؤه مباشرة.'
                );
            }

            foreach ($reductions as $id => $quantity) {
                $line = $items->get($id);

                $this->requireCondition(
                    $line !== null
                    && $line['capabilities']['reduce_quantity']
                    && $quantity < $line['quantity'],
                    'يوجد صنف لا يمكن تخفيض كميته مباشرة.'
                );
            }

            $kitchen = app(
                \App\Services\Kitchen\KitchenTicketService::class
            );

            $orders = app(
                \App\Services\Orders\OrderService::class
            );

            foreach ($ids as $id) {
                $current = $this->snapshot(
                    $locked->fresh(), $actor
                );

                $line = collect($current['items'])
                    ->firstWhere('order_item_id', $id);

                $this->requireCondition(
                    $line !== null
                    && $line['capabilities']['cancel_queued'],
                    'تغيرت حالة الصنف أثناء الحفظ.'
                );

                $kitchen->cancelQueuedLine(
                    $locked->fresh(),
                    $id,
                    trim($data['reason']),
                    $actor,
                    $orders
                );
            }

            foreach ($reductions as $id => $quantity) {
                // The kitchen service locks and rechecks permission,
                // payments and the queued state before anything moves.
                $kitchen->reduceQueuedLine(
                    $locked->fresh(),
                    $id,
                    $quantity,
                    trim($data['reason']),
                    $actor,
                    $orders
                );
            }

            $locked->refresh();

            $after = $this->snapshot($locked, $actor);

            $this->requireCondition(
                $before['invoice_id'] === $after['invoice_id']
                && $before['order_id'] === $after['order_id']
                && count($after['items'])
                    === count($before['items']) - count($ids),
                'فشل التحقق من سلامة الطلب بعد التعديل.'
            );

            // Validate cancellation before applying new products.
            $removed = (float) $items->only($ids)->sum('line_total');
            $afterItems = collect($after['items'])->keyBy('order_item_id');

            foreach ($reductions as $id => $quantity) {
                $line = $items->get($id);
                $lineTotal = round($quantity * $line['unit_price'], 3);
                $removed += $line['line_total'] - $lineTotal;

                $this->requireCondition(
                    abs($afterItems[$id]['quantity'] - $quantity) < 0.0005
                    && abs($afterItems[$id]['line_total'] - $lineTotal) < 0.0015,
                    'فشل التحقق من الكمية بعد التعديل.'
                );
            }

            // Discounts are repriced by the sales-channel rules, so only an
            // undiscounted total can be predicted from the lines alone.
            $discounted = abs($before['subtotal'] - $before['total']) > 0.004;

            $this->requireCondition(
                abs($after['subtotal'] - ($before['subtotal'] - $removed)) < 0.01
                && ($discounted
                    ? $after['total'] >= 0
                        && $after['total'] <= $before['total'] + 0.004
                    : abs($after['total'] - ($before['total'] - $removed)) < 0.01)
                && abs($after['paid'] - $before['paid']) < 0.005
                && abs(
                    (float) $locked->invoice->total_amount
                    - $after['total']
                ) < 0.005,
                'فشل التحقق من التسوية المالية.'
            );


            if ($appendItems !== []) {
                $hex = substr(
                    hash('sha256', 'unified-edit:' . $token),
                    0,
                    32
                );

                $hex[12] = '4';
                $hex[16] = '8';

                $batchToken =
                    substr($hex, 0, 8) . '-' .
                    substr($hex, 8, 4) . '-' .
                    substr($hex, 12, 4) . '-' .
                    substr($hex, 16, 4) . '-' .
                    substr($hex, 20, 12);

                $locked = app(
                    \App\Services\Orders\PosBatchAppendService::class
                )->append($locked->fresh(), [
                    'batch_token' => $batchToken,
                    'expected_total' => $after['total'],
                    'items' => $appendItems,
                ], $actor);

                $locked->refresh();

                $after = $this->snapshot($locked, $actor);

                $this->requireCondition(
                    $after['order_id'] === $before['order_id']
                    && $after['invoice_id'] === $before['invoice_id']
                    && count($after['items'])
                        === count($before['items'])
                            - count($ids) + count($appendItems)
                    && abs($after['paid'] - $before['paid']) < 0.005
                    && abs(
                        (float) $locked->invoice->total_amount
                        - $after['total']
                    ) < 0.005,
                    'فشل التحقق من سلامة إضافة الأصناف.'
                );
            }

            $meta = $locked->public_order_meta ?? [];

            if (is_string($meta)) {
                $meta = json_decode(
                    $meta, true, 512, JSON_THROW_ON_ERROR
                );
            }

            $this->requireCondition(
                is_array($meta),
                'تعذر حفظ سجل العملية.'
            );

            // TISH-AUDITED-ADDITION-IDS-V34
            $appendedItemIds = collect($after['items'])
                ->pluck('order_item_id')
                ->map(fn ($id) => (int) $id)
                ->diff(
                    collect($before['items'])
                        ->pluck('order_item_id')
                        ->map(fn ($id) => (int) $id)
                )
                ->values()
                ->all();

            $this->requireCondition(
                count($appendedItemIds) === count($appendItems),
                'تعذر التحقق من معرفات الأصناف المضافة.'
            );

            $meta['pos_unified_edits'][$token] = [
                'hash' => $hash,
                'user_id' => (int) $actor->id,
                'cancelled_items' => $ids,
                'reduced_items' => array_map(
                    fn (int $id, float $quantity): array => [
                        'order_item_id' => $id,
                        'old_quantity' => $items->get($id)['quantity'],
                        'new_quantity' => $quantity,
                    ],
                    array_keys($reductions),
                    $reductions
                ),
                'appended_items_count' => count($appendItems),
                'appended_item_ids' => $appendedItemIds,
                'old_total' => $before['total'],
                'new_total' => $after['total'],
                'created_at' => now()->toDateTimeString(),
            ];

            $locked->forceFill([
                'public_order_meta' => $meta,
            ])->save();

            return [
                'ok' => true,
                'replayed' => false,
                'appended_item_ids' => $appendedItemIds,
                'token' => $token,
                'snapshot' => $this->snapshot(
                    $locked->fresh(), $actor
                ),
            ];
        }, 3);
    }

}
