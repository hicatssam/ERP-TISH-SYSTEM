<?php

namespace Tests\Feature\CustomerOrdering;

use App\Contracts\WalletGateway;
use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialPeriod;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\LocationPaymentMethod;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\SalesChannel;
use App\Models\User;
use App\Models\WalletPayment;
use App\Services\Orders\OrderService;
use App\Services\Payments\Wallet\DemoWalletGateway;
use App\Services\Payments\Wallet\WalletPay;
use App\Services\Payments\Wallet\WalletResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class CustomerWalletPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private Product $product;
    private PaymentMethod $wallet;
    private PaymentMethod $cash;
    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Location::create(['name' => 'Branch', 'code' => 'WP-1', 'type' => 'branch', 'is_active' => true]);
        $category = Category::create(['name' => 'Meals', 'is_active' => true]);
        $this->product = Product::create(['category_id' => $category->id, 'name' => 'Burger', 'sku' => 'WP-B', 'barcode' => 'WP-B',
            'product_type' => 'standard', 'base_selling_price' => 25, 'is_active' => true]);
        LocationProduct::create(['location_id' => $this->branch->id, 'product_id' => $this->product->id, 'local_selling_price' => 25, 'is_available' => true]);
        RestaurantMenuItem::create(['location_id' => $this->branch->id, 'product_id' => $this->product->id, 'is_active' => true, 'show_in_qr' => true, 'show_in_delivery' => true]);
        $this->actor = User::factory()->create(['is_active' => true]);
        SalesChannel::create(['name' => 'Website', 'slug' => 'website', 'type' => 'website', 'is_active' => true]);
        Inventory::create(['location_id' => $this->branch->id, 'product_id' => $this->product->id, 'quantity' => 20, 'unit_cost' => 3]);
        Currency::query()->firstOrCreate(['code' => 'ILS'], ['name' => 'Shekel', 'is_base' => true, 'is_active' => true]);
        FinancialPeriod::query()->firstOrCreate(['year' => (int) now()->year, 'month' => (int) now()->month], [
            'name' => 'QA', 'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString(),
            'status' => 'open', 'opened_by' => $this->actor->id, 'opened_at' => now()]);
        $this->wallet = $this->method('wallet-x', 'electronic_wallet');
        $this->cash = $this->method('cash-x', 'cash');
        config(['services.wallet_pay' => ['driver' => 'demo', 'method_code' => 'wallet-x']]);
    }

    public function test_phone_then_code_then_the_order_is_paid_once(): void
    {
        $order = $this->order();
        $this->assertSame('payment_pending', $order->getRawOriginal('payment_status'));
        $this->assertSame(0, Payment::count());
        $this->get($this->url($order))->assertOk()->assertSee('data-step="phone"', false);

        $sent = $this->sendCode($order)->assertJsonPath('step', 'code')->assertJsonPath('phone_hint', '059•••••67')->json();
        $this->assertSame(0, Payment::count());
        $this->charge($order, $sent['attempt'], '123456')->assertJsonPath('step', 'paid')->assertJsonPath('amount', 25);
        // A second press, and an old page asking for another code, change nothing.
        $this->charge($order, $sent['attempt'], '123456')->assertJsonPath('step', 'paid');
        $this->sendCode($order)->assertJsonPath('step', 'paid');

        $payment = Payment::sole();
        $this->assertSame('confirmed', $payment->statusValue());
        $this->assertSame(25.0, (float) $payment->amount);
        $this->assertSame('paid', $order->refresh()->getRawOriginal('payment_status'));
        $this->assertSame('draft', $order->statusValue());
        $this->assertSame(1, DB::table('sales_ledger_entries')->where('reference_type', 'payments')->where('reference_id', $payment->id)->count());
    }

    public function test_the_code_and_the_full_phone_are_not_stored(): void
    {
        $order = $this->order();
        $this->charge($order, $this->sendCode($order)->json('attempt'), '123456');
        $row = json_encode(DB::table('wallet_payments')->first());
        $this->assertStringNotContainsString('0591234567', $row);
        $this->assertStringNotContainsString('123456"', $row);
        $this->assertNotSame('0591234567', Payment::sole()->sender_phone);
    }

    public function test_the_staff_cannot_accept_the_order_before_it_is_paid(): void
    {
        $order = $this->order();
        try {
            app(OrderService::class)->confirmOrder($order, $this->actor);
            $this->fail('An unpaid wallet order was accepted.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertSame(['لا يمكن اعتماد الطلب قبل اكتمال الدفع.'], $exception->errors()['order']);
        }
        $this->assertSame('draft', $order->refresh()->statusValue());
    }

    public function test_wrong_codes_are_limited_and_charge_nothing(): void
    {
        $order = $this->order();
        $attempt = $this->sendCode($order)->json('attempt');
        foreach (range(1, 4) as $_) {
            $this->charge($order, $attempt, '111111')->assertJsonPath('step', 'code')->assertJsonPath('refused', true);
        }
        $this->charge($order, $attempt, '111111')->assertJsonPath('step', 'phone');
        $this->charge($order, $attempt, '123456')->assertJsonPath('step', 'phone');
        $this->assertSame(0, Payment::count());
    }

    public function test_an_old_code_is_not_used(): void
    {
        $order = $this->order();
        $attempt = $this->sendCode($order)->json('attempt');
        $this->travel(6)->minutes();
        $this->charge($order, $attempt, '123456')->assertJsonPath('step', 'phone');
        $this->assertSame(0, Payment::count());
    }

    public function test_a_lost_answer_blocks_a_second_charge_until_it_is_known(): void
    {
        $order = $this->order();
        $this->charge($order, $this->sendCode($order)->json('attempt'), '999999')->assertJsonPath('step', 'checking');
        $this->travel(2)->minutes();
        config(['services.wallet_pay.driver' => null]);
        $this->artisan('wallet:recheck')->assertSuccessful();
        $this->assertSame('checking', WalletPayment::sole()->status);

        config(['services.wallet_pay.driver' => 'demo']);
        $this->sendCode($order)->assertJsonPath('refused', true);
        $this->assertSame(1, WalletPayment::count());
        $this->travel(1)->minutes();
        $this->artisan('wallet:recheck')->assertSuccessful();
        $this->artisan('wallet:recheck')->assertSuccessful();
        $this->assertSame(1, Payment::count());
        $this->assertSame('paid', $order->refresh()->getRawOriginal('payment_status'));
    }

    public function test_a_broken_connection_during_the_charge_is_not_taken_as_a_refusal(): void
    {
        $order = $this->order();
        $attempt = $this->sendCode($order)->json('attempt');
        $this->company(charge: fn () => throw new RuntimeException('timeout'));
        $this->charge($order, $attempt, '123456')->assertJsonPath('step', 'checking');
        $this->assertSame('checking', WalletPayment::sole()->status);
        $this->assertSame(0, Payment::count());
    }

    public function test_another_amount_from_the_company_does_not_pay_the_order(): void
    {
        $order = $this->order();
        $attempt = $this->sendCode($order)->json('attempt');
        $this->company(charge: fn (string $reference) => new WalletResult(WalletResult::PAID, $reference, amount: 1.0));
        $this->charge($order, $attempt, '123456');
        $this->assertSame(0, Payment::count());
        $this->assertSame('payment_pending', $order->refresh()->getRawOriginal('payment_status'));
    }

    public function test_a_changed_total_needs_a_new_code(): void
    {
        $order = $this->order();
        $attempt = $this->sendCode($order)->json('attempt');
        $order->forceFill(['total_amount' => 40])->save();
        $this->charge($order, $attempt, '123456')->assertJsonPath('step', 'phone')->assertJsonPath('amount', 40);
        $this->assertSame(0, Payment::count());
    }

    public function test_money_for_an_order_cancelled_meanwhile_is_still_recorded(): void
    {
        $order = $this->order();
        $this->charge($order, $this->sendCode($order)->json('attempt'), '999999')->assertJsonPath('step', 'checking');
        $order->forceFill(['status' => 'cancelled'])->save();
        $this->travel(1)->minutes();
        $this->artisan('wallet:recheck')->assertSuccessful();
        $this->assertSame(25.0, (float) Payment::sole()->amount);
        $this->assertSame('cancelled', $order->refresh()->statusValue());
    }

    public function test_the_attempt_of_one_order_does_not_work_on_another(): void
    {
        $first = $this->order();
        $second = $this->order();
        $attempt = $this->sendCode($first)->json('attempt');
        $this->charge($second, $attempt, '123456')->assertJsonPath('step', 'phone');
        $this->assertSame(0, Payment::count());
    }

    public function test_the_customer_can_pay_on_pickup_instead(): void
    {
        $order = $this->order();
        $this->postJson($this->url($order).'/on-pickup')->assertOk()->assertJsonPath('changed', true);
        $this->assertSame('pay_on_pickup', $order->refresh()->getRawOriginal('payment_arrangement'));
        $this->sendCode($order)->assertJsonPath('refused', true);
        $this->assertSame(0, WalletPayment::count());
    }

    public function test_wrong_phone_and_no_balance_are_told_to_the_customer(): void
    {
        $order = $this->order();
        $this->sendCode($order, '022951234')->assertJsonPath('refused', true)->assertJsonPath('step', 'phone');
        $this->sendCode($order, '0590000000')->assertJsonPath('step', 'phone')
            ->assertJsonPath('message', 'هذا الرقم ليس له محفظة. تأكد من الرقم وجرّب مرة ثانية.');
        $attempt = $this->sendCode($order, '+970 59-123-4567')->assertJsonPath('step', 'code')->json('attempt');
        $this->charge($order, $attempt, '000000')->assertJsonPath('step', 'phone')->assertJsonPath('message', 'الرصيد لا يكفي. لم نخصم شيئًا.');
    }

    public function test_without_the_companys_keys_nothing_changes_for_the_customer(): void
    {
        config(['services.wallet_pay.driver' => null]);
        $this->assertFalse(WalletPay::isOn());
        $response = $this->postJson(route('customer-menu.orders.store', $this->branch->code), $this->payload());
        $this->assertSame(0, Order::query()->where('payment_arrangement', 'pay_now')->count());
        $response->assertJsonMissing(['step' => 'phone']);

        $order = $this->order($this->cash);
        $this->get($this->url($order))->assertRedirect(route('customer-menu.track', $order->public_token));
        $this->sendCode($order)->assertNotFound();
    }

    public function test_the_demo_company_never_works_on_the_site(): void
    {
        $this->app['env'] = 'production';
        $this->assertFalse(WalletPay::isOn());
        $this->app['env'] = 'testing';
        $this->assertTrue(WalletPay::isOn());
    }

    private function company(\Closure $charge): void
    {
        $this->app->instance(DemoWalletGateway::class, new class($charge) implements WalletGateway
        {
            public function __construct(private \Closure $answer)
            {
            }

            public function requestCode(string $phone, float $amount, string $ourReference): WalletResult
            {
                return new WalletResult(WalletResult::CODE_SENT, $ourReference);
            }

            public function charge(string $providerReference, string $code): WalletResult
            {
                return ($this->answer)($providerReference);
            }

            public function status(string $providerReference): WalletResult
            {
                return new WalletResult(WalletResult::UNKNOWN, $providerReference);
            }
        });
    }

    private function method(string $code, string $type): PaymentMethod
    {
        $method = PaymentMethod::create(['name' => $code, 'name_ar' => $code, 'code' => $code, 'type' => $type, 'is_active' => true]);
        LocationPaymentMethod::create(['location_id' => $this->branch->id, 'payment_method_id' => $method->id, 'is_active' => true]);

        return $method;
    }

    private function payload(?PaymentMethod $method = null): array
    {
        return ['request_token' => (string) Str::uuid(), 'name' => 'Customer', 'phone' => '0591234567', 'service_type' => 'takeaway',
            'payment_method_id' => ($method ?? $this->wallet)->id, 'items' => [['product_id' => $this->product->id, 'quantity' => 1]]];
    }

    private function order(?PaymentMethod $method = null): Order
    {
        $token = $this->postJson(route('customer-menu.orders.store', $this->branch->code), $this->payload($method))->assertCreated()->json('public_token');

        return Order::query()->where('public_token', $token)->sole();
    }

    private function url(Order $order): string
    {
        return route('customer-menu.wallet-pay', $order->public_token);
    }

    private function sendCode(Order $order, string $phone = '0591234567')
    {
        return $this->postJson($this->url($order).'/code', ['phone' => $phone]);
    }

    private function charge(Order $order, string $attempt, string $code)
    {
        return $this->postJson($this->url($order).'/charge', ['attempt' => $attempt, 'code' => $code]);
    }
}
