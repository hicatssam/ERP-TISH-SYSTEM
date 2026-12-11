<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\LocationPaymentAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class CustomerPaymentRetryService
{
    public function candidate(
        Order $order,
        bool $lock = false
    ): ?Payment {

        if (
            $order->order_source !== 'customer_menu'
            || $order->statusValue() !== 'draft'
            || filled($order->customer_payment_retry_used_at)
            || $order->getRawOriginal('payment_arrangement')
                !== 'pending_verification'
            || $order->getRawOriginal('payment_status')
                !== 'payment_pending'
        ) {
            return null;
        }

        $query = $order->payments()->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $payments = $query->limit(2)->get();

        if ($payments->count() !== 1) {
            return null;
        }

        $payment = $payments->first();

        if (
            $payment->statusValue() !== 'rejected'
            || (int) $payment->location_id !== (int) $order->location_id
            || filled($payment->retry_of_payment_id)
            || filled($payment->incoming_bank_transfer_id)
            || (float) $payment->amount <= 0
            || abs(
                (float) $payment->amount
                - (float) $order->total_amount
            ) > 0.004
        ) {
            return null;
        }

        $method = PaymentMethod::query()
            ->where('is_active', true)
            ->find($payment->payment_method_id);

        if (
            ! $method
            || ! $method->requiresCustomerVerification()
            || ! app(PaymentCheckoutSettings::class)
                ->permitsCustomerMethodType((string) $method->type)
        ) {
            return null;
        }

        if (! $method->locationPaymentMethods()
            ->where('location_id', $order->location_id)
            ->where('is_active', true)
            ->exists()) {
            return null;
        }

        if ($payment->location_payment_account_id) {

            $validAccount = LocationPaymentAccount::query()
                ->whereKey($payment->location_payment_account_id)
                ->where('location_id', $order->location_id)
                ->where('payment_method_id', $method->id)
                ->where('is_active', true)
                ->where('is_customer_visible', true)
                ->exists();

            if (! $validAccount) {
                return null;
            }

        } elseif (LocationPaymentAccount::query()
            ->where('location_id', $order->location_id)
            ->where('payment_method_id', $method->id)
            ->where('is_active', true)
            ->exists()) {

            return null;
        }

        return $payment;
    }

    public function options(Order $order): array
    {
        $used = filled(
            $order->customer_payment_retry_used_at
        );

        $candidate = $this->candidate($order);

        $method = $candidate
            ? PaymentMethod::find($candidate->payment_method_id)
            : null;

        return [
            'available' => $candidate !== null && $method !== null,
            'used' => $used,
            'remaining' => $candidate && $method ? 1 : 0,
            'modes' => $method
                ? $method->customerEvidenceModes()
                : [],
        ];
    }

    public function submit(
        Order $order,
        string $token,
        array $data
    ): Payment {

        $path = null;

        try {

            return DB::transaction(function () use (
                $order,
                $token,
                $data,
                &$path
            ): Payment {

                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->where('order_source', 'customer_menu')
                    ->where('public_token', $token)
                    ->lockForUpdate()
                    ->firstOrFail();

                $original = $this->candidate(
                    $lockedOrder,
                    true
                );

                if (! $original) {
                    throw ValidationException::withMessages([
                        'payment' =>
                            'إعادة تقديم الحوالة غير متاحة. يرجى التواصل مع المطعم.',
                    ]);
                }

                $method = PaymentMethod::findOrFail(
                    $original->payment_method_id
                );

                $mode = $data['payment_evidence_mode'];

                if (! in_array(
                    $mode,
                    $method->customerEvidenceModes(),
                    true
                )) {
                    throw ValidationException::withMessages([
                        'payment_evidence_mode' =>
                            'طريقة الإثبات غير متاحة حاليًا.',
                    ]);
                }

                $sender = trim(
                    (string) ($data['sender_name'] ?? '')
                );

                $reference = trim(
                    (string) ($data['payment_reference'] ?? '')
                );

                if (
                    in_array($mode, ['reference', 'manual'], true)
                    && $sender === ''
                ) {
                    throw ValidationException::withMessages([
                        'sender_name' => 'أدخل اسم صاحب الحساب المحوّل منه.',
                    ]);
                }

                if ($mode === 'reference' && $reference === '') {
                    throw ValidationException::withMessages([
                        'payment_reference' => 'أدخل رقم عملية التحويل.',
                    ]);
                }

                if ($mode === 'upload') {

                    $file = $data['payment_proof'] ?? null;

                    if (! $file instanceof UploadedFile) {
                        throw ValidationException::withMessages([
                            'payment_proof' => 'أرفق إشعار التحويل.',
                        ]);
                    }

                    $path = $file->store(
                        'payment-proofs/customer-menu/'
                        . $lockedOrder->id . '/retry',
                        'local'
                    );

                    if (! $path) {
                        throw ValidationException::withMessages([
                            'payment_proof' => 'تعذر حفظ الملف.',
                        ]);
                    }
                }

                // A separate payment attempt.
                // Never overwrite the rejected payment.

                $payment = new Payment();

                $payment->forceFill([
                    'order_type' => 'order',
                    'order_id' => $lockedOrder->id,
                    'location_id' => $lockedOrder->location_id,

                    'payment_method_id' =>
                        $original->payment_method_id,

                    'location_payment_account_id' =>
                        $original->location_payment_account_id,

                    'retry_of_payment_id' => $original->id,

                    'amount' => $original->amount,

                    'status' => 'pending_verification',

                    'customer_evidence_mode' => $mode,

                    'sender_name' =>
                        $mode === 'upload'
                            ? null : $sender,

                    'reference_number' =>
                        $mode === 'reference'
                            ? $reference : null,

                    'sender_account_last4' =>
                        $mode !== 'upload'
                            ? ($data['sender_account_last4'] ?? null)
                            : null,

                    'payment_proof' => $path,

                    'received_by' => $original->received_by,

                    // Existing pending-payment convention.
                    // Actual settlement date is set on approval.
                    'paid_at' => now(),

                ])->save();

                $lockedOrder->forceFill([
                    'customer_payment_retry_used_at' => now(),
                    'payment_status' =>
                        'pending_payment_verification',
                ])->save();

                return $payment;
            });

        } catch (\Throwable $exception) {

            // Do not remove a file referenced by a committed payment.

            if ($path) {
                try {
                    if (! Payment::query()
                        ->where('payment_proof', $path)
                        ->exists()) {

                        Storage::disk('local')->delete($path);
                    }
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $exception;
        }
    }
}
