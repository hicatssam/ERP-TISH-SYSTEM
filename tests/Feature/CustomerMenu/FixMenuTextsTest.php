<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FixMenuTextsTest extends TestCase
{
    use RefreshDatabase;

    private Product $burger;

    private RestaurantMenuItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->useStoragePath(sys_get_temp_dir().'/menu-texts-'.getmypid());
        File::ensureDirectoryExists(storage_path('app'));

        $branch = Location::query()->create(['name' => 'فرع', 'code' => 'B01', 'type' => 'branch', 'is_active' => true]);
        $category = Category::query()->create(['name' => 'Food', 'name_ar' => 'طعام', 'slug' => 'food', 'is_active' => true]);
        $this->burger = Product::query()->create([
            'category_id' => $category->id, 'name' => 'Grild Chicken Burger', 'name_ar' => 'برجر', 'sku' => 'S1',
            'barcode' => 'S1', 'product_type' => 'standard', 'is_active' => true, 'selling_price' => 25,
        ]);
        $this->item = RestaurantMenuItem::query()->create([
            'location_id' => $branch->id, 'product_id' => $this->burger->id, 'display_name' => 'Grild Chicken Burger',
            'display_name_ar' => 'برجر', 'show_in_qr' => true, 'is_active' => true,
        ]);
        SystemSetting::set('customer_menu_notice_text', 'بإمكانك إختيار إضافة');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(sys_get_temp_dir().'/menu-texts-'.getmypid());
        parent::tearDown();
    }

    #[Test]
    public function a_dry_run_changes_nothing(): void
    {
        $this->artisan('menu:fix-texts --dry-run')->expectsOutputToContain('would change 3')->assertSuccessful();

        $this->assertSame('Grild Chicken Burger', $this->burger->fresh()->name);
        $this->assertFileDoesNotExist(storage_path('app/menu-text-fixes.json'));
    }

    #[Test]
    public function names_and_texts_are_corrected_once_and_prices_stay(): void
    {
        $price = $this->burger->fresh()->selling_price;
        $this->assertSame('بإمكانك إختيار إضافة', SystemSetting::get('customer_menu_notice_text'));
        $this->artisan('menu:fix-texts')->expectsOutputToContain('Changed 3')->assertSuccessful();

        $this->assertSame('Grilled Chicken Burger', $this->burger->fresh()->name);
        $this->assertSame($price, $this->burger->fresh()->selling_price);
        $this->assertSame('Grilled Chicken Burger', $this->item->fresh()->display_name);
        $this->assertSame('بإمكانك اختيار إضافة', SystemSetting::get('customer_menu_notice_text'));
        $this->artisan('menu:fix-texts')->expectsOutputToContain('Changed 0')->assertSuccessful();
    }

    #[Test]
    public function a_rollback_restores_only_what_the_tool_changed(): void
    {
        $this->artisan('menu:fix-texts')->assertSuccessful();
        $this->item->fresh()->update(['display_name' => 'House Chicken Burger']);
        $this->artisan('menu:fix-texts --rollback')->expectsOutputToContain('Restored 2')->assertSuccessful();

        $this->assertSame('Grild Chicken Burger', $this->burger->fresh()->name);
        $this->assertSame('House Chicken Burger', $this->item->fresh()->display_name);
        $this->assertSame('بإمكانك إختيار إضافة', SystemSetting::get('customer_menu_notice_text'));
    }
}
