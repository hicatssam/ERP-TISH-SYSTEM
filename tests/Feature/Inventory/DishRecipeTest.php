<?php

namespace Tests\Feature\Inventory;

use App\Models\Inventory;
use App\Models\ModifierGroup;
use App\Models\Module;
use App\Models\Product;
use App\Models\ProductModifierGroup;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** The recipe of a dish written on one page: in use once saved, and never one that stops the cashier. */
class DishRecipeTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    private Product $meat;
    private Product $bread;
    private RestaurantMenuItem $dish;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        Module::query()->updateOrCreate(['code' => 'recipes'], ['name' => 'recipes', 'type' => 'core', 'is_active' => true]);
        app(ModuleService::class)->invalidate();
        foreach (['inventory.view', 'recipes.view', 'recipes.cost.view', 'recipes.manage', 'recipes.approve', 'restaurant_menu.manage'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $this->meat = $this->material('لحم', 40);
        $this->bread = $this->material('خبز', 1);
        $this->dish = RestaurantMenuItem::query()->where('product_id', $this->dishes[0]->id)->firstOrFail();
    }

    private function material(string $name, float $cost): Product
    {
        $material = Product::create(['category_id' => $this->dishes[0]->category_id, 'name' => $name, 'name_ar' => $name, 'sku' => $name, 'barcode' => $name,
            'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true, 'unit' => 'kg']);
        Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $material->id, 'quantity' => 50, 'reserved_quantity' => 0, 'unit_cost' => $cost]);

        return $material;
    }

    /** @param array<int, array{0:Product, 1:float, 2?:float}> $items */
    private function write(array $items, array $with = [])
    {
        return $this->actingAs($this->admin)->put(route('inventory.menu.recipe.save', $this->dish), $with + ['items' => array_map(
            fn (array $item): array => ['ingredient_product_id' => $item[0]->id, 'quantity' => $item[1], 'expected_waste_percent' => $item[2] ?? null], $items)]);
    }

    private function stock(Product $product): float
    {
        return round((float) Inventory::query()->where('product_id', $product->id)->value('quantity'), 3);
    }

    #[Test]
    public function a_saved_recipe_is_deducted_by_the_next_sale(): void
    {
        $this->write([[$this->meat, 0.2, 10], [$this->bread, 0.1]])->assertSessionHasNoErrors()->assertRedirect(route('inventory.menu', ['location_id' => $this->branch->id]));
        $this->assertSame('auto', $this->dish->fresh()->inventory_mode);
        $plate = $this->stock($this->dishes[0]);
        $this->sale();                                                      // two of the dish
        $this->assertSame([49.56, 49.8, $plate], [$this->stock($this->meat), $this->stock($this->bread), $this->stock($this->dishes[0])]);

        // Written again: one recipe in use, and the page opens on it.
        $this->write([[$this->meat, 0.3]])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], [Recipe::query()->where('product_id', $this->dish->product_id)->where('is_active', true)->count(), Recipe::query()->where('product_id', $this->dish->product_id)->count()]);
        $this->assertSame([['id' => $this->meat->id, 'quantity' => 0.3, 'waste' => 0.0]], $this->actingAs($this->admin)->get(route('inventory.menu.recipe', $this->dish))->assertOk()->viewData('items'));
        $this->sale();
        $this->assertSame([48.96, 49.8], [$this->stock($this->meat), $this->stock($this->bread)]);
    }

    #[Test]
    public function a_recipe_that_would_stop_a_sale_is_not_kept(): void
    {
        $this->bread->update(['is_active' => false]);
        $this->write([[$this->meat, 0.2], [$this->bread, 0.1]])->assertSessionHasErrors('items.1.ingredient_product_id');
        $this->write([[$this->meat, 0.2], [$this->meat, 0.1]])->assertSessionHasErrors();
        $this->write([[$this->dishes[0], 1]])->assertSessionHasErrors();
        $this->write([])->assertSessionHasErrors('items');
        $this->assertSame([0, 'product'], [Recipe::query()->count(), $this->dish->fresh()->inventory_mode]);
        $this->sale();                                                      // still sold as before
    }

    #[Test]
    public function an_option_the_recipe_cannot_answer_is_told_before_a_customer_asks_for_it(): void
    {
        $group = ModifierGroup::create(['code' => 'G', 'name' => 'بدون', 'selection_type' => 'multiple', 'min_selections' => 0, 'max_selections' => 3, 'is_active' => true]);
        $option = $group->modifiers()->create(['code' => 'NB', 'name' => 'بدون خبز', 'price_delta' => 0, 'is_active' => true]);
        $option->ingredientAdjustments()->create(['ingredient_product_id' => $this->bread->id, 'quantity_delta' => -0.1, 'conversion_to_stock_unit' => 1]);
        ProductModifierGroup::create(['product_id' => $this->dish->product_id, 'modifier_group_id' => $group->id, 'is_active' => true]);

        // It stopped the cashier before this recipe too, so the recipe is kept and the option named.
        $this->assertStringContainsString('بدون خبز', (string) $this->write([[$this->meat, 0.2]])->assertSessionHasNoErrors()->getSession()->get('warning'));
        $this->assertNull($this->write([[$this->meat, 0.2], [$this->bread, 0.1]])->assertSessionHasNoErrors()->getSession()->get('warning'));
        // Now it sells, and a recipe that would stop it again is refused.
        $this->write([[$this->meat, 0.3]])->assertSessionHasErrors('items');
        $this->assertSame(['0.200', '0.100'], Recipe::query()->where('is_active', true)->sole()->items->map(fn ($item): string => number_format((float) $item->quantity, 3))->all());
    }

    #[Test]
    public function writing_a_recipe_moves_no_stock_and_another_dish_can_copy_it(): void
    {
        $before = [DB::table('stock_movements')->count(), DB::table('order_inventory_consumptions')->count(), DB::table('orders')->count()];
        $this->write([[$this->meat, 0.2]], ['next' => 1])->assertSessionHasNoErrors();
        $this->assertSame($before, [DB::table('stock_movements')->count(), DB::table('order_inventory_consumptions')->count(), DB::table('orders')->count()]);
        $this->dish->update(['is_active' => false]);                        // off the menu, still worth copying
        $other = RestaurantMenuItem::query()->where('product_id', $this->dishes[1]->id)->firstOrFail();
        $copies = $this->actingAs($this->admin)->get(route('inventory.menu.recipe', $other))->assertOk()->viewData('copies');
        $this->assertSame([[$this->dish->displayName(), [['id' => $this->meat->id, 'quantity' => 0.2, 'waste' => 0.0]]]], $copies->map(fn (array $copy): array => [$copy['name'], $copy['items']])->all());
    }

    #[Test]
    public function saving_needs_both_permissions_and_the_cost_its_own(): void
    {
        $clerk = $this->person('أمين المخزن');
        $clerk->givePermissionTo(['inventory.view', 'recipes.manage']);
        $this->actingAs($clerk)->get(route('inventory.menu.recipe', $this->dish))->assertForbidden();
        $this->put(route('inventory.menu.recipe.save', $this->dish), ['items' => [['ingredient_product_id' => $this->meat->id, 'quantity' => 1]]])->assertForbidden();
        $clerk->givePermissionTo('recipes.approve');
        $page = $this->actingAs($clerk->fresh())->get(route('inventory.menu.recipe', $this->dish))->assertOk();
        $this->assertFalse($page->viewData('sees'));
        $this->assertSame([0], $page->viewData('materials')->pluck('cost')->unique()->values()->all());
        $this->assertSame(0, Recipe::query()->count());
    }
}
