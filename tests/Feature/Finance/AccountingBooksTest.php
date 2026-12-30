<?php

namespace Tests\Feature\Finance;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\AccountingVoucher;
use App\Models\Currency;
use App\Models\DailyCashReconciliation;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialPeriod;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentCorrection;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\SalesLedgerEntry;
use App\Models\User;
use App\Services\Finance\AccountingReportService;
use App\Services\Finance\DailyCashReconciliationService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Finance\ExpenseWorkflowService;
use App\Services\Finance\AccountingBookService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AccountingBooksTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_financial_source_fails_without_an_open_period_and_is_not_saved(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-NO-PERIOD', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98710, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 64, 'total_amount' => 64,
            // Only the month we are in opens by itself; September was never opened.
            'issued_by' => $user->id, 'issued_at' => now()->subDays(5),
        ]);

        try {
            app(FinancialPostingService::class)->sale($invoice, $user);
            $this->fail('A financial source cannot be saved without an open period.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('financial_period', $exception->errors());
        }

        $this->assertSame(0, SalesLedgerEntry::query()->count());
        $this->assertSame(0, AccountingJournal::query()->count());
    }

    public function test_new_financial_source_rejects_period_for_a_different_month(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 23)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user); // October exists, but September must still be blocked.
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-WRONG-PERIOD', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98711, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 64, 'total_amount' => 64,
            'issued_by' => $user->id, 'issued_at' => now()->setDate(2026, 9, 15),
        ]);

        try {
            app(FinancialPostingService::class)->sale($invoice, $user);
            $this->fail('An unrelated open period must not authorize journal posting.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('financial_period', $exception->errors());
        }

        $this->assertSame(0, SalesLedgerEntry::query()->count());
        $this->assertSame(0, AccountingJournal::query()->count());
    }

    public function test_financial_source_rolls_back_when_base_currency_is_missing(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->openPeriod($user);
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-NO-CURRENCY', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98712, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 64, 'total_amount' => 64,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);

        try {
            app(FinancialPostingService::class)->sale($invoice, $user);
            $this->fail('An operational source must not persist without a base currency.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('currency_code', $exception->errors());
        }

        $this->assertSame(0, SalesLedgerEntry::query()->count());
        $this->assertSame(0, AccountingJournal::query()->count());
    }

    public function test_preinvoice_bank_payment_is_a_liability_then_settled_once_against_invoice(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $bank = $this->method('bank_transfer');
        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => 90021, 'location_id' => $branch->id,
            'payment_method_id' => $bank->id, 'amount' => 64, 'status' => 'confirmed',
            'paid_at' => now(), 'received_by' => $user->id,
        ]);

        $posting = app(FinancialPostingService::class);
        $posting->collection($payment, $user);
        $this->assertEquals(64, AccountingJournal::query()->sole()
            ->lines()->whereHas('account', fn ($q) => $q->where('code', '2400'))->value('credit'));

        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-ADVANCE-001', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => $payment->order_id,
            'location_id' => $branch->id, 'status' => 'active',
            'subtotal' => 64, 'total_amount' => 64,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);
        $posting->sale($invoice, $user);
        $posting->settleOrderAdvances($invoice, $user);
        $posting->settleOrderAdvances($invoice, $user);

        $this->assertSame(3, AccountingJournal::query()->count());
        $this->assertEquals(64, AccountingJournal::query()
            ->where('source_type', 'invoice_advance_settlements')->sole()
            ->lines()->whereHas('account', fn ($q) => $q->where('code', '2400'))->value('debit'));
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(0, $report['position']['difference']);
        $this->assertSame(0, $report['unlinked_operations']);
    }

    public function test_refund_of_preinvoice_payment_reduces_advance_liability(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $bank = $this->method('bank_transfer');
        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => 90022, 'location_id' => $branch->id,
            'payment_method_id' => $bank->id, 'amount' => 64, 'status' => 'confirmed',
            'paid_at' => now(), 'received_by' => $user->id,
        ]);
        $posting = app(FinancialPostingService::class);
        $posting->collection($payment, $user);
        $refund = Refund::query()->create([
            'payment_id' => $payment->id, 'order_type' => 'order',
            'order_id' => $payment->order_id, 'payment_method_id' => $bank->id,
            'amount' => 24, 'reason' => 'Refund before confirmation',
            'processed_by' => $user->id, 'processed_at' => now(),
        ]);
        $posting->refund($refund, $payment, $user);

        $this->assertEquals(24, AccountingJournal::query()->latest('id')->firstOrFail()
            ->lines()->whereHas('account', fn ($q) => $q->where('code', '2400'))->value('debit'));

        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-ADVANCE-002', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => $payment->order_id,
            'location_id' => $branch->id, 'status' => 'active',
            'subtotal' => 64, 'total_amount' => 64,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);
        $posting->sale($invoice, $user);
        $posting->settleOrderAdvances($invoice, $user);
        $this->assertEquals(40, AccountingJournal::query()
            ->where('source_type', 'invoice_advance_settlements')->sole()
            ->lines()->whereHas('account', fn ($q) => $q->where('code', '2400'))->value('debit'));
    }

    public function test_new_invoice_and_confirmed_cash_collection_post_once_into_the_same_balanced_ledger(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-TEST-001', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98701, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 120, 'total_amount' => 120,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);
        $posting = app(FinancialPostingService::class);
        $posting->sale($invoice, $user);
        $posting->sale($invoice, $user);
        $invoice->total_amount = 121;
        try {
            $posting->sale($invoice, $user);
            $this->fail('A changed invoice must not silently reuse the old journal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
        $invoice->total_amount = 120;

        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => $invoice->order_id,
            'location_id' => $branch->id, 'payment_method_id' => $cash->id,
            'amount' => 30, 'status' => 'confirmed', 'paid_at' => now(),
            'received_by' => $user->id,
        ]);
        $posting->collection($payment, $user);
        $posting->collection($payment, $user);

        $this->assertSame(2, AccountingJournal::query()->count());
        $this->assertEquals(120, AccountingJournal::query()->where('kind', 'operational')->firstOrFail()->total_debit);
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertSame(0, $report['unlinked_operations']);
        $this->assertSame(12000, $report['income']['net']);
        $this->assertSame(12000, $report['position']['assets']);
        $this->assertSame(0, $report['position']['difference']);
        $this->assertEquals(30, AccountingJournal::query()->where('kind', 'operational')->latest('id')
            ->firstOrFail()->lines()->whereHas('account', fn ($q) => $q->where('code', '1000'))->value('debit'));
    }

    public function test_invoice_adjustment_posts_only_signed_delta_and_noop_does_not_duplicate(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-AMEND-001', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 99921,
            'location_id' => $branch->id, 'status' => 'active',
            'subtotal' => 100, 'total_amount' => 100,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);
        $posting = app(FinancialPostingService::class);
        $posting->sale($invoice, $user);

        $invoice->total_amount = 130;
        $posting->saleAdjustment($invoice, 100, $user);
        $posting->saleAdjustment($invoice, 130, $user);

        $invoice->total_amount = 90;
        $posting->saleAdjustment($invoice, 130, $user);

        $this->assertSame(3, AccountingJournal::query()->count());
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(90, $report['income']['revenue'] / 100);
        $this->assertEquals(0, $report['position']['difference']);
        $this->assertSame(0, $report['unlinked_operations']);
    }

    public function test_operational_source_journals_are_balanced_idempotent_and_traceable(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $bank = $this->method('bank_transfer');
        $journalService = app(\App\Services\Finance\GeneralLedgerIntegrationService::class);

        $customerReceipt = new \App\Models\CustomerPayment([
            'location_id' => $branch->id, 'payment_method_id' => $cash->id,
            'amount' => 30, 'status' => 'confirmed', 'paid_at' => now(),
        ]);
        $customerReceipt->id = 8801;
        $journalService->customerReceipt($customerReceipt, $user);
        $journalService->customerReceipt($customerReceipt, $user);
        $customerReceipt->amount = 31;
        try {
            $journalService->customerReceipt($customerReceipt, $user);
            $this->fail('Changing a posted receipt must require a separate adjustment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('accounting', $exception->errors());
        }
        $customerReceipt->amount = 30;
        $supplierPayment = new \App\Models\SupplierPayment([
            'location_id' => $branch->id, 'payment_method_id' => $bank->id,
            'base_amount' => 20, 'payment_date' => now()->toDateString(),
        ]);
        $supplierPayment->id = 8802;
        $journalService->supplierPayment($supplierPayment, $user);
        $payroll = new \App\Models\PayrollPayment([
            'location_id' => $branch->id, 'payment_method_id' => $cash->id,
            'base_amount' => 12, 'paid_at' => now(),
        ]);
        $payroll->id = 8803;
        $journalService->payrollPayment($payroll, $user);

        $this->assertSame(3, AccountingJournal::query()->count());
        $this->assertEquals(30, AccountingJournal::query()->where('source_type', 'customer_payments')
            ->firstOrFail()->lines()->whereHas('account', fn ($q) => $q->where('code', '1000'))->value('debit'));
        $this->assertEquals(20, AccountingJournal::query()->where('source_type', 'supplier_payments')
            ->firstOrFail()->lines()->whereHas('account', fn ($q) => $q->where('code', '1010'))->value('credit'));
        $this->assertEquals(12, AccountingJournal::query()->where('source_type', 'payroll_payments')
            ->firstOrFail()->lines()->whereHas('account', fn ($q) => $q->where('code', '6100'))->value('debit'));
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(0, $report['position']['difference']);
    }

    public function test_supplier_fx_settlements_post_realized_gains_and_losses_without_changing_invoice_liability(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $bank = $this->method('bank_transfer');

        // The original USD invoice was valued at 3.50 ILS per USD.
        $invoice = new \App\Models\SupplierInvoice([
            'exchange_rate' => '3.50000000', 'location_id' => $branch->id,
        ]);
        $invoice->id = 96311;
        $service = app(\App\Services\Finance\GeneralLedgerIntegrationService::class);

        foreach ([[96312, 370, '6200', 'debit', 20], [96313, 330, '4200', 'credit', 20], [96314, 350, null, null, 0]] as [$id, $base, $fxCode, $direction, $fxAmount]) {
            $payment = new \App\Models\SupplierPayment([
                'location_id' => $branch->id, 'payment_method_id' => $bank->id,
                'payment_date' => '2026-10-02', 'base_amount' => $base,
                'applied_amount' => 100, 'supplier_invoice_id' => $invoice->id,
            ]);
            $payment->id = $id;
            $payment->setRelation('supplierInvoice', $invoice);
            $service->supplierPayment($payment, $user);
            $service->supplierPayment($payment, $user);

            $journal = AccountingJournal::query()
                ->where('source_type', 'supplier_payments')->where('source_id', $id)->sole();
            $this->assertEquals(350, $journal->lines()->whereHas('account',
                fn ($q) => $q->where('code', '2000'))->value('debit'));
            $this->assertEquals($base, $journal->lines()->whereHas('account',
                fn ($q) => $q->where('code', '1010'))->value('credit'));
            if ($fxCode) {
                $this->assertEquals($fxAmount, $journal->lines()->whereHas('account',
                    fn ($q) => $q->where('code', $fxCode))->value($direction));
            }
        }

        $this->assertSame(3, AccountingJournal::query()->where('source_type', 'supplier_payments')->count());
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(0, $report['position']['difference']);
    }

    public function test_approved_payroll_accrual_is_idempotent_and_voided_payment_keeps_cash_outflow(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $currency = $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $period = new \App\Models\PayrollPeriod([
            'code' => 'PAY-2026-10', 'location_id' => $branch->id,
            'currency_id' => $currency->id, 'end_date' => '2026-10-02',
        ]);
        $period->id = 99001;
        $item = new \App\Models\PayrollItem([
            'payroll_period_id' => $period->id, 'employee_id' => $user->employee_id,
            'net_salary' => 100,
        ]);
        $item->id = 99002;
        $item->setRelation('period', $period);
        $posting = app(\App\Services\Finance\GeneralLedgerIntegrationService::class);

        $posting->payrollAccrual($item, $user);
        $posting->payrollAccrual($item, $user);
        $this->assertSame(1, AccountingJournal::query()
            ->where('source_type', 'payroll_item_accruals')->count());

        $payment = new \App\Models\PayrollPayment([
            'payroll_item_id' => $item->id,
            'payment_method_id' => $cash->id, 'location_id' => $branch->id,
            'amount' => 40, 'base_amount' => 40, 'paid_at' => now(),
        ]);
        $payment->id = 99003;
        $payment->setRelation('item', $item);
        $posting->payrollPayment($payment, $user);
        $posted = AccountingJournal::query()->where('source_type', 'payroll_payments')->sole();
        $this->assertEquals(40, $posted->lines()->whereHas('account',
            fn ($q) => $q->where('code', '2100'))->value('debit'));

        $posting->reversePayrollPayment($payment, $user);
        $posting->reversePayrollPayment($payment, $user);
        $reversal = AccountingJournal::query()->where('source_type', 'payroll_payment_reversals')->sole();
        $this->assertEquals(40, $reversal->lines()->whereHas('account',
            fn ($q) => $q->where('code', '1160'))->value('debit'));
        $this->assertEquals(40, $reversal->lines()->whereHas('account',
            fn ($q) => $q->where('code', '2100'))->value('credit'));
        $this->assertSame(3, AccountingJournal::query()->count());

        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(0, $report['position']['difference']);
        $this->assertEquals(10000, $report['income']['expenses']);
    }

    public function test_supplier_payment_service_uses_current_fx_for_invoice_currency_and_posts_realized_loss(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $ils = $this->baseCurrency();
        $this->openPeriod($user);
        $usd = Currency::query()->create([
            'code' => 'USD', 'name' => 'US dollar', 'is_base' => false, 'is_active' => true,
        ]);
        \App\Models\ExchangeRate::query()->create([
            'currency_id' => $usd->id, 'rate_to_base' => '3.70000000',
            'effective_date' => '2026-10-02', 'created_by' => $user->id,
        ]);
        $bank = $this->method('bank_transfer');
        $sourceAccount = \App\Models\LocationPaymentAccount::query()->create([
            'location_id' => $branch->id,
            'payment_method_id' => $bank->id,
            'name' => 'QA Bank Account',
            'is_active' => true,
            'can_disburse' => true,
        ]);
        $supplier = \App\Models\Supplier::query()->create([
            'supplier_code' => 'FX-SUP-001', 'name' => 'FX supplier',
            'currency_id' => $usd->id, 'status' => 'active', 'created_by' => $user->id,
        ]);

        foreach ([[$usd->id, 100, 'USD-SETTLED'], [$ils->id, 370, 'ILS-SETTLED']] as [$paymentCurrencyId, $paid, $invoiceNumber]) {
            $invoice = \App\Models\SupplierInvoice::query()->create([
                'invoice_number' => $invoiceNumber, 'supplier_id' => $supplier->id,
                'location_id' => $branch->id, 'currency_id' => $usd->id,
                'exchange_rate' => '3.50000000', 'invoice_date' => '2026-10-01',
                'grand_total' => 100, 'base_grand_total' => 350,
                'subtotal' => 100, 'remaining_amount' => 100,
                'paid_amount' => 0, 'credited_amount' => 0,
                'status' => 'unpaid', 'created_by' => $user->id,
            ]);
            $payment = app(\App\Services\Procurement\SupplierPaymentService::class)->record([
                'supplier_invoice_id' => $invoice->id, 'supplier_id' => $supplier->id,
                'location_id' => $branch->id, 'currency_id' => $paymentCurrencyId,
                'amount' => $paid, 'payment_date' => '2026-10-02',
                'payment_method_id' => $bank->id,
                'source_payment_account_id' => $sourceAccount->id,
                'reference_number' => 'QA-FX-'.$invoiceNumber,
                'beneficiary_name' => 'QA Supplier',
                'beneficiary_account' => 'QA-123456',
            ], $user);

            $this->assertEquals(100, (float) $payment->applied_amount);
            $this->assertEquals(370, (float) $payment->base_amount);
            $this->assertEquals(0, (float) $invoice->fresh()->remaining_amount);
            $journal = AccountingJournal::query()->where('source_type', 'supplier_payments')
                ->where('source_id', $payment->id)->sole();
            $this->assertEquals(350, $journal->lines()->whereHas('account',
                fn ($q) => $q->where('code', '2000'))->value('debit'));
            $this->assertEquals(20, $journal->lines()->whereHas('account',
                fn ($q) => $q->where('code', '6200'))->value('debit'));
            $this->assertEquals(370, $journal->lines()->whereHas('account',
                fn ($q) => $q->where('code', '1010'))->value('credit'));
        }
    }

    public function test_read_only_audit_reports_missing_postings_without_mutating_the_ledger(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);

        SalesLedgerEntry::query()->create([
            'location_id' => $branch->id,
            'entry_date' => '2026-10-02', 'entry_type' => 'sale',
            'amount' => 25, 'reference_type' => 'invoices',
            'reference_id' => 9011, 'currency_code' => 'ILS',
            'description' => 'Historical operation without GL', 'created_by' => $user->id,
            'created_at' => now(),
        ]);

        $audit = app(\App\Services\Finance\LedgerReconciliationAuditService::class)
            ->report('2026-10-01', '2026-10-02', $branch->id);
        $this->assertEquals(1, $audit['summary']['sales_ledger_entries']['unlinked']);
        $this->assertSame('review_source_before_posting', $audit['missing'][0]['action']);
        $this->assertSame(0, AccountingJournal::query()->count());

        $this->artisan('finance:audit-ledger', [
            '--from' => '2026-10-01', '--to' => '2026-10-02', '--location' => $branch->id,
        ])->assertExitCode(0);
        $this->assertSame(0, AccountingJournal::query()->count());
    }

    public function test_closed_cash_day_prevents_new_cash_payment_without_creating_records(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(16, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $order = Order::query()->create([
            'order_number' => 'CLOSED-CASH-ORDER', 'location_id' => $branch->id,
            'status' => 'confirmed', 'payment_arrangement' => 'pay_now',
            'subtotal' => 100, 'total_amount' => 100, 'created_by' => $user->id,
        ]);
        DailyCashReconciliation::query()->create([
            'location_id' => $branch->id, 'business_date' => '2026-10-02',
            'opening_balance' => 0, 'expected_closing' => 0, 'actual_closing' => 0,
            'variance' => 0,
            'closed_by' => $user->id, 'closed_at' => now(),
        ]);

        try {
            app(PaymentService::class)->recordPayment([
                'order_type' => 'order', 'order_id' => $order->id,
                'payment_method_id' => $cash->id, 'amount' => 40,
            ], $user);
            $this->fail('A reconciled cash day must reject new collections.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cash', $exception->errors());
        }

        $this->assertSame(0, Payment::query()->count());
        $this->assertSame(0, AccountingJournal::query()->count());
    }

    public function test_manual_cash_movement_and_void_post_balanced_offsetting_journals(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(16, 0));
        [$branch, $user] = $this->branchUser([...$this->allPermissions(), 'financial.cash.movements.manage']);
        $this->baseCurrency();
        $this->openPeriod($user);

        $this->actingAs($user)->post(route('daily-cash.movements.store'), [
            'location_id' => $branch->id, 'date' => '2026-10-02',
            'type' => 'transfer_out', 'amount' => 25, 'reference' => 'TX-2026-TEST',
            'description' => 'Transfer to another branch',
        ])->assertSessionHasNoErrors();
        $movement = \App\Models\BranchCashMovement::query()->sole();
        $this->assertSame(1, AccountingJournal::query()->where('source_type', 'branch_cash_movements')->count());

        $this->actingAs($user)->post(route('daily-cash.movements.void', $movement), [
            'reason' => 'Incorrect branch transfer',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, AccountingJournal::query()->where('source_type', 'branch_cash_movement_reversals')->count());
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(0, $report['position']['difference']);
        $this->assertEquals(0, $report['position']['assets']);
    }

    public function test_financial_close_uses_distinct_branch_treasury_balances_instead_of_repeating_global_total(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$first, $manager] = $this->branchUser($this->allPermissions());
        [$second, $secondManager] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $period = $this->openPeriod($manager);
        $cash = $this->method('cash');
        $books = app(AccountingBookService::class);

        $firstVoucher = $books->createVoucher($this->voucher($first, $cash, 'receipt', '70.00', 'BR-01'), null, $manager);
        $secondVoucher = $books->createVoucher($this->voucher($second, $cash, 'receipt', '30.00', 'BR-02'), null, $secondManager);
        $books->postVoucher($firstVoucher, $manager);
        $books->postVoucher($secondVoucher, $secondManager);

        $closed = app(\App\Services\Finance\FinancialPeriodService::class)
            ->closePeriod($period, $manager);
        $this->assertEquals(100, (float) $closed->closing_balance);
        $this->assertEquals(70, (float) $closed->summaries()->where('location_id', $first->id)->value('closing_balance'));
        $this->assertEquals(30, (float) $closed->summaries()->where('location_id', $second->id)->value('closing_balance'));
    }

    public function test_financial_close_rejects_operational_entries_without_general_ledger_journals(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $period = $this->openPeriod($user);
        SalesLedgerEntry::query()->create([
            'location_id' => $branch->id,
            'financial_period_id' => $period->id,
            'entry_date' => now(),
            'entry_type' => 'sale',
            'amount' => 15,
            'reference_type' => 'invoices',
            'reference_id' => 99341,
            'description' => 'Unposted operational sale',
            'currency_code' => 'ILS',
            'created_by' => $user->id,
            'created_at' => now(),
        ]);

        try {
            app(\App\Services\Finance\FinancialPeriodService::class)
                ->closePeriod($period, $user);
            $this->fail('A period with unposted operating movements must not close.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('period', $exception->errors());
        }
        $this->assertTrue($period->fresh()->isOpen());
    }

    public function test_mixed_supplier_invoice_splits_stock_and_service_expenses_and_reverses_precisely(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $invoice = new \App\Models\SupplierInvoice([
            'invoice_number' => 'MIXED-001', 'location_id' => $branch->id,
            'invoice_date' => '2026-10-02', 'base_grand_total' => 110,
        ]);
        $invoice->id = 99101;
        $invoice->setRelation('items', collect([
            new \App\Models\SupplierInvoiceItem(['product_id' => 21, 'line_total' => 60]),
            new \App\Models\SupplierInvoiceItem(['description' => 'Repair service', 'line_total' => 40]),
        ]));
        $posting = app(\App\Services\Finance\GeneralLedgerIntegrationService::class);
        $posting->supplierInvoice($invoice, $user);
        $posting->supplierInvoice($invoice, $user);

        $journal = AccountingJournal::query()->where('source_type', 'supplier_invoices')->sole();
        $this->assertEquals(66, (float) $journal->lines()->whereHas('account',
            fn ($q) => $q->where('code', '1200'))->value('debit'));
        $this->assertEquals(44, (float) $journal->lines()->whereHas('account',
            fn ($q) => $q->where('code', '6000'))->value('debit'));
        $this->assertEquals(110, (float) $journal->lines()->whereHas('account',
            fn ($q) => $q->where('code', '2000'))->value('credit'));

        $posting->supplierInvoiceCancellation($invoice, $user);
        $this->assertSame(2, AccountingJournal::query()->count());
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertEquals(0, $report['position']['difference']);
        $this->assertEquals(0, $report['income']['expenses']);
    }

    public function test_expense_and_void_use_opposite_accounts_and_refund_uses_its_own_method(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $category = ExpenseCategory::query()->create(['code' => 'TEST-OPS', 'name' => 'تشغيل']);
        $expense = Expense::query()->create([
            'expense_number' => 'EXP-GL-001', 'expense_category_id' => $category->id,
            'location_id' => $branch->id, 'amount' => 25, 'expense_date' => today(),
            'description' => 'مصروف آجل', 'status' => 'approved', 'created_by' => $user->id,
        ]);
        $workflow = app(ExpenseWorkflowService::class);
        $workflow->post($expense, $user);
        $workflow->post($expense, $user);
        $this->assertSame(1, AccountingJournal::query()->count());
        $this->assertEquals(25, AccountingJournal::query()->firstOrFail()->lines()
            ->whereHas('account', fn ($q) => $q->where('code', '2200'))->value('credit'));
        $workflow->void($expense, 'تصحيح', $user);
        $this->assertSame(2, AccountingJournal::query()->count());
        $this->assertSame(0, app(AccountingReportService::class)
            ->report([$branch->id], '2026-10-01', '2026-10-02')['income']['expenses']);

        $cash = $this->method('cash');
        $bank = $this->method('bank_transfer');
        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => 90871, 'location_id' => $branch->id,
            'payment_method_id' => $cash->id, 'amount' => 10,
            'status' => 'confirmed', 'paid_at' => now(), 'received_by' => $user->id,
        ]);
        $refund = Refund::query()->create([
            'payment_id' => $payment->id, 'order_type' => 'order', 'order_id' => 90871,
            'payment_method_id' => $bank->id, 'amount' => 5,
            'reason' => 'استرداد بنكي', 'processed_by' => $user->id, 'processed_at' => now(),
        ]);
        app(FinancialPostingService::class)->refund($refund, $payment, $user);
        $this->assertEquals(5, AccountingJournal::query()->latest('id')->firstOrFail()->lines()
            ->whereHas('account', fn ($q) => $q->where('code', '1010'))->value('credit'));
    }

    public function test_failed_journal_rolls_back_the_operational_ledger_entry(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $this->account('1100')->update(['is_active' => false]);
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-TEST-ROLLBACK', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98702, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 20, 'total_amount' => 20,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        try {
            app(FinancialPostingService::class)->sale($invoice, $user);
        } finally {
            $this->assertSame(0, SalesLedgerEntry::query()->count());
            $this->assertSame(0, AccountingJournal::query()->count());
        }
    }

    public function test_retry_after_period_close_is_idempotent_but_a_new_post_is_rejected(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $period = $this->openPeriod($user);
        $first = Invoice::query()->create([
            'invoice_number' => 'GL-CLOSE-1', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98703, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 17, 'total_amount' => 17,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);
        $posting = app(FinancialPostingService::class);
        $posting->sale($first, $user);
        $period->update(['status' => 'closed']);
        $posting->sale($first, $user);
        $this->assertSame(1, AccountingJournal::query()->count());

        $second = $first->replicate();
        $second->invoice_number = 'GL-CLOSE-2';
        $second->order_id = 98704;
        $second->save();
        try {
            $posting->sale($second, $user);
            $this->fail('A new journal in a closed period must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('financial_period', $exception->errors());
        }
        $this->assertSame(1, AccountingJournal::query()->count());
        $this->assertSame(1, SalesLedgerEntry::query()->count());
    }

    public function test_corrections_and_refund_keep_the_trial_balance_and_cash_bank_separate(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $bank = $this->method('bank_transfer');
        $invoice = Invoice::query()->create([
            'invoice_number' => 'GL-MIXED-1', 'invoice_type' => 'regular_order',
            'order_type' => 'order', 'order_id' => 98705, 'location_id' => $branch->id,
            'status' => 'active', 'subtotal' => 100, 'total_amount' => 100,
            'issued_by' => $user->id, 'issued_at' => now(),
        ]);
        $posting = app(FinancialPostingService::class);
        $posting->sale($invoice, $user);
        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => $invoice->order_id,
            'location_id' => $branch->id, 'payment_method_id' => $cash->id,
            'amount' => 40, 'status' => 'confirmed', 'paid_at' => now(), 'received_by' => $user->id,
        ]);
        $posting->collection($payment, $user);
        $posting->collection($payment, $user, 'correction-1', 10);
        $posting->paymentReversal($payment, $user, 'correction-2', 3);
        $refund = Refund::query()->create([
            'payment_id' => $payment->id, 'order_type' => 'order', 'order_id' => $invoice->order_id,
            'payment_method_id' => $bank->id, 'amount' => 5, 'reason' => 'جزئي',
            'processed_by' => $user->id, 'processed_at' => now(),
        ]);
        $posting->refund($refund, $payment, $user);
        $posting->refund($refund, $payment, $user);

        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-02', '2026-10-02');
        $balances = collect($report['rows'])->mapWithKeys(fn ($row) => [
            $row['account']->code => $row['closing_debit'] - $row['closing_credit'],
        ]);
        $this->assertSame(5, AccountingJournal::query()->count());
        $this->assertSame(0, $report['unlinked_operations']);
        $this->assertSame(10000, $report['income']['net']);
        $this->assertSame(5800, $balances['1100']);
        $this->assertSame(4700, $balances['1000']);
        $this->assertSame(-500, $balances['1010']);
        $this->assertSame($report['trial']['closing_debit'], $report['trial']['closing_credit']);
        $this->assertSame(0, $report['position']['difference']);
    }

    public function test_reports_scope_legacy_gaps_and_reversal_across_date_and_branch(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        [$other] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $journal = app(AccountingBookService::class)->createManualJournal([
            'request_key' => (string) Str::uuid(), 'location_id' => $branch->id,
            'entry_date' => '2026-10-02', 'description' => 'تسوية مبيعات الفرع',
            'lines' => [
                ['account_id' => $this->account('1100')->id, 'debit' => '12.35', 'credit' => 0],
                ['account_id' => $this->account('4000')->id, 'debit' => 0, 'credit' => '12.35'],
            ],
        ], $user);
        SalesLedgerEntry::query()->create([
            'location_id' => $branch->id, 'entry_date' => '2026-10-02',
            'entry_type' => 'sale', 'amount' => 7, 'currency_code' => 'ILS',
            'idempotency_key' => 'historical-unlinked', 'created_by' => $user->id,
        ]);
        $first = app(AccountingReportService::class)->report([$branch->id], '2026-10-02', '2026-10-02');
        $this->assertSame(1235, $first['income']['net']);
        $this->assertSame(1, $first['unlinked_operations']);
        $this->assertSame(0, app(AccountingReportService::class)
            ->report([$other->id], '2026-10-02', '2026-10-02')['unlinked_operations']);

        $this->travelTo(now()->setDate(2026, 10, 3)->setTime(10, 0));
        app(AccountingBookService::class)->reverseJournal($journal, 'تسوية خاطئة', $user);
        $second = app(AccountingReportService::class)->report([$branch->id], '2026-10-03', '2026-10-03');
        $this->assertSame(1235, $second['trial']['opening_debit']);
        $this->assertSame(-1235, $second['income']['net']);
        $this->assertSame(0, $second['trial']['closing_debit']);
        $this->assertSame(1, $second['unlinked_operations']);
    }

    public function test_cash_correction_on_next_day_does_not_rewrite_original_closing(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => 98706, 'location_id' => $branch->id,
            'payment_method_id' => $cash->id, 'amount' => 40,
            'status' => 'confirmed', 'paid_at' => now(), 'received_by' => $user->id,
        ]);
        $posting = app(FinancialPostingService::class);
        $posting->collection($payment, $user);
        $this->assertEquals(40, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-02')['components']['sales']);

        $this->travelTo(now()->setDate(2026, 10, 3)->setTime(10, 0));
        PaymentCorrection::query()->create([
            'original_payment_id' => $payment->id, 'original_amount' => 40,
            'corrected_amount' => 45, 'reason' => 'فرق خمسة', 'corrected_by' => $user->id,
        ]);
        $payment->update(['amount' => 45, 'status' => 'corrected']);
        $posting->collection($payment, $user, 'correction-1', 5);
        $this->assertEquals(40, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-02')['components']['sales']);
        $this->assertEquals(5, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-03')['components']['sales']);
        $this->assertSame('2026-10-03', AccountingJournal::query()->latest('id')->firstOrFail()->entry_date->toDateString());

        PaymentCorrection::query()->create([
            'original_payment_id' => $payment->id, 'original_amount' => 45,
            'corrected_amount' => 43, 'reason' => 'تسوية سالب اثنين', 'corrected_by' => $user->id,
        ]);
        $payment->update(['amount' => 43]);
        $posting->paymentReversal($payment, $user, 'correction-2', 2);
        $this->assertEquals(40, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-02')['components']['sales']);
        $this->assertEquals(3, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-03')['components']['sales']);
        $this->assertSame(0, app(AccountingReportService::class)
            ->report([$branch->id], '2026-10-02', '2026-10-03')['position']['difference']);
    }

    public function test_voiding_paid_expense_keeps_cash_outflow_until_actual_recovery(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $category = ExpenseCategory::query()->create(['code' => 'TEST-CASH', 'name' => 'مصروف نقدي']);
        $expense = Expense::query()->create([
            'expense_number' => 'EXP-GL-CASH', 'expense_category_id' => $category->id,
            'payment_method_id' => $cash->id, 'location_id' => $branch->id,
            'amount' => 20, 'expense_date' => today(), 'description' => 'مصروف نقدي',
            'status' => 'approved', 'created_by' => $user->id,
        ]);
        $workflow = app(ExpenseWorkflowService::class);
        $workflow->post($expense, $user);
        $workflow->void($expense, 'لم يرجع المال بعد', $user);

        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-02', '2026-10-02');
        $balances = collect($report['rows'])->mapWithKeys(fn ($row) => [
            $row['account']->code => $row['closing_debit'] - $row['closing_credit'],
        ]);
        $this->assertSame(-2000, $balances['1000']);
        $this->assertSame(2000, $balances['1160']);
        $this->assertSame(0, $report['income']['net']);
        $this->assertSame(0, $report['position']['difference']);
        $this->assertEquals(20, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-02')['components']['expenses']);
    }

    public function test_payment_service_correction_after_cash_close_preserves_original_day(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $order = Order::query()->create([
            'order_number' => 'GL-CORRECT-1', 'location_id' => $branch->id,
            'created_by' => $user->id, 'status' => 'confirmed',
            'payment_status' => 'partially_paid', 'subtotal' => 100, 'total_amount' => 100,
            'confirmed_at' => now(),
        ]);
        $payment = Payment::query()->create([
            'order_type' => 'order', 'order_id' => $order->id, 'location_id' => $branch->id,
            'payment_method_id' => $cash->id, 'amount' => 40, 'status' => 'confirmed',
            'paid_at' => now(), 'received_by' => $user->id,
        ]);
        app(FinancialPostingService::class)->collection($payment, $user);
        DailyCashReconciliation::query()->create([
            'location_id' => $branch->id, 'business_date' => '2026-10-02',
            'opening_balance' => 0, 'expected_closing' => 40,
            'actual_closing' => 40, 'variance' => 0,
            'closed_by' => $user->id, 'closed_at' => now(),
        ]);

        $this->travelTo(now()->setDate(2026, 10, 3)->setTime(10, 0));
        app(PaymentService::class)->correct($payment, 45, 'تصحيح التحصيل', $user);
        $this->assertEquals(40, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-02')['components']['sales']);
        $this->assertEquals(5, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, '2026-10-03')['components']['sales']);
        $this->assertSame(1, PaymentCorrection::query()->count());
        $this->assertSame(2, AccountingJournal::query()->count());
        $this->assertEquals(45, $payment->fresh()->amount);
    }

    public function test_draft_cash_receipt_posts_balanced_entry_once_and_reverses_before_cash_close(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $cash = $this->method('cash');
        $request = $this->voucher($branch, $cash, 'receipt', '100.00', 'MISC-001');

        $this->actingAs($user)->post(route('accounting.books.vouchers.store'), $request)
            ->assertRedirect()->assertSessionHasNoErrors();
        $draft = AccountingVoucher::query()->sole();
        $this->assertSame('draft', $draft->status);
        $this->assertSame(0, AccountingJournal::query()->count());
        $this->assertEquals(0, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, today()->toDateString())['components']['voucher_receipts']);

        $this->actingAs($user)->post(route('accounting.books.vouchers.store'), $request)
            ->assertSessionHasNoErrors();
        $this->assertSame(1, AccountingVoucher::query()->count());
        $this->actingAs($user)->post(route('accounting.books.vouchers.store'),
            $this->voucher($branch, $cash, 'receipt', '100.00', 'MISC-001'))
            ->assertSessionHasErrors('external_reference');

        $this->actingAs($user)->post(route('accounting.books.vouchers.post', $draft))
            ->assertRedirect()->assertSessionHasNoErrors();
        $journal = AccountingJournal::query()->sole();
        $this->assertEquals(100, $journal->total_debit);
        $this->assertEquals(100, $journal->total_credit);
        $this->assertSame(2, $journal->lines()->count());
        $this->assertEquals(100, $journal->lines()->whereHas('account', fn ($q) => $q->where('code', '1000'))->value('debit'));
        $this->assertEquals(100, $journal->lines()->whereHas('account', fn ($q) => $q->where('code', '4100'))->value('credit'));
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertSame(10000, $report['income']['net']);
        $this->assertSame(0, $report['position']['difference']);
        $this->assertEquals(100, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, today()->toDateString())['components']['voucher_receipts']);
        $this->actingAs($user)->post(route('accounting.books.vouchers.post', $draft))
            ->assertSessionHasErrors('voucher');

        $this->actingAs($user)->post(route('accounting.books.vouchers.reverse', $draft), ['reason' => 'خطأ في المبلغ'])
            ->assertSessionHasNoErrors();
        $this->assertSame('reversed', $draft->fresh()->status);
        $this->assertSame(2, AccountingJournal::query()->count());
        $this->assertEquals(0, app(AccountingReportService::class)
            ->report([$branch->id], '2026-10-01', '2026-10-02')['position']['difference']);
        $this->assertSame(0, app(AccountingReportService::class)
            ->report([$branch->id], '2026-10-01', '2026-10-02')['income']['net']);
        $this->assertEquals(0, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, today()->toDateString())['components']['voucher_receipts']);
        $this->actingAs($user)->post(route('accounting.books.vouchers.reverse', $draft), ['reason' => 'كرر العكس'])
            ->assertSessionHasErrors('voucher');
    }

    public function test_cash_payment_is_counted_as_outflow_and_closed_cash_or_period_blocks_posting(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $period = $this->openPeriod($user);
        $cash = $this->method('cash');
        $payload = $this->voucher($branch, $cash, 'payment', '25.50', 'PAY-001');
        $payload['counter_account_id'] = $this->account('6000')->id;
        $this->actingAs($user)->post(route('accounting.books.vouchers.store'), $payload)->assertSessionHasNoErrors();
        $voucher = AccountingVoucher::query()->sole();

        $period->update(['status' => 'closed']);
        $this->actingAs($user)->post(route('accounting.books.vouchers.post', $voucher))
            ->assertSessionHasErrors('financial_period');
        $this->assertSame('draft', $voucher->fresh()->status);
        $this->assertSame(0, AccountingJournal::query()->count());
        $period->update(['status' => 'open']);
        $this->actingAs($user)->post(route('accounting.books.vouchers.post', $voucher))->assertSessionHasNoErrors();
        $this->assertEquals(25.50, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, today()->toDateString())['components']['voucher_payments']);
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-01', '2026-10-02');
        $this->assertSame(2550, $report['income']['expenses']);
        $this->assertSame(-2550, $report['income']['net']);
        $this->assertSame(0, $report['position']['difference']);

        $second = $this->voucher($branch, $cash, 'receipt', '10', 'MISC-002');
        $this->actingAs($user)->post(route('accounting.books.vouchers.store'), $second)->assertSessionHasNoErrors();
        $pending = AccountingVoucher::query()->where('external_reference', 'MISC-002')->firstOrFail();
        DailyCashReconciliation::query()->create([
            'location_id' => $branch->id, 'business_date' => today()->toDateString(),
            'opening_balance' => 100, 'expected_closing' => 74.50,
            'actual_closing' => 74.50, 'variance' => 0,
            'closed_by' => $user->id, 'closed_at' => now(),
        ]);
        $this->actingAs($user)->post(route('accounting.books.vouchers.post', $pending))
            ->assertSessionHasErrors('voucher');
        $this->actingAs($user)->post(route('accounting.books.vouchers.reverse', $voucher),
            ['reason' => 'بعد الإقفال'])->assertSessionHasErrors('voucher');
        $this->assertSame(1, AccountingJournal::query()->count());
    }

    public function test_bank_proof_and_branch_permissions_protect_vouchers_and_reports(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        Storage::fake('local');
        [$branch, $creator] = $this->branchUser(['accounting.books.view', 'accounting.vouchers.create']);
        [$other, $outsider] = $this->branchUser(['accounting.books.view', 'accounting.vouchers.create', 'accounting.reports.view']);
        $this->baseCurrency();
        $this->openPeriod($creator);
        $bank = $this->method('bank_transfer', true);
        $payload = $this->voucher($branch, $bank, 'receipt', '90', 'BNK-001');
        $payload['treasury_account_id'] = $this->account('1010')->id;

        $this->actingAs($creator)->post(route('accounting.books.vouchers.store'), $payload)
            ->assertSessionHasErrors('payment_proof');
        $payload['payment_proof'] = UploadedFile::fake()->image('proof.png');
        $this->actingAs($creator)->post(route('accounting.books.vouchers.store'), $payload)
            ->assertSessionHasNoErrors();
        $voucher = AccountingVoucher::query()->sole();
        $this->actingAs($creator)->post(route('accounting.books.vouchers.post', $voucher))->assertForbidden();
        $this->actingAs($creator)->get(route('accounting.books.statements'))->assertForbidden();
        $this->actingAs($outsider)->get(route('accounting.books.vouchers.show', $voucher))->assertForbidden();
        $this->actingAs($outsider)->get(route('accounting.books.vouchers.proof', $voucher))->assertForbidden();
        unset($payload['payment_proof']);
        $this->actingAs($outsider)->post(route('accounting.books.vouchers.store', $payload))->assertForbidden();
        $this->actingAs($creator)->get(route('accounting.books.vouchers.proof', $voucher))->assertOk();

        [$sameBranch, $approver] = $this->branchUser(['accounting.books.view', 'accounting.vouchers.post']);
        $approver->employee->locations()->detach();
        $approver->employee->locations()->attach($branch->id, ['is_primary' => true]);
        $this->actingAs($approver)->post(route('accounting.books.vouchers.post', $voucher))
            ->assertSessionHasNoErrors();
        $this->assertEquals(0, app(DailyCashReconciliationService::class)
            ->forDay($branch->id, today()->toDateString())['components']['voucher_receipts']);
    }

    public function test_manual_journal_rejects_unbalanced_or_cash_lines_and_reports_opening_and_reversal(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(15, 0));
        [$branch, $user] = $this->branchUser($this->allPermissions());
        $this->baseCurrency();
        $this->openPeriod($user);
        $data = [
            'request_key' => (string) Str::uuid(), 'location_id' => $branch->id,
            'entry_date' => '2026-10-02', 'description' => 'تسوية رصيد افتتاحي',
            'lines' => [
                ['account_id' => $this->account('1100')->id, 'debit' => 80, 'credit' => 0],
                ['account_id' => $this->account('3000')->id, 'debit' => 0, 'credit' => 79],
            ],
        ];
        $this->actingAs($user)->post(route('accounting.books.journals.store'), $data)
            ->assertSessionHasErrors('lines');
        $this->assertSame(0, AccountingJournal::query()->count());
        $data['lines'][1]['credit'] = 80;
        $data['lines'][0]['account_id'] = $this->account('1000')->id;
        $this->actingAs($user)->post(route('accounting.books.journals.store'), $data)
            ->assertSessionHasErrors('lines');
        $data['lines'][0]['account_id'] = $this->account('1100')->id;
        $this->actingAs($user)->post(route('accounting.books.journals.store'), $data)
            ->assertRedirect()->assertSessionHasNoErrors();
        $original = AccountingJournal::query()->sole();
        $this->actingAs($user)->post(route('accounting.books.journals.store'), $data)
            ->assertSessionHasNoErrors();
        $this->assertSame(1, AccountingJournal::query()->count());
        $report = app(AccountingReportService::class)->report([$branch->id], '2026-10-03', '2026-10-03');
        $this->assertSame(8000, $report['trial']['opening_debit']);
        $this->assertSame(8000, $report['trial']['opening_credit']);
        $this->assertSame(0, $report['position']['difference']);
        $this->actingAs($user)->post(route('accounting.books.journals.reverse', $original),
            ['reason' => 'تسوية خاطئة'])->assertSessionHasNoErrors();
        $this->assertSame(2, AccountingJournal::query()->count());
        $this->actingAs($user)->post(route('accounting.books.journals.reverse', $original),
            ['reason' => 'عكس مكرر'])->assertSessionHasErrors('journal');
        $this->assertEquals(0, app(AccountingReportService::class)
            ->report([$branch->id], '2026-10-01', '2026-10-02')['trial']['closing_debit']);
    }

    private function allPermissions(): array
    {
        return [
            'accounting.books.view', 'accounting.vouchers.create', 'accounting.vouchers.post',
            'accounting.vouchers.reverse', 'accounting.journals.post', 'accounting.reports.view',
        ];
    }

    private function branchUser(array $permissions): array
    {
        $branch = Location::query()->create([
            'name' => 'Branch '.Str::random(5), 'code' => 'B-'.Str::upper(Str::random(6)),
            'type' => 'branch', 'is_active' => true,
        ]);
        $employee = Employee::query()->create([
            'employee_number' => 'EMP-'.Str::upper(Str::random(6)),
            'full_name' => 'Book Tester', 'employment_status' => 'active',
        ]);
        $employee->locations()->attach($branch->id, ['is_primary' => true]);
        $user = User::factory()->create([
            'employee_id' => $employee->id, 'is_active' => true, 'must_change_password' => false,
        ]);
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [$branch, $user];
    }

    public function test_a_cash_advance_leaves_the_box_and_closes_against_the_salary(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 2)->setTime(12, 0));
        [$branch, $user] = $this->branchUser(array_merge($this->allPermissions(), ['payroll.advances.manage', 'payroll.view', 'employees.view_all']));
        $currency = $this->baseCurrency();
        $this->openPeriod($user);
        [$cash, $bank] = [$this->method('cash'), $this->method('bank_transfer')];
        $day = fn (): array => app(DailyCashReconciliationService::class)->forDay($branch->id, '2026-10-02')['components'];
        $balance = fn (string $code): float => (float) \DB::table('accounting_journal_lines as l')->join('accounting_accounts as a', 'a.id', '=', 'l.accounting_account_id')
            ->where('a.code', $code)->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) as b')->value('b');
        $give = fn (float $amount, int|string $from) => $this->actingAs($user)->post(route('payroll.employees.advances', $user->employee_id),
            ['amount' => $amount, 'issued_at' => '2026-10-02', 'payment_method_id' => $from]);

        $give(200, $cash->id)->assertSessionHasNoErrors();
        $this->assertSame([200.0, 0.0], [$day()['expenses'], $day()['employee_receipts']]);
        $give(70, $bank->id)->assertSessionHasNoErrors();      // from the bank, not the box
        $give(40, 0)->assertSessionHasNoErrors();              // from the owner's pocket
        $give(10, 99999)->assertSessionHasErrors('payment_method_id');
        $this->assertSame([200.0, -200.0, -70.0], [$day()['expenses'], $balance('1000'), $balance('1010')]);

        // Fifty of it comes back in cash; a repayment of the owner's money is not the restaurant's.
        [$fromBox, , $fromOwner] = \App\Models\EmployeeAdvance::query()->orderBy('id')->get()->all();
        foreach ([$fromBox, $fromOwner] as $advance) {
            app(\App\Services\EmployeeAdvanceRepaymentService::class)->create($advance, ['amount' => 40, 'payment_method_id' => $cash->id], null, $user);
        }
        $this->assertSame([200.0, 40.0, -160.0], [$day()['expenses'], $day()['employee_receipts'], $balance('1000')]);

        // Salary 1000: what was taken early and what is paid now settle all of it.
        $period = new \App\Models\PayrollPeriod(['code' => 'PAY-2026-10', 'location_id' => $branch->id, 'currency_id' => $currency->id, 'end_date' => '2026-10-02']);
        $period->id = 99001;
        $item = new \App\Models\PayrollItem(['payroll_period_id' => 99001, 'employee_id' => $user->employee_id, 'net_salary' => 1000]);
        $item->id = 99002;
        $item->setRelation('period', $period);
        $posting = app(\App\Services\Finance\GeneralLedgerIntegrationService::class);
        $posting->payrollAccrual($item, $user);
        $payment = new \App\Models\PayrollPayment(['payroll_item_id' => 99002, 'employee_id' => $user->employee_id, 'location_id' => $branch->id,
            'payment_method_id' => $cash->id, 'amount' => 770, 'base_amount' => 770, 'paid_at' => now()]);
        $payment->id = 99003;
        $payment->setRelation('item', $item);
        $posting->payrollPayment($payment, $user);
        $this->assertSame([0.0, 1000.0, -930.0], [$balance('2100'), $balance('6100'), $balance('1000')]);

        // A counted day stays as it was counted.
        \DB::table('daily_cash_reconciliations')->insert(['location_id' => $branch->id, 'business_date' => '2026-10-02', 'opening_balance' => 0,
            'expected_closing' => 0, 'actual_closing' => 0, 'variance' => 0, 'closed_by' => $user->id, 'closed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $give(30, $cash->id)->assertSessionHasErrors('cash');
        $this->assertSame(3, \App\Models\EmployeeAdvance::query()->count());
    }

    private function baseCurrency(): Currency
    {
        return Currency::query()->create([
            'code' => 'ILS', 'name' => 'Shekel', 'is_base' => true, 'is_active' => true,
        ]);
    }

    private function openPeriod(User $user): FinancialPeriod
    {
        return FinancialPeriod::query()->create([
            'name' => 'October 2026', 'year' => 2026, 'month' => 10,
            'start_date' => '2026-10-01', 'end_date' => '2026-10-31',
            'status' => 'open', 'opened_by' => $user->id, 'opened_at' => now(),
        ]);
    }

    private function method(string $type, bool $requiresProof = false): PaymentMethod
    {
        return PaymentMethod::query()->create([
            'name' => $type, 'name_ar' => $type, 'code' => 'M-'.Str::upper(Str::random(6)),
            'type' => $type, 'is_active' => true,
            'requires_verification' => $requiresProof, 'requires_reference' => $requiresProof,
        ]);
    }

    private function account(string $code): AccountingAccount
    {
        return AccountingAccount::query()->where('code', $code)->firstOrFail();
    }

    private function voucher(Location $branch, PaymentMethod $method, string $type, string $amount, string $ref): array
    {
        return [
            'request_key' => (string) Str::uuid(), 'type' => $type,
            'location_id' => $branch->id, 'voucher_date' => '2026-10-02',
            'payment_method_id' => $method->id, 'treasury_account_id' => $this->account('1000')->id,
            'counter_account_id' => $this->account('4100')->id,
            'amount' => $amount, 'party_name' => 'Outside party',
            'external_reference' => $ref, 'description' => 'Miscellaneous cash movement',
        ];
    }
}
