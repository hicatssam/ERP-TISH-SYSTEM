<?php

namespace Tests\Feature\Restaurant;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** Accepting a QR order hands the cashier screen its papers: two invoices and one kitchen ticket. */
class PosAcceptedOrderPrintTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->give('orders.view', 'orders.confirm', 'restaurant_pos.orders.details', 'restaurant_pos.orders.recent', 'restaurant_pos.invoice.print', 'restaurant_pos.invoice.combined_print');
    }

    public function test_accepting_a_qr_order_gives_one_print_with_two_invoices_and_one_kitchen_ticket(): void
    {
        $order = $this->qrOrder();
        $urls = $this->accept($order)->assertOk()->json('print_urls');

        $this->assertCount(1, $urls);
        $paper = $this->get($urls[0])->assertOk()->getContent();
        $this->assertSame(2, substr_count($paper, 'data-document="invoice"'));
        $this->assertSame(1, substr_count($paper, 'data-document="kitchen"'));

        // A second press accepts nothing, so nothing prints again.
        $this->accept($order)->assertForbidden()->assertJsonMissingPath('print_urls');
    }

    public function test_the_cashier_who_accepted_a_paid_qr_order_may_print_it_and_another_may_not(): void
    {
        $order = $this->qrOrder(paid: true);
        $urls = $this->accept($order)->assertOk()->json('print_urls');
        $this->assertEqualsWithDelta(0, (float) $order->fresh()->invoice->remaining_amount, 0.001);
        $this->get($urls[0])->assertOk();

        $other = $this->person('كاشير المساء');
        $other->assignRole('Cashier');
        $this->actingAs($other->fresh())->get($urls[0])->assertForbidden();
    }

    public function test_the_qr_sound_is_told_to_stop_for_orders_someone_has_handled(): void
    {
        $this->give('restaurant_pos.qr.view');
        $accepted = $this->qrOrder();
        $waiting = $this->qrOrder();
        $cancelled = $this->qrOrder();
        $location = $accepted->location_id;
        $ids = implode(',', [$accepted->id, $waiting->id, $cancelled->id]);
        $query = http_build_query(['location_id' => $location, 'live_alerts' => 1, 'ringing' => $ids]);
        $still = fn () => $this->actingAs($this->cashier->fresh())->getJson(route('restaurant.pos.pulse', ['parts' => ['alerts' => $query]]))
            ->assertOk()->assertJsonPath('parts.alerts.status', 200)->json('parts.alerts.body.still_ringing');

        $this->assertEqualsCanonicalizing([$accepted->id, $waiting->id, $cancelled->id], $still());

        $this->accept($accepted)->assertOk();
        Order::query()->whereKey($cancelled->id)->update(['status' => 'cancelled']);
        $this->assertSame([$waiting->id], $still());
    }

    public function test_only_papers_the_cashier_may_print_are_sent(): void
    {
        Role::findByName('Cashier', 'web')->revokePermissionTo('restaurant_pos.invoice.combined_print');
        $urls = $this->accept($this->qrOrder())->assertOk()->json('print_urls');
        $this->assertCount(2, $urls);
        $this->assertStringContainsString('/kitchen-print', $urls[0]);
        $this->assertStringContainsString('/invoice-print', $urls[1]);
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        Role::findByName('Cashier', 'web')->revokePermissionTo('restaurant_pos.invoice.print');
        $urls = $this->accept($this->qrOrder())->assertOk()->json('print_urls');
        $this->assertCount(1, $urls);
        $this->assertStringContainsString('/kitchen-print', $urls[0]);
    }

    public function test_an_order_of_the_cashier_itself_is_not_printed_by_accepting(): void
    {
        $order = $this->qrOrder(with: ['order_source' => 'restaurant_pos']);
        $this->accept($order)->assertOk()->assertJsonPath('print_urls', []);
    }

    public function test_accepting_from_the_order_window_says_what_to_print_once(): void
    {
        $order = $this->qrOrder();
        $page = route('orders.show', $order);
        $this->actingAs($this->cashier->fresh())->from($page)->post(route('orders.confirm', $order))->assertRedirect($page);
        $this->get($page)->assertOk()->assertSee('data-accepted-order-prints', false)->assertSee('invoice-print', false);
        $this->get($page)->assertOk()->assertDontSee('data-accepted-order-prints', false);
    }

    public function test_the_orders_list_prints_the_kitchen_ticket_for_whoever_may(): void
    {
        $order = $this->qrOrder();
        $ticket = "/restaurant/pos/orders/{$order->id}/kitchen-print";
        $list = fn () => $this->actingAs($this->cashier->fresh())->get(route('restaurant.pos.index', ['recent_orders_only' => 1]))->assertOk();
        $list()->assertDontSee($ticket, false);

        $this->accept($order)->assertOk();
        $list()->assertSee($ticket, false);

        Role::findByName('Cashier', 'web')->revokePermissionTo('restaurant_pos.kitchen.print');
        $list()->assertDontSee($ticket, false);
    }

    public function test_the_invoice_page_tells_the_cashier_whose_whatsapp_gets_its_picture(): void
    {
        $order = $this->qrOrder(with: ['guest_name' => 'سارة', 'guest_phone' => '0599123456']);
        $urls = $this->accept($order)->assertOk()->json('print_urls');
        $this->get($urls[0])->assertOk()
            ->assertSee('data-number="'.$order->order_number.'" data-customer="سارة" data-phone="0599123456"', false);

        $this->get(route('restaurant.pos.index'))->assertOk()->assertSee('id="tishInvoiceShare"', false);
        $this->get(route('restaurant.pos.index', ['recent_orders_only' => 1]))->assertOk()
            ->assertSee('data-invoice-share="'.route('restaurant.pos.orders.invoice-print', $order).'"', false);
    }

    private function give(string ...$names): void
    {
        foreach ($names as $name) {
            Role::findByName('Cashier', 'web')->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function accept(Order $order)
    {
        return $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.status', $order), ['action' => 'confirm']);
    }

    private function qrOrder(bool $paid = false, array $with = []): Order
    {
        $order = Order::query()->create($with + [
            'order_number' => 'WEB-'.Str::random(8), 'location_id' => $this->branch->id, 'created_by' => $this->admin->id,
            'status' => 'draft', 'payment_status' => $paid ? 'paid' : 'payment_pending', 'restaurant_service_type' => 'takeaway',
            'payment_arrangement' => $paid ? 'pay_now' : 'pay_on_pickup', 'subtotal' => 10, 'total_amount' => 10,
            'order_source' => 'customer_menu', 'public_token' => (string) Str::uuid(),
        ]);
        $dish = $this->dishes[0];
        $order->items()->create(['product_id' => $dish->id, 'product_name' => $dish->name, 'quantity' => 1, 'unit_price' => 10, 'line_total' => 10]);
        if ($paid) {
            Payment::query()->create(['order_type' => 'order', 'order_id' => $order->id, 'payment_method_id' => $this->bank->id,
                'location_id' => $this->branch->id, 'amount' => 10, 'status' => 'confirmed', 'received_by' => $this->admin->id, 'paid_at' => now()]);
        }

        return $order;
    }
}
