<?php

namespace App\Services\SalesChannels;

use App\Models\AccountingAccount;
use App\Models\AccountingVoucher;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\SalesChannel;
use App\Models\SalesChannelCommission;
use App\Models\User;
use App\Services\Finance\AccountingBookService;
use App\Support\BusinessTime;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * What the restaurant owes a sales channel. The restaurant collects from the customer,
 * so every invoiced order adds the channel's commission and every payment takes it off.
 */
class SalesChannelAccountService
{
    public const PAYABLE = '2450';
    private const COMMISSIONS = '6450';

    public function __construct(
        private readonly AccountingBookService $books,
        private readonly OrderSalesChannelService $orders,
    ) {}

    /**
     * Brings the debt for one invoiced order to what its commission is now, or to nothing once it is cancelled.
     * The caller holds the order lock and calls this in its transaction.
     */
    public function syncOrder(Order $order, User $actor, bool $cancelled = false): void
    {
        if (! $order->sales_channel_id) {
            return;
        }
        if (! $cancelled) {
            $order = $this->orders->refreshCommission($order);
        }
        // The part of the discount the channel pays itself lowers what it is owed.
        $due = $cancelled ? 0.0 : (float) $order->channel_commission_amount - (float) $order->channel_discount_funded_by_channel;
        $delta = round($due - (float) SalesChannelCommission::query()->where('order_id', $order->id)->sum('amount'), 2);
        if (abs($delta) < 0.005) {
            return;
        }

        $row = SalesChannelCommission::query()->create([
            'sales_channel_id' => $order->sales_channel_id, 'location_id' => $order->location_id, 'order_id' => $order->id,
            'amount' => $delta, 'entry_date' => BusinessTime::today(), 'created_by' => $actor->id,
        ]);
        $this->books->postSourceEntry('sales_channel_commissions', $row->id, (int) $order->location_id, BusinessTime::today(),
            "عمولة {$order->salesChannel?->name} على الطلب {$order->order_number}", [
                ['account_id' => $this->account(self::COMMISSIONS)->id, 'debit' => max(0, $delta), 'credit' => max(0, -$delta)],
                ['account_id' => $this->account(self::PAYABLE)->id, 'debit' => max(0, -$delta), 'credit' => max(0, $delta)],
            ], $actor);
    }

    /**
     * Owed, paid and left, by branch.
     *
     * @param array<int> $locationIds
     * @return Collection<int, array{due: float, paid: float, balance: float}> location id => amounts
     */
    public function balances(SalesChannel $channel, array $locationIds): Collection
    {
        $due = SalesChannelCommission::query()->where('sales_channel_id', $channel->id)->whereIn('location_id', $locationIds)
            ->groupBy('location_id')->selectRaw('location_id, SUM(amount) as total')->pluck('total', 'location_id');
        $paid = $this->payments($channel, $locationIds)->where('status', 'posted')
            ->groupBy('location_id')->selectRaw('location_id, SUM(amount) as total')->pluck('total', 'location_id');

        return collect($locationIds)->mapWithKeys(fn ($id): array => [(int) $id => [
            'due' => round((float) ($due[$id] ?? 0), 2),
            'paid' => round((float) ($paid[$id] ?? 0), 2),
            'balance' => round((float) ($due[$id] ?? 0) - (float) ($paid[$id] ?? 0), 2),
        ]]);
    }

    /** @param array<int> $locationIds */
    public function payments(SalesChannel $channel, array $locationIds)
    {
        return AccountingVoucher::query()->where('sales_channel_id', $channel->id)->whereIn('location_id', $locationIds);
    }

    /** A posted payment voucher: it leaves the cash box or the bank and shows in the day's cash count. */
    public function pay(SalesChannel $channel, array $data, ?UploadedFile $proof, User $actor): AccountingVoucher
    {
        return DB::transaction(function () use ($channel, $data, $proof, $actor): AccountingVoucher {
            // One payment at a time, so two of them cannot both see the same debt.
            SalesChannel::query()->lockForUpdate()->findOrFail($channel->id);
            $made = AccountingVoucher::query()->where('request_key', $data['request_key'])->first();
            if ($made) {
                abort_unless((int) $made->sales_channel_id === (int) $channel->id, 409);

                return $made;
            }

            $left = $this->balances($channel, [(int) $data['location_id']])->first()['balance'];
            if ((float) $data['amount'] > $left + 0.004) {
                throw ValidationException::withMessages(['amount' => $left > 0
                    ? 'المبلغ أكبر من المستحق للقناة: ₪'.number_format($left, 2).'.'
                    : 'لا يوجد مبلغ مستحق لهذه القناة في هذا الفرع.']);
            }

            $method = PaymentMethod::query()->active()->findOrFail($data['payment_method_id']);
            $reference = trim((string) ($data['external_reference'] ?? ''));
            if ($method->requires_reference && $reference === '') {
                throw ValidationException::withMessages(['external_reference' => 'طريقة الدفع تحتاج رقم مرجع.']);
            }
            $voucher = $this->books->createVoucher([
                'request_key' => $data['request_key'], 'type' => 'payment', 'location_id' => (int) $data['location_id'],
                'payment_method_id' => $method->id,
                'treasury_account_id' => $this->account($method->type === 'cash' ? '1000' : '1010')->id,
                'counter_account_id' => $this->account(self::PAYABLE)->id,
                'voucher_date' => BusinessTime::today(), 'amount' => $data['amount'], 'party_name' => $channel->name,
                'external_reference' => $reference !== '' ? $reference : 'CH-'.Str::upper(Str::substr($data['request_key'], 0, 13)),
                'description' => trim("دفع عمولات {$channel->name}. ".($data['note'] ?? '')),
            ], $proof, $actor);
            $voucher->forceFill(['sales_channel_id' => $channel->id])->save();

            return $this->books->postVoucher($voucher, $actor);
        });
    }

    private function account(string $code): AccountingAccount
    {
        return AccountingAccount::query()->where('code', $code)->where('is_active', true)->first()
            ?? throw ValidationException::withMessages(['accounting' => 'حسابات قنوات البيع غير متاحة في دفتر الأستاذ.']);
    }
}
