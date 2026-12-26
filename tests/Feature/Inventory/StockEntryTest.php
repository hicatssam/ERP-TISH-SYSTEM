<?php

namespace Tests\Feature\Inventory;

use App\Models\AccountingJournal;
use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialPeriod;
use App\Models\GoodsReceipt;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\Inventory\ReconciliationDeferredService;
use App\Services\Inventory\TishUsableStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockEntryTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        Currency::query()->update(['is_base' => false]);
        Currency::query()->updateOrCreate(['code' => 'ILS'], ['name' => 'Shekel', 'name_ar' => 'شيكل', 'symbol' => '₪',
            'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);
        if (! FinancialPeriod::query()->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->exists()) {
            FinancialPeriod::query()->create(['name' => 'Year', 'year' => today()->year, 'month' => today()->month, 'start_date' => today()->startOfYear(),
                'end_date' => today()->endOfYear(), 'status' => 'open', 'created_by' => $this->admin->id]);
        }
    }

    private function material(string $name, array $with = []): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);

        return Product::create($with + ['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 0,
            'is_active' => true, 'is_raw_material' => true, 'unit' => 'kg']);
    }

    private function balance(Product $product): Inventory
    {
        return Inventory::query()->where('location_id', $this->branch->id)->where('product_id', $product->id)->firstOrFail();
    }

    private function row(Product $product, float $actual, ?float $cost = null, array $with = []): array
    {
        $stock = app(TishUsableStockService::class)->inspect($this->branch->id, $product->id);

        return $with + ['product_id' => $product->id, 'actual_quantity' => $actual, 'unit_cost' => $cost,
            'seen_quantity' => $stock['on_hand'], 'seen_pending' => $stock['pending_pos_consumption']];
    }

    private function save(array $rows, ?User $user = null, ?int $locationId = null)
    {
        return $this->actingAs($user ?? $this->admin)->postJson(route('inventory.entry.store'),
            ['location_id' => $locationId ?? $this->branch->id, 'items' => $rows]);
    }

    /** @return array<string, float> account code => debit minus credit over every journal */
    private function accounts(): array
    {
        return DB::table('accounting_journal_lines as line')
            ->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->groupBy('account.code')->selectRaw('account.code, ROUND(SUM(line.debit - line.credit), 2) as net')
            ->pluck('net', 'code')->map(fn ($net): float => (float) $net)->filter()->all();
    }

    private function pendingSale(Product $product, float $quantity, string $status = 'completed'): void
    {
        static $number = 0;
        $order = Order::create(['order_number' => 'ORD-PEND-'.(++$number), 'location_id' => $this->branch->id, 'status' => $status,
            'payment_arrangement' => 'pay_now', 'subtotal' => 10, 'total_amount' => 10, 'created_by' => $this->admin->id]);
        $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);
        DB::table('order_inventory_consumptions')->insert(['order_id' => $order->id, 'order_item_id' => $item->id,
            'location_id' => $this->branch->id, 'sold_product_id' => $product->id, 'stock_product_id' => $product->id,
            'source' => 'product', 'inventory_mode' => 'pos_deferred', 'order_quantity' => 1, 'consumed_quantity' => $quantity,
            'unit_cost_snapshot' => 0, 'total_cost_snapshot' => 0, 'revision' => 0, 'created_at' => now(), 'updated_at' => now()]);
    }

    #[Test]
    public function first_entry_sets_the_stock_its_cost_and_its_value_in_the_accounts(): void
    {
        $meat = $this->material('Meat');
        $empty = $this->material('Untouched');

        $this->save([$this->row($meat, 12.5, 30)])->assertOk()->assertJson(['changed' => 1]);

        $this->assertSame(12.5, (float) $this->balance($meat)->quantity);
        $this->assertSame(30.0, (float) $this->balance($meat)->unit_cost);
        $this->assertSame('opening_stock', StockMovement::query()->sole()->reason->value);
        $this->assertSame(0, Inventory::query()->where('product_id', $empty->id)->count());
        $this->assertEquals(['1200' => 375.0, '3000' => -375.0], $this->accounts());
        // It never leaves a draft for the foundation count screen to pick up.
        $this->assertSame(['approved'], DB::table('inventory_reconciliations')->pluck('status')->all());
    }

    #[Test]
    public function a_later_count_records_only_the_difference(): void
    {
        $meat = $this->material('Meat');
        $this->save([$this->row($meat, 10, 20)])->assertOk();
        $this->save([$this->row($meat, 7)])->assertOk();
        $this->assertSame(7.0, (float) $this->balance($meat)->quantity);
        $this->assertEquals(['1200' => 140.0, '3000' => -200.0, '6300' => 60.0], $this->accounts());

        // More of it at another price averages the cost.
        $this->save([$this->row($meat, 14, 40)])->assertOk();
        $this->assertSame(30.0, (float) $this->balance($meat)->unit_cost);
        $this->assertEquals(['1200' => 420.0, '3000' => -200.0, '6300' => -220.0], $this->accounts());

        // The same count again changes nothing. It is on record that the material was counted.
        $this->save([$this->row($meat, 14, 40)])->assertOk()->assertJson(['changed' => 0]);
        $this->assertSame(3, StockMovement::query()->count());
        $this->assertSame(3, AccountingJournal::query()->count());
        $this->assertSame([10.0, 7.0, 14.0, 14.0], DB::table('inventory_reconciliation_items')->orderBy('id')
            ->pluck('actual_quantity')->map(fn ($quantity): float => (float) $quantity)->all());
        $this->assertSame(4, DB::table('inventory_reconciliations')->where('status', 'approved')->count());
    }

    #[Test]
    public function a_negative_balance_becomes_what_is_on_the_shelf(): void
    {
        $meat = $this->material('Meat');
        Inventory::create(['location_id' => $this->branch->id, 'product_id' => $meat->id, 'quantity' => -5, 'reserved_quantity' => 0, 'unit_cost' => 10]);

        $this->save([$this->row($meat, 20, 10)])->assertOk();

        $this->assertSame(20.0, (float) $this->balance($meat)->quantity);
        $this->assertEquals(['1200' => 250.0, '3000' => -250.0], $this->accounts());
    }

    #[Test]
    public function a_product_sold_straight_from_stock_can_be_counted_too(): void
    {
        $can = $this->material('Cola Can', ['unit' => 'piece', 'is_raw_material' => false]);
        $meal = $this->material('Cooked Meal', ['is_raw_material' => false]);
        Inventory::create(['location_id' => $this->branch->id, 'product_id' => $can->id, 'quantity' => -3, 'reserved_quantity' => 0, 'unit_cost' => 0]);

        $this->actingAs($this->admin)->get(route('inventory.entry'))->assertOk()->assertSee('Cola Can')->assertDontSee('Cooked Meal');
        $this->save([$this->row($can, 24, 2)])->assertOk();

        $this->assertSame(24.0, (float) $this->balance($can)->quantity);
    }

    #[Test]
    public function counting_settles_completed_pos_sales_and_keeps_open_ones(): void
    {
        $meat = $this->material('Meat');
        $this->save([$this->row($meat, 10, 5)])->assertOk();
        $this->pendingSale($meat, 4);
        $this->pendingSale($meat, 1, 'confirmed');
        $usable = fn (): float => app(TishUsableStockService::class)->available($this->branch->id, $meat->id);
        $this->assertSame(5.0, $usable());

        $this->save([$this->row($meat, 6)])->assertOk()->assertJson(['settled' => 1]);

        $this->assertSame(6.0, (float) $this->balance($meat)->quantity);
        // Only the order still open keeps its hold on the stock.
        $this->assertSame(5.0, $usable());
        // The four that were sold are cost of goods, not a loss.
        $this->assertEquals(['1200' => 30.0, '3000' => -50.0, '5000' => 20.0], $this->accounts());
    }

    #[Test]
    public function pending_sales_are_settled_by_an_admin_only(): void
    {
        $meat = $this->material('Meat');
        $keeper = User::factory()->create();
        $keeper->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        $keeper->givePermissionTo(Permission::findOrCreate('inventory.count', 'web'));
        $this->save([$this->row($meat, 3, 5)], $keeper)->assertOk();
        $this->pendingSale($meat, 1);

        $this->save([$this->row($meat, 2)], $keeper)->assertStatus(422);

        $this->assertSame(3.0, (float) $this->balance($meat)->quantity);
        $this->assertSame(0, DB::table('inventory_reconciliation_deferred_settlements')->count());
    }

    #[Test]
    public function a_balance_that_moved_while_typing_is_asked_again_and_nothing_is_saved(): void
    {
        $meat = $this->material('Meat');
        $bread = $this->material('Bread');
        $this->save([$this->row($meat, 10, 5)])->assertOk();
        $stale = $this->row($meat, 9);
        $this->save([$this->row($meat, 8)])->assertOk();

        $this->save([$this->row($bread, 5, 2), $stale])->assertStatus(409)
            ->assertJsonPath('changed.0.product_id', $meat->id)->assertJsonPath('changed.0.quantity', 8);

        $this->assertSame(8.0, (float) $this->balance($meat)->quantity);
        $this->assertSame(0, Inventory::query()->where('product_id', $bread->id)->count());
    }

    #[Test]
    public function wrong_counts_are_refused_and_change_nothing(): void
    {
        $meat = $this->material('Meat');
        $can = $this->material('Can', ['unit' => 'piece']);
        $meal = $this->material('Meal', ['is_raw_material' => false]);

        $this->save([$this->row($can, 1.5, 3)])->assertStatus(422);
        $this->save([$this->row($meal, 5, 3)])->assertStatus(422);
        $this->save([$this->row($meat, -1, 3)])->assertStatus(422);
        $this->assertSame(0, StockMovement::query()->count());
        $this->assertSame(0, DB::table('inventory_reconciliations')->count());
        $this->assertSame([], $this->accounts());
    }

    #[Test]
    public function a_balance_without_a_cost_gets_one(): void
    {
        $meat = $this->material('Meat');
        Inventory::create(['location_id' => $this->branch->id, 'product_id' => $meat->id, 'quantity' => 4, 'reserved_quantity' => 0, 'unit_cost' => 0]);

        $this->save([$this->row($meat, 4, 25)])->assertOk()->assertJson(['changed' => 1]);

        $this->assertSame(25.0, (float) $this->balance($meat)->unit_cost);
        $this->assertSame(0, StockMovement::query()->count());
        $this->assertEquals(['1200' => 100.0, '3000' => -100.0], $this->accounts());
    }

    #[Test]
    public function expiring_material_keeps_batches_equal_to_its_balance(): void
    {
        $milk = $this->material('Milk', ['tracks_expiry' => true]);
        $this->save([$this->row($milk, 5, 4)])->assertStatus(422);
        $this->save([$this->row($milk, 5, 4, ['expiry_date' => today()->addDays(20)->toDateString()])])->assertOk();
        $this->save([$this->row($milk, 8, 4, ['expiry_date' => today()->addDays(5)->toDateString()])])->assertOk();
        $this->save([$this->row($milk, 4)])->assertOk();

        // The batch that expires first is used first.
        $this->assertSame([4.0, 0.0], InventoryBatch::query()->orderBy('id')->pluck('available_quantity')->map(fn ($q) => (float) $q)->all());
        $this->assertFalse(app(TishUsableStockService::class)->inspect($this->branch->id, $milk->id)['batch_mismatch']);
    }

    #[Test]
    public function a_count_puts_batches_right_when_they_disagree_with_the_balance(): void
    {
        $milk = $this->material('Milk', ['tracks_expiry' => true]);
        $soon = today()->addDays(5)->toDateString();
        $later = today()->addDays(20)->toDateString();
        $this->save([$this->row($milk, 5, 4, ['expiry_date' => $soon])])->assertOk();
        $this->save([$this->row($milk, 8, 4, ['expiry_date' => $later])])->assertOk();
        $held = fn (): array => InventoryBatch::query()->orderBy('id')->pluck('available_quantity')->map(fn ($q) => (float) $q)->all();
        $agree = fn (): bool => ! app(TishUsableStockService::class)->inspect($this->branch->id, $milk->id)['batch_mismatch'];
        $first = InventoryBatch::query()->orderBy('id')->first();

        // The batches say 12 and the balance 8: only a manager settles it, and nothing changes before that.
        $first->update(['available_quantity' => 9]);
        $counter = User::factory()->create();
        $counter->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        $counter->givePermissionTo(Permission::findOrCreate('inventory.count', 'web'));
        $refused = $this->save([$this->row($milk, 8)], $counter)->assertStatus(422);
        $this->assertStringContainsString('المدير فقط', $refused->json('message'));
        $this->assertSame([9.0, 3.0], $held());

        // The shelf matches the balance: the batches follow, with no movement and no value change.
        $accounts = $this->accounts();
        $this->actingAs($this->admin)->get(route('inventory.entry'))->assertOk()->assertSee('data-dated="12"', false);
        $this->save([$this->row($milk, 8)])->assertOk()->assertJson(['changed' => 1]);
        $this->assertSame([5.0, 3.0], $held());
        $this->assertTrue($agree());
        $this->assertSame(2, StockMovement::query()->count());
        $this->assertSame($accounts, $this->accounts());
        $this->assertStringContainsString('"available_quantity":"9', (string) DB::table('inventory_reconciliation_items')->latest('id')->value('batch_snapshot'));

        // The batches hold less than the shelf: the rest needs its date, then becomes a batch.
        $first->refresh()->update(['available_quantity' => 1]);
        $refused = $this->save([$this->row($milk, 6)])->assertStatus(422);
        $this->assertStringContainsString('تاريخ انتهاء', $refused->json('message'));
        $this->assertSame([1.0, 3.0], $held());
        $this->assertSame(8.0, (float) $this->balance($milk)->quantity);
        $this->save([$this->row($milk, 6, null, ['expiry_date' => $later])])->assertOk();
        $this->assertSame([1.0, 3.0, 2.0], $held());
        $this->assertSame(6.0, (float) $this->balance($milk)->quantity);
        $this->assertSame($accounts['1200'] - 8.0, $this->accounts()['1200']);

        // More on the shelf than either says, and a batch that never had a date.
        InventoryBatch::query()->latest('id')->first()->update(['expiry_date' => null]);
        $this->save([$this->row($milk, 10, 4, ['expiry_date' => $later])])->assertOk();
        $this->assertSame([1.0, 3.0, 0.0, 6.0], $held());
        $this->assertSame(10.0, (float) $this->balance($milk)->quantity);
        $this->assertTrue($agree());
        $this->assertSame(0, InventoryBatch::query()->whereNull('expiry_date')->where('available_quantity', '>', 0)->count());
    }

    #[Test]
    public function the_count_page_opens_with_a_saved_draft_and_offers_it(): void
    {
        $meat = $this->material('Meat');
        $token = (string) Str::uuid();
        DB::table('opening_stock_drafts')->insert(['token' => $token, 'created_by' => $this->admin->id, 'location_id' => $this->branch->id,
            'status' => 'draft', 'payload' => json_encode(['items' => [['product_id' => $meat->id, 'quantity' => 4]]]), 'revision' => 1,
            'created_at' => '2026-12-20 20:00:00', 'updated_at' => '2026-12-20 20:00:00']);

        $this->actingAs($this->admin)->get(route('inventory.entry'))->assertOk()
            ->assertSee(route('inventory.opening-stock.drafts.show', $token), false)
            ->assertSee('فتح مسودة 12/20 10:00 مساءً');
        $this->getJson(route('inventory.opening-stock.drafts.show', $token))->assertOk()->assertJsonPath('payload.items.0.quantity', 4);
    }

    #[Test]
    public function older_count_pages_lead_to_the_one_count_page(): void
    {
        $this->actingAs($this->admin);
        $this->get('/inventory/reconciliation')->assertRedirect(route('inventory.entry'));
        $this->get(route('stock-counts.create'))->assertRedirect(route('inventory.entry'));
        $this->get(route('stock-counts.index'))->assertOk()->assertSee(route('inventory.entry'), false)
            ->assertDontSee(route('stock-counts.create'), false);
        $this->get(route('inventory.movements'))->assertOk()
            ->assertSee(route('stock-counts.index'), false)->assertSee(route('inventory.opening-stock.index'), false);
    }

    #[Test]
    public function waste_leaves_the_stock_once_at_its_cost(): void
    {
        $milk = $this->material('Milk', ['tracks_expiry' => true]);
        $this->save([$this->row($milk, 5, 4, ['expiry_date' => today()->addDays(20)->toDateString()])])->assertOk();
        $form = ['location_id' => $this->branch->id, 'product_id' => $milk->id, 'quantity' => 2, 'reason' => 'expired',
            'note' => 'خرب', 'token' => (string) Str::uuid()];

        $this->actingAs($this->admin)->post(route('inventory.adjust'), $form)->assertSessionHasNoErrors();
        $this->post(route('inventory.adjust'), $form)->assertSessionHasNoErrors();

        $this->assertSame(3.0, (float) $this->balance($milk)->quantity);
        $this->assertSame(3.0, (float) InventoryBatch::query()->sole()->available_quantity);
        $this->assertSame('خرب', StockMovement::query()->latest('id')->first()->note);
        $this->assertEquals(['1200' => 12.0, '3000' => -20.0, '6300' => 8.0], $this->accounts());

        foreach ([['quantity' => 50], ['quantity' => -1], ['reason' => 'order_sale'], ['reason' => 'anything']] as $wrong) {
            $this->post(route('inventory.adjust'), $wrong + ['token' => (string) Str::uuid()] + $form)->assertSessionHasErrors();
        }
        $this->assertSame(3.0, (float) $this->balance($milk)->quantity);
    }

    #[Test]
    public function every_action_needs_its_own_permission_and_branch(): void
    {
        $meat = $this->material('Meat');
        $other = Location::create(['name' => 'Other', 'code' => 'OT', 'type' => 'branch', 'is_active' => true]);
        $viewer = User::factory()->create();
        $viewer->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        $viewer->givePermissionTo(Permission::findOrCreate('inventory.view', 'web'));

        $this->actingAs($viewer)->get(route('inventory.index'))->assertOk()
            ->assertDontSee('data-write-off=', false)->assertDontSee(route('inventory.entry'));
        $this->get(route('inventory.entry'))->assertForbidden();
        $this->get(route('procurement.receive'))->assertForbidden();
        $this->post(route('procurement.receive.store'))->assertForbidden();
        $this->save([$this->row($meat, 1, 1)], $viewer)->assertForbidden();
        $this->post(route('inventory.adjust'))->assertForbidden();

        $viewer->givePermissionTo(Permission::findOrCreate('inventory.count', 'web'));
        $this->actingAs($viewer)->get(route('inventory.entry'))->assertOk()->assertSee('Meat');
        $this->save([$this->row($meat, 1, 1)], $viewer, $other->id)->assertForbidden();

        // Four of the five permissions are not enough to receive in one step.
        foreach (['purchase_orders.create', 'purchase_orders.approve', 'goods_receipts.create', 'goods_receipts.approve'] as $name) {
            $viewer->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->actingAs($viewer->fresh())->get(route('procurement.receive'))->assertForbidden();
    }

    private function receive(array $items, array $with = [])
    {
        return $this->actingAs($this->admin)->post(route('procurement.receive.store'), $with + [
            'token' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'new_supplier_name' => 'مورد اللحوم', 'items' => $items,
        ]);
    }

    #[Test]
    public function one_save_receives_goods_and_records_the_supplier_invoice(): void
    {
        $meat = $this->material('Meat');
        $this->save([$this->row($meat, 10, 20)])->assertOk();
        $token = (string) Str::uuid();
        $items = [['product_id' => $meat->id, 'quantity' => 10, 'unit_price' => 30]];

        $this->receive($items, ['token' => $token])->assertSessionHasNoErrors()->assertRedirect(route('procurement.receive'));
        $this->receive($items, ['token' => $token])->assertSessionHasErrors('items');

        $this->assertSame(20.0, (float) $this->balance($meat)->quantity);
        $this->assertSame(25.0, (float) $this->balance($meat)->unit_cost);
        $this->assertFalse((bool) $meat->fresh()->tracks_batch);
        $this->assertSame(0, InventoryBatch::query()->count());
        $this->assertSame(20.0, app(TishUsableStockService::class)->available($this->branch->id, $meat->id));
        $this->assertSame('posted', GoodsReceipt::query()->sole()->statusValue());
        $this->assertSame('received', GoodsReceipt::query()->sole()->purchaseOrder->statusValue());
        $this->assertSame(300.0, (float) SupplierInvoice::query()->sole()->remaining_amount);
        $this->assertEquals(['1200' => 500.0, '2000' => -300.0, '3000' => -200.0], $this->accounts());
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $this->admin->id)
            ->where('type', \App\Notifications\ProcurementNotification::class)->count());
    }

    #[Test]
    public function goods_paid_in_cash_leave_no_debt_and_a_bad_line_saves_nothing(): void
    {
        $meat = $this->material('Meat');
        $milk = $this->material('Milk', ['tracks_expiry' => true, 'tracks_batch' => true]);
        \App\Models\PaymentMethod::query()->firstOrCreate(['type' => 'cash'], ['name' => 'Cash', 'name_ar' => 'نقداً', 'code' => 'cash', 'is_active' => true]);

        // The expiring material has no date: neither material, supplier nor invoice may stay.
        $this->receive([['product_id' => $meat->id, 'quantity' => 1, 'unit_price' => 30],
            ['product_id' => $milk->id, 'quantity' => 1, 'unit_price' => 5]])->assertSessionHasErrors();
        $this->assertSame([0, 0, 0, 0], [StockMovement::query()->count(), Supplier::query()->count(),
            SupplierInvoice::query()->count(), AccountingJournal::query()->count()]);

        $this->receive([['product_id' => $meat->id, 'quantity' => 2, 'unit_price' => 30],
            ['product_id' => $milk->id, 'quantity' => 4, 'unit_price' => 5, 'expiry_date' => today()->addMonth()->toDateString()]],
            ['paid_cash' => 1])->assertSessionHasNoErrors();

        $this->assertSame(0.0, (float) SupplierInvoice::query()->sole()->remaining_amount);
        $this->assertSame(80.0, (float) SupplierPayment::query()->sole()->amount);
        $this->assertSame(4.0, (float) InventoryBatch::query()->sole()->available_quantity);
        $this->assertEquals(['1000' => -80.0, '1200' => 80.0], $this->accounts());
    }

    #[Test]
    public function an_ordinary_receipt_does_not_switch_tracking_on(): void
    {
        $meat = $this->material('Meat');
        $this->receive([['product_id' => $meat->id, 'quantity' => 1, 'unit_price' => 30]])->assertSessionHasNoErrors();
        $supplier = Supplier::query()->sole();
        $orders = app(\App\Services\Procurement\PurchaseOrderService::class);
        $order = $orders->create(['supplier_id' => $supplier->id, 'location_id' => $this->branch->id,
            'currency_id' => $supplier->currency_id, 'order_date' => today()->toDateString(),
            'items' => [['product_id' => $meat->id, 'ordered_quantity' => 3, 'unit_price' => 30]]], $this->admin);
        $order = $orders->approve($orders->submit($order, $this->admin), $this->admin);
        $receipt = app(\App\Services\Procurement\GoodsReceiptService::class)->create(['purchase_order_id' => $order->id,
            'items' => [['purchase_order_item_id' => $order->items()->sole()->id, 'received_quantity' => 3, 'accepted_quantity' => 3]]], $this->admin);

        $this->actingAs($this->admin)->post(route('goods-receipts.post', $receipt))->assertSessionHasNoErrors();

        $this->assertFalse((bool) $meat->fresh()->tracks_expiry);
        $this->assertSame(4.0, app(TishUsableStockService::class)->available($this->branch->id, $meat->id));
    }

    #[Test]
    public function the_list_reads_the_same_balances_as_the_single_check(): void
    {
        $meat = $this->material('Meat');
        $milk = $this->material('Milk', ['tracks_expiry' => true]);
        $none = $this->material('None');
        $this->save([$this->row($meat, 10, 5), $this->row($milk, 5, 4, ['expiry_date' => today()->addDay()->toDateString()])])->assertOk();
        $this->pendingSale($meat, 2.5);
        $this->pendingSale($none, 1);
        $this->travel(3)->days();
        $service = app(TishUsableStockService::class);
        $pairs = collect([$meat, $milk, $none])->map(fn ($product) => (object) ['location_id' => $this->branch->id, 'product_id' => $product->id]);

        foreach ([null, $this->branch->id] as $scope) {
            $many = $service->inspectMany($pairs, $scope);
            foreach ($pairs as $pair) {
                $this->assertSame($service->inspect($pair->location_id, $pair->product_id), $many[$pair->location_id.':'.$pair->product_id]);
            }
        }
        $this->assertSame((float) app(ReconciliationDeferredService::class)->pendingQuantity($this->branch->id, $meat->id), 2.5);
        $this->actingAs($this->admin)->get(route('inventory.show', $this->branch))->assertRedirect();
        $this->get(route('inventory.index'))->assertOk()->assertSee('data-iv-tab="off"', false);
        $this->get(route('inventory.item', $meat))->assertOk()->assertSee(route('inventory.adjust'), false);
        $this->get(route('inventory.opening-stock.create'))->assertRedirect(route('inventory.entry'));
        $this->get(route('procurement.receive'))->assertOk()->assertSee('Meat');
    }
}
