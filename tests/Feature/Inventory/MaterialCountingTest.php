<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialPeriod;
use App\Models\GoodsReceiptItem;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Services\Inventory\DailyCountService;
use App\Services\Inventory\TishCurrentStockService;
use App\Services\Inventory\TishUsableStockService;
use App\Support\BusinessTime;
use App\Support\StockUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Counting and receiving by the carton, and the short count of every day. */
class MaterialCountingTest extends TestCase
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

    private function material(string $name, string $unit = 'piece'): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);

        return Product::create(['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 0,
            'is_active' => true, 'is_raw_material' => true, 'unit' => $unit]);
    }

    private function pack(Product $product, ?string $unit, ?float $size)
    {
        return $this->putJson(route('inventory.item.pack', $product), ['unit' => $unit, 'size' => $size]);
    }

    /** @param array<int, array{0:Product, 1:float, 2?:?float}> $rows */
    private function shelf(array ...$rows)
    {
        return $this->postJson(route('inventory.entry.store'), ['location_id' => $this->branch->id,
            'items' => array_map(function (array $row): array {
                $stock = app(TishUsableStockService::class)->inspect($this->branch->id, $row[0]->id);

                return ['product_id' => $row[0]->id, 'actual_quantity' => $row[1], 'unit_cost' => $row[2] ?? null,
                    'seen_quantity' => $stock['on_hand'], 'seen_pending' => $stock['pending_pos_consumption']];
            }, $rows)]);
    }

    private function receive(array $item, ?Supplier $supplier = null)
    {
        return $this->post(route('procurement.receive.store'), ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'supplier_id' => $supplier?->id, 'new_supplier_name' => $supplier ? null : 'مورد الكاسات', 'items' => [$item]]);
    }

    private function balance(Product $product): array
    {
        $stock = Inventory::query()->where('product_id', $product->id)->sole();

        return [(float) $stock->quantity, (float) $stock->unit_cost];
    }

    /** Sold every day for two weeks. */
    private function used(Product $product, float $perDay): void
    {
        $order = Order::create(['order_number' => 'ORD-'.$product->id, 'location_id' => $this->branch->id, 'status' => 'completed',
            'payment_arrangement' => 'pay_now', 'subtotal' => 10, 'total_amount' => 10, 'created_by' => $this->admin->id]);
        foreach (range(0, 13) as $day) {
            $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'Meal',
                'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);
            DB::table('order_inventory_consumptions')->insert(['order_id' => $order->id, 'order_item_id' => $item->id,
                'location_id' => $this->branch->id, 'sold_product_id' => $product->id, 'stock_product_id' => $product->id,
                'source' => 'recipe', 'inventory_mode' => 'recipe', 'order_quantity' => 1, 'consumed_quantity' => $perDay,
                'unit_cost_snapshot' => 0, 'total_cost_snapshot' => 0, 'revision' => 0,
                'created_at' => now()->subDays($day), 'updated_at' => now()]);
        }
    }

    #[Test]
    public function a_package_is_set_changed_and_removed_without_touching_the_stock(): void
    {
        [$cups, $oil] = [$this->material('Cups'), $this->material('Oil', 'liter')];
        $this->shelf([$cups, 1012, 0.2])->assertOk();

        $this->pack($cups, 'carton', 500)->assertOk()->assertJson(['message' => 'تم الحفظ: الكرتونة فيها 500 قطعة.', 'pack' => ['size' => 500]]);
        $this->pack($oil, 'bucket', 4.5)->assertOk();
        $this->assertSame([1012.0, 0.2], $this->balance($cups));
        $this->assertSame('2 كرتونة و12 قطعة', StockUnit::inPacks(1012, $cups->fresh()->pack(), 'قطعة'));
        $this->assertSame('2 سطل', StockUnit::inPacks(9, $oil->fresh()->pack(), 'لتر'));
        $this->assertSame(['', '', ''], [StockUnit::inPacks(499, $cups->fresh()->pack(), 'قطعة'),
            StockUnit::inPacks(-700, $cups->fresh()->pack(), 'قطعة'), StockUnit::inPacks(5, null, 'قطعة')]);
        $this->get(route('inventory.entry'))->assertOk()->assertSee('data-pack="500" data-pack-name="كرتونة"', false);
        $this->get(route('inventory.item', ['product' => $cups, 'location_id' => $this->branch->id]))->assertOk()
            ->assertSee('2 كرتونة و12 قطعة')->assertSee('الكرتونة فيها 500 قطعة.');

        // Half a cup, an unknown package and a finished meal are refused.
        $this->pack($cups, 'carton', 12.5)->assertStatus(422);
        $this->pack($cups, 'pallet', 12)->assertStatus(422);
        $this->pack($cups, 'carton', 0)->assertStatus(422);
        $meal = tap($this->material('Meal'))->update(['is_raw_material' => false]);
        $this->pack($meal, 'carton', 10)->assertNotFound();
        $this->assertSame(500.0, $cups->fresh()->pack()['size']);

        $this->pack($cups, null, null)->assertOk()->assertJson(['message' => 'تم الحفظ: تُعدّ بالقطعة.', 'pack' => null]);
        $this->assertNull($cups->fresh()->pack());
        $this->assertSame(3, DB::table('activity_logs')->where('action', 'inventory.pack_changed')->count());
    }

    #[Test]
    public function cartons_are_received_at_the_price_on_the_paper(): void
    {
        $cups = $this->material('Cups');
        $this->pack($cups, 'carton', 700)->assertOk();

        // 3 cartons at 100: the invoice is exactly 300, whatever one cup costs.
        $this->receive(['product_id' => $cups->id, 'unit' => 'pack', 'factor' => 700, 'quantity' => 3, 'unit_price' => 100])->assertSessionHasNoErrors();
        $this->assertSame([2100.0, 0.1429], $this->balance($cups));
        $this->assertSame(300.0, (float) SupplierInvoice::query()->sole()->grand_total);
        $line = GoodsReceiptItem::query()->sole();
        $this->assertSame(['كرتونة', 3.0, 2100.0], [$line->purchase_unit_snapshot, (float) $line->accepted_quantity, (float) $line->accepted_base_quantity]);

        // The supplier's package and price are remembered; loose pieces are still possible.
        $supplier = Supplier::query()->sole();
        $link = SupplierProduct::query()->sole();
        $this->assertSame([700.0, 100.0, 'كرتونة'], [(float) $link->conversion_factor, (float) $link->purchase_price, $link->purchaseUnit->displayName()]);
        $this->receive(['product_id' => $cups->id, 'quantity' => 1, 'unit_price' => 110], $supplier)->assertSessionHasNoErrors();
        $this->assertSame(2800.0, $this->balance($cups)[0]);
        $this->receive(['product_id' => $cups->id, 'unit' => 'base', 'factor' => 1, 'quantity' => 50, 'unit_price' => 0.2], $supplier)->assertSessionHasNoErrors();
        $this->assertSame(2850.0, $this->balance($cups)[0]);
        $this->assertSame([1.0, null], [(float) $link->fresh()->conversion_factor, $link->fresh()->purchase_unit_id]);
        $this->assertSame('piece', GoodsReceiptItem::query()->latest('id')->first()->purchase_unit_snapshot);
    }

    #[Test]
    public function a_package_changed_after_the_page_was_opened_is_never_guessed(): void
    {
        $cups = $this->material('Cups');
        $this->pack($cups, 'carton', 400)->assertOk();
        $this->receive(['product_id' => $cups->id, 'unit' => 'pack', 'factor' => 500, 'quantity' => 3, 'unit_price' => 100])
            ->assertSessionHasErrors('items.0.unit');
        $this->pack($cups, null, null)->assertOk();
        $this->receive(['product_id' => $cups->id, 'unit' => 'pack', 'factor' => 400, 'quantity' => 3, 'unit_price' => 100])
            ->assertSessionHasErrors('items.0.unit');
        $this->assertSame([0, 0, 0], [Inventory::query()->count(), Supplier::query()->count(), SupplierInvoice::query()->count()]);
    }

    #[Test]
    public function the_shopping_list_asks_for_whole_packages(): void
    {
        [$cups, $oil] = [$this->material('Cups'), $this->material('Oil', 'liter')];
        foreach ([$cups, $oil] as $product) {
            LocationProduct::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'minimum_stock_level' => 600]);
        }
        $this->pack($cups, 'carton', 500)->assertOk();
        $rows = app(TishCurrentStockService::class)->shoppingList($this->branch->id)->keyBy('product_id');

        $this->assertSame([1500.0, 1200.0], [(float) $rows[$cups->id]['buy_quantity'], (float) $rows[$oil->id]['buy_quantity']]);
        $this->get(route('inventory.shopping'))->assertOk()->assertSee('data-pack="500"', false);
    }

    #[Test]
    public function the_daily_count_is_the_costliest_use_and_what_the_manager_chose(): void
    {
        $daily = app(DailyCountService::class);
        $this->assertSame([], $daily->materials($this->branch->id));
        $materials = collect(range(1, 12))->map(fn (int $n): Product => $this->material("M{$n}", 'kg'));
        $this->shelf(...$materials->map(fn (Product $product, int $n): array => [$product, 10, $n + 1])->all())->assertOk();

        // Nothing sold yet: what is worth the most on the shelf.
        $this->assertSame($materials->reverse()->take(10)->pluck('id')->all(), $daily->materials($this->branch->id));
        // The cheap one that goes out in large amounts costs more every day than the dear one that stays.
        $this->used($materials[0], 90);
        $this->assertSame($materials[0]->id, $daily->materials($this->branch->id)[0]);

        // Remove one: the next takes its place. Add one that is not costly: it always stays.
        $set = fn (Product $product, bool $on) => $this->putJson(route('inventory.item.daily', $product), ['location_id' => $this->branch->id, 'daily' => $on]);
        $set($materials[11], false)->assertOk();
        $set($materials[1], true)->assertOk();
        $list = $daily->materials($this->branch->id);
        $this->assertCount(10, $list);
        $this->assertNotContains($materials[11]->id, $list);
        $this->assertSame([$materials[1]->id, $materials[0]->id], array_slice($list, 0, 2));
        $this->assertSame(20.0, (float) $this->balance($materials[1])[0] * 2);

        $materials[0]->update(['is_active' => false]);
        $this->assertNotContains($materials[0]->id, $daily->materials($this->branch->id));
    }

    #[Test]
    public function a_matching_count_is_on_record_and_the_page_says_what_was_counted_today(): void
    {
        [$meat, $milk] = [$this->material('Meat', 'kg'), $this->material('Milk', 'kg')];
        \App\Models\SystemSetting::set('timezone', 'Asia/Gaza');
        // One in the morning at the restaurant is still yesterday in UTC.
        $this->travelTo(BusinessTime::now()->setTime(1, 0)->utc());
        $this->shelf([$meat, 10, 40], [$milk, 5, 4])->assertOk();
        $this->travel(1)->days();
        $daily = app(DailyCountService::class);
        $this->assertSame([], $daily->countedOn($this->branch->id, BusinessTime::today()));

        $this->shelf([$meat, 10])->assertOk()->assertJson(['changed' => 0, 'message' => 'الكميات مطابقة لما في النظام، ولم يتغير شيء.']);

        $this->assertSame([$meat->id], array_keys($daily->countedOn($this->branch->id, BusinessTime::today())));
        $this->assertSame([], $daily->countedOn($this->branch->id + 1, BusinessTime::today()));
        $this->get(route('inventory.entry', ['show' => 'daily']))->assertOk()->assertSee('id="seDaily" dir="ltr">1/2', false)->assertSee('عُدّت اليوم 1:00 صباحًا');
        // Only the first count moved anything.
        $this->assertSame([2, 1], [DB::table('stock_movements')->count(), DB::table('accounting_journals')->count()]);
    }

    #[Test]
    public function the_count_says_what_is_missing_and_what_it_cost(): void
    {
        [$meat, $milk, $rice] = [$this->material('Meat', 'kg'), $this->material('Milk', 'kg'), $this->material('Rice', 'kg')];
        $this->assertSame('تم تحديث 3 مادة.', $this->shelf([$meat, 10, 40], [$milk, 5, 4], [$rice, 8, 2])->assertOk()->json('message'));

        $this->assertSame('تم تحديث 3 مادة. ناقص بقيمة ₪28: Meat 0.6 كغ، Milk 1 كغ. زائد بقيمة ₪4: Rice 2 كغ.',
            $this->shelf([$meat, 9.4], [$milk, 4], [$rice, 10])->assertOk()->json('message'));

        // What the cashier sold and the system could not take out is not missing.
        $this->used($meat, 0.1);
        DB::table('order_inventory_consumptions')->update(['inventory_mode' => 'pos_deferred']);
        $message = $this->shelf([$meat, 7.5])->assertOk()->json('message');
        $this->assertStringContainsString('ناقص بقيمة ₪20: Meat 0.5 كغ.', $message);
    }

    #[Test]
    public function only_who_may_edit_products_changes_how_they_are_counted(): void
    {
        $cups = $this->material('Cups');
        $this->pack($cups, 'carton', 500)->assertOk();
        $counter = User::factory()->create();
        $counter->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        $counter->givePermissionTo(Permission::findOrCreate('inventory.view', 'web'), Permission::findOrCreate('inventory.count', 'web'));
        $this->actingAs($counter);

        $this->pack($cups, 'carton', 1)->assertForbidden();
        $this->putJson(route('inventory.item.daily', $cups), ['location_id' => $this->branch->id, 'daily' => true])->assertForbidden();
        $page = $this->get(route('inventory.entry'))->assertOk()->assertSee('data-pack="500"', false)->getContent();
        $this->assertStringNotContainsString('<button type="button" class="se-star"', $page);
        $this->assertStringNotContainsString('data-pack-edit data-id', $page);
        $this->shelf([$cups, 1000, 0.2])->assertOk();

        // A manager of one branch does not choose for another.
        $counter->givePermissionTo(Permission::findOrCreate('products.update', 'web'));
        $other = Location::create(['name' => 'Other', 'code' => 'OT', 'type' => 'branch', 'is_active' => true]);
        $this->actingAs($counter->fresh())->putJson(route('inventory.item.daily', $cups), ['location_id' => $other->id, 'daily' => true])->assertForbidden();
        $this->putJson(route('inventory.item.daily', $cups), ['location_id' => $this->branch->id, 'daily' => true])->assertOk();
    }

    #[Test]
    public function the_new_columns_leave_and_come_back(): void
    {
        $migration = require database_path('migrations/2026_12_26_150000_add_packs_and_daily_count_to_materials.php');
        $has = fn (): array => [\Illuminate\Support\Facades\Schema::hasColumns('products', ['pack_unit', 'pack_size']),
            \Illuminate\Support\Facades\Schema::hasColumn('location_products', 'daily_count')];
        $migration->up();
        $this->assertSame([true, true], $has());
        $migration->down();
        $migration->down();
        $this->assertSame([false, false], $has());
        $migration->up();
        $this->assertSame([true, true], $has());
    }
}
