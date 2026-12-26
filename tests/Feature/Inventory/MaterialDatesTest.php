<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialPeriod;
use App\Models\GoodsReceipt;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderInventoryConsumption;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\Inventory\MaterialDatesService;
use App\Services\Inventory\SaleBatchAllocationService;
use App\Services\Inventory\TishUsableStockService;
use App\Services\Procurement\PurchaseReturnService;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Materials without an expiry date, and counts without a price. */
class MaterialDatesTest extends TestCase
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
        $this->actingAs($this->admin);
    }

    private function material(string $name, bool $dated = true): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);

        return Product::create(['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 0,
            'is_active' => true, 'is_raw_material' => true, 'unit' => 'kg', 'tracks_batch' => $dated, 'tracks_expiry' => $dated]);
    }

    private function shelf(Product $product, float $actual, ?float $cost = null, ?string $expiry = null)
    {
        $stock = $this->stock($product);

        return $this->postJson(route('inventory.entry.store'), ['location_id' => $this->branch->id, 'items' => [[
            'product_id' => $product->id, 'actual_quantity' => $actual, 'unit_cost' => $cost, 'expiry_date' => $expiry,
            'seen_quantity' => $stock['on_hand'], 'seen_pending' => $stock['pending_pos_consumption']]]]);
    }

    private function stock(Product $product): array
    {
        return app(TishUsableStockService::class)->inspect($this->branch->id, $product->id);
    }

    private function balance(Product $product): Inventory
    {
        return Inventory::query()->where('product_id', $product->id)->sole();
    }

    /** @return list<float> */
    private function batches(Product $product): array
    {
        return InventoryBatch::query()->where('product_id', $product->id)->orderBy('id')->pluck('available_quantity')
            ->map(fn ($quantity): float => (float) $quantity)->all();
    }

    private function accounts(): array
    {
        return DB::table('accounting_journal_lines as line')
            ->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->groupBy('account.code')->selectRaw('account.code, ROUND(SUM(line.debit - line.credit), 2) as net')
            ->pluck('net', 'code')->map(fn ($net): float => (float) $net)->filter()->all();
    }

    private function receive(Product $product, float $quantity, float $price, ?string $expiry = null)
    {
        return $this->post(route('procurement.receive.store'), ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'new_supplier_name' => 'مورد '.Str::random(5),
            'items' => [['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $price, 'expiry_date' => $expiry]]]);
    }

    private function noDate(Product $product, bool $dated = false)
    {
        return $this->putJson(route('inventory.expiry.materials.item', $product), ['dated' => $dated]);
    }

    /** A sold order that used this material, as the cashier leaves it. */
    private function sell(Product $product, float $quantity): Order
    {
        static $number = 0;
        $order = Order::create(['order_number' => 'ORD-D-'.(++$number), 'location_id' => $this->branch->id, 'status' => 'completed',
            'payment_arrangement' => 'pay_now', 'subtotal' => 10, 'total_amount' => 10, 'created_by' => $this->admin->id]);
        $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);
        $used = OrderInventoryConsumption::query()->create(['order_id' => $order->id, 'order_item_id' => $item->id,
            'location_id' => $this->branch->id, 'sold_product_id' => $product->id, 'stock_product_id' => $product->id,
            'source' => 'recipe', 'inventory_mode' => 'recipe', 'order_quantity' => 1, 'consumed_quantity' => $quantity,
            'unit_cost_snapshot' => 4, 'total_cost_snapshot' => 4 * $quantity, 'revision' => 0]);
        app(SaleBatchAllocationService::class)->consume($this->branch->id, $product->id, $quantity, $this->admin->id, 'orders', $order->id,
            "order:{$order->id}:consumption:{$used->id}:confirm");

        return $order;
    }

    #[Test]
    public function a_material_without_a_date_is_never_asked_for_one_again(): void
    {
        $gloves = $this->material('Gloves');
        $this->shelf($gloves, 10, 2)->assertStatus(422);
        $this->shelf($gloves, 10, 2, today()->addMonth()->toDateString())->assertOk();
        InventoryBatch::query()->update(['expiry_date' => today()->subDay()->toDateString()]);
        $this->assertSame(0.0, (float) $this->stock($gloves)['available']);
        $this->get(route('inventory.expiry.index'))->assertOk()->assertViewHas('stats', fn (array $stats): bool => $stats['expired'] === 1);
        $accounts = $this->accounts();

        $this->noDate($gloves)->assertOk()->assertJson(['message' => 'لن يُطلب تاريخ انتهاء هذه المادة بعد الآن.']);

        // The shelf and its value stay; only the dates are gone, and nothing is reported as expired.
        $this->assertSame([10.0, 2.0], [(float) $this->balance($gloves)->quantity, (float) $this->balance($gloves)->unit_cost]);
        $this->assertSame($accounts, $this->accounts());
        $this->assertSame([0.0], $this->batches($gloves));
        $this->assertSame(10.0, (float) $this->stock($gloves)['available']);
        $this->get(route('inventory.expiry.index'))->assertViewHas('stats', fn (array $stats): bool => $stats['expired'] === 0);

        $this->shelf($gloves, 15)->assertOk()->assertJson(['changed' => 1]);
        $this->receive($gloves, 5, 2)->assertSessionHasNoErrors();
        $this->assertSame(20.0, (float) $this->stock($gloves)['available']);
        $this->assertSame([0.0], $this->batches($gloves));
        $page = $this->get(route('inventory.entry'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<div class="se-date"', $page);
    }

    #[Test]
    public function a_mistake_is_undone_with_its_dates_but_only_while_nothing_moved(): void
    {
        $milk = $this->material('Milk');
        $this->shelf($milk, 5, 4, today()->addDays(5)->toDateString())->assertOk();
        $this->shelf($milk, 8, 4, today()->addDays(20)->toDateString())->assertOk();

        $this->noDate($milk)->assertOk();
        $this->noDate($milk, true)->assertOk()->assertJson(['message' => 'سيُطلب تاريخ انتهاء هذه المادة.']);
        $this->assertSame([5.0, 3.0], $this->batches($milk));
        $this->assertSame(8.0, (float) $this->stock($milk)['available']);

        // Something was used meanwhile: the old dates say nothing about what is left.
        $this->noDate($milk)->assertOk();
        $this->shelf($milk, 6)->assertOk();
        $this->assertStringContainsString('اجردها الآن', $this->noDate($milk, true)->assertOk()->json('message'));
        $this->assertSame([0.0, 0.0], $this->batches($milk));
        $this->shelf($milk, 6)->assertStatus(422);
        $this->shelf($milk, 6, null, today()->addDays(9)->toDateString())->assertOk();
        $this->assertSame(6.0, (float) $this->stock($milk)['available']);
    }

    #[Test]
    public function the_list_changes_only_what_was_ticked_and_needs_the_product_permission(): void
    {
        [$milk, $cups, $other] = [$this->material('Milk'), $this->material('Cups'), $this->material('Other')];
        $salt = $this->material('Salt', false);
        $meal = $this->material('Meal');
        $meal->update(['is_raw_material' => false]);
        $this->get(route('inventory.expiry.materials'))->assertOk()->assertSee('Cups')->assertSee('Salt')->assertDontSee('Meal')
            ->assertSee('name="was" value="'.collect([$cups, $milk, $other])->pluck('id')->implode(',').'"', false);

        // Someone else switched «Other» off after this page was opened: it stays off.
        app(MaterialDatesService::class)->set([], [$other->id], $this->admin);
        $was = implode(',', [$milk->id, $cups->id, $other->id]);
        $this->put(route('inventory.expiry.materials.update'), ['was' => $was, 'dated' => [$milk->id, $other->id, $salt->id, $meal->id]])
            ->assertRedirect(route('inventory.expiry.materials'))->assertSessionHasNoErrors();
        $dated = fn (Product $product): bool => $product->fresh()->tracks_expiry;
        $this->assertSame([true, false, false, true, true], array_map($dated, [$milk, $cups, $other, $salt, $meal]));

        $viewer = User::factory()->create();
        $viewer->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        $viewer->givePermissionTo(Permission::findOrCreate('inventory.view', 'web'), Permission::findOrCreate('inventory.count', 'web'));
        $this->actingAs($viewer)->get(route('inventory.expiry.materials'))->assertForbidden();
        $this->put(route('inventory.expiry.materials.update'), ['was' => $was])->assertForbidden();
        $this->noDate($milk)->assertForbidden();
        $this->assertStringNotContainsString('بلا تاريخ انتهاء</button>', $this->get(route('inventory.entry'))->assertOk()->getContent());
        $this->assertTrue($dated($milk));
    }

    #[Test]
    public function a_count_without_a_price_is_saved_and_the_first_purchase_prices_it(): void
    {
        $cups = $this->material('Cups', false);
        $milk = $this->material('Milk');

        $this->assertStringContainsString('1 مادة بلا سعر', $this->shelf($cups, 1000)->assertOk()->json('message'));
        $this->shelf($milk, 10, null, today()->addMonth()->toDateString())->assertOk();
        $this->assertSame([1000.0, 0.0], [(float) $this->balance($cups)->quantity, (float) $this->balance($cups)->unit_cost]);
        $this->assertSame([], $this->accounts());

        // 500 more for 100: every cup costs 0.2, not a third of it.
        $this->receive($cups, 500, 0.2)->assertSessionHasNoErrors();
        $this->receive($milk, 10, 5, today()->addMonth()->toDateString())->assertSessionHasNoErrors();
        $this->assertSame([1500.0, 0.2], [(float) $this->balance($cups)->quantity, (float) $this->balance($cups)->unit_cost]);
        $this->assertSame([5.0, 5.0], InventoryBatch::query()->where('product_id', $milk->id)->pluck('base_unit_cost')->map(fn ($cost) => (float) $cost)->all());
        // The accounts hold what the shelf is worth: 1500 × 0.2 + 20 × 5.
        $this->assertEquals(['1200' => 400.0, '2000' => -150.0, '3000' => -250.0], $this->accounts());

        // A known price is an average of real purchases and is left alone.
        $this->receive($cups, 500, 0.4)->assertSessionHasNoErrors();
        $this->assertSame(0.25, (float) $this->balance($cups)->unit_cost);
        $this->assertSame('', trim(str_replace('تم تحديث 1 مادة.', '', $this->shelf($cups, 1990)->assertOk()->json('message'))));
    }

    #[Test]
    public function cancelling_an_order_works_whatever_the_switch_said_when_it_was_sold(): void
    {
        $milk = $this->material('Milk');
        $this->shelf($milk, 10, 4, today()->addMonth()->toDateString())->assertOk();
        $cancel = fn (Order $order) => DB::transaction(fn () => app(RestaurantOrderInventoryService::class)->restoreForCancellation($order, $this->admin));

        // Sold from a dated quantity, then the material lost its dates.
        $order = $this->sell($milk, 3);
        $this->assertSame([7.0], $this->batches($milk));
        $this->noDate($milk);
        $cancel($order);
        $this->assertSame(10.0, (float) $this->balance($milk)->quantity);
        $this->assertSame([0.0], $this->batches($milk));

        // Sold without a date, then the dates were followed: it returns, and the next count asks for its date.
        $order = $this->sell($milk, 2);
        $this->noDate($milk, true);
        $cancel($order);
        $this->assertSame(10.0, (float) $this->balance($milk)->quantity);
        $this->assertTrue($this->stock($milk)['batch_mismatch']);
        $this->shelf($milk, 10, null, today()->addMonth()->toDateString())->assertOk();

        // The ordinary case is untouched, also when the same return is asked for twice.
        $order = $this->sell($milk, 4);
        $cancel($order);
        OrderInventoryConsumption::query()->where('order_id', $order->id)->update(['restored_at' => null]);
        $cancel($order);
        $this->assertSame([10.0, 10.0], [(float) $this->balance($milk)->quantity, (float) $this->stock($milk)['available']]);
        $this->assertFalse($this->stock($milk)['batch_mismatch']);
    }

    #[Test]
    public function goods_can_go_back_to_the_supplier_after_the_dates_were_dropped(): void
    {
        $cups = $this->material('Cups');
        $this->receive($cups, 10, 2, today()->addMonth()->toDateString())->assertSessionHasNoErrors();
        $this->noDate($cups)->assertOk();
        $receipt = GoodsReceipt::query()->with('items')->sole();
        $returns = app(PurchaseReturnService::class);

        $return = $returns->create(['goods_receipt_id' => $receipt->id, 'items' => [
            ['goods_receipt_item_id' => $receipt->items->sole()->id, 'return_quantity' => 4, 'reason' => 'damaged']]], $this->admin);
        $returns->post($return, $this->admin);

        $this->assertSame(6.0, (float) $this->balance($cups)->quantity);
        $this->assertSame([0.0], $this->batches($cups));
    }

    #[Test]
    public function the_product_page_closes_and_opens_dates_like_the_stock_pages(): void
    {
        $milk = $this->material('Milk');
        $this->shelf($milk, 5, 4, today()->addMonth()->toDateString())->assertOk();
        $unit = Unit::query()->firstOrCreate(['code' => 'kg'], ['name' => 'Kilogram', 'name_ar' => 'كيلوغرام', 'symbol' => 'kg', 'is_active' => true]);
        $form = ['name' => 'Milk', 'name_ar' => 'Milk', 'category_id' => $milk->category_id, 'unit_id' => $unit->id, 'product_type' => 'standard',
            'sku' => $milk->sku, 'barcode' => $milk->barcode, 'base_selling_price' => 0, 'is_active' => 1, 'is_raw_material' => 1, 'location_ids' => [$this->branch->id]];

        $this->put(route('products.update', $milk), $form)->assertSessionHasNoErrors();
        $this->assertFalse($milk->fresh()->tracks_expiry);
        $this->assertSame([0.0], $this->batches($milk));

        $this->put(route('products.update', $milk), $form + ['tracks_expiry' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($milk->fresh()->tracks_expiry && $milk->fresh()->tracks_batch);
        $this->assertSame([5.0], $this->batches($milk));
        // The quantity never moved.
        $this->assertSame(1, DB::table('stock_movements')->count());
    }
}
