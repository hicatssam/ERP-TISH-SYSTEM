<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Category;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\SystemSetting;
use App\Services\Restaurant\MealScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MenuAvailabilityOrderTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Location::query()->create(['name' => 'فرع', 'code' => 'B01', 'type' => 'branch', 'is_active' => true]);
        $category = Category::query()->create(['name' => 'Food', 'name_ar' => 'طعام', 'slug' => 'food', 'is_active' => true]);
        $ids = [];
        // Admin order: sold out, lunch, breakfast, any time, lunch.
        foreach (['sold' => false, 'lunch-1' => true, 'breakfast' => true, 'always' => true, 'lunch-2' => true] as $name => $available) {
            $product = Product::query()->create([
                'category_id' => $category->id, 'name' => $name, 'name_ar' => 'صنف '.$name, 'sku' => $name,
                'barcode' => $name, 'product_type' => 'standard', 'is_active' => true,
            ]);
            LocationProduct::query()->create([
                'location_id' => $this->branch->id, 'product_id' => $product->id,
                'local_selling_price' => 10, 'is_available' => $available,
            ]);
            RestaurantMenuItem::query()->create([
                'location_id' => $this->branch->id, 'product_id' => $product->id, 'display_name' => $name,
                'display_name_ar' => 'صنف '.$name, 'sort_order' => count($ids), 'show_in_qr' => true, 'is_active' => true,
            ]);
            $ids[$name] = $product->id;
        }
        SystemSetting::set('customer_menu_show_unavailable', '1');
        SystemSetting::set(app(MealScheduleService::class)->key($this->branch->id), json_encode([
            'breakfast' => ['enabled' => true, 'start' => '08:00', 'end' => '11:00', 'product_ids' => [$ids['breakfast']]],
            'lunch' => ['enabled' => true, 'start' => '12:00', 'end' => '22:00', 'product_ids' => [$ids['lunch-1'], $ids['lunch-2']]],
        ]));
    }

    private function namesAt(string $time): array
    {
        // Restaurant time, wherever the server or the visitor is.
        $this->travelTo(CarbonImmutable::parse("2026-12-24 {$time}", MealScheduleService::TIMEZONE));

        return $this->get(route('customer-menu.products', [$this->branch->code, 'lang' => 'en']))
            ->assertOk()->viewData('menuItems')->pluck('name')->all();
    }

    #[Test]
    public function orderable_items_come_first_then_later_ones_then_sold_out_ones(): void
    {
        $this->assertSame(['breakfast', 'always', 'lunch-1', 'lunch-2', 'sold'], $this->namesAt('09:00'));
        $this->assertSame(['lunch-1', 'always', 'lunch-2', 'breakfast', 'sold'], $this->namesAt('12:00'));
        $this->assertSame(['always', 'lunch-1', 'breakfast', 'lunch-2', 'sold'], $this->namesAt('23:00'));
    }

    #[Test]
    public function the_menu_gives_the_search_both_languages_and_opens_without_a_cover(): void
    {
        $response = $this->get(route('customer-menu.products', $this->branch->code))->assertOk()
            ->assertSee('id="tishCatBar"', false)
            ->assertSee(\App\Support\CustomerMenuScripts::url('view-menu'), false)
            ->assertDontSee('<img class="tish-products-custom-header-image"', false);

        $this->assertStringContainsString('data-clear-search',
            file_get_contents(public_path('assets/js/customer-menu/view-menu.js')));

        $text = $response->viewData('menuItems')->firstWhere('name', 'صنف always')['search_text'];
        $this->assertStringContainsString('always', $text);
        $this->assertStringContainsString('Food', $text);
        $this->assertStringContainsString('طعام', $text);
    }
}
