<?php

namespace App\Services\Finance;

use App\Models\BranchCashMovement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Physical cash in the branch's base currency, never invoice value or bank transfers. */
class DailyCashReconciliationService
{
    public const COMPONENTS = [
        'sales', 'customer_receipts', 'employee_receipts', 'voucher_receipts', 'voucher_payments', 'other_income', 'expenses',
        'supplier_payments', 'refunds', 'transfer_in', 'transfer_out',
    ];

    public function forDay(int $locationId, string $businessDate): array
    {
        [$start, $end] = \App\Support\BusinessTime::dayBounds($businessDate);
        $nextBusinessDate = \App\Support\BusinessTime::nextDate($businessDate);

        $cashSales = DB::table('payments as p')
            ->join('payment_methods as pm', 'pm.id', '=', 'p.payment_method_id')
            ->where('p.location_id', $locationId)
            ->where('pm.type', 'cash')
            ->whereIn('p.status', ['confirmed', 'corrected', 'refunded'])
            ->where('p.paid_at', '>=', $start)->where('p.paid_at', '<', $end)
            ->sum('p.amount');

        // A correction changes payments.amount in place. Restore the original
        // day's amount and recognize each difference on its correction date.
        $correctionsForOriginalDay = DB::table('payment_corrections as pc')
            ->join('payments as p', 'p.id', '=', 'pc.original_payment_id')
            ->join('payment_methods as pm', 'pm.id', '=', 'p.payment_method_id')
            ->where('p.location_id', $locationId)->where('pm.type', 'cash')
            ->whereIn('p.status', ['confirmed', 'corrected', 'refunded'])
            ->where('p.paid_at', '>=', $start)->where('p.paid_at', '<', $end)
            ->selectRaw('SUM(pc.corrected_amount - pc.original_amount) as delta')->value('delta');
        $correctionsOnDay = DB::table('payment_corrections as pc')
            ->join('payments as p', 'p.id', '=', 'pc.original_payment_id')
            ->join('payment_methods as pm', 'pm.id', '=', 'p.payment_method_id')
            ->where('p.location_id', $locationId)->where('pm.type', 'cash')
            ->whereIn('p.status', ['confirmed', 'corrected', 'refunded'])
            ->where('pc.created_at', '>=', $start)->where('pc.created_at', '<', $end)
            ->selectRaw('SUM(pc.corrected_amount - pc.original_amount) as delta')->value('delta');
        $cashSales = round((float) $cashSales - (float) $correctionsForOriginalDay + (float) $correctionsOnDay, 2);

        $customerReceipts = DB::table('customer_payments as cp')
            ->join('payment_methods as pm', 'pm.id', '=', 'cp.payment_method_id')
            ->where('cp.location_id', $locationId)->where('cp.status', 'confirmed')
            ->where('pm.type', 'cash')
            ->where('cp.paid_at', '>=', $start)->where('cp.paid_at', '<', $end)
            ->sum('cp.amount');

        $employeeReceipts = DB::table('employee_purchase_receipts as er')
            ->join('payment_methods as pm', 'pm.id', '=', 'er.payment_method_id')
            ->where('er.location_id', $locationId)->where('er.status', 'posted')
            ->where('pm.type', 'cash')
            ->where('er.posted_at', '>=', $start)->where('er.posted_at', '<', $end)
            ->sum('er.amount');

        $vouchers = DB::table('accounting_vouchers as v')
            ->join('payment_methods as pm', 'pm.id', '=', 'v.payment_method_id')
            ->where('v.location_id', $locationId)->where('v.status', 'posted')
            ->where('pm.type', 'cash')
            ->where('v.posted_at', '>=', $start)->where('v.posted_at', '<', $end);
        $voucherReceipts = (clone $vouchers)->where('v.type', 'receipt')->sum('v.amount');
        $voucherPayments = (clone $vouchers)->where('v.type', 'payment')->sum('v.amount');

        $refunds = DB::table('refunds as r')
            ->join('payments as p', 'p.id', '=', 'r.payment_id')
            ->join('payment_methods as pm', 'pm.id', '=', 'r.payment_method_id')
            ->where('p.location_id', $locationId)->where('pm.type', 'cash')
            ->where('r.processed_at', '>=', $start)->where('r.processed_at', '<', $end)
            ->sum('r.amount');

        // Expense drafts and merely approved expenses have not been posted.
        // A void reverses the accounting entry, not necessarily the physical payout.
        $expenses = DB::table('expenses as e')
            ->leftJoin('payment_methods as pm', 'pm.id', '=', 'e.payment_method_id')
            ->where('e.location_id', $locationId)->whereNull('e.deleted_at')
            ->where('e.entered_by_mistake', false)->where('e.paid_by_owner', false)
            // Eloquent date casts can persist midnight timestamps on SQLite.
            // An indexed range accepts both a DATE and its timestamp representation.
            ->where('e.expense_date', '>=', $businessDate)
            ->where('e.expense_date', '<', $nextBusinessDate);
        // Money the cashier took out is not in the books before the manager agrees.
        $waitingExpenses = (clone $expenses)->whereIn('e.status', ['submitted', 'approved'])->whereNotNull('e.cash_session_id')->count();
        $expenses->whereIn('e.status', ['posted', 'void']);
        $unclassifiedExpenses = (clone $expenses)->whereNull('e.payment_method_id')->count();
        $cashExpenses = (clone $expenses)->where('pm.type', 'cash')->sum('e.amount');

        $payroll = DB::table('payroll_payments as pp')
            ->join('payment_methods as pm', 'pm.id', '=', 'pp.payment_method_id')
            ->leftJoin('currencies as c', 'c.id', '=', 'pp.currency_id')
            ->where('pp.location_id', $locationId)->where('pm.type', 'cash')
            ->whereIn('pp.status', ['posted', 'voided', 'void'])
            ->where('pp.paid_at', '>=', $start)->where('pp.paid_at', '<', $end);
        $unclassifiedPayroll = (clone $payroll)->whereNull('pp.currency_id')->count();
        $foreignCashPayroll = (clone $payroll)->where('c.is_base', false)->count();
        $cashPayroll = (clone $payroll)->where('c.is_base', true)->sum('pp.amount');

        $supplierPayments = DB::table('supplier_payments as sp')
            ->join('payment_methods as pm', 'pm.id', '=', 'sp.payment_method_id')
            ->join('currencies as c', 'c.id', '=', 'sp.currency_id')
            ->where('sp.location_id', $locationId)->where('sp.status', 'confirmed')
            ->where('sp.payment_date', '>=', $businessDate)
            ->where('sp.payment_date', '<', $nextBusinessDate)
            ->where('pm.type', 'cash');
        // Foreign notes cannot be added to an ILS/base-currency physical count.
        $foreignCashPayments = (clone $supplierPayments)->where('c.is_base', false)->count();
        $cashSupplierPayments = (clone $supplierPayments)->where('c.is_base', true)->sum('sp.amount');

        // Staff advances out of the box, and what they bring back into it, as posted in the books.
        $advances = DB::table('accounting_journals as j')
            ->join('accounting_journal_lines as l', 'l.accounting_journal_id', '=', 'j.id')
            ->join('accounting_accounts as a', 'a.id', '=', 'l.accounting_account_id')
            ->where('a.code', '1000')->where('j.location_id', $locationId)
            ->whereIn('j.source_type', ['employee_advances', 'employee_advance_repayments'])
            ->where('j.entry_date', '>=', $businessDate)->where('j.entry_date', '<', $nextBusinessDate)
            ->selectRaw('SUM(l.credit) as given, SUM(l.debit) as returned')->first();

        $manual = BranchCashMovement::query()
            ->where('location_id', $locationId)->whereNull('voided_at')
            ->where('occurred_at', '>=', $start)->where('occurred_at', '<', $end)
            ->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type');

        return [
            'components' => [
                'sales' => round((float) $cashSales, 2),
                'customer_receipts' => round((float) $customerReceipts, 2),
                'employee_receipts' => round((float) $employeeReceipts + (float) $advances->returned, 2),
                'voucher_receipts' => round((float) $voucherReceipts, 2),
                'voucher_payments' => round((float) $voucherPayments, 2),
                'other_income' => round((float) ($manual['other_income'] ?? 0), 2),
                'expenses' => round((float) $cashExpenses + (float) $cashPayroll + (float) $advances->given, 2),
                'supplier_payments' => round((float) $cashSupplierPayments, 2),
                'refunds' => round((float) $refunds, 2),
                'transfer_in' => round((float) ($manual['transfer_in'] ?? 0), 2),
                'transfer_out' => round((float) ($manual['transfer_out'] ?? 0), 2),
            ],
            'unclassified_expenses' => $unclassifiedExpenses,
            'waiting_expenses' => $waitingExpenses,
            'foreign_cash_supplier_payments' => $foreignCashPayments,
            'unclassified_cash_payroll' => $unclassifiedPayroll,
            'foreign_cash_payroll' => $foreignCashPayroll,
        ];
    }

    public function expected(string|float $opening, array $components): float
    {
        $cents = (int) round((float) $opening * 100);
        foreach (['sales', 'customer_receipts', 'employee_receipts', 'voucher_receipts', 'other_income', 'transfer_in'] as $key) {
            $cents += (int) round(($components[$key] ?? 0) * 100);
        }
        foreach (['expenses', 'supplier_payments', 'voucher_payments', 'refunds', 'transfer_out'] as $key) {
            $cents -= (int) round(($components[$key] ?? 0) * 100);
        }

        return $cents / 100;
    }
}
