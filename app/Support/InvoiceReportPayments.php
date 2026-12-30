<?php

namespace App\Support;

use App\Models\Invoice;

final class InvoiceReportPayments
{
    public static function columns(Invoice $invoice): array
    {
        $methods = [];
        $accounts = [];
        $details = [];

        $currency = once(static fn (): string => (string) (app(\App\Services\PrintThemeService::class)
            ->settings()['currency_symbol'] ?? '₪'));

        $money = static fn ($amount) =>
            number_format((float) $amount, 2).' '.$currency;

        $label = static fn ($status) => match ($status) {
            'confirmed' => 'مؤكد',
            'pending_verification' => 'بانتظار التحقق',
            'rejected' => 'مرفوض',
            'corrected' => 'مصحح',
            'refunded' => 'مسترد',
            default => (string) $status,
        };

        $payments = $invoice->order_id
            ? $invoice->reportOrderPayments->filter(fn ($p) =>
                (int) $p->order_id === (int) $invoice->order_id
                && $p->orderTypeValue() === $invoice->orderTypeValue()
                && (int) $p->location_id === (int) $invoice->location_id
            ) : collect();

        foreach ($payments as $payment) {
            $method = $payment->paymentMethod;
            $account = $payment->locationPaymentAccount;
            $methods[] = ($method?->name_ar
                ?: ($method?->name ?: 'طريقة غير محددة'));

            if ($account
                && (int) $account->location_id === (int) $payment->location_id
                && (int) $account->payment_method_id === (int) $payment->payment_method_id) {

                $accounts[] = (implode(' — ', array_unique(array_filter([
                    $account->name,
                    $account->provider_name,
                    $account->account_holder_name,
                ]))) ?: 'حساب دون اسم');

            } else {
                $accounts[] = ($method?->isSalesChannel()
                    ? 'حساب القناة'
                    : ($method?->type === 'cash'
                    ? 'نقدي'
                    : 'الحساب غير محدد'));
            }

            $line = $money($payment->amount)
                .' — '.$label($payment->statusValue());

            $refund = (float) $payment->refunds->sum('amount');

            if ($refund > 0) {
                $line .= ' | مرتجع: '.$money($refund);
            }

            if ($payment->reference_number) {
                $line .= ' | مرجع: '.$payment->reference_number;
            }

            $details[] = $line;
        }

        foreach ($invoice->customerPaymentAllocations as $allocation) {
            $payment = $allocation->customerPayment;

            if (!$payment) continue;

            if ((int) $payment->location_id !== (int) $invoice->location_id) {
                $methods[] = 'تخصيص دفعة عميل';
                $accounts[] = '—';
                $details[] = $money($allocation->amount)
                    .' — تخصيص من فرع آخر';
                continue;
            }

            $method = $payment->paymentMethod;

            $methods[] = ($method?->name_ar
                ?: ($method?->name ?: 'طريقة غير محددة'))
                .' (دفعة عميل)';

            $accounts[] = ($method?->type === 'cash'
                ? 'نقدي'
                : 'الحساب غير محدد');

            $details[] = $money($allocation->amount)
                .' — تخصيص للفاتورة — '.$label($payment->status);
        }

        if (!$methods) {
            return [
                '—',
                '—',
                (float) $invoice->paid_amount > 0
                    ? 'مدفوع دون تفاصيل دفعات متاحة'
                    : 'لا توجد دفعات مسجلة',
            ];
        }

        return [
            implode("\n", $methods),
            implode("\n", $accounts),
            implode("\n", $details),
        ];
    }
}
