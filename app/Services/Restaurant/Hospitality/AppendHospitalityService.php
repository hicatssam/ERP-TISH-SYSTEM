<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use App\Models\Order;
use App\Models\Invoice;
use App\Models\User;
use App\Models\PosHospitalityEvent;
use App\Services\Orders\OrderService;
use Illuminate\Validation\ValidationException;
use LogicException;

final class AppendHospitalityService
{
    public function __construct(
        private readonly HospitalityTransaction $transaction,
        private readonly OrderService $orders,
        private readonly ItemHospitalityService $items
    ) {
    }

    public function append(
        Order $order,
        User $actor,
        array $line,
        string $token,
        string $reason,
        int $expectedTotalCents
    ): PosHospitalityEvent {
        $allowed = [
            'product_id',
            'product_variant_id',
            'quantity',
            'kitchen_notes',
            'modifiers',
        ];

        if (array_diff(array_keys($line), $allowed)) {
            throw ValidationException::withMessages([
                'hospitality' => 'بيانات الصنف غير صالحة.',
            ]);
        }

        $line = validator($line, [
            'product_id' => 'required|integer|min:1',
            'product_variant_id' => 'nullable|integer|min:1',
            'quantity' => 'required|numeric|min:0.001|max:10000',
            'kitchen_notes' => 'nullable|string|max:500',
            'modifiers' => 'sometimes|array',
            'modifiers.*' => 'integer|min:1|distinct',
        ])->validate();

        return $this->transaction->execute(
            $order,
            $actor,
            $token,
            HospitalityPolicy::MODE_APPEND,
            $reason,
            $expectedTotalCents,
            $line,
            function (
                Order $locked,
                Invoice $invoice,
                User $user,
                string $approvedReason
            ) use ($line, $token, $expectedTotalCents): array {

                $existingIds = $locked->items()
                    ->pluck('id')->all();

                $before = $this->summarize($locked);

                if (
                    $before['net_cents']
                        !== $expectedTotalCents
                    || $expectedTotalCents <= 0
                ) {
                    throw ValidationException::withMessages([
                        'hospitality' =>
                            'الحساب غير متاح لإضافة صنف ضيافة.',
                    ]);
                }

                $payload = array_merge($line, [
                    'append_token' => strtolower($token),
                    'expected_total' =>
                        $expectedTotalCents / 100,
                ]);

                $updated = $this->orders->appendPosLine(
                    $locked,
                    $payload,
                    $user
                );

                $newItems = $updated->items()
                    ->whereNotIn('id', $existingIds)
                    ->get();

                if ($newItems->count() !== 1) {
                    throw new LogicException(
                        'Expected exactly one appended item.'
                    );
                }

                $newItem = $newItems->first();

                $result = $this->items
                    ->applyWithinTransaction(
                        $updated->fresh(),
                        $invoice->fresh(),
                        $user,
                        (int) $newItem->id,
                        $approvedReason,
                        // Adding a complimentary item must not require (or
                        // silently grant) converting existing paid items.
                        HospitalityPolicy::MODE_APPEND
                    );

                $after = $this->summarize(
                    $updated->fresh()
                );

                if (
                    $after['net_cents']
                        !== $before['net_cents']
                    || $after['gross_cents']
                        <= $before['gross_cents']
                    || (
                        $after['gross_cents']
                        - $before['gross_cents']
                    ) !== (
                        $after['hospitality_cents']
                        - $before['hospitality_cents']
                    )
                    || $result['net_after_cents']
                        !== $before['net_cents']
                ) {
                    throw new LogicException(
                        'Complimentary append reconciliation failed.'
                    );
                }

                return [
                    'order_item_id' => (int) $newItem->id,
                    'gross_before_cents' =>
                        $before['gross_cents'],
                    'gross_after_cents' =>
                        $after['gross_cents'],
                    'hospitality_before_cents' =>
                        $before['hospitality_cents'],
                    'hospitality_after_cents' =>
                        $after['hospitality_cents'],
                    'net_before_cents' =>
                        $before['net_cents'],
                    'net_after_cents' =>
                        $after['net_cents'],
                ];
            }
        );
    }

    private function summarize(Order $order): array
    {
        $lines = [];

        foreach ($order->items()->get() as $item) {
            $lines[] = [
                'gross_cents' => (int) round(
                    (float) $item->unit_price
                    * (float) $item->quantity * 100,
                    0,
                    PHP_ROUND_HALF_UP
                ),
                'complimentary' =>
                    (bool) $item->is_complimentary,
            ];
        }

        return app(HospitalityLinePricing::class)
            ->summarize($lines);
    }
}
