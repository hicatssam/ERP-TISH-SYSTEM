<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use App\Models\Order;
use App\Models\Invoice;
use App\Models\User;
use App\Models\PosHospitalityEvent;
use App\Services\Finance\CostingService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Invoices\InvoiceService;
use App\Services\SalesChannels\OrderSalesChannelService;
use Illuminate\Validation\ValidationException;
use LogicException;

final class FullOrderHospitalityService
{
    public function __construct(
        private readonly HospitalityTransaction $transaction,
        private readonly HospitalityPolicy $policy,
        private readonly OrderSalesChannelService $pricing,
        private readonly CostingService $costing,
        private readonly FinancialPostingService $finance,
        private readonly InvoiceService $invoices
    ) {
    }

    public function convert(
        Order $order,
        User $actor,
        string $token,
        string $reason,
        int $expectedTotalCents
    ): PosHospitalityEvent {
        return $this->transaction->execute(
            $order,
            $actor,
            $token,
            HospitalityPolicy::MODE_ORDER,
            $reason,
            $expectedTotalCents,
            [],
            function (
                Order $locked,
                Invoice $invoice,
                User $user,
                string $approvedReason
            ): array {
                return $this->apply(
                    $locked,
                    $invoice,
                    $user,
                    $approvedReason
                );
            }
        );
    }

    private function apply(
        Order $order,
        Invoice $invoice,
        User $actor,
        string $reason
    ): array {
        $arrangement = $order->payment_arrangement;

        if ($arrangement instanceof \BackedEnum) {
            $arrangement = $arrangement->value;
        }

        if (in_array($arrangement, [
            'complimentary',
            'on_account',
        ], true)) {
            $this->reject(
                'نوع الحساب الحالي لا يسمح بالتحويل.'
            );
        }

        if (!$order->sales_channel_id) {
            $this->reject(
                'لا توجد قناة بيع معتمدة للحساب.'
            );
        }

        $items = $order->items()
            ->lockForUpdate()
            ->get();

        if ($items->isEmpty()) {
            $this->reject(
                'لا توجد أصناف في الحساب.'
            );
        }

        $previousTotal = (float) $order->total_amount;


        // TISH-MIXED-HOSPITALITY-V1

        $net = $this->cents($order->total_amount);

        if (
            $net <= 0
            || $this->cents($order->subtotal) !== $net
            || $this->cents($invoice->subtotal) !== $net
            || $this->cents($invoice->total_amount) !== $net
            || $this->cents($order->discount_amount) !== 0
            || $this->cents($order->channel_discount_amount) !== 0
            || $this->cents($order->channel_commission_amount) !== 0
            || $this->cents($order->tax_amount) !== 0
            || $this->cents($order->delivery_fee) !== 0
            || $this->cents($invoice->discount_amount) !== 0
            || $this->cents($invoice->tax_amount) !== 0
        ) {
            $this->reject(
                'الحساب يحتوي على خصومات أو رسوم '
                . 'تحتاج إلى تسوية خاصة.'
            );
        }

        $invoiceItems = \App\Models\InvoiceItem::query()
            ->where('invoice_id', $invoice->id)
            ->lockForUpdate()
            ->get();

        if ($invoiceItems->count() !== $items->count()) {
            throw new LogicException(
                'Invoice item count mismatch.'
            );
        }

        $linePricing = new HospitalityLinePricing();

        $lines = [];

        foreach ($items as $item) {

            $lineGross = $this->cents(
                (float) $item->quantity
                * (float) $item->unit_price
            );

            $free = (bool) $item->is_complimentary;

            $expected = $linePricing->calculate(
                $lineGross,
                $free
            );

            if (
                $this->cents($item->line_total)
                    !== $expected['net_cents']
                || $this->cents($item->discount_amount)
                    !== $expected['discount_cents']
            ) {
                $this->reject(
                    'يوجد خصم غير متوافق على أحد الأصناف.'
                );
            }

            $matches = $invoiceItems->where(
                'order_item_id',
                $item->id
            );

            if ($matches->count() !== 1) {
                throw new LogicException(
                    'Invoice item linkage mismatch.'
                );
            }

            $linked = $matches->first();

            if (
                (bool) $linked->is_complimentary !== $free
                || $this->cents($linked->line_total)
                    !== $expected['net_cents']
                || $this->cents($linked->discount_amount)
                    !== $expected['discount_cents']
                || $this->cents($linked->unit_price)
                    !== $this->cents($item->unit_price)
                || abs(
                    (float) $linked->quantity
                    - (float) $item->quantity
                ) > 0.000001
            ) {
                throw new LogicException(
                    'Invoice item reconciliation failed.'
                );
            }

            $lines[] = [
                'gross_cents' => $lineGross,
                'complimentary' => $free,
            ];
        }

        $before = $linePricing->summarize($lines);

        if ($before['net_cents'] !== $net) {
            throw new LogicException(
                'Mixed hospitality subtotal mismatch.'
            );
        }

        $gross = $before['gross_cents'];

        $after = $this->policy->convertOrder($gross);

        $this->pricing->apply(
            $order,
            (int) $order->sales_channel_id,
            'percentage',
            100
        );

        $order->refresh();

        if (
            $this->cents($order->total_amount) !== 0
            || $this->cents($order->subtotal) !== $net
            || $this->cents($order->discount_amount)
                !== $net
            || $this->cents($order->channel_discount_amount) !== 0
            || $this->cents($order->channel_commission_amount) !== 0
        ) {
            throw new LogicException(
                'Full hospitality pricing failed.'
            );
        }

        $meta = $order->public_order_meta ?? [];

        if (is_string($meta)) {
            $meta = json_decode(
                $meta,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }

        if (!is_array($meta)) {
            throw new LogicException(
                'Invalid order metadata.'
            );
        }

        $meta['complimentary'] = [
            'reason' => $reason,
            'approved_by' => $actor->id,
        ];

        $meta['hospitality_conversion'] = [
            'previous_arrangement' => $arrangement,
            'original_total_cents' => $gross,
            'previous_hospitality_cents' =>
                $before['hospitality_cents'],
            'new_hospitality_cents' => $net,
            'total_hospitality_cents' => $gross,
            'approved_at' => now()->toISOString(),
            'approved_by' => $actor->id,
        ];

        $order->forceFill([
            'payment_arrangement' => 'complimentary',
            'payment_status' => 'paid',
            'public_order_meta' => $meta,
        ])->save();

        $invoice->forceFill(array_merge(
            $this->pricing->invoiceSnapshot($order),
            [
                'subtotal' => $order->subtotal,
                'discount_amount' =>
                    $order->discount_amount,
                'tax_amount' => 0,
                'total_amount' => 0,
                'remaining_amount' => 0,
            ]
        ))->save();

        $this->costing->refreshAppendRevenue(
            $order->fresh()
        );

        $this->finance->saleAdjustment(
            $invoice->fresh(),
            $previousTotal,
            $actor
        );

        $this->invoices->syncPaymentAmounts(
            $invoice->fresh()
        );

        if (
            $this->cents(
                $invoice->fresh()->remaining_amount
            ) !== 0
        ) {
            throw new LogicException(
                'Hospitality settlement failed.'
            );
        }

        return [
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

    private function cents(mixed $value): int
    {
        return (int) round(
            (float) $value * 100,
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
