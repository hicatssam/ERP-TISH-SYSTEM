<?php

namespace App\Services\Orders;

use App\Events\OrderCreated;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Enums\OrderStatus;
use App\Models\OrderItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PaymentMethod;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Invoices\InvoiceService;
use App\Services\Finance\CostingService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Kitchen\KitchenTicketService;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use App\Services\Restaurant\RestaurantOrderCustomizationService;
use App\Services\Procurement\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class OrderService
{
    public function __construct(
        private InvoiceService $invoiceService,
        private \App\Services\SalesChannels\OrderSalesChannelService $salesChannelService,
        private KitchenTicketService $kitchenTicketService,
        private CostingService $costingService,
        private RestaurantOrderInventoryService $restaurantOrderInventoryService,
        private RestaurantOrderCustomizationService $restaurantOrderCustomizationService,
        private DocumentNumberService $documentNumbers,
        private FinancialPostingService $financialPosting,
    ) {}

  public function createOrder(array $data, User $user, bool $autoConfirm = false): Order
{

    // The channel took the customer's money, so the sale is settled on its account.
    $data['collected_by_channel'] = ($data['payment_arrangement'] ?? null) !== 'complimentary'
        && (bool) \App\Models\SalesChannel::query()->find($data['sales_channel_id'] ?? 0)
            ?->collects((bool) ($data['collected_by_channel'] ?? false));
    if ($data['collected_by_channel']) {
        $data['payment_arrangement'] = 'pay_now';
    }

    // TISH-COMPLIMENTARY-V29127403
    if (($data['payment_arrangement'] ?? null) === 'complimentary') {

        \App\Support\PosComplimentaryGuard::assertAllowed(
            $data,$user
        );

        if (($data['order_source'] ?? null) !== 'restaurant_pos'
            || !$autoConfirm) {

            throw ValidationException::withMessages([
                'payment_arrangement' =>
                    'الضيافة متاحة فقط عند اعتماد طلب الكاشير.',
            ]);
        }

        $reason=trim($data['complimentary_reason']);

        $meta=is_array($data['public_order_meta'] ?? null)
            ? $data['public_order_meta'] : [];

        $meta['complimentary']=[
            'reason'=>$reason,
            'approved_by'=>$user->id,
        ];

        $data['public_order_meta']=$meta;

        $data['notes']=mb_substr(
            'ضيافة: '.$reason."\n".
            ($data['notes'] ?? ''),
            0,1000
        );
    }

    // A restaurant checkout already owns an outer atomic transaction.
    // Avoid creating a nested MySQL savepoint in the hot cashier path.
    $createOrder = function () use ($data, $user, $autoConfirm) {
        $prefix   = SystemSetting::get('order_number_prefix', 'ORD');
        $orderNum = $this->documentNumbers->next('sales_order', $prefix);

        $locationId = (int) (
            $data['location_id']
            ?? $user->primaryLocation()?->id
            ?? 0
        );

        if ($locationId <= 0) {
            throw ValidationException::withMessages([
                'location_id' => 'لا يوجد فرع صالح مرتبط بالطلب.',
            ]);
        }

        $location = \App\Models\Location::query()
            ->branches()
            ->active()
            ->findOrFail($locationId);
$order = Order::create([
    'order_number' => $orderNum,

    // Important:
    // restaurant/admin flows may explicitly choose a branch.
    'location_id' => (int) (
        $data['location_id']
        ?? $location?->id
    ),

    'customer_id' => $data['customer_id'] ?? null,

    // Guest / public ordering
    'guest_name' => $data['guest_name'] ?? null,
    'guest_phone' => $data['guest_phone'] ?? null,
    'delivery_address' => $data['delivery_address'] ?? null,

    'payment_arrangement' => $data['payment_arrangement'],

    'status' => OrderStatus::Draft,

    'notes' => $data['notes'] ?? null,
    'created_by' => $user->id,

    // -------------------------------------------------
    // Restaurant engine
    // -------------------------------------------------
    'restaurant_service_type' =>
        $data['restaurant_service_type'] ?? null,

    'restaurant_table_id' =>
        $data['restaurant_table_id'] ?? null,

    'restaurant_table_session_id' =>
        $data['restaurant_table_session_id'] ?? null,

    'waiter_id' =>
        $data['waiter_id'] ?? null,

    'guest_count' =>
        $data['guest_count'] ?? null,

    // -------------------------------------------------
    // Customer ordering
    // -------------------------------------------------
    'order_source' =>
        $data['order_source'] ?? null,

    'sales_channel_reference' =>
        $data['sales_channel_reference'] ?? null,

    'collected_by_channel' => $data['collected_by_channel'],

    'public_token' =>
        $data['public_token'] ?? null,

    'public_request_token' =>
        $data['public_request_token'] ?? null,

    'public_request_id' =>
        $data['public_request_id'] ?? null,

    'public_order_meta' =>
        $data['public_order_meta'] ?? null,
]);

        $subtotal = '0';

        $isRestaurantOrder = ! empty($data['restaurant_service_type']);

        foreach ($data['items'] as $item) {
            $product = Product::findOrFail($item['product_id']);

            $resolved = $isRestaurantOrder
                ? $this->restaurantOrderCustomizationService->resolve(
                    $product,
                    $item,
                    (int) $location->id
                )
                : [
                    'variant' => null,
                    'variant_name' => null,
                    'unit_price' => (float) $product->getEffectivePriceForLocation(
                        (int) $location->id
                    ),
                    'modifiers' => [],
                ];

            $unitPrice = number_format(
                (float) $resolved['unit_price'],
                3,
                '.',
                ''
            );

            $lineTotal = bcmul(
                (string) $item['quantity'],
                $unitPrice,
                3
            );

            $subtotal = bcadd($subtotal, $lineTotal, 3);

            $baseProductName = $product->name_ar ?: $product->name;
            $variantName = $resolved['variant_name'] ?? null;
            $lineName = $variantName
                ? $baseProductName . ' — ' . $variantName
                : $baseProductName;

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_variant_id' => $resolved['variant']?->id,
                'product_name' => $lineName,
                'variant_name_snapshot' => $variantName,
                'quantity' => (float) $item['quantity'],
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'kitchen_notes' => isset($item['kitchen_notes'])
                    ? trim((string) $item['kitchen_notes']) ?: null
                    : null,
            ]);

            foreach ($resolved['modifiers'] as $modifier) {
                $modifierQuantity = max(1, (int) $modifier['quantity']);
                $totalDelta = bcmul(
                    bcmul(
                        (string) $modifier['price_delta'],
                        (string) $modifierQuantity,
                        3
                    ),
                    (string) $item['quantity'],
                    3
                );

                $orderItem->modifiers()->create([
                    'modifier_group_id' => $modifier['modifier_group_id'],
                    'modifier_id' => $modifier['modifier_id'],
                    'group_name_snapshot' => $modifier['group_name'],
                    'modifier_name_snapshot' => $modifier['modifier_name'],
                    'price_delta_snapshot' => $modifier['price_delta'],
                    'quantity' => $modifierQuantity,
                    'total_delta_snapshot' => $totalDelta,
                    'configuration_snapshot' => $modifier['configuration'],
                ]);
            }
        }

        $order->update([
            'subtotal'     => $subtotal,
            'total_amount' => $subtotal,
        ]);
        
$complimentary =
    ($data['payment_arrangement'] ?? null) === 'complimentary';

$this->salesChannelService->apply(
    $order,
    (int) $data['sales_channel_id'],
    $complimentary ? 'percentage' : ($data['discount_type'] ?? 'none'),
    $complimentary ? 100 : ($data['discount_value'] ?? 0),
);

if ($complimentary) {
    $order->refresh();

    if (bccomp((string)$order->total_amount,'0.00',2)!==0) {
        throw ValidationException::withMessages([
            'payment_arrangement' =>
                'تعذر تسوية الضيافة بالكامل؛ لم يتم اعتماد الطلب.',
        ]);
    }

    // A zero-balance settled order, not a cash receipt.
    $order->update([
        'payment_status'=>'paid',
    ]);
}

        $this->assertCreditAllowed($order, $data);

        $this->createPaymentIfNeeded($order, $data, $location?->id, $user);

        ActivityLogger::log(
            userId:     $user->id,
            action:     'order.created',
            module:     'orders',
            recordType: 'orders',
            recordId:   $order->id,
            oldValues:  null,
            newValues:  $order->only(['order_number', 'status', 'total_amount', 'payment_arrangement']),
            metadata:   [
                'location_id' => $location->id,
                'items_count' => count($data['items']),
                'restaurant_service_type' => $data['restaurant_service_type'] ?? null,
                'restaurant_table_id' => $data['restaurant_table_id'] ?? null,
            ],
        );

        if ($autoConfirm) {
            // Freeze and consume physical stock first. The consumption rows preserve
            // the exact weighted-average ingredient costs before each deduction.
            $this->restaurantOrderInventoryService
                ->consumeForConfirmation(
                    $order->fresh(['items.product', 'items.productVariant', 'items.modifiers']),
                    $user
                );

            // Build COGS from the frozen consumption snapshot (recipe + modifiers),
            // with the legacy direct-product fallback kept inside CostingService.
            $this->costingService->snapshotAtConfirmation(
                $order->fresh(['items.product']),
                $user
            );
            app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                ->orderCost($order, $user);

            $order->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
            ]);

            $this->invoiceService->createFromOrder($order->fresh(['items', 'customer']), $user);

            // Restaurant orders are routed to kitchen atomically with confirmation.
            $this->kitchenTicketService->dispatchIfEligible(
                $order->fresh(['items.product.category']),
                $user
            );

            ActivityLogger::log(
                userId: $user->id,
                action: 'order.confirmed',
                module: 'orders',
                recordType: 'orders',
                recordId: $order->id,
                oldValues: ['status' => 'draft'],
                newValues: ['status' => 'confirmed'],
                metadata: [
                    'location_id' => $order->location_id,
                    'total_amount' => $order->total_amount,
                    'quick_sale' => true,
                ],
            );
        }

        return $order->fresh(['items', 'invoice']);
    };

    $order = DB::transactionLevel() > 0
        ? $createOrder()
        : DB::transaction($createOrder, 3);

    OrderCreated::dispatch($order->fresh(), $user);

    if ($autoConfirm) {
        OrderStatusChanged::dispatch($order->fresh(), 'draft', 'confirmed', $user);
    }

    return $order;
}

private function collectByChannel(Order $order, User $user): void
{
    if ((float) $order->total_amount > 0) {
        $payment = \App\Models\Payment::create([
            'order_type' => 'order', 'order_id' => $order->id, 'location_id' => $order->location_id,
            'payment_method_id' => PaymentMethod::salesChannel()->id, 'amount' => $order->total_amount, 'status' => 'confirmed',
            'reference_number' => $order->sales_channel_reference, 'received_by' => $user->id,
            'verified_by' => $user->id, 'verified_at' => now(), 'paid_at' => now(),
        ]);
        $this->financialPosting->collection($payment, $user);
    }
    $order->update(['payment_status' => 'paid']);
}

private function createPaymentIfNeeded(Order $order, array $data, ?int $locationId, User $user): void
{
    if ($data['collected_by_channel']) {
        $this->collectByChannel($order, $user);

        return;
    }

    $arrangement = $data['payment_arrangement'];

    if (in_array($arrangement, [
        'pay_on_pickup','on_account','complimentary'
    ], true)) {
        return;
    }

    if (empty($data['payment_method_id'])) {
        return;
    }

    $method = PaymentMethod::query()->active()->findOrFail($data['payment_method_id']);

    $isCashierCollection = $order->order_source === 'restaurant_pos'
        && $user->can('restaurant_pos.use') && $user->can('orders.create')
        && ($method->type === 'cash' || filter_var($data['payment_received_confirmed'] ?? false, FILTER_VALIDATE_BOOLEAN));
    $isVerification = $arrangement === 'pending_verification'
        || ((bool) $method?->requires_verification && ! $isCashierCollection);

    $orderTotal = (float) $order->total_amount;

    $amount = match ($arrangement) {
        'pay_now', 'pending_verification' => $orderTotal,
        default => (float) ($data['paid_amount'] ?? 0),
    };

    if ($amount <= 0) {
        throw ValidationException::withMessages([
            'paid_amount' => 'يجب أن يكون المبلغ المدفوع أكبر من صفر.',
        ]);
    }

    if ($amount > $orderTotal) {
        throw ValidationException::withMessages([
            'paid_amount' => 'المبلغ المدفوع لا يمكن أن يتجاوز إجمالي الطلب.',
        ]);
    }

    if (! $isVerification && $method->type === 'cash') {
        app(\App\Services\Finance\CashDayGuard::class)->assertOpen((int) $locationId);
    }

    $proofPath = null;
    if (! empty($data['payment_proof']) && $data['payment_proof'] instanceof \Illuminate\Http\UploadedFile) {
        $proofPath = $data['payment_proof']->store('payment-proofs', 'local');
    }

    $payment = \App\Models\Payment::create([
        'order_type'        => 'order',
        'order_id'          => $order->id,
        'payment_method_id' => $data['payment_method_id'],
        'location_id'       => $locationId,
        'amount'            => $amount,
        'status'            => $isVerification ? 'pending_verification' : 'confirmed',
        'reference_number'  => $data['reference_number'] ?? null,
        'payment_proof'     => $proofPath,
        'sender_name'       => $data['sender_name'] ?? null,
        'sender_phone'      => $data['sender_phone'] ?? null,
        'sender_account_number' => $data['sender_account_number'] ?? null,
        'received_by'       => $user->id,
        'verified_by'       => $isVerification ? null : $user->id,
        'verified_at'       => $isVerification ? null : now(),
        'paid_at'           => now(),
    ]);

    if (! $isVerification) {
        $this->financialPosting->collection($payment, $user);
    }

    $paymentStatus = $isVerification
        ? 'pending_payment_verification'
        : ($amount >= (float) $order->total_amount
            ? 'paid'
            : ($amount > 0 ? 'partially_paid' : 'payment_pending'));

    $order->update(['payment_status' => $paymentStatus]);
}

    private function assertCreditAllowed(Order $order, array $data): void
    {
        if (($data['payment_arrangement'] ?? null) !== 'on_account') {
            return;
        }

        if (! $order->customer_id) {
            throw ValidationException::withMessages([
                'customer_id' => 'يجب اختيار عميل مسجل للبيع على الحساب.',
            ]);
        }

        $customer = Customer::query()->findOrFail($order->customer_id);

        if (! $customer->allow_credit) {
            throw ValidationException::withMessages([
                'payment_arrangement' => 'هذا العميل غير مسموح له بالشراء على الحساب.',
            ]);
        }

        if ($customer->credit_limit === null) {
            return;
        }

        // A confirmed order is already inside the balance through its invoice.
        $invoiced = (bool) $order->invoice?->isActive();
        $orderDebt = $invoiced
            ? (float) $order->invoice->remaining_amount : (float) $order->total_amount;
        $currentBalance = round(max(0, $customer->accountBalance() - ($invoiced ? $orderDebt : 0)), 2);
        $newBalance = round($currentBalance + $orderDebt, 2);

        if ($newBalance > (float) $customer->credit_limit) {
            throw ValidationException::withMessages([
                'payment_arrangement' => sprintf(
                    'يتجاوز هذا الطلب الحد الائتماني للعميل. الرصيد الحالي: ₪%.2f، الحد: ₪%.2f، بعد الطلب: ₪%.2f.',
                    $currentBalance,
                    (float) $customer->credit_limit,
                    $newBalance
                ),
            ]);
        }
    }

/** What a cashier may not accept or close yet: an order to be paid now that is not paid, or a transfer nobody approved. */
public function assertPaymentAllows(Order $order, string $action): void
{
    $arrangement = $order->payment_arrangement?->value ?? $order->payment_arrangement;
    $paidFirst = $arrangement === \App\Enums\PaymentArrangement::PayNow->value
        || ($order->order_source === 'customer_menu'
            && $arrangement === \App\Enums\PaymentArrangement::PendingVerification->value);

    if ($action === 'confirm' && $paidFirst
        && ($order->payment_status?->value ?? $order->payment_status) !== 'paid') {
        throw ValidationException::withMessages(['order' => 'لم يكتمل تحصيل مبلغ الطلب.']);
    }
    if ($order->payments()->where('status', 'pending_verification')->exists()) {
        throw ValidationException::withMessages(['order' => 'يجب اعتماد الدفعة الإلكترونية أولًا.']);
    }
}

public function confirmOrder(Order $order, User $user): Order
{
    $oldStatus = $order->status?->value ?? $order->status;

    $order = DB::transaction(function () use ($order, $user): Order {
        $locked = Order::query()
            ->whereKey($order->id)
            ->lockForUpdate()
            ->firstOrFail();

        $oldStatus = $locked->status?->value ?? $locked->status;

        if ($oldStatus !== 'draft') {
            throw ValidationException::withMessages([
                'order' => 'لا يمكن تأكيد الطلب لأن حالته الحالية ليست مسودة.',
            ]);
        }

        // TISH-QR-CENTRAL-GUARD-V275

        if ($locked->order_source === 'customer_menu') {

            $arrangement = $locked->payment_arrangement?->value
                ?? $locked->payment_arrangement;

            $paymentStatus = $locked->payment_status?->value
                ?? $locked->payment_status;

            if ($locked->payments()
                ->where('status', 'pending_verification')
                ->exists()) {

                throw ValidationException::withMessages([
                    'order' => 'يجب اعتماد الحوالة المالية أولًا.',
                ]);
            }

            if (
                in_array($arrangement, [
                    \App\Enums\PaymentArrangement::PayNow->value,
                    \App\Enums\PaymentArrangement::PendingVerification->value,
                ], true)
                && $paymentStatus !== 'paid'
            ) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن اعتماد الطلب قبل اكتمال الدفع.',
                ]);
            }
        }

        $locked->load([
            'items.product',
        ]);

        $this->restaurantOrderInventoryService
            ->consumeForConfirmation(
                $locked,
                $user
            );

        $this->costingService->snapshotAtConfirmation(
            $locked->fresh(['items.product']),
            $user
        );
        app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
            ->orderCost($locked, $user);

        $locked->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);

        $this->invoiceService->createFromOrder(
            $locked->fresh(['items', 'customer']),
            $user
        );

        $this->kitchenTicketService->dispatchIfEligible(
            $locked->fresh(['items.product.category']),
            $user
        );

        ActivityLogger::log(
            userId: $user->id,
            action: 'order.confirmed',
            module: 'orders',
            recordType: 'orders',
            recordId: $locked->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'confirmed'],
            metadata: [
                'location_id' => $locked->location_id,
                'total_amount' => $locked->total_amount,
            ],
        );

        $fresh = $locked->fresh();

        OrderStatusChanged::dispatch(
            $fresh,
            (string) $oldStatus,
            'confirmed',
            $user
        );

        return $fresh;
    });

    NotificationDispatcher::orderStatusChanged(
        $order,
        $oldStatus
    );

    return $order;
}


    // TISH-APPEND-V36
    public function appendPosLine(
        Order $order,
        array $data,
        User $user
    ): Order {

        return DB::transaction(function () use ($order,$data,$user) {

            $order=Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            abort_unless(
                $user->can('update',$order)
                && \App\Support\TishPosNegativeStock::order($order,$user),
                403
            );

            $fail=static function ($message) {
                throw ValidationException::withMessages([
                    'items'=>$message
                ]);
            };

            if ($order->statusValue()!=='confirmed') {
                $fail('الإضافة متاحة للطلبات المؤكدة غير المكتملة فقط.');
            }

            $meta=$order->public_order_meta ?? [];

            if (is_string($meta)) {
                $meta=json_decode(
                    $meta,true,512,JSON_THROW_ON_ERROR
                );
            }

            if (!is_array($meta)) {
                $fail('بيانات الطلب الداخلية غير صالحة.');
            }

            $token=$data['append_token'];

            $hash=hash(
                'sha256',
                json_encode([$user->id,$data],JSON_THROW_ON_ERROR)
            );

            $previous=$meta['pos_appends'][$token] ?? null;

            if ($previous) {

                if (($previous['hash'] ?? null)!==$hash) {
                    $fail('رمز الإضافة مستخدم لعملية مختلفة.');
                }

                return $order->fresh(['invoice']);
            }

            $invoice=$order->invoice()
                ->lockForUpdate()
                ->firstOrFail();

            if (!$invoice->isActive()) {
                $fail('الفاتورة غير نشطة.');
            }

            if (
                in_array(
                    $order->getRawOriginal('payment_arrangement'),
                    ['complimentary','on_account'],
                    true
                )
                || $invoice->customerPaymentAllocations()->exists()
                || $order->payments()->whereHas('refunds')->exists()
            ) {
                $fail('هذه الفاتورة تحتاج مراجعة مالية قبل إضافة أصناف.');
            }

            $oldTotal=round((float)$order->total_amount,2);

            if (
                abs($oldTotal-(float)$data['expected_total'])>0.004
                || abs($oldTotal-(float)$invoice->total_amount)>0.004
            ) {
                $fail('تغير إجمالي الطلب. أعد فتح نافذة الإضافة.');
            }

            $oldPaid=round((float)$invoice->paid_amount,2);

            $paid=round((float)$order->payments()
                ->whereIn('status',['confirmed','corrected'])
                ->sum('amount'),2);

            if (abs($oldPaid-$paid)>0.004) {
                $fail('رصيد الفاتورة يحتاج تسوية مالية.');
            }

            // Protect old orders from incomplete cancellation snapshots.

            $oldIds=$order->items()
                ->where('quantity','>',0)
                ->pluck('id');

            $frozenIds=\App\Models\OrderInventoryConsumption::query()
                ->where('order_id',$order->id)
                ->whereNull('restored_at')
                ->pluck('order_item_id');

            if ($oldIds->diff($frozenIds)->isNotEmpty()) {
                $fail('توجد أصناف قديمة دون سجل استهلاك مخزني.');
            }

            $item=$this->createPosLine($order,$data);

            $this->repricePosOrder(
                $order,
                (string)($order->getRawOriginal('discount_type') ?? 'none'),
                $order->getRawOriginal('discount_value') ?? 0
            );

            $order->refresh();

            $newTotal=round((float)$order->total_amount,2);

            if ($newTotal+0.004<$oldTotal) {
                $fail('إجمالي الفاتورة الجديد غير صالح.');
            }

            $ids=[(int)$item->id];

            // Existing items must not be consumed again.

            $this->restaurantOrderInventoryService
                ->consumeForConfirmation(
                    $order,$user,$ids
                );

            $this->costingService->snapshotAtConfirmation(
                $order->fresh(['items.product']),
                $user,
                $ids
            );

            $this->costingService->refreshAppendRevenue(
                $order->fresh(['items'])
            );

            app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                ->appendPosCost($order,$user,$ids,$token);

            // Append kitchen line only. A blocked station rolls
            // back the entire operation, including inventory.

            $this->kitchenTicketService->dispatchAppendedItems(
                $order,$user,$ids
            );

            // Preserve invoice identity and previous collections.

            $invoice->update([
                'subtotal'=>$order->subtotal,
                'discount_amount'=>$order->discount_amount ?? 0,
                'tax_amount'=>$order->tax_amount ?? 0,
                'total_amount'=>$newTotal,
                'remaining_amount'=>max(0,$newTotal-$oldPaid),
            ]);

            $this->addInvoiceLine($invoice,$item);

            $this->financialPosting->saleAdjustment(
                $invoice->fresh(),
                $oldTotal,
                $user
            );

            $invoice=$this->invoiceService
                ->syncPaymentAmounts($invoice->fresh());

            if (abs((float)$invoice->paid_amount-$oldPaid)>0.004) {
                $fail('تغيرت الدفعات السابقة أثناء الإضافة.');
            }

            $pending=$order->payments()
                ->where('status','pending_verification')
                ->exists();

            $paymentStatus=$oldPaid+0.004 >= $newTotal
                ? 'paid'
                : ($oldPaid>0
                    ? 'partially_paid'
                    : ($pending
                        ? 'pending_payment_verification'
                        : 'payment_pending'));

            $item->refresh();

            $meta['pos_appends'][$token]=[
                'hash'=>$hash,
                'order_item_id'=>$item->id,
                'user_id'=>$user->id,
                'old_total'=>$oldTotal,
                'new_total'=>$newTotal,
                'cost_pending'=>!$item->cost_snapshotted_at,
                'created_at'=>now()->toDateTimeString(),
            ];

            $order->forceFill([
                'payment_status'=>$paymentStatus,
                'public_order_meta'=>$meta
            ])->save();

            ActivityLogger::log(
                userId:$user->id,
                action:'restaurant.pos.item_appended',
                module:'restaurant',
                recordType:'orders',
                recordId:$order->id,
                oldValues:['total'=>$oldTotal],
                newValues:[
                    'total'=>$newTotal,
                    'order_item_id'=>$item->id,
                    'quantity'=>(float)$data['quantity']
                ],
                metadata:[
                    'location_id'=>$order->location_id,
                    'invoice_id'=>$invoice->id,
                    'append_token'=>$token,
                    'cost_pending'=>!$item->cost_snapshotted_at
                ]
            );

            return $order->fresh(['invoice']);

        },3);
    }

    /** One priced line of a cashier order. The caller holds the order lock and reprices the order. */
    public function createPosLine(Order $order, array $data, bool $checkMealTime = true): OrderItem
    {
        $product=Product::query()->active()
            ->where('is_raw_material',false)
            ->whereHas('restaurantMenuItems',fn($q)=>
                $q->where('location_id',$order->location_id)
                    ->where('is_active',true)
                    ->where('show_in_pos',true)
            )
            ->whereHas('locationProducts',fn($q)=>
                $q->where('location_id',$order->location_id)
                    ->where('is_available',true)
            )
            ->findOrFail($data['product_id']);

        if ($checkMealTime) {
            app(\App\Services\Restaurant\MealScheduleService::class)
                ->assertOrderable(
                    (int)$order->location_id,
                    [(int)$product->id]
                );
        }

        $resolved=$this->restaurantOrderCustomizationService
            ->resolve(
                $product,
                $data,
                (int)$order->location_id
            );

        $quantity=(float)$data['quantity'];

        $unitPrice=number_format(
            (float)$resolved['unit_price'],3,'.',''
        );

        if ((float)$unitPrice<0) {
            $this->failItems('سعر الصنف غير صالح.');
        }

        $variantName=$resolved['variant_name'] ?? null;

        $name=$product->name_ar ?: $product->name;

        if ($variantName) {
            $name.=' — '.$variantName;
        }

        $item=OrderItem::create([
            'order_id'=>$order->id,
            'product_id'=>$product->id,
            'product_variant_id'=>$resolved['variant']?->id,
            'product_name'=>$name,
            'variant_name_snapshot'=>$variantName,
            'quantity'=>$quantity,
            'unit_price'=>$unitPrice,
            'line_total'=>bcmul(
                (string)$quantity,$unitPrice,3
            ),
            'kitchen_notes'=>trim(
                (string)($data['kitchen_notes'] ?? '')
            ) ?: null,
        ]);

        foreach ($resolved['modifiers'] as $modifier) {

            $qty=max(1,(int)$modifier['quantity']);

            $item->modifiers()->create([
                'modifier_group_id'=>$modifier['modifier_group_id'],
                'modifier_id'=>$modifier['modifier_id'],
                'group_name_snapshot'=>$modifier['group_name'],
                'modifier_name_snapshot'=>$modifier['modifier_name'],
                'price_delta_snapshot'=>$modifier['price_delta'],
                'quantity'=>$qty,
                'total_delta_snapshot'=>bcmul(
                    bcmul(
                        (string)$modifier['price_delta'],
                        (string)$qty,3
                    ),
                    (string)$quantity,3
                ),
                'configuration_snapshot'=>$modifier['configuration'],
            ]);
        }

        return $item;
    }

    /** Works out the order total again from its lines; refuses what needs a financial review. */
    public function repricePosOrder(Order $order, string $discountType, mixed $discountValue): void
    {
        $before=$order->getRawOriginal();

        $order->update([
            'subtotal'=>$order->items()->sum('line_total')
        ]);

        if ($order->sales_channel_id) {

            $this->salesChannelService->apply(
                $order,
                (int)$order->sales_channel_id,
                $discountType,
                $discountValue
            );

            $order->refresh();

            foreach ([
                'channel_discount_type',
                'channel_discount_value',
                'channel_discount_funding_rate',
                'channel_commission_type',
                'channel_commission_value'
            ] as $field) {

                $old=$before[$field] ?? null;
                $new=$order->getRawOriginal($field);

                $fallback=str_ends_with($field,'_type')
                    ? 'none' : 0;

                if (($old ?? $fallback)!=($new ?? $fallback)) {
                    $this->failItems('تغيرت قواعد قناة البيع منذ إنشاء الفاتورة.');
                }
            }

            // The commission follows the invoice by itself; a discount the channel pays for does not.
            if ((float)$order->channel_discount_funded_by_channel>0.004) {
                $this->failItems('تحتاج فاتورة القناة الخارجية مراجعة مالية.');
            }

        } else {

            if ((float)$discountValue>0) {
                $this->failItems('لا يمكن خصم طلب بلا قناة بيع. راجع المسؤول المالي.');
            }

            foreach ([
                'discount_amount',
                'channel_discount_amount',
                'tax_amount',
                'delivery_fee',
                'discount_value'
            ] as $field) {

                if (abs((float)($before[$field] ?? 0))>0.004) {
                    $this->failItems('لا يمكن إعادة تسعير فاتورة بلا قناة بيع تحتوي على خصومات أو رسوم.');
                }
            }

            $order->update([
                'total_amount'=>$order->subtotal
            ]);
        }

        $order->refresh();
    }

    public function addInvoiceLine(\App\Models\Invoice $invoice, OrderItem $item): void
    {
        $item->load('modifiers');

        $description=$item->product_name;

        $modifierText=$item->modifiers
            ->pluck('modifier_name_snapshot')
            ->filter()
            ->implode('، ');

        if ($modifierText!=='') {
            $description.=' ('.$modifierText.')';
        }

        $invoice->items()->create([
            'order_item_id'=>$item->id,
            'product_id'=>$item->product_id,
            'description'=>$description,
            'quantity'=>$item->quantity,
            'unit_price'=>$item->unit_price,
            'discount_amount'=>$item->discount_amount ?? 0,
            'line_total'=>$item->line_total,
        ]);
    }

    private function failItems(string $message): never
    {
        throw ValidationException::withMessages(['items' => $message]);
    }

    public function updateOrder(Order $order, array $data, User $user): Order
    {
        // TISH-COMPLIMENTARY-PROTECTION-V291274051

        $requestedArrangement = $data['payment_arrangement'] ?? null;

        if ($requestedArrangement instanceof \BackedEnum) {
            $requestedArrangement = $requestedArrangement->value;
        }

        if (
            $order->getRawOriginal('payment_arrangement') === 'complimentary'
            || $requestedArrangement === 'complimentary'
        ) {
            throw ValidationException::withMessages([
                'payment_arrangement' =>
                    'لا يمكن تعديل طلب الضيافة بعد اعتماده. استخدم إجراءات الإلغاء المعتمدة.',
            ]);
        }

        $order->load(['items.product', 'items.modifiers']);
        $isConfirmed = in_array($order->status?->value ?? $order->status, ['confirmed']);

        $newItems = $data['new_items'] ?? [];
        if ($order->isRestaurantOrder() && $newItems) {
            throw ValidationException::withMessages(['new_items' => 'أضف منتج المطعم من شاشة الكاشير حتى تُحفظ خياراته والمطبخ بشكل صحيح.']);
        }
        if ($isConfirmed && $newItems) {
            throw ValidationException::withMessages(['new_items' => 'إضافة منتج جديد متاحة قبل تأكيد الطلب فقط.']);
        }
        foreach ($data['items'] ?? [] as $row) {
            $original = $order->items->firstWhere('id', (int) $row['id']);
            if ($original && isset($row['product_id']) && (int) $row['product_id'] !== (int) $original->product_id && $isConfirmed) {
                throw ValidationException::withMessages(['items' => 'تبديل المنتج متاح قبل تأكيد الطلب فقط.']);
            }
            if ($original && isset($row['product_id']) && (int) $row['product_id'] !== (int) $original->product_id && $order->isRestaurantOrder()) {
                throw ValidationException::withMessages(['items' => 'تبديل منتج المطعم يتم من شاشة الكاشير للحفاظ على خياراته.']);
            }
            if ($original && isset($row['product_id']) && (int) $row['product_id'] !== (int) $original->product_id
                && ($original->product_variant_id || $original->modifiers->isNotEmpty())) {
                throw ValidationException::withMessages(['items' => 'لا يمكن تبديل منتج له حجم أو إضافات محفوظة؛ أنشئ طلبًا جديدًا لهذا التغيير.']);
            }
        }

        // Build a map of new quantities keyed by order_item id
        $newQtyMap = [];
        foreach ($data['items'] ?? [] as $row) {
            $newQtyMap[(int) $row['id']] = (float) $row['quantity'];
        }

        return DB::transaction(function () use ($order, $data, $user, $isConfirmed, $newQtyMap, $newItems) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);


            // TISH-HOSPITALITY-LOCKED-ARRANGEMENT-V1
            // Revalidate hospitality after acquiring the order lock.

            $lockedArrangement =
                $order->getRawOriginal('payment_arrangement');

            $incomingArrangement =
                $data['payment_arrangement'] ?? null;

            if ($incomingArrangement instanceof \BackedEnum) {
                $incomingArrangement =
                    $incomingArrangement->value;
            }

            if (
                $lockedArrangement === 'complimentary'
                || $incomingArrangement === 'complimentary'
            ) {
                throw ValidationException::withMessages([
                    'payment_arrangement' =>
                        'تم اعتماد الحساب كضيافة. حدّث بيانات الطلب قبل المتابعة.',
                ]);
            }

            // TISH-HOSPITALITY-REPRICE-GUARD
            // Prevent legacy repricing from restoring free line prices.
            if ($order->items()
                ->where('is_complimentary', true)
                ->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => 'يحتوي الطلب على أصناف ضيافة معتمدة. استخدم إجراءات الضيافة المخصصة.',
                ]);
            }

            $order->load(['items.product', 'items.modifiers']);

            // Check *inside* the order lock: concurrent KDS dispatch also locks
            // this order, so a cashier can never validate an outdated kitchen state.
            $currentConfirmed = $order->statusValue() === 'confirmed';
            if ($currentConfirmed !== $isConfirmed || ! in_array($order->statusValue(), ['draft', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'حالة الطلب تغيرت أثناء التعديل. حدّث الصفحة وأعد المحاولة.',
                ]);
            }
            // TISH-CONFIRMED-QUANTITY-PERMISSIONS-V1
            // Quantity reductions must not bypass cancellation permissions.
            if (
                $currentConfirmed
                && $order->isRestaurantOrder()
                && !$user->isAdmin()
            ) {
                $hasReduction = $order->items->contains(
                    fn ($item) =>
                        array_key_exists((int) $item->id, $newQtyMap)
                        && (float) $newQtyMap[(int) $item->id]
                            < (float) $item->quantity
                );

                if ($hasReduction) {
                    abort_unless(
                        $user->can('cancel', $order)
                        && $user->checkPermissionTo(
                            'restaurant_pos.kitchen.cancel_line', 'web'
                        )
                        && $user->checkPermissionTo(
                            'restaurant_pos.cancellation.restore', 'web'
                        ),
                        403,
                        'لا تملك صلاحية تخفيض كمية صنف مؤكد وإرجاع مخزونه.'
                    );
                }
            }

            $this->kitchenTicketService->assertOrderItemChangesAllowed(
                $order,
                $data['items'] ?? []
            );
            // ── Inventory sync for confirmed orders ───────────────────────────
            // Runs before OrderItem quantities change, using the frozen stock plan.
            if ($isConfirmed && ! empty($newQtyMap)) {
                $this->restaurantOrderInventoryService
                    ->syncConfirmedQuantities(
                        $order,
                        $newQtyMap,
                        $user
                    );
            }

            // ── Header fields ─────────────────────────────────────────────────────
            $oldValues = $order->only(['customer_id', 'payment_arrangement', 'notes']);
            $oldArrangement = $order->getRawOriginal('payment_arrangement');
            $oldCustomerId = (int) $order->customer_id;
            $oldTotal = (float) $order->total_amount;

            $order->update([
                'customer_id'         => $data['customer_id'] ?? null,
                'payment_arrangement' => $data['payment_arrangement'],
                'notes'               => $data['notes'] ?? null,
            ]);

            // ── Item quantities ───────────────────────────────────────────────────
            if (! empty($newQtyMap) || $newItems) {
                $subtotal = '0';

                foreach ($order->items as $item) {
                    if (! isset($newQtyMap[$item->id])) {
                        $subtotal = bcadd($subtotal, (string) $item->line_total, 3);
                        continue;
                    }

                    $newQty    = $newQtyMap[$item->id];
                    $oldQty    = (float) $item->quantity;
                    $delta     = $newQty - $oldQty;
                    $lineTotal = bcmul((string) $newQty, (string) $item->unit_price, 3);

                    $itemUpdate = [
                        'quantity'   => $newQty,
                        'line_total' => $lineTotal,
                    ];

                    $incomingRow = collect($data['items'])
                        ->first(
                            fn ($row) => (int) ($row['id'] ?? 0) === (int) $item->id
                        );

                    if (! $isConfirmed && isset($incomingRow['product_id']) && (int) $incomingRow['product_id'] !== (int) $item->product_id) {
                        $product = $this->editableProduct((int) $incomingRow['product_id'], (int) $order->location_id);
                        $itemUpdate['product_id'] = $product->id;
                        $itemUpdate['product_name'] = $product->name_ar ?: $product->name;
                        $itemUpdate['unit_price'] = $product->getEffectivePriceForLocation((int) $order->location_id);
                        $lineTotal = bcmul((string) $newQty, (string) $itemUpdate['unit_price'], 3);
                        $itemUpdate['line_total'] = $lineTotal;
                    }

                    if (
                        is_array($incomingRow)
                        && array_key_exists('kitchen_notes', $incomingRow)
                    ) {
                        $itemUpdate['kitchen_notes'] =
                            trim((string) ($incomingRow['kitchen_notes'] ?? '')) ?: null;
                    }

                    $item->update($itemUpdate);

                    // Keep modifier monetary snapshots consistent when only the
                    // sold line quantity changes after confirmation.
                    foreach ($item->modifiers as $selectedModifier) {
                        $selectedModifier->update([
                            'total_delta_snapshot' => bcmul(
                                bcmul(
                                    (string) $selectedModifier->price_delta_snapshot,
                                    (string) max(1, (int) $selectedModifier->quantity),
                                    3
                                ),
                                (string) $newQty,
                                3
                            ),
                        ]);
                    }

                    $subtotal = bcadd($subtotal, $lineTotal, 3);
                }

                foreach ($newItems as $row) {
                    $product = $this->editableProduct((int) $row['product_id'], (int) $order->location_id);
                    $price = $product->getEffectivePriceForLocation((int) $order->location_id);
                    $lineTotal = bcmul((string) $row['quantity'], (string) $price, 3);
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name_ar ?: $product->name,
                        'quantity' => $row['quantity'],
                        'unit_price' => $price,
                        'line_total' => $lineTotal,
                    ]);
                    $subtotal = bcadd($subtotal, $lineTotal, 3);
                }

                $paid = $order->payments()->withSum('refunds as refunded_amount', 'amount')
                    ->whereIn('status', ['confirmed', 'corrected', 'refunded'])
                    ->get()->sum(fn ($payment) => max(0, (float) $payment->amount - (float) ($payment->refunded_amount ?? 0)));
                $paid = max($paid, (float) ($order->invoice?->paid_amount ?? 0));
                // Reprice with the original manual + channel discount snapshot.
                // Resetting total_amount to subtotal silently drops discounts.
                $order->update(['subtotal' => $subtotal]);
                if ($order->sales_channel_id) {
                    $this->salesChannelService->apply(
                        $order,
                        (int) $order->sales_channel_id,
                        (string) ($order->discount_type ?? 'none'),
                        $order->discount_value ?? 0,
                    );
                } else {
                    // TISH-ORDER-DISCOUNT-SYNC-V2881
                    // Do not silently discard legacy financial components.
                    if (abs((float) $order->discount_amount) > 0.004
                        || abs((float) ($order->channel_discount_amount ?? 0)) > 0.004
                        || abs((float) $order->tax_amount) > 0.004
                        || abs((float) ($order->delivery_fee ?? 0)) > 0.004
                        || abs((float) ($order->discount_value ?? 0)) > 0.004) {
                        throw ValidationException::withMessages([
                            'items' => 'لا يمكن إعادة تسعير طلب بلا قناة بيع يحتوي على خصم أو ضريبة أو رسوم توصيل. راجع المسؤول المالي.',
                        ]);
                    }
                    $order->update(['total_amount' => $subtotal]);
                }
                if ($paid > (float) $order->total_amount + 0.004) {
                    throw ValidationException::withMessages(['items' => 'الإجمالي بعد الخصومات أقل من المدفوع المؤكد. سوِّ فرق الدفع أولًا.']);
                }

                if (! $isConfirmed && $order->payments()->exists()) {
                    $pending = $order->payments()->where('status', 'pending_verification')->exists();
                    $order->update(['payment_status' => $paid <= 0
                        ? ($pending ? 'pending_payment_verification' : 'payment_pending')
                        : ($paid + 0.004 >= (float) $order->total_amount ? 'paid' : 'partially_paid')]);
                }


            }

            if ($isConfirmed) {
                $previousCost = round((float) $order->items()->sum('cost_total_snapshot'), 2);
                // Keep the original confirmation unit-cost snapshot immutable.
                // Quantity changes only recalculate total cost/revenue allocation.
                $this->costingService->recalculateConfirmedOrder(
                    $order->fresh(['items'])
                );
                app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                    ->orderCostDifference($order, $previousCost, $user);
            }

            // ── Invoice sync (confirmed orders only) ─────────────────────────────
            // A confirmed order already has a linked invoice. Keep its customer,
            // subtotal, total, remaining balance, and line items in sync so
            // financial records stay consistent after an edit.
            if ($isConfirmed) {
                $order->load('invoice.items');
                $invoice = $order->invoice;

                if ($invoice) {
                    $freshOrder   = $order->fresh(['items']);
                    $previousInvoiceTotal = (float) $invoice->total_amount;
                    $paidAmount   = (float) ($invoice->paid_amount ?? 0);
                    $newSubtotal  = (float) $freshOrder->subtotal;
                    $newTotal     = (float) $freshOrder->total_amount;
                    $newRemaining = max(0, $newTotal - $paidAmount);

                    $invoice->update([
                        'customer_id'     => $freshOrder->customer_id,
                        'subtotal'        => $newSubtotal,
                        'discount_amount' => $freshOrder->discount_amount ?? 0,
                        'tax_amount'      => $freshOrder->tax_amount ?? 0,
                        'total_amount'    => $newTotal,
                        'remaining_amount'=> $newRemaining,
                    ]);

                    // Preserve the original posting and journalize only the
                    // change in a confirmed invoice, within this transaction.
                    $this->financialPosting->saleAdjustment($invoice->fresh(), $previousInvoiceTotal, $user);

                    // New invoices carry order_item_id so two Latte lines with
                    // different sizes/modifiers never overwrite each other.
                    $invoiceItemsByOrderItem = $invoice->items
                        ->whereNotNull('order_item_id')
                        ->keyBy('order_item_id');

                    $legacyByProduct = $invoice->items
                        ->whereNull('order_item_id')
                        ->groupBy('product_id');

                    foreach ($freshOrder->items as $orderItem) {
                        $invItem = $invoiceItemsByOrderItem->get($orderItem->id);

                        // Backward compatibility for invoices created before the
                        // order_item_id migration.
                        if (! $invItem) {
                            $legacyGroup = $legacyByProduct->get($orderItem->product_id);
                            $invItem = $legacyGroup?->shift();
                        }

                        if ($invItem) {
                            $invItem->update([
                                'quantity'   => $orderItem->quantity,
                                'line_total' => $orderItem->line_total,
                            ]);
                        }
                    }
                }
            }

            // Editing must not open credit that creating the order would refuse.
            // Lowering an existing credit order stays possible at any balance.
            $creditOrder = $order->fresh(['invoice']);
            $creditStarted = $oldArrangement !== 'on_account';
            if ($creditOrder->getRawOriginal('payment_arrangement') === 'on_account'
                && ($creditStarted
                    || (int) $creditOrder->customer_id !== $oldCustomerId
                    || (float) $creditOrder->total_amount > $oldTotal + 0.004)) {
                if ($creditStarted && $creditOrder->isRestaurantOrder()) {
                    \App\Support\PosPermissions::require($user, 'payments.credit');
                }
                $this->assertCreditAllowed($creditOrder, ['payment_arrangement' => 'on_account']);
            }

            // ── Activity log ──────────────────────────────────────────────────────
            ActivityLogger::log(
                userId:     $user->id,
                action:     'order.updated',
                module:     'orders',
                recordType: 'orders',
                recordId:   $order->id,
                oldValues:  $oldValues,
                newValues:  $order->fresh()->only(['customer_id', 'payment_arrangement', 'notes']),
                metadata:   ['location_id' => $order->location_id],
            );

            return $order->fresh();
        });
    }

    private function editableProduct(int $productId, int $locationId): Product
    {
        $product = Product::query()->active()->findOrFail($productId);
        if ($product->isVariantProduct()) {
            throw ValidationException::withMessages(['items' => 'هذا المنتج له مقاسات أو متغيرات؛ اختره من شاشة البيع المناسبة.']);
        }
        if ($product->locationProducts()->exists()
            && ! $product->locationProducts()->where('location_id', $locationId)->where('is_available', true)->exists()) {
            throw ValidationException::withMessages(['items' => 'المنتج المختار غير متاح في فرع الطلب.']);
        }
        return $product;
    }

    public function cancelOrder(Order $order, string $reason, User $user, ?string $stockDisposition = null, array $lineDispositions = []): Order
    {
        $order = DB::transaction(function () use ($order, $reason, $user, $stockDisposition, $lineDispositions) {
            $order = Order::query()
                ->with(['items.product', 'invoice.customerPaymentAllocations'])
                ->lockForUpdate()
                ->findOrFail($order->id);
            $oldStatus = $order->statusValue();

            // TISH-CANCELLATION-SERVICE-PERMISSIONS-V1
            abort_unless($user->can('cancel', $order), 403);


            if (! in_array($oldStatus, ['draft', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'لا يمكن إلغاء الطلب من حالته الحالية.',
                ]);
            }

            $netCollected = $order->payments()
                ->withSum('refunds as refunded_amount', 'amount')
                ->whereIn('status', ['confirmed', 'corrected', 'refunded'])
                ->get()
                ->sum(fn ($payment): float => max(
                    0,
                    (float) $payment->amount - (float) ($payment->refunded_amount ?? 0)
                ));

            if ($netCollected > 0.004) {
                throw ValidationException::withMessages([
                    'order' => sprintf(
                        'لا يمكن إلغاء الطلب قبل استرداد صافي التحصيل المرتبط به بالكامل: ₪%.2f.',
                        $netCollected
                    ),
                ]);
            }

            $kitchenStarted = false;
            $restoreStock = false;
            $restoreCost = null;
            $wasteCost = 0.0;
            $dispositions = [];
            if ($oldStatus === 'confirmed') {
                $items = $order->items()->where('quantity', '>', 0)->orderBy('id')->lockForUpdate()->get();
                $tickets = $order->isRestaurantOrder()
                    ? $order->kitchenTickets()->orderBy('id')->lockForUpdate()->get()
                    : collect();
                $kitchenLines = \App\Models\KitchenTicketItem::query()
                    ->whereIn('kitchen_ticket_id', $tickets->pluck('id'))
                    ->orderBy('id')->lockForUpdate()->get()->groupBy('order_item_id');
                $kitchenStarted = $tickets->contains(fn ($ticket) =>
                    $ticket->started_at || $ticket->ready_at || $ticket->served_at
                    || in_array($ticket->statusValue(), ['preparing', 'ready', 'served'], true));

                if (! $order->isRestaurantOrder() && ! in_array($stockDisposition, [null, 'restore'], true)) {
                    throw ValidationException::withMessages(['stock_disposition' => 'هذه المعالجة متاحة لطلبات المطعم فقط.']);
                }

                if (! in_array($stockDisposition, [null, 'restore', 'retain', 'waste', 'split', 'auto'], true)) {
                    throw ValidationException::withMessages(['stock_disposition' => 'طريقة معالجة المخزون غير صالحة.']);
                }

                // TISH-AUTO-CANCELLATION-V1
                $mode = $stockDisposition ?? 'restore';
                $automatic = $mode === 'auto';

                // "auto" is not a permission of its own: it always needs the
                // restore permission, and each line is checked again below
                // against the treatment the server actually selects for it.
                if ($order->isRestaurantOrder() && !$user->isAdmin()) {
                    abort_unless(
                        $user->checkPermissionTo(
                            'restaurant_pos.cancellation.' . ($automatic ? 'restore' : $mode), 'web'
                        ),
                        403,
                        'لا تمتلك صلاحية معالجة المخزون بهذه الطريقة.'
                    );
                }

                if ($mode === 'split' && count($lineDispositions) !== $items->count()) {
                    throw ValidationException::withMessages(['stock_disposition' => 'حدد معالجة كل صنف في الطلب.']);
                }

                foreach ($items as $item) {
                    $id = (int) $item->id;
                    $choice = $mode === 'split'
                        ? ($lineDispositions[$id] ?? null)
                        : ($automatic ? 'restore' : $mode);
                    if (! in_array($choice, ['restore', 'retain', 'waste'], true)) {
                        throw ValidationException::withMessages(['stock_disposition' => 'حدد معالجة الصنف: '.$item->product_name]);
                    }
                    $lines = $kitchenLines->get($id, collect());
                    $started = $lines->contains(fn ($line) =>
                        $line->started_at || $line->ready_at || $line->served_at
                        || in_array($line->status?->value ?? $line->status, ['preparing', 'ready', 'served'], true));
                    $served = $lines->contains(fn ($line) =>
                        $line->served_at || ($line->status?->value ?? $line->status) === 'served');
                    // Missing routing is not evidence that a prepared order
                    // still has reusable stock; require a conservative choice.
                    if ($lines->isEmpty() && $kitchenStarted) {
                        $started = true;
                        $served = $tickets->contains(fn ($ticket) => $ticket->served_at || $ticket->statusValue() === 'served');
                    }
                    // A parent ticket may have advanced independently of a legacy line.
                    foreach ($lines as $line) {
                        $parent = $tickets->firstWhere('id', $line->kitchen_ticket_id);
                        if ($parent) {
                            $started = $started || (bool) ($parent->started_at || $parent->ready_at || $parent->served_at
                                || in_array($parent->statusValue(), ['preparing', 'ready', 'served'], true));
                            $served = $served || (bool) ($parent->served_at || $parent->statusValue() === 'served');
                        }
                    }
                    if ($automatic) {
                        $choice = $started ? 'retain' : 'restore';
                    }

                    if ($order->isRestaurantOrder() && !$user->isAdmin()) {
                        abort_unless(
                            $user->checkPermissionTo(
                                'restaurant_pos.cancellation.' . $choice, 'web'
                            ),
                            403,
                            'لا تمتلك صلاحية معالجة هذا الصنف بهذه الطريقة.'
                        );
                    }

                    if ($choice === 'restore' && $started) {
                        throw ValidationException::withMessages(['stock_disposition' => 'بدأ تحضير الصنف: '.$item->product_name.'؛ لا يمكن إرجاع مواده تلقائيًا.']);
                    }
                    if ($choice === 'waste' && $served) {
                        throw ValidationException::withMessages(['stock_disposition' => 'تم تسليم الصنف: '.$item->product_name.'؛ استخدم عدم الإرجاع بدل تسجيل هدر غير مؤكد.']);
                    }
                    $dispositions[$id] = $choice;
                }

                $restoreIds = array_keys(array_filter($dispositions, fn ($choice) => $choice === 'restore'));
                $wasteIds = array_keys(array_filter($dispositions, fn ($choice) => $choice === 'waste'));

                // Selective stock reversals and waste must have frozen records;
                // never estimate stock from a changed recipe or today's cost.
                if ($mode === 'split'
                    || ($automatic && count($restoreIds) !== $items->count())
                    || $wasteIds !== []) {
                    $frozen = \App\Models\OrderInventoryConsumption::query()
                        ->where('order_id', $order->id)->whereNull('restored_at')->whereNull('wasted_at')
                        ->where('consumed_quantity', '>', 0)->orderBy('id')->lockForUpdate()->get()
                        ->groupBy('order_item_id');
                    foreach (array_merge($restoreIds, $wasteIds) as $id) {
                        if ($frozen->get($id, collect())->isEmpty()) {
                            throw ValidationException::withMessages(['stock_disposition' => 'لا توجد حركة استهلاك أصلية للصنف #'.$id.'؛ يلزم مراجعة المخزون يدويًا.']);
                        }
                    }
                }

                if ($restoreIds !== []) {
                    $restoreStock = true;
                    $allRestored = count($restoreIds) === $items->count();
                    $restoreCost = $allRestored ? null : round((float) $items->whereIn('id', $restoreIds)->sum('cost_total_snapshot'), 2);
                    $this->restaurantOrderInventoryService->restoreForCancellation(
                        $order, $user, $allRestored ? null : $restoreIds
                    );
                }

                if ($wasteIds !== []) {
                    $wasteCost = round((float) $items->whereIn('id', $wasteIds)->sum('cost_total_snapshot'), 2);
                    \App\Models\OrderInventoryConsumption::query()
                        ->where('order_id', $order->id)->whereIn('order_item_id', $wasteIds)
                        ->whereNull('restored_at')->whereNull('wasted_at')->where('consumed_quantity', '>', 0)
                        ->update(['wasted_at' => now()]);
                }
            }

            $order->payments()
                ->where('status', 'pending_verification')
                ->update([
                    'status' => 'rejected',
                    'rejection_reason' => 'أُلغي الطلب قبل التحقق من الدفعة.',
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                ]);

            if ($order->invoice?->isActive()) {
                $order->invoice->customerPaymentAllocations()->delete();
                $order->invoice->update([
                    'status' => 'cancelled',
                    'cancelled_by' => $user->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => 'إلغاء الطلب: '.trim($reason),
                ]);
                if (
                    $order->getRawOriginal('payment_arrangement')
                        !== 'complimentary'
                ) {
                    $this->financialPosting->saleCancellation(
                        $order->invoice,$user
                    );
                } elseif (
                    bccomp((string)$order->invoice->total_amount,'0.00',2)!==0
                    || $order->payments()->exists()
                ) {
                    throw ValidationException::withMessages([
                        'invoice' =>
                            'توجد حركة مالية غير متوقعة في طلب الضيافة.',
                    ]);
                }
            }

            if ($restoreStock) {
                app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                    ->cancelOrderCost($order, $user, $restoreCost);
            }
            if ($wasteCost > 0) {
                app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                    ->classifyOrderWaste($order, $wasteCost, $user);
            }

            $order->update([
                'status'              => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at'        => now(),
                'cancelled_by'        => $user->id,
                'payment_status'      => 'payment_pending',
            ]);

            // Cancel active kitchen tickets even if Kitchen module was later disabled.
            $this->kitchenTicketService->cancelForOrder(
                $order,
                $user
            );

            ActivityLogger::log(
                userId:     $user->id,
                action:     'order.cancelled',
                module:     'orders',
                recordType: 'orders',
                recordId:   $order->id,
                oldValues:  ['status' => $oldStatus],
                newValues:  ['status' => 'cancelled'],
                metadata:   [
                    'location_id' => $order->location_id,
                    'reason' => $reason,
                    'stock_disposition' => $oldStatus === 'draft' ? 'not_consumed' : ($stockDisposition ?? 'restore'),
                    'line_dispositions' => $dispositions,
                    'waste_cost' => $wasteCost,
                    'kitchen_started' => $kitchenStarted,
                ],
            );

            $fresh = $order->fresh();
            OrderStatusChanged::dispatch($fresh, (string) $oldStatus, 'cancelled', $user);

            return $fresh;
        });


        return $order;
    }

    public function completeOrder(Order $order, User $user): Order
    {
        $oldStatus = $order->status?->value ?? $order->status;

        if ($oldStatus !== 'confirmed') {
            throw ValidationException::withMessages([
                'order' => 'لا يمكن إكمال الطلب إلا بعد تأكيده.',
            ]);
        }

        $order = DB::transaction(function () use ($order, $user): Order {
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedStatus = $locked->status?->value ?? $locked->status;

            if ($lockedStatus !== 'confirmed') {
                throw ValidationException::withMessages([
                    'order' => 'تغيرت حالة الطلب ولا يمكن إكماله الآن.',
                ]);
            }

            $this->kitchenTicketService->assertOrderCanComplete(
                $locked
            );

            $locked->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            ActivityLogger::log(
                userId: $user->id,
                action: 'order.completed',
                module: 'orders',
                recordType: 'orders',
                recordId: $locked->id,
                oldValues: [
                    'status' => 'confirmed',
                ],
                newValues: [
                    'status' => 'completed',
                ],
                metadata: [
                    'location_id' => $locked->location_id,
                    'restaurant_order' => $locked->isRestaurantOrder(),
                ],
            );

            $fresh = $locked->fresh();

            OrderStatusChanged::dispatch(
                $fresh,
                'confirmed',
                'completed',
                $user
            );

            return $fresh;
        });

        NotificationDispatcher::orderStatusChanged(
            $order,
            $oldStatus
        );

        return $order;
    }
}
