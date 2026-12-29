<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\SystemSetting;
use App\Support\MenuSeason;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** The holiday look comes on its first day, leaves after its last one, and never touches the menu's own settings. */
class MenuSeasonTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->admin->givePermissionTo(Permission::findOrCreate('restaurant_menu.view', 'web'), Permission::findOrCreate('restaurant_menu.manage', 'web'));
    }

    private function save(string $look, string $from, string $to, array $with = [])
    {
        return $this->actingAs($this->admin)->post(route('restaurant.menu.season.update'), $with + [
            'look' => $look, 'on' => '1', 'from' => $from, 'to' => $to, 'falling' => '1', 'ar' => 'كل عام وأنتم بخير', 'en' => 'Happy holidays',
        ]);
    }

    /** The look a customer who is not signed in sees; null is the menu's own. */
    private function seen(string $page = 'customer-menu.show'): ?string
    {
        auth()->logout();
        $this->flushSession();
        $html = $this->get(route($page, $this->branch->code))->assertOk()->getContent();
        $look = preg_match('/class="season season--(\w+)[ "]/', $html, $found) ? $found[1] : null;
        $this->assertSame($look !== null, str_contains($html, 'bundle-season'));

        return $look;
    }

    public function test_it_begins_and_ends_by_itself_and_the_original_page_returns_unchanged(): void
    {
        $settings = fn () => SystemSetting::query()->where('key', '!=', 'customer_menu_seasons')->orderBy('key')->pluck('value', 'key')->all();
        $before = $settings();
        $this->assertNull($this->seen());
        $this->save('new_year', '2026-12-30', '2027-01-02')->assertSessionHasNoErrors();

        // Days change at midnight in Gaza, not in the server's zone.
        foreach (['2026-12-29 23:59' => null, '2026-12-30 00:01' => 'new_year', '2027-01-02 23:59' => 'new_year', '2027-01-03 00:01' => null] as $time => $look) {
            $this->at($time);
            $this->assertSame($look, $this->seen(), $time);
        }
        $this->assertSame($before, $settings());
    }

    public function test_every_menu_page_wears_it_and_nothing_falls_over_the_checkout(): void
    {
        $this->save('christmas', '2026-12-20', '2027-01-07');
        foreach (['show', 'products', 'cart', 'favorites', 'my-orders', 'checkout'] as $page) {
            $this->assertSame('christmas', $this->seen('customer-menu.'.$page), $page);
        }
        $this->get(route('customer-menu.products', $this->branch->code))->assertSee('season-fall', false);
        $this->get(route('customer-menu.checkout', $this->branch->code))->assertDontSee('season-fall', false);
        $this->get(route('customer-menu.show', $this->branch->code))->assertSee('كل عام وأنتم بخير')->assertDontSee('season--lights', false)->assertDontSee('season-string', false);
        $this->save('christmas', '2026-12-20', '2027-01-07', ['lights' => '1']);
        $this->assertSame('christmas', $this->seen());
        $this->get(route('customer-menu.show', $this->branch->code))->assertSee('season--lights', false);
        // The pin button has its own ring of lights.
        $this->get(route('customer-menu.products', $this->branch->code))->assertSee('season-string--ring', false);
    }

    public function test_the_home_page_says_only_what_the_manager_wrote(): void
    {
        SystemSetting::set('customer_menu_title', '');
        SystemSetting::set('customer_menu_subtitle', '');
        // The visible text of the block under the picture.
        $said = function (string $language = 'ar'): string {
            $page = $this->get(route('customer-menu.show', ['location' => $this->branch->code, 'lang' => $language]))->assertOk()->getContent();
            $this->assertSame(1, preg_match('~<div class="reference-home-copy[^>]*>(.*?)</div>~s', $page, $found));

            return trim(strip_tags(preg_replace('~<h1 class="tish-drive-hero-sr">.*?</h1>~s', '', $found[1])));
        };
        $this->assertSame('', $said());

        $this->save('christmas', '2026-12-20', '2027-01-07', ['ar' => '', 'en' => ''])->assertSessionHasNoErrors();
        $this->assertSame('christmas', $this->seen());
        $this->assertSame('', $said());
        $this->assertSame('', $said('en'));

        // The example in the form is not a greeting.
        $this->assertSame('', \App\Support\MenuSeason::all()['new_year']['ar']);

        // A sentence in one language does not fill the other.
        $this->save('christmas', '2026-12-20', '2027-01-07', ['en' => ''])->assertSessionHasNoErrors();
        $this->assertSame('كل عام وأنتم بخير', $said());
        $this->assertSame('', $said('en'));

        // The menu's own title, when there is one.
        $this->save('christmas', '2026-12-20', '2027-01-07', ['ar' => '', 'en' => ''])->assertSessionHasNoErrors();
        SystemSetting::set('customer_menu_title', 'أهلين');
        $this->assertSame('أهلين', $said());
    }

    public function test_the_new_year_wins_inside_christmas_and_christmas_returns_after_it(): void
    {
        $this->save('christmas', '2026-12-20', '2027-01-07');
        $this->save('new_year', '2026-12-30', '2027-01-02');
        foreach (['2026-12-29 12:00' => 'christmas', '2026-12-31 12:00' => 'new_year', '2027-01-03 12:00' => 'christmas', '2027-01-08 12:00' => null] as $time => $look) {
            $this->at($time);
            $this->assertSame($look, $this->seen(), $time);
        }
        $this->at('2026-12-31 12:00');
        $midnight = \Carbon\CarbonImmutable::parse('2027-01-01 00:00', 'Asia/Gaza')->getTimestamp();
        $this->get(route('customer-menu.show', $this->branch->code))->assertSee('data-season-midnight="'.$midnight.'"', false);
        // Switched off by hand, before its last day.
        $this->save('new_year', '2026-12-30', '2027-01-02', ['on' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('christmas', $this->seen());
    }

    public function test_christmas_shows_its_own_home_picture_and_the_original_one_returns(): void
    {
        $home = fn () => $this->get(route('customer-menu.show', $this->branch->code))->assertOk();
        $home()->assertSee('tish-drive-hero-art"', false)->assertDontSee('season-scene', false);
        $this->save('christmas', '2026-12-20', '2027-01-07');
        $home()->assertSee('season-scene', false)->assertDontSee('tish-drive-hero-art"', false);
        $home()->assertSee("classList.add('season--settled')", false);
        $this->at('2027-01-08 00:01');
        $home()->assertSee('tish-drive-hero-art"', false)->assertDontSee('season-scene', false);
    }

    public function test_the_script_that_rests_unseen_lights_comes_only_with_the_lights(): void
    {
        $page = fn () => $this->get(route('customer-menu.products', $this->branch->code))->assertOk();
        $page()->assertDontSee('view-season-lights', false);
        $this->save('christmas', '2026-12-20', '2027-01-07', ['lights' => '1']);
        $page()->assertSee('min/view-season-lights.js', false);
        $this->save('christmas', '2026-12-20', '2027-01-07', ['lights' => '0']);
        $page()->assertDontSee('view-season-lights', false);
    }

    public function test_the_picture_of_a_year_shows_only_in_the_season_that_leads_to_it(): void
    {
        $home = fn () => $this->get(route('customer-menu.show', $this->branch->code))->assertOk();
        $this->save('christmas', '2026-12-20', '2027-01-07');
        $home()->assertSee('season/year-2027-720.webp', false)->assertDontSee('season-medal', false);
        $this->at('2026-12-31 12:00');
        $this->save('new_year', '2026-12-30', '2027-01-02');
        $this->assertSame('new_year', $this->seen());
        $home()->assertSee('season/year-2027-720.webp', false)->assertDontSee('tish-drive-hero-art"', false);
        $this->assertFileExists(public_path('assets/tish-paper/season/year-2027-1200.webp'));

        // A year later: the village again, and the restaurant's own picture under the new year look.
        $this->at('2027-12-26 12:00');
        $this->save('christmas', '2027-12-20', '2028-01-07');
        $home()->assertSee('season-medal', false)->assertDontSee('season/year-', false);
        $this->at('2027-12-31 12:00');
        $this->save('new_year', '2027-12-30', '2028-01-02');
        $home()->assertSee('tish-drive-hero-art"', false)->assertDontSee('season/year-', false);
    }

    public function test_one_button_brings_the_original_back_at_once_and_keeps_the_dates(): void
    {
        $page = fn () => $this->actingAs($this->admin)->get(route('restaurant.menu.season.index'))->assertOk();
        $page()->assertDontSee('العودة إلى التصميم الأصلي الآن');
        $this->save('christmas', '2026-12-20', '2027-01-06');
        $this->save('new_year', '2026-12-30', '2027-01-02');
        $page()->assertSee('العودة إلى التصميم الأصلي الآن');
        $this->actingAs($this->cashier)->post(route('restaurant.menu.season.original'))->assertForbidden();
        $this->assertSame('christmas', $this->seen());

        $this->actingAs($this->admin)->post(route('restaurant.menu.season.original'))->assertRedirect(route('restaurant.menu.season.index'));
        foreach (['2026-12-24 12:00', '2026-12-31 12:00'] as $time) {
            $this->at($time);
            $this->assertNull($this->seen(), $time);
        }
        $page()->assertDontSee('العودة إلى التصميم الأصلي الآن')->assertSee('value="2027-01-06"', false);
    }

    public function test_a_preview_is_only_on_the_managers_own_screen(): void
    {
        $menu = route('customer-menu.show', $this->branch->code);
        $this->actingAs($this->admin)->get($menu.'?season=christmas')->assertSee('season--christmas', false)->assertSee('معاينة لك فقط');
        $this->get(route('customer-menu.products', $this->branch->code))->assertSee('season--christmas', false);
        $this->get($menu.'?season=off')->assertDontSee('season--christmas', false);
        $this->get($menu.'?season=christmas');
        $this->assertNull($this->seen());
        $this->get($menu.'?season=christmas')->assertOk()->assertDontSee('season--christmas', false);
        $this->actingAs($this->cashier)->get($menu.'?season=christmas')->assertDontSee('season--christmas', false);
    }

    public function test_only_the_menu_manager_sets_it_and_it_cannot_be_left_on_for_months(): void
    {
        $this->actingAs($this->cashier)->get(route('restaurant.menu.season.index'))->assertRedirect(route('restaurant.pos.index'));
        $this->actingAs($this->cashier)->post(route('restaurant.menu.season.update'), ['look' => 'christmas'])->assertForbidden();
        $this->save('christmas', '2026-12-20', '2026-12-10')->assertSessionHasErrors('to');
        $this->save('christmas', '2026-12-20', '2027-06-10')->assertSessionHasErrors('to');
        $this->save('halloween', '2026-12-20', '2026-12-21')->assertSessionHasErrors('look');
        $this->assertNull(MenuSeason::live());
        $this->actingAs($this->admin)->get(route('restaurant.menu.season.index'))->assertOk()->assertSee('يظهر للزبون الآن التصميم الأصلي')->assertSee('value="2027-01-03"', false);
        $this->save('christmas', '2026-12-20', '2027-01-07');
        $this->actingAs($this->admin)->get(route('restaurant.menu.season.index'))->assertSee('ظاهر للزبائن');
    }
}
