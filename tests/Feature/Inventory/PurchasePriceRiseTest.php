<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialPeriod;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Procurement\GoodsReceiptService;
use App\Services\Procurement\PurchaseOrderService;
use App\Services\Procurement\PurchasePriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchasePriceRiseTest extends TestCase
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
        FinancialPeriod::query()->delete();
        FinancialPeriod::query()->create(['name' => 'Years', 'year' => today()->year, 'month' => today()->month, 'start_date' => today()->subYears(2),
            'end_date' => today()->addYear(), 'status' => 'open', 'created_by' => $this->admin->id]);
        $this->actingAs($this->admin);
    }

    private function material(string $name, string $unit = 'kg'): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);

        return Product::create(['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 0,
            'is_active' => true, 'is_raw_material' => true, 'unit' => $unit]);
    }

    /** @param array<string, mixed> $with */
    private function buy(string $supplier, Product $product, float $price, array $with = [])
    {
        $known = Supplier::query()->where('name', $supplier)->value('id');

        return $this->post(route('procurement.receive.store'), ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'supplier_id' => $known, 'new_supplier_name' => $known ? null : $supplier,
            'items' => [$with + ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => $price]]])->assertSessionHasNoErrors();
    }

    /** @return Collection<int, string> */
    private function told(?User $user = null): Collection
    {
        return DB::table('notifications')->where('notifiable_id', ($user ?? $this->admin)->id)->orderBy('created_at')->pluck('data')
            ->map(fn (string $data): array => json_decode($data, true))->where('type', 'purchase_price_rise')->pluck('message')->values();
    }

    private function usedDaily(Product $product, float $quantity): void
    {
        $order = Order::create(['order_number' => 'ORD-'.$product->id, 'location_id' => $this->branch->id, 'status' => 'completed',
            'payment_arrangement' => 'pay_now', 'subtotal' => 10, 'total_amount' => 10, 'created_by' => $this->admin->id]);
        foreach (range(0, 14) as $day) {
            $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'Meal',
                'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);
            DB::table('order_inventory_consumptions')->insert(['order_id' => $order->id, 'order_item_id' => $item->id,
                'location_id' => $this->branch->id, 'sold_product_id' => $product->id, 'stock_product_id' => $product->id,
                'source' => 'recipe', 'inventory_mode' => 'recipe', 'order_quantity' => 1, 'consumed_quantity' => $day < 14 ? $quantity : 0,
                'unit_cost_snapshot' => 0, 'total_cost_snapshot' => 0, 'revision' => 0,
                'created_at' => now()->subDays($day)->addMinute(), 'updated_at' => now()]);
        }
    }

    #[Test]
    public function a_dearer_delivery_is_announced_with_what_it_costs_in_a_month(): void
    {
        $meat = $this->material('Meat');
        $this->buy('ملحمة 1', $meat, 40)->assertSessionHas('success', fn (string $text): bool => ! str_contains($text, 'بدل'));
        $this->travel(1)->days();
        $this->usedDaily($meat, 2);

        // Another supplier counts as well: what matters is what was paid.
        $this->buy('ملحمة 2', $meat, 45)->assertSessionHas('success', fn (string $text): bool => str_contains($text, 'Meat أصبح ₪45 للكغ بدل ₪40، أغلى 12.5%'));
        $this->assertCount(1, $this->told());
        $this->assertMatchesRegularExpression('/^Meat أصبح ₪45 للكغ بدل ₪40، أغلى 12\.5%، بزيادة نحو ₪(29\d|30\d) شهريًا\. المورد: ملحمة 2\.$/u', $this->told()[0]);

        // The same price again, a small change and a fall are not news.
        foreach ([45, 46.5, 41] as $price) {
            $this->travel(1)->days();
            $this->buy('ملحمة 1', $meat, $price);
        }
        $this->assertCount(1, $this->told());
    }

    #[Test]
    public function a_carton_and_loose_pieces_are_compared_by_the_piece(): void
    {
        $cups = $this->material('Cups', 'piece');
        $cups->update(['pack_unit' => 'carton', 'pack_size' => 700]);
        $this->buy('مورد', $cups, 100, ['unit' => 'pack', 'factor' => 700, 'quantity' => 2]);
        $this->travel(1)->days();
        // 105 for the same carton is exactly 5% more, though one cup is 0.1429 in both rounded prices.
        $this->buy('مورد', $cups, 105, ['unit' => 'pack', 'factor' => 700, 'quantity' => 2]);
        $this->travel(1)->days();
        $this->buy('مورد', $cups, 0.3, ['unit' => 'base', 'factor' => 1, 'quantity' => 50]);

        $this->assertSame(['Cups أصبح ₪0.15 للقطعة بدل ₪0.1429، أغلى 5%. المورد: مورد.', 'Cups أصبح ₪0.3 للقطعة بدل ₪0.15، أغلى 100%. المورد: مورد.'], $this->told()->all());
        $this->get(route('inventory.item', ['product' => $cups, 'location_id' => $this->branch->id]))->assertOk()
            ->assertSeeInOrder(['أسعار الشراء', '₪0.3', '+100%', 'كرتونة ₪105', '+5%', 'كرتونة ₪100']);
    }

    #[Test]
    public function the_stock_list_keeps_a_rise_for_a_month(): void
    {
        [$meat, $milk, $barley] = [$this->material('Meat'), $this->material('Milk'), $this->material('Barley')];
        $risen = fn (): array => app(PurchasePriceService::class)->risen()->map(fn (array $rise): array => [$rise['before'], $rise['price']])->all();
        $this->travel(-40)->days();
        foreach ([[$meat, 40], [$milk, 4], [$barley, 5]] as [$product, $price]) {
            $this->buy('مورد', $product, $price);
        }
        $this->travel(20)->days();
        $this->buy('مورد', $meat, 44);
        $this->travel(20)->days();
        // Bought again at the new price: it is still dearer than a month ago. Milk went up and came back.
        $this->buy('مورد', $meat, 44);
        $this->buy('مورد', $milk, 6);
        $this->travel(1)->hours();
        $this->buy('مورد', $milk, 4);

        $this->assertSame([$meat->id => [40.0, 44.0]], $risen());
        $this->get(route('inventory.index'))->assertOk()->assertSeeInOrder(['ارتفع سعرها', '<b>1</b>'], false)->assertSee('أصبح ₪44 للكغ بدل ₪40، أغلى 10%');
        $this->get(route('inventory.index', ['stock' => 'dearer']))->assertOk()
            ->assertViewHas('paginator', fn ($rows): bool => collect($rows->items())->pluck('name')->all() === ['Meat']);

        $this->travel(35)->days();
        $this->assertSame([], $risen());
        $this->get(route('inventory.index'))->assertOk()->assertDontSee('ارتفع سعرها');
    }

    #[Test]
    public function the_day_is_compared_with_what_was_paid_before_it(): void
    {
        $meat = $this->material('Meat');
        $this->buy('مورد', $meat, 40);
        $this->travelTo(now()->addDay()->setTime(10, 0));
        // Two deliveries on one day: the second is not compared with the first.
        $this->buy('مورد', $meat, 45);
        $this->travel(1)->hours();
        $this->buy('مورد', $meat, 45);
        $day = fn (int $branch): array => app(PurchasePriceService::class)->risenBetween($branch, now()->startOfDay(), now()->endOfDay())->all();

        $this->assertSame([12.5], array_column($day($this->branch->id), 'percent'));
        $this->assertSame([], $day($this->branch->id + 1));
        $this->travel(1)->days();
        $this->assertSame([], $day($this->branch->id));
    }

    #[Test]
    public function an_ordered_delivery_is_compared_too_and_only_buyers_are_told(): void
    {
        $meat = $this->material('Meat');
        $this->buy('مورد', $meat, 40);
        $people = [];
        foreach (['purchase_orders.approve', 'inventory.view'] as $permission) {
            $people[$permission] = $user = User::factory()->create();
            $user->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $supplier = Supplier::query()->sole();
        $orders = app(PurchaseOrderService::class);
        $order = $orders->create(['supplier_id' => $supplier->id, 'location_id' => $this->branch->id, 'currency_id' => $supplier->currency_id,
            'order_date' => today()->toDateString(), 'items' => [['product_id' => $meat->id, 'ordered_quantity' => 3, 'unit_price' => 50]]], $this->admin);
        $order = $orders->approve($orders->submit($order, $this->admin), $this->admin);
        $receipt = app(GoodsReceiptService::class)->create(['purchase_order_id' => $order->id, 'items' => [
            ['purchase_order_item_id' => $order->items()->sole()->id, 'received_quantity' => 3, 'accepted_quantity' => 3]]], $this->admin);
        // A draft is not a purchase yet.
        $this->assertSame([], app(PurchasePriceService::class)->risen()->all());

        $this->post(route('goods-receipts.post', $receipt))->assertSessionHasNoErrors();

        $this->assertSame(['Meat أصبح ₪50 للكغ بدل ₪40، أغلى 25%. المورد: مورد.'], $this->told()->all());
        $this->assertCount(1, $this->told($people['purchase_orders.approve']));
        $this->assertCount(0, $this->told($people['inventory.view']));
        $this->assertSame(2, GoodsReceipt::query()->where('status', 'posted')->count());
    }

    #[Test]
    public function the_receiving_page_knows_the_last_price_paid(): void
    {
        [$cups, $new] = [$this->material('Cups', 'piece'), $this->material('New')];
        $cups->update(['pack_unit' => 'carton', 'pack_size' => 500]);
        $this->buy('مورد الكاسات', $cups, 100, ['unit' => 'pack', 'factor' => 500]);

        $products = $this->get(route('procurement.receive'))->assertOk()->viewData('products')->keyBy('id');
        $this->assertSame([0.2, 'مورد الكاسات'], [$products[$cups->id]['last']['price'], $products[$cups->id]['last']['supplier']]);
        $this->assertNull($products[$new->id]['last']);
    }
}
