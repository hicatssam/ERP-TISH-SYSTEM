<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Module;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\Inventory\MenuDeductionService;
use App\Services\ModuleService;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MenuDeductionTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private Location $other;
    private User $admin;
    private Product $bun;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->other = Location::create(['name' => 'Other', 'code' => 'OT', 'type' => 'branch', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        foreach (['inventory', 'restaurant', 'recipes'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'name_ar' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        $this->bun = $this->product('Bun', true);
    }

    private function product(string $name, bool $raw = false): Product
    {
        $category = Category::firstOrCreate(['name' => 'Food'], ['name_ar' => 'طعام', 'is_active' => true]);

        return Product::create(['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => $raw ? 0 : 20,
            'is_active' => true, 'is_raw_material' => $raw, 'unit' => 'piece']);
    }

    private function dish(string $name, string $mode = 'auto', ?Location $at = null): RestaurantMenuItem
    {
        return RestaurantMenuItem::create(['location_id' => ($at ?? $this->branch)->id, 'product_id' => $this->product($name)->id,
            'display_name_ar' => $name, 'is_active' => true, 'show_in_pos' => true, 'inventory_mode' => $mode, 'requires_kitchen' => true]);
    }

    private function recipe(RestaurantMenuItem $dish, string $status = 'approved', ?Product $ingredient = null, float $yield = 1, bool $empty = false): Recipe
    {
        $version = (int) Recipe::withTrashed()->where('product_id', $dish->product_id)->max('version') + 1;
        $recipe = Recipe::create(['code' => "R-{$dish->product_id}-{$version}", 'product_id' => $dish->product_id, 'name' => 'Recipe', 'version' => $version,
            'yield_quantity' => $yield, 'status' => $status, 'is_active' => $status === 'approved', 'created_by' => $this->admin->id]);
        if (! $empty) {
            $recipe->items()->create(['ingredient_product_id' => ($ingredient ?? $this->bun)->id, 'quantity' => 1, 'waste_percent' => 0, 'sort_order' => 1]);
        }

        return $recipe;
    }

    /** One sold dish; its own counter went down when $missed. */
    private function sold(RestaurantMenuItem $dish, float $quantity, bool $missed, string $status = 'completed', int $daysAgo = 1): void
    {
        static $number = 0;
        $order = Order::create(['order_number' => 'ORD-MENU-'.(++$number), 'location_id' => $dish->location_id, 'status' => $status,
            'payment_arrangement' => 'pay_now', 'subtotal' => 10, 'total_amount' => 10, 'created_by' => $this->admin->id]);
        DB::table('orders')->where('id', $order->id)->update(['created_at' => now()->subDays($daysAgo)]);
        $item = OrderItem::create(['order_id' => $order->id, 'product_id' => $dish->product_id, 'product_name' => 'x',
            'quantity' => $quantity, 'unit_price' => 10, 'line_total' => 10]);
        DB::table('order_inventory_consumptions')->insert(['order_id' => $order->id, 'order_item_id' => $item->id,
            'location_id' => $dish->location_id, 'sold_product_id' => $dish->product_id,
            'stock_product_id' => $missed ? $dish->product_id : $this->bun->id,
            'source' => $missed ? 'product' : 'recipe', 'inventory_mode' => $missed ? 'pos_temporary' : 'auto', 'order_quantity' => $quantity,
            'consumed_quantity' => $quantity, 'unit_cost_snapshot' => 0, 'total_cost_snapshot' => 0, 'revision' => 0,
            'restored_at' => $status === 'cancelled' ? now() : null,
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

    private function row(RestaurantMenuItem $dish): array
    {
        return app(MenuDeductionService::class)->rows($this->branch)->firstWhere('id', $dish->id);
    }

    #[Test]
    public function every_dish_says_whether_it_takes_its_ingredients_and_why_not(): void
    {
        $ready = $this->dish('Ready');
        $this->recipe($ready);
        $none = $this->dish('None');
        $draft = $this->dish('Draft');
        $waiting = $this->recipe($draft, 'draft');
        $bare = $this->dish('Bare', 'recipe');
        $this->recipe($bare, empty: true);
        $archived = $this->dish('Archived');
        $this->recipe($archived, 'archived');
        $deleted = $this->dish('Deleted');
        $this->recipe($deleted)->delete();
        $yield = $this->dish('Yield');
        $this->recipe($yield, yield: 0);
        $stopped = $this->product('Old cheese', true);
        $gone = $this->dish('Gone');
        $this->recipe($gone, ingredient: $stopped);
        $stopped->update(['is_active' => false]);
        $water = $this->dish('Water', 'product');
        $wrong = $this->dish('Wrong mode', 'product');
        $kept = $this->recipe($wrong);

        $this->assertSame('ready', $this->row($ready)['state']);
        $this->assertSame('as_is', $this->row($water)['state']);
        foreach ([[$none, 'لا توجد له وصفة'], [$draft, 'وصفته مكتوبة، وتنتظر الاعتماد'], [$bare, 'وصفته بلا مكوّنات'],
            [$archived, 'وصفته مؤرشفة'], [$deleted, 'وصفته محذوفة'], [$yield, 'ناتج الوصفة غير صحيح'],
            [$gone, 'في وصفته مادة موقوفة: Old cheese'], [$wrong, 'وصفته جاهزة، لكنه مضبوط على البيع من رصيده']] as [$dish, $reason]) {
            $row = $this->row($dish);
            $this->assertSame(['fix', $reason], [$row['state'], $row['reason']], $dish->display_name_ar);
        }
        $this->assertSame($waiting->id, $this->row($draft)['recipe_id']);
        $this->assertNull($this->row($deleted)['recipe_id']);
        $this->assertSame([true, $kept->id], [$this->row($wrong)['can_switch'], $this->row($wrong)['recipe_id']]);
    }

    /** The page is only worth reading if a sale does exactly what it says. */
    #[Test]
    public function the_page_and_a_real_sale_agree(): void
    {
        $this->actingAs($this->admin);
        $ready = $this->dish('Ready');
        $this->recipe($ready);
        $none = $this->dish('None');
        $draft = $this->dish('Draft');
        $this->recipe($draft, 'draft');
        $wrong = $this->dish('Wrong mode', 'product');
        $this->recipe($wrong);
        Inventory::create(['location_id' => $this->branch->id, 'product_id' => $this->bun->id, 'quantity' => 100, 'reserved_quantity' => 0, 'unit_cost' => 1]);

        foreach ([$ready, $none, $draft, $wrong] as $index => $dish) {
            $order = Order::create(['order_number' => 'ORD-REAL-'.$index, 'location_id' => $this->branch->id, 'status' => 'draft',
                'order_type' => 'restaurant', 'order_source' => 'restaurant_pos', 'restaurant_service_type' => 'takeaway',
                'payment_arrangement' => 'pay_now', 'subtotal' => 20, 'total_amount' => 20, 'created_by' => $this->admin->id]);
            OrderItem::create(['order_id' => $order->id, 'product_id' => $dish->product_id, 'product_name' => 'x',
                'quantity' => 1, 'unit_price' => 20, 'line_total' => 20]);
            app(RestaurantOrderInventoryService::class)->consumeForConfirmation($order->fresh(), $this->admin);
            $source = DB::table('order_inventory_consumptions')->where('order_id', $order->id)->pluck('source')->unique()->all();
            $this->assertSame([$this->row($dish)['state'] === 'ready' ? 'recipe' : 'product'], $source, $dish->display_name_ar);
        }
    }

    #[Test]
    public function sales_without_ingredients_are_counted_and_put_the_dish_on_top(): void
    {
        $small = $this->dish('Small');
        $big = $this->dish('Big');
        $ready = $this->dish('Ready');
        $this->recipe($ready);
        $water = $this->dish('Water', 'product');
        $this->sold($small, 2, true);
        $this->sold($big, 9, true);
        $this->sold($big, 5, true, 'cancelled');
        $this->sold($big, 7, true, daysAgo: 40);
        // Taken off the invoice later and written off: used, but not sold.
        $this->sold($big, 4, true);
        OrderItem::query()->latest('id')->firstOrFail()->update(['quantity' => 0]);
        $this->sold($ready, 30, false);
        $this->sold($ready, 1, true);
        $this->sold($water, 50, true);

        $rows = app(MenuDeductionService::class)->rows($this->branch);
        $this->assertSame([$big->id, $small->id, $ready->id, $water->id], $rows->pluck('id')->all());
        $this->assertSame([9.0, 2.0, 1.0, 0.0], $rows->pluck('missed')->all());
        $this->assertSame([9.0, 2.0, 31.0, 50.0], $rows->pluck('sold')->all());

        $this->actingAs($this->admin)->get(route('inventory.menu', ['location_id' => $this->branch->id]))->assertOk()
            ->assertSee(route('production.recipes.create', ['product_id' => $big->product_id]), false)
            ->assertSee('أضف وصفة')->assertSee('يُباع جاهزاً');
        $this->get(route('production.recipes.create', ['product_id' => $big->product_id]))->assertOk()
            ->assertSeeInOrder(['value="'.$big->product_id.'"', 'selected'], false);
    }

    #[Test]
    public function the_source_changes_alone_and_is_written_down(): void
    {
        $water = $this->dish('Water');
        $before = $water->fresh()->getAttributes();

        $this->actingAs($this->admin)->patch(route('inventory.menu.update', $water), ['mode' => 'product'])
            ->assertRedirect(route('inventory.menu', ['location_id' => $this->branch->id]));
        $changed = array_keys(array_diff_assoc($water->fresh()->getAttributes(), $before));
        $this->assertSame([], array_diff($changed, ['inventory_mode', 'updated_at']));
        $this->assertSame('as_is', $this->row($water)['state']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'menu_item.stock_source_changed', 'record_id' => $water->id]);
        $this->patchJson(route('inventory.menu.update', $water), ['mode' => 'recipe'])->assertStatus(422);
        $this->assertSame('product', $water->fresh()->inventory_mode);
    }

    #[Test]
    public function the_page_and_its_button_follow_permissions_and_branch(): void
    {
        $here = $this->dish('Here');
        $there = $this->dish('There', at: $this->other);

        $this->actingAs($this->worker())->get(route('inventory.menu'))->assertForbidden();
        $viewer = $this->worker('inventory.view');
        $this->actingAs($viewer)->get(route('inventory.menu', ['location_id' => $this->other->id]))->assertOk()
            ->assertSee('Here')->assertDontSee('There')->assertDontSee('أضف وصفة')->assertDontSee('يُباع جاهزاً</button>', false);
        $this->patch(route('inventory.menu.update', $here), ['mode' => 'product'])->assertForbidden();

        $this->actingAs($this->worker('inventory.view', 'restaurant_menu.manage'));
        $this->patch(route('inventory.menu.update', $there), ['mode' => 'product'])->assertForbidden();
        $this->patch(route('inventory.menu.update', $here), ['mode' => 'product'])->assertRedirect();
        $this->assertSame(['product', 'auto'], [$here->fresh()->inventory_mode, $there->fresh()->inventory_mode]);

        Module::query()->where('code', 'recipes')->update(['is_active' => false]);
        app(ModuleService::class)->invalidate();
        $this->actingAs($this->admin)->get(route('inventory.menu'))->assertStatus(404);
    }

    #[Test]
    public function the_count_keeps_dishes_apart_from_what_is_on_the_shelf(): void
    {
        $dish = $this->dish('Burger');
        $water = $this->dish('Water', 'product');
        $cola = $this->dish('Cola');
        foreach ([[$dish->product, 0], [$water->product, 0], [$cola->product, 1.5]] as [$product, $cost]) {
            Inventory::create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'quantity' => -3, 'reserved_quantity' => 0, 'unit_cost' => $cost]);
        }

        $rows = $this->actingAs($this->admin)->get(route('inventory.entry', ['location_id' => $this->branch->id]))->assertOk()
            ->assertSee('وجبات المنيو')->viewData('rows')->keyBy('id');
        $this->assertSame([true, false, false, false],
            [$rows[$dish->product_id]['dish'], $rows[$water->product_id]['dish'], $rows[$cola->product_id]['dish'], $rows[$this->bun->id]['dish']]);
    }
}
