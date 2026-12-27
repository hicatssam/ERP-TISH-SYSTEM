<?php

namespace Tests\Feature\Restaurant;

use App\Models\RestaurantMenuItem;
use App\Models\TishOfferCampaign;
use App\Models\TishOfferDelivery;
use App\Models\TishOfferRun;
use App\Services\Restaurant\OfferCampaigns;
use App\Services\Restaurant\TishWebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\Concerns\SendsTishPush;
use Tests\TestCase;

/** Offers to customers' phones: who gets them, when, and how often. 2026-12-24 is a Thursday. */
class OfferCampaignsTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant, SendsTishPush;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->pushKeys();
        Http::fake(['*' => Http::response('', 201)]);
        Storage::fake('public');
    }

    private function write(array $with = [])
    {
        return $this->actingAs($this->admin)->from('/back')->post(route('restaurant.menu.offers.store'), $with + [
            'location_id' => $this->branch->id, 'title_ar' => 'عرض الخميس', 'body_ar' => 'اليوم فقط', 'when' => 'now',
        ]);
    }

    private function minute(): void
    {
        $this->artisan('tish:dispatch-offers --send')->assertSuccessful();
    }

    public function test_an_offer_reaches_only_phones_that_agreed_to_offers(): void
    {
        $this->phone($this->branch, 'yes');
        $this->phone($this->branch, 'meals-only', ['offers_consented_at' => null]);
        $this->phone($this->branch, 'left', ['is_active' => false, 'unsubscribed_at' => now()]);

        $this->write()->assertSessionHasNoErrors();
        $this->assertSame([], $this->reached(), 'writing an offer sends nothing by itself');

        $this->minute();
        $this->minute();

        $this->assertSame(['yes'], $this->reached(), 'one copy, however many minutes pass');
        $run = TishOfferRun::query()->sole();
        $this->assertSame(['done', 1, 1], [$run->status, $run->targeted, $run->sent]);
        $this->assertSame('finished', TishOfferCampaign::query()->sole()->status);
    }

    public function test_without_the_send_option_nothing_is_sent(): void
    {
        $this->phone($this->branch, 'yes');
        $this->write();

        $this->artisan('tish:dispatch-offers')->assertSuccessful();

        $this->assertSame([], $this->reached());
        $this->assertSame(0, TishOfferRun::query()->count());
    }

    public function test_more_than_fifty_phones_are_reached(): void
    {
        foreach (range(1, 60) as $i) {
            $this->phone($this->branch, 'p'.$i);
        }
        $this->write();
        $this->minute();

        $this->assertCount(60, $this->reached());
        $this->assertSame(60, TishOfferRun::query()->sole()->sent);
    }

    public function test_the_next_minute_continues_with_the_phones_that_are_left(): void
    {
        foreach (range(1, 4) as $i) {
            $this->phone($this->branch, 'p'.$i);
        }
        $this->write();
        $offers = app(OfferCampaigns::class);

        $offers->dispatch(0);
        $this->assertSame('sending', TishOfferRun::query()->sole()->status);
        $offers->dispatch();

        $this->assertCount(4, $this->reached());
        $this->assertSame('done', TishOfferRun::query()->sole()->status);
    }

    public function test_the_thursday_offer_goes_out_every_thursday_at_its_time(): void
    {
        $this->phone($this->branch, 'yes');
        $this->write(['when' => 'weekly', 'weekday' => 4, 'send_time' => '13:00'])->assertSessionHasNoErrors();

        $this->at('2026-12-24 12:59');
        $this->minute();
        $this->assertCount(0, $this->reached());

        foreach (['2026-12-24 13:00' => 1, '2026-12-24 13:01' => 1, '2026-12-27 13:00' => 1, '2026-12-31 13:02' => 2, '2027-01-07 13:00' => 3] as $time => $copies) {
            $this->at($time);
            $this->minute();
            $this->assertCount($copies, $this->reached(), $time);
        }
        $this->assertSame('active', TishOfferCampaign::query()->sole()->status);
    }

    public function test_a_weekly_offer_written_after_todays_time_starts_next_week(): void
    {
        $this->phone($this->branch, 'yes');
        $this->write(['when' => 'weekly', 'weekday' => 4, 'send_time' => '11:45'])->assertSessionHasNoErrors();
        $this->minute();
        $this->assertCount(0, $this->reached());

        $this->at('2026-12-31 11:45');
        $this->minute();
        $this->assertCount(1, $this->reached());
    }

    public function test_a_weekly_offer_stops_after_its_last_day_or_when_paused(): void
    {
        $this->phone($this->branch, 'yes');
        $this->write(['when' => 'weekly', 'weekday' => 4, 'send_time' => '13:00', 'ends_on' => '2026-12-31']);
        $offer = TishOfferCampaign::query()->sole();
        $change = fn (string $action) => $this->actingAs($this->admin)
            ->post(route('restaurant.menu.offers.update', $offer->id), ['location_id' => $this->branch->id, 'action' => $action])->assertSessionHasNoErrors();

        $change('pause');
        $this->at('2026-12-24 13:00');
        $this->minute();
        $this->assertCount(0, $this->reached());

        $change('resume');
        $this->at('2026-12-31 13:00');
        $this->minute();
        $this->assertCount(1, $this->reached());

        $this->at('2027-01-07 13:00');
        $this->minute();
        $this->assertCount(1, $this->reached());
        $this->assertSame('finished', $offer->fresh()->status);
    }

    public function test_a_third_offer_within_seven_days_is_refused(): void
    {
        $this->phone($this->branch, 'yes');
        $this->write(['when' => 'weekly', 'weekday' => 4, 'send_time' => '13:00'])->assertSessionHasNoErrors();
        $this->write(['when' => 'later', 'send_at' => '2026-12-28 12:00'])->assertSessionHasNoErrors();

        $this->write(['when' => 'later', 'send_at' => '2026-12-29 12:00'])->assertSessionHasErrors('send_at');
        $this->write(['when' => 'later', 'send_at' => '2027-01-04 12:00'])->assertSessionHasNoErrors();
        $this->assertSame(3, TishOfferCampaign::query()->count());
    }

    public function test_the_weekly_limit_also_holds_at_the_moment_of_sending(): void
    {
        $this->phone($this->branch, 'yes');
        foreach (range(1, 3) as $i) {
            TishOfferCampaign::query()->create(['location_id' => $this->branch->id, 'title_ar' => "عرض $i", 'body_ar' => 'نص',
                'schedule' => 'once', 'send_at' => now(), 'status' => 'active']);
        }
        $this->minute();

        $this->assertCount(2, $this->reached());
        $this->assertSame('limit', TishOfferRun::query()->where('status', 'skipped')->sole()->reason);
    }

    public function test_no_offer_goes_out_at_night_or_long_after_its_time(): void
    {
        $this->phone($this->branch, 'yes');
        $this->write(['when' => 'later', 'send_at' => '2026-12-24 22:00'])->assertSessionHasErrors('send_at');
        $this->write(['when' => 'weekly', 'weekday' => 4, 'send_time' => '08:00'])->assertSessionHasErrors('send_time');
        $this->write(['when' => 'later', 'send_at' => '2026-12-23 12:00'])->assertSessionHasErrors('send_at');
        $this->write(['when' => 'later', 'send_at' => '2026-12-24 15:00'])->assertSessionHasNoErrors();

        // The server was off at three o'clock.
        $this->at('2026-12-24 17:00');
        $this->minute();
        $this->assertCount(0, $this->reached());
        $this->assertSame('late', TishOfferRun::query()->sole()->reason);

        $this->at('2026-12-24 23:00');
        $this->write()->assertSessionHasErrors('when');
    }

    public function test_sending_stops_at_night_even_with_phones_left(): void
    {
        $this->phone($this->branch, 'yes');
        $this->at('2026-12-24 20:59');
        $this->write()->assertSessionHasNoErrors();
        app(OfferCampaigns::class)->dispatch(0);
        $this->at('2026-12-24 21:00');
        $this->minute();

        $this->assertCount(0, $this->reached());
    }

    public function test_opening_the_notification_is_counted_and_shows_the_item(): void
    {
        $this->phone($this->branch, 'yes');
        $dish = $this->dishes[0];
        $this->write(['product_id' => $dish->id]);
        $this->minute();
        $token = TishOfferDelivery::query()->sole()->open_token;
        auth()->logout();

        $this->get(route('customer-menu.offer', $token))->assertRedirect(route('customer-menu.product.show', ['MN', $dish->id]));
        $this->get(route('customer-menu.offer', $token));
        $this->assertSame(1, TishOfferDelivery::query()->whereNotNull('opened_at')->count());

        RestaurantMenuItem::query()->where('product_id', $dish->id)->update(['is_active' => false]);
        $this->get(route('customer-menu.offer', $token))->assertRedirect(route('customer-menu.show', 'MN'));
        $this->get(route('customer-menu.offer', str_repeat('x', 40)))->assertNotFound();
    }

    public function test_a_phone_that_is_gone_is_switched_off(): void
    {
        $this->swap(TishWebPushSender::class, new class extends TishWebPushSender
        {
            public function deliver(string $endpoint, string $p256dh, string $authSecret, array $message): int
            {
                return 410;
            }
        });
        $phone = $this->phone($this->branch, 'gone');
        $this->write();
        $this->minute();

        $this->assertFalse($phone->fresh()->is_active);
        $this->assertSame([1, 0], [TishOfferRun::query()->sole()->targeted, TishOfferRun::query()->sole()->sent]);
    }

    public function test_the_photo_is_kept_as_a_light_copy(): void
    {
        $this->write(['image' => UploadedFile::fake()->image('offer.png', 2400, 1200)])->assertSessionHasNoErrors();
        $image = TishOfferCampaign::query()->sole()->image;

        Storage::disk('public')->assertExists($image);
        [$width, $height] = getimagesize(Storage::disk('public')->path($image));
        $this->assertSame([900, 450], [$width, $height]);
    }

    public function test_testing_an_offer_reaches_the_managers_phone_only(): void
    {
        $mine = $this->phone($this->branch, 'mine');
        $this->phone($this->branch, 'customer');
        $this->write(['when' => 'later', 'send_at' => '2026-12-25 12:00']);
        $url = route('restaurant.menu.offers.test', TishOfferCampaign::query()->sole()->id);

        $this->postJson($url, ['location_id' => $this->branch->id, 'endpoint' => $mine->endpoint, 'auth' => 'wrong'])->assertStatus(422);
        $this->postJson($url, ['location_id' => $this->branch->id, 'endpoint' => $mine->endpoint, 'auth' => $mine->auth_secret])->assertOk();

        $this->assertSame(['mine'], $this->reached());
        $this->assertSame(0, TishOfferRun::query()->count());
    }

    public function test_only_who_manages_the_menu_writes_offers(): void
    {
        $this->actingAs($this->cashier)->post(route('restaurant.menu.offers.store'), [
            'location_id' => $this->branch->id, 'title_ar' => 'x', 'body_ar' => 'y', 'when' => 'now'])->assertForbidden();
        $this->assertSame(0, TishOfferCampaign::query()->count());

        $this->write(['when' => 'weekly', 'weekday' => 4, 'send_time' => '13:00']);
        $this->actingAs($this->admin)->get(route('restaurant.menu.notifications.index', ['location_id' => $this->branch->id]))
            ->assertOk()->assertSee('عرض الخميس')->assertSee('كل الخميس الساعة 13:00')->assertSee('id="tnOffers"', false);
    }

    public function test_a_customer_chooses_offers_apart_from_meal_reminders(): void
    {
        $phone = $this->phone($this->branch, 'c', ['offers_consented_at' => null]);
        $keys = ['p256dh' => $phone->p256dh, 'auth' => $phone->auth_secret];
        $save = fn (array $with) => $this->postJson(route('customer-menu.visitor-push.save', 'MN'),
            $with + ['endpoint' => $phone->endpoint, 'keys' => $keys, 'language' => 'ar', 'consent' => true])->assertOk();
        $status = fn () => $this->postJson(route('customer-menu.visitor-push.status', 'MN'), ['endpoint' => $phone->endpoint, 'auth' => $keys['auth']])->json();

        $save([]); // a page opened before this update
        $this->assertSame([true, false], [$status()['subscribed'], $status()['offers']]);
        $save(['offers' => true]);
        $this->assertTrue($status()['offers']);
        $save(['offers' => false]);
        $this->assertSame([true, false], [$status()['subscribed'], $status()['offers']]);

        $save(['offers' => true]);
        $this->deleteJson(route('customer-menu.meal-push.unsubscribe'), ['endpoint' => $phone->endpoint, 'auth' => $keys['auth']])->assertOk();
        $this->assertNull($phone->fresh()->offers_consented_at);
    }
}
