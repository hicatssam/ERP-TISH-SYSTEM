<?php

namespace Tests\Feature\Reports;

use App\Models\Currency;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\FinancialPeriod;
use App\Models\Module;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Models\Product;
use App\Models\SystemSetting;
use App\Services\Finance\ExpenseWorkflowService;
use App\Services\Finance\GeneralLedgerIntegrationService;
use App\Services\ModuleService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** One month with everything that can happen to a sale: all pages must say the same about it. */
class EveryReportAgreesTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    private const DECEMBER = ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        foreach (['expenses', 'accounting', 'customers', 'sales_channels', 'payments', 'cash_sessions', 'financial', 'hr', 'payroll'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        SystemSetting::set('checkout_pos_arrangements', json_encode(['pay_now', 'pay_on_pickup', 'on_account']));
        foreach (['expenses.approve', 'expenses.approve_own', 'expenses.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (['restaurant_pos.payments.on_account', 'restaurant_pos.payments.credit', 'customers.view'] as $name) {
            Role::findByName('Cashier', 'web')->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function correct(Order $order, float $total, array $change): void
    {
        $open = $this->actingAs($this->admin)->getJson(route('restaurant.pos.orders.correction', $order))->assertOk()->json();
        $this->postJson(route('restaurant.pos.orders.correction.store', $order), $change + ['key' => (string) Str::uuid(),
            'revision' => $open['revision'], 'expected_total' => $total, 'restock' => true, 'reason' => 'خطأ في الفاتورة'])->assertOk();
    }

    private function december(): void
    {
        $this->at('2026-12-01 00:30');
        $this->sale();                                                      // still November on the server's clock
        $this->at('2026-12-05 12:00');
        $order = $this->sale();                                             // recorded as cash, really through the bank
        $this->correct($order, 35, ['items' => [], 'payments' => [['id' => $order->payments()->sole()->id, 'via' => $this->bank->id.':0']]]);
        $this->sale(['discount_type' => 'fixed', 'discount_value' => 5, 'discount_reason' => 'زبون دائم']);
        $this->sale(['payment_arrangement' => 'complimentary', 'complimentary_reason' => 'ضيافة', 'payment_method_id' => null]);
        $this->at('2026-12-08 12:00');
        $order = $this->sale();                                             // cancelled, 35 given back
        $this->actingAs($this->cashier->fresh())->postJson(route('orders.cancel', $order), ['cancellation_reason' => 'غيّر رأيه', 'expected_refund' => 35,
            'refund_confirmed' => 1, 'refund_via' => [$order->payments()->sole()->id => $this->cash->id.':0'], 'stock_disposition' => 'waste'])->assertOk();
        $this->at('2026-12-09 12:00');
        $order = $this->sale();                                             // one dish too many, 10 given back
        $this->correct($order, 25, ['items' => [['id' => $order->items()->orderBy('id')->first()->id, 'quantity' => 1]], 'settle_via' => $this->cash->id.':0']);
        $this->at('2026-12-11 12:00');
        $customer = Customer::query()->create(['name' => 'أبو محمد', 'phone' => '0599000000', 'is_active' => true, 'scope' => Customer::SCOPE_GLOBAL, 'allow_credit' => true, 'credit_limit' => 1000]);
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), ['payment_arrangement' => 'on_account', 'customer_id' => $customer->id,
            'pos_request_token' => (string) Str::uuid(), 'pos_action' => 'bill_payment', 'location_id' => $this->branch->id, 'service_type' => 'takeaway',
            'items' => [['product_id' => $this->dishes[0]->id, 'quantity' => 4]]])->assertSuccessful();
        $this->at('2026-12-12 12:00');
        $this->actingAs($this->admin)->post(route('customers.account-payments.store', $customer), ['amount' => 25, 'payment_method_id' => $this->cash->id,
            'location_id' => $this->branch->id, 'allocation_mode' => 'automatic'])->assertSessionHasNoErrors();
        $this->at('2026-12-13 12:00');
        $order = $this->sale();
        $this->at('2026-12-14 12:00');                                      // it was 30, found out the next day
        app(PaymentService::class)->correct($order->payments()->sole(), 30, 'المبلغ 30', $this->admin);
        $this->at('2026-12-31 23:30');
        $this->sale();
        $this->at('2027-01-01 00:30');
        $this->sale();                                                      // January here, December on the server's clock
        $this->at('2026-12-31 23:50');
        $this->actingAs($this->admin);
    }

    /** @return array<string, float> */
    private function summary(string $type, array $days = self::DECEMBER): array
    {
        return array_map(fn ($value): float => (float) str_replace(',', '', (string) $value),
            $this->get(route('reports.show', ['type' => $type, 'location_id' => $this->branch->id] + $days))->assertOk()->viewData('summary'));
    }

    /** @return list<list<mixed>> */
    private function rows(string $type, array $days = self::DECEMBER): array
    {
        $page = $this->get(route('reports.show', ['type' => $type, 'location_id' => $this->branch->id] + $days))->assertOk();

        return collect($page->viewData('data')->items())->map(fn ($row): array => ($page->viewData('rowFormatter'))($row))->all();
    }

    #[Test]
    public function sales_and_money_are_the_same_on_every_page(): void
    {
        $this->december();
        [$sales, $received, $returned, $net] = [235.0, 260.0, 45.0, 215.0]; // 35 + 35 + 30 + 0 + 25 + 40 + 35 + 35 sold

        foreach (['daily-sales', 'monthly-sales', 'branch-sales', 'invoices', 'product-sales'] as $type) {
            $this->assertSame($sales, $this->summary($type)['إجمالي المبيعات ₪'], $type);
        }
        $this->assertSame(20.0, $this->summary('daily-sales')['إجمالي المتبقي ₪']);
        foreach (['payments', 'collections', 'payment-method-sales'] as $type) {
            $this->assertSame(['المقبوض ₪' => $received, 'المرتجع للزبائن ₪' => $returned, 'الصافي ₪' => $net], $this->summary($type), $type);
        }
        // What was sold is what was received and what is still owed.
        $this->assertSame($sales, $net + 20.0);
        $this->assertSame([['نقدي', 7, '225', '45', '180'], ['بنك', 1, '35', '0', '35']], $this->rows('payment-method-sales'));
        $this->assertSame($net, (float) collect($this->rows('collections'))->sum(fn (array $row): float => (float) $row[2]));
        $this->assertContains(['أبو محمد', 'دفعة على الحساب', '25', 'نقدي'], array_map(fn (array $row): array => array_slice($row, 0, 4), $this->rows('collections')));

        // Dishes: the free ones bring nothing, and the discount is taken off the dishes it was given on.
        $this->assertSame([['Dish 10', '17', '147.14', '2'], ['Dish 15', '7', '87.86', '1']],
            array_map(fn (array $row): array => [$row[0], $row[1], $row[2], $row[3]], $this->rows('product-sales')));

        $board = $this->get(route('financial.dashboard', ['location_id' => $this->branch->id]))->assertOk()->viewData('data');
        $this->assertEquals([$sales, $received, $returned, $net, 20.0],
            [$board['netSales'], $board['collections'], $board['refunds'], $board['netCollections'], $board['outstanding']]);
        $home = $this->get(route('dashboard'))->assertOk()->assertSee('المقبوض هذا الشهر بعد المرتجعات')->viewData('stats');
        $this->assertEquals([$sales, $received, $net], [$home['net_sales_month'], $home['collections_month'], $home['net_collections_month']]);

        $days = collect(range(1, 31))->map(fn (int $day): array => $this->get(route('reports.day',
            ['date' => sprintf('2026-12-%02d', $day), 'location_id' => $this->branch->id]))->assertOk()->viewData('day'));
        $this->assertEquals([$sales, $returned, $net], [round($days->sum('sales.total'), 2), $days->sum('returned'),
            round($days->sum(fn (array $day): float => (float) $day['money']->sum('amount')), 2)]);
    }

    #[Test]
    public function a_corrected_amount_belongs_to_the_day_it_was_corrected(): void
    {
        $this->december();
        $this->assertSame(35.0, $this->summary('payments', ['date_from' => '2026-12-13', 'date_to' => '2026-12-13'])['الصافي ₪']);
        $next = ['date_from' => '2026-12-14', 'date_to' => '2026-12-14'];
        $this->assertSame(-5.0, $this->summary('payments', $next)['الصافي ₪']);
        $this->assertSame([['-5', 'نقدي', 'فرق تصحيح المبلغ']], array_map(fn (array $row): array => [$row[3], $row[4], $row[5]], $this->rows('payments', $next)));
        // Moving a payment to its right method gives nothing back to the customer.
        $fifth = ['date_from' => '2026-12-05', 'date_to' => '2026-12-05'];
        $this->assertSame(['المقبوض ₪' => 65.0, 'المرتجع للزبائن ₪' => 0.0, 'الصافي ₪' => 65.0], $this->summary('payments', $fifth));
        $this->assertContains('نُقلت لطريقة دفع ثانية', array_column($this->rows('payments', $fifth), 5));
        foreach (['xlsx', 'pdf'] as $format) {
            foreach (['payments', 'collections', 'payment-method-sales', 'product-sales'] as $type) {
                $this->get(route('reports.export.'.$format, ['type' => $type] + self::DECEMBER))->assertOk();
            }
        }
    }

    #[Test]
    public function lists_filter_by_the_restaurant_day(): void
    {
        $this->at('2026-12-24 23:00');
        $this->sale();
        $this->at('2026-12-25 00:30');
        $this->sale();
        $this->at('2026-12-25 12:00');
        $this->sale();
        DB::table('orders')->update(['sales_channel_id' => DB::table('sales_channels')->value('id')]);
        $this->actingAs($this->admin);
        foreach (['2026-12-24' => 1, '2026-12-25' => 2] as $day => $count) {
            $days = ['date_from' => $day, 'date_to' => $day];
            $this->assertSame($count, $this->get(route('invoices.index', $days))->assertOk()->viewData('invoices')->total(), $day);
            $this->assertSame($count, $this->get(route('payments.index', $days))->assertOk()->viewData('payments')->total(), $day);
            $this->assertSame($count, $this->get(route('orders.index', $days))->assertOk()->viewData('orders')->total(), $day);
            $channels = $this->get(route('settings.sales-channels.report', $days + ['group_by' => 'daily']))->assertOk()->viewData('rows');
            $this->assertSame([$day], $channels->pluck('period')->all());
        }
        $rows = $this->get(route('settings.sales-channels.report', ['group_by' => 'daily']))->assertOk()->viewData('rows');
        $this->assertSame(['2026-12-25' => 2, '2026-12-24' => 1], $rows->pluck('orders_count', 'period')->map(fn ($count): int => (int) $count)->all());
    }

    #[Test]
    public function there_is_one_profit(): void
    {
        $this->at('2026-12-10 12:00');
        $this->sale();
        $expense = app(ExpenseWorkflowService::class);
        $gas = $expense->createDraft(['location_id' => $this->branch->id, 'expense_category_id' => ExpenseCategory::query()->create(['code' => 'GAS', 'name' => 'غاز', 'is_active' => true])->id,
            'payment_method_id' => $this->cash->id, 'amount' => 5, 'expense_date' => '2026-12-10', 'description' => 'جرة غاز'], $this->cashier);
        $expense->submit($gas, $this->cashier);
        $expense->approve($gas->fresh(), $this->admin);
        $expense->post($gas->fresh(), $this->admin);
        $this->actingAs($this->admin)->post(route('daily-cash.movements.store'), ['location_id' => $this->branch->id, 'date' => '2026-12-10', 'type' => 'other_income',
            'amount' => 3, 'reference' => 'R1', 'description' => 'بيع كرتون'])->assertSessionHasNoErrors();
        $ils = Currency::query()->where('code', 'ILS')->value('id');
        $month = PayrollPeriod::query()->create(['code' => 'P12', 'name' => 'Dec', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'status' => 'approved',
            'location_id' => $this->branch->id, 'created_by' => $this->admin->id]);
        $salary = PayrollItem::query()->create(['payroll_period_id' => $month->id, 'employee_id' => $this->cashier->employee_id, 'base_salary' => 100,
            'gross_salary' => 100, 'net_salary' => 100, 'payable_amount' => 100, 'status' => 'approved']);
        app(GeneralLedgerIntegrationService::class)->payrollPayment(PayrollPayment::query()->create(['document_number' => 'PP1', 'payroll_item_id' => $salary->id,
            'employee_id' => $this->cashier->employee_id, 'financial_period_id' => FinancialPeriod::query()->value('id'), 'location_id' => $this->branch->id,
            'currency_id' => $ils, 'amount' => 100, 'exchange_rate' => 1, 'base_amount' => 100, 'status' => 'posted', 'payment_method_id' => $this->cash->id,
            'paid_at' => now(), 'created_by' => $this->admin->id]), $this->admin);

        $this->at('2026-12-31 23:00');
        // 35 sold and 3 more, less 12 for the dishes, 5 of gas and 100 of salary.
        $page = $this->actingAs($this->admin)->get(route('costing.profitability', self::DECEMBER))->assertOk()
            ->assertSee('نفس رقم قائمة الدخل')->assertSee('79.00')->assertDontSee('المبيعات المسجّلة بالدفاتر');
        $books = $page->viewData('summary')['books'];
        $this->assertSame([38.0, 12.0, 105.0, -79.0], [(float) $books['revenue'], $books['cost'], $books['other'], (float) $books['net']]);
        $statement = $this->get(route('accounting.books.statements', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()
            ->assertDontSee('بلا كلفة مسجّلة')->viewData('report');
        $this->assertSame(-7900, $statement['income']['net']);

        // Whoever may not read the books sees the same profit, without what salaries cost.
        $viewer = $this->person('محاسب الأصناف');
        $viewer->givePermissionTo(Permission::findOrCreate('costing.view', 'web'));
        $lines = $this->actingAs($viewer)->get(route('costing.profitability', self::DECEMBER))->assertOk()->viewData('summary')['books'];
        $this->assertSame(-79.0, (float) $lines['net']);
        $this->assertSame(['مصروفات ورواتب' => -105.0], $lines['lines']->whereIn('code', ['6000', '6100'])->pluck('amount', 'name')->all());

        // A sale the books do not know is said, not hidden.
        DB::table('invoices')->update(['total_amount' => 40]);
        $this->actingAs($this->admin)->get(route('costing.profitability', self::DECEMBER))->assertOk()->assertSee('مبيعات الفواتير أكثر من المبيعات المسجّلة بالدفاتر بـ ₪5.00');

        // A dish without a cost makes the profit look better than it is, and both pages say so.
        OrderItem::query()->orderBy('id')->first()->update(['cost_snapshotted_at' => null]);
        $this->actingAs($this->admin)->get(route('costing.profitability', self::DECEMBER))->assertOk()
            ->assertSee('غير معروف، الكلفة ناقصة')->assertDontSee('79.00')->assertDontSee('نفس رقم قائمة الدخل');
        $this->get(route('accounting.books.statements', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()
            ->assertSee('بلا كلفة مسجّلة')->assertSee('غير معروف، الكلفة ناقصة')->assertDontSee('صافي نتيجة الفترة');
    }

    private function costInBooks(): float
    {
        return round((float) DB::table('accounting_journal_lines as line')->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->where('account.code', '5000')->sum(DB::raw('line.debit - line.credit')), 2);
    }

    #[Test]
    public function the_books_hold_every_known_cost_even_when_a_dish_of_the_order_has_none(): void
    {
        DB::table('inventories')->where('product_id', $this->dishes[1]->id)->update(['unit_cost' => 0]);
        $this->at('2026-12-10 12:00');
        $order = $this->sale();                                             // two dishes at 4, one without a cost
        $this->assertSame(8.0, $this->costInBooks());

        $page = $this->actingAs($this->admin)->get(route('costing.profitability', self::DECEMBER))->assertOk()
            ->assertSee('غير معروف، الكلفة ناقصة')->assertDontSee('غير مسجّلة بالدفاتر');
        // The statement takes no coming day, so the link stops at today.
        $page->assertSee(route('accounting.books.statements', ['from' => '2026-12-01', 'to' => '2026-12-10']));
        $this->assertSame([8.0, 8.0], [(float) $page->viewData('summary')['cogs'], (float) $page->viewData('summary')['books']['cost']]);

        // Correcting the order moves only the cost that is known, and cancelling it takes exactly that back.
        $this->correct($order, 25, ['items' => [['id' => $order->items()->orderBy('id')->first()->id, 'quantity' => 1]], 'settle_via' => $this->cash->id.':0']);
        $this->assertSame(4.0, $this->costInBooks());
        $second = $this->sale();
        $this->assertSame(12.0, $this->costInBooks());
        $this->actingAs($this->cashier->fresh())->postJson(route('orders.cancel', $second), ['cancellation_reason' => 'غيّر رأيه', 'expected_refund' => 35,
            'refund_confirmed' => 1, 'refund_via' => [$second->payments()->sole()->id => $this->cash->id.':0'], 'stock_disposition' => 'waste'])->assertOk();
        $this->assertSame(4.0, $this->costInBooks());
    }

    #[Test]
    public function a_known_cost_that_missed_the_books_is_posted_once_from_the_profit_page(): void
    {
        $this->at('2026-12-10 12:00');
        $this->sale();
        $this->sale();
        $journals = DB::table('accounting_journals')->where('source_type', 'order_costs');
        DB::table('accounting_journal_lines')->whereIn('accounting_journal_id', (clone $journals)->pluck('id'))->delete();
        $journals->delete();                                                // as orders were left before
        $this->at('2026-12-20 12:00');
        $this->actingAs($this->admin)->get(route('costing.profitability', self::DECEMBER))->assertOk()->assertSee('₪24.00 معروفة، لكنها غير مسجّلة بالدفاتر');

        $viewer = $this->person('محاسب الأصناف');
        $viewer->givePermissionTo(Permission::findOrCreate('costing.view', 'web'));
        $this->actingAs($viewer)->post(route('costing.post-costs'), self::DECEMBER)->assertForbidden();
        $this->assertSame(0.0, $this->costInBooks());

        $this->actingAs($this->admin)->post(route('costing.post-costs'), self::DECEMBER)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('costing.post-costs'), self::DECEMBER)->assertRedirect();
        $this->assertSame(24.0, $this->costInBooks());
        $this->assertSame(['2026-12-10'], DB::table('accounting_journals')->where('source_type', 'order_costs')->pluck('entry_date')->map(fn ($day) => substr($day, 0, 10))->unique()->values()->all());
        $this->get(route('costing.profitability', self::DECEMBER))->assertOk()->assertDontSee('غير مسجّلة بالدفاتر')->assertSee('نفس رقم قائمة الدخل');
    }

    #[Test]
    public function stock_reports_show_the_minimum_and_skip_what_nobody_follows(): void
    {
        DB::table('location_products')->where('product_id', $this->dishes[0]->id)->update(['minimum_stock_level' => 50]);
        DB::table('location_products')->where('product_id', $this->dishes[1]->id)->update(['minimum_stock_level' => 0]);
        DB::table('inventories')->where('product_id', $this->dishes[1]->id)->update(['quantity' => 0]);
        $this->actingAs($this->admin);
        $this->assertEquals(50, collect($this->rows('inventory'))->firstWhere(0, 'Dish 10')[3]);
        $this->assertSame(['Dish 10'], array_column($this->rows('low-stock'), 0));
        $this->assertSame(1.0, $this->summary('low-stock')['منتجات منخفضة']);
    }

    #[Test]
    public function purchases_and_customer_statements_use_the_restaurant_day(): void
    {
        $this->at('2026-12-25 00:30');
        $oil = Product::create(['category_id' => $this->dishes[0]->category_id, 'name' => 'زيت', 'sku' => 'OIL', 'barcode' => 'OIL',
            'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true, 'unit' => 'kg']);
        $this->actingAs($this->admin)->post(route('procurement.receive.store'), ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'supplier_id' => null, 'new_supplier_name' => 'أبو خالد', 'items' => [['product_id' => $oil->id, 'quantity' => 1, 'unit_price' => 6]]])->assertSessionHasNoErrors();
        $customer = Customer::query()->create(['name' => 'أبو محمد', 'phone' => '0599000000', 'is_active' => true, 'scope' => Customer::SCOPE_GLOBAL]);
        $this->sale(['customer_id' => $customer->id]);
        $this->actingAs($this->admin);
        foreach (['2026-12-24' => 0, '2026-12-25' => 1] as $day => $count) {
            $report = $this->get(route('procurement.reports.index', ['from' => $day, 'to' => $day]))->assertOk();
            $this->assertCount($count, $report->viewData('receiptByLocation'), $day);
            $statement = $this->get(route('customers.statement', $customer).'?'.http_build_query(['date_from' => $day, 'date_to' => $day]))->assertOk();
            $this->assertCount($count * 2, $statement->viewData('statement')['rows'], $day); // the invoice and its payment
        }
        $this->get(route('procurement.dashboard'))->assertOk();
    }
}
