<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HideDuplicateMaterialsTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // The record file belongs to this test only.
        $this->storage = sys_get_temp_dir().'/tish-hide-'.uniqid();
        File::makeDirectory($this->storage.'/app', recursive: true);
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function material(string $sku, bool $active = true): Product
    {
        $category = Category::firstOrCreate(['name' => 'Raw'], ['name_ar' => 'خام', 'is_active' => true]);

        return Product::create(['category_id' => $category->id, 'name' => $sku, 'name_ar' => $sku, 'sku' => $sku,
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 0,
            'is_active' => $active, 'is_raw_material' => true, 'unit' => 'piece']);
    }

    #[Test]
    public function only_unused_copies_are_hidden_and_a_rollback_shows_exactly_those(): void
    {
        $branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $bag = $this->material('TISH-SUPPLY-TRASH-BAG');
        $bagCopy = $this->material('TISH-PKG-TRASH-BAG');
        Inventory::create(['location_id' => $branch->id, 'product_id' => $bag->id, 'quantity' => 400, 'reserved_quantity' => 0, 'unit_cost' => 1]);
        Inventory::create(['location_id' => $branch->id, 'product_id' => $bagCopy->id, 'quantity' => 0, 'reserved_quantity' => 0, 'unit_cost' => 0]);
        // Holds something, even below zero.
        $this->material('TISH-SUPPLY-COLA-STRAW');
        $counted = $this->material('TISH-PKG-STRAW-8MM');
        Inventory::create(['location_id' => $branch->id, 'product_id' => $counted->id, 'quantity' => -2, 'reserved_quantity' => 0, 'unit_cost' => 0]);
        // Used by a recipe.
        $this->material('TISH-SUPPLY-CLEAR-GLOVE');
        $used = $this->material('TISH-PKG-GLOVES-CLEAR');
        Recipe::create(['code' => 'R1', 'product_id' => $bag->id, 'name' => 'R', 'version' => 1, 'yield_quantity' => 1, 'status' => 'draft',
            'is_active' => false, 'created_by' => User::factory()->create()->id])
            ->items()->create(['ingredient_product_id' => $used->id, 'quantity' => 1, 'waste_percent' => 0, 'sort_order' => 1]);
        // The one that should stay is stopped, and one was stopped by hand before.
        $this->material('TISH-SUPPLY-PAPER-CUP-S', false);
        $alone = $this->material('TISH-PKG-CUP-SMALL-LID');
        $this->material('TISH-SUPPLY-PAPER-CUP-L');
        $byHand = $this->material('TISH-PKG-CUP-LARGE-LID', false);

        $active = fn (): array => Product::query()->where('is_active', true)->orderBy('id')->pluck('id')->all();
        $before = $active();

        $this->artisan('stock:hide-duplicates --dry-run')->expectsOutputToContain('would hide 1 materials')->assertSuccessful();
        $this->assertSame($before, $active());
        $this->assertFileDoesNotExist($this->storage.'/app/hidden-duplicate-materials.json');

        $this->artisan('stock:hide-duplicates')->expectsOutputToContain('Hid 1 materials')->assertSuccessful();
        $this->assertSame(array_values(array_diff($before, [$bagCopy->id])), $active());
        $this->assertSame(400.0, (float) Inventory::query()->where('product_id', $bag->id)->value('quantity'));
        $this->assertTrue($counted->fresh()->is_active && $used->fresh()->is_active && $alone->fresh()->is_active);

        $this->artisan('stock:hide-duplicates')->expectsOutputToContain('Hid 0 materials')->assertSuccessful();
        $this->artisan('stock:hide-duplicates --rollback')->expectsOutputToContain('Showed 1 materials again')->assertSuccessful();
        $this->assertSame($before, $active());
        $this->assertFalse($byHand->fresh()->is_active);
    }
}
