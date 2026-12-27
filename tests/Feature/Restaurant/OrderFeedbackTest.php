<?php

namespace Tests\Feature\Restaurant;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\TishOrderFeedback;
use App\Models\TishPushSubscription;
use App\Services\Restaurant\OrderFeedback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\Concerns\SendsTishPush;
use Tests\TestCase;

/** "How was your order?": who may answer, who is told, and when the question is sent. */
class OrderFeedbackTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant, SendsTishPush;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->pushKeys();
        Http::fake(['*' => Http::response('', 201)]);
    }

    private function received(array $with = [], ?Product $dish = null): Order
    {
        $order = Order::query()->create($with + [
            'order_number' => 'WEB-'.Str::random(8), 'location_id' => $this->branch->id, 'created_by' => $this->admin->id,
            'status' => 'completed', 'completed_at' => now(), 'payment_status' => 'paid', 'subtotal' => 10, 'total_amount' => 10,
            'order_source' => 'customer_menu', 'public_token' => (string) Str::uuid(),
        ]);
        $dish ??= $this->dishes[0];
        $order->items()->create(['product_id' => $dish->id, 'product_name' => $dish->name, 'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);

        return $order;
    }

    private function rate(Order $order, array $with)
    {
        return $this->postJson(route('customer-menu.feedback', $order->public_token), $with);
    }

    private function question(Order $order): array
    {
        return $this->getJson(route('customer-menu.status', $order->public_token))->assertOk()->json('feedback');
    }

    private function follow(Order $order, string $phone): TishPushSubscription
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/'.$phone;

        return TishPushSubscription::query()->create(['order_id' => $order->id, 'endpoint' => $endpoint, 'endpoint_hash' => hash('sha256', $endpoint),
            'p256dh' => $this->keyPair()[0], 'auth_secret' => $this->url64(random_bytes(16)), 'last_state' => 'completed']);
    }

    private function fiveMinutes(): void
    {
        $this->artisan('tish:dispatch-feedback --send')->assertSuccessful();
    }

    public function test_only_a_received_order_is_asked_about_and_only_for_a_week(): void
    {
        $waiting = $this->received(['status' => 'confirmed', 'completed_at' => null]);
        $cancelled = $this->received(['status' => 'cancelled', 'completed_at' => null]);
        $order = $this->received();

        $this->assertFalse($this->question($waiting)['open']);
        $this->rate($waiting, ['rating' => 5])->assertStatus(422);
        $this->rate($cancelled, ['rating' => 1])->assertStatus(422);
        $this->assertTrue($this->question($order)['open']);

        $this->at('2027-01-01 12:00');
        $this->assertFalse($this->question($order)['open']);
        $this->rate($order, ['rating' => 5])->assertStatus(422);
        $this->assertSame(0, TishOrderFeedback::query()->count());
    }

    public function test_the_first_answer_counts(): void
    {
        $order = $this->received();
        $this->rate($order, ['rating' => 5, 'reasons' => ['late'], 'note' => '  '])->assertOk();
        $this->rate($order, ['rating' => 1])->assertOk()->assertJson(['rating' => 5]);

        $feedback = TishOrderFeedback::query()->sole();
        $this->assertSame([5, [], null], [$feedback->rating, $feedback->reasons, $feedback->note]);
        $this->assertSame(['open' => false, 'rating' => 5], $this->question($order));
    }

    public function test_wrong_answers_and_other_orders_are_refused(): void
    {
        $order = $this->received();
        $this->rate($order, ['rating' => 6])->assertStatus(422);
        $this->rate($order, ['rating' => 2, 'reasons' => ['price']])->assertStatus(422);
        $this->rate($order, ['rating' => 2, 'note' => str_repeat('x', 501)])->assertStatus(422);
        $this->postJson(route('customer-menu.feedback', str_repeat('z', 36)), ['rating' => 5])->assertNotFound();

        $counter = $this->received(['order_source' => 'pos']);
        $this->rate($counter, ['rating' => 5])->assertNotFound();
        $this->assertSame(0, TishOrderFeedback::query()->count());
    }

    public function test_a_weak_rating_reaches_the_manager_at_once_and_not_the_cashier(): void
    {
        $customer = Customer::query()->create(['name' => 'أحمد', 'phone' => '0599000000']);
        $this->rate($this->received(['customer_id' => $customer->id]), ['rating' => 2, 'reasons' => ['late', 'taste'], 'note' => 'وصل بارد'])->assertOk();
        $this->rate($this->received(), ['rating' => 3])->assertOk();

        $alert = $this->admin->notifications()->sole()->data;
        $this->assertSame('weak_order_feedback', $alert['type']);
        foreach (['أحمد', 'الطعم', 'التأخير', 'وصل بارد'] as $part) {
            $this->assertStringContainsString($part, $alert['message']);
        }
        $this->assertSame(0, $this->cashier->notifications()->count());
    }

    public function test_the_question_is_sent_an_hour_later_once(): void
    {
        app(OrderFeedback::class)->setAsks($this->branch->id, true);
        $this->follow($this->received(), 'phone');

        $this->at('2026-12-24 12:59');
        $this->fiveMinutes();
        $this->assertSame([], $this->reached());

        $this->at('2026-12-24 13:00');
        $this->fiveMinutes();
        $this->fiveMinutes();
        $this->assertSame(['phone'], $this->reached());
    }

    public function test_nothing_is_sent_while_the_question_is_off_or_already_answered(): void
    {
        $order = $this->received();
        $this->follow($order, 'phone');
        $this->at('2026-12-24 13:30');
        $this->fiveMinutes();
        $this->assertSame([], $this->reached(), 'off until the manager turns it on');

        $this->rate($order, ['rating' => 5])->assertOk();
        app(OrderFeedback::class)->setAsks($this->branch->id, true);
        $this->fiveMinutes();
        $this->assertSame([], $this->reached());
    }

    public function test_a_night_order_is_asked_about_in_the_morning_and_an_old_one_never(): void
    {
        app(OrderFeedback::class)->setAsks($this->branch->id, true);
        $this->follow($this->received(), 'noon');
        $this->at('2026-12-24 21:30');
        $this->follow($this->received(), 'night');

        $this->at('2026-12-24 22:45');
        $this->fiveMinutes();
        $this->assertSame([], $this->reached());

        $this->at('2026-12-25 10:00');
        $this->fiveMinutes();
        $this->assertSame(['night'], $this->reached());
    }

    public function test_a_phone_with_two_orders_is_asked_once_a_day(): void
    {
        app(OrderFeedback::class)->setAsks($this->branch->id, true);
        $this->follow($this->received(), 'phone');
        $this->follow($this->received(), 'phone');
        $this->at('2026-12-24 13:30');
        $this->fiveMinutes();

        $this->assertSame(['phone'], $this->reached());
    }

    public function test_the_page_gathers_opinions_and_the_dishes_with_complaints(): void
    {
        $this->rate($this->received(), ['rating' => 1, 'reasons' => ['late']]);
        $this->rate($this->received(), ['rating' => 5]);
        $this->rate($this->received([], $this->dishes[1]), ['rating' => 4]);

        $page = $this->actingAs($this->admin)->get(route('restaurant.menu.feedback.index', ['location_id' => $this->branch->id]))->assertOk();
        $report = $page->viewData('report');
        $this->assertSame([3, 3.3, 1], [$report['count'], $report['average'], $report['complaints']]);
        $this->assertSame([['label' => 'التأخير', 'count' => 1]], $report['reasons']->all());
        $this->assertSame([['Dish 10', 1, 2]], $report['dishes']->map(fn ($dish) => [$dish->name, (int) $dish->complaints, (int) $dish->orders])->all());

        $this->assertCount(1, $this->get(route('restaurant.menu.feedback.index', ['location_id' => $this->branch->id, 'show' => 'complaints']))->viewData('opinions'));
        // The cashier's own workspace leads back to the cashier screen.
        $this->actingAs($this->cashier)->get(route('restaurant.menu.feedback.index'))->assertRedirect(route('restaurant.pos.index'));
        $this->actingAs($this->cashier)->post(route('restaurant.menu.feedback.update'), ['asks' => 1])->assertForbidden();
    }

    public function test_the_manager_turns_the_question_on_and_off(): void
    {
        foreach ([1, 0] as $on) {
            $this->actingAs($this->admin)->post(route('restaurant.menu.feedback.update'), ['location_id' => $this->branch->id, 'asks' => $on])->assertSessionHasNoErrors();
            $this->assertSame((bool) $on, app(OrderFeedback::class)->asks($this->branch->id));
        }
    }
}
