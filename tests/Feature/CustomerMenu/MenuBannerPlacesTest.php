<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Banner;
use App\Models\MenuBanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** Banners open with the menu, and the manager finds them in one place. */
class MenuBannerPlacesTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    public function test_customers_meet_the_banner_before_the_sections(): void
    {
        $this->openRestaurant();
        Banner::create(['title' => 'عرض', 'image' => 'assets/tish-paper/campaign/double-smash.webp', 'is_active' => true, 'sort_order' => 0]);
        $html = $this->get(route('customer-menu.show', $this->branch->code))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'id="homePromotion"'));
        $this->assertLessThan(strpos($html, 'id="tishMealSchedule"'), strpos($html, 'id="homePromotion"'));
        $this->assertGreaterThan(strpos($html, 'id="searchInput"'), strpos($html, 'id="homePromotion"'));
        // Then the dishes people order most, the sections, what is new, and the whole list.
        $places = array_map(fn (string $id) => strpos($html, 'id="'.$id.'"'), ['tishMealSchedule', 'featuredSection', 'categories', 'newSection', 'menuCatalog']);
        $this->assertNotContains(false, $places);
        $sorted = $places;
        sort($sorted);
        $this->assertSame($sorted, $places);
    }

    public function test_a_banner_carries_only_the_words_written_for_it(): void
    {
        $this->openRestaurant();
        $picture = 'assets/tish-paper/campaign/double-smash.webp';
        $general = Banner::create(['title' => '', 'image' => $picture, 'is_active' => true, 'sort_order' => 0]);
        MenuBanner::create(['location_id' => $this->branch->id, 'image' => $picture, 'is_active' => true]);
        $page = fn () => $this->get(route('customer-menu.show', $this->branch->code))->assertOk();
        $page()->assertSee('banner-slide', false)->assertDontSee('class="banner-copy"', false);

        $general->update(['cta_text' => 'جرّبه هلا']);
        $page()->assertSee('جرّبه هلا')->assertDontSee('اطلب الآن <i', false);
    }

    public function test_the_manager_has_one_banner_link_and_sees_the_pictures_customers_see(): void
    {
        $this->openRestaurant();
        MenuBanner::create(['location_id' => $this->branch->id, 'image' => 'assets/tish-paper/campaign/double-smash.webp', 'title' => 'قديم', 'is_active' => true]);
        Permission::findOrCreate('settings.manage', 'web');
        $menuOnly = $this->person('مسؤول المنيو');
        $menuOnly->givePermissionTo(Permission::findOrCreate('restaurant.view', 'web'), Permission::findOrCreate('restaurant_menu.view', 'web'));
        $old = route('restaurant.menu.banners.index');

        $this->actingAs($menuOnly)->get($old)->assertOk()->assertSee('بطاقات إعلانات المنيو')
            ->assertSee(\App\Support\PublicImageUrl::url('assets/tish-paper/campaign/double-smash.webp'), false)->assertDontSee('storage/assets/', false);
        $this->admin->givePermissionTo('settings.manage', 'restaurant_menu.view');
        $this->actingAs($this->admin->fresh())->get(route('banners.index'))->assertOk()
            ->assertSee('إعلانات المنيو الإلكتروني')->assertDontSee('<span>بطاقات إعلانات المنيو</span>', false)->assertSee('1 إعلان مفعّل من الشاشة القديمة');
    }
}
