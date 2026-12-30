<?php

namespace Tests\Feature\Restaurant;

use App\Models\AccountingAccount;
use App\Models\AccountingVoucher;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Services\Finance\AccountingBookService;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** A partner brings the order and delivers it, the restaurant collects, and owes the partner 7% of it. */
class SalesChannelAccountTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    private SalesChannel $partner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        \App\Models\Module::query()->updateOrCreate(['code' => 'sales_channels'], ['name' => 'sales_channels', 'type' => 'core', 'is_active' => true]);
        app(\App\Services\ModuleService::class)->invalidate();
        $this->partner = SalesChannel::query()->create(['name' => 'سنبل', 'slug' => 'sunbul', 'type' => 'delivery_app', 'is_active' => true,
            'commission_type' => 'percentage', 'commission_value' => 7, 'commission_base' => 'net_sales']);
        foreach (['sales_channels.view', 'accounting.vouchers.create', 'accounting.vouchers.post', 'accounting.books.view', 'financial.global.view'] as $name) {
            $this->admin->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    #[Test]
    public function an_order_through_the_partner_adds_its_commission_to_what_is_owed(): void
    {
        $order = $this->partnerSale('SN-1');

        $this->assertSame($this->partner->id, (int) $order->sales_channel_id);
        $this->assertSame('SN-1', $order->sales_channel_reference);
        $this->assertSame(35.0, (float) $order->total_amount);
        $this->assertSame(-2.45, $this->book('2450'));
        $this->assertSame(2.45, $this->book('6450'));
        $this->assertSame(35.0, $this->book('1000'), 'the restaurant collected the whole price');
        $this->assertSame(-35.0, $this->book('4000'));
    }

    #[Test]
    public function a_sale_of_the_branch_itself_owes_nothing_and_keeps_no_partner_number(): void
    {
        $order = $this->sale(['sales_channel_reference' => 'SN-9']);

        $this->assertSame('direct', $order->salesChannel->type->value);
        $this->assertNull($order->sales_channel_reference);
        $this->assertDatabaseCount('sales_channel_commissions', 0);
    }

    #[Test]
    public function the_same_partner_number_is_not_entered_twice_but_a_retry_is_not_refused(): void
    {
        $data = $this->order(['sales_channel_id' => $this->partner->id, 'sales_channel_reference' => 'SN-1']);
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), $data)->assertSuccessful();
        $this->postJson(route('restaurant.pos.orders.store'), $data)->assertSuccessful();
        $this->assertSame(1, Order::query()->count());

        $this->postJson(route('restaurant.pos.orders.store'), ['pos_request_token' => (string) Str::uuid()] + $data)
            ->assertUnprocessable()->assertJsonValidationErrors('sales_channel_reference');
        $this->assertSame(-2.45, $this->book('2450'));
    }

    #[Test]
    public function a_partner_stopped_meanwhile_refuses_the_sale_instead_of_selling_without_commission(): void
    {
        $this->partner->update(['is_active' => false]);

        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'),
            $this->order(['sales_channel_id' => $this->partner->id]))->assertUnprocessable()->assertJsonValidationErrors('sales_channel_id');
    }

    #[Test]
    public function cancelling_the_order_takes_its_commission_back(): void
    {
        $order = $this->partnerSale('SN-1', ['pos_action' => 'kot_print']);
        $this->assertSame(-2.45, $this->book('2450'));

        app(OrderService::class)->cancelOrder($order->fresh(), 'ألغاه الزبون', $this->admin->fresh());

        $this->assertSame(0.0, $this->book('2450'));
        $this->assertSame(0.0, $this->book('6450'));
        $this->partnerSale('SN-1');
    }

    #[Test]
    public function correcting_the_paid_invoice_moves_the_commission_with_it(): void
    {
        $order = $this->partnerSale('SN-1');
        $order->items()->first()->update(['quantity' => 1, 'line_total' => 10]);
        DB::transaction(function () use ($order): void {
            app(OrderService::class)->repricePosOrder($order->fresh(), 'none', 0);
            $order->invoice->update(['total_amount' => 25]);
            app(\App\Services\Finance\FinancialPostingService::class)->saleAdjustment($order->invoice->fresh(), 35, $this->admin);
        });

        $this->assertSame(-1.75, $this->book('2450'));
        $this->assertSame(1.75, (float) $order->fresh()->channel_commission_amount);
    }

    #[Test]
    public function paying_the_partner_leaves_the_cash_box_and_closes_the_debt_once(): void
    {
        $this->partnerSale('SN-1');
        $this->partnerSale('SN-2');
        $pay = $this->payment(['amount' => 3]);
        $this->actingAs($this->admin->fresh())->post(route('settings.sales-channels.pay', $this->partner), $pay)->assertSessionHasNoErrors()->assertRedirect();
        $this->post(route('settings.sales-channels.pay', $this->partner), $pay)->assertSessionHasNoErrors();

        $this->assertSame(1, AccountingVoucher::query()->count());
        $this->assertSame(-1.9, $this->book('2450'));
        $this->assertSame(67.0, $this->book('1000'));
        $this->get(route('settings.sales-channels.show', $this->partner))->assertOk()
            ->assertSeeInOrder(['إجمالي العمولات', '₪4.9', 'المدفوع للقناة', '₪3<', 'الباقي عليك للقناة', '₪1.9'], false)->assertSee('SN-2');

        $this->post(route('settings.sales-channels.pay', $this->partner), $this->payment(['amount' => 1.91]))->assertSessionHasErrors('amount');

        app(AccountingBookService::class)->reverseVoucher(AccountingVoucher::query()->first(), 'سُجّل بالخطأ', $this->admin->fresh());
        $this->get(route('settings.sales-channels.show', $this->partner))->assertOk()->assertSeeInOrder(['الباقي عليك للقناة', '₪4.9']);
    }

    #[Test]
    public function the_cashier_cannot_pay_the_partner(): void
    {
        $this->partnerSale('SN-1');

        $this->actingAs($this->cashier->fresh())->post(route('settings.sales-channels.pay', $this->partner), $this->payment(['amount' => 1]))->assertForbidden();
    }

    #[Test]
    public function the_cashier_screen_offers_the_partner_after_the_branch_itself(): void
    {
        $this->actingAs($this->cashier->fresh())->get(route('restaurant.pos.index', ['location_id' => $this->branch->id]))->assertOk()
            ->assertSee('id="tishSalesChannel"', false)->assertSeeInOrder(['Counter</option>', 'سنبل</option>'], false);
        $this->partner->update(['is_active' => false]);
        $this->get(route('restaurant.pos.index', ['location_id' => $this->branch->id]))->assertOk()->assertDontSee('id="tishSalesChannel"', false);
    }

    #[Test]
    public function the_partner_form_shows_whole_numbers_and_a_switched_off_discount_is_not_kept(): void
    {
        foreach (['sales_channels.create', 'sales_channels.update'] as $name) {
            $this->admin->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->actingAs($this->admin->fresh())->get(route('settings.sales-channels.edit', $this->partner))->assertOk()
            ->assertSee('name="commission_value" class="form-input" min="0" step="any" value="7"', false)->assertDontSee('7.000');

        $form = ['name' => 'توصيل', 'type' => 'delivery_app', 'is_active' => 1, 'commission_type' => 'percentage', 'commission_value' => '7.5',
            'commission_base' => 'net_sales', 'settlement_cycle' => 'weekly', 'settlement_days' => 0, 'delivery_fee_recipient' => 'channel',
            'has_discount' => 0, 'discount_type' => 'percentage', 'discount_value' => 10, 'discount_funded_by_channel' => 50, 'sort_order' => 0];
        $this->post(route('settings.sales-channels.store'), $form)->assertSessionHasNoErrors();
        $made = SalesChannel::query()->where('name', 'توصيل')->firstOrFail();
        $this->assertSame([7.5, 0.0, 0.0], [(float) $made->commission_value, (float) $made->discount_value, (float) $made->discount_funded_by_channel]);

        $this->put(route('settings.sales-channels.update', $made), ['has_discount' => 1] + $form)->assertSessionHasNoErrors();
        $this->assertSame(10.0, (float) $made->fresh()->discount_value);
        $this->get(route('settings.sales-channels.show', $made))->assertOk()->assertSee('7.5%');
    }

    private function partnerSale(string $reference, array $with = []): Order
    {
        return $this->sale($with + ['sales_channel_id' => $this->partner->id, 'sales_channel_reference' => $reference]);
    }

    private function payment(array $with): array
    {
        return $with + ['request_key' => (string) Str::uuid(), 'location_id' => $this->branch->id, 'payment_method_id' => $this->cash->id];
    }

    /** Debit less credit of an account. */
    private function book(string $code): float
    {
        $account = AccountingAccount::query()->where('code', $code)->firstOrFail();

        return round((float) DB::table('accounting_journal_lines')->where('accounting_account_id', $account->id)->selectRaw('SUM(debit - credit) as total')->value('total'), 2);
    }
}
