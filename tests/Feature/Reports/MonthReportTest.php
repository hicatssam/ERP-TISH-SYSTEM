<?php

namespace Tests\Feature\Reports;

use App\Models\ExpenseCategory;
use App\Models\Module;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** The month on one page says what the pages behind it say, and never makes up a profit. */
class MonthReportTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        foreach (['expenses', 'accounting', 'recipes'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        foreach (['reports.export', 'costing.view', 'expenses.view', 'expenses.create', 'expenses.approve', 'expenses.approve_own', 'expenses.post', 'accounting.reports.view', 'financial.reports.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    private function report(array $with = []): array
    {
        return $this->actingAs($this->admin)->get(route('reports.month', $with))->assertOk()->viewData('report');
    }

    #[Test]
    public function a_month_with_known_costs_shows_the_profit_of_the_books(): void
    {
        $this->at('2026-12-23 23:30');
        $this->sale();
        $this->at('2026-12-24 01:15');                                      // after midnight: already the 24th
        $this->sale(['discount_type' => 'fixed', 'discount_value' => 5, 'discount_reason' => 'خصم لزبون دائم']);
        $this->at('2026-12-24 12:00');
        $this->actingAs($this->admin)->post(route('costing.expenses.store'), ['location_id' => $this->branch->id, 'amount' => 20, 'source' => 'owner',
            'expense_category_id' => ExpenseCategory::query()->where('code', 'FUEL')->value('id'), 'expense_date' => '2026-12-24'])->assertSessionHasNoErrors();
        $this->post(route('costing.expenses.store'), ['location_id' => $this->branch->id, 'amount' => 900, 'source' => 'owner',
            'expense_category_id' => ExpenseCategory::query()->where('code', 'SETUP-DECOR')->value('id'), 'expense_date' => '2026-12-24'])->assertSessionHasNoErrors();

        $report = $this->report();
        $this->assertSame([65.0, 2], [$report['sales']['total'], $report['sales']['invoices']]);
        $this->assertSame([[23, 35.0], [24, 30.0]], $report['days']->where('invoices', '>', 0)->map(fn (array $day): array => [(int) substr($day['date'], 8), $day['amount']])->values()->all());
        $this->assertSame([[23, 35.0], [1, 30.0]], $report['hours']->where('invoices', '>', 0)->map(fn (array $row): array => [$row['hour'], $row['amount']])->values()->all());
        $this->assertSame([['كاشير الصباح', 65.0]], $report['sellers']->map(fn (array $row): array => [$row['name'], $row['amount']])->all());
        $this->assertSame([5.0, 'كاشير الصباح'], [$report['given']['discounts'][0]['amount'], $report['given']['discounts'][0]['by']]);
        // Six dishes at 4, and the fuel; the decoration of the place is beside it.
        $this->assertSame([21.0, 900.0, 20.0], [(float) $report['profit']['books']['net'], $report['setup'], $report['expenses']->sum('amount')]);
        $this->assertSame([24.0, 65.0, null], [$report['usage']['cost'], $report['usage']['known'], $report['estimate']]);
        $this->assertSame(['الرواتب غير مسجّلة'], array_column($report['missing'], 'text'));
        $this->assertSame(65.0, $report['categories']->sum('amount'));
        $this->get(route('reports.month'))->assertSee('₪21')->assertSee('صافي الربح');
    }

    #[Test]
    public function half_a_cost_is_never_called_a_profit(): void
    {
        DB::table('inventories')->where('product_id', $this->dishes[1]->id)->update(['unit_cost' => 0]);
        $this->sale();
        $report = $this->report();
        $this->assertFalse($report['profit']['is_profit_reliable']);
        $this->assertNull($report['estimate']);
        $this->assertStringContainsString('₪15', $report['missing'][0]['text']);
        $this->get(route('reports.month'))->assertSee('غير معروف')->assertDontSee('تقديري');

        // Priced since then: the old sale still has no cost, so what it left is called an estimate.
        DB::table('inventories')->where('product_id', $this->dishes[1]->id)->update(['unit_cost' => 6]);
        $report = $this->report();
        $this->assertFalse($report['profit']['is_profit_reliable']);
        $this->assertSame(21.0, $report['estimate']);                       // 35 less 4, 4 and 6
        $this->get(route('reports.month'))->assertSee('تقديري');
    }

    #[Test]
    public function an_open_month_is_compared_with_the_same_days_of_the_one_before(): void
    {
        DB::table('financial_periods')->update(['start_date' => '2026-11-01']);
        $this->at('2026-11-20 12:00');
        $this->sale();
        $this->at('2026-11-28 12:00');
        $this->sale();
        $this->at('2026-12-24 12:00');
        $this->sale();
        $this->sale();
        $report = $this->report();
        $this->assertSame([35.0, 100, 24], [$report['before'], $report['change'], $report['days']->count()]);
        $november = $this->report(['month' => '2026-11']);
        $this->assertSame([70.0, 30, null], [$november['sales']['total'], $november['days']->count(), $november['change']]);
        $this->get(route('reports.month', ['month' => '2027-01']))->assertSessionHasErrors('month');
    }

    #[Test]
    public function profit_and_salaries_are_only_for_whoever_may_read_them(): void
    {
        $this->sale();
        $clerk = $this->person('موظف');
        $clerk->givePermissionTo(['reports.view', 'reports.export']);
        $this->actingAs($clerk)->get(route('reports.month'))->assertOk()->assertSee('₪35')->assertDontSee('صافي الربح')->assertDontSee('تكلفة المواد')->assertDontSee('المسجّل في الدفاتر');
        foreach (['xlsx', 'pdf', 'print'] as $format) {
            $this->get(route('reports.native.export', ['report' => 'month', 'format' => $format]))->assertOk();
        }
        $this->get(route('reports.native.export', ['report' => 'month', 'format' => 'print']))->assertDontSee('تكلفة المواد')->assertDontSee('صافي الربح');
        $this->actingAs($this->admin)->get(route('reports.native.export', ['report' => 'month', 'format' => 'print']))->assertSee('صافي الربح');
        $this->actingAs($this->person('بلا صلاحية'))->get(route('reports.month'))->assertForbidden();
    }
}
