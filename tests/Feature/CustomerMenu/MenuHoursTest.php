<?php

namespace Tests\Feature\CustomerMenu;

use App\Support\MenuHours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** The customer learns whether the restaurant is open before filling a basket. */
class MenuHoursTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->admin->givePermissionTo(Permission::findOrCreate('restaurant_menu.view', 'web'), Permission::findOrCreate('restaurant_menu.manage', 'web'));
    }

    /** Every day 10:00 to 02:00, closed on Friday; $with changes single days. */
    private function save(array $with = [], bool $on = true)
    {
        $days = [];
        foreach (array_keys(MenuHours::DAYS) as $day) $days[$day] = ($day === 5 ? [] : ['open' => '1']) + ['start' => '10:00', 'end' => '02:00'];

        return $this->actingAs($this->admin)->post(route('restaurant.menu.hours.update'), ['location_id' => $this->branch->id, 'hours' => $with + $days] + ($on ? ['hours_on' => '1'] : []));
    }

    private function textAt(string $time): ?string
    {
        $this->at($time);

        return MenuHours::status($this->branch->id)['text'] ?? null;
    }

    public function test_nothing_is_shown_until_the_manager_turns_it_on(): void
    {
        $this->get(route('customer-menu.show', $this->branch->code))->assertOk()->assertDontSee('class="tish-hours"', false);
        $this->save([], false)->assertSessionHasNoErrors();
        $this->assertNull(MenuHours::status($this->branch->id));
    }

    public function test_it_follows_the_restaurants_clock_past_midnight_and_over_a_day_off(): void
    {
        $this->save()->assertSessionHasNoErrors();
        // 2026-12-24 is a Thursday.
        foreach ([
            '2026-12-24 09:59' => 'مسكّرين هلا، بنفتح الساعة 10 ص',
            '2026-12-24 10:00' => 'فاتحين هلا لغاية 2 ص',
            '2026-12-25 01:59' => 'فاتحين هلا لغاية 2 ص',
            '2026-12-25 02:00' => 'مسكّرين هلا، بنفتح بكرا الساعة 10 ص',
            '2026-12-26 03:00' => 'مسكّرين هلا، بنفتح الساعة 10 ص',
        ] as $time => $text) {
            $this->assertSame($text, $this->textAt($time), $time);
        }
        $this->at('2026-12-25 01:00');
        $status = MenuHours::status($this->branch->id);
        $this->assertSame([3600000, 'مسكّرين هلا، بنفتح بكرا الساعة 10 ص'], [$status['change_ms'], $status['after']]);

        // One day a week: the day is named.
        $closed = ['start' => '10:00', 'end' => '22:30'];
        $this->save([1 => $closed + ['open' => '1']] + array_fill_keys([2, 3, 4, 5, 6, 7], $closed));
        $this->assertSame('مسكّرين هلا، بنفتح الاثنين الساعة 10 ص', $this->textAt('2026-12-24 12:00'));
        $this->assertSame('فاتحين هلا لغاية 10:30 م', $this->textAt('2026-12-28 12:00'));
        // Around the clock has no closing time.
        $this->save(array_fill_keys(range(1, 7), ['open' => '1', 'start' => '00:00', 'end' => '00:00']));
        $this->assertSame('فاتحين هلا', $this->textAt('2026-12-24 12:00'));
    }

    public function test_the_menu_says_it_and_the_basket_only_when_closed(): void
    {
        $this->save();
        auth()->logout();
        $this->at('2026-12-24 12:00');
        foreach (['show', 'products'] as $page) $this->get(route('customer-menu.'.$page, $this->branch->code))->assertSee('فاتحين هلا لغاية 2 ص');
        $this->get(route('customer-menu.show', [$this->branch->code, 'lang' => 'en']))->assertSee('Open now, until 2 AM');
        foreach (['cart', 'checkout'] as $page) {
            $this->at('2026-12-24 12:00');
            $this->assertMatchesRegularExpression('/class="tish-hours"[^>]*data-open="1"\s+hidden/', $this->get(route('customer-menu.'.$page, [$this->branch->code, 'lang' => 'ar']))->getContent());
            $this->at('2026-12-24 08:00');
            $this->assertMatchesRegularExpression('/class="tish-hours"[^>]*data-open="0"\s+data-change/', $this->get(route('customer-menu.'.$page, $this->branch->code))->getContent());
        }
    }

    public function test_only_the_menu_manager_sets_it_and_wrong_times_are_refused(): void
    {
        $this->actingAs($this->cashier)->post(route('restaurant.menu.hours.update'), ['hours' => []])->assertForbidden();
        $this->save([3 => ['open' => '1', 'start' => '25:00', 'end' => '02:00']])->assertSessionHasErrors();
        $this->save(array_fill_keys(range(1, 7), ['start' => '10:00', 'end' => '22:00']))->assertSessionHasErrors('hours');
        $this->assertNull(MenuHours::status($this->branch->id));
        $this->save();
        $this->actingAs($this->admin)->get(route('restaurant.menu.meal-schedules.index'))->assertOk()->assertSee('ساعات دوام المطعم');
    }
}
