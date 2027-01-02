<?php

namespace App\Services\SalesChannels;

use App\Enums\LedgerEntryType;
use App\Enums\SalesChannelType;
use App\Enums\SettlementCycle;
use App\Models\AccountingAccount;
use App\Models\AccountingVoucher;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\SalesChannel;
use App\Models\SalesChannelCommission;
use App\Models\SalesLedgerEntry;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Finance\AccountingBookService;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The running account with a sales channel. Above zero the restaurant owes it: its commissions, less what it was paid.
 * Below zero it owes the restaurant: what it took from the customers itself, less what it handed over.
 */
class SalesChannelAccountService
{
    public const PAYABLE = '2450';
    private const COMMISSIONS = '6450';

    public function __construct(
        private readonly AccountingBookService $books,
        private readonly OrderSalesChannelService $orders,
        private readonly SalesChannelPricingService $pricing,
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
        $delta = round($due - (float) SalesChannelCommission::query()
            ->where('order_id', $order->id)->where('kind', SalesChannelCommission::COMMISSION)->sum('amount'), 2);
        if (abs($delta) < 0.005) {
            return;
        }

        $this->commissionRow($order, $order->salesChannel, $delta, $actor);
    }

    private function commissionRow(Order $order, SalesChannel $channel, float $amount, User $actor): void
    {
        $row = SalesChannelCommission::query()->create([
            'sales_channel_id' => $channel->id, 'location_id' => $order->location_id, 'order_id' => $order->id,
            'amount' => $amount, 'entry_date' => BusinessTime::today(), 'created_by' => $actor->id,
        ]);
        $this->postRow($row, "عمولة {$channel->name} على الطلب {$order->order_number}", $actor);
    }

    private function postRow(SalesChannelCommission $row, string $description, User $actor): void
    {
        $amount = (float) $row->amount;
        $this->books->postSourceEntry('sales_channel_commissions', $row->id, (int) $row->location_id, BusinessTime::today(), $description, [
            ['account_id' => $this->account(self::COMMISSIONS)->id, 'debit' => max(0, $amount), 'credit' => max(0, -$amount)],
            ['account_id' => $this->account(self::PAYABLE)->id, 'debit' => max(0, -$amount), 'credit' => max(0, $amount)],
        ], $actor);
    }

    /** Money the channel took from the customer, or gave back, once its ledger entry is booked on the channel's account. */
    public function recordCollection(SalesLedgerEntry $entry, User $actor): void
    {
        $refund = $entry->entry_type === LedgerEntryType::Refund ? Refund::query()->find($entry->reference_id) : null;
        $payment = match ($entry->entry_type) {
            LedgerEntryType::PaymentCollection, LedgerEntryType::PaymentReversal => Payment::query()->find($entry->reference_id),
            LedgerEntryType::Refund => $refund?->payment,
            default => null,
        };
        $method = $refund ? $refund->payment_method_id : $payment?->payment_method_id;
        if (! $payment || (int) $method !== (int) PaymentMethod::query()->where('code', PaymentMethod::SALES_CHANNEL)->value('id')) {
            return;
        }
        $order = Order::withTrashed()->findOrFail($payment->order_id);
        SalesChannelCommission::query()->firstOrCreate(['sales_ledger_entry_id' => $entry->id], [
            'sales_channel_id' => $order->sales_channel_id, 'location_id' => $entry->location_id, 'order_id' => $order->id,
            'kind' => SalesChannelCommission::COLLECTION, 'entry_date' => $entry->entry_date, 'created_by' => $actor->id,
            'amount' => $entry->entry_type === LedgerEntryType::PaymentCollection ? -(float) $entry->amount : (float) $entry->amount,
        ]);
        // A correction or a refund may leave the channel holding nothing of this order.
        $order->forceFill(['collected_by_channel' => (float) SalesChannelCommission::query()->where('order_id', $order->id)
            ->where('kind', SalesChannelCommission::COLLECTION)->sum('amount') < -0.004])->saveQuietly();
    }

    /** An order entered under the wrong channel: its commission and what the channel collected go to the right one, dated today. */
    public function moveOrder(Order $order, SalesChannel $to, ?string $reference, string $reason, User $actor): void
    {
        DB::transaction(function () use ($order, $to, $reference, $reason, $actor): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $order->salesChannel;
            $invoice = $order->invoice;
            $reference = $to->type === SalesChannelType::Direct ? null : (trim((string) $reference) ?: null);
            $this->must($from !== null && $order->statusValue() !== 'cancelled' && $invoice?->isActive(), 'التغيير متاح لطلب عليه فاتورة وغير ملغى.');
            $this->must($to->is_active, 'القناة المختارة موقوفة.');
            $this->assertReferenceFree($to->id, $reference, $order->id);
            $before = ['channel' => $from->name, 'reference' => $order->sales_channel_reference];

            if ((int) $from->id !== (int) $to->id) {
                // Another discount would change what the customer already paid.
                $this->must((float) $order->channel_discount_amount < 0.005 && (float) $to->discount_value <= 0,
                    'لإحدى القناتين خصم على سعر الزبون، فتغيير القناة يغيّر الفاتورة. ألغِ الطلب وسجّله من جديد.');
                $rows = SalesChannelCommission::query()->where('order_id', $order->id)->get()->groupBy('kind');
                $collected = round((float) $rows->get(SalesChannelCommission::COLLECTION)?->sum('amount'), 2);
                $this->must(abs($collected) < 0.005 || $to->mayCollect(),
                    "القبض مسجّل على {$from->name}، و{$to->name} لا تقبض من الزبون. صحّح طريقة الدفع أولًا.");
                $commission = round((float) $rows->get(SalesChannelCommission::COMMISSION)?->sum('amount'), 2);
                if (abs($commission) >= 0.005) {
                    $this->commissionRow($order, $from, -$commission, $actor);
                }
                if (abs($collected) >= 0.005) {
                    // The same account of the same branch in the books, so no journal.
                    foreach ([[$from->id, -$collected], [$to->id, $collected]] as [$channel, $amount]) {
                        SalesChannelCommission::query()->create(['sales_channel_id' => $channel, 'location_id' => $order->location_id,
                            'order_id' => $order->id, 'kind' => SalesChannelCommission::COLLECTION, 'amount' => $amount,
                            'note' => 'نقل الطلب بين القنوات', 'entry_date' => BusinessTime::today(), 'created_by' => $actor->id]);
                    }
                }
                $result = $this->pricing->calculate($to, $order->subtotal, $order->discount_amount ?? 0, $order->delivery_fee ?? 0, $order->tax_amount ?? 0);
                $this->must(abs((float) $result['customer_total'] - (float) $order->total_amount) < 0.005, 'تغيير القناة يغيّر قيمة الفاتورة.');
                $order->forceFill($this->pricing->orderSnapshot($to, $result))->save();
            }
            $order->forceFill(['sales_channel_reference' => $reference])->save();
            $order = $order->fresh();
            $invoice->forceFill($this->orders->invoiceSnapshot($order))->save();
            $this->syncOrder($order, $actor);

            ActivityLogger::log(userId: $actor->id, action: 'sales_channel.order_moved', module: 'sales_channels', recordType: 'orders',
                recordId: $order->id, oldValues: $before, newValues: ['channel' => $to->name, 'reference' => $reference],
                metadata: ['location_id' => $order->location_id, 'reason' => $reason]);
        });
    }

    /** A partner's own order number is entered once. */
    public function assertReferenceFree(int $channelId, ?string $reference, ?int $exceptOrderId = null): void
    {
        $entered = blank($reference) ? null : Order::query()->where('sales_channel_id', $channelId)
            ->where('sales_channel_reference', $reference)->where('status', '!=', 'cancelled')
            ->when($exceptOrderId, fn ($query) => $query->whereKeyNot($exceptOrderId))->value('order_number');
        if ($entered) {
            throw ValidationException::withMessages([
                'sales_channel_reference' => "رقم طلب القناة {$reference} مسجّل من قبل على الطلب {$entered}.",
            ]);
        }
    }

    /** A penalty, a compensation or an opening balance agreed with the channel. */
    public function adjust(SalesChannel $channel, array $data, User $actor): SalesChannelCommission
    {
        return DB::transaction(function () use ($channel, $data, $actor): SalesChannelCommission {
            SalesChannel::query()->lockForUpdate()->findOrFail($channel->id);
            $amount = $data['side'] === 'channel' ? (float) $data['amount'] : -(float) $data['amount'];
            $made = SalesChannelCommission::query()->where('request_key', $data['request_key'])->first();
            if ($made) {
                // A retry is safe only if it represents the same financial movement.
                abort_unless((int) $made->sales_channel_id === (int) $channel->id
                    && (int) $made->location_id === (int) $data['location_id']
                    && $made->kind === SalesChannelCommission::ADJUSTMENT
                    && bccomp((string) $made->amount, (string) $amount, 2) === 0
                    && $made->note === trim($data['note']), 409);

                return $made;
            }
            $row = SalesChannelCommission::query()->create([
                'sales_channel_id' => $channel->id, 'location_id' => $data['location_id'], 'kind' => SalesChannelCommission::ADJUSTMENT,
                'amount' => $amount, 'note' => trim($data['note']),
                'request_key' => $data['request_key'], 'entry_date' => BusinessTime::today(), 'created_by' => $actor->id,
            ]);
            $this->postRow($row, "تسوية حساب {$channel->name}: {$row->note}", $actor);

            return $row;
        });
    }

    /**
     * What makes up the account, by branch. The balance is above zero when the restaurant owes the channel.
     *
     * @param array<int> $locationIds
     * @return Collection<int, array{due: float, collected: float, adjusted: float, paid: float, received: float, balance: float}> location id => amounts
     */
    public function balances(SalesChannel $channel, array $locationIds): Collection
    {
        $rows = SalesChannelCommission::query()->where('sales_channel_id', $channel->id)->whereIn('location_id', $locationIds)
            ->groupBy('location_id', 'kind')->selectRaw('location_id, kind, SUM(amount) as total')->get()->groupBy('location_id');
        $vouchers = $this->payments($channel, $locationIds)->where('status', 'posted')
            ->groupBy('location_id', 'type')->selectRaw('location_id, type, SUM(amount) as total')->toBase()->get()->groupBy('location_id');

        return collect($locationIds)->mapWithKeys(function ($id) use ($rows, $vouchers): array {
            $kind = fn (string $kind): float => (float) $rows->get($id)?->where('kind', $kind)->sum('total');
            $type = fn (string $type): float => (float) $vouchers->get($id)?->where('type', $type)->sum('total');
            $sums = [
                'due' => $kind(SalesChannelCommission::COMMISSION), 'collected' => -$kind(SalesChannelCommission::COLLECTION),
                'adjusted' => $kind(SalesChannelCommission::ADJUSTMENT), 'paid' => $type('payment'), 'received' => $type('receipt'),
            ];
            $sums['balance'] = $sums['due'] - $sums['collected'] + $sums['adjusted'] - $sums['paid'] + $sums['received'];

            return [(int) $id => array_map(fn (float $sum): float => round($sum, 2) + 0.0, $sums)];
        });
    }

    /**
     * Every movement of a period with the balance after it.
     *
     * @param array<int> $locationIds
     * @return array{opening: float, closing: float, for_channel: float, for_us: float, rows: Collection<int, array<string, mixed>>}
     */
    public function statement(SalesChannel $channel, array $locationIds, ?string $from, ?string $to): array
    {
        $movements = SalesChannelCommission::query()->where('sales_channel_id', $channel->id)->whereIn('location_id', $locationIds)
            ->when($to, fn ($query) => $query->whereDate('entry_date', '<=', $to))->with(['order', 'location'])->get()
            ->map(fn (SalesChannelCommission $row): array => [
                'date' => $row->entry_date->format('Y-m-d'), 'at' => $row->created_at, 'id' => $row->id, 'amount' => (float) $row->amount,
                'label' => match ($row->kind) {
                    SalesChannelCommission::COLLECTION => $row->note ?: ($row->amount < 0 ? 'قبضته القناة من الزبون' : 'أعادته القناة للزبون'),
                    SalesChannelCommission::ADJUSTMENT => 'تسوية: '.$row->note,
                    default => $row->amount < 0 ? 'تعديل عمولة' : 'عمولة طلب',
                },
                'order' => $row->order, 'voucher' => null, 'branch' => $row->location?->name,
            ])
            ->concat($this->payments($channel, $locationIds)->where('status', 'posted')
                ->when($to, fn ($query) => $query->whereDate('voucher_date', '<=', $to))->with('location')->get()
                ->map(fn (AccountingVoucher $voucher): array => [
                    'date' => $voucher->voucher_date->format('Y-m-d'), 'at' => $voucher->created_at, 'id' => $voucher->id,
                    'amount' => $voucher->type === 'receipt' ? (float) $voucher->amount : -(float) $voucher->amount,
                    'label' => $voucher->type === 'receipt' ? 'دفعة من القناة للمطعم' : 'دفعة من المطعم للقناة',
                    'order' => null, 'voucher' => $voucher, 'branch' => $voucher->location?->name,
                ]))
            ->sortBy([['date', 'asc'], ['at', 'asc'], ['id', 'asc']])->values();

        [$before, $rows] = $from ? $movements->partition(fn (array $row): bool => $row['date'] < $from) : [collect(), $movements];
        $opening = $balance = round((float) $before->sum('amount'), 2) + 0.0;
        $rows = $rows->values()->map(function (array $row) use (&$balance): array {
            $balance = round($balance + $row['amount'], 2) + 0.0;

            return $row + ['balance' => $balance];
        });

        return ['opening' => $opening, 'closing' => $balance, 'rows' => $rows,
            'for_channel' => round((float) $rows->sum(fn (array $row): float => max(0, $row['amount'])), 2),
            'for_us' => round((float) $rows->sum(fn (array $row): float => max(0, -$row['amount'])), 2)];
    }

    /**
     * What the agreed settlement day already asks for: the balance at the end of the last closed period, less what was settled since.
     * Its sign is the balance's. A channel settled by hand has no such day.
     *
     * @param array<int> $locationIds
     * @return array{amount: float, until: string, on: string, late: bool}|null
     */
    public function dueNow(SalesChannel $channel, array $locationIds): ?array
    {
        $today = CarbonImmutable::parse(BusinessTime::today());
        $until = match ($channel->settlement_cycle) {
            SettlementCycle::Daily => $today->subDay(),
            // The week starts on Saturday.
            SettlementCycle::Weekly => $today->startOfWeek(CarbonInterface::SATURDAY)->subDay(),
            SettlementCycle::Biweekly => $today->startOfWeek(CarbonInterface::SATURDAY)->subDay()
                ->subWeeks((int) abs(CarbonImmutable::parse('2026-01-03')->diffInWeeks($today->startOfWeek(CarbonInterface::SATURDAY))) % 2),
            SettlementCycle::Monthly => $today->startOfMonth()->subDay(),
            default => null,
        };
        if (! $until) {
            return null;
        }
        $settled = fn (string $when): float => (float) $this->payments($channel, $locationIds)->where('status', 'posted')
            ->whereDate('voucher_date', $when, $until->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'receipt' THEN amount ELSE -amount END), 0) as total")->toBase()->value('total');
        $closed = round((float) SalesChannelCommission::query()->where('sales_channel_id', $channel->id)->whereIn('location_id', $locationIds)
            ->whereDate('entry_date', '<=', $until->toDateString())->sum('amount') + $settled('<='), 2);
        $left = round($closed + $settled('>'), 2);
        // Nothing was open then: what was settled since belongs to the running period.
        $amount = match (true) {
            abs($closed) < 0.005 => 0.0,
            $closed > 0 => max(0.0, $left),
            default => min(0.0, $left),
        };
        if (abs($amount) < 0.005) {
            return null;
        }
        $on = $until->addDay()->addDays((int) $channel->settlement_days);

        return ['amount' => $amount, 'until' => $until->toDateString(), 'on' => $on->toDateString(), 'late' => $today->gt($on)];
    }

    /** @param array<int> $locationIds */
    public function payments(SalesChannel $channel, array $locationIds)
    {
        return AccountingVoucher::query()->where('sales_channel_id', $channel->id)->whereIn('location_id', $locationIds);
    }

    /**
     * A posted voucher, paid to the channel or received from it: the money moves in the cash box or the bank
     * and shows in the day's cash count.
     */
    public function settle(SalesChannel $channel, array $data, ?UploadedFile $proof, User $actor): AccountingVoucher
    {
        return DB::transaction(function () use ($channel, $data, $proof, $actor): AccountingVoucher {
            // One payment at a time, so two of them cannot both see the same debt.
            SalesChannel::query()->lockForUpdate()->findOrFail($channel->id);
            $receives = $data['direction'] === 'receive';
            $reference = trim((string) ($data['external_reference'] ?? ''));
            $voucherReference = $reference !== '' ? $reference : 'CH-'.Str::upper(Str::substr($data['request_key'], 0, 13));
            $made = AccountingVoucher::query()->where('request_key', $data['request_key'])->first();
            if ($made) {
                $this->assertSettlementRetry($made, $channel, $data, $voucherReference);

                return $made;
            }

            $left = $this->balances($channel, [(int) $data['location_id']])->first()['balance'] * ($receives ? -1 : 1);
            if ((float) $data['amount'] > $left + 0.004) {
                throw ValidationException::withMessages(['amount' => $left > 0
                    ? ($receives ? 'المبلغ أكبر من الباقي لك عند القناة: ₪' : 'المبلغ أكبر من المستحق للقناة: ₪').number_format($left, 2).'.'
                    : ($receives ? 'لا يوجد لك مبلغ عند هذه القناة في هذا الفرع.' : 'لا يوجد مبلغ مستحق لهذه القناة في هذا الفرع.')]);
            }

            $method = PaymentMethod::query()->active()->findOrFail($data['payment_method_id']);
            if ($method->isSalesChannel()) {
                throw ValidationException::withMessages(['payment_method_id' => 'اختر طريقة قبض أو صرف حقيقية، وليس الدفع من القناة.']);
            }
            if ($method->requires_reference && $reference === '') {
                throw ValidationException::withMessages(['external_reference' => 'طريقة الدفع تحتاج رقم مرجع.']);
            }
            $voucher = $this->books->createVoucher([
                'request_key' => $data['request_key'], 'sales_channel_id' => $channel->id,
                'type' => $receives ? 'receipt' : 'payment', 'location_id' => (int) $data['location_id'],
                'payment_method_id' => $method->id,
                'treasury_account_id' => $this->account($method->type === 'cash' ? '1000' : '1010')->id,
                'counter_account_id' => $this->account(self::PAYABLE)->id,
                'voucher_date' => BusinessTime::today(), 'amount' => $data['amount'], 'party_name' => $channel->name,
                'external_reference' => $voucherReference,
                'description' => trim(($receives ? 'قبض من حساب ' : 'دفع لحساب ').$channel->name.'. '.($data['note'] ?? '')),
            ], $proof, $actor);
            // Ownership is written when the voucher is created, never reassigned.
            if ($voucher->status !== 'draft') {
                $this->assertSettlementRetry($voucher, $channel, $data, $voucherReference);

                return $voucher;
            }
            $this->assertSettlementRetry($voucher, $channel, $data, $voucherReference, 'draft');

            return $this->books->postVoucher($voucher, $actor);
        });
    }

    private function assertSettlementRetry(AccountingVoucher $voucher, SalesChannel $channel, array $data, string $reference, string $status = 'posted'): void
    {
        abort_unless((int) $voucher->sales_channel_id === (int) $channel->id
            && (int) $voucher->location_id === (int) $data['location_id']
            && (int) $voucher->payment_method_id === (int) $data['payment_method_id']
            && $voucher->type === ($data['direction'] === 'receive' ? 'receipt' : 'payment')
            && $voucher->status === $status
            && bccomp((string) $voucher->amount, (string) $data['amount'], 2) === 0
            && $voucher->external_reference === $reference, 409);
    }

    private function must(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['sales_channel_id' => $message]);
        }
    }

    private function account(string $code): AccountingAccount
    {
        return AccountingAccount::query()->where('code', $code)->where('is_active', true)->first()
            ?? throw ValidationException::withMessages(['accounting' => 'حسابات قنوات البيع غير متاحة في دفتر الأستاذ.']);
    }
}
