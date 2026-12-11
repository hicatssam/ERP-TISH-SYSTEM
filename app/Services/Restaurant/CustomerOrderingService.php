<?php

namespace App\Services\Restaurant;

use App\Enums\PaymentArrangement;
use App\Enums\PaymentStatus;
use App\Enums\RestaurantServiceType;
use App\Models\Customer;
use App\Models\Location;
use App\Models\LocationPaymentAccount;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\SalesChannel;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\CustomerMenuOrderCreatedNotification;
use App\Services\Orders\OrderService;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerOrderingService
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly RestaurantTableService $tables
    ) {
    }

    public function create(
        Location $location,
        array $data
    ): Order {
        if (! $location->is_active || ! $location->isBranch()) {
            throw ValidationException::withMessages([
                'location' => 'الفرع غير متاح للطلب حالياً.',
            ]);
        }

        if (! (bool) SystemSetting::get('customer_menu_enabled', true)) {
            throw ValidationException::withMessages([
                'menu' => 'الطلب من المنيو متوقف مؤقتاً.',
            ]);
        }

        $requestToken = (string) $data['request_token'];

        $existing = Order::query()
            ->where('order_source', 'customer_menu')
            ->where(function ($query) use ($requestToken): void {
                $query
                    ->where('public_request_id', $requestToken)
                    ->orWhere('public_request_token', $requestToken);
            })
            ->first();

        if ($existing) {
            // Request tokens are unique across branches. A retry must never
            // expose or modify an order belonging to another route location.
            if ((int) $existing->location_id !== (int) $location->id) {
                throw ValidationException::withMessages([
                    'request_token' => 'رمز الطلب مرتبط بفرع آخر. افتح إتمام الطلب من هذا الفرع وحاول مجدداً.',
                ]);
            }

            // A retry returns the original result without rewriting reviewed payments.
            return $existing->fresh([
                'items',
                'customer',
                'location',
                'restaurantTable',
                'payments.paymentMethod',
            ]);
        }

        $paymentContext = $this->resolvePaymentContext($location, $data);

        $serviceType = RestaurantServiceType::from(
            (string) $data['service_type']
        );

        $this->assertServiceTypeEnabled($serviceType);

        $table = $this->resolveTable(
            $location,
            $serviceType,
            $data['restaurant_table_id'] ?? null,
            $data['qr_token'] ?? null
        );

        $items = $this->validatedMenuItems(
            $location,
            $serviceType,
            $data['items'] ?? []
        );

        $channel = $this->resolveSalesChannel();
        $actor = $this->resolveInternalActor();

        // QR-TABLE-SESSION-V1
        $openedSession = null;
        $newlyOpened = false;

        $order = DB::transaction(function () use (
            $location,
            $data,
            $serviceType,
            $table,
            $items,
            $channel,
            $actor,
            $paymentContext,
            &$openedSession,
            &$newlyOpened
        ): Order {
            // Recheck the real schedule at acceptance, before any new order side effects.
            app(\App\Services\Restaurant\MealScheduleService::class)->assertOrderable((int) $location->id, array_column($items, 'product_id'));
            $customer = $this->upsertCustomer(
                $location,
                (string) $data['name'],
                (string) $data['phone'],
                $data['address'] ?? null
            );

            // Both historical customer-menu migrations accept UUIDs. Keeping
            // the tracking token at 36 characters also works on installations
            // where public_token was originally created with $table->uuid().
            $publicToken = (string) Str::uuid();
            $requestToken = (string) $data['request_token'];

            $notes = collect([
                $serviceType === RestaurantServiceType::Outdoor
                    ? 'بيانات السيارة: ' . ($data['car_type'] ?? '')
                        . ' | اللون: ' . ($data['car_color'] ?? '')
                        . ' | الموقف: ' . ($data['parking_spot'] ?? '')
                    : null,
                filled($data['notes'] ?? null)
                    ? 'ملاحظة العميل: ' . trim((string) $data['notes'])
                    : null,

                $serviceType === RestaurantServiceType::Delivery
                    && filled($data['address'] ?? null)
                        ? 'عنوان التوصيل: ' . trim((string) $data['address'])
                        : null,
            ])
                ->filter()
                ->implode(PHP_EOL);

            if (
                $serviceType === RestaurantServiceType::DineIn
                && $table
            ) {
                /*
                 * Public customer ordering reserves only a currently available
                 * table. RestaurantTableService::open() locks the table/session,
                 * so two customers cannot reserve the same table concurrently.
                 */
                [$openedSession, $newlyOpened] = $this->tables->resolveForOrder(
                    $table,
                    $actor,
                    1
                );
            }

            $payload = [
                'location_id' => (int) $location->id,
                'customer_id' => (int) $customer->id,
                'guest_name' => (string) $data['name'],
                'guest_phone' => (string) $data['phone'],
                'delivery_address' => filled($data['address'] ?? null)
                    ? trim((string) $data['address'])
                    : null,
                'payment_arrangement' => $paymentContext['arrangement']->value,
                'sales_channel_id' => (int) $channel->id,
                'discount_type' => 'none',
                'discount_value' => 0,
                'notes' => $notes !== '' ? $notes : null,
                'items' => $items,
                'restaurant_service_type' => $serviceType->value,
                'restaurant_table_id' => $table?->id,
                'restaurant_table_session_id' => $openedSession?->id,
                'waiter_id' => null,
                'guest_count' => $serviceType === RestaurantServiceType::DineIn
                    ? 1
                    : null,

                /*
                 * Persist public source data in OrderService::createOrder itself.
                 * This must exist before OrderCreated is dispatched so the normal
                 * staff listener can distinguish customer-menu orders and avoid
                 * duplicate notifications.
                 */
                'order_source' => 'customer_menu',
                'public_token' => $publicToken,
                // public_request_id is the original column; the later
                // public_request_token column is kept in sync for backwards
                // compatibility with older controller/database revisions.
                'public_request_id' => $requestToken,
                'public_request_token' => $requestToken,
                'public_order_meta' => [
                    'customer_name' => (string) $data['name'],
                    'customer_phone' => (string) $data['phone'],
                    'delivery_address' => $data['address'] ?? null,
                    'vehicle' => $serviceType === RestaurantServiceType::Outdoor
                        ? [
                            'type' => $data['car_type'],
                            'color' => $data['car_color'],
                            'parking_spot' => $data['parking_spot'],
                        ]
                        : null,
                    'submitted_at' => now()->toIso8601String(),
                    'source' => 'customer_menu',
                    'restaurant_table_id' => $table?->id,
                    'restaurant_table_session_id' => $openedSession?->id,
                ],
            ];

            /*
             * Important:
             * Public orders are ALWAYS created as draft requests.
             * Existing staff confirmation then performs costing, inventory
             * consumption, invoice creation and KDS dispatch.
             */
            $order = $this->orders->createOrder(
                $payload,
                $actor,
                false
            );

            // Persist the initial kitchen estimate once; reloading/polling must not
            // restart the customer's countdown or rewrite the original deadline.
            $statusService = app(CustomerOrderStatusService::class);
            $estimatedMinutes = $statusService->payload($order)['estimated_ready_minutes'] ?? null;
            $meta = $order->public_order_meta ?? [];
            $meta['preparation_snapshot'] = $statusService->preparationSnapshot($order);
            if ($estimatedMinutes !== null && $estimatedMinutes > 0) {
                $meta['estimated_ready_at'] = now()
                    ->addMinutes((int) $estimatedMinutes)->toIso8601String();
            }
            $order->public_order_meta = $meta;
            $order->save();


            // TISH-QR-STOCK-GUARD-V14

            // Preview the actual validated draft order.
            // No stock movements or reservations are
            // created at this stage.

            $stockPreview = app(
                \App\Services\Restaurant\RestaurantOrderInventoryService::class
            )->previewSaleAvailability(
                $order->fresh([
                    'items.product',
                    'items.productVariant',
                    'items.modifiers.modifier.ingredientAdjustments',
                ])
            );

            if (!$stockPreview['available']) {

                // Public error: do not disclose the
                // actual quantities or internal costs.

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'items' => [
                        'بعض الأصناف أو الإضافات المختارة غير متوفرة حالياً. يرجى تحديث السلة وإعادة المحاولة.',
                    ],
                ]);
            }

            $this->syncPublicPayment($order, $location, $data, $actor, $paymentContext);

            return $order->fresh([
                'items',
                'customer',
                'location',
                'restaurantTable',
                'restaurantTableSession',
            ]);
        });

        if ($openedSession && $newlyOpened) {
            $this->tables->notifyOpened(
                $openedSession->fresh([
                    'table.area',
                    'location',
                    'openedBy.employee',
                ])
            );
        }

        /*
         * Public customer order alert:
         * - Admin always receives it.
         * - Same-branch users receive it when they have any order/POS permission.
         * - Global restaurant viewers receive it across branches.
         *
         * This is deliberately synchronous database notification so the cashier
         * sees it immediately without depending on a queue worker.
         */
        NotificationDispatcher::notifyLocationAndAdmins(
            locationId: (int) $order->location_id,
            notification: new CustomerMenuOrderCreatedNotification(
                $order->fresh([
                    'customer',
                    'location',
                    'restaurantTable.area',
                    'items',
                ])
            ),
            permissions: [
                'orders.view',
                'orders.create',
                'orders.update',
                'orders.confirm',
                'restaurant_pos.use',
            ],
            globalPermissions: [
                'restaurant.view_all_locations',
            ],
        );

        return $order;
    }

    private function resolvePaymentContext(Location $location, array $data): array
    {
        $method = PaymentMethod::query()
            ->whereKey((int) ($data['payment_method_id'] ?? 0))
            ->where('is_active', true)
            ->whereHas('locationPaymentMethods', function ($query) use ($location): void {
                $query
                    ->where('location_id', $location->id)
                    ->where('is_active', true);
            })
            ->first();

        if (! $method) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'طريقة الدفع المحددة غير متاحة في هذا الفرع.',
            ]);
        }

        if (! app(\App\Services\Payments\PaymentCheckoutSettings::class)
            ->permitsCustomerMethodType((string) $method->type)) {
            throw ValidationException::withMessages([
                'payment_method_id' => 'طريقة الدفع هذه معطلة في إعدادات طلب العميل.',
            ]);
        }

        $isCash = (string) $method->type === 'cash';

        // TISH-FLEX-PAYMENT-V262
        $requiresVerification =
            $method->requiresCustomerVerification();
        $account = null;

        if (! $isCash) {
            $activeAccounts = LocationPaymentAccount::query()
                ->where('location_id', $location->id)
                ->where('payment_method_id', $method->id)
                ->where('is_active', true);

            if ($activeAccounts->exists()) {
                $accountId = (int) ($data['payment_account_id'] ?? 0);
                $account = (clone $activeAccounts)->find($accountId);

                if (! $account) {
                    throw ValidationException::withMessages([
                        'payment_account_id' => 'اختر حساب التحويل الصحيح لهذا الفرع.',
                    ]);
                }
            }

            // TISH-FLEX-EVIDENCE-V262
            if ($requiresVerification) {

                $mode = $data['payment_evidence_mode'] ?? 'upload';

                // TISH-MANUAL-EVIDENCE-V2

                if (
                    $mode === 'manual'
                    && blank($data['sender_account_last4'] ?? null)
                    && blank($data['claimed_transfer_at'] ?? null)
                ) {
                    throw ValidationException::withMessages([
                        'sender_account_last4' =>
                            'أدخل آخر أربعة أرقام من الحساب أو وقت التحويل التقريبي.',
                    ]);
                }


                // TISH-PAYMENT-POLICY-V277
                if (! in_array($mode, $method->customerEvidenceModes(), true)) {
                    throw ValidationException::withMessages([
                        'payment_evidence_mode' => 'طريقة الإثبات المحددة غير متاحة لطريقة الدفع الحالية. حدّث الصفحة واختر إحدى الطرق المتاحة.',
                    ]);
                }

                if ($mode === 'upload'
                    && ! (($data['payment_proof'] ?? null) instanceof UploadedFile)) {
                    throw ValidationException::withMessages([
                        'payment_proof' => 'أرفق إشعار التحويل أو اختر طريقة إثبات أخرى.',
                    ]);
                }

                if ($mode === 'reference'
                    && blank($data['payment_reference'] ?? null)) {
                    throw ValidationException::withMessages([
                        'payment_reference' => 'أدخل رقم مرجع العملية.',
                    ]);
                }

                if (in_array($mode, ['reference', 'manual'], true)
                    && blank($data['sender_name'] ?? null)) {
                    throw ValidationException::withMessages([
                        'sender_name' => 'أدخل اسم صاحب الحساب المحوّل منه.',
                    ]);
                }

            } elseif ((bool) $method->requires_reference
                && blank($data['payment_reference'] ?? null)) {
                throw ValidationException::withMessages([
                    'payment_reference' => 'أدخل رقم مرجع عملية الدفع.',
                ]);
            }
        }

        return [
            'method' => $method,
            'account' => $account,
            'is_cash' => $isCash,
            'requires_verification' => $requiresVerification,
            'arrangement' => $isCash
                ? PaymentArrangement::PayOnPickup
                : ($requiresVerification
                    ? PaymentArrangement::PendingVerification
                    : PaymentArrangement::PayNow),
        ];
    }

    private function syncPublicPayment(
        Order $order,
        Location $location,
        array $data,
        User $actor,
        ?array $context = null
    ): void {
        // TISH-PAYMENT-RETRY-V282
        if (
            filled($order->customer_payment_retry_used_at)
            || $order->payments()
                ->where('status', 'rejected')
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'payment' =>
                    'تابع إعادة تقديم الحوالة من صفحة تتبع الطلب.',
            ]);
        }

        $context ??= $this->resolvePaymentContext($location, $data);

        if ($context['is_cash']) {
            $order->forceFill([
                'payment_arrangement' => PaymentArrangement::PayOnPickup->value,
                'payment_status' => 'payment_pending',
            ])->save();

            return;
        }

        $method = $context['method'];
        $account = $context['account'];
        $requiresVerification = (bool) $context['requires_verification'];
        $proofPath = null;

        // TISH-TRANSFER-METADATA-V278

        $evidenceMode = $requiresVerification
            ? ($data['payment_evidence_mode'] ?? 'upload')
            : null;

        $usesSenderDetails = in_array(
            $evidenceMode,
            ['reference', 'manual'],
            true
        );

        $claimedTransferAt = null;

        if (
            $evidenceMode === 'manual'
            && filled($data['claimed_transfer_at'] ?? null)
        ) {
            $localValue = (string) $data['claimed_transfer_at'];

            $claimedTransferAt =
                \App\Support\BusinessTime::fromLocal($localValue);

            if (
                $claimedTransferAt
                    ->setTimezone(\App\Support\BusinessTime::timezone())
                    ->format('Y-m-d\TH:i') !== $localValue
                || $claimedTransferAt->greaterThan(now()->addMinutes(5))
            ) {
                throw ValidationException::withMessages([
                    'claimed_transfer_at' =>
                        'تحقق من وقت التحويل؛ لا يمكن أن يكون في المستقبل.',
                ]);
            }
        }

        $senderLast4 = $evidenceMode === 'manual'
            && filled($data['sender_account_last4'] ?? null)
            ? (string) $data['sender_account_last4']
            : null;

        if (($data['payment_proof'] ?? null) instanceof UploadedFile) {
            $file = $data['payment_proof'];
            $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
            try {
                $proofPath = $file->storeAs(
                    'payment-proofs/customer-menu/' . $order->id,
                    'proof-' . ($order->public_request_id ?: $order->public_request_token) . '.' . $extension,
                    'local'
                );
            } catch (\League\Flysystem\FilesystemException $exception) {
                report($exception);
                throw ValidationException::withMessages([
                    'payment_proof' => 'تعذر حفظ إثبات الدفع. حاول مرة أخرى أو اختر الدفع عند الاستلام.',
                ]);
            }

            if (! $proofPath) {
                throw ValidationException::withMessages([
                    'payment_proof' => 'تعذر حفظ إثبات الدفع. حاول مرة أخرى أو اختر الدفع عند الاستلام.',
                ]);
            }
        }

        DB::transaction(function () use (
            $order,
            $location,
            $data,
            $actor,
            $method,
            $account,
            $requiresVerification,
            $proofPath,
            $context,
            $evidenceMode,
            $senderLast4,
            $claimedTransferAt
        ): void {
            $payment = Payment::query()
                ->where('order_type', 'order')
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            $referenceParts = collect([
                filled($data['payment_reference'] ?? null)
                    ? trim((string) $data['payment_reference'])
                    : null,
            ])->filter()->implode(' | ');

            $attributes = [
                'payment_method_id' => (int) $method->id,
                'location_payment_account_id' => $account?->id,
                'location_id' => (int) $location->id,
                'amount' => (float) $order->total_amount,
                'status' => $requiresVerification
                    ? PaymentStatus::PendingVerification->value
                    : PaymentStatus::Confirmed->value,
                'reference_number' => $referenceParts !== '' ? $referenceParts : null,
                'sender_name' => filled($data['sender_name'] ?? null)
                    ? trim((string) $data['sender_name'])
                    : null,
                'customer_evidence_mode' => $evidenceMode,
                'sender_account_last4' => $senderLast4,
                'claimed_transfer_at' => $claimedTransferAt,
                'received_by' => (int) $actor->id,
                'paid_at' => now(),
            ];

            if ($proofPath) {
                $attributes['payment_proof'] = $proofPath;
            }

            if ($payment) {
                // A repeated public request must not re-date or mutate a
                // confirmed financial collection.
                if (in_array($payment->statusValue(), ['confirmed', 'corrected', 'refunded'], true)) {
                    if ((int) $payment->payment_method_id !== (int) $method->id
                        || abs((float) $payment->amount - (float) $attributes['amount']) > 0.004
                        || $requiresVerification) {
                        throw ValidationException::withMessages([
                            'payment' => 'تم تثبيت الدفعة مسبقًا؛ استخدم إجراء تصحيح مالي موثق.',
                        ]);
                    }
                    $attributes['status'] = $payment->statusValue();
                    $attributes['paid_at'] = $payment->paid_at;
                }
                $payment->forceFill($attributes)->save();
            } else {
                $payment = Payment::query()->create(array_merge($attributes, [
                    'order_type' => 'order',
                    'order_id' => (int) $order->id,
                ]));
            }

            // TISH-MULTIPLE-CHECKOUT-PROOFS-V29127272
            $extraProofs = $data['additional_payment_proofs'] ?? [];

            if (! empty($extraProofs)) {
                if (
                    ! $proofPath
                    || count($extraProofs) > 4
                    || ($data['payment_evidence_mode'] ?? 'upload') !== 'upload'
                ) {
                    throw ValidationException::withMessages([
                        'payment_proof' => 'تحقق من إشعارات التحويل المرفقة.',
                    ]);
                }

                foreach ($extraProofs as $index => $extraProof) {
                    if (! $extraProof instanceof UploadedFile
                        || ! $extraProof->isValid()
                        || $extraProof->getSize() > 5 * 1024 * 1024
                        || ! in_array($extraProof->getMimeType(), [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                            'application/pdf',
                        ], true)
                    ) {
                        throw ValidationException::withMessages([
                            'payment_proof' => 'أحد إشعارات التحويل غير صالح.',
                        ]);
                    }

                    $extraPath = $extraProof->store(
                        'payment-proofs/customer-menu/'
                        . $order->id . '/attachments',
                        'local'
                    );

                    if (! $extraPath) {
                        throw ValidationException::withMessages([
                            'payment_proof' => 'تعذر حفظ أحد الإشعارات.',
                        ]);
                    }

                    try {
                        $payment->proofs()->create([
                            'path' => $extraPath,
                            'position' => $index + 2,
                        ]);
                    } catch (\Throwable $exception) {
                        Storage::disk('local')->delete($extraPath);
                        throw $exception;
                    }
                }
            }

            if (! $requiresVerification) {
                app(\App\Services\Finance\FinancialPostingService::class)
                    ->collection($payment, $actor);
            }

            $order->forceFill([
                'payment_arrangement' => $context['arrangement']->value,
                'payment_status' => $requiresVerification
                    ? 'pending_payment_verification'
                    : 'paid',
            ])->save();
        });
    }

    private function validatedMenuItems(
        Location $location,
        RestaurantServiceType $serviceType,
        array $requestedItems
    ): array {
        $requested = collect($requestedItems)
            ->map(function (array $item): array {
                $modifiers = collect($item['modifiers'] ?? [])
                    ->filter(fn ($row) => is_array($row) && filled($row['modifier_id'] ?? null))
                    ->map(fn (array $row): array => [
                        'modifier_id' => (int) $row['modifier_id'],
                        'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    ])
                    ->sortBy('modifier_id')
                    ->values()
                    ->all();

                $variantId = filled($item['product_variant_id'] ?? null)
                    ? (int) $item['product_variant_id']
                    : null;

                return [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => max(1, (int) $item['quantity']),
                    'kitchen_notes' => filled($item['kitchen_notes'] ?? null)
                        ? trim((string) $item['kitchen_notes'])
                        : null,
                    'product_variant_id' => $variantId,
                    'modifiers' => $modifiers,
                    // Two lines are "the same line" only if product, variant,
                    // and the exact set of modifiers all match — otherwise a
                    // small cake and a large cake (or a cake with vs without
                    // an add-on) would incorrectly merge into one line and
                    // lose the customer's choice.
                    'combo_key' => implode('|', [
                        $item['product_id'],
                        $variantId ?? 0,
                        collect($modifiers)
                            ->map(fn (array $m): string => $m['modifier_id'] . ':' . $m['quantity'])
                            ->implode(','),
                    ]),
                ];
            })
            ->groupBy('combo_key')
            ->map(function ($rows): array {
                $first = $rows->first();

                $quantity = (int) $rows->sum('quantity');
                if ($quantity > 50) {
                    throw ValidationException::withMessages([
                        'items' => 'الحد الأقصى لكل صنف بنفس الخيارات هو 50. عدّل الكمية وحاول مجدداً.',
                    ]);
                }

                return [
                    'product_id' => $first['product_id'],
                    'quantity' => $quantity,
                    'kitchen_notes' => $rows
                        ->pluck('kitchen_notes')
                        ->filter()
                        ->unique()
                        ->implode(' | ') ?: null,
                    'product_variant_id' => $first['product_variant_id'],
                    'modifiers' => $first['modifiers'],
                ];
            })
            ->values();

        if ($requested->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'أضف صنفاً واحداً على الأقل إلى السلة.',
            ]);
        }

        $ids = $requested->pluck('product_id');

        app(\App\Services\Restaurant\MealScheduleService::class)->assertOrderable((int) $location->id, $ids->all());

        $allowed = Product::query()
            ->active()
            ->whereIn('id', $ids)
            ->whereHas('restaurantMenuItems', function ($query) use ($location, $serviceType): void {
                $query
                    ->where('location_id', $location->id)
                    ->where('is_active', true)
                    ->where('show_in_qr', true);

                if ($serviceType === RestaurantServiceType::Delivery) {
                    $query->where('show_in_delivery', true);
                }
            })
            ->whereHas('locationProducts', function ($query) use ($location): void {
                $query
                    ->where('location_id', $location->id)
                    ->where('is_available', true);
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id);

        $invalid = $ids
            ->map(fn ($id): int => (int) $id)
            ->diff($allowed);

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'أحد الأصناف لم يعد متاحاً في منيو هذا الفرع. حدّث الصفحة وحاول مرة أخرى.',
            ]);
        }

        return $requested->all();
    }

    private function resolveTable(
        Location $location,
        RestaurantServiceType $serviceType,
        mixed $tableId,
        mixed $qrToken
    ): ?RestaurantTable {
        if ($serviceType !== RestaurantServiceType::DineIn) {
            return null;
        }

        $table = app(RestaurantTableQrResolver::class)
            ->resolve($location, is_string($qrToken) ? $qrToken : null);

        if ($tableId !== null && (int) $tableId !== (int) $table->id) {
            throw ValidationException::withMessages([
                'restaurant_table_id' => 'الطاولة لا تطابق رمز QR.',
            ]);
        }

        return $table;
    }

    private function assertServiceTypeEnabled(
        RestaurantServiceType $serviceType
    ): void {
        $setting = match ($serviceType) {
            RestaurantServiceType::DineIn => 'customer_menu_allow_dine_in',
            RestaurantServiceType::Takeaway => 'customer_menu_allow_takeaway',
            RestaurantServiceType::Delivery => 'customer_menu_allow_delivery',
            RestaurantServiceType::Outdoor => 'customer_menu_allow_outdoor',
        };

        $enabledByDefault = in_array($serviceType, [
            RestaurantServiceType::DineIn,
            RestaurantServiceType::Takeaway,
        ], true);

        if (! (bool) SystemSetting::get($setting, $enabledByDefault)) {
            throw ValidationException::withMessages([
                'service_type' => 'نوع الطلب المحدد غير متاح حالياً.',
            ]);
        }
    }

    private function resolveSalesChannel(): SalesChannel
    {
        $configuredId = (int) SystemSetting::get(
            'customer_menu_sales_channel_id',
            0
        );

        if ($configuredId > 0) {
            $configured = SalesChannel::query()
                ->active()
                ->find($configuredId);

            if ($configured) {
                return $configured;
            }
        }

        $website = SalesChannel::query()
            ->active()
            ->where('slug', 'website')
            ->first();

        if ($website) {
            return $website;
        }

        $fallback = SalesChannel::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if (! $fallback) {
            throw ValidationException::withMessages([
                'sales_channel_id' =>
                    'لا توجد قناة بيع فعالة لاستقبال طلبات المنيو العام. فعّل قناة Website من إعدادات قنوات البيع.',
            ]);
        }

        return $fallback;
    }

    private function resolveInternalActor(): User
    {
        $admin = User::query()
            ->where('is_active', true)
            ->whereHas('roles', function ($query): void {
                $query->whereIn('name', [
                    'Admin',
                    'super-admin',
                    'General Manager',
                ]);
            })
            ->orderBy('id')
            ->first();

        if ($admin) {
            return $admin;
        }

        $fallback = User::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $fallback) {
            throw ValidationException::withMessages([
                'system' =>
                    'لا يوجد مستخدم إداري فعال لربط طلب العميل بسجل التدقيق.',
            ]);
        }

        return $fallback;
    }

    private function upsertCustomer(
        Location $location,
        string $name,
        string $phone,
        ?string $address
    ): Customer {
        $customer = Customer::query()
            ->where('location_id', $location->id)
            ->where('phone', $phone)
            ->first();

        if (! $customer) {
            return Customer::query()->create([
                'location_id' => $location->id,
                'customer_type' => Customer::TYPE_INDIVIDUAL,
                'scope' => Customer::SCOPE_BRANCH,
                'name' => $name,
                'phone' => $phone,
                'allow_credit' => false,
                'billing_cycle' => 'immediate',
                'payment_terms_days' => 0,
                'address' => filled($address) ? trim((string) $address) : null,
                'notes' => 'تم إنشاؤه تلقائياً من منيو الطلب العام.',
            ]);
        }

        $changes = [];

        if (trim((string) $customer->name) === '' && $name !== '') {
            $changes['name'] = $name;
        }

        if (
            filled($address)
            && trim((string) ($customer->address ?? '')) === ''
        ) {
            $changes['address'] = trim((string) $address);
        }

        if ($changes !== []) {
            $customer->forceFill($changes)->save();
        }

        return $customer;
    }
}

