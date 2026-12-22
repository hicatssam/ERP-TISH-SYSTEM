<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use App\Models\Order;
use App\Models\User;
use App\Models\PosHospitalityEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Closure;
use LogicException;

final class HospitalityTransaction
{
    public function __construct(
        private readonly HospitalityPolicy $policy
    ) {
    }

    public function execute(
        Order $order,
        User $actor,
        string $token,
        string $mode,
        string $reason,
        int $expectedTotalCents,
        array $payload,
        Closure $operation
    ): PosHospitalityEvent {
        $this->policy->assertMode($mode);

        $reason = $this->policy->authorize(
            $actor,
            $reason,
            $mode
        );

        if (!Str::isUuid($token)
            || $expectedTotalCents < 0) {
            $this->reject(
                'بيانات عملية الضيافة غير صالحة.'
            );
        }

        $token = strtolower($token);

        $hash = hash(
            'sha256',
            json_encode([
                'order_id' => (int) $order->id,
                'actor_id' => (int) $actor->id,
                'mode' => $mode,
                'reason' => $reason,
                'expected_total_cents' =>
                    $expectedTotalCents,
                'payload' => $this->canonical($payload),
            ], JSON_THROW_ON_ERROR)
        );

        return DB::transaction(function () use (
            $order,
            $actor,
            $token,
            $mode,
            $reason,
            $hash,
            $expectedTotalCents,
            $operation
        ): PosHospitalityEvent {
            $locked = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $actor->can('update', $locked)
                && \App\Support\TishPosNegativeStock::order(
                    $locked,
                    $actor
                ),
                403
            );

            // TISH-HOSPITALITY-CANCEL-GUARD-V1
            // The order lock serializes execution and cancellation.

            if (
                \App\Models\PosHospitalityCancellation::query()
                    ->where('order_id', $locked->id)
                    ->where('operation_token', $token)
                    ->lockForUpdate()
                    ->first()
            ) {
                $this->reject(
                    'تم إلغاء محاولة الضيافة السابقة. ابدأ عملية جديدة.'
                );
            }

            $existing = PosHospitalityEvent::query()
                ->where('operation_token', $token)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (
                    (int) $existing->order_id
                        !== (int) $locked->id
                    || (int) $existing->actor_id
                        !== (int) $actor->id
                    || !hash_equals(
                        $existing->request_hash,
                        $hash
                    )
                ) {
                    $this->reject(
                        'مفتاح العملية مستخدم لطلب مختلف.'
                    );
                }

                return $existing;
            }

            if (
                !$locked->isRestaurantOrder()
                || $locked->order_source
                    !== 'restaurant_pos'
                || $locked->statusValue()
                    !== 'confirmed'
                || !$locked->restaurant_table_session_id
            ) {
                $this->reject(
                    'الطلب غير متاح لاعتماد الضيافة.'
                );
            }

            $session = $locked
                ->restaurantTableSession()
                ->lockForUpdate()
                ->first();

            if (!$session || !$session->isOpen()) {
                $this->reject(
                    'جلسة الطاولة غير مفتوحة.'
                );
            }

            $invoice = $locked->invoice()
                ->lockForUpdate()
                ->first();

            if (!$invoice || !$invoice->isActive()) {
                $this->reject(
                    'لا توجد فاتورة نشطة.'
                );
            }

            $before = $this->cents(
                $locked->total_amount
            );

            if (
                $before !== $expectedTotalCents
                || $before !== $this->cents(
                    $invoice->total_amount
                )
            ) {
                $this->reject(
                    'تغير الحساب. حدّث البيانات أولاً.'
                );
            }

            $payments = $locked->payments()
                ->lockForUpdate()
                ->get();

            $this->policy->assertUnpaid(
                $this->cents($invoice->paid_amount),
                $payments->isNotEmpty(),
                $invoice->customerPaymentAllocations()
                    ->exists(),
                $payments->contains(
                    fn ($payment) =>
                        $payment->refunds()->exists()
                )
            );

            $originalTableId = (int) $locked->restaurant_table_id;
            $originalLocationId = (int) $locked->location_id;

            $result = $operation(
                $locked,
                $invoice,
                $actor,
                $reason
            );

            foreach ([
                'gross_before_cents',
                'gross_after_cents',
                'hospitality_before_cents',
                'hospitality_after_cents',
                'net_before_cents',
                'net_after_cents',
            ] as $field) {
                if (
                    !isset($result[$field])
                    || !is_int($result[$field])
                    || $result[$field] < 0
                ) {
                    throw new LogicException(
                        'Invalid hospitality result: '
                        . $field
                    );
                }
            }

            $beforeValues = $this->policy->calculate(
                $result['gross_before_cents'],
                $result['hospitality_before_cents']
            );

            $afterValues = $this->policy->calculate(
                $result['gross_after_cents'],
                $result['hospitality_after_cents']
            );

            $updated = $locked->fresh();
            $updatedInvoice = $invoice->fresh();

            if (
                !$updated
                || !$updatedInvoice
                || !$updatedInvoice->isActive()
                || (int) $updated->invoice?->id
                    !== (int) $invoice->id
                || (int) $updated->restaurant_table_id
                    !== $originalTableId
                || (int) $updated->location_id
                    !== $originalLocationId
                || (int) $updated->restaurant_table_session_id
                    !== (int) $session->id
                || $beforeValues['net_cents'] !== $before
                || $result['net_before_cents'] !== $before
                || $afterValues['net_cents']
                    !== $result['net_after_cents']
                || $this->cents($updated->total_amount)
                    !== $result['net_after_cents']
                || $this->cents($updatedInvoice->total_amount)
                    !== $result['net_after_cents']
                || $this->cents($updatedInvoice->paid_amount)
                    !== 0
                || $updated->payments()->exists()
            ) {
                throw new LogicException(
                    'Hospitality reconciliation failed.'
                );
            }

            if (
                $mode === HospitalityPolicy::MODE_APPEND
                && $result['net_after_cents'] !== $before
            ) {
                throw new LogicException(
                    'Complimentary append changed amount due.'
                );
            }

            if (
                $mode === HospitalityPolicy::MODE_ORDER
                && $result['net_after_cents'] !== 0
            ) {
                throw new LogicException(
                    'Complimentary order is not settled.'
                );
            }

            $itemId = $result['order_item_id'] ?? null;

            if (
                $mode !== HospitalityPolicy::MODE_ORDER
                && (
                    !$itemId
                    || !$updated->items()
                        ->whereKey($itemId)->exists()
                )
            ) {
                throw new LogicException(
                    'Hospitality item does not belong to order.'
                );
            }

            return PosHospitalityEvent::query()->create([
                'operation_token' => $token,
                'request_hash' => $hash,
                'order_id' => $locked->id,
                'invoice_id' => $invoice->id,
                'order_item_id' => $itemId,
                'actor_id' => $actor->id,
                'mode' => $mode,
                'reason' => $reason,
                'gross_before_cents' =>
                    $result['gross_before_cents'],
                'gross_after_cents' =>
                    $result['gross_after_cents'],
                'hospitality_before_cents' =>
                    $result['hospitality_before_cents'],
                'hospitality_after_cents' =>
                    $result['hospitality_after_cents'],
                'net_before_cents' =>
                    $result['net_before_cents'],
                'net_after_cents' =>
                    $result['net_after_cents'],
                'metadata' => [
                    'location_id' => $locked->location_id,
                    'table_id' =>
                        $locked->restaurant_table_id,
                    'table_session_id' => $session->id,
                ],
            ]);
        }, 3);
    }

    private function canonical(array $data): array
    {
        if (!array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->canonical($value);
            }
        }

        return $data;
    }

    private function cents(mixed $amount): int
    {
        return (int) round(
            (float) $amount * 100,
            0,
            PHP_ROUND_HALF_UP
        );
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'hospitality' => $message,
        ]);
    }
}
