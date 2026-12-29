<?php

namespace Tests\Feature\CustomerMenu;

use App\Http\Controllers\Concerns\ResolvesCustomerMenuBranding;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\Unit;
use App\Models\User;
use App\Support\DishMotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** The moving picture of a dish: chosen or uploaded in its page, played in the menu. */
class DishMotionTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');
        $this->branch = Location::create(['name' => 'Motion branch', 'code' => 'MOT', 'type' => 'branch', 'is_active' => true]);
        $user = User::factory()->create();
        $user->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        foreach (['products.view', 'products.create', 'products.update'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
    }

    public function test_every_ready_motion_is_there_and_light(): void
    {
        $this->assertCount(25, DishMotion::choices());
        foreach (array_keys(DishMotion::choices()) as $key) {
            $file = public_path(DishMotion::readyPath($key));
            $this->assertFileExists($file);
            $this->assertLessThan(450 * 1024, filesize($file), $key);
        }
    }

    public function test_a_dish_takes_the_ready_motion_of_its_own_name_only(): void
    {
        $this->assertSame(DishMotion::readyPath('texas-burger'), DishMotion::suggest('Texas Burger', 'تكساس برجر'));
        $this->assertSame(DishMotion::readyPath('smash-burger'), DishMotion::suggest('Double  Smash Burger', null));
        $this->assertSame(DishMotion::readyPath('athena-toast'), DishMotion::suggest('x', 'اثينا'));
        $this->assertNull(DishMotion::suggest('Classic Burger', 'كلاسيك برجر'));
        $this->assertNull(DishMotion::suggest('Buffalo Sauce', 'بافلو صوص'));
        $this->assertNull(DishMotion::suggest(null, ''));
    }

    public function test_the_migration_gives_the_known_dishes_their_motion_and_can_be_undone(): void
    {
        $texas = $this->product('Texas Burger', 'تكساس برجر');
        $classic = $this->product('Classic Burger', 'كلاسيك برجر');
        $migration = require database_path('migrations/2026_12_29_180000_add_motion_to_products.php');
        $migration->down();
        $this->assertFalse(DB::getSchemaBuilder()->hasColumn('products', 'motion'));
        $migration->up();

        $this->assertSame(DishMotion::readyPath('texas-burger'), $texas->fresh()->motion);
        $this->assertTrue($texas->fresh()->motion_enabled);
        $this->assertNull($classic->fresh()->motion);
    }

    public function test_the_menu_gets_the_motion_only_while_it_is_on(): void
    {
        $product = $this->product('Texas Burger', 'تكساس برجر', ['motion' => DishMotion::readyPath('texas-burger')]);
        RestaurantMenuItem::create(['product_id' => $product->id, 'location_id' => $this->branch->id,
            'is_active' => true, 'show_in_qr' => true, 'show_in_pos' => true, 'sort_order' => 1]);
        $menu = new class
        {
            use ResolvesCustomerMenuBranding { menuItemsFor as public; }
        };

        $this->assertStringEndsWith('/assets/menu-motion/texas-burger.mp4', $menu->menuItemsFor($this->branch)->first()['motion']);
        $product->update(['motion_enabled' => false]);
        $this->assertNull($menu->menuItemsFor($this->branch)->first()['motion']);
    }

    public function test_a_ready_motion_is_chosen_and_removed_in_the_product_page(): void
    {
        $product = $this->product('Classic Burger', 'كلاسيك برجر');
        $this->get(route('products.edit', $product))->assertOk()->assertSee('الصورة المتحركة في المنيو')->assertSee('حركات جاهزة');

        $this->save($product, ['motion_choice' => 'bbq-burger', 'motion_enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(DishMotion::readyPath('bbq-burger'), $product->fresh()->motion);

        $this->save($product, ['motion_choice' => 'bbq-burger', 'motion_enabled' => '0']);
        $this->assertFalse($product->fresh()->motion_enabled);

        $this->save($product, ['motion_choice' => '', 'motion_enabled' => '1']);
        $this->assertNull($product->fresh()->motion);
        $this->assertFileExists(public_path(DishMotion::readyPath('bbq-burger')));

        $this->save($product, ['motion_choice' => '../../.env'])->assertSessionHasErrors('motion_choice');
    }

    public function test_a_page_without_the_fields_leaves_the_motion_alone(): void
    {
        $product = $this->product('Texas Burger', 'تكساس برجر', ['motion' => DishMotion::readyPath('texas-burger'), 'motion_enabled' => false]);
        $this->save($product, [])->assertSessionHasNoErrors();
        $this->assertSame(DishMotion::readyPath('texas-burger'), $product->fresh()->motion);
        $this->assertFalse($product->fresh()->motion_enabled);
    }

    public function test_an_uploaded_gif_is_made_light_and_the_old_file_goes(): void
    {
        $this->fakeConverter();
        $product = $this->product('Classic Burger', 'كلاسيك برجر');
        $this->save($product, ['motion_file' => $this->gif(), 'motion_enabled' => '1'])->assertSessionHasNoErrors();
        $first = $product->fresh()->motion;
        $this->assertMatchesRegularExpression('~^product-motions/\w{40}\.mp4$~', $first);
        Storage::disk('public')->assertExists($first);
        $this->assertStringEndsWith("/storage/{$first}", DishMotion::url($product->fresh()));
        $this->get(route('products.edit', $product))->assertSee('الحركة المرفوعة لهذا المنتج');

        $this->save($product, ['motion_choice' => 'current', 'motion_enabled' => '1']);
        $this->assertSame($first, $product->fresh()->motion);
        Storage::disk('public')->assertExists($first);

        $this->save($product, ['motion_file' => $this->gif(), 'motion_enabled' => '1']);
        $this->assertNotSame($first, $product->fresh()->motion);
        Storage::disk('public')->assertMissing($first);
    }

    public function test_without_a_converter_the_reason_is_told_and_nothing_changes(): void
    {
        Process::fake(['*' => Process::result(errorOutput: 'not found', exitCode: 127)]);
        $product = $this->product('Classic Burger', 'كلاسيك برجر');
        $this->save($product, ['name' => 'Changed', 'motion_file' => $this->gif()])->assertSessionHasErrors('motion_file');
        $this->assertSame('Classic Burger', $product->fresh()->name);
        $this->assertNull($product->fresh()->motion);
        $this->assertSame([], Storage::disk('public')->allFiles('product-motions'));
    }

    public function test_other_files_are_refused(): void
    {
        $product = $this->product('Classic Burger', 'كلاسيك برجر');
        $this->save($product, ['motion_file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('motion_file');
        $this->save($product, ['motion_file' => UploadedFile::fake()->createWithContent('x.gif', '<?php echo 1;')])->assertSessionHasErrors('motion_file');
    }

    private function fakeConverter(): void
    {
        Process::fake(function ($process) {
            $to = end($process->command);
            if (str_ends_with($to, '.mp4')) {
                file_put_contents($to, 'video');

                return Process::result();
            }

            return Process::result(errorOutput: 'Stream #0:0: Video: gif, bgra, 432x540, 20 fps', exitCode: 1);
        });
    }

    private function gif(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('dish.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
    }

    private function save(Product $product, array $fields)
    {
        return $this->from(route('products.edit', $product))->put(route('products.update', $product), array_merge([
            'category_id' => $product->category_id, 'name' => $product->name, 'name_ar' => $product->name_ar,
            'unit_id' => $product->unit_id, 'product_type' => 'standard', 'base_selling_price' => 20,
        ], $fields));
    }

    private function product(string $name, string $nameAr, array $more = []): Product
    {
        $category = Category::firstOrCreate(['name' => 'Burgers', 'slug' => 'burgers'], ['is_active' => true]);
        $unit = Unit::firstOrCreate(['code' => 'piece'], ['name' => 'Piece', 'symbol' => 'pc', 'is_active' => true]);
        $product = Product::create(array_merge(['category_id' => $category->id, 'name' => $name, 'name_ar' => $nameAr,
            'unit' => 'piece', 'unit_id' => $unit->id, 'product_type' => 'standard', 'base_selling_price' => 20,
            'sku' => 'M-'.md5($name), 'barcode' => substr(md5($name), 0, 13), 'is_active' => true], $more));
        $product->locationProducts()->create(['location_id' => $this->branch->id, 'is_available' => true]);

        return $product;
    }
}
