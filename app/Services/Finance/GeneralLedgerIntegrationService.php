<?php

namespace App\Services\Finance;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\BranchCashMovement;
use App\Models\Currency;
use App\Models\CustomerPayment;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeAdvanceRepayment;
use App\Models\FinancialPeriod;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PayrollPayment;
use App\Models\PayrollItem;
use App\Services\Procurement\CurrencyConversionService;
use Illuminate\Support\Facades\DB;
use App\Models\PurchaseReturn;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bridges source-of-truth operating records into the double-entry books.
 *
 * No backfill is performed implicitly: historical unposted sources must be
 * reconciled explicitly. New postings use the source's unique identifier.
 */
class GeneralLedgerIntegrationService
{
    public function __construct(private readonly AccountingBookService $books) {}

    public function customerReceipt(CustomerPayment $payment, User $actor): void
    {
        $this->post('customer_payments', $payment->id, (int) $payment->location_id,
            \App\Support\BusinessTime::localDate($payment->paid_at), (float) $payment->amount, $this->treasuryCode(PaymentMethod::withTrashed()->findOrFail($payment->payment_method_id)),
            '1100', "تحصيل من حساب العميل #{$payment->id}", $actor);
    }

    public function supplierInvoice(SupplierInvoice $invoice, User $actor): void
    {
        $this->postSupplierInvoice($invoice, $actor, false);
    }

    public function supplierInvoiceCancellation(SupplierInvoice $invoice, User $actor): void
    {
        if ($this->hasJournal('supplier_invoices', $invoice->id)) {
            $this->postSupplierInvoice($invoice, $actor, true);
        }
    }

    /**
     * Allocate the invoice's base-currency grand total proportionally.
     * Stock-linked products increase inventory; free-text/service items
     * are expensed rather than incorrectly inflating inventory value.
     */
    private function postSupplierInvoice(SupplierInvoice $invoice, User $actor, bool $reversal): void
    {
        if (! $this->ready()) {
            return;
        }
        $total = round((float) $invoice->base_grand_total, 2);
        if ($total <= 0) {
            return;
        }
        $invoice->loadMissing('items');
        $linesTotal = (float) $invoice->items->sum('line_total');
        $stockTotal = (float) $invoice->items
            ->filter(fn ($item) => $item->product_id !== null)->sum('line_total');
        $stock = $linesTotal > 0 ? round($total * $stockTotal / $linesTotal, 2) : 0;
        $services = round($total - $stock, 2);

        $accounts = AccountingAccount::query()
            ->whereIn('code', ['1200', '6000', '2000'])
            ->where('is_active', true)->get()->keyBy('code');
        if (! isset($accounts['1200'], $accounts['6000'], $accounts['2000'])) {
            throw ValidationException::withMessages(['accounting' => 'حسابات المخزون والمصروفات وذمم الموردين غير مكتملة.']);
        }

        $lines = [];
        foreach ([['code' => '1200', 'amount' => $stock], ['code' => '6000', 'amount' => $services]] as $row) {
            if ($row['amount'] > 0) {
                $lines[] = [
                    'account_id' => $accounts[$row['code']]->id,
                    'debit' => $reversal ? 0 : $row['amount'],
                    'credit' => $reversal ? $row['amount'] : 0,
                ];
            }
        }
        $lines[] = [
            'account_id' => $accounts['2000']->id,
            'debit' => $reversal ? $total : 0,
            'credit' => $reversal ? 0 : $total,
        ];

        $this->books->postSourceEntry(
            $reversal ? 'supplier_invoice_cancellations' : 'supplier_invoices',
            $invoice->id, (int) $invoice->location_id,
            $reversal ? \App\Support\BusinessTime::today() : $invoice->invoice_date->toDateString(),
            ($reversal ? 'عكس ' : '')."فاتورة مورد {$invoice->invoice_number}",
            $lines, $actor
        );
    }

    public function purchaseReturn(PurchaseReturn $return, User $actor): void
    {
        // Linked return reduces accounts payable; an unallocated supplier
        // credit remains a recoverable receivable until applied or refunded.
        $debit = $return->supplier_invoice_id ? '2000' : '1160';
        $this->post('purchase_returns', $return->id, (int) $return->location_id,
            \App\Support\BusinessTime::localDate($return->posted_at ?? now()), (float) $return->base_grand_total,
            $debit, '1200', "مرتجع للمورد {$return->return_number}", $actor);
    }

    /**
     * Realized FX is the difference between the settled invoice liability
     * at its original invoice rate and the base-currency cash/bank outflow.
     *
     * A stronger transaction currency costs more base currency when its
     * rate rises: debit FX loss. On a fall, credit FX gain.
     */
    public function supplierPayment(SupplierPayment $payment, User $actor): void
    {
        if (! $this->ready()) {
            return;
        }

        $method = PaymentMethod::withTrashed()->findOrFail($payment->payment_method_id);
        $treasuryCode = $this->treasuryCode($method);
        $basePaid = round((float) $payment->base_amount, 2);
        $invoice = $payment->supplierInvoice;
        $bookedLiability = $invoice
            ? round((float) $payment->applied_amount * (float) $invoice->exchange_rate, 2)
            : $basePaid;
        $variance = round($basePaid - $bookedLiability, 2);
        if ($basePaid <= 0 || $bookedLiability <= 0) {
            throw ValidationException::withMessages(['amount' => 'قيمة التسوية المحاسبية للمورد غير صالحة.']);
        }

        $required = ['2000', $treasuryCode];
        if ($variance > 0.004) {
            $required[] = '6200';
        } elseif ($variance < -0.004) {
            $required[] = '4200';
        }
        $accounts = AccountingAccount::query()->whereIn('code', $required)
            ->where('is_active', true)->get()->keyBy('code');

        foreach ($required as $code) {
            if (! isset($accounts[$code])) {
                throw ValidationException::withMessages([
                    'accounting' => "الحساب المحاسبي {$code} غير متاح لترحيل فروقات العملة.",
                ]);
            }
        }

        $lines = [
            ['account_id' => $accounts['2000']->id, 'debit' => $bookedLiability, 'credit' => 0],
            ['account_id' => $accounts[$treasuryCode]->id, 'debit' => 0, 'credit' => $basePaid],
        ];
        if ($variance > 0.004) {
            $lines[] = ['account_id' => $accounts['6200']->id, 'debit' => $variance, 'credit' => 0];
        } elseif ($variance < -0.004) {
            $lines[] = ['account_id' => $accounts['4200']->id, 'debit' => 0, 'credit' => abs($variance)];
        }

        $this->books->postSourceEntry(
            'supplier_payments', $payment->id, (int) $payment->location_id,
            $payment->payment_date->toDateString(),
            "سداد فاتورة مورد {$payment->supplier_invoice_id} مع فروقات الصرف المحققة",
            $lines, $actor
        );
    }

    /**
     * Optional payroll accrual, one immutable journal per approved payroll item.
     * Feature stays OFF until current liabilities and opening balances have
     * been reconciled by the accountant.
     */
    public function payrollAccrual(PayrollItem $item, User $actor): void
    {
        if (! $this->ready() || (float) $item->net_salary <= 0) {
            return;
        }
        $item->loadMissing('period');
        $period = $item->period;
        $locationId = $period->location_id ?: DB::table('employee_locations')
            ->where('employee_id', $item->employee_id)
            ->where('is_primary', true)->value('location_id');
        if (! $locationId) {
            throw ValidationException::withMessages(['payroll' => 'لا يمكن ترحيل الاستحقاق دون تحديد فرع الموظف.']);
        }

        $currencyId = $period->currency_id ?: Currency::query()->where('is_base', true)->value('id');
        $rate = app(CurrencyConversionService::class)->resolveRate(
            (int) $currencyId, null, $period->end_date
        );
        $baseAmount = round((float) $item->net_salary * (float) $rate, 2);
        $this->post('payroll_item_accruals', $item->id, (int) $locationId,
            $period->end_date->toDateString(), $baseAmount, '6100', '2100',
            "استحقاق راتب الموظف #{$item->employee_id} للفترة {$period->code}", $actor);
    }

    /** Settle the accrued liability first; legacy/unaccrued salary is expensed at payment. */
    public function payrollPayment(PayrollPayment $payment, User $actor): void
    {
        if (! $this->ready()) {
            return;
        }
        $basePaid = round((float) $payment->base_amount, 2);
        if ($basePaid <= 0) {
            return;
        }
        $method = PaymentMethod::withTrashed()->findOrFail($payment->payment_method_id);
        $treasuryCode = $this->treasuryCode($method);
        $accrual = AccountingJournal::query()
            ->where('source_type', 'payroll_item_accruals')
            ->where('source_id', $payment->payroll_item_id)->first();

        $accruedLiability = 0.0;
        $legacyExpense = $basePaid;
        if ($accrual) {
            $item = $payment->item;
            $net = (float) $item->net_salary;
            if ($net <= 0) {
                throw ValidationException::withMessages(['payroll' => 'مبلغ الاستحقاق المعتمد غير صالح.']);
            }
            $paidBefore = (float) PayrollPayment::query()
                ->where('payroll_item_id', $item->id)
                ->where('id', '!=', $payment->id)
                ->where('status', 'posted')->sum('amount');
            $nominal = min((float) $payment->amount, max(0, $net - $paidBefore));
            $accruedLiability = round((float) $accrual->total_credit * $nominal / $net, 2);
            $legacyExpense = round($basePaid * (1 - $nominal / (float) $payment->amount), 2);
        }

        $variance = round($basePaid - $accruedLiability - $legacyExpense, 2);
        $codes = array_values(array_unique(array_filter([
            $treasuryCode,
            $accruedLiability > 0 ? '2100' : null,
            $legacyExpense > 0 ? '6100' : null,
            $variance > 0.004 ? '6200' : ($variance < -0.004 ? '4200' : null),
        ])));
        $accounts = AccountingAccount::query()->whereIn('code', $codes)->where('is_active', true)
            ->get()->keyBy('code');
        foreach ($codes as $code) {
            if (! isset($accounts[$code])) {
                throw ValidationException::withMessages(['accounting' => "الحساب {$code} غير متاح."]);
            }
        }

        $lines = [];
        if ($accruedLiability > 0) {
            $lines[] = ['account_id' => $accounts['2100']->id, 'debit' => $accruedLiability, 'credit' => 0];
        }
        if ($legacyExpense > 0) {
            $lines[] = ['account_id' => $accounts['6100']->id, 'debit' => $legacyExpense, 'credit' => 0];
        }
        if ($variance > 0.004) {
            $lines[] = ['account_id' => $accounts['6200']->id, 'debit' => $variance, 'credit' => 0];
        } elseif ($variance < -0.004) {
            $lines[] = ['account_id' => $accounts['4200']->id, 'debit' => 0, 'credit' => abs($variance)];
        }
        $lines[] = ['account_id' => $accounts[$treasuryCode]->id, 'debit' => 0, 'credit' => $basePaid];
        $this->books->postSourceEntry('payroll_payments', $payment->id,
            (int) $payment->location_id, \App\Support\BusinessTime::localDate($payment->paid_at),
            "صرف راتب #{$payment->id}", $lines, $actor);
    }

    /**
     * A void does not restore the physical cash. Create a recoverable claim
     * while reinstating only the non-treasury legs of the original payment.
     */
    public function reversePayrollPayment(PayrollPayment $payment, User $actor): void
    {
        $original = AccountingJournal::query()->where('source_type', 'payroll_payments')
            ->where('source_id', $payment->id)->first();
        if (! $original) {
            return;
        }

        $recoverable = AccountingAccount::query()->where('code', '1160')
            ->where('is_active', true)->firstOrFail();
        $lines = [];
        $treasury = 0.0;
        foreach ($original->lines()->with('account')->get() as $line) {
            if (in_array($line->account->code, ['1000', '1010'], true)) {
                $treasury += (float) $line->credit - (float) $line->debit;
                continue;
            }
            $lines[] = [
                'account_id' => $line->accounting_account_id,
                'debit' => $line->credit,
                'credit' => $line->debit,
            ];
        }
        if ($treasury <= 0) {
            throw ValidationException::withMessages(['payroll' => 'قيد الصرف الأصلي لا يحتوي على مبلغ خزينة صحيح.']);
        }
        $lines[] = [
            'account_id' => $recoverable->id, 'debit' => round($treasury, 2), 'credit' => 0,
        ];

        $this->books->postSourceEntry('payroll_payment_reversals', $payment->id,
            (int) $payment->location_id, \App\Support\BusinessTime::today(),
            "إلغاء راتب #{$payment->id} وفتح ذمة استرداد", $lines, $actor);
    }

    /**
     * An advance is salary paid early, so it settles what the employee is owed exactly as the salary payment does.
     * Without a payment method the money did not come out of the restaurant and nothing is posted.
     */
    public function employeeAdvance(EmployeeAdvance $advance, User $actor): void
    {
        if (! $advance->payment_method_id || ! $this->ready()) {
            return;
        }
        $method = PaymentMethod::withTrashed()->findOrFail($advance->payment_method_id);
        $locationId = $advance->employee?->primaryLocation()?->id
            ?? throw ValidationException::withMessages(['payment_method_id' => 'حدد فرع الموظف في ملفه أولًا حتى تُخصم السلفة من صندوق الفرع.']);
        $day = $advance->issued_at->toDateString();
        app(CashDayGuard::class)->forMethod((int) $locationId, $method, $day);
        $this->post('employee_advances', $advance->id, (int) $locationId, $day,
            $this->advanceInBase($advance, (float) $advance->amount), '2100', $this->treasuryCode($method),
            "سلفة الموظف #{$advance->employee_id}", $actor);
    }

    /** Money brought back for an advance the books know about. Advances older than that are left as they were. */
    public function employeeAdvanceRepayment(EmployeeAdvanceRepayment $repayment, EmployeeAdvance $advance, User $actor): void
    {
        $issued = AccountingJournal::query()->where('source_type', 'employee_advances')->where('source_id', $advance->id)->first();
        if (! $issued) {
            return;
        }
        $method = PaymentMethod::withTrashed()->findOrFail($repayment->payment_method_id);
        app(CashDayGuard::class)->forMethod((int) $issued->location_id, $method, $repayment->paid_at);
        $this->post('employee_advance_repayments', $repayment->id, (int) $issued->location_id, $repayment->paid_at,
            $this->advanceInBase($advance, (float) $repayment->amount), $this->treasuryCode($method), '2100',
            "سداد سلفة الموظف #{$advance->employee_id}", $actor);
    }

    /** At the rate of the day the advance was given, so that a full repayment closes it. */
    private function advanceInBase(EmployeeAdvance $advance, float $amount): float
    {
        $currencyId = DB::table('employee_ledger_entries')->where('source_type', 'employee_advance')
            ->where('source_id', $advance->id)->value('currency_id');

        return $currencyId
            ? round($amount * (float) app(CurrencyConversionService::class)->resolveRate((int) $currencyId, null, $advance->issued_at), 2)
            : $amount;
    }

    public function cashMovement(BranchCashMovement $movement, User $actor): void
    {
        [$debit, $credit] = match ($movement->type) {
            'other_income' => ['1000', '4100'],
            'transfer_in' => ['1000', '2300'],
            'transfer_out' => ['2300', '1000'],
            default => throw ValidationException::withMessages(['type' => 'حركة نقدية غير مدعومة']),
        };
        $this->post('branch_cash_movements', $movement->id, (int) $movement->location_id,
            \App\Support\BusinessTime::localDate($movement->occurred_at), (float) $movement->amount, $debit, $credit,
            "حركة صندوق #{$movement->id}", $actor);
    }

    public function reverseCashMovement(BranchCashMovement $movement, User $actor): void
    {
        if (! $this->hasJournal('branch_cash_movements', $movement->id)) {
            return;
        }
        [$debit, $credit] = match ($movement->type) {
            'other_income' => ['4100', '1000'],
            'transfer_in' => ['2300', '1000'],
            'transfer_out' => ['1000', '2300'],
            default => throw ValidationException::withMessages(['type' => 'حركة نقدية غير مدعومة']),
        };
        $this->post('branch_cash_movement_reversals', $movement->id, (int) $movement->location_id,
            \App\Support\BusinessTime::today(), (float) $movement->amount, $debit, $credit,
            "عكس حركة صندوق #{$movement->id}", $actor);
    }

    /** Post the frozen cost of the dishes that have one; a dish without a cost adds nothing and is reported as missing. */
    public function orderCost(Order $order, User $actor): void
    {
        $cost = $this->knownCost($order);
        if ($cost <= 0) {
            return;
        }
        $this->post('order_costs', $order->id, (int) $order->location_id,
            \App\Support\BusinessTime::today(), $cost, '5000', '1200', "تكلفة طلب {$order->order_number}", $actor);
    }

    private function knownCost(Order $order): float
    {
        return round((float) $order->items()->whereNotNull('cost_snapshotted_at')->sum('cost_total_snapshot'), 2);
    }

    /**
     * Known cost of the given orders that never reached the books.
     *
     * @param \Illuminate\Database\Query\Builder|\Illuminate\Database\Eloquent\Builder|array<int> $orderIds
     * @return \Illuminate\Support\Collection<int, float> order id => amount
     */
    public function unpostedOrderCosts($orderIds): \Illuminate\Support\Collection
    {
        if (! Schema::hasTable('accounting_journals')) {
            return collect();
        }
        $posted = DB::table('accounting_journals as journal')
            ->join('accounting_journal_lines as line', 'line.accounting_journal_id', '=', 'journal.id')
            ->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->where('account.code', '5000')
            ->where(fn ($q) => $q->whereIn('journal.source_type', ['order_costs', 'order_cost_cancellations', 'order_waste'])
                ->orWhere('journal.source_type', 'like', 'order_cost_adjust_%'))
            ->groupBy('journal.source_id')
            ->selectRaw('journal.source_id as order_id, SUM(line.debit - line.credit) as amount');

        return DB::table('order_items as item')
            ->leftJoinSub($posted, 'posted', 'posted.order_id', '=', 'item.order_id')
            ->whereIn('item.order_id', $orderIds)->whereNotNull('item.cost_snapshotted_at')
            ->groupBy('item.order_id', 'posted.amount')
            ->selectRaw('item.order_id, SUM(item.cost_total_snapshot) as known, COALESCE(posted.amount, 0) as posted')
            ->get()->mapWithKeys(fn ($row): array => [(int) $row->order_id => round((float) $row->known - (float) $row->posted, 2)])
            ->filter(fn (float $amount): bool => $amount >= 0.01);
    }

    /** Post what unpostedOrderCosts() finds for one order, in the month it was sold while that month is open. */
    public function postMissingOrderCost(int $orderId, User $actor): float
    {
        return DB::transaction(function () use ($orderId, $actor): float {
            $order = Order::query()->whereIn('status', ['confirmed', 'completed'])->lockForUpdate()->find($orderId);
            $amount = $order ? (float) $this->unpostedOrderCosts([$orderId])->get($orderId, 0) : 0.0;
            if ($amount <= 0 || ! $this->ready()) {
                return 0.0;
            }
            $day = \App\Support\BusinessTime::localDate($order->confirmed_at ?? $order->created_at);
            $open = FinancialPeriod::query()->whereDate('start_date', '<=', $day)->whereDate('end_date', '>=', $day)
                ->where('status', 'open')->exists();
            $this->post($this->hasJournal('order_costs', $orderId) ? 'order_cost_adjust_'.Str::uuid() : 'order_costs',
                $orderId, (int) $order->location_id, $open ? $day : \App\Support\BusinessTime::today(),
                $amount, '5000', '1200', "تكلفة طلب {$order->order_number}", $actor);

            return $amount;
        });
    }

    // TISH-APPEND-V36
    public function appendPosCost(
        Order $order,
        User $actor,
        array $itemIds,
        string $token
    ): void {

        $items=$order->items()
            ->whereIn('id',$itemIds)
            ->get();

        // Keep original cost accounting and cancellation basis.
        if (!$this->hasJournal('order_costs',$order->id)) {
            $this->orderCost($order,$actor);
            return;
        }

        $known=$items->filter(
            fn ($item) => $item->cost_snapshotted_at
        );

        $cost=round(
            (float)$known->sum('cost_total_snapshot'),2
        );

        if ($cost <= 0) return;

        $this->post(
            'order_cost_adjust_'.$token,
            $order->id,
            (int)$order->location_id,
            now(),
            $cost,
            '5000',
            '1200',
            "تكلفة أصناف مضافة للطلب {$order->order_number}",
            $actor
        );
    }

    public function orderCostDifference(Order $order, float $previous, User $actor): void
    {
        if (! $this->hasJournal('order_costs', $order->id)) {
            return;
        }
        $delta = round($this->knownCost($order) - $previous, 2);
        if (abs($delta) < 0.005) {
            return;
        }
        $this->post('order_cost_adjust_'.Str::uuid(), $order->id, (int) $order->location_id,
            \App\Support\BusinessTime::today(), abs($delta), $delta > 0 ? '5000' : '1200',
            $delta > 0 ? '1200' : '5000', "تسوية تكلفة طلب {$order->order_number}", $actor);
    }

    /** Known cost added to or taken off an order whose cost is already in the books. */
    public function correctOrderCost(Order $order, float $delta, User $actor): void
    {
        if (abs($delta) < 0.005 || ! $this->hasJournal('order_costs', $order->id)) {
            return;
        }
        $this->post('order_cost_adjust_'.Str::uuid(), $order->id, (int) $order->location_id,
            \App\Support\BusinessTime::today(), abs($delta), $delta > 0 ? '5000' : '1200',
            $delta > 0 ? '1200' : '5000', "تصحيح تكلفة طلب {$order->order_number}", $actor);
    }

    public function cancelOrderCost(Order $order, User $actor, ?float $restoredCost = null): void
    {
        if (! $this->hasJournal('order_costs', $order->id)) {
            return;
        }
        $cost = round($restoredCost ?? (float) $order->items()->sum('cost_total_snapshot'), 2);
        if ($cost > 0) {
            $this->post('order_cost_cancellations', $order->id, (int) $order->location_id,
                \App\Support\BusinessTime::today(), $cost, '1200', '5000', "إلغاء تكلفة طلب {$order->order_number}", $actor);
        }
    }

    public function classifyOrderWaste(Order $order, float $cost, User $actor): void
    {
        // Materials were deducted already. Reclassify the original expense;
        // do not credit inventory again or record a duplicate expense.
        if ($this->hasJournal('order_costs', $order->id) && $cost > 0) {
            $this->post('order_waste', $order->id, (int) $order->location_id,
                \App\Support\BusinessTime::today(), $cost, '6300', '5000', "هدر طلب ملغى {$order->order_number}", $actor);
        }
    }

    /**
     * Change of the stock value outside buying and selling (first entry, count, waste).
     * A positive amount raises stock and credits the account; a negative one lowers
     * stock and debits it.
     *
     * @param array<string, float> $amounts counter account code => amount
     */
    public function stockValueChange(
        string $source, int $sourceId, int $locationId, array $amounts, string $description, User $actor
    ): void {
        $amounts = array_filter(
            array_map(fn (float $amount): float => round($amount, 2), $amounts),
            fn (float $amount): bool => abs($amount) >= 0.01
        );
        if (! $this->ready() || $amounts === []) {
            return;
        }
        $accounts = AccountingAccount::query()->whereIn('code', ['1200', ...array_map('strval', array_keys($amounts))])
            ->where('is_active', true)->get()->keyBy('code');
        $line = function (string $code, float $debit) use ($accounts): array {
            if (! isset($accounts[$code])) {
                throw ValidationException::withMessages([
                    'accounting' => 'يلزم تفعيل الحسابات المحاسبية المرتبطة بهذه الحركة قبل ترحيلها.',
                ]);
            }

            return ['account_id' => $accounts[$code]->id, 'debit' => max(0, $debit), 'credit' => max(0, -$debit)];
        };
        $lines = [];
        foreach ($amounts as $code => $amount) {
            $lines[] = $line((string) $code, -$amount);
        }
        $stock = round(array_sum($amounts), 2);
        if (abs($stock) >= 0.01) {
            $lines[] = $line('1200', $stock);
        }
        $this->books->postSourceEntry($source, $sourceId, $locationId,
            \App\Support\BusinessTime::today(), $description, $lines, $actor);
    }

    private function treasuryCode(PaymentMethod $method): string
    {
        return $method->type === 'cash' ? '1000' : '1010';
    }

    private function ready(): bool
    {
        return Schema::hasTable('accounting_journals')
            && FinancialPeriod::query()->exists()
            && Currency::query()->where('is_base', true)->where('is_active', true)->exists();
    }

    private function hasJournal(string $type, int $id): bool
    {
        return Schema::hasTable('accounting_journals')
            && AccountingJournal::query()->where('source_type', $type)->where('source_id', $id)->exists();
    }

    private function post(
        string $source, int $sourceId, int $locationId, CarbonInterface|string $date,
        float $amount, string $debitCode, string $creditCode, string $description, User $actor
    ): void {
        $amount = round($amount, 2);
        if (! $this->ready() || $amount <= 0) {
            return;
        }
        $accounts = AccountingAccount::query()->whereIn('code', [$debitCode, $creditCode])
            ->where('is_active', true)->get()->keyBy('code');
        if (! isset($accounts[$debitCode], $accounts[$creditCode])) {
            throw ValidationException::withMessages([
                'accounting' => 'يلزم تفعيل الحسابات المحاسبية المرتبطة بهذه الحركة قبل ترحيلها.',
            ]);
        }
        $dateValue = $date instanceof CarbonInterface ? \App\Support\BusinessTime::localDate($date) : substr($date, 0, 10);
        $this->books->postSourceEntry($source, $sourceId, $locationId, $dateValue,
            $description, [
                ['account_id' => $accounts[$debitCode]->id, 'debit' => $amount, 'credit' => 0],
                ['account_id' => $accounts[$creditCode]->id, 'debit' => 0, 'credit' => $amount],
            ], $actor);
    }
}
