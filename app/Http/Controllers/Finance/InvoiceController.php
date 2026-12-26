<?php

namespace App\Http\Controllers\Finance;

use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Invoices\InvoiceService;
use App\Services\Finance\FinancialPostingService;
use App\Services\PrintThemeService;
use App\Notifications\InvoiceCancelledNotification;
use App\Services\Notifications\NotificationDispatcher;
use App\Support\BusinessTime;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function __construct(
        private InvoiceService $invoiceService,
        private FinancialPostingService $financialPosting,
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Invoice::with(['location', 'customer', 'issuedBy']);

        if (! $this->canViewAllLocations($user)) {
            $locationId = $user->primaryLocation()?->id;
            abort_unless($locationId, 403, 'لا يوجد موقع رئيسي مرتبط بحسابك.');
            $query->where('location_id', $locationId);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('invoice_type')) {
            $query->where('invoice_type', $request->string('invoice_type')->toString());
        }

        $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date']]);
        BusinessTime::betweenDays($query, 'issued_at', $request->date('date_from')?->toDateString(), $request->date('date_to')?->toDateString());

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where('invoice_number', 'like', "%{$search}%");
        }

        $invoices = $query->latest('issued_at')->paginate(25)->withQueryString();

        // Also repairs previously created invoices that still contain zero paid.
        $invoices->getCollection()->each(
            fn (Invoice $invoice) => $this->syncInvoicePaymentAmounts($invoice)
        );

        return view('finance.invoices.index', compact('invoices'));
    }

    public function show(Invoice $invoice)
    {
        $this->ensureInvoiceAccess($invoice);
        $this->syncInvoicePaymentAmounts($invoice);
        $invoice->load(['location', 'customer', 'issuedBy', 'items.product', 'cancelledBy']);

        return view('finance.invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice)
    {
        $this->ensureInvoiceAccess($invoice);

        // TISH-POS-ALTERNATE-ROUTES-V29127299
        $actor = request()->user();

        if (\App\Support\PosPermissions::granular($actor)) {
            abort_unless(
                $actor->can('invoices.print'),
                403
            );

            \App\Support\PosPermissions::require(
                $actor, 'invoice.print'
            );
        }

        return $this->printForAuthorizedPos($invoice);
    }

    // POS checks ownership and branch access before calling this shared renderer.
    public function printForAuthorizedPos(Invoice $invoice)
    {
        $this->syncInvoicePaymentAmounts($invoice);
        $invoice->load(['location', 'customer', 'issuedBy', 'items.product']);
        $sourceOrder = $invoice->orderTypeValue() === 'order'
            ? Order::query()->with('salesChannel')->find($invoice->order_id)
            : null;

        return view('finance.invoices.print', compact('invoice', 'sourceOrder'));
    }

    public function downloadPdf(Invoice $invoice)
    {
        $this->ensureInvoiceAccess($invoice);

        // TISH-POS-ALTERNATE-ROUTES-V29127299
        $actor = request()->user();

        if (\App\Support\PosPermissions::granular($actor)) {
            abort_unless(
                $actor->can('invoices.print'),
                403
            );

            \App\Support\PosPermissions::require(
                $actor, 'invoice.print'
            );
        }

        $this->syncInvoicePaymentAmounts($invoice);
        $invoice->load(['location', 'customer', 'issuedBy', 'items.product']);
        $sourceOrder = $invoice->orderTypeValue() === 'order'
            ? Order::query()->with('salesChannel')->find($invoice->order_id)
            : null;

        // The browser and PDF must render the exact same invoice document.
        $html = view('finance.invoices.print', [
            'invoice' => $invoice,
            'sourceOrder' => $sourceOrder,
            'pdfMode' => true,
        ])->render();

        $printService = app(PrintThemeService::class);
        $mpdf = app(\App\Services\PdfFactory::class)->make([
            'mode' => 'utf-8',
            'format' => $printService->pdfFormat($printService->settings()),
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_left' => 0,
            'margin_right' => 0,
            'directionality' => 'rtl',
        ]);

        $mpdf->SetTitle($invoice->invoice_number);
        $mpdf->WriteHTML($html);

        return response($mpdf->Output($invoice->invoice_number . '.pdf', 'S'))
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                'attachment; filename="' . $invoice->invoice_number . '.pdf"'
            );
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        $this->ensureInvoiceAccess($invoice);

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5'],
        ]);

        // Lock and re-check inside the same transaction that cancels the
        // invoice. A payment or another cancellation may have been recorded
        // since the invoice was originally loaded by route model binding.
        $error = DB::transaction(function () use ($invoice, $validated): ?string {
            $invoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (! $invoice->isActive()) {
                return 'الفاتورة ملغاة بالفعل.';
            }

            $this->invoiceService->syncPaymentAmounts($invoice);
            $invoice->refresh();

            if ((float) $invoice->paid_amount > 0.004) {
                return 'لا يمكن إلغاء فاتورة عليها تحصيل. استرد المبلغ أولًا.';
            }

            $source = $invoice->order()->first();
            $sourceStatus = $source?->status instanceof BackedEnum
                ? $source->status->value
                : (string) ($source?->status ?? '');

            if ($source && ! in_array($sourceStatus, ['cancelled', 'rejected'], true)) {
                return 'ألغِ الطلب الأصلي أولًا حتى يبقى المخزون والفاتورة متطابقين.';
            }

            // Release customer credit and reverse the sale atomically.
            $invoice->customerPaymentAllocations()->delete();

            $invoice->update([
                'status' => 'cancelled',
                'cancelled_by' => Auth::id(),
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['cancellation_reason'],
            ]);
            $this->financialPosting->saleCancellation($invoice, Auth::user());

            return null;
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        NotificationDispatcher::notifyByPermissions(
            new InvoiceCancelledNotification($invoice->fresh(), $validated['cancellation_reason']),
            ['invoices.view', 'financial.branch.view', 'financial.collections.view'],
            $invoice->location_id,
            ['financial.global.view'],
            Auth::id(),
        );

        return back()->with('success', 'تم إلغاء الفاتورة وإعادة أي دفعة حساب مخصصة لها إلى رصيد العميل الدائن.');
    }

    private function canViewAllLocations($user): bool
    {
        return $user->isAdmin() || $user->can('financial.global.view');
    }

    private function ensureInvoiceAccess(Invoice $invoice): void
    {
        $user = Auth::user();

        if ($this->canViewAllLocations($user)) {
            return;
        }

        $locationId = $user->primaryLocation()?->id;

        abort_unless(
            $locationId && (int) $invoice->location_id === (int) $locationId,
            403,
            'لا يمكنك الوصول إلى فاتورة تابعة لفرع آخر.'
        );
    }

    /**
     * Keep invoice pages compatible with both the old and the new service.
     *
     * The fallback prevents a 500 response when InvoiceController.php is copied
     * before InvoiceService.php, while still repairing the payment totals.
     */
    private function syncInvoicePaymentAmounts(Invoice $invoice): void
    {
        if (method_exists($this->invoiceService, 'syncPaymentAmounts')) {
            $this->invoiceService->syncPaymentAmounts($invoice);

            return;
        }

        $orderType = $invoice->order_type instanceof BackedEnum
            ? (string) $invoice->order_type->value
            : (string) $invoice->order_type;

        if ($orderType !== OrderType::Order->value) {
            return;
        }

        $totalAmount = round(max(0, (float) $invoice->total_amount), 2);
        $paidAmount = round((float) Payment::query()
            ->where('order_type', OrderType::Order->value)
            ->where('order_id', $invoice->order_id)
            ->where('status', PaymentStatus::Confirmed->value)
            ->sum('amount'), 2);

        $paidAmount = min(max(0, $paidAmount), $totalAmount);
        $remainingAmount = round(max(0, $totalAmount - $paidAmount), 2);

        if (
            round((float) $invoice->paid_amount, 2) !== $paidAmount
            || round((float) $invoice->remaining_amount, 2) !== $remainingAmount
        ) {
            $invoice->updateQuietly([
                'paid_amount' => number_format($paidAmount, 2, '.', ''),
                'remaining_amount' => number_format($remainingAmount, 2, '.', ''),
            ]);
        }
    }
}

