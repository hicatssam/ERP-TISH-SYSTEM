<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Location;
use App\Models\StockReceivingInvoice;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\PdfFactory;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UnifiedInvoiceDocumentTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function sales_invoice_has_the_same_branding_and_financial_lines_in_browser_and_pdf(): void
    {
        $this->setPrintBrand();

        $invoice = Invoice::make([
            'invoice_number' => 'INV-TEST-001',
            'invoice_type' => 'regular_order',
            'order_type' => 'order',
            'status' => 'active',
            'subtotal' => 42,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 42,
            'paid_amount' => 20,
            'remaining_amount' => 22,
            'issued_at' => '2026-09-29 11:00:00',
        ]);
        $invoice->setRelation('location', Location::make(['name' => 'الفرع الرئيسي']));
        $invoice->setRelation('customer', null);
        $invoice->setRelation('items', collect([
            InvoiceItem::make([
                'description' => 'منتج تجريبي',
                'quantity' => 2,
                'unit_price' => 21,
                'line_total' => 42,
            ]),
        ]));

        $browser = view('finance.invoices.print', ['invoice' => $invoice])->render();
        $pdf = view('finance.invoices.print', ['invoice' => $invoice, 'pdfMode' => true])->render();

        foreach ([$browser, $pdf] as $document) {
            $this->assertStringContainsString('مخبز الريحان', $document);
            $this->assertStringContainsString('#123456', $document);
            $this->assertStringContainsString('INV-TEST-001', $document);
            $this->assertStringContainsString('منتج تجريبي', $document);
            $this->assertStringContainsString('22.00', $document);
            $this->assertStringContainsString('د.ع', $document);
            $this->assertStringContainsString('class="ci-blocks"', $document);
        }

        $this->assertStringContainsString('<div class="print-screen-toolbar">', $browser);
        $this->assertStringNotContainsString('<div class="print-screen-toolbar">', $pdf);

        foreach (['customer-menu.invoice', 'documents.invoice-template', 'pdf.invoices.template'] as $legacyView) {
            $this->assertStringContainsString(
                'INV-TEST-001',
                view($legacyView, ['invoice' => $invoice])->render()
            );
        }

        $renderer = app(PdfFactory::class)->make([
            'mode' => 'utf-8',
            'format' => 'A4',
            'directionality' => 'rtl',
        ]);
        $renderer->WriteHTML($pdf);
        $this->assertStringStartsWith('%PDF-', $renderer->Output('', 'S'));
    }

    #[Test]
    public function invoice_sold_after_midnight_carries_the_branch_date_and_time(): void
    {
        \App\Models\SystemSetting::query()->updateOrCreate(['key' => 'timezone'], ['value' => 'Asia/Gaza']);
        \Illuminate\Support\Facades\Cache::flush();

        $invoice = Invoice::make([
            'invoice_number' => 'INV-NIGHT', 'invoice_type' => 'regular_order', 'order_type' => 'order',
            'status' => 'active', 'subtotal' => 1, 'total_amount' => 1, 'paid_amount' => 1,
            'remaining_amount' => 0, 'issued_at' => '2026-12-23 22:30:00',
        ]);
        $invoice->setRelation('location', null)->setRelation('customer', null)->setRelation('items', collect());

        $html = view('finance.invoices.print', ['invoice' => $invoice])->render();
        $this->assertStringContainsString('dir="ltr">2026-12-24</span>', $html);
        $this->assertStringContainsString('dir="ltr">00:30</span>', $html);
    }

    #[Test]
    public function payment_stamp_overlays_existing_invoice_without_replacing_original_content(): void
    {
        $this->setPrintBrand();

        foreach ([
            ['paid_amount' => 49, 'remaining_amount' => 0, 'label' => 'مدفوعة', 'class' => 'invoice-watermark-paid'],
            ['paid_amount' => 0, 'remaining_amount' => 49, 'label' => 'غير مدفوعة', 'class' => 'invoice-watermark-unpaid'],
            ['paid_amount' => 20, 'remaining_amount' => 29, 'label' => 'مدفوعة جزئيًا', 'class' => 'invoice-watermark-pending'],
        ] as $case) {
            $invoice = Invoice::make([
                'invoice_number' => 'TSH-STAMP-TEST',
                'invoice_type' => 'regular_order',
                'order_type' => 'order',
                'status' => 'active',
                'subtotal' => 49,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 49,
                'paid_amount' => $case['paid_amount'],
                'remaining_amount' => $case['remaining_amount'],
                'issued_at' => '2026-11-15 12:40:00',
            ]);
            $invoice->setRelation('location', Location::make(['name' => 'TISH B01']));
            $invoice->setRelation('customer', null);
            $invoice->setRelation('items', collect([
                InvoiceItem::make([
                    'description' => 'برجر خضار',
                    'quantity' => 1,
                    'unit_price' => 49,
                    'line_total' => 49,
                ]),
            ]));

            foreach ([false, true] as $pdfMode) {
                $html = view('finance.invoices.print', compact('invoice', 'pdfMode'))->render();
                $status = str_replace('invoice-watermark-', '', $case['class']);
                $this->assertMatchesRegularExpression(
                    '/class="ci-payment-(image|fallback) ci-payment-\\1-'.preg_quote($status, '/').'"/',
                    $html
                );
                $this->assertStringContainsString('aria-label="حالة الدفع: '.$case['label'].'"', $html);
                $this->assertMatchesRegularExpression('/position:\s*absolute\s*;/', $html);
                $this->assertStringContainsString('class="ci-blocks"', $html);
                $this->assertStringContainsString('TSH-STAMP-TEST', $html);
                $this->assertStringContainsString('برجر خضار', $html);
                if ($pdfMode) {
                    $this->assertCanGeneratePdf($html);
                }
            }
        }
    }

    #[Test]
    public function receiving_invoice_uses_the_same_configurable_document_brand_in_both_modes(): void
    {
        $this->setPrintBrand();

        $invoice = StockReceivingInvoice::make([
            'invoice_number' => 'STR-TEST-001',
            'total_items_ordered' => 5,
            'total_items_received' => 4,
            'total_items_damaged' => 1,
            'issued_at' => '2026-09-29 11:00:00',
        ]);
        $transfer = StockTransfer::make(['transfer_number' => 'TR-TEST-001']);
        $transfer->setRelation('items', collect());
        $invoice->setRelation('stockTransfer', $transfer);
        $invoice->setRelation('sendingLocation', Location::make(['name' => 'المصنع']));
        $invoice->setRelation('receivingLocation', Location::make(['name' => 'الفرع الرئيسي']));
        $invoice->setRelation('receivedBy', null);

        foreach ([false, true] as $pdfMode) {
            $document = view('inventory.stock-receiving-invoices.print', [
                'stockReceivingInvoice' => $invoice,
                'pdfMode' => $pdfMode,
            ])->render();

            $this->assertStringContainsString('مخبز الريحان', $document);
            $this->assertStringContainsString('#123456', $document);
            $this->assertStringContainsString('STR-TEST-001', $document);
            $this->assertStringContainsString('TR-TEST-001', $document);
            $this->assertStringContainsString('class="print-table"', $document);
            $this->assertStringNotContainsString('حلويات دهب', $document);
            if ($pdfMode) {
                $this->assertCanGeneratePdf($document);
            }
        }
    }

    #[Test]
    public function supplier_and_customer_statements_use_the_same_brand_and_currency(): void
    {
        $this->setPrintBrand();

        $currency = Currency::query()->where('is_base', true)->firstOrFail();
        $supplierDocument = view('procurement.suppliers.statement-print', [
            'supplier' => Supplier::make(['name' => 'مورد التجربة', 'supplier_code' => 'SUP-001']),
            'selectedCurrency' => $currency,
            'from' => null,
            'to' => null,
            'rows' => [],
            'totalDebit' => 12,
            'totalCredit' => 3,
            'finalBalance' => 9,
        ])->render();

        $customerDocument = view('pdf.customers.statement', [
            'customer' => Customer::make(['name' => 'عميل التجربة', 'customer_type' => 'individual']),
            'selectedLocation' => null,
            'statement' => [
                'opening_balance' => 0,
                'period_debit' => 12,
                'period_credit' => 3,
                'closing_balance' => 9,
                'rows' => [],
            ],
            'summary' => ['overdue' => 0],
        ])->render();

        foreach ([$supplierDocument, $customerDocument] as $document) {
            $this->assertStringContainsString('مخبز الريحان', $document);
            $this->assertStringContainsString('#123456', $document);
            $this->assertStringContainsString('د.ع', $document);
            $this->assertStringNotContainsString('حلويات دهب', $document);
            $this->assertStringContainsString('class="print-table"', $document);
        }

        $this->assertCanGeneratePdf($customerDocument, 'A4-L');
    }

    private function assertCanGeneratePdf(string $html, string $format = 'A4'): void
    {
        $renderer = app(PdfFactory::class)->make([
            'mode' => 'utf-8',
            'format' => $format,
            'directionality' => 'rtl',
        ]);
        $renderer->WriteHTML($html);

        $this->assertStringStartsWith('%PDF-', $renderer->Output('', 'S'));
    }

    private function setPrintBrand(): void
    {
        Currency::query()->create([
            'code' => 'IQD',
            'name' => 'Iraqi Dinar',
            'symbol' => 'د.ع',
            'is_base' => true,
            'is_active' => true,
        ]);
        SystemSetting::set('business_legal_name', 'مخبز الريحان');
        SystemSetting::set('print_primary_color', '#123456');
        SystemSetting::flushCache();
    }
}

