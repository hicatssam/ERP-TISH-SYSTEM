<?php

namespace App\Services\Payments\Wallet;

use App\Models\LocationPaymentMethod;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\WalletPayment;
use App\Services\ActivityLogger;
use App\Services\Finance\FinancialPostingService;
use App\Services\Payments\PaymentCheckoutSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Takes a customer through paying a menu order from a wallet: phone, code, charge.
 *
 * The order counts as paid only after the company told our server so, for the exact
 * amount. A charge without an answer stays "checking" and blocks any other charge.
 */
final class CustomerWalletPayment
{
    public const RESEND_AFTER = 60;
    public const CODE_LIVES = 300;
    /** Longer than any single call to the company may take. */
    public const ANSWER_WAIT = 20;
    private const MAX_WRONG_CODES = 5;
    private const MAX_CODES_PER_ORDER = 6;
    private const MAX_CODES_PER_PHONE = 6;

    public function __construct(private readonly FinancialPostingService $posting)
    {
    }

    /** The wallet method this order waits to be paid with, or null when there is nothing to pay here. */
    public function methodFor(Order $order): ?PaymentMethod
    {
        $method = $this->chosenMethod($order);

        return $method && WalletPay::handles($method) && $this->isUnpaid($order) ? $method : null;
    }

    /** @return array<string, mixed> what the payment page shows */
    public function state(Order $order): array
    {
        $order->refresh();
        $try = $this->lastTry($order);
        if ($try?->status === WalletPayment::CHECKING) {
            $try = $this->recheck($try);
            $order->refresh();
        }
        if ($try?->status === WalletPayment::CODE_SENT && $this->codeIsOld($try)) {
            WalletPayment::query()->whereKey($try->id)->where('status', WalletPayment::CODE_SENT)
                ->update(['status' => WalletPayment::FAILED, 'reason' => 'expired']);
            $try->refresh();
        }

        $paid = $order->getRawOriginal('payment_status') === 'paid';
        $step = match (true) {
            $paid => 'paid',
            $order->statusValue() === 'cancelled' => 'closed',
            $try?->status === WalletPayment::CHECKING => 'checking',
            // Charged, yet the order changed meanwhile: the staff settle the difference.
            $try?->status === WalletPayment::PAID => 'paid',
            $this->methodFor($order) === null => 'closed',
            $try?->status === WalletPayment::CODE_SENT => 'code',
            default => 'phone',
        };

        return [
            'ok' => true,
            'step' => $step,
            'attempt' => $step === 'code' ? $try->uuid : null,
            'phone_hint' => in_array($step, ['code', 'checking'], true) ? $try->phone_hint : null,
            'code_seconds' => $step === 'code' ? max(0, self::CODE_LIVES - $this->age($try)) : null,
            'resend_seconds' => $step === 'code' ? max(0, self::RESEND_AFTER - $this->age($try)) : null,
            'amount' => (float) ($step === 'paid' && $try?->paid_at ? $try->amount : $order->total_amount),
            'can_pay_on_pickup' => $step === 'phone' && $this->cashMethod($order) !== null,
            'message' => $step === 'phone' && $try?->status === WalletPayment::FAILED ? self::reasonText($try->reason) : null,
        ];
    }

    public function sendCode(Order $order, string $phone): array
    {
        $gateway = WalletPay::gateway();
        $phone = self::localPhone($phone);
        if ($phone === null) {
            return $this->refuse($order, 'اكتب رقم جوال صحيح يبدأ بـ 05.');
        }

        $try = DB::transaction(function () use ($order, $phone): WalletPayment|string {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $method = $this->methodFor($locked);
            if (! $method) {
                return 'هذا الطلب لا يحتاج إلى دفع من هنا.';
            }
            $tries = WalletPayment::query()->where('order_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            $last = $tries->last();
            if ($tries->contains(fn (WalletPayment $row): bool => in_array($row->status, [WalletPayment::CHECKING, WalletPayment::PAID], true))) {
                return 'نتحقق من دفعتك السابقة. لا تدفع مرة ثانية.';
            }
            if ($last && $last->status !== WalletPayment::FAILED && $this->age($last) < self::RESEND_AFTER) {
                return 'أرسلنا كودًا قبل قليل. انتظر دقيقة ثم اطلب كودًا جديدًا.';
            }
            $phoneKey = 'wallet-code:'.hash('sha256', $phone);
            if ($tries->count() >= self::MAX_CODES_PER_ORDER || RateLimiter::tooManyAttempts($phoneKey, self::MAX_CODES_PER_PHONE)) {
                return 'طلبت أكوادًا كثيرة. جرّب بعد ساعة أو تواصل مع المطعم.';
            }
            RateLimiter::hit($phoneKey, 3600);
            WalletPayment::query()->where('order_id', $locked->id)
                ->whereIn('status', [WalletPayment::STARTING, WalletPayment::CODE_SENT])
                ->update(['status' => WalletPayment::FAILED, 'reason' => 'replaced']);

            return WalletPayment::query()->create([
                'uuid' => (string) Str::uuid(), 'order_id' => $locked->id, 'location_id' => $locked->location_id,
                'payment_method_id' => $method->id, 'amount' => $locked->total_amount,
                'phone_hint' => substr($phone, 0, 3).'•••••'.substr($phone, -2),
                'status' => WalletPayment::STARTING,
            ]);
        });
        if (is_string($try)) {
            return $this->refuse($order, $try);
        }

        $result = $this->ask(fn (): WalletResult => $gateway->requestCode($phone, (float) $try->amount, $try->uuid), $try);
        $sent = $result->state === WalletResult::CODE_SENT && filled($result->reference);
        WalletPayment::query()->whereKey($try->id)->where('status', WalletPayment::STARTING)->update($sent
            ? ['status' => WalletPayment::CODE_SENT, 'provider_reference' => $result->reference, 'code_sent_at' => now()]
            : ['status' => WalletPayment::FAILED, 'reason' => $result->reason ?? 'no_code']);

        return $this->state($order);
    }

    public function charge(Order $order, string $uuid, string $code): array
    {
        $gateway = WalletPay::gateway();
        $try = WalletPayment::query()->where('order_id', $order->id)->where('uuid', $uuid)->first();
        if (! $try || $try->status !== WalletPayment::CODE_SENT || $this->codeIsOld($try)) {
            return $this->state($order);
        }

        // The order is locked here, so a change of its total or a second press cannot pass at the same time.
        $claimed = DB::transaction(function () use ($order, $try): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($this->methodFor($locked) === null) {
                return false;
            }
            if (abs((float) $locked->total_amount - (float) $try->amount) > 0.004) {
                WalletPayment::query()->whereKey($try->id)->where('status', WalletPayment::CODE_SENT)
                    ->update(['status' => WalletPayment::FAILED, 'reason' => 'total_changed']);

                return false;
            }

            return WalletPayment::query()->whereKey($try->id)->where('status', WalletPayment::CODE_SENT)
                ->update(['status' => WalletPayment::CHECKING, 'charged_at' => now()]) === 1;
        });
        if (! $claimed) {
            return $this->state($order);
        }

        $result = $this->ask(fn (): WalletResult => $gateway->charge((string) $try->provider_reference, $code), $try);
        if ($result->state === WalletResult::WRONG_CODE) {
            $wrong = $try->wrong_codes + 1;
            $over = $wrong >= self::MAX_WRONG_CODES;
            WalletPayment::query()->whereKey($try->id)->where('status', WalletPayment::CHECKING)->update([
                'status' => $over ? WalletPayment::FAILED : WalletPayment::CODE_SENT,
                'reason' => $over ? 'wrong_codes' : null, 'wrong_codes' => $wrong, 'charged_at' => null,
            ]);

            return $over ? $this->state($order) : $this->refuse($order, 'الكود غير صحيح. تأكد منه وجرّب مرة ثانية.');
        }
        $this->finish($try, $result);

        // Not state(): an answer that was lost a moment ago is asked for again by the page, not here.
        return $result->state === WalletResult::UNKNOWN
            ? ['ok' => true, 'step' => 'checking', 'phone_hint' => $try->phone_hint, 'amount' => (float) $try->amount]
            : $this->state($order);
    }

    /** The customer gives up on the wallet and pays at the restaurant. */
    public function payOnPickup(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $busy = WalletPayment::query()->where('order_id', $locked->id)
                ->whereIn('status', [WalletPayment::CHECKING, WalletPayment::PAID])->lockForUpdate()->exists();
            if ($busy || $this->methodFor($locked) === null || $this->cashMethod($locked) === null) {
                return false;
            }
            WalletPayment::query()->where('order_id', $locked->id)
                ->whereIn('status', [WalletPayment::STARTING, WalletPayment::CODE_SENT])
                ->update(['status' => WalletPayment::FAILED, 'reason' => 'pays_on_pickup']);
            $locked->forceFill(['payment_arrangement' => 'pay_on_pickup'])->save();

            return true;
        });
    }

    /** Asks the company about a charge that has no answer yet. */
    public function recheck(WalletPayment $try): WalletPayment
    {
        // Not while the charge itself may still be waiting for its answer, and then one
        // question every few seconds, however many pages are open.
        if (WalletPay::isOn() && $try->charged_at?->lte(now()->subSeconds(self::ANSWER_WAIT)) && RateLimiter::attempt('wallet-recheck:'.$try->id, 1, fn (): bool => true, 4)) {
            $this->finish($try, $this->ask(fn (): WalletResult => WalletPay::gateway()->status((string) $try->provider_reference), $try));
        }

        return $try->refresh();
    }

    public static function localPhone(string $phone): ?string
    {
        $phone = strtr($phone, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            [...range(0, 9), ...range(0, 9)]
        ));
        $phone = preg_replace('/^(?:\+|00)?97[02]0?(?=5)/', '0', preg_replace('/[^\d+]/', '', $phone));

        return preg_match('/\A05\d{8}\z/', $phone) ? $phone : null;
    }

    private function finish(WalletPayment $try, WalletResult $result): void
    {
        if ($result->state === WalletResult::DECLINED) {
            WalletPayment::query()->whereKey($try->id)->where('status', WalletPayment::CHECKING)
                ->update(['status' => WalletPayment::FAILED, 'reason' => $result->reason ?? 'declined']);

            return;
        }
        if ($result->state !== WalletResult::PAID) {
            return;
        }
        // Only the exact amount counts; anything else is left for a person to look at.
        if ($result->amount === null || abs($result->amount - (float) $try->amount) > 0.004) {
            Log::critical('Wallet payment: the charged amount is not the amount asked for', ['wallet_payment_id' => $try->id]);

            return;
        }
        $this->record($try);
    }

    private function record(WalletPayment $try): void
    {
        DB::transaction(function () use ($try): void {
            $order = Order::query()->lockForUpdate()->findOrFail($try->order_id);
            $locked = WalletPayment::query()->lockForUpdate()->findOrFail($try->id);
            if ($locked->status !== WalletPayment::CHECKING) {
                return;
            }
            $actor = User::query()->findOrFail($order->created_by);
            // Kept even when the order was cancelled meanwhile: the money did arrive and has to be given back.
            $payment = Payment::query()->create([
                'order_type' => 'order', 'order_id' => $order->id, 'location_id' => $order->location_id,
                'payment_method_id' => $locked->payment_method_id, 'amount' => $locked->amount, 'status' => 'confirmed',
                'reference_number' => $locked->provider_reference, 'sender_phone' => $locked->phone_hint,
                'received_by' => $actor->id, 'verified_by' => $actor->id, 'verified_at' => now(), 'paid_at' => now(),
            ]);
            $this->posting->collection($payment, $actor);
            $locked->update(['status' => WalletPayment::PAID, 'paid_at' => now(), 'payment_id' => $payment->id]);

            $received = (float) $order->payments()->whereIn('status', ['confirmed', 'corrected'])->sum('amount');
            $order->forceFill([
                'payment_status' => $received + 0.004 >= (float) $order->total_amount ? 'paid' : 'partially_paid',
            ])->save();
            if ($order->statusValue() === 'cancelled') {
                Log::critical('Wallet payment arrived for a cancelled order', ['order_id' => $order->id, 'payment_id' => $payment->id]);
            }
            ActivityLogger::log($actor->id, 'payment.wallet_paid', 'payments', 'payments', $payment->id,
                newValues: $payment->only(['amount', 'status', 'order_id', 'payment_method_id']),
                metadata: ['location_id' => $order->location_id, 'wallet_payment_id' => $locked->id]);
        });
    }

    /** A call that broke has no known result: it may have reached the company. */
    private function ask(callable $call, WalletPayment $try): WalletResult
    {
        try {
            return $call();
        } catch (Throwable $exception) {
            Log::error('Wallet payment: the company did not answer', ['wallet_payment_id' => $try->id, 'error' => $exception::class]);

            return new WalletResult(WalletResult::UNKNOWN);
        }
    }

    private function refuse(Order $order, string $message): array
    {
        return ['message' => $message, 'refused' => true] + $this->state($order);
    }

    private function chosenMethod(Order $order): ?PaymentMethod
    {
        $id = (int) data_get($order->public_order_meta, 'wallet_method_id');

        return $id > 0 && WalletPay::isOn() && app(PaymentCheckoutSettings::class)->customerNonCashEnabled()
            ? PaymentMethod::query()->where('is_active', true)->find($id) : null;
    }

    private function isUnpaid(Order $order): bool
    {
        return $order->order_source === 'customer_menu' && $order->statusValue() === 'draft'
            && $order->getRawOriginal('payment_arrangement') === 'pay_now'
            && $order->getRawOriginal('payment_status') === 'payment_pending'
            && (float) $order->total_amount > 0
            && ! $order->payments()->where('status', '!=', 'rejected')->exists();
    }

    private function cashMethod(Order $order): ?LocationPaymentMethod
    {
        return app(PaymentCheckoutSettings::class)->customerCashEnabled()
            ? LocationPaymentMethod::query()->where('location_id', $order->location_id)->where('is_active', true)
                ->whereIn('payment_method_id', PaymentMethod::query()->where('is_active', true)->where('type', 'cash')->select('id'))->first()
            : null;
    }

    private function lastTry(Order $order): ?WalletPayment
    {
        // An unanswered or finished charge matters more than anything after it.
        return WalletPayment::query()->where('order_id', $order->id)
            ->orderByRaw("CASE WHEN status IN ('checking', 'paid') THEN 0 ELSE 1 END")->orderByDesc('id')->first();
    }

    private function age(WalletPayment $try): int
    {
        return (int) ($try->code_sent_at ?? $try->created_at)->diffInSeconds(now(), true);
    }

    private function codeIsOld(WalletPayment $try): bool
    {
        return $this->age($try) >= self::CODE_LIVES;
    }

    private static function reasonText(?string $reason): ?string
    {
        return match ($reason) {
            'replaced' => null,
            'no_wallet' => 'هذا الرقم ليس له محفظة. تأكد من الرقم وجرّب مرة ثانية.',
            'no_balance' => 'الرصيد لا يكفي. لم نخصم شيئًا.',
            'expired' => 'انتهى وقت الكود. لم نخصم شيئًا، اطلب كودًا جديدًا.',
            'wrong_codes' => 'أدخلت كودًا غير صحيح عدة مرات. لم نخصم شيئًا، اطلب كودًا جديدًا.',
            'total_changed' => 'تغيّر مبلغ الطلب. راجع المبلغ واطلب كودًا جديدًا.',
            'no_code' => 'تعذر إرسال الكود. جرّب مرة ثانية.',
            default => 'لم تتم عملية الدفع ولم نخصم شيئًا. جرّب مرة ثانية.',
        };
    }
}
