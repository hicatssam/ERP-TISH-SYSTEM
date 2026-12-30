<?php

namespace App\Services\Restaurant;

use App\Enums\KitchenTicketStatus;
use App\Http\Controllers\Finance\PaymentController;
use App\Http\Requests\Finance\RefundPaymentRequest;
use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Invoice;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\LocationPaymentAccount;
use App\Models\Order;
use App\Models\OrderInventoryConsumption;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\User;
use App\Services\Finance\CashDayGuard;
use App\Services\Finance\CostingService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Finance\GeneralLedgerIntegrationService;
use App\Services\Invoices\InvoiceService;
use App\Services\Orders\OrderService;
use App\Support\PosInvoiceAccess;
use App\Support\PosManagerDiscountGuard;
use App\Support\PosPermissions;
use App\Support\TishCashierMode;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Whoever has the permission corrects an invoice the customer already paid: items, discount and
 * the way it was paid. Every change is a new movement dated today; no earlier
 * sale, payment or closed shift is rewritten, and it all succeeds or nothing does.
 */
final class PaidInvoiceCorrectionService
{
    public const PERMISSION = 'restaurant_pos.invoice.correct';

    private const ACTION = 'restaurant.invoice.corrected';

    public function __construct(
        private readonly OrderService $orders,
        private readonly RestaurantOrderInventoryService $stock,
        private readonly CostingService $costs,
        private readonly GeneralLedgerIntegrationService $ledger,
        private readonly FinancialPostingService $posting,
        private readonly InvoiceService $invoices,
        private readonly CashDayGuard $cashDay,
    ) {}

    /** The manager gives this permission to a role on the roles page; the cashier role starts without it. */
    public static function allows(?User $actor): bool
    {
        return $actor && ($actor->isAdmin() || $actor->checkPermissionTo(self::PERMISSION, 'web'));
    }

    public static function offers(Order $order, ?User $actor): bool
    {
        return self::allows($actor)
            && ($actor->isAdmin() || (int) ($actor->primaryLocation()?->id ?? 0) === (int) $order->location_id)
            && $order->isRestaurantOrder()
            && in_array($order->statusValue(), ['confirmed', 'completed'], true)
            && $order->invoice?->isActive()
            && (float) $order->invoice->paid_amount > 0.004
            // A cashier corrects only the invoices that account may see.
            && (! TishCashierMode::applies($actor) || PosInvoiceAccess::allows($actor, $order));
    }

    /** What the correction window shows. */
    public function show(Order $order, User $actor): array
    {
        return DB::transaction(function () use ($order, $actor): array {
            [$order, $invoice, $items, $payments] = $this->open($order, $actor);
            $choices = $this->choices($order);
            $drawers = $this->drawers($order, $payments, $actor);

            return [
                'number' => $order->order_number,
                'invoice_number' => $invoice->invoice_number,
                'customer' => $order->guest_name ?: ($order->customer?->name ?: 'عميل نقدي'),
                'issued_at' => $invoice->issued_at?->copy()->timezone('Asia/Gaza')->format('Y-m-d H:i'),
                'revision' => $this->revision($order, $invoice, $items, $payments),
                'total' => $this->money($order->total_amount),
                'paid' => $this->money($invoice->paid_amount),
                'discount' => [
                    'type' => (string) ($order->getRawOriginal('discount_type') ?: 'none'),
                    'value' => (float) $order->getRawOriginal('discount_value'),
                ],
                'can_discount' => (bool) $order->sales_channel_id,
                'items' => $items->filter(fn (OrderItem $item): bool => (float) $item->quantity > 0)
                    ->map(fn (OrderItem $item): array => [
                        'id' => (int) $item->id,
                        'name' => $item->product_name,
                        'extras' => $item->modifiers->pluck('modifier_name_snapshot')->filter()->implode('، '),
                        'quantity' => (float) $item->quantity,
                        'price' => (float) $item->unit_price,
                    ])->values()->all(),
                'payments' => $payments->map(fn (array $row): array => [
                    'id' => (int) $row['payment']->id,
                    'amount' => $row['net'],
                    'via' => $this->via($row['payment']),
                    'name' => $this->paymentName($row['payment']),
                ])->values()->all(),
                'methods' => $choices->map(fn (array $choice): array => [
                    'via' => $choice['via'], 'name' => $choice['name'], 'cash' => $choice['cash'], 'pays_out' => $choice['pays_out'],
                ])->values()->all(),
                'drawers' => $drawers['list'],
                'drawer' => $drawers['default'],
                'log' => ActivityLog::query()->with('user')->where('action', self::ACTION)
                    ->where('record_type', 'orders')->where('record_id', $order->id)->latest('id')->limit(5)->get()
                    ->map(fn (ActivityLog $log): array => [
                        'at' => $log->created_at?->copy()->timezone('Asia/Gaza')->format('Y-m-d H:i'),
                        'by' => $log->user?->username,
                        'reason' => $log->metadata['reason'] ?? '',
                        'before' => (float) ($log->old_values['total'] ?? 0),
                        'after' => (float) ($log->new_values['total'] ?? 0),
                    ])->all(),
            ];
        });
    }

    /** The new total, worked out by the same code that saves it, then undone. */
    public function preview(Order $order, User $actor, array $data): array
    {
        DB::beginTransaction();
        try {
            [$order, $invoice, $items, $payments] = $this->open($order, $actor);
            $this->assertRevision($data, $order, $invoice, $items, $payments);
            $this->applyLines($order, $items, $data, $actor);

            return $this->totals($order, $invoice);
        } finally {
            DB::rollBack();
        }
    }

    public function correct(Request $request, Order $order, User $actor, array $data): array
    {
        return DB::transaction(function () use ($request, $order, $actor, $data): array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless(self::allows($actor), 403);

            // The same attempt after a lost answer changes nothing more.
            $fingerprint = hash('sha256', json_encode([$actor->id, $data], JSON_THROW_ON_ERROR));
            $done = ActivityLog::query()->where('action', self::ACTION)->where('record_type', 'orders')
                ->where('record_id', $locked->id)->where('metadata->request_key', $data['key'])->first();
            if ($done) {
                $this->must(($done->metadata['fingerprint'] ?? null) === $fingerprint,
                    'بيانات المحاولة تغيرت. أغلق النافذة وافتحها من جديد.');

                return $done->metadata['result'];
            }

            [$locked, $invoice, $items, $payments] = $this->open($locked, $actor);
            $this->assertRevision($data, $locked, $invoice, $items, $payments);
            $before = $this->snapshot($locked, $invoice, $items, $payments);
            $oldTotal = $this->money($invoice->total_amount);
            $reason = trim($data['reason']);
            $drawer = $this->drawerUser($locked, $payments, $actor, $data['drawer'] ?? null);

            // The money is put where it really went first, while the invoice still has its old total.
            $moved = $this->movePayments($locked, $payments, $data['payments'] ?? [], $reason, $actor, $drawer);

            $changes = $this->applyLines($locked, $items, $data, $actor);
            $totals = $this->totals($locked, $invoice->fresh());
            $this->must($moved || $changes['lines'] || $changes['added'] || $changes['discount'], 'لا يوجد تغيير للحفظ.');
            $this->must(abs($totals['total'] - (float) $data['expected_total']) < 0.005,
                'تغيّر إجمالي الفاتورة. راجع المبلغ ثم احفظ من جديد.');

            if ($changes['lines'] || $changes['added']) {
                $this->correctStockAndCost($locked, $changes, (bool) $data['restock'], $data['key'], $actor);
            }
            $this->costs->refreshAppendRevenue($locked->fresh(['items']));
            $this->correctInvoice($locked, $invoice, $changes, $oldTotal, $actor);
            $this->lowerWaitingKitchenLines($locked, $changes['lines'], $actor);

            $refunded = $collected = 0.0;
            if ($totals['give_back'] > 0) {
                $refunded = $this->giveBack($request, $locked, $totals['give_back'], (string) ($data['settle_via'] ?? ''), $reason, $actor, $drawer);
            } elseif ($totals['short'] > 0 && ($data['settle'] ?? null) === 'collect') {
                $choice = $this->choice($locked, (string) ($data['settle_via'] ?? ''));
                $this->collect($locked, $choice, $totals['short'], $actor, $drawer);
                $collected = $totals['short'];
            } elseif ($totals['short'] > 0) {
                $this->must(($data['settle'] ?? null) === 'leave', 'حدد: هل حصّلت الفرق أم يبقى على الزبون؟');
            }

            $invoice = $this->invoices->syncPaymentAmounts($invoice->fresh())->fresh();
            $locked->refresh();
            $paid = $this->money($totals['paid'] - $refunded + $collected);
            $remaining = $this->money($totals['total'] - $paid);
            $this->must(
                abs((float) $invoice->total_amount - (float) $locked->total_amount) < 0.005
                && abs((float) $invoice->total_amount - $totals['total']) < 0.005
                && abs((float) $invoice->paid_amount - $paid) < 0.005
                && abs((float) $invoice->remaining_amount - $remaining) < 0.005 && $remaining > -0.005,
                'فشل التحقق من الإجمالي والمدفوع. لم يُحفظ شيء.'
            );
            $locked->update(['payment_status' => $remaining < 0.005 ? 'paid' : ($paid > 0.004 ? 'partially_paid' : 'payment_pending')]);

            $result = [
                'ok' => true,
                'total' => $totals['total'],
                'paid' => $paid,
                'remaining' => $remaining,
                'refunded' => $refunded,
                'collected' => $collected,
                'print_url' => route('restaurant.pos.orders.invoice-print', ['order' => $locked, 'format' => 'thermal'], false),
            ];
            [, $invoice, $items, $payments] = $this->read($locked);
            // Mandatory: without its record the correction does not happen.
            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => self::ACTION,
                'module' => 'restaurant',
                'record_type' => 'orders',
                'record_id' => $locked->id,
                'old_values' => $before,
                'new_values' => $this->snapshot($locked, $invoice, $items, $payments),
                'metadata' => [
                    'location_id' => $locked->location_id,
                    'order_number' => $locked->order_number,
                    'invoice_number' => $invoice->invoice_number,
                    'reason' => $reason,
                    'request_key' => $data['key'],
                    'fingerprint' => $fingerprint,
                    'restocked' => (bool) $data['restock'],
                    'drawer_user_id' => $drawer->id,
                    'moved_payments' => $moved,
                    'result' => $result,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $result;
        });
    }

    /** @return array{0: Order, 1: Invoice, 2: Models<int, OrderItem>, 3: Collection<int, array{payment: Payment, net: float}>} */
    private function open(Order $order, User $actor): array
    {
        $order = Order::query()->lockForUpdate()->findOrFail($order->id);
        abort_unless(self::allows($actor), 403);
        abort_unless($actor->isAdmin() || (int) ($actor->primaryLocation()?->id ?? 0) === (int) $order->location_id, 403);
        $this->must(self::offers($order, $actor), 'التصحيح متاح لفاتورة مطعم مدفوعة وغير ملغاة.');

        [$order, $invoice, $items, $payments] = $this->read($order);
        $this->must($order->getRawOriginal('payment_arrangement') !== 'complimentary'
            && ! $items->contains(fn (OrderItem $item): bool => (bool) $item->is_complimentary),
            'على هذه الفاتورة ضيافة معتمدة، فلا تُصحّح من هنا.');
        $this->must($order->getRawOriginal('payment_arrangement') !== 'on_account'
            && ! $invoice->customerPaymentAllocations()->exists(),
            'هذه الفاتورة مرتبطة بحساب عميل. صحّحها من حساب العميل.');
        $this->must(! $order->payments()->where('status', 'pending_verification')->exists(),
            'توجد دفعة بانتظار التحقق. أكّدها أو ارفضها أولًا.');
        $this->must(abs((float) $payments->sum('net') - (float) $invoice->paid_amount) < 0.005
            && abs((float) $order->total_amount - (float) $invoice->total_amount) < 0.005,
            'أرقام الفاتورة والدفعات غير متطابقة، فتحتاج مراجعة المحاسب أولًا.');

        return [$order, $invoice, $items, $payments];
    }

    private function read(Order $order): array
    {
        return [
            $order,
            $order->invoice()->lockForUpdate()->firstOrFail(),
            $order->items()->with('modifiers')->orderBy('id')->lockForUpdate()->get(),
            $order->payments()->with(['paymentMethod', 'locationPaymentAccount', 'refunds'])
                ->whereIn('status', ['confirmed', 'corrected', 'refunded'])->orderBy('id')->lockForUpdate()->get()
                ->map(fn (Payment $payment): array => [
                    'payment' => $payment,
                    'net' => $this->money((float) $payment->amount - (float) $payment->refunds->sum('amount')),
                ])->filter(fn (array $row): bool => $row['net'] > 0.004)->values(),
        ];
    }

    private function snapshot(Order $order, Invoice $invoice, Models $items, Collection $payments): array
    {
        return [
            'total' => $this->money($invoice->total_amount),
            'paid' => $this->money($invoice->paid_amount),
            'remaining' => $this->money($invoice->remaining_amount),
            'discount_type' => $order->getRawOriginal('discount_type'),
            'discount_value' => (float) $order->getRawOriginal('discount_value'),
            'discount_amount' => $this->money($order->discount_amount),
            'items' => $items->map(fn (OrderItem $item): array => [
                'id' => (int) $item->id, 'name' => $item->product_name,
                'quantity' => (float) $item->quantity, 'line_total' => $this->money($item->line_total),
            ])->all(),
            'payments' => $payments->map(fn (array $row): array => [
                'id' => (int) $row['payment']->id, 'method' => $this->paymentName($row['payment']), 'amount' => $row['net'],
            ])->all(),
        ];
    }

    private function revision(Order $order, Invoice $invoice, Models $items, Collection $payments): string
    {
        return hash('sha256', json_encode([$order->statusValue(), $this->snapshot($order, $invoice, $items, $payments)], JSON_THROW_ON_ERROR));
    }

    private function assertRevision(array $data, Order $order, Invoice $invoice, Models $items, Collection $payments): void
    {
        $this->must(hash_equals($this->revision($order, $invoice, $items, $payments), (string) $data['revision']),
            'تغيرت الفاتورة منذ فتحها. أغلق النافذة وافتحها من جديد.');
    }

    /** @return array{total: float, paid: float, give_back: float, short: float} */
    private function totals(Order $order, Invoice $invoice): array
    {
        $total = $this->money($order->total_amount);
        $paid = $this->money($invoice->paid_amount);
        $this->must($total > 0, 'يجب أن يبقى على الفاتورة مبلغ. لإرجاعها كاملة استخدم الاسترداد.');

        return [
            'total' => $total,
            'paid' => $paid,
            'give_back' => $this->money(max(0, $paid - $total)),
            'short' => $this->money(max(0, $total - $paid)),
        ];
    }

    /**
     * Quantities, new lines and the discount, then the order total.
     *
     * @return array{lines: array<int, array{item: OrderItem, from: float, to: float}>, added: array<int, OrderItem>, discount: bool}
     */
    private function applyLines(Order $order, Models $items, array $data, User $actor): array
    {
        $lines = [];
        foreach ($data['items'] ?? [] as $row) {
            $item = $items->firstWhere('id', (int) $row['id']);
            $this->must($item !== null && (float) $item->quantity > 0, 'أحد الأصناف لم يعد على الفاتورة.');
            $from = (float) $item->quantity;
            $to = round((float) $row['quantity'], 3);
            if (abs($from - $to) < 0.0005) {
                continue;
            }
            $this->must(abs((float) $item->discount_amount) < 0.005
                && abs((float) $item->line_total - $from * (float) $item->unit_price) < 0.01,
                "على الصنف «{$item->product_name}» سعر خاص، فلا تتغير كميته من هنا.");
            $item->update(['quantity' => $to, 'line_total' => bcmul((string) $to, (string) $item->unit_price, 3)]);
            foreach ($item->modifiers as $modifier) {
                $modifier->update(['total_delta_snapshot' => bcmul(bcmul((string) $modifier->price_delta_snapshot,
                    (string) max(1, (int) $modifier->quantity), 3), (string) $to, 3)]);
            }
            $lines[$item->id] = compact('item', 'from', 'to');
        }

        // The item was served already, so the hours of its menu do not matter now.
        $added = array_map(fn (array $row): OrderItem => $this->orders->createPosLine($order, $row, false), array_values($data['add'] ?? []));
        $this->must($order->items()->where('quantity', '>', 0)->exists(), 'يجب أن يبقى صنف واحد على الأقل.');

        $oldType = (string) ($order->getRawOriginal('discount_type') ?: 'none');
        $oldValue = (float) $order->getRawOriginal('discount_value');
        $type = $data['discount']['type'] ?? $oldType;
        $value = $type === 'none' ? 0.0 : (float) ($data['discount']['value'] ?? $oldValue);
        $type = $value > 0 ? $type : 'none';
        $discount = abs($value - $oldValue) > 0.0004 || ($value > 0 && $type !== $oldType);
        if ($discount && $value > 0) {
            PosPermissions::require($actor, 'discount.'.$type);
            PosManagerDiscountGuard::assertAllowed(['discount_type' => $type, 'discount_value' => $value], $actor);
        }
        if ($lines || $added || $discount) {
            $this->orders->repricePosOrder($order, $type, $value);
        }

        return ['lines' => $lines, 'added' => $added, 'discount' => $discount];
    }

    private function correctStockAndCost(Order $order, array $changes, bool $restock, string $key, User $actor): void
    {
        $sync = $restore = [];
        $costDelta = 0.0;
        foreach ($changes['lines'] as $id => $line) {
            $lowered = $line['to'] < $line['from'];
            if ($lowered && ! $restock) {
                continue; // It was made: its materials and their cost stay used.
            }
            $used = OrderInventoryConsumption::query()->where('order_id', $order->id)->where('order_item_id', $id)
                ->whereNull('restored_at')->whereNull('wasted_at')->value('order_quantity');
            $this->must($used !== null, "لا يوجد سجل مخزون للصنف «{$line['item']->product_name}». اختر «حُضّرت فعلًا» أو راجع المخزون.");
            // Materials kept by an earlier correction stay used.
            $target = round((float) $used + $line['to'] - $line['from'], 3);
            if ($target > 0) {
                $sync[$id] = $target;
            } else {
                $restore[] = $id;
            }

            $item = $line['item'];
            if ($item->cost_snapshotted_at && $item->unit_cost_snapshot !== null) {
                $old = $this->money($item->cost_total_snapshot);
                $new = $this->money(max(0, $old + (float) $item->unit_cost_snapshot * ($line['to'] - $line['from'])));
                $item->update(['cost_total_snapshot' => $new]);
                $costDelta += $new - $old;
            }
        }
        $this->stock->syncConfirmedQuantities($order, $sync, $actor);
        if ($restore) {
            $this->stock->restoreForCancellation($order, $actor, $restore);
        }
        $this->ledger->correctOrderCost($order, round($costDelta, 2), $actor);

        if ($changes['added']) {
            $ids = array_map(fn (OrderItem $item): int => (int) $item->id, $changes['added']);
            $this->stock->consumeForConfirmation($order, $actor, $ids, paidCorrection: true);
            $this->costs->snapshotAtConfirmation($order->fresh(['items.product']), $actor, $ids);
            $this->ledger->appendPosCost($order, $actor, $ids, $key);
        }
    }

    private function correctInvoice(Order $order, Invoice $invoice, array $changes, float $oldTotal, User $actor): void
    {
        $invoice->refresh();
        $invoice->update([
            'subtotal' => $order->subtotal,
            'discount_amount' => $order->discount_amount ?? 0,
            'tax_amount' => $order->tax_amount ?? 0,
            'total_amount' => $order->total_amount,
        ]);
        foreach ($changes['lines'] as $id => $line) {
            $row = $invoice->items()->where('order_item_id', $id)->get();
            $this->must($row->count() === 1, 'تعذرت مطابقة الصنف مع سطر الفاتورة.');
            $row->first()->update(['quantity' => $line['to'], 'line_total' => $line['item']->line_total]);
        }
        foreach ($changes['added'] as $item) {
            $this->orders->addInvoiceLine($invoice, $item);
        }
        $this->posting->saleAdjustment($invoice->fresh(), $oldTotal, $actor);
    }

    /** What the kitchen has not started is lowered there too. What it started stays as it made it. */
    private function lowerWaitingKitchenLines(Order $order, array $lines, User $actor): void
    {
        foreach ($lines as $id => $line) {
            $extra = $line['from'] - $line['to'];
            if ($extra <= 0) {
                continue;
            }
            $waiting = KitchenTicketItem::query()->where('order_item_id', $id)
                ->where('status', KitchenTicketStatus::QUEUED->value)->orderBy('id')->lockForUpdate()->get();
            foreach ($waiting as $row) {
                $take = min($extra, (float) $row->quantity);
                $left = round((float) $row->quantity - $take, 3);
                $row->update($left > 0 ? ['quantity' => $left]
                    : ['status' => KitchenTicketStatus::CANCELLED->value, 'cancelled_at' => now()]);
                $extra = round($extra - $take, 3);
                $ticket = KitchenTicket::query()->lockForUpdate()->findOrFail($row->kitchen_ticket_id);
                $ticket->touch();
                if (! $ticket->items()->whereNotIn('status', [KitchenTicketStatus::CANCELLED->value, KitchenTicketStatus::SERVED->value])->exists()) {
                    $ticket->update(['status' => KitchenTicketStatus::CANCELLED->value, 'cancelled_at' => now(), 'cancelled_by' => $actor->id]);
                }
                if ($extra <= 0) {
                    break;
                }
            }
        }
    }

    /**
     * The payment was recorded under the wrong method. The old record is
     * reversed and the right one is written, both today.
     *
     * @return array<int, array{payment_id: int, new_payment_id: int, from: string, to: string, amount: float}>
     */
    private function movePayments(Order $order, Collection $payments, array $rows, string $reason, User $actor, User $drawer): array
    {
        $moved = [];
        foreach ($rows as $row) {
            $current = $payments->first(fn (array $payment): bool => (int) $payment['payment']->id === (int) $row['id']);
            $this->must($current !== null, 'إحدى الدفعات لم تعد متاحة للتصحيح.');
            $payment = $current['payment'];
            if ($this->via($payment) === $row['via']) {
                continue;
            }
            abort_unless($actor->can('refund', $payment), 403, 'تغيير طريقة الدفع يحتاج صلاحية استرداد المبالغ.');
            $choice = $this->choice($order, $row['via']);
            $this->cashDay->forMethod((int) $order->location_id, $payment->paymentMethod);

            $reversal = Refund::query()->create([
                'payment_id' => $payment->id,
                'order_type' => $payment->order_type,
                'order_id' => $payment->order_id,
                'payment_method_id' => $payment->payment_method_id,
                'source_payment_account_id' => $payment->location_payment_account_id,
                'amount' => $current['net'],
                'reason' => mb_substr(Refund::METHOD_CORRECTION.' '.$reason, 0, 500),
                'processed_by' => $drawer->id,
                'processed_at' => now(),
            ]);
            $this->posting->refund($reversal, $payment, $actor);
            $payment->update(['status' => 'refunded']);
            $new = $this->collect($order, $choice, $current['net'], $actor, $drawer, $payment);

            $moved[] = [
                'payment_id' => (int) $payment->id, 'new_payment_id' => (int) $new->id,
                'from' => $this->paymentName($payment), 'to' => $choice['name'], 'amount' => $current['net'],
            ];
        }

        return $moved;
    }

    private function collect(Order $order, array $choice, float $amount, User $actor, User $drawer, ?Payment $source = null): Payment
    {
        abort_unless($actor->isAdmin() || $actor->can('payments.record'), 403, 'لا تمتلك صلاحية تسجيل الدفعات.');
        $this->cashDay->forMethod((int) $order->location_id, $choice['method']);
        $payment = Payment::query()->create([
            'order_type' => 'order',
            'order_id' => $order->id,
            'location_id' => $order->location_id,
            'payment_method_id' => $choice['method']->id,
            'location_payment_account_id' => $choice['account_id'],
            'amount' => $amount,
            'sender_name' => $source?->sender_name,
            'status' => 'confirmed',
            'paid_at' => now(),
            'received_by' => $drawer->id,
            'verified_by' => $actor->id,
            'verified_at' => now(),
        ]);
        $this->posting->collection($payment, $actor);

        return $payment;
    }

    /** Through the ordinary refund, with its cash-day, account and ledger rules. */
    private function giveBack(Request $request, Order $order, float $amount, string $via, string $reason, User $actor, User $drawer): float
    {
        abort_unless($actor->isAdmin() || $actor->can('payments.refund'), 403, 'إرجاع مبلغ للزبون يحتاج صلاحية استرداد المبالغ.');
        $choice = $this->choice($order, $via);
        $this->must($choice['pays_out'], 'هذا الحساب غير مسموح له بالصرف. اختر طريقة أخرى لإرجاع المبلغ.');
        $left = $amount;
        // From the payment made the same way first.
        $payments = $this->read($order)[3]
            ->sortByDesc(fn (array $row): bool => (int) $row['payment']->payment_method_id === (int) $choice['method']->id);
        foreach ($payments as $row) {
            $part = $this->money(min($left, $row['net']));
            if ($part <= 0) {
                break;
            }
            $token = (string) \Illuminate\Support\Str::uuid();
            $input = [
                'amount' => $part,
                'payment_method_id' => $choice['method']->id,
                'source_payment_account_id' => $choice['account_id'],
                'request_token' => $token,
                'reason' => $reason,
            ];
            $refund = RefundPaymentRequest::create('/payments/'.$row['payment']->id.'/refund', 'POST', $input);
            $refund->setContainer(app());
            $refund->setRedirector(app('redirect'));
            $refund->setUserResolver(fn (): User => $actor);
            if ($request->hasSession()) {
                $refund->setLaravelSession($request->session());
            }
            $validator = Validator::make($input, $refund->rules());
            $validator->validate();
            $refund->setValidator($validator);
            app(PaymentController::class)->refund($refund, $row['payment']);
            // The cash leaves the drawer of the open shift, whoever approved it.
            Refund::query()->where('request_token', $token)->update(['processed_by' => $drawer->id]);
            $left = $this->money($left - $part);
        }
        $this->must($left < 0.005, 'المبلغ المطلوب إرجاعه أكبر من الدفعات المتاحة.');

        return $amount;
    }

    /** @return Collection<string, array{via: string, name: string, cash: bool, pays_out: bool, method: PaymentMethod, account_id: ?int}> */
    private function choices(Order $order): Collection
    {
        $locationId = (int) $order->location_id;
        // The channel of the order is a way to pay when it may take the money itself.
        $methods = PaymentMethod::query()->activeOrChannel((bool) $order->collected_by_channel || (bool) $order->salesChannel?->mayCollect())
            ->where(fn ($query) => $query->whereDoesntHave('locationPaymentMethods')
                ->orWhereHas('locationPaymentMethods', fn ($assignment) => $assignment
                    ->where('location_id', $locationId)->where('is_active', true)))
            ->orderBy('sort_order')->orderBy('id')->get();
        $accounts = LocationPaymentAccount::query()->where('location_id', $locationId)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')->get()->groupBy('payment_method_id');

        return $methods->flatMap(function (PaymentMethod $method) use ($accounts): array {
            $name = $method->name_ar ?: $method->name;
            $electronic = in_array($method->type, ['bank_transfer', 'electronic_wallet'], true);
            $row = fn (?LocationPaymentAccount $account): array => [
                'via' => $method->id.':'.($account?->id ?? 0),
                'name' => $account ? $name.' — '.$account->name : $name,
                'cash' => $method->type === 'cash',
                'pays_out' => ! $electronic || (bool) $account?->can_disburse,
                'method' => $method,
                'account_id' => $account?->id,
            ];
            $own = $electronic ? $accounts->get($method->id, collect()) : collect();

            return $own->isEmpty() ? [$row(null)] : $own->map($row)->all();
        })->keyBy('via');
    }

    private function choice(Order $order, string $via): array
    {
        $choice = $this->choices($order)->get($via);
        $this->must($choice !== null, 'اختر طريقة دفع مفعّلة في هذا الفرع.');

        return $choice;
    }

    /**
     * Whose drawer the cash enters or leaves: an open shift of this branch,
     * or nobody's (the manager's own name) when no shift is open.
     *
     * @return array{list: array<int, array{id: int, name: string}>, default: int}
     */
    private function drawers(Order $order, Collection $payments, User $actor): array
    {
        $open = CashSession::query()->where('location_id', $order->location_id)->where('status', 'open')
            ->with('employee')->orderBy('opened_at')->get();
        $users = User::query()->whereIn('employee_id', $open->pluck('employee_id'))->get()->keyBy('employee_id');
        $list = $open->filter(fn (CashSession $session): bool => $users->has($session->employee_id))
            ->map(fn (CashSession $session): array => [
                'id' => (int) $users[$session->employee_id]->id,
                'name' => 'درج '.($session->employee?->full_name ?: $users[$session->employee_id]->username),
            ])->unique('id')
            // A cashier never puts a correction on a colleague's drawer.
            ->filter(fn (array $row): bool => ! TishCashierMode::applies($actor) || $row['id'] === (int) $actor->id)
            ->values();
        if (! $list->contains('id', (int) $actor->id)) {
            $list->push(['id' => (int) $actor->id, 'name' => 'خارج أي وردية (باسمي)']);
        }
        $receivers = $payments->map(fn (array $row): int => (int) $row['payment']->received_by);
        $default = $list->first(fn (array $row): bool => $receivers->contains($row['id'])) ?? $list->first();

        return ['list' => $list->all(), 'default' => $default['id']];
    }

    private function drawerUser(Order $order, Collection $payments, User $actor, ?int $id): User
    {
        $drawers = $this->drawers($order, $payments, $actor);
        $id ??= $drawers['default'];
        $this->must(in_array($id, array_column($drawers['list'], 'id'), true), 'الوردية المختارة أُغلقت. افتح النافذة من جديد.');

        return User::query()->findOrFail($id);
    }

    private function via(Payment $payment): string
    {
        return $payment->payment_method_id.':'.((int) $payment->location_payment_account_id);
    }

    private function paymentName(Payment $payment): string
    {
        $name = $payment->paymentMethod?->name_ar ?: ($payment->paymentMethod?->name ?: 'دفعة');

        return $payment->locationPaymentAccount ? $name.' — '.$payment->locationPaymentAccount->name : $name;
    }

    private function money(mixed $value): float
    {
        return round((float) $value, 2);
    }

    private function must(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['correction' => $message]);
        }
    }
}
