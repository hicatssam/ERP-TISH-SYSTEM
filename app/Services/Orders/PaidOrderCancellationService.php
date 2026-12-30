<?php

namespace App\Services\Orders;

use App\Http\Controllers\Finance\PaymentController;
use App\Http\Requests\Finance\RefundPaymentRequest;
use App\Models\LocationPaymentAccount;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Gives the collected money back and cancels the order as one step:
 * both are recorded, or neither is.
 */
class PaidOrderCancellationService
{
    public function __construct(private OrderService $orders) {}

    /**
     * What must be given back before this order can be cancelled.
     *
     * @return array{total: float, blocked: ?string, payments: array<int, array{id: int, name: string, amount: float, choices: array<string, string>}>}|null
     */
    public function options(Order $order, User $actor): ?array
    {
        $payments = $this->collected($order);
        if ($payments->isEmpty()) {
            return null;
        }

        $rows = $payments->map(fn (array $row): array => [
            'id' => (int) $row['payment']->id,
            'name' => $row['payment']->paymentMethod?->name_ar ?: ($row['payment']->paymentMethod?->name ?: 'دفعة'),
            'amount' => $row['net'],
            'choices' => $this->choices($row['payment']),
        ])->values()->all();

        $blocked = null;
        if (! $payments->every(fn (array $row): bool => $actor->can('refund', $row['payment']))) {
            $blocked = 'إلغاء طلب مدفوع يحتاج موظفًا لديه صلاحية استرداد المبالغ.';
        } elseif (collect($rows)->contains(fn (array $row): bool => $row['choices'] === [])) {
            $blocked = 'لا توجد طريقة مفعلة لإعادة المبلغ في هذا الفرع. راجع طرق الدفع وحسابات الصرف.';
        }

        return ['total' => round((float) $payments->sum('net'), 2), 'blocked' => $blocked, 'payments' => $rows];
    }

    /** @param array<string, mixed> $data validated input of CancelOrderRequest */
    public function cancel(Request $request, Order $order, User $actor, array $data): Order
    {
        return DB::transaction(function () use ($request, $order, $actor, $data): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($actor->can('cancel', $locked), 403);

            $payments = $this->collected($locked);
            $total = round((float) $payments->sum('net'), 2);
            if (abs($total - round((float) ($data['expected_refund'] ?? 0), 2)) > 0.004) {
                throw ValidationException::withMessages([
                    'expected_refund' => sprintf('تغيّر المبلغ المدفوع وأصبح ₪%.2f. أغلق النافذة وافتحها من جديد.', $total),
                ]);
            }

            foreach ($payments as $row) {
                $payment = $row['payment'];
                abort_unless($actor->can('refund', $payment), 403, 'لا تمتلك صلاحية استرداد المبالغ.');

                $choice = (string) ($data['refund_via'][$payment->id] ?? '');
                if (! array_key_exists($choice, $this->choices($payment))) {
                    throw ValidationException::withMessages(['refund_via' => 'اختر كيف أُعيد المبلغ للزبون.']);
                }
                [$method, $account] = array_map('intval', explode(':', $choice));
                $this->refund($request, $payment, $actor, [
                    'amount' => $row['net'],
                    'payment_method_id' => $method,
                    'source_payment_account_id' => $account ?: null,
                    'reason' => $data['cancellation_reason'],
                ]);
            }

            return $this->orders->cancelOrder(
                $locked, $data['cancellation_reason'], $actor,
                $data['stock_disposition'] ?? null, $data['line_dispositions'] ?? []
            );
        });
    }

    /** @return Collection<int, array{payment: Payment, net: float}> */
    private function collected(Order $order): Collection
    {
        return $order->payments()->with('paymentMethod')->withSum('refunds as refunded_amount', 'amount')
            ->whereIn('status', ['confirmed', 'corrected', 'refunded'])->orderBy('id')->get()
            ->map(fn (Payment $payment): array => [
                'payment' => $payment,
                'net' => round((float) $payment->amount - (float) ($payment->refunded_amount ?? 0), 2),
            ])
            ->filter(fn (array $row): bool => $row['net'] > 0.004)->values();
    }

    /**
     * The way it was paid comes first; cash is always the other way back.
     *
     * @return array<string, string> "method:account" => label
     */
    private function choices(Payment $payment): array
    {
        $methods = PaymentMethod::query()->activeOrChannel((bool) $payment->paymentMethod?->isSalesChannel())
            ->where(fn ($query) => $query->whereKey($payment->payment_method_id)->orWhere('type', 'cash'))
            ->where(function ($query) use ($payment): void {
                $query->whereDoesntHave('locationPaymentMethods')
                    ->orWhereHas('locationPaymentMethods', fn ($assignment) =>
                        $assignment->where('location_id', $payment->location_id)->where('is_active', true));
            })
            ->orderBy('sort_order')->orderBy('id')->get()
            ->sortByDesc(fn (PaymentMethod $method): bool => (int) $method->id === (int) $payment->payment_method_id);

        $choices = [];
        foreach ($methods as $method) {
            $name = $method->name_ar ?: $method->name;
            if (! in_array($method->type, ['bank_transfer', 'electronic_wallet'], true)) {
                $choices[$method->id.':0'] = $name;
                continue;
            }
            $accounts = LocationPaymentAccount::query()
                ->where('location_id', $payment->location_id)->where('payment_method_id', $method->id)
                ->where('is_active', true)->where('can_disburse', true)
                ->orderBy('sort_order')->orderBy('name')->get();
            foreach ($accounts as $account) {
                $choices[$method->id.':'.$account->id] = $name.' — '.$account->name;
            }
        }

        return $choices;
    }

    /** The existing refund keeps its own cash-day, account and ledger rules. */
    private function refund(Request $request, Payment $payment, User $actor, array $data): void
    {
        $refund = RefundPaymentRequest::create('/payments/'.$payment->id.'/refund', 'POST', $data);
        $refund->setContainer(app());
        $refund->setRedirector(app('redirect'));
        $refund->setUserResolver(fn () => $actor);
        if ($request->hasSession()) {
            $refund->setLaravelSession($request->session());
        }
        $validator = Validator::make($data, $refund->rules());
        $validator->validate();
        $refund->setValidator($validator);

        app(PaymentController::class)->refund($refund, $payment);
    }
}
