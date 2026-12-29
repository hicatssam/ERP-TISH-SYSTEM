<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Modifier;
use App\Support\AddonPicture;
use Tests\TestCase;

class AddonPictureTest extends TestCase
{
    private const FOLDER = '/assets/tish-paper/builder/';

    public function test_a_picture_saved_in_a_format_that_is_gone_is_found_in_the_one_that_is_there(): void
    {
        $name = 'central-addon-38380a7f5e71faf137862ad038aeb28d';
        $this->assertSame(self::FOLDER.$name.'.webp', AddonPicture::existing(self::FOLDER.$name.'.png'));
        $this->assertStringEndsWith($name.'.webp', (string) AddonPicture::for(new Modifier(['name' => 'Anything', 'configuration' => ['tish_central_image' => self::FOLDER.$name.'.png']])));
        // Only the pictures of the add-ons, whatever was saved.
        foreach ([null, ['x'], '/.env', self::FOLDER.'../../../.env', self::FOLDER.'gone.png'] as $path) {
            $this->assertNull(AddonPicture::existing($path));
        }
    }

    public function test_the_known_add_ons_have_a_picture_without_one_of_their_own(): void
    {
        $seen = [];
        foreach (['شريحة جبنة بيضاء', 'شريحة جبنة صفراء', 'قطعة لحم وزن 140 غرام', 'قطعة لحمة 90 غرام', 'قطعة صدر دجاج', 'فرايز'] as $name) {
            $seen[] = $picture = AddonPicture::for(new Modifier(['name' => 'Add-on', 'name_ar' => $name]));
            $this->assertNotNull($picture, $name);
        }
        $this->assertCount(6, array_unique($seen));
        $this->assertNull(AddonPicture::for(new Modifier(['name' => 'Pickles', 'name_ar' => 'مخلل'])));
    }
}
