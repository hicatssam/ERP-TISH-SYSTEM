<?php

namespace Tests\Feature\Reports;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

class LongPdfReportTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    /** 240 invoices in one day stopped the file with an error; Excel and print went through. */
    #[Test]
    public function a_busy_day_of_invoices_downloads_as_pdf(): void
    {
        ini_set('pcre.backtrack_limit', '1000000');
        $this->openRestaurant();
        Invoice::query()->insert(array_map(fn (int $i): array => [
            'invoice_number' => "INV-$i", 'invoice_type' => 'regular_order', 'order_type' => 'order', 'order_id' => $i,
            'location_id' => $this->branch->id, 'status' => 'active', 'subtotal' => 35, 'total_amount' => 35, 'remaining_amount' => 35,
            'issued_by' => $this->admin->id, 'issued_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ], range(1, 260)));

        $pdf = $this->actingAs($this->admin)->get(route('reports.export.pdf', ['type' => 'invoices',
            'date_from' => '2026-12-24', 'date_to' => '2026-12-24']))->assertOk()->streamedContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(5, preg_match_all('/\/Type\s*\/Page\b/', $pdf));
    }
}
