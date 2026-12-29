<?php

namespace Tests\Feature\Reports;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\FinancialPeriod;
use App\Models\Inventory;
use App\Models\KitchenStation;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Module;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantTable;
use App\Models\SalesChannel;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\DaySummaryNotification;
use App\Services\Finance\CashSessionService;
use App\Services\Finance\DailyCashReconciliationService;
use App\Services\Inventory\TishUsableStockService;
use App\Services\ModuleService;
use App\Services\Payments\PaymentService;
use App\Services\Reports\DaySummaryService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The day on one page: every figure must be the one its own report gives. */
class DaySummaryTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private User $admin;
    private User $cashier;
    private PaymentMethod $cash;
    private PaymentMethod $bank;
    /** @var array<int, Product> prices 10, 15 and 20; cost 4 each; 40 in stock */
    private array $dishes = [];

    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::set('timezone', 'Asia/Gaza');
        $this->at('2026-12-24 12:00');
        foreach (['dashboard', 'sales', 'finance', 'restaurant', 'reports', 'invoices', 'orders', 'inventory', 'procurement', 'costing',
            'restaurant_pos', 'restaurant_tables', 'chat', 'notifications', 'kitchen'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        Currency::query()->update(['is_base' => false]);
        Currency::query()->updateOrCreate(['code' => 'ILS'], ['name' => 'Shekel', 'name_ar' => 'شيكل', 'symbol' => '₪',
            'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->admin = $this->person('مدير المطعم');
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        FinancialPeriod::query()->delete();
        FinancialPeriod::query()->create(['name' => 'Years', 'year' => 2026, 'month' => 12, 'start_date' => '2025-01-01',
            'end_date' => '2027-12-31', 'status' => 'open', 'created_by' => $this->admin->id]);
        foreach (['payments.refund', 'payments.record', 'restaurant_pos.invoice.correct', 'invoices.view', 'invoices.cancel', 'reports.view',
            'orders.view', 'inventory.view', 'inventory.count', 'inventory.adjust', 'financial.cash.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $role = Role::findOrCreate('Cashier', 'web');
        foreach (['restaurant.view', 'restaurant_pos.use', 'orders.create', 'orders.update', 'payments.record', 'cash_sessions.manage',
            'restaurant_pos.orders.create', 'restaurant_pos.orders.confirm', 'restaurant_pos.kitchen.dispatch', 'restaurant_pos.kitchen.print', 'restaurant_pos.payments.cash', 'restaurant_pos.discount.fixed',
            'restaurant_pos.drafts.update', 'restaurant_pos.complimentary.create', 'restaurant_pos.hospitality.append_item',
            'orders.cancel', 'restaurant_pos.cancellation.confirmed', 'restaurant_pos.cancellation.waste', 'payments.refund'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->cashier = $this->person('كاشير الصباح');
        $this->cashier->assignRole($role);

        $category = Category::create(['name' => 'Food', 'name_ar' => 'طعام', 'is_active' => true]);
        foreach ([10, 15, 20] as $i => $price) {
            $dish = Product::create(['category_id' => $category->id, 'name' => "Dish $price", 'sku' => "D$i", 'barcode' => "D$i",
                'base_selling_price' => $price, 'is_active' => true]);
            RestaurantMenuItem::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'is_active' => true,
                'show_in_pos' => true, 'sort_order' => $i, 'inventory_mode' => 'product']);
            LocationProduct::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'is_available' => true]);
            Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'quantity' => 40, 'reserved_quantity' => 0, 'unit_cost' => 4]);
            $this->dishes[] = $dish;
        }
        KitchenStation::query()->create(['location_id' => $this->branch->id, 'name' => 'Main', 'code' => 'MAIN', 'is_default' => true, 'is_active' => true]);
        SalesChannel::query()->create(['name' => 'Counter', 'slug' => 'counter', 'type' => 'direct', 'is_active' => true]);
        $method = fn (string $name, string $type) => PaymentMethod::query()->create(['name' => $name, 'name_ar' => $name,
            'code' => Str::random(9), 'type' => $type, 'is_active' => true, 'requires_verification' => $type !== 'cash']);
        $this->cash = $method('نقدي', 'cash');
        $this->bank = $method('بنك', 'bank_transfer');
    }

    private function at(string $restaurantTime): void
    {
        $this->travelTo(CarbonImmutable::parse($restaurantTime, 'Asia/Gaza')->utc());
    }

    private function person(string $name, ?Location $branch = null): User
    {
        $employee = Employee::query()->create(['employee_number' => Str::random(8), 'full_name' => $name]);
        $employee->locations()->attach(($branch ?? $this->branch)->id, ['is_primary' => true]);

        return User::factory()->create(['employee_id' => $employee->id]);
    }

    /** Two of the first dish and one of the second: 35, paid in cash. */
    private function sale(array $with = []): Order
    {
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), $with + [
            'pos_request_token' => (string) Str::uuid(), 'pos_action' => 'bill_payment', 'location_id' => $this->branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pay_now', 'payment_method_id' => $this->cash->id, 'payment_received_confirmed' => 1,
            'items' => [['product_id' => $this->dishes[0]->id, 'quantity' => 2], ['product_id' => $this->dishes[1]->id, 'quantity' => 1]],
        ])->assertSuccessful();

        return Order::query()->latest('id')->firstOrFail();
    }

    private function correct(Order $order, float $total, array $change): void
    {
        $open = $this->actingAs($this->admin)->getJson(route('restaurant.pos.orders.correction', $order))->assertOk()->json();
        $this->postJson(route('restaurant.pos.orders.correction.store', $order), $change + ['key' => (string) Str::uuid(),
            'revision' => $open['revision'], 'expected_total' => $total, 'restock' => true, 'reason' => 'خطأ في الفاتورة'])->assertOk();
    }

    private function cancel(Order $order, string $reason, array $with = []): void
    {
        $this->actingAs($this->cashier->fresh())->postJson(route('orders.cancel', $order), $with + ['cancellation_reason' => $reason,
            'stock_disposition' => 'auto'])->assertOk()->assertJson(['status' => 'cancelled']);
    }

    /** @return array<string, mixed> */
    private function day(string $date = '2026-12-24'): array
    {
        return $this->actingAs($this->admin)->get(route('reports.day', ['date' => $date, 'location_id' => $this->branch->id]))
            ->assertOk()->viewData('day');
    }

    /** What the detailed reports say about the same day. */
    private function assertAgrees(array $day, string $date): void
    {
        $period = ['date_from' => $date, 'date_to' => $date, 'location_id' => $this->branch->id];
        $report = array_values($this->get(route('reports.show', ['type' => 'daily-sales'] + $period))->assertOk()->viewData('summary'));
        $number = fn ($value): float => (float) str_replace(',', '', (string) $value);
        $this->assertSame([$number($report[0]), $number($report[3]), $number($report[5])],
            [(float) $day['sales']['invoices'], $day['sales']['total'], $day['sales']['remaining']]);
        $drawer = app(DailyCashReconciliationService::class)->forDay($this->branch->id, $date)['components'];
        $this->assertEqualsWithDelta($drawer['sales'] + $drawer['customer_receipts'] - $drawer['refunds'],
            (float) $day['money']->where('name', 'نقدي')->sum('amount'), 0.001);
    }

    /** @return list<array{0:string, 1:float, 2:?string, 3:?string}> */
    private function rows(Collection $rows): array
    {
        return $rows->map(fn (array $row): array => [$row['title'], $row['amount'], $row['reason'], $row['by']])->all();
    }

    #[Test]
    public function the_day_of_the_cashier_agrees_with_every_report_of_it(): void
    {
        $this->at('2026-12-17 11:00');
        $this->sale();
        $this->at('2026-12-17 20:00');
        $this->sale();

        $this->at('2026-12-24 12:00');
        $shift = app(CashSessionService::class)->open($this->cashier, $this->cashier->employee, $this->branch->id, 100);
        $first = $this->sale();
        $discount = $this->sale(['discount_type' => 'fixed', 'discount_value' => 5, 'discount_reason' => 'زبون دائم']);
        $free = $this->sale(['payment_arrangement' => 'complimentary', 'complimentary_reason' => 'ضيافة صاحب المطعم', 'payment_method_id' => null]);
        // Paid by bank but recorded as cash, with one dish too many: the drawer gives its 10 back.
        $wrong = $this->sale();
        $this->correct($wrong, 25, ['items' => [['id' => $wrong->items()->orderBy('id')->first()->id, 'quantity' => 1]],
            'payments' => [['id' => $wrong->payments()->sole()->id, 'via' => $this->bank->id.':0']], 'settle_via' => $this->cash->id.':0']);
        $table = RestaurantTable::query()->create(['location_id' => $this->branch->id, 'code' => 'T1', 'name' => 'طاولة 1', 'capacity' => 4, 'is_active' => true]);
        $unpaid = $this->sale(['pos_action' => 'kot_print', 'payment_arrangement' => 'pay_on_pickup', 'payment_method_id' => null,
            'service_type' => 'dine_in', 'restaurant_table_id' => $table->id, 'guest_count' => 2]);
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.hospitality', $unpaid), ['mode' => 'append_item',
            'operation_token' => (string) Str::uuid(), 'reason' => 'اعتذار عن التأخير', 'expected_total_cents' => 3500,
            'item' => ['product_id' => $this->dishes[2]->id, 'quantity' => 1]])->assertSuccessful();
        $paid = $this->sale();
        $this->cancel($paid, 'الزبون غيّر رأيه', ['expected_refund' => 35, 'refund_confirmed' => 1,
            'refund_via' => [$paid->payments()->sole()->id => $this->cash->id.':0'], 'stock_disposition' => 'waste']);

        $day = $this->day();
        $this->get(route('reports.day'))->assertSee('أعلى 257% من نفس الوقت الأسبوع الماضي');
        $this->assertAgrees($day, '2026-12-24');
        // 35 + 30 + 0 + 25 + 35 still to be paid. The cancelled one is out.
        $this->assertEquals(['invoices' => 5, 'total' => 125.0, 'remaining' => 35.0, 'average' => 31.25], $day['sales']);
        // At noon it is compared with the first sale of the last Thursday only.
        $this->assertSame(257, $day['change']);
        $this->assertEquals([['name' => 'نقدي', 'amount' => 55.0], ['name' => 'بنك', 'amount' => 35.0]], $day['money']->all());
        // The method that was corrected gave nothing back.
        $this->assertSame(45.0, $day['returned']);
        $this->assertSame([[$discount->order_number, 5.0, 'زبون دائم', 'كاشير الصباح']], $this->rows($day['discounts']));
        $this->assertSame([[$free->order_number, 35.0, 'ضيافة صاحب المطعم', 'كاشير الصباح'],
            [$unpaid->order_number, 20.0, 'اعتذار عن التأخير', 'كاشير الصباح']], $this->rows($day['free']));
        $this->assertSame([[$paid->order_number, 35.0, 'الزبون غيّر رأيه', 'كاشير الصباح']], $this->rows($day['cancelled']));
        $this->assertSame([['Dish 10 — '.$wrong->order_number, 10.0, 'خطأ في الفاتورة', 'مدير المطعم']], $this->rows($day['removed']));
        // Its three dishes were made and thrown away.
        $this->assertSame(12.0, $day['waste']->sum('amount'));
        $this->assertStringContainsString($paid->order_number, $day['waste'][0]['reason']);

        // Three are missing from the drawer, and what is sold after midnight belongs to the next day.
        app(CashSessionService::class)->close($this->cashier->fresh(), $shift, ['actual_cash' => 100 + 55 - 3,
            'acknowledge_pending_orders' => true, 'closing_note' => 'ناقص فكة']);
        $this->at('2026-12-25 00:30');
        $this->sale();
        $this->sale();
        $day = $this->day();
        $this->assertSame(125.0, $day['sales']['total']);
        $this->assertSame(79, $day['change'], 'a finished day is compared with a whole day');
        $this->assertSame([['name' => 'كاشير الصباح', 'amount' => -3.0, 'note' => 'ناقص فكة']], $day['shifts']->all());
        $this->assertAgrees($day, '2026-12-24');
        $next = $this->day('2026-12-25');
        $this->assertSame([70.0, 2, null], [$next['sales']['total'], $next['sales']['invoices'], $next['change']]);
        $this->assertAgrees($next, '2026-12-25');
        $this->assertCount(0, $next['cancelled']);

        // A payment written five too high: yesterday keeps what it counted, today takes the difference.
        app(PaymentService::class)->correct($first->payments()->sole(), 30, 'المبلغ 30', $this->admin);
        foreach (['2026-12-24' => 55.0, '2026-12-25' => 65.0] as $date => $cash) {
            $day = $this->day($date);
            $this->assertSame($cash, $day['money']->firstWhere('name', 'نقدي')['amount']);
            $this->assertAgrees($day, $date);
        }
        // A payment method and a cashier who are gone since keep their names.
        $this->bank->delete();
        $this->cashier->employee->delete();
        $day = $this->day();
        $this->assertSame(35.0, $day['money']->firstWhere('name', 'بنك')['amount']);
        $this->assertSame(['كاشير الصباح', 'كاشير الصباح'], [$day['shifts'][0]['name'], $day['discounts'][0]['by']]);
    }

    private function material(string $name, string $unit = 'kg'): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);

        return Product::create(['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => 'M'.Str::random(6), 'barcode' => Str::random(9),
            'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true, 'unit' => $unit]);
    }

    private function countStock(Product $material, float $actual, ?float $cost = null): void
    {
        $stock = app(TishUsableStockService::class)->inspect($this->branch->id, $material->id);
        $this->actingAs($this->admin)->postJson(route('inventory.entry.store'), ['location_id' => $this->branch->id, 'items' => [[
            'product_id' => $material->id, 'actual_quantity' => $actual, 'unit_cost' => $cost,
            'seen_quantity' => $stock['on_hand'], 'seen_pending' => $stock['pending_pos_consumption']]]])->assertOk();
    }

    private function buy(Product $material, float $price): void
    {
        $supplier = Supplier::query()->where('name', 'أبو خالد')->value('id');
        $this->actingAs($this->admin)->post(route('procurement.receive.store'), ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'supplier_id' => $supplier, 'new_supplier_name' => $supplier ? null : 'أبو خالد',
            'items' => [['product_id' => $material->id, 'quantity' => 1, 'unit_price' => $price]]])->assertSessionHasNoErrors();
    }

    #[Test]
    public function the_materials_of_the_day_show_what_was_lost_and_what_went_up(): void
    {
        $this->at('2026-12-20 10:00');
        [$meat, $bread, $oil] = [$this->material('لحم'), $this->material('خبز', 'piece'), $this->material('زيت')];
        $this->countStock($meat, 10, 5);
        $this->countStock($bread, 10, 2);
        $this->buy($oil, 40);

        $this->at('2026-12-24 15:00');
        $this->actingAs($this->admin)->postJson(route('inventory.adjust'), ['location_id' => $this->branch->id, 'product_id' => $meat->id,
            'quantity' => 2, 'reason' => 'waste', 'token' => (string) Str::uuid()])->assertOk();
        // Three were sold while the stock could not be deducted.
        $sold = $this->sale(['items' => [['product_id' => $this->dishes[0]->id, 'quantity' => 1]]]);
        DB::table('order_inventory_consumptions')->insert(['order_id' => $sold->id, 'order_item_id' => $sold->items()->sole()->id,
            'location_id' => $this->branch->id, 'sold_product_id' => $this->dishes[0]->id, 'stock_product_id' => $meat->id, 'source' => 'recipe',
            'inventory_mode' => 'pos_deferred', 'order_quantity' => 1, 'consumed_quantity' => 3, 'unit_cost_snapshot' => 0, 'total_cost_snapshot' => 0,
            'revision' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $sold->update(['status' => 'completed']);
        $this->countStock($meat, 4);
        $this->countStock($bread, 12);
        $this->buy($oil, 45);
        $day = $this->day();

        $this->assertSame([['لحم', 10.0, 'هدر · 2 كغ', 'مدير المطعم']], $this->rows($day['waste']));
        // Eight were left and three of them sold, so one is missing, not four.
        $this->assertSame([['لحم', -1.0, 'كغ', -5.0], ['خبز', 2.0, 'قطعة', 4.0]],
            $day['counts']['differences']->map(fn (array $row): array => array_values(array_replace(['title' => 0, 'quantity' => 0, 'unit' => 0, 'amount' => 0], $row)))->all());
        $this->assertSame([2, 3, 2], [$day['counts']['done'], $day['counts']['asked'], $day['counts']['counted']]);
        $this->assertSame([['زيت', 'أصبح ₪45 للكغ بدل ₪40، أغلى 12.5%', 'أبو خالد']], $day['dearer']->map(fn (array $row): array => array_values($row))->all());
        // Its links open the same movements.
        $page = fn (string $group) => $this->get(route('inventory.movements', ['group' => $group, 'date_from' => '2026-12-24', 'date_to' => '2026-12-24',
            'location_id' => $this->branch->id]))->assertOk();
        $page('waste')->assertSee('لحم');
        $notice = app(DaySummaryService::class)->notice($this->branch->id, '2026-12-24');
        $this->assertStringContainsString('هدر وتلف: ₪10. نقص الجرد: ₪5. ارتفع سعرها: زيت.', $notice['message']);

        $meat->delete();
        $this->assertSame('لحم', $this->day()['waste'][0]['title']);

        // The day before had none of it, though the stock was already there.
        $before = $this->day('2026-12-23');
        $this->assertSame([0, 0, 0, 0], [$before['waste']->count(), $before['dearer']->count(), $before['counts']['counted'], $before['counts']['differences']->count()]);
        $this->assertNull(app(DaySummaryService::class)->notice($this->branch->id, '2026-12-23'));
    }

    #[Test]
    public function only_whoever_reads_reports_opens_it_and_only_for_their_branch(): void
    {
        $other = Location::create(['name' => 'Second', 'code' => 'SC', 'type' => 'branch', 'is_active' => true]);
        $manager = $this->person('مدير الفرع');
        $url = fn (array $with = []): string => route('reports.day', $with);
        $this->actingAs($manager)->get($url())->assertForbidden();
        $manager->givePermissionTo('reports.view');
        $this->actingAs($manager->fresh())->get($url())->assertOk()->assertViewHas('location', fn ($location): bool => $location->is($this->branch));
        $this->get($url(['location_id' => $other->id]))->assertForbidden();
        $this->get($url(['date' => '2026-12-25']))->assertSessionHasErrors('date');
        $this->get($url(['date' => 'yesterday']))->assertSessionHasErrors('date');
        $this->actingAs($this->admin)->get($url(['location_id' => $other->id]))->assertOk()->assertViewHas('location', fn ($location): bool => $location->is($other));

        // A cashier stays in the cashier's workspace, even with the permission.
        Role::findByName('Cashier', 'web')->givePermissionTo('reports.view');
        $this->assertNotSame(200, $this->actingAs($this->cashier->fresh())->get($url())->status());
    }

    #[Test]
    public function the_managers_are_told_once_after_the_day_ends(): void
    {
        $other = Location::create(['name' => 'Second', 'code' => 'SC', 'type' => 'branch', 'is_active' => true]);
        [$manager, $elsewhere, $left, $worker] = [$this->person('مدير الفرع'), $this->person('مدير الثاني', $other), $this->person('ترك العمل'), $this->person('عامل')];
        foreach ([$manager, $elsewhere, $left] as $person) {
            $person->givePermissionTo('reports.view');
        }
        $manager->givePermissionTo(Permission::findOrCreate('dashboard.view', 'web'));
        $left->update(['is_active' => false]);
        Role::findByName('Cashier', 'web')->givePermissionTo('reports.view');
        $told = fn (User $user): array => $user->notifications()->where('type', DaySummaryNotification::class)->get()->pluck('data.title')->all();
        $send = fn (array $with = []) => $this->artisan('reports:day-summary', $with)->assertSuccessful()->run();

        $this->sale();
        // The server is already on its next hour, but the restaurant's day is not over.
        $this->at('2026-12-24 23:50');
        $send();
        $this->assertSame([], $told($this->admin));
        $this->assertTrue(collect(app(Schedule::class)->events())->contains(fn ($event): bool => str_contains((string) $event->command, 'reports:day-summary')));
        $this->at('2026-12-25 00:10');
        $send();
        $this->at('2026-12-25 01:10');
        $send();
        $title = ['ملخص الخميس 24/12 — Main: مبيعات ₪35'];
        $this->assertSame([$title, $title, [], [], [], []], array_map($told, [$this->admin, $manager, $elsewhere, $left, $worker, $this->cashier]));

        // It waits on the first page until its day has been read.
        $link = 'class="card" href="'.e(route('reports.day', ['date' => '2026-12-24', 'location_id' => $this->branch->id], false)).'"';
        $home = fn (User $user): bool => str_contains($this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->getContent(), $link);
        $this->assertTrue($home($this->admin));
        $this->day('2026-12-23');
        $this->assertTrue($home($this->admin));
        $this->day('2026-12-24');
        $this->assertFalse($home($this->admin));
        $this->assertTrue($home($manager));

        // Clearing the bell does not bring it back.
        $this->actingAs($this->admin)->deleteJson(route('notifications.destroy-read'))->assertOk();
        $send();
        $this->assertSame([], $told($this->admin));

        // A day off is not news, and naming a day sends it again.
        $this->at('2026-12-26 00:10');
        $send();
        $this->assertSame([], $told($this->admin));
        $send(['--date' => '2026-12-24']);
        $this->assertSame($title, $told($this->admin));
    }
}
