<?php

namespace Tests\Feature\Reports;

use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Module;
use App\Services\ModuleService;
use App\Support\ActivityLabels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** One report for each question, with the numbers and names a person knows. */
class ReportCentreTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
    }

    /** @return array<string, array<int, string>> */
    private function titles(): array
    {
        return collect($this->actingAs($this->admin)->get(route('reports.index'))->assertOk()->viewData('reportGroups'))
            ->map(fn (array $reports): array => array_column($reports, 'title'))->all();
    }

    /** @return array<string, mixed> the first line of a report by its headings */
    private function line(string $type): array
    {
        $page = $this->actingAs($this->admin)->get(route('reports.show', $type))->assertOk();
        $cells = ($page->viewData('rowFormatter'))($page->viewData('data')->first());
        $this->assertCount(count($page->viewData('columns')), $cells);

        return array_combine($page->viewData('columns'), $cells);
    }

    #[Test]
    public function a_report_another_one_tells_is_not_listed_but_still_opens(): void
    {
        $titles = $this->titles();
        $this->assertSame(['ملخص اليوم', 'تقرير الشهر'], $titles['اليوم والشهر']);
        $this->assertSame('اليوم والشهر', array_key_first($titles));
        $all = array_merge(...array_values($titles));
        foreach (['أداء الفروع', 'تحويلات المخزون', 'التحصيلات'] as $gone) {
            $this->assertNotContains($gone, $all);
        }
        foreach (['branch-sales', 'stock-transfers', 'collections', 'sales-channel-sales'] as $type) {
            $this->get(route('reports.show', $type))->assertOk();
        }

        // A second branch is a reason to compare branches.
        Location::query()->create(['name' => 'فرع ثاني', 'code' => 'SECOND', 'type' => 'branch', 'is_active' => true]);
        $all = array_merge(...array_values($this->titles()));
        $this->assertContains('أداء الفروع', $all);
        $this->assertContains('تحويلات المخزون', $all);
    }

    #[Test]
    public function the_rows_speak_of_the_printed_number_the_phone_and_the_age(): void
    {
        $order = $this->sale();
        $invoice = Invoice::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame([$order->order_number, 'بيع سريع'], [$this->line('orders')['#'], $this->line('orders')['العميل']]);
        $this->assertSame([$invoice->invoice_number, 'بيع سريع'], [$this->line('invoices')['#'], $this->line('payments')['العميل']]);

        $customer = Customer::query()->create(['name' => 'أبو محمد', 'phone' => '0599000111']);
        $invoice->update(['customer_id' => $customer->id, 'paid_amount' => 0, 'remaining_amount' => 35]);
        $this->travel(3)->days();
        $line = $this->line('outstanding');
        $this->assertSame([$invoice->invoice_number, '0599000111', 3], [$line['رقم الفاتورة'], $line['الهاتف'], $line['عمرها بالأيام']]);
    }

    #[Test]
    public function an_open_drawer_is_not_called_short_and_months_are_seen_side_by_side(): void
    {
        CashSession::query()->create(['employee_id' => $this->cashier->employee_id, 'location_id' => $this->branch->id, 'opening_balance' => 100, 'opened_at' => now(), 'status' => 'open']);
        $line = $this->line('cash-sessions');
        $this->assertSame(['—', '—', '—', '—'], [$line['الفعلي'], $line['الفرق'], $line['المتوقع في الدرج'], $line['وقت الإغلاق']]);
        $page = $this->get(route('reports.show', 'monthly-sales'))->assertOk();
        $this->assertSame('2026-01-01', $page->viewData('dateFrom'));
        $this->assertSame('2026-12-01', $this->get(route('reports.show', 'daily-sales'))->viewData('dateFrom'));
    }

    #[Test]
    public function the_log_is_read_in_arabic_and_an_unknown_action_is_not_hidden(): void
    {
        $this->sale();
        $page = $this->actingAs($this->admin)->get(route('reports.show', 'activity-logs'))->assertOk();
        $names = array_map(fn ($row): string => ($page->viewData('rowFormatter'))($row)[1], $page->viewData('data')->items());
        $this->assertContains('طلب جديد من الكاشير', $names);
        $this->assertSame([], preg_grep('/^[a-z_.]+$/', $names));
        $this->assertSame(['something.new', 'المخزون #5'], [ActivityLabels::action('something.new'), ActivityLabels::record('inventory', 'inventories', 5)]);
    }

    #[Test]
    public function the_accountant_has_a_menu_apart_from_the_daily_one(): void
    {
        foreach (['accounting', 'finance', 'invoices', 'payments', 'costing'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        $this->actingAs($this->admin)->get(route('reports.index'))->assertOk()
            ->assertSeeInOrder(['nav-section-title">المالية', 'الفواتير', 'nav-section-title">المحاسبة', 'دفتر القيود المحاسبية', 'سجل الترحيلات', 'الفترات المالية', 'nav-section-title">التحليلات والتقارير', 'ملخص اليوم', 'تقرير الشهر'], false);
        $clerk = $this->person('كاشير بلا مالية');
        $clerk->givePermissionTo('reports.view');
        $this->actingAs($clerk)->get(route('reports.index'))->assertOk()->assertDontSee('nav-section-title">المحاسبة', false);
    }
}
