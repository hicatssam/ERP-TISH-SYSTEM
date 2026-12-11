<?php

namespace App\Services\Payments;

use App\Models\IncomingBankTransfer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\BusinessTime;

final class IncomingTransferMatchingService
{
    public function candidates(
        Payment $payment,
        User $actor
    ): array {

        if (
            $payment->statusValue() !== 'pending_verification'
            || $payment->orderTypeValue() !== 'order'
            || ! $payment->location_payment_account_id
            || ! $actor->can('view', $payment)
            || ! $actor->can('verify', $payment)
        ) {
            return [];
        }

        $order = Order::query()
            ->whereKey($payment->order_id)
            ->where('location_id', $payment->location_id)
            ->where('order_source', 'customer_menu')
            ->whereIn('status', ['draft', 'confirmed'])
            ->first();

        if (! $order) {
            return [];
        }

        $reference = trim(
            (string) $payment->reference_number
        );

        $anchor = $payment->claimed_transfer_at
            ?? $payment->created_at;

        if (! $anchor) {
            return [];
        }

        // Mandatory matching conditions.
        // Current rollout is restricted to ILS.

        $query = IncomingBankTransfer::query()
            ->where('location_id', $payment->location_id)
            ->where('payment_method_id', $payment->payment_method_id)
            ->where(
                'location_payment_account_id',
                $payment->location_payment_account_id
            )
            ->where('status', 'confirmed')
            ->where('currency_code', 'ILS')
            ->whereNotNull('bank_reference')
            ->where('bank_reference', '!=', '')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('payments')
                    ->whereColumn(
                        'payments.incoming_bank_transfer_id',
                        'incoming_bank_transfers.id'
                    );
            })
            ->where('amount', $payment->amount)
            ->where(function ($query) use ($anchor, $reference) {

                $query->whereBetween('received_at', [
                    $anchor->copy()->subHours(24),
                    $anchor->copy()->addHours(24),
                ]);

                if ($reference !== '') {
                    $query->orWhere(
                        'bank_reference',
                        $reference
                    );
                }
            });

        if ($reference !== '') {
            $query->orderByRaw(
                'CASE WHEN bank_reference = ? THEN 0 ELSE 1 END',
                [$reference]
            );
        }

        return $query
            ->latest('received_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($transfer) =>
                $this->compare($payment, $transfer)
            )
            ->filter()
            ->sortByDesc('score')
            ->take(5)
            ->values()
            ->all();
    }

    // TISH-TRANSFER-LINK-V2710
    public function lockEligibleTransfer(
        Payment $payment,
        Order $order,
        int $transferId,
        User $actor
    ): IncomingBankTransfer {

        abort_unless(
            $actor->can('verify', $payment),
            403
        );

        $transfer = IncomingBankTransfer::query()
            ->whereKey($transferId)
            ->where('location_id', $payment->location_id)
            ->lockForUpdate()
            ->firstOrFail();

        $eligible =
            $order->order_source === 'customer_menu'
            && $payment->orderTypeValue() === 'order'
            && (int) $payment->order_id === (int) $order->id
            && (int) $order->location_id === (int) $payment->location_id
            && in_array($order->statusValue(), ['draft', 'confirmed'], true)
            && $payment->statusValue() === 'pending_verification'
            && $transfer->statusValue() === 'confirmed'
            && $payment->location_payment_account_id
            && (int) $transfer->payment_method_id === (int) $payment->payment_method_id
            && (int) $transfer->location_payment_account_id === (int) $payment->location_payment_account_id
            && (string) $transfer->amount === (string) $payment->amount
            && $transfer->currency_code === 'ILS'
            && filled($transfer->bank_reference)
            && ! $payment->incoming_bank_transfer_id;

        if (! $eligible) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'incoming_transfer_id' =>
                    'الحوالة غير مؤهلة للربط بهذه الدفعة.',
            ]);
        }

        if (
            Payment::query()
                ->where('incoming_bank_transfer_id', $transfer->id)
                ->exists()
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'incoming_transfer_id' =>
                    'تم استخدام هذه الحوالة في دفعة أخرى مسبقًا.',
            ]);
        }

        if ($this->compare($payment, $transfer) === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'incoming_transfer_id' =>
                    'بيانات الحوالة تتعارض مع بيانات التحويل المقدمة.',
            ]);
        }

        $reference = trim((string) $payment->reference_number);

        $exactReference = $reference !== ''
            && $reference === trim((string) $transfer->bank_reference);

        $anchor = $payment->claimed_transfer_at
            ?? $payment->created_at;

        if (! $exactReference && (
            ! $anchor
            || ! $transfer->received_at
            || abs($anchor->diffInMinutes($transfer->received_at)) > 1440
        )) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'incoming_transfer_id' =>
                    'وقت الحوالة خارج نطاق المطابقة المسموح.',
            ]);
        }

        return $transfer;
    }

    public function compare(
        Payment $payment,
        IncomingBankTransfer $transfer
    ): ?array {

        $score = 0;
        $signals = [];

        $customerReference = trim(
            (string) $payment->reference_number
        );

        $bankReference = trim(
            (string) $transfer->bank_reference
        );

        // Conflicting known references must not be suggested.

        if (
            $customerReference !== ''
            && $bankReference !== ''
        ) {
            if ($customerReference !== $bankReference) {
                return null;
            }

            $score += 100;
            $signals[] = 'الرقم المرجعي متطابق';
        }

        $customerName = $this->normalizeName(
            $payment->sender_name
        );

        $bankName = $this->normalizeName(
            $transfer->sender_name
        );

        if (
            $customerName !== ''
            && $customerName === $bankName
        ) {
            $score += 25;
            $signals[] = 'اسم المحوّل متطابق';
        }

        $customerLast4 = (string)
            $payment->sender_account_last4;

        $bankLast4 = (string)
            $transfer->sender_account_last4;

        if ($customerLast4 !== '' && $bankLast4 !== '') {

            if ($customerLast4 !== $bankLast4) {
                return null;
            }

            $score += 30;
            $signals[] = 'آخر أربعة أرقام متطابقة';
        }

        $difference = null;

        if (
            $payment->claimed_transfer_at
            && $transfer->received_at
        ) {
            $difference = (int) round(abs(
                $payment->claimed_transfer_at
                    ->diffInMinutes($transfer->received_at)
            ));

            if ($difference <= 15) {
                $score += 20;
                $signals[] = 'فرق الوقت لا يتجاوز 15 دقيقة';
            } elseif ($difference <= 60) {
                $score += 10;
                $signals[] = 'فرق الوقت لا يتجاوز ساعة';
            }
        }

        return [
            'id' => (int) $transfer->id,
            'internal_reference' => $transfer->reference_number,
            'bank_reference' => $transfer->bank_reference,
            'sender_name' => $transfer->sender_name,
            'sender_last4' => $transfer->sender_account_last4,
            'amount' => (float) $transfer->amount,
            'currency' => $transfer->currency_code,

            'received_at' => $transfer->received_at
                ?->copy()
                ->timezone(BusinessTime::timezone())
                ->format('d/m/Y H:i'),

            'time_difference_minutes' => $difference,

            // Ranking score, not probability or proof of payment.
            'score' => $score,
            'signals' => $signals,
        ];
    }

    private function normalizeName(?string $value): string
    {
        $value = trim((string) $value);

        $value = preg_replace(
            '/[\p{Z}\s]+/u',
            ' ',
            $value
        ) ?? $value;

        return mb_strtolower($value);
    }
}
