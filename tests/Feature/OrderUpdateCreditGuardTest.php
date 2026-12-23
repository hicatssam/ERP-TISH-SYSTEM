<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Location;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Models\User;
use App\Services\Orders\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OrderUpdateCreditGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private function order(bool $confirm = true): Order
    {
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
        $order = app(OrderService::class)->createOrder([
            'location_id' => Location::query()->where('code', 'B01')->value('id'),
            'sales_channel_id' => SalesChannel::query()->where('slug', 'tish-direct')->value('id'),
            'restaurant_service_type' => 'takeaway',
            'order_source' => 'restaurant_pos',
            'payment_arrangement' => 'pay_on_pickup',
            'items' => [['product_id' => Product::query()->where('sku', 'BRG-BEEF-CLASSIC')->value('id'), 'quantity' => 2]],
        ], $this->admin, false);

        return $confirm ? app(OrderService::class)->confirmOrder($order, $this->admin)->fresh() : $order->fresh();
    }

    private function customer(bool $credit, ?float $limit = null): Customer
    {
        return Customer::query()->create(['name' => 'عميل آجل '.uniqid(), 'phone' => '059'.random_int(1000000, 9999999),
            'is_active' => true, 'allow_credit' => $credit, 'credit_limit' => $limit]);
    }

    private function update(Order $order, ?Customer $customer, array $extra = [], ?User $user = null): Order
    {
        return app(OrderService::class)->updateOrder($order->fresh(), $extra + [
            'customer_id' => $customer?->id, 'payment_arrangement' => 'on_account', 'notes' => null,
        ], $user ?? $this->admin);
    }

    private function assertRefused(Order $order, ?Customer $customer, string $field, array $extra = []): void
    {
        $state = fn () => [$order->fresh()->getRawOriginal(), $order->fresh()->invoice?->getRawOriginal(),
            DB::table('accounting_journals')->count(), DB::table('stock_movements')->count()];
        $before = $state();
        try {
            $this->update($order, $customer, $extra);
            $this->fail('Credit was opened by editing the order.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
        $this->assertEquals($before, $state());
    }

    public function test_a_confirmed_order_cannot_be_moved_to_credit_past_the_customer_rules(): void
    {
        $order = $this->order();
        $total = (float) $order->total_amount;

        $this->assertRefused($order, null, 'customer_id');
        $this->assertRefused($order, $this->customer(false), 'payment_arrangement');
        $this->assertRefused($order, $this->customer(true, $total - 0.01), 'payment_arrangement');

        // The order counts once against the limit, not twice.
        $exact = $this->customer(true, $total);
        $this->assertSame($exact->id, (int) $this->update($order, $exact)->customer_id);
        $this->assertEquals($total, $exact->accountBalance());

        // Handing the debt to another customer is checked too.
        $line = $order->items()->sole();
        $this->assertRefused($order, $this->customer(false), 'payment_arrangement');

        // Notes and corrections remain possible after the limit was lowered.
        $exact->update(['credit_limit' => 1]);
        $this->assertSame('ملاحظة', $this->update($order, $exact, ['notes' => 'ملاحظة'])->notes);
        $this->assertEquals(2, $line->fresh()->quantity);
    }

    public function test_a_fully_paid_order_adds_no_debt(): void
    {
        $order = $this->order();
        $order->invoice->update(['paid_amount' => $order->total_amount, 'remaining_amount' => 0]);
        $this->assertSame('on_account',
            $this->update($order, $this->customer(true, 1))->getRawOriginal('payment_arrangement'));
    }

    public function test_a_draft_raise_on_credit_respects_the_limit(): void
    {
        $order = $this->order(false);
        $total = (float) $order->total_amount;
        $customer = $this->customer(true, $total);
        $this->update($order, $customer);

        $line = $order->items()->sole();
        $this->assertRefused($order, $customer, 'payment_arrangement', ['items' => [['id' => $line->id, 'quantity' => 3]]]);
        $lower = $this->update($order, $customer, ['items' => [['id' => $line->id, 'quantity' => 1]]]);
        $this->assertEquals($total / 2, (float) $lower->total_amount);
    }

    public function test_a_cashier_without_the_credit_permission_cannot_open_credit_by_editing(): void
    {
        $order = $this->order();
        $cashier = User::query()->where('username', 'cashier_b01')->firstOrFail();
        $cashier->syncRoles([]);
        $cashier->syncPermissions(['restaurant_pos.use', 'orders.view', 'orders.update']);

        try {
            $this->update($order, $this->customer(true), [], $cashier->fresh());
            $this->fail('Credit was opened without permission.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('pay_on_pickup', $order->fresh()->getRawOriginal('payment_arrangement'));
    }
}
