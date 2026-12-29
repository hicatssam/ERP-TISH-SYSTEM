<?php

namespace Tests\Feature\Inventory;

use App\Models\Inventory;
use App\Models\Module;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Services\Inventory\RecipeUsageService;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** What the sales should have used by the recipes, what the stock lost, and what each dish costs to make. */
class RecipeUsageTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    private Product $meat;
    private Product $sauce;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        Module::query()->updateOrCreate(['code' => 'recipes'], ['name' => 'recipes', 'type' => 'core', 'is_active' => true]);
        app(ModuleService::class)->invalidate();
        foreach (['recipes.view', 'recipes.cost.view', 'recipes.create', 'restaurant_menu.manage'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $this->meat = $this->material('لحم', 40);
        $this->sauce = $this->material('صوص', 0);
    }

    private function material(string $name, float $cost): Product
    {
        $material = Product::create(['category_id' => $this->dishes[0]->category_id, 'name' => $name, 'name_ar' => $name, 'sku' => $name, 'barcode' => $name,
            'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true, 'unit' => 'kg']);
        Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $material->id, 'quantity' => 50, 'reserved_quantity' => 0, 'unit_cost' => $cost]);

        return $material;
    }

    /** @param array<int, array{0:Product, 1:float, 2?:float}> $items material, quantity, waste percent */
    private function recipe(Product $dish, array $items): void
    {
        RestaurantMenuItem::query()->where('product_id', $dish->id)->update(['inventory_mode' => 'auto']);
        $recipe = Recipe::create(['code' => "R{$dish->id}", 'product_id' => $dish->id, 'name' => 'وصفة', 'version' => 1, 'yield_quantity' => 1,
            'status' => 'approved', 'is_active' => true, 'created_by' => $this->admin->id]);
        foreach ($items as $i => $item) {
            $recipe->items()->create(['ingredient_product_id' => $item[0]->id, 'quantity' => $item[1], 'expected_waste_percent' => $item[2] ?? 0, 'unit_snapshot' => 'kg', 'sort_order' => $i]);
        }
    }

    #[Test]
    public function the_waste_written_in_a_recipe_leaves_the_stock_with_the_sale(): void
    {
        $this->recipe($this->dishes[0], [[$this->meat, 0.2, 10]]);
        $this->sale();                                                      // two of them: 0.4 and a tenth
        $this->assertSame(0.44, round((float) DB::table('order_inventory_consumptions')->where('stock_product_id', $this->meat->id)->value('consumed_quantity'), 3));
        $this->assertSame(49.56, round((float) Inventory::query()->where('product_id', $this->meat->id)->value('quantity'), 3));
        // The page of the recipe and the cost say the same.
        $cost = $this->actingAs($this->admin)->get(route('inventory.menu'))->assertOk()->viewData('groups')['ready'][0]['costs'][0];
        $this->assertSame([10.0, 8.8, 88], [$cost['price'], $cost['cost'], $cost['share']]);
    }

    #[Test]
    public function a_month_sold_before_the_recipes_were_ready_still_shows_what_it_used(): void
    {
        $this->sale();                                                      // sold from its own counter
        $this->recipe($this->dishes[0], [[$this->meat, 0.2]]);
        $this->recipe($this->dishes[1], [[$this->meat, 0.1], [$this->sauce, 0.05]]);
        $this->at('2026-12-24 13:00');
        $this->sale();
        $before = [DB::table('stock_movements')->count(), DB::table('order_inventory_consumptions')->count(), (string) Inventory::query()->where('product_id', $this->meat->id)->value('quantity')];

        $usage = app(RecipeUsageService::class)->forPeriod($this->branch->id, '2026-12-01', '2026-12-31');
        $meat = $usage['materials']->firstWhere('product_id', $this->meat->id);
        $this->assertSame([1.0, 0.5, 40.0], [$meat['expected'], $meat['deducted'], $meat['cost']]);
        // The dish with the unpriced sauce has no cost: it is not called cheap.
        $this->assertSame([[40.0, 32.0, null], [30.0, null, 'بلا سعر: صوص']],
            $usage['dishes']->sortByDesc('revenue')->map(fn (array $dish): array => [$dish['revenue'], $dish['cost'], $dish['problem']])->values()->all());
        $this->assertSame([70.0, 40.0, 32.0], [$usage['revenue'], $usage['known'], $usage['cost']]);
        $this->assertSame([['صوص', 30.0]], $usage['unpriced']->map(fn (array $row): array => [$row['name'], $row['revenue']])->all());

        $this->actingAs($this->admin)->get(route('inventory.usage', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))->assertOk()
            ->assertSee('57%')->assertSee('بلا سعر شراء')->assertSee('0.5 كغ لم تُخصم');
        $this->get(route('inventory.menu'))->assertOk()->assertSee('تكلفته ناقصة');
        $this->assertSame($before, [DB::table('stock_movements')->count(), DB::table('order_inventory_consumptions')->count(), (string) Inventory::query()->where('product_id', $this->meat->id)->value('quantity')]);
    }

    #[Test]
    public function a_dish_without_a_recipe_is_named_and_one_bought_ready_costs_its_price(): void
    {
        RestaurantMenuItem::query()->where('product_id', $this->dishes[1]->id)->update(['inventory_mode' => 'auto']);
        $this->sale();
        $usage = app(RecipeUsageService::class)->forPeriod($this->branch->id, '2026-12-24', '2026-12-24');
        $this->assertSame([[8.0, null], [null, 'لا توجد له وصفة جاهزة']], $usage['dishes']->map(fn (array $dish): array => [$dish['cost'], $dish['problem']])->all());
        $this->assertSame([$this->dishes[0]->id], $usage['materials']->pluck('product_id')->all());
        $this->assertSame(0.0, app(RecipeUsageService::class)->forPeriod($this->branch->id, '2026-12-23', '2026-12-23')['revenue']);
    }

    #[Test]
    public function costs_are_for_whoever_may_see_them(): void
    {
        $this->recipe($this->dishes[0], [[$this->meat, 0.2]]);
        $this->sale();
        $keeper = $this->person('أمين المخزن');
        $keeper->givePermissionTo('inventory.view');
        $this->actingAs($keeper)->get(route('inventory.menu'))->assertOk()->assertDontSee('تكلفته وسعره');
        $this->get(route('inventory.usage'))->assertOk()->assertSee('لحم')->assertDontSee('تكلفتها حسب الوصفات')->assertDontSee('₪');
        $this->actingAs($this->person('بلا صلاحية'))->get(route('inventory.usage'))->assertForbidden();
    }
}
