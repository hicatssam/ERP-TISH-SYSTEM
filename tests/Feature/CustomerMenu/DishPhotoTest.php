<?php

namespace Tests\Feature\CustomerMenu;

use App\Support\DishPhoto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class DishPhotoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Cache::flush();
    }

    /** A dish between two heights (percent) on a plain backdrop. */
    private function photo(string $name, int $top, int $bottom, array $backdrop = [165, 15, 9], int $height = 300): string
    {
        $image = imagecreatetruecolor(300, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$backdrop));
        imagefilledrectangle($image, 60, $top * 3, 240, $bottom * 3 - 1, imagecolorallocate($image, 220, 170, 90));
        ob_start();
        imagepng($image);
        Storage::disk('public')->put('products/'.$name, ob_get_clean());

        return '/storage/products/'.$name;
    }

    public function test_a_dish_high_in_its_photo_comes_down_and_a_tall_one_stays(): void
    {
        $sandwich = $this->photo('sandwich.png', 35, 60);
        $bottle = $this->photo('bottle.png', 25, 85);
        $looks = DishPhoto::looks([$sandwich, $bottle, null, '/storage/products/missing.png', '/storage/../.env', 'https://example.com/a.png']);

        $this->assertSame([$sandwich, $bottle], array_keys($looks));
        $this->assertEqualsWithDelta(9.6, $looks[$sandwich]['down'], 1);
        $this->assertSame('#a50f09', $looks[$sandwich]['red']);
        $this->assertEquals(0, $looks[$bottle]['down']);
    }

    public function test_photos_on_another_backdrop_or_of_another_shape_are_left_alone(): void
    {
        $this->assertSame([], DishPhoto::looks([
            $this->photo('white.png', 30, 60, [255, 255, 255]),
            $this->photo('wide.png', 20, 60, [165, 15, 9], 200),
        ]));
    }

    public function test_a_photo_is_measured_once_and_again_when_it_is_replaced(): void
    {
        $url = $this->photo('dish.png', 35, 60);
        $file = Storage::disk('public')->path('products/dish.png');
        $first = DishPhoto::looks([$url]);
        $time = filemtime($file);
        file_put_contents($file, 'not a picture');
        touch($file, $time);
        $this->assertEquals($first, DishPhoto::looks([$url]));

        touch($file, $time + 60);
        clearstatcache();
        $this->assertSame([], DishPhoto::looks([$url]));
    }
}
