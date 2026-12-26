<?php

namespace Tests\Feature\Restaurant;

use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** «إدارة الطلب» on the cashier screen: the order page, opened inside a window by a cashier. */
class CashierOrderWindowTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->allow('orders.view', 'orders.confirm', 'orders.complete', 'restaurant_pos.orders.details', 'restaurant_pos.orders.complete');
        $this->actingAs($this->cashier->fresh());
    }

    #[Test]
    public function a_cashier_accepts_a_qr_order_from_the_order_page_and_stays_on_it(): void
    {
        $order = $this->qrOrder();
        $page = route('orders.show', $order);

        $this->get($page)->assertOk()->assertSee(route('orders.confirm', $order), false);
        $this->from($page)->post(route('orders.confirm', $order))->assertRedirect($page)->assertSessionHasNoErrors();

        $this->assertSame('confirmed', $order->fresh()->statusValue());
        $this->assertNotNull($order->fresh()->invoice);
        $this->assertEquals(38, \App\Models\Inventory::query()->where('product_id', $this->dishes[0]->id)->value('quantity'));

        // The same press twice takes nothing twice.
        $this->from($page)->post(route('orders.confirm', $order))->assertForbidden();
        $this->assertEquals(38, \App\Models\Inventory::query()->where('product_id', $this->dishes[0]->id)->value('quantity'));

        $order->kitchenTickets()->update(['status' => 'served']);
        $this->from($page)->post(route('orders.complete', $order))->assertRedirect($page)->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->fresh()->statusValue());
    }

    #[Test]
    public function an_order_that_waits_for_its_payment_is_not_accepted_and_the_reason_is_shown(): void
    {
        foreach (['customer_menu', 'restaurant_pos'] as $source) {
            $order = $this->qrOrder(['order_source' => $source, 'payment_arrangement' => 'pay_now']);
            $page = route('orders.show', $order);
            $this->from($page)->post(route('orders.confirm', $order))->assertRedirect($page)->assertSessionHasErrors('order');
            $this->assertSame('draft', $order->fresh()->statusValue());
        }

        $order = $this->qrOrder();
        Payment::query()->create(['order_type' => 'order', 'order_id' => $order->id, 'location_id' => $this->branch->id, 'payment_method_id' => $this->bank->id,
            'amount' => 20, 'status' => 'pending_verification', 'received_by' => $this->admin->id, 'paid_at' => now()]);
        $page = route('orders.show', $order);
        $this->from($page)->post(route('orders.confirm', $order))->assertRedirect($page)->assertSessionHasErrors('order');
        $this->assertSame('draft', $order->fresh()->statusValue());
    }

    #[Test]
    public function the_permission_and_the_branch_still_decide(): void
    {
        $order = $this->qrOrder();
        $elsewhere = $this->qrOrder(['location_id' => Location::create(['name' => 'Other', 'code' => 'OT', 'type' => 'branch', 'is_active' => true])->id]);
        $this->post(route('orders.confirm', $elsewhere))->assertForbidden();

        foreach (['orders.confirm', 'restaurant_pos.orders.confirm', 'restaurant_pos.use'] as $name) {
            $role = Role::findByName('Cashier', 'web');
            $role->revokePermissionTo($name);
            $this->actingAs($this->cashier->fresh())->post(route('orders.confirm', $order))->assertForbidden();
            $role->givePermissionTo($name);
        }
        $this->assertSame('draft', $order->fresh()->statusValue());
        $this->assertSame('draft', $elsewhere->fresh()->statusValue());
    }

    private function allow(string ...$names): void
    {
        foreach ($names as $name) {
            Role::findByName('Cashier', 'web')->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    /** Two of the first dish, 20, to be paid when it is collected. */
    private function qrOrder(array $with = []): Order
    {
        $order = Order::query()->create($with + ['order_number' => 'WEB-'.Str::upper(Str::random(8)), 'location_id' => $this->branch->id,
            'created_by' => $this->admin->id, 'status' => 'draft', 'payment_status' => 'payment_pending', 'payment_arrangement' => 'pay_on_pickup',
            'restaurant_service_type' => 'takeaway', 'subtotal' => 20, 'total_amount' => 20, 'order_source' => 'customer_menu',
            'public_token' => Str::random(40)]);
        OrderItem::query()->create(['order_id' => $order->id, 'product_id' => $this->dishes[0]->id, 'product_name' => 'Dish 10',
            'quantity' => 2, 'unit_price' => 10, 'line_total' => 20]);

        return $order;
    }
}
