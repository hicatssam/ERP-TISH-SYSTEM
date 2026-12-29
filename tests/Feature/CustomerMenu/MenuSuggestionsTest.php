<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Category;
use App\Models\LocationProduct;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Support\MenuSuggestions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** Tea does not offer appetizers: the manager decides what each section and item brings with it. */
class MenuSuggestionsTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    /** @var array<string, Category> */
    private array $sections = [];

    /** @var array<string, Product> */
    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        foreach (['burger' => 'برجر لحم', 'side' => 'المقبلات', 'sauce' => 'الصوصات', 'cold' => 'المشروبات الباردة', 'hot' => 'مشروبات ساخنة', 'breakfast' => 'الفطور'] as $key => $name) {
            $this->sections[$key] = Category::create(['name' => ucfirst($key).' section', 'name_ar' => $name, 'is_active' => true, 'sort_order' => count($this->sections)]);
            $this->items[$key] = $this->item($key, $name.' 1');
        }
        $this->admin->givePermissionTo(Permission::findOrCreate('products.update', 'web'));
    }

    private function item(string $section, string $name): Product
    {
        $product = Product::create(['category_id' => $this->sections[$section]->id, 'name' => $name, 'name_ar' => $name, 'sku' => uniqid('S'), 'barcode' => uniqid('B'),
            'base_selling_price' => 7, 'is_active' => true]);
        RestaurantMenuItem::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'is_active' => true, 'show_in_qr' => true,
            'show_in_pos' => true, 'inventory_mode' => 'product']);
        LocationProduct::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'is_available' => true]);
        \App\Models\Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $product->id, 'quantity' => 40, 'reserved_quantity' => 0, 'unit_cost' => 1]);

        return $product;
    }

    /** What the standard page lists, section by section. */
    private function offered(string $key): array
    {
        $groups = $this->get(route('customer-menu.product.show', [$this->branch->code, $this->items[$key]->id]))->assertOk()->viewData('addOnGroups');

        return $groups->mapWithKeys(fn (array $group): array => [$group['title'] => $group['items']->pluck('product_id')->all()])->all();
    }

    private function names(string ...$keys): array
    {
        return array_map(fn (string $key): string => $this->sections[$key]->name_ar, $keys);
    }

    private function save(array $with)
    {
        return $this->actingAs($this->admin)->post(route('products.addons.central.store'), ['operation' => 'menu_sections_save'] + $with);
    }

    public function test_before_any_choice_every_section_offers_what_suits_it(): void
    {
        $this->assertSame($this->names('side', 'cold'), array_keys($this->offered('burger')));
        $this->assertSame($this->names('hot', 'cold'), array_keys($this->offered('breakfast')));
        $this->assertSame($this->names('sauce', 'cold'), array_keys($this->offered('side')));
        foreach (['hot', 'cold', 'sauce'] as $key) {
            $this->assertSame([], $this->offered($key), $key);
        }
        $this->get(route('customer-menu.product.show', [$this->branch->code, $this->items['hot']->id]))->assertDontSee('class="tish-complete-meal"', false);
    }

    public function test_the_manager_chooses_for_a_section_and_differently_for_one_item(): void
    {
        $plain = $this->item('hot', 'شاي');
        $this->save([
            'sections' => [$this->sections['burger']->id => ['', $this->sections['sauce']->id], $this->sections['hot']->id => ['']],
            'own' => [$this->items['hot']->id], 'items' => [$this->items['hot']->id => [$this->sections['breakfast']->id]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($this->names('sauce'), array_keys($this->offered('burger')));
        $this->assertSame($this->names('breakfast'), array_keys($this->offered('hot')));
        $this->items['tea'] = $plain;
        $this->assertSame([], $this->offered('tea'));
        // A section that was not on the form keeps its own default.
        $this->assertSame($this->names('hot', 'cold'), array_keys($this->offered('breakfast')));

        $this->actingAs($this->admin)->get(route('products.addons.index'))->assertOk()->assertSee('ما الذي يُعرض مع كل صنف؟')->assertSee('1 مختلف');
        // Nothing ticked at all is a choice too, and it is not replaced by the default.
        $this->save(['sections' => [$this->sections['burger']->id => ['']]])->assertSessionHasNoErrors();
        $this->assertSame([], $this->offered('burger'));
        $this->assertSame([], $this->offered('hot'));
    }

    public function test_the_viewer_gets_the_same_rules_and_an_item_taken_off_a_meal_stays_off(): void
    {
        $cola = $this->items['cold'];
        $water = $this->item('cold', 'مياه');
        DB::table('tish_product_addon_links')->insert([
            ['source_product_id' => $cola->id, 'parent_product_id' => $this->items['burger']->id, 'state' => 'disabled', 'created_at' => now(), 'updated_at' => now()],
            ['source_product_id' => $cola->id, 'parent_product_id' => $this->items['side']->id, 'state' => 'active', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->assertSame([$water->id], $this->offered('burger')[$this->sections['cold']->name_ar]);
        $this->assertContains($cola->id, $this->offered('breakfast')[$this->sections['cold']->name_ar]);

        $page = $this->get(route('customer-menu.product.show', [$this->branch->code, $this->items['burger']->id]).'?tish3d=1')->assertOk()->getContent();
        preg_match('~id="tvData">(.*?)</script>~s', $page, $found);
        $data = json_decode($found[1], true);
        $burger = $this->items['burger']->id;
        $this->assertSame([$this->sections['side']->id, $this->sections['cold']->id], $data['sections'][$burger]);
        $this->assertSame([$cola->id], $data['withheld'][$burger]);
    }

    public function test_only_the_person_who_manages_add_ons_may_change_them(): void
    {
        $this->actingAs($this->cashier)->post(route('products.addons.central.store'), ['operation' => 'menu_sections_save', 'sections' => [$this->sections['burger']->id => ['']]])->assertForbidden();
        $this->save(['sections' => [$this->sections['burger']->id => [999999]]])->assertSessionHasErrors();
        $this->assertSame(['categories' => [], 'products' => []], MenuSuggestions::rules());
    }
}
