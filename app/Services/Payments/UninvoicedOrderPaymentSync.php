<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

final class UninvoicedOrderPaymentSync
{
    public function snapshot(Order $order): array
    {
        $payments = Payment::query()
            ->where('order_type', 'order')
            ->where('order_id', $order->id)
            ->withSum('refunds', 'amount')
            ->get();

        $gross = 0;
        $refunded = 0;
        $pending = false;

        foreach ($payments as $payment) {

            $status = $payment->status instanceof \BackedEnum
                ? $payment->status->value
                : (string) $payment->status;

            if ($status === 'pending_verification') {
                $pending = true;
            }

            if (! in_array($status, [
                'confirmed',
                'corrected',
                'refunded',
            ], true)) {
                continue;
            }

            $amount = (int) round(
                (float) $payment->amount * 100
            );

            $refund = (int) round(
                (float) $payment->refunds_sum_amount * 100
            );

            if ($refund < 0 || $refund > $amount) {
                throw new \RuntimeException(
                    'Invalid refund amount for payment '
                    . $payment->id
                );
            }

            if ($status === 'refunded'
                && $refund !== $amount) {

                throw new \RuntimeException(
                    'Refunded payment requires reconciliation: '
                    . $payment->id
                );
            }

            $gross += $amount;
            $refunded += $refund;
        }

        $net = $gross - $refunded;

        $total = (int) round(
            (float) $order->total_amount * 100
        );

        if ($net >= $total && $net > 0) {
            $status = 'paid';

        } elseif ($pending) {
            $status = 'pending_payment_verification';

        } elseif ($refunded > 0) {
            $status = $net > 0
                ? 'partially_refunded'
                : 'refunded';

        } elseif ($net > 0) {
            $status = 'partially_paid';

        } else {
            $status = 'payment_pending';
        }

        return [
            'order_id' => $order->id,
            'total' => $total / 100,
            'gross_paid' => $gross / 100,
            'refunded' => $refunded / 100,
            'net_paid' => $net / 100,
            'status' => $status,
        ];
    }

    public function sync(int $orderId): ?array
    {
        return DB::transaction(function () use ($orderId) {

            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ($order->invoice()->exists()) {
                return null;
            }

            $result = $this->snapshot($order);

            $current = $order->payment_status instanceof \BackedEnum
                ? $order->payment_status->value
                : (string) $order->payment_status;

            if ($current !== $result['status']) {
                $order->update([
                    'payment_status' => $result['status'],
                ]);
            }

            return $result;
        });
    }
}
