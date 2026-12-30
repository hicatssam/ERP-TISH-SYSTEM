<?php

namespace Tests\Feature\Restaurant;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\FinancialPeriod;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Refund;
use App\Models\RestaurantMenuItem;
use App\Models\SalesChannel;
use App\Models\User;
use App\Services\Finance\CashSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class PaidInvoiceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private User $cashier;
    private User $admin;
    private PaymentMethod $cash;
    private PaymentMethod $bank;
    private SalesChannel $channel;
    /** @var array<int, Product> prices 10, 15 and 20; cost 4 each; 40 in stock */
    private array $products = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(9, 0));
        $this->withoutMiddleware(EnsureModuleEnabled::class);
        \App\Models\Module::query()->updateOrCreate(['code' => 'costing'], ['name' => 'Costing', 'type' => 'optional', 'is_active' => true]);
        app(\App\Services\ModuleService::class)->invalidate();
        Currency::query()->firstOrCreate(['code' => 'ILS'], ['name' => 'Shekel', 'is_base' => true, 'is_active' => true]);
        $this->branch = Location::query()->create(['name' => 'Branch', 'code' => 'COR-'.Str::random(6), 'type' => 'branch', 'is_active' => true]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        foreach (['payments.refund', 'payments.record', 'restaurant_pos.invoice.correct', 'invoices.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $role = Role::findOrCreate('Cashier', 'web');
        foreach (['restaurant.view', 'restaurant_pos.use', 'orders.create', 'payments.record', 'cash_sessions.manage',
            'restaurant_pos.orders.create', 'restaurant_pos.orders.confirm', 'restaurant_pos.payments.cash',
            'restaurant_pos.payments.electronic', 'restaurant_pos.receipts.search', 'restaurant_pos.invoice.print',
            'restaurant_pos.discount.fixed'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->cashier = $this->employee('كاشير الصباح');
        $this->cashier->assignRole($role);
        FinancialPeriod::query()->firstOrCreate(['year' => now()->year, 'month' => now()->month], [
            'name' => 'Now', 'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(), 'status' => 'open', 'opened_by' => $this->admin->id, 'opened_at' => now(),
        ]);

        $category = Category::query()->create(['name' => 'Food', 'name_ar' => 'طعام', 'is_active' => true]);
        foreach ([10, 15, 20] as $i => $price) {
            $product = Product::query()->create(['category_id' => $category->id, 'name' => "Item $price", 'sku' => 'C'.$i.Str::random(5),
                'barcode' => 'C'.$i.Str::random(8), 'base_selling_price' => $price, 'is_active' => true]);
            RestaurantMenuItem::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'is_active' => true,
                'show_in_pos' => true, 'sort_order' => $i, 'inventory_mode' => 'product']);
            LocationProduct::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'is_available' => true]);
            Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'quantity' => 40, 'reserved_quantity' => 0, 'unit_cost' => 4]);
            $this->products[] = $product;
        }
        $this->channel = SalesChannel::query()->create(['name' => 'Counter', 'slug' => 'counter-'.Str::random(5), 'type' => 'direct', 'is_active' => true]);
        $method = fn (string $name, string $type) => PaymentMethod::query()->create(['name' => $name, 'name_ar' => $name,
            'code' => Str::random(9), 'type' => $type, 'is_active' => true, 'requires_verification' => $type !== 'cash']);
        $this->cash = $method('نقدي', 'cash');
        $this->bank = $method('بنك', 'bank_transfer');
    }

    private function employee(string $name): User
    {
        $employee = Employee::query()->create(['employee_number' => Str::random(8), 'full_name' => $name]);
        $employee->locations()->attach($this->branch->id, ['is_primary' => true]);

        return User::factory()->create(['employee_id' => $employee->id]);
    }

    private function shift(User $cashier, float $opening = 100): CashSession
    {
        return app(CashSessionService::class)->open($cashier, $cashier->employee, $this->branch->id, $opening);
    }

    /** Two of the first item and one of the second: 35, paid in cash. */
    private function sale(array $extra = []): Order
    {
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), $extra + [
            'pos_request_token' => (string) Str::uuid(), 'pos_action' => 'bill_payment', 'location_id' => $this->branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pay_now', 'payment_method_id' => $this->cash->id,
            'payment_received_confirmed' => 1, 'sales_channel_id' => $this->channel->id,
            'items' => [['product_id' => $this->products[0]->id, 'quantity' => 2], ['product_id' => $this->products[1]->id, 'quantity' => 1]],
        ])->assertSuccessful();
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertSame('confirmed', $order->statusValue());
        $this->assertGreaterThan(0, (float) $order->invoice->paid_amount);

        return $order;
    }

    private function open(Order $order): array
    {
        return $this->actingAs($this->admin)->getJson(route('restaurant.pos.orders.correction', $order))->assertOk()->json();
    }

    private function payload(Order $order, float $total, array $change): array
    {
        return $change + ['key' => (string) Str::uuid(), 'revision' => $this->open($order)['revision'], 'expected_total' => $total,
            'restock' => true, 'reason' => 'خطأ في الفاتورة'];
    }

    private function send(Order $order, array $data)
    {
        return $this->actingAs($this->admin)->postJson(route('restaurant.pos.orders.correction.store', $order), $data);
    }

    private function via(PaymentMethod $method): string
    {
        return $method->id.':0';
    }

    private function stock(int $product): float
    {
        return (float) Inventory::query()->where('product_id', $this->products[$product]->id)->value('quantity');
    }

    /** Debit minus credit of an account, over the whole ledger. */
    private function balance(string $code): float
    {
        return round((float) DB::table('accounting_journal_lines as line')
            ->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->where('account.code', $code)->selectRaw('COALESCE(SUM(line.debit - line.credit), 0) as amount')->value('amount'), 2);
    }

    private function assertBooks(Order $order, float $total, float $cash, float $bank, float $cost): void
    {
        $order->refresh();
        $invoice = $order->invoice()->first();
        $this->assertEqualsWithDelta($total, (float) $order->total_amount, 0.001);
        $this->assertEqualsWithDelta($total, (float) $invoice->total_amount, 0.001);
        $this->assertEqualsWithDelta((float) $invoice->subtotal, (float) $invoice->items()->sum('line_total'), 0.001);
        $this->assertEqualsWithDelta($total - $cash - $bank, (float) $invoice->remaining_amount, 0.001);
        $this->assertSame($cash, $this->balance('1000'), 'cash');
        $this->assertSame($bank, $this->balance('1010'), 'bank');
        $this->assertSame(round($total - $cash - $bank, 2), $this->balance('1100'), 'receivable');
        $this->assertSame(-$total, $this->balance('4000'), 'sales');
        $this->assertSame($cost, $this->balance('5000'), 'cost');
        $this->assertSame(-$cost, $this->balance('1200'), 'stock value');
        $this->assertEqualsWithDelta(0, (float) DB::table('accounting_journal_lines')->selectRaw('SUM(debit - credit) as gap')->value('gap'), 0.001);
    }

    #[Test]
    public function the_permission_decides_who_sees_and_makes_the_correction(): void
    {
        $order = $this->sale();
        $url = route('restaurant.pos.orders.correction', $order);
        $list = fn () => $this->getJson(route('restaurant.pos.receipt-search', ['location_id' => $this->branch->id, 'state' => 'paid']))->assertOk()->json('orders.0');
        // The cashier role starts without it.
        $this->actingAs($this->cashier->fresh())->getJson($url)->assertForbidden();
        $this->postJson($url, [])->assertForbidden();
        $this->assertNull($list()['correct_url']);
        $this->get(route('restaurant.pos.index'))->assertOk()->assertDontSee('id="rbCorrect"', false);

        // The manager ticks it on the roles page, and can take it back.
        $role = Role::findByName('Cashier', 'web');
        $role->givePermissionTo('restaurant_pos.invoice.correct');
        $this->actingAs($this->cashier->fresh())->getJson($url)->assertOk();
        $this->assertSame($url, $list()['correct_url']);
        $this->get(route('restaurant.pos.index'))->assertOk()->assertSee('id="rbCorrect"', false);
        $role->revokePermissionTo('restaurant_pos.invoice.correct');
        $this->actingAs($this->cashier->fresh())->getJson($url)->assertForbidden();

        $this->actingAs($this->admin);
        $this->assertSame($url, $list()['correct_url']);
        $this->get(route('restaurant.pos.index', ['location_id' => $this->branch->id]))->assertOk()->assertSee('id="rbCorrect"', false);

        // A branch manager needs the permission, and only in their own branch.
        $manager = $this->employee('مدير الفرع');
        $manager->givePermissionTo('restaurant_pos.invoice.correct');
        foreach (['restaurant.view', 'restaurant_pos.use'] as $name) {
            $manager->givePermissionTo($name);
        }
        $this->actingAs($manager->fresh())->getJson($url)->assertOk();
        $other = Location::query()->create(['name' => 'Other', 'code' => 'OTH', 'type' => 'branch', 'is_active' => true]);
        $manager->employee->locations()->sync([$other->id => ['is_primary' => true]]);
        $this->actingAs($manager->fresh())->getJson($url)->assertForbidden();
        $this->assertBooks($order, 35, 35, 0, 12);
    }

    #[Test]
    public function a_permitted_cashier_stays_within_their_own_invoices_drawer_and_refund_rights(): void
    {
        $role = Role::findByName('Cashier', 'web');
        $role->givePermissionTo('restaurant_pos.invoice.correct');
        $this->shift($this->cashier);
        $order = $this->sale();
        $url = route('restaurant.pos.orders.correction', $order);

        // Another cashier who may not see this invoice may not correct it either.
        $other = $this->employee('كاشير المساء');
        $other->assignRole($role);
        $this->shift($other);
        $this->actingAs($other->fresh())->getJson($url)->assertUnprocessable();

        $open = $this->actingAs($this->cashier->fresh())->getJson($url)->assertOk()->json();
        $this->assertSame([$this->cashier->id], array_column($open['drawers'], 'id'));

        $first = $order->items()->orderBy('id')->first();
        $change = fn (): array => ['key' => (string) Str::uuid(), 'revision' => $open['revision'], 'expected_total' => 25,
            'restock' => true, 'reason' => 'خطأ في الفاتورة', 'items' => [['id' => $first->id, 'quantity' => 1]],
            'settle_via' => $this->via($this->cash)];
        // Money goes back only with the refund permission, and nothing is half saved.
        $this->postJson($url, $change())->assertForbidden();
        $this->assertBooks($order, 35, 35, 0, 12);
        $this->postJson($url, ['drawer' => $other->id] + $change())->assertStatus(422);
        $this->assertBooks($order, 35, 35, 0, 12);

        $role->givePermissionTo('payments.refund');
        $this->actingAs($this->cashier->fresh())->postJson($url, $change())->assertOk()->assertJson(['total' => 25, 'refunded' => 10]);
        $this->assertBooks($order, 25, 25, 0, 8);
    }

    #[Test]
    public function the_update_leaves_managers_as_they_are_and_starts_cashiers_without_it(): void
    {
        $manager = Role::findOrCreate('Branch Manager', 'web')->givePermissionTo('restaurant_pos.invoice.correct');
        $cashier = Role::findByName('Cashier', 'web')->givePermissionTo('restaurant_pos.invoice.correct');

        (require database_path('migrations/2026_12_30_120000_make_invoice_correction_a_role_permission.php'))->up();

        $this->assertTrue($manager->fresh()->hasPermissionTo('restaurant_pos.invoice.correct'));
        $this->assertFalse($cashier->fresh()->hasPermissionTo('restaurant_pos.invoice.correct'));
    }

    #[Test]
    public function a_quantity_entered_by_mistake_goes_back_to_stock_and_the_difference_to_the_customer(): void
    {
        $session = $this->shift($this->cashier);
        $order = $this->sale();
        $this->assertBooks($order, 35, 35, 0, 12);
        $first = $order->items()->orderBy('id')->first();
        $data = $this->payload($order, 25, ['items' => [['id' => $first->id, 'quantity' => 1]], 'settle_via' => $this->via($this->cash)]);

        // Looking at the new total changes nothing.
        $this->send($order, ['preview' => true] + $data)->assertOk()->assertJson(['total' => 25, 'give_back' => 10, 'short' => 0]);
        $this->assertBooks($order, 35, 35, 0, 12);
        $this->assertSame(38.0, $this->stock(0));

        $this->send($order, ['reason' => ''] + $data)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->send($order, ['expected_total' => 30] + $data)->assertUnprocessable();
        $this->assertBooks($order, 35, 35, 0, 12);

        $this->send($order, $data)->assertOk()->assertJson(['total' => 25, 'refunded' => 10, 'remaining' => 0]);
        // The same attempt after a lost answer, then an old window.
        $this->send($order, $data)->assertOk()->assertJson(['refunded' => 10]);
        $this->send($order, ['key' => (string) Str::uuid()] + $data)->assertUnprocessable();
        $this->assertBooks($order, 25, 25, 0, 8);
        $this->assertSame(39.0, $this->stock(0));
        $this->assertSame('paid', $order->fresh()->getRawOriginal('payment_status'));
        $this->assertSame(1, Refund::query()->count());

        $log = ActivityLog::query()->where('action', 'restaurant.invoice.corrected')->sole();
        $this->assertSame((int) $this->admin->id, (int) $log->user_id);
        $this->assertEquals([35, 25], [$log->old_values['total'], $log->new_values['total']]);
        $this->assertSame('خطأ في الفاتورة', $log->metadata['reason']);

        // The ten left the cashier's drawer, so the shift still balances.
        $closed = app(CashSessionService::class)->close($this->cashier->fresh(), $session,
            ['actual_cash' => 125, 'acknowledge_pending_orders' => true]);
        $this->assertEqualsWithDelta(0, (float) $closed->variance, 0.001);
    }

    #[Test]
    public function what_was_made_keeps_its_cost_and_a_later_correction_does_not_return_it(): void
    {
        $order = $this->sale(['items' => [['product_id' => $this->products[0]->id, 'quantity' => 3], ['product_id' => $this->products[1]->id, 'quantity' => 1]]]);
        $item = $order->items()->orderBy('id')->first();
        $lower = fn (float $quantity, float $total, bool $restock) => $this->send($order, $this->payload($order, $total, [
            'items' => [['id' => $item->id, 'quantity' => $quantity]], 'restock' => $restock, 'settle_via' => $this->via($this->cash),
        ]))->assertOk();
        $lower(2, 35, false);
        $this->assertBooks($order, 35, 35, 0, 16);
        $this->assertSame(37.0, $this->stock(0));
        $lower(1, 25, true);
        $this->assertBooks($order, 25, 25, 0, 12);
        $this->assertSame(38.0, $this->stock(0));
        // Taken off altogether: the one that was made is still used.
        $lower(0, 15, true);
        $this->assertBooks($order, 15, 15, 0, 8);
        $this->assertSame(39.0, $this->stock(0));
        $this->assertEquals([15], array_column($this->open($order)['items'], 'price'));
        $this->send($order, $this->payload($order, 0, ['items' => [['id' => $order->items()->latest('id')->first()->id, 'quantity' => 0]]]))->assertUnprocessable();
    }

    #[Test]
    public function an_item_is_replaced_and_the_shortfall_is_collected_or_stays_unpaid(): void
    {
        foreach (['collect', 'leave'] as $settle) {
            $order = $this->sale();
            [$cash, $sales, $stock] = [$this->balance('1000'), $this->balance('4000'), [$this->stock(1), $this->stock(2)]];
            $second = $order->items()->latest('id')->first();
            $change = ['items' => [['id' => $second->id, 'quantity' => 0]],
                'add' => [['product_id' => $this->products[2]->id, 'quantity' => 1]]];
            $this->send($order, $this->payload($order, 40, $change))->assertUnprocessable();
            $this->send($order, $this->payload($order, 40, $change + ['settle' => $settle, 'settle_via' => $this->via($this->cash)]))
                ->assertOk()->assertJson(['total' => 40, 'collected' => $settle === 'collect' ? 5 : 0, 'remaining' => $settle === 'collect' ? 0 : 5]);

            $order->refresh();
            $this->assertSame($settle === 'collect' ? 'paid' : 'partially_paid', $order->getRawOriginal('payment_status'));
            $this->assertEqualsWithDelta($settle === 'collect' ? 0 : 5, (float) $order->invoice->remaining_amount, 0.001);
            $this->assertSame(round($cash + ($settle === 'collect' ? 5 : 0), 2), $this->balance('1000'));
            $this->assertSame(round($sales - 5, 2), $this->balance('4000'));
            $this->assertSame([$stock[0] + 1, $stock[1] - 1], [$this->stock(1), $this->stock(2)]);
            $this->assertEqualsWithDelta(40, (float) $order->invoice->items()->where('quantity', '>', 0)->sum('line_total'), 0.001);
        }
        // What stayed unpaid waits with the other unpaid invoices.
        $this->assertSame(1, app(\App\Services\Restaurant\PosShiftService::class)->unpaid($this->branch)['count']);
    }

    #[Test]
    public function a_payment_recorded_as_cash_moves_to_the_bank_without_touching_the_sale(): void
    {
        $session = $this->shift($this->cashier);
        $order = $this->sale();
        $payment = $order->payments()->sole();
        $this->send($order, $this->payload($order, 35, ['payments' => [['id' => $payment->id, 'via' => $this->via($this->bank)]]]))
            ->assertOk()->assertJson(['total' => 35, 'refunded' => 0, 'remaining' => 0]);
        $this->assertBooks($order, 35, 0, 35, 12);
        $this->assertSame(['refunded', 'confirmed'], Payment::query()->orderBy('id')->get()->map->statusValue()->all());
        $this->assertSame('paid', $order->fresh()->getRawOriginal('payment_status'));

        // Nothing went back to the customer, so the list does not call it refunded.
        $row = $this->actingAs($this->admin)->getJson(route('restaurant.pos.receipt-search', ['location_id' => $this->branch->id, 'state' => 'paid']))->json('orders.0');
        $this->assertSame('paid', $row['state']);
        $this->assertSame([['name' => 'بنك', 'amount' => 35, 'pending' => false]], $row['payments']);
        $this->assertNull($order->invoice->fresh()->refundSummary()['state']);

        $closed = app(CashSessionService::class)->close($this->cashier->fresh(), $session, ['actual_cash' => 100, 'acknowledge_pending_orders' => true]);
        $this->assertEqualsWithDelta(0, (float) $closed->variance, 0.001);
    }

    #[Test]
    public function a_forgotten_discount_and_a_wrong_method_are_corrected_together(): void
    {
        $order = $this->sale();
        $this->send($order, $this->payload($order, 30, [
            'discount' => ['type' => 'fixed', 'value' => 5],
            'payments' => [['id' => $order->payments()->sole()->id, 'via' => $this->via($this->bank)]],
            'settle_via' => $this->via($this->cash),
        ]))->assertOk()->assertJson(['total' => 30, 'refunded' => 5]);
        // The bank received 35 and the drawer gave 5.
        $order->refresh();
        $this->assertSame([-5.0, 35.0, 0.0], [$this->balance('1000'), $this->balance('1010'), $this->balance('1100')]);
        $this->assertEqualsWithDelta(30, (float) $order->invoice->total_amount, 0.001);
        $this->assertEqualsWithDelta(5, (float) $order->invoice->discount_amount, 0.001);
        $this->assertEqualsWithDelta(30, (float) $order->items()->sum('net_revenue_snapshot'), 0.001);
        $this->assertSame(40.0 - 2, $this->stock(0));
    }

    #[Test]
    public function an_old_completed_invoice_is_corrected_today_and_its_closed_shift_stays(): void
    {
        $session = $this->shift($this->cashier);
        $order = $this->sale();
        $order->update(['status' => 'completed', 'completed_at' => now()]);
        $closed = app(CashSessionService::class)->close($this->cashier->fresh(), $session, ['actual_cash' => 135, 'acknowledge_pending_orders' => true]);
        $before = $closed->fresh()->getRawOriginal();
        $this->travel(1)->days();
        FinancialPeriod::query()->firstOrCreate(['year' => now()->year, 'month' => now()->month], [
            'name' => 'Next', 'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString(),
            'status' => 'open', 'opened_by' => $this->admin->id, 'opened_at' => now(),
        ]);

        $evening = $this->employee('كاشير اليوم');
        $evening->assignRole('Cashier');
        $today = $this->shift($evening, 50);
        $window = $this->open($order);
        $this->assertSame((int) $evening->id, $window['drawer']);
        $this->send($order, $this->payload($order, 45, ['add' => [['product_id' => $this->products[0]->id, 'quantity' => 1]],
            'settle' => 'collect', 'settle_via' => $this->via($this->cash)]))->assertOk();
        $this->assertBooks($order, 45, 45, 0, 16);
        $this->assertSame('completed', $order->fresh()->statusValue());
        $this->assertSame($before, $closed->fresh()->getRawOriginal());
        $dates = DB::table('sales_ledger_entries')->orderBy('id')->pluck('entry_date')->map(fn ($date) => substr($date, 0, 10));
        $this->assertSame(now()->toDateString(), $dates->last());
        $this->assertSame(now()->subDay()->toDateString(), $dates->first());
        $done = app(CashSessionService::class)->close($evening->fresh(), $today, ['actual_cash' => 60, 'acknowledge_pending_orders' => true]);
        $this->assertEqualsWithDelta(0, (float) $done->variance, 0.001);
    }

    #[Test]
    public function the_kitchen_drops_what_it_has_not_started_and_never_makes_what_was_only_unbilled(): void
    {
        \App\Models\Module::query()->updateOrCreate(['code' => 'kitchen'], ['name' => 'Kitchen', 'type' => 'industry', 'is_active' => true]);
        app(\App\Services\ModuleService::class)->invalidate();
        \App\Models\KitchenStation::query()->create(['location_id' => $this->branch->id, 'name' => 'Main', 'code' => 'MAIN', 'is_default' => true, 'is_active' => true]);
        $order = $this->sale();
        app(\App\Services\Kitchen\KitchenTicketService::class)->dispatchConfirmedOrder($order->fresh(), $this->admin);
        $kitchen = fn () => \App\Models\KitchenTicketItem::query()->orderBy('id')->get()
            ->map(fn ($row) => [(float) $row->quantity, $row->getRawOriginal('status')])->all();
        $this->assertSame([[2.0, 'queued'], [1.0, 'queued']], $kitchen());

        [$first, $second] = $order->items()->orderBy('id')->get()->all();
        $this->send($order, $this->payload($order, 30, [
            'items' => [['id' => $first->id, 'quantity' => 1], ['id' => $second->id, 'quantity' => 0]],
            'add' => [['product_id' => $this->products[2]->id, 'quantity' => 1]], 'settle_via' => $this->via($this->cash),
        ]))->assertOk();
        $this->assertSame([[1.0, 'queued'], [1.0, 'cancelled']], $kitchen());
        $this->assertBooks($order, 30, 30, 0, 8);

        // Started already: the kitchen's own record is left as it is.
        \App\Models\KitchenTicketItem::query()->where('status', 'queued')->update(['status' => 'preparing']);
        $this->send($order, $this->payload($order, 20, ['items' => [['id' => $first->id, 'quantity' => 0]],
            'restock' => false, 'settle_via' => $this->via($this->cash)]))->assertOk();
        $this->assertSame([[1.0, 'preparing'], [1.0, 'cancelled']], $kitchen());
    }

    #[Test]
    public function what_needs_another_review_is_refused_and_nothing_is_saved(): void
    {
        $order = $this->sale();
        $send = fn (array $change) => $this->send($order, $this->payload($order, 35, $change));
        $send([])->assertUnprocessable(); // nothing changed
        $send(['payments' => [['id' => $order->payments()->sole()->id, 'via' => '999:0']]])->assertUnprocessable();
        $send(['drawer' => $this->cashier->id, 'discount' => ['type' => 'fixed', 'value' => 5]])->assertUnprocessable(); // no open shift

        // A bank account that is not allowed to pay out gives nothing back, and the rest is undone with it.
        $first = $order->items()->orderBy('id')->first();
        $this->send($order, $this->payload($order, 25, ['items' => [['id' => $first->id, 'quantity' => 1]], 'settle_via' => $this->via($this->bank)]))->assertUnprocessable();
        $this->assertBooks($order, 35, 35, 0, 12);
        $this->assertSame(38.0, $this->stock(0));

        $order->invoice->update(['paid_amount' => 0, 'remaining_amount' => 35]);
        $this->getJson(route('restaurant.pos.orders.correction', $order))->assertUnprocessable();
        $order->invoice->update(['paid_amount' => 35, 'remaining_amount' => 0]);
        foreach (['on_account', 'complimentary'] as $arrangement) {
            DB::table('orders')->where('id', $order->id)->update(['payment_arrangement' => $arrangement]);
            $this->getJson(route('restaurant.pos.orders.correction', $order))->assertUnprocessable();
        }
        $this->assertSame(0, ActivityLog::query()->where('action', 'restaurant.invoice.corrected')->count());
    }
}
