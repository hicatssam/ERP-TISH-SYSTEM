<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Category;
use App\Services\MenuImageOptimizer;
use App\Support\PublicImageUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MenuImageOptimizerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function png(string $path, int $width = 900, int $height = 600): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagesavealpha($image, true);
        imagealphablending($image, false);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        for ($i = 0; $i < 60; $i++) {
            imagefilledellipse($image, (int) ($width * .6), (int) ($height * .6), 6 * (60 - $i), 5 * (60 - $i), ($i * 4) << 16 | ($i * 2) << 8 | $i);
        }
        ob_start();
        imagepng($image);
        Storage::disk('public')->put($path, ob_get_clean());

        return hash_file('sha256', Storage::disk('public')->path($path));
    }

    #[Test]
    public function it_creates_smaller_transparent_copies_and_keeps_the_original(): void
    {
        $hash = $this->png('products/burger.png');
        $result = app(MenuImageOptimizer::class)->optimize('/storage/products/burger.png');

        $this->assertSame('created', $result['status']);
        foreach ([300 => 200, 400 => 267, 500 => 333] as $width => $height) {
            $file = Storage::disk('public')->path(MenuImageOptimizer::relativePath($hash, $width));
            $this->assertSame([$width, $height], array_slice(getimagesize($file), 0, 2));
            $this->assertLessThan(Storage::disk('public')->size('products/burger.png'), filesize($file));
            $this->assertSame(127, (imagecolorat(imagecreatefromwebp($file), 2, 2) >> 24) & 0x7F, 'transparency is kept');
        }
        $this->assertSame($hash, hash_file('sha256', Storage::disk('public')->path('products/burger.png')));
        $this->assertSame('ready', app(MenuImageOptimizer::class)->optimize('products/burger.png')['status']);
    }

    #[Test]
    public function it_never_enlarges_and_ignores_unsafe_or_unreadable_files(): void
    {
        $hash = $this->png('categories/icon.png', 240, 240);
        Storage::disk('public')->put('products/broken.png', 'not an image');
        $optimizer = app(MenuImageOptimizer::class);

        $optimizer->optimize('categories/icon.png');
        $this->assertSame(160, getimagesize(Storage::disk('public')->path(MenuImageOptimizer::relativePath($hash, 160)))[0]);
        $this->assertSame('skipped', $optimizer->optimize('products/broken.png')['status']);
        $this->assertSame('missing', $optimizer->optimize('../.env')['status']);
        $this->assertSame('missing', $optimizer->optimize(null)['status']);
    }

    #[Test]
    public function the_command_supports_dry_run_and_removes_only_its_own_files_on_rollback(): void
    {
        $hash = $this->png('categories/burgers.png');
        Category::query()->create(['name' => 'Burgers', 'slug' => 'burgers', 'image' => 'categories/burgers.png', 'is_active' => true]);
        $copy = MenuImageOptimizer::relativePath($hash, 160);
        $manual = 'tish-optimized/menu/'.str_repeat('a', 64).'-200.webp';
        Storage::disk('public')->put($manual, 'made by hand');

        $this->artisan('menu:optimize-images', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertMissing($copy);

        $this->artisan('menu:optimize-images')->assertSuccessful();
        Storage::disk('public')->assertExists($copy);

        $this->artisan('menu:optimize-images', ['--rollback' => true, '--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertExists($copy);

        $this->artisan('menu:optimize-images', ['--rollback' => true])->assertSuccessful();
        Storage::disk('public')->assertMissing($copy);
        Storage::disk('public')->assertExists($manual);
        Storage::disk('public')->assertExists('categories/burgers.png');
    }

    #[Test]
    public function saving_a_new_image_creates_its_copy_and_a_bad_file_does_not_break_the_save(): void
    {
        $hash = $this->png('categories/new.png');
        $category = Category::query()->create(['name' => 'New', 'slug' => 'new', 'image' => 'categories/new.png', 'is_active' => true]);
        $this->app->terminate();
        Storage::disk('public')->assertExists(MenuImageOptimizer::relativePath($hash, 160));

        $replacement = $this->png('categories/replacement.png', 700, 700);
        $category->update(['image' => 'categories/replacement.png']);
        $this->app->terminate();
        Storage::disk('public')->assertExists(MenuImageOptimizer::relativePath($replacement, 160));

        Storage::disk('public')->put('categories/bad.png', "\x89PNG broken");
        $category->update(['image' => 'categories/bad.png']);
        $this->app->terminate();
        $this->assertSame('categories/bad.png', $category->fresh()->image);
    }

    #[Test]
    public function addresses_without_smaller_copies_have_no_srcset(): void
    {
        $this->assertNull(PublicImageUrl::srcset(null));
        $this->assertNull(PublicImageUrl::srcset('/storage/products/burger.png'));
        $this->assertNull(PublicImageUrl::srcset('/storage/tish-optimized/menu/'.str_repeat('b', 64).'-500.webp'));
    }

    #[Test]
    public function phones_get_the_small_copy_and_the_older_copies_serve_until_it_exists(): void
    {
        $public = sys_get_temp_dir().'/menu-public-'.bin2hex(random_bytes(4));
        mkdir($public);
        symlink(rtrim(Storage::disk('public')->path(''), '/'), $public.'/storage');
        $this->app->usePublicPath($public);
        $disk = Storage::disk('public');
        // The copies are served only to a visitor who opens a menu page.
        (function (): void {
            $this->isRunningInConsole = false;
        })->call($this->app);
        $request = Request::create('/menu/B01');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('customer-menu.show'));
        $this->app->instance('request', $request);

        try {
            $product = $this->png('products/burger.png');
            $copy = fn (string $hash, int $width): string => '/storage/'.MenuImageOptimizer::relativePath($hash, $width);
            foreach ([300, 500] as $width) {
                $disk->put(MenuImageOptimizer::relativePath($product, $width), 'copy');
            }
            $url = PublicImageUrl::url('products/burger.png');
            $this->assertSame($copy($product, 500), $url);
            $this->assertSame($copy($product, 300).' 300w, '.$url.' 500w', PublicImageUrl::srcset($url));

            $disk->put(MenuImageOptimizer::relativePath($product, 400), 'copy');
            $this->assertSame($copy($product, 400).' 400w, '.$url.' 500w', $srcset = PublicImageUrl::srcset($url));
            $this->assertSame($copy($product, 400), PublicImageUrl::small($url, $srcset));
            $this->assertSame($url, PublicImageUrl::small($url, null));

            $category = $this->png('categories/burgers.png');
            $disk->put(MenuImageOptimizer::relativePath($category, 200), 'copy');
            $this->assertSame($copy($category, 200), PublicImageUrl::url('categories/burgers.png'));
            $disk->put(MenuImageOptimizer::relativePath($category, 160), 'copy');
            $this->assertSame($copy($category, 160), PublicImageUrl::url('categories/burgers.png'));

            $banner = $this->png('banners/lunch.png', 1500, 500);
            foreach ([800, 1200] as $width) {
                $disk->put(MenuImageOptimizer::relativePath($banner, $width), 'copy');
            }
            $url = PublicImageUrl::url('banners/lunch.png');
            $this->assertSame($copy($banner, 800).' 800w, '.$url.' 1200w', PublicImageUrl::srcset($url));
            $disk->put(MenuImageOptimizer::relativePath($banner, 720), 'copy');
            $this->assertSame($copy($banner, 720).' 720w, '.$url.' 1200w', PublicImageUrl::srcset($url));
        } finally {
            unlink($public.'/storage');
            rmdir($public);
        }
    }
}
