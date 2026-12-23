<?php

declare(strict_types=1);

namespace App\Services\Restaurant\Hospitality;

use App\Models\Order;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Models\PosHospitalityEvent;
use App\Services\Finance\CostingService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Invoices\InvoiceService;
use App\Services\SalesChannels\OrderSalesChannelService;
use Illuminate\Validation\ValidationException;
use LogicException;

final class ItemHospitalityService
{
    public function __construct(
        private readonly HospitalityTransaction $transaction,
        private readonly HospitalityLinePricing $linePricing,
        private readonly OrderSalesChannelService $pricing,
        private readonly CostingService $costing,
        private readonly FinancialPostingService $finance,
        private readonly InvoiceService $invoices
    ) {
    }

    public function convert(
        Order $order,
        User $actor,
        int $itemId,
        string $token,
        string $reason,
        int $expectedTotalCents
    ): PosHospitalityEvent {
        return $this->transaction->execute(
            $order,
            $actor,
            $token,
            HospitalityPolicy::MODE_ITEM,
            $reason,
            $expectedTotalCents,
            ['order_item_id' => $itemId],
            function (
                Order $locked,
                Invoice $invoice,
                User $user,
                string $approvedReason
            ) use ($itemId): array {
                return $this->applyWithinTransaction(
                    $locked,
                    $invoice,
                    $user,
                    $itemId,
                    $approvedReason
                );
            }
        );
    }

    public function applyWithinTransaction(
        Order $order,
        Invoice $invoice,
        User $actor,
        int $itemId,
        string $approvedReason,
        string $mode = HospitalityPolicy::MODE_ITEM
    ): array {

        if (
            \Illuminate\Support\Facades\DB::transactionLevel() < 1
        ) {
            throw new LogicException(
                'Hospitality requires an active transaction.'
            );
        }


        app(HospitalityPolicy::class)->authorize(
            $actor,
            $approvedReason,
            $mode
        );

        abort_unless(
            $actor->can('update', $order)
            && \App\Support\TishPosNegativeStock::order(
                $order,
                $actor
            ),
            403
        );

        $order = Order::query()
            ->whereKey($order->id)
            ->lockForUpdate()
            ->firstOrFail();

        $invoice = $order->invoice()
            ->whereKey($invoice->id)
            ->lockForUpdate()
            ->firstOrFail();

        $payments = $order->payments()
            ->lockForUpdate()
            ->get();

        app(HospitalityPolicy::class)->assertUnpaid(
            $this->cents($invoice->paid_amount),
            $payments->isNotEmpty(),
            $invoice->customerPaymentAllocations()->exists(),
            $payments->contains(
                fn ($payment) => $payment->refunds()->exists()
            )
        );

        if (
            $order->statusValue() !== 'confirmed'
            || !$invoice->isActive()
            || !$order->restaurant_table_session_id
            || !$order->restaurantTableSession()
                ->lockForUpdate()
                ->first()?->isOpen()
        ) {
            $this->reject(
                'الحساب غير متاح لاعتماد الضيافة.'
            );
        }

        $arrangement = $order->payment_arrangement;

        if ($arrangement instanceof \BackedEnum) {
            $arrangement = $arrangement->value;
        }

        if (
            in_array(
                $arrangement,
                ['complimentary', 'on_account'],
                true
            )
            || !$order->sales_channel_id
        ) {
            $this->reject(
                'الحساب غير متاح للضيافة الجزئية.'
            );
        }

        foreach ([
            'discount_amount',
            'channel_discount_amount',
            'channel_commission_amount',
            'tax_amount',
            'delivery_fee',
        ] as $field) {
            if ($this->cents($order->{$field} ?? 0) !== 0) {
                $this->reject(
                    'الحساب يحتوي على خصومات أو رسوم أخرى.'
                );
            }
        }

        if (
            $this->cents($invoice->discount_amount) !== 0
            || $this->cents($invoice->tax_amount) !== 0
        ) {
            $this->reject(
                'الفاتورة تحتوي على تسويات أخرى.'
            );
        }

        $items = $order->items()
            ->lockForUpdate()->get();

        $item = $items->first(
            fn ($row) => (int) $row->id === $itemId
        );

        if (
            !$item
            || $item->is_complimentary
            || (float) $item->quantity <= 0
            || $this->cents($item->line_total) <= 0
            || $this->cents($item->discount_amount) !== 0
        ) {
            $this->reject(
                'الصنف غير متاح للتحويل إلى ضيافة.'
            );
        }

        $invoiceItems = InvoiceItem::query()
            ->where('invoice_id', $invoice->id)
            ->lockForUpdate()
            ->get();

        if ($invoiceItems->count() !== $items->count()) {
            $this->reject(
                'بيانات أصناف الفاتورة غير متطابقة.'
            );
        }

        $lines = [];

        foreach ($items as $row) {
            $gross = $this->cents(
                (float) $row->quantity
                * (float) $row->unit_price
            );

            $calculated = $this->linePricing->calculate(
                $gross,
                (bool) $row->is_complimentary
            );

            if (
                $this->cents($row->line_total)
                    !== $calculated['net_cents']
                || $this->cents($row->discount_amount)
                    !== $calculated['discount_cents']
            ) {
                $this->reject(
                    'يوجد اختلاف في تسعير الأصناف.'
                );
            }

            $matches = $invoiceItems->filter(
                fn ($inv) =>
                    (int) $inv->order_item_id === (int) $row->id
            );

            if ($matches->count() !== 1) {
                $this->reject(
                    'ربط أصناف الفاتورة غير صالح.'
                );
            }

            $linked = $matches->first();

            if (
                $this->cents($linked->line_total)
                    !== $calculated['net_cents']
                || $this->cents($linked->discount_amount)
                    !== $calculated['discount_cents']
                || (bool) $linked->is_complimentary
                    !== (bool) $row->is_complimentary
                || (float) $linked->quantity
                    !== (float) $row->quantity
                || $this->cents($linked->unit_price)
                    !== $this->cents($row->unit_price)
            ) {
                $this->reject(
                    'تسعير الفاتورة لا يطابق الطلب.'
                );
            }

            $lines[$row->id] = [
                'gross_cents' => $gross,
                'complimentary' =>
                    (bool) $row->is_complimentary,
            ];
        }

        $before = $this->linePricing->summarize($lines);

        if (
            $before['net_cents']
                !== $this->cents($order->total_amount)
            || $before['net_cents']
                !== $this->cents($invoice->total_amount)
            || $before['net_cents']
                !== $this->cents($order->subtotal)
            || $before['net_cents']
                !== $this->cents($invoice->subtotal)
        ) {
            throw new LogicException(
                'Original totals do not reconcile.'
            );
        }

        $lines[$itemId]['complimentary'] = true;

        $after = $this->linePricing->summarize($lines);

        if ($after['net_cents'] <= 0) {
            $this->reject(
                'استخدم تحويل كامل الحساب إلى ضيافة.'
            );
        }

        $gross = $lines[$itemId]['gross_cents'];

        $item->forceFill([
            'is_complimentary' => true,
            'discount_amount' => $this->money($gross),
            'line_total' => '0.00',
        ])->save();

        $invoiceItem = $invoiceItems->first(
            fn ($row) =>
                (int) $row->order_item_id === $itemId
        );

        $invoiceItem->forceFill([
            'is_complimentary' => true,
            'discount_amount' => $this->money($gross),
            'line_total' => '0.00',
        ])->save();

        $previousTotal = (float) $invoice->total_amount;

        $order->forceFill([
            'subtotal' => $this->money(
                $after['net_cents']
            ),
        ])->save();

        $this->pricing->apply(
            $order,
            (int) $order->sales_channel_id,
            'none',
            0
        );

        $order->refresh();

        if (
            $this->cents($order->total_amount)
                !== $after['net_cents']
            || $this->cents($order->discount_amount) !== 0
            || $this->cents($order->channel_discount_amount) !== 0
            || $this->cents($order->channel_commission_amount) !== 0
        ) {
            throw new LogicException(
                'Unexpected sales channel pricing.'
            );
        }

        $invoice->forceFill(array_merge(
            $this->pricing->invoiceSnapshot($order),
            [
                'subtotal' => $order->subtotal,
                'discount_amount' => 0,
                'total_amount' => $order->total_amount,
                'remaining_amount' => $order->total_amount,
            ]
        ))->save();

        $this->costing->refreshAppendRevenue(
            $order->fresh(['items'])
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
            $this->cents($invoice->fresh()->remaining_amount)
                !== $after['net_cents']
        ) {
            throw new LogicException(
                'Invoice remaining balance mismatch.'
            );
        }

        return [
            'order_item_id' => $itemId,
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

    private function money(int $cents): string
    {
        return number_format(
            $cents / 100,
            2,
            '.',
            ''
        );
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'hospitality' => $message,
        ]);
    }
}
