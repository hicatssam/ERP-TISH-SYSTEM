<?php

namespace Tests\Feature\CustomerMenu;

use App\Http\Controllers\Admin\TishProductAddonController;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\ModifierIngredientAdjustment;
use App\Models\Product;
use App\Models\ProductModifierGroup;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** The live site saved the pictures as PNG and holds them as WebP: every page of the panel shows them. */
class AddonPictureInPanelTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    public function test_every_page_of_the_add_ons_shows_a_picture_that_exists(): void
    {
        $this->openRestaurant();
        $this->admin->givePermissionTo(Permission::findOrCreate('products.update', 'web'));
        $name = '/assets/tish-paper/builder/modifier-9cc37af2-c228-4c3d-a73c-7e2d36fbc3cc';
        $category = Category::create(['name' => 'Burgers', 'name_ar' => 'برجر', 'is_active' => true]);
        $unit = Unit::firstOrCreate(['code' => 'piece'], ['name' => 'Piece', 'symbol' => 'pc', 'is_active' => true]);
        $make = fn (string $title, bool $raw): Product => Product::create(['category_id' => $category->id, 'name' => $title, 'name_ar' => $title, 'sku' => uniqid('S'),
            'barcode' => uniqid('B'), 'unit' => 'piece', 'unit_id' => $unit->id, 'base_selling_price' => 7, 'is_active' => true, 'is_raw_material' => $raw]);
        [$burger, $cheese] = [$make('برجر', false), $make('شيدر أصفر شرائح', true)];
        $group = ModifierGroup::create(['code' => 'TISH-BUILDER-'.$burger->id, 'name' => 'Extras', 'name_ar' => 'إضافات', 'selection_type' => 'multiple',
            'min_selections' => 0, 'max_selections' => 5, 'is_required' => false, 'is_active' => true]);
        ProductModifierGroup::create(['product_id' => $burger->id, 'modifier_group_id' => $group->id, 'is_active' => true]);
        $addon = Modifier::create(['modifier_group_id' => $group->id, 'code' => 'YC', 'name' => 'Slice', 'name_ar' => 'شريحة', 'price_delta' => 2, 'max_quantity' => 2,
            'allow_quantity' => true, 'is_active' => true, 'configuration' => ['tish_builder_layer' => ['image' => $name.'.png', 'x' => 15, 'y' => 40, 'width' => 70, 'height' => 15]]]);
        ModifierIngredientAdjustment::create(['modifier_id' => $addon->id, 'ingredient_product_id' => $cheese->id, 'unit_id' => $unit->id, 'quantity_delta' => 1,
            'conversion_to_stock_unit' => 1, 'unit_snapshot' => 'piece']);

        $this->actingAs($this->admin);
        foreach ([route('products.edit', $burger), route('products.addons.index'), route('products.addons.edit', $addon)] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<img[^>]+src="[^"]*'.preg_quote($name).'\.webp"~s', $html, $page);
            $this->assertStringNotContainsString($name.'.png', $html, $page);
        }
        $this->get(route('products.edit', $burger))->assertSeeInOrder(['المادة الخام:', 'شيدر أصفر شرائح', 'قطعة']);
        $this->assertSame($name.'.webp', TishProductAddonController::visualLayers($burger->id)[(string) $addon->id]['image']);
    }
}
