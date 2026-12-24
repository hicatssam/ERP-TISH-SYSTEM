<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\TishCurrentStockService;
use App\Support\BusinessTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockPagesTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private Location $other;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->other = Location::create(['name' => 'Other', 'code' => 'OT', 'type' => 'branch', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
    }

    private function material(string $name, float $quantity, float $minimum = 0, string $unit = 'kg', ?Location $at = null): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 0,
            'is_active' => true, 'is_raw_material' => true, 'unit' => $unit]);
        $at ??= $this->branch;
        Inventory::create(['location_id' => $at->id, 'product_id' => $product->id, 'quantity' => $quantity, 'reserved_quantity' => 0, 'unit_cost' => 4]);
        LocationProduct::create(['location_id' => $at->id, 'product_id' => $product->id, 'is_available' => true, 'minimum_stock_level' => $minimum]);

        return $product;
    }

    private function used(Product $product, float $quantity, int $daysAgo, bool $restored = false): void
    {
        static $number = 0;
        $order = Order::create(['order_number' => 'ORD-USE-'.(++$number), 'location_id' => $this->branch->id, 'status' => 'completed',
            'payment_arrangement' => 'pay_now', 'subtotal' => 10, 'total_amount' => 10, 'created_by' => $this->admin->id]);
        $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);
        DB::table('order_inventory_consumptions')->insert(['order_id' => $order->id, 'order_item_id' => $item->id,
            'location_id' => $this->branch->id, 'sold_product_id' => $product->id, 'stock_product_id' => $product->id,
            'source' => 'product', 'inventory_mode' => 'auto', 'order_quantity' => 1, 'consumed_quantity' => $quantity,
            'unit_cost_snapshot' => 0, 'total_cost_snapshot' => 0, 'revision' => 0, 'restored_at' => $restored ? now() : null,
            'created_at' => now()->subDays($daysAgo), 'updated_at' => now()]);
    }

    private function worker(string ...$permissions): User
    {
        $user = User::factory()->create();
        $user->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    #[Test]
    public function the_shopping_list_holds_what_ran_out_what_is_low_and_what_will_not_last(): void
    {
        $this->freezeTime();
        $fast = $this->material('Fast', 5);
        $this->used($fast, 10, 10);
        $this->used($fast, 10, 1);
        $this->used($fast, 500, 1, restored: true);
        $this->material('Low', 4, 5, 'piece');
        $this->material('Gone', 0);
        $this->material('Plenty', 100, 5);
        $this->material('Elsewhere', 0, 5, at: $this->other);

        $rows = app(TishCurrentStockService::class)->shoppingList($this->branch->id)->keyBy('name');

        // Two kilos a day over ten days; what a cancelled order gave back is not use.
        $this->assertSame(['Gone', 'Fast', 'Low'], $rows->keys()->all());
        $this->assertEqualsWithDelta(2.0, $rows['Fast']['daily'], 0.0001);
        $this->assertSame(2, $rows['Fast']['days_left']);
        $this->assertSame(9.0, $rows['Fast']['buy_quantity']);
        $this->assertSame(6.0, $rows['Low']['buy_quantity']);
        // Nothing says how much of it is normal, so no number is invented.
        $this->assertSame(0.0, $rows['Gone']['buy_quantity']);

        $this->actingAs($this->admin)->get(route('inventory.shopping', ['location_id' => $this->branch->id]))
            ->assertOk()->assertSee('data-name="Fast"', false)->assertDontSee('data-name="Plenty"', false)->assertDontSee('data-name="Elsewhere"', false);
        $listed = $this->get(route('inventory.index', ['stock' => 'buy', 'location_id' => $this->branch->id]))->assertOk()->viewData('paginator');
        $this->assertSame(['Fast', 'Gone', 'Low'], collect($listed->items())->pluck('name')->sort()->values()->all());
        $this->get(route('procurement.receive', ['need' => [$fast->id => '9', 77 => 'x']]))->assertOk()
            ->assertViewHas('need', [$fast->id => 9.0, 77 => null]);
    }

    #[Test]
    public function too_little_history_gives_no_forecast(): void
    {
        $meat = $this->material('Meat', 5);
        $this->used($meat, 5, 1);

        $row = app(TishCurrentStockService::class)->items($this->branch->id, false)->firstWhere('product_id', $meat->id);

        $this->assertNull($row['days_left']);
        $this->assertFalse($row['buy']);
    }

    #[Test]
    public function the_item_card_and_its_actions_follow_permissions_and_branch(): void
    {
        $meat = $this->material('Meat', 5);
        $foreign = $this->material('Foreign', 5, at: $this->other);
        $viewer = $this->worker('inventory.view');
        $card = route('inventory.item', $meat);

        $this->actingAs($viewer)->get($card)->assertOk()->assertSee('Meat')
            ->assertDontSee('data-pane="count"', false)->assertDontSee('data-pane="off"', false)->assertDontSee('data-pane="minimum"', false);
        $this->get(route('inventory.item', $foreign))->assertNotFound();
        $this->get(route('inventory.item', [$foreign, 'location_id' => $this->other->id]))->assertForbidden();
        $this->get(route('inventory.shopping', ['location_id' => $this->other->id]))->assertForbidden();
        $this->postJson(route('inventory.item.minimum', $meat), ['minimum' => 3])->assertForbidden();
        $this->actingAs($this->worker())->get($card)->assertForbidden();

        $manager = $this->worker('inventory.view', 'inventory.count', 'inventory.adjust', 'products.update');
        $this->actingAs($manager)->get($card)->assertOk()->assertSee('data-pane="count"', false)
            ->assertSee('data-pane="off"', false)->assertSee('data-pane="minimum"', false);
    }

    #[Test]
    public function the_alert_level_changes_only_itself(): void
    {
        $meat = $this->material('Meat', 5);
        LocationProduct::query()->where('product_id', $meat->id)->update(['is_available' => false, 'local_selling_price' => 12]);
        $manager = $this->worker('inventory.view', 'products.update');

        $this->actingAs($manager)->postJson(route('inventory.item.minimum', $meat), ['minimum' => -1])->assertUnprocessable();
        $this->postJson(route('inventory.item.minimum', $meat), ['minimum' => 7.5])->assertOk();
        $this->postJson(route('inventory.item.minimum', $meat), ['minimum' => 7, 'location_id' => $this->other->id])->assertForbidden();

        $link = LocationProduct::query()->where('product_id', $meat->id)->sole();
        $this->assertSame(['7.500', false, '12.00'], [$link->minimum_stock_level, $link->is_available, $link->local_selling_price]);
        $this->assertSame(5.0, (float) Inventory::query()->where('product_id', $meat->id)->sole()->quantity);
        $this->assertSame(0, StockMovement::query()->count());
    }

    #[Test]
    public function movements_are_found_by_material_kind_and_restaurant_day(): void
    {
        $meat = $this->material('Meat', 5);
        $rice = $this->material('Rice', 5);
        $foreign = $this->material('Foreign', 5, at: $this->other);
        $add = fn (Product $product, string $type, string $reason, $at, ?Location $location = null) => StockMovement::query()->create([
            'location_id' => ($location ?? $this->branch)->id, 'product_id' => $product->id, 'movement_type' => $type, 'reason' => $reason,
            'quantity' => 1, 'balance_before' => 5, 'balance_after' => 4, 'created_by' => $this->admin->id, 'created_at' => $at]);
        [$start] = BusinessTime::dayBounds('2026-12-20');
        $sale = $add($meat, 'out', 'order_sale', $start->addMinute());
        $before = $add($meat, 'out', 'waste', $start->subMinute());
        $receipt = $add($rice, 'in', 'purchase_receipt', $start->addHour());
        $add($foreign, 'out', 'order_sale', $start->addHour(), $this->other);
        $user = $this->worker('inventory.view');
        $ids = fn (array $query): array => collect($this->actingAs($user)->get(route('inventory.movements', $query))
            ->assertOk()->viewData('movements')->items())->pluck('id')->sort()->values()->all();

        $this->assertSame([$sale->id, $before->id, $receipt->id], $ids([]));
        $this->assertSame([$sale->id, $receipt->id], $ids(['date_from' => '2026-12-20', 'date_to' => '2026-12-20']));
        $this->assertSame([$before->id], $ids(['date_to' => '2026-12-19']));
        $this->assertSame([$receipt->id], $ids(['q' => 'Rice']));
        $this->assertSame([$sale->id, $before->id], $ids(['product_id' => $meat->id]));
        $this->assertSame([$before->id], $ids(['group' => 'waste']));
        $this->assertSame([$receipt->id], $ids(['reason' => 'purchase_receipt']));
        $this->assertSame([], $ids(['location_id' => $this->other->id]));

        // A count is neither in nor out by type; its sign comes from the balance.
        StockMovement::query()->create(['location_id' => $this->branch->id, 'product_id' => $rice->id, 'movement_type' => 'adjustment',
            'reason' => 'stock_count_adjustment', 'quantity' => 12.5, 'balance_before' => 0, 'balance_after' => 12.5,
            'created_by' => $this->admin->id, 'created_at' => now()]);
        $this->get(route('inventory.movements', ['group' => 'count']))->assertSee('+12.5')->assertDontSee('-12.5');
        $this->get(route('inventory.item', $rice))->assertSee('+12.5')->assertDontSee('-12.5');
    }
}
