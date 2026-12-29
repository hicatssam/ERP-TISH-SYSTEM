<?php

namespace Tests\Feature\Inventory;

use App\Models\Inventory;
use App\Models\LocationProduct;
use App\Models\Module;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\Recipe;
use App\Services\Inventory\StockUsageService;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** A sauce made in the kitchen: its materials leave, it enters at what it cost, in one press or not at all. */
class PreparedMaterialTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    private const STEPS = ['production.create', 'production.release', 'production.start', 'production.complete'];

    private Product $mayo;
    private Product $spice;
    private Product $sauce;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->modules(true);
        foreach (['inventory.view', 'recipes.manage', 'recipes.approve', 'quality_control.decide', ...self::STEPS] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $this->mayo = $this->material('مايونيز', 10, 20);
        $this->spice = $this->material('بهار', 40, 2);
        $this->sauce = $this->material('صوص البيت', 0, 0);
    }

    private function modules(bool $quality): void
    {
        foreach (['recipes' => true, 'production' => true, 'quality_control' => $quality] as $code => $on) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => $on]);
        }
        app(ModuleService::class)->invalidate();
    }

    private function material(string $name, float $cost, float $quantity): Product
    {
        $material = Product::create(['category_id' => $this->dishes[0]->category_id, 'name' => $name, 'name_ar' => $name, 'sku' => $name, 'barcode' => $name,
            'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true, 'unit' => 'kg']);
        Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $material->id, 'quantity' => $quantity, 'reserved_quantity' => 0, 'unit_cost' => $cost]);

        return $material;
    }

    /** A mix of 5 kg: 4 of mayonnaise and half a kilo of spice, a tenth of it lost. */
    private function mix()
    {
        return $this->actingAs($this->admin)->put(route('inventory.prepared.recipe.save', $this->sauce), ['yield' => 5, 'items' => [
            ['ingredient_product_id' => $this->mayo->id, 'quantity' => 4], ['ingredient_product_id' => $this->spice->id, 'quantity' => 0.5, 'expected_waste_percent' => 10]]])->assertSessionHasNoErrors();
    }

    private function made(float $quantity, string $token = 'a')
    {
        return $this->post(route('inventory.prepared.store'), ['product_id' => $this->sauce->id, 'quantity' => $quantity, 'token' => $token]);
    }

    /** @return array<int, float> what is there of each, and what the sauce costs */
    private function stock(): array
    {
        $rows = Inventory::query()->where('location_id', $this->branch->id)->get()->keyBy('product_id');

        return [...array_map(fn (Product $one): float => round((float) $rows[$one->id]->quantity, 3), [$this->mayo, $this->spice, $this->sauce]), round((float) $rows[$this->sauce->id]->unit_cost, 4)];
    }

    #[Test]
    public function one_press_takes_the_materials_and_adds_the_sauce_at_its_cost(): void
    {
        foreach ([true, false] as $i => $quality) {
            $this->modules($quality);
            $i === 0 ? $this->mix() : null;
            $this->made(5, "t{$i}")->assertSessionHasNoErrors()->assertRedirect();
        }
        // Two batches: 8 of mayonnaise and 1.1 of spice, 80 + 44 over ten kilos.
        $this->assertSame([12.0, 0.9, 10.0, 12.4], $this->stock());
        $this->assertSame(0.0, (float) Inventory::query()->sum('reserved_quantity'));
        $this->assertSame(['completed'], ProductionOrder::query()->pluck('status')->map(fn ($status) => $status->value ?? $status)->unique()->all());
        $this->assertSame(0, DB::table('notifications')->where('type', 'like', '%ProductionOrder%')->count());

        // The same press again is the same batch.
        $this->made(5, 't1')->assertRedirect();
        $this->assertSame([12.0, 0.9, 10.0, 12.4], $this->stock());
        $this->get(route('inventory.prepared'))->assertOk()->assertSee('صوص البيت')->assertSee('آخر التحضيرات');
    }

    #[Test]
    public function what_is_short_is_named_and_nothing_is_half_done(): void
    {
        $this->mix();
        $before = [$this->stock(), DB::table('stock_movements')->count()];
        $response = $this->made(30)->assertSessionHasErrors('quantity');    // 24 of mayonnaise of 20, 3.3 of spice of 2
        $message = $response->getSession()->get('errors')->first('quantity');
        $this->assertStringContainsString('مايونيز: المطلوب 24 والموجود 20', $message);
        $this->assertStringContainsString('بهار: المطلوب 3.3 والموجود 2', $message);
        $this->assertSame([$before, 0], [[$this->stock(), DB::table('stock_movements')->count()], ProductionOrder::query()->count()]);
        // The press that failed may be pressed again once the quantity is right.
        $this->made(5)->assertSessionHasNoErrors();
        $this->assertSame(5.0, $this->stock()[2]);
    }

    #[Test]
    public function a_missing_price_never_makes_the_sauce_look_cheap(): void
    {
        Inventory::query()->where('product_id', $this->spice->id)->update(['unit_cost' => 0]);
        $this->mix();
        $this->made(5)->assertSessionHasNoErrors();
        $this->assertSame([16.0, 1.45, 5.0, 0.0], $this->stock());          // still without a cost, not 8 a kilo
    }

    #[Test]
    public function a_sauce_that_runs_low_is_made_and_not_bought(): void
    {
        LocationProduct::query()->updateOrCreate(['location_id' => $this->branch->id, 'product_id' => $this->sauce->id], ['minimum_stock_level' => 1, 'is_available' => true]);
        $this->actingAs($this->admin)->get(route('inventory.shopping'))->assertOk()->assertViewHas('rows', fn ($rows): bool => $rows->contains('product_id', $this->sauce->id));
        $this->mix();
        $page = $this->get(route('inventory.shopping'))->assertOk()->assertSee('للتحضير داخل المطعم');
        $this->assertSame([false, [$this->sauce->id]], [$page->viewData('rows')->contains('product_id', $this->sauce->id), $page->viewData('toMake')->pluck('product_id')->all()]);

        // The mayonnaise that only goes into the sauce is used too, so it is bought in time.
        $this->made(5)->assertSessionHasNoErrors();
        $this->travel(4)->days();
        $this->assertSame(1.0, round(app(StockUsageService::class)->daily($this->branch->id)["{$this->branch->id}:{$this->mayo->id}"], 3));
    }

    #[Test]
    public function every_step_asks_for_its_permission(): void
    {
        $this->mix();
        $cook = $this->person('الطباخ');
        $cook->givePermissionTo(['inventory.view', ...self::STEPS]);
        $this->actingAs($cook)->get(route('inventory.prepared'))->assertForbidden();                    // quality is on and is not theirs
        $this->made(5)->assertForbidden();
        $cook->givePermissionTo('quality_control.decide');
        $this->actingAs($cook->fresh())->get(route('inventory.prepared'))->assertOk()->assertDontSee('مادة ثانية بتحضّروها');
        $this->get(route('inventory.prepared.recipe', $this->sauce))->assertForbidden();
        $this->put(route('inventory.prepared.recipe.save', $this->sauce), [])->assertForbidden();
        $this->made(5)->assertSessionHasNoErrors();
        foreach (self::STEPS as $step) {
            $cook->revokePermissionTo($step);
            $this->actingAs($cook->fresh())->post(route('inventory.prepared.store'), ['product_id' => $this->sauce->id, 'quantity' => 1, 'token' => $step])->assertForbidden();
            $cook->givePermissionTo($step);
        }
        $this->assertSame([1, 1], [ProductionOrder::query()->count(), Recipe::query()->where('product_id', $this->sauce->id)->count()]);
    }

    #[Test]
    public function the_menu_names_one_way_of_making_until_a_long_order_is_open(): void
    {
        Permission::findOrCreate('production.view', 'web');
        $this->mix();
        $this->made(5)->assertSessionHasNoErrors();
        $orders = 'href="'.route('production.orders.index').'"';
        $this->get(route('inventory.prepared'))->assertOk()->assertDontSee($orders, false);
        ProductionOrder::query()->update(['status' => 'released']);
        $this->get(route('inventory.prepared'))->assertOk()->assertSee($orders, false);
    }
}
