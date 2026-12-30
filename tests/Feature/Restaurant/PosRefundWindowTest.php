<?php

namespace Tests\Feature\Restaurant;

use App\Models\CashSession;
use App\Models\DailyCashReconciliation;
use App\Models\Location;
use App\Models\LocationPaymentAccount;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\User;
use App\Services\Finance\CashSessionService;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** «استرداد مبلغ» in the cashier's orders drawer: what its window reads, sends and checks. */
final class PosRefundWindowTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->supervisor = $this->supervisor('مشرف الوردية', ['payments.refund']);
    }

    #[Test]
    public function a_cash_payment_is_refunded_once_from_the_window_and_leaves_the_drawer(): void
    {
        $order = $this->sale();
        $payment = $order->payments()->sole();
        $shift = CashSession::query()->create(['location_id' => $this->branch->id, 'employee_id' => $this->supervisor->employee_id,
            'opened_at' => now()->subHour(), 'opening_balance' => 100, 'status' => 'open']);

        $this->actingAs($this->supervisor);
        $button = $this->button($payment);
        $form = $this->form($button, $payment);
        $this->assertSame('35.00', $form['max']);
        $this->assertSame((string) $this->cash->id, $form['method']);
        $this->assertSame('0', $form['banking']);

        $sent = ['amount' => 5, 'payment_method_id' => $form['method'], 'request_token' => $form['token'], 'reason' => 'رجّع الزبون صنفًا'];
        $this->post($form['action'], $sent)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($form['action'], $sent)->assertRedirect()->assertSessionHasNoErrors();

        $refund = Refund::query()->sole();
        $this->assertEquals(5, $refund->amount);
        $this->assertNull($refund->source_payment_account_id);
        $this->assertEquals(30, $order->fresh()->invoice->paid_amount);
        $this->getJson($button->getAttribute('data-tir-status').'?'.http_build_query(
            ['request_token' => $form['token'], 'location_id' => $this->branch->id]))
            ->assertOk()->assertJson(['found' => true, 'refund_id' => $refund->id]);

        // The next opening offers what is left, under a new token, and no more than it.
        $next = $this->form($this->button($payment), $payment);
        $this->assertSame('30.00', $next['max']);
        $this->assertNotSame($form['token'], $next['token']);
        $this->postJson($next['action'], ['amount' => 30.01, 'request_token' => $next['token']] + $sent)
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertDatabaseCount('refunds', 1);

        app(CashSessionService::class)->close($this->supervisor, $shift, ['actual_cash' => 95, 'acknowledge_pending_orders' => true]);
        $this->assertEquals(5, $shift->fresh()->cash_refunds);
    }

    #[Test]
    public function a_card_payment_gets_a_form_and_neither_kind_is_listed_as_a_bank_transfer(): void
    {
        $card = PaymentMethod::query()->create(['name' => 'Card', 'name_ar' => 'بطاقة', 'code' => 'CARDPOS',
            'type' => 'card_pos', 'is_active' => true, 'requires_verification' => false]);
        $order = $this->sale();
        $payment = $order->payments()->sole();

        foreach ([$this->cash, $card] as $method) {
            $payment->update(['payment_method_id' => $method->id]);
            $this->actingAs($this->supervisor);
            $form = $this->form($this->button($payment), $payment);
            $this->assertSame((string) $method->id, $form['method']);
            $this->assertSame('0', $form['banking']);
            $this->get(route('orders.show', $order))->assertOk()
                ->assertDontSee('orderRefund'.$payment->id, false)
                ->assertSee('لا توجد حوالات مسجلة على هذا الطلب حتى الآن.');
        }

        $this->post($form['action'], ['amount' => 35, 'payment_method_id' => $form['method'],
            'request_token' => $form['token'], 'reason' => 'إلغاء من الزبون'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('refunded', $payment->fresh()->statusValue());
        $this->get(route('orders.show', ['order' => $order, 'pos_refund' => $payment->id]))->assertForbidden();
    }

    #[Test]
    public function a_bank_payment_is_still_refunded_from_an_account_that_may_pay_out(): void
    {
        $account = LocationPaymentAccount::query()->create(['location_id' => $this->branch->id, 'payment_method_id' => $this->bank->id,
            'name' => 'حساب الفرع', 'account_holder_name' => 'المطعم', 'account_number' => 'TEST-1',
            'is_active' => true, 'can_disburse' => true, 'is_customer_visible' => false]);
        $order = $this->sale();
        $payment = $order->payments()->sole();
        $payment->update(['payment_method_id' => $this->bank->id, 'location_payment_account_id' => $account->id]);

        $this->actingAs($this->supervisor);
        $form = $this->form($this->button($payment), $payment);
        $this->assertSame('1', $form['banking']);
        $this->assertSame((string) $account->id, $form['original_account']);
        // The order page keeps the same form for transfers.
        $this->get(route('orders.show', $order))->assertOk()->assertSee('id="orderRefund'.$payment->id.'"', false);

        $sent = ['amount' => 10, 'payment_method_id' => $form['method'], 'request_token' => $form['token'], 'reason' => 'فرق حساب'];
        $this->postJson($form['action'], $sent)->assertUnprocessable()->assertJsonValidationErrors('source_payment_account_id');
        $sent['source_payment_account_id'] = $account->id;
        $this->post($form['action'], $sent)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($form['action'], $sent)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($account->id, (int) Refund::query()->sole()->source_payment_account_id);
    }

    #[Test]
    public function a_closed_cash_day_still_stops_a_cash_refund(): void
    {
        $payment = $this->sale()->payments()->sole();
        $this->actingAs($this->supervisor);
        $form = $this->form($this->button($payment), $payment);
        DailyCashReconciliation::query()->forceCreate(['location_id' => $this->branch->id, 'business_date' => '2026-12-24',
            'closed_by' => $this->admin->id, 'closed_at' => now()]
            + array_fill_keys(['opening_balance', 'expected_closing', 'actual_closing', 'variance'], 0));

        $this->postJson($form['action'], ['amount' => 5, 'payment_method_id' => $form['method'],
            'request_token' => $form['token'], 'reason' => 'رجّع الزبون صنفًا'])
            ->assertUnprocessable()->assertJsonValidationErrors('cash');
        $this->assertDatabaseCount('refunds', 0);
    }

    #[Test]
    public function the_form_is_closed_to_whoever_may_not_refund_this_payment(): void
    {
        $order = $this->sale();
        $payment = $order->payments()->sole();
        $source = route('orders.show', ['order' => $order, 'pos_refund' => $payment->id]);

        // Sees the order and its payment, but may not refund.
        $viewer = $this->supervisor('مشرف بلا استرداد', []);
        $this->actingAs($viewer);
        $this->get($this->drawer())->assertOk()->assertSee($order->order_number)->assertDontSee('data-tir-payment', false);
        $this->get(route('orders.show', $order))->assertOk();
        $this->get($source)->assertForbidden();
        $this->postJson(route('payments.refund', $payment), ['amount' => 5, 'payment_method_id' => $this->cash->id,
            'reason' => 'بدون صلاحية'])->assertForbidden();

        // May refund, in another branch.
        $away = Location::query()->create(['name' => 'Away', 'code' => 'AW', 'type' => 'branch', 'is_active' => true]);
        $this->actingAs($this->supervisor('مشرف فرع آخر', ['payments.refund'], $away))->get($source)->assertForbidden();

        // A payment of another order is not served through this one.
        $other = $this->sale()->payments()->sole();
        $this->actingAs($this->supervisor)
            ->get(route('orders.show', ['order' => $order, 'pos_refund' => $other->id]))->assertNotFound();
        $this->assertDatabaseCount('refunds', 0);
    }

    private function supervisor(string $name, array $extra, ?Location $branch = null): User
    {
        $role = Role::findOrCreate('Supervisor '.Str::random(5), 'web');
        foreach (['restaurant.view', 'restaurant_pos.use', 'orders.view', 'payments.record', 'cash_sessions.manage',
            'restaurant_pos.orders.recent', 'restaurant_pos.orders.details', ...$extra] as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user = $this->person($name, $branch);
        $user->assignRole($role);

        return $user->fresh();
    }

    private function drawer(): string
    {
        return route('restaurant.pos.index', ['location_id' => $this->branch->id, 'recent_orders_only' => 1]);
    }

    private function button(Payment $payment): DOMElement
    {
        $button = $this->page($this->drawer())->query('//button[@data-tir-payment="'.$payment->id.'"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $button, 'The drawer offers no refund for this payment.');

        return $button;
    }

    /** Reads the form as loadForm() does. */
    private function form(DOMElement $button, Payment $payment): array
    {
        $page = $this->page($button->getAttribute('data-tir-source'));
        $form = $page->query('//*[@id="orderRefund'.$payment->id.'"]//form')->item(0);
        $this->assertInstanceOf(DOMElement::class, $form, 'The window finds no refund form.');
        $this->assertSame($button->getAttribute('data-tir-action'), $form->getAttribute('action'));
        $value = fn (string $path): string => (string) $page->evaluate('string('.$path.')', $form);
        $this->assertNotSame('', $value('.//input[@name="request_token"]/@value'));
        $this->assertSame(1, $page->query('.//input[@name="_token"]', $form)->length);

        return [
            'action' => $form->getAttribute('action'),
            'token' => $value('.//input[@name="request_token"]/@value'),
            'max' => $value('.//input[@name="amount"]/@max'),
            'method' => $value('.//select[@name="payment_method_id"]/option[@selected]/@value'),
            'banking' => $value('.//select[@name="payment_method_id"]/option[@selected]/@data-banking'),
            'original_account' => $value('.//select[@name="source_payment_account_id"]/@data-original'),
        ];
    }

    private function page(string $url): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$this->get($url)->assertOk()->getContent());

        return new DOMXPath($document);
    }
}
