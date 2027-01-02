<?php

namespace Tests\Feature\Restaurant;

use App\Models\AccountingAccount;
use App\Models\AccountingVoucher;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\SalesChannel;
use App\Services\SalesChannels\SalesChannelAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** An app takes the customer's money, keeps its 10% and hands the rest over on the agreed day. */
class SalesChannelCollectsTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    private SalesChannel $courier;
    private SalesChannel $partner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        \App\Models\Module::query()->updateOrCreate(['code' => 'sales_channels'], ['name' => 'sales_channels', 'type' => 'core', 'is_active' => true]);
        app(\App\Services\ModuleService::class)->invalidate();
        $this->courier = $this->channel('تطبيق', 10, 'channel');
        $this->partner = $this->channel('سنبل', 7, 'restaurant');
        foreach (['sales_channels.view', 'accounting.vouchers.create', 'accounting.vouchers.post', 'accounting.books.view',
            'financial.global.view', 'orders.view', 'orders.cancel'] as $name) {
            $this->admin->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->courier->refresh();
    }

    #[Test]
    public function what_the_app_collected_is_owed_to_us_and_never_enters_the_cash_box(): void
    {
        $order = $this->sold($this->courier);

        $this->assertTrue((bool) $order->collected_by_channel);
        $this->assertSame('paid', $order->getRawOriginal('payment_status'));
        $this->assertSame(35.0, (float) $order->invoice->paid_amount);
        $this->assertSame([0.0, 0.0, 0.0, -35.0, 3.5], [$this->book('1000'), $this->book('1010'), $this->book('1100'), $this->book('4000'), $this->book('6450')]);
        $this->assertSame(31.5, $this->book('2450'));
        $this->assertSame(-31.5, $this->balance($this->courier));
    }

    #[Test]
    public function a_cashier_discount_and_a_shared_channel_discount_preserve_the_channel_balance(): void
    {
        $this->courier->update([
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'discount_funded_by_channel' => 50,
        ]);

        $order = $this->sold($this->courier, [
            'discount_type' => 'fixed',
            'discount_value' => 5,
            'discount_reason' => 'خصم معتمد من الكاشير',
        ]);

        $this->assertSame([35.0, 5.0, 6.0, 3.0, 3.0, 24.0, 2.4, 24.6], [
            (float) $order->subtotal,
            (float) $order->discount_amount,
            (float) $order->channel_discount_amount,
            (float) $order->channel_discount_funded_by_channel,
            (float) $order->channel_discount_funded_by_restaurant,
            (float) $order->total_amount,
            (float) $order->channel_commission_amount,
            (float) $order->channel_net_revenue,
        ]);
        $this->assertTrue((bool) $order->collected_by_channel);
        $this->assertSame(24.0, (float) $order->invoice->paid_amount);
        $this->assertSame(0.0, $this->book('1000'));
        $this->assertSame(-24.6, $this->balance($this->courier));
        $this->assertSame(24.6, $this->book('2450'));
    }

    #[Test]
    public function the_channel_setting_decides_whatever_the_screen_sends(): void
    {
        $order = $this->sale(['sales_channel_id' => $this->partner->id, 'collected_by_channel' => 1]);
        $this->assertFalse((bool) $order->collected_by_channel);
        $this->assertSame(35.0, $this->book('1000'));

        $this->partner->update(['collected_by' => 'either']);
        $this->assertTrue((bool) $this->sale(['sales_channel_id' => $this->partner->id, 'collected_by_channel' => 1])->collected_by_channel);
        $this->assertFalse((bool) $this->sale(['sales_channel_id' => $this->partner->id])->collected_by_channel);
        $this->assertSame(70.0, $this->book('1000'));

        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), $this->order(['payment_method_id' => PaymentMethod::salesChannel()->id]))
            ->assertUnprocessable();
    }

    #[Test]
    public function an_order_sent_to_the_kitchen_is_already_paid_when_the_app_collects(): void
    {
        $order = $this->sold($this->courier, ['pos_action' => 'kot_print']);

        $this->assertSame('paid', $order->getRawOriginal('payment_status'));
        $this->assertSame(-31.5, $this->balance($this->courier));
    }

    #[Test]
    public function receiving_the_money_from_the_app_closes_the_account_and_no_more_than_that(): void
    {
        $this->sold($this->courier);
        $url = route('settings.sales-channels.pay', $this->courier);
        $this->actingAs($this->admin->fresh())->post($url, $this->money(['amount' => 1, 'direction' => 'pay']))->assertSessionHasErrors('amount');
        $this->post($url, $this->money(['amount' => 31.51, 'direction' => 'receive']))->assertSessionHasErrors('amount');
        $this->post($url, $this->money(['amount' => 31.5, 'direction' => 'receive']))->assertSessionHasNoErrors();

        $this->assertSame('receipt', AccountingVoucher::query()->sole()->type);
        $this->assertSame([31.5, 0.0], [$this->book('1000'), $this->book('2450')]);
        $this->assertSame(0.0, $this->balance($this->courier));
    }

    #[Test]
    public function settlement_retry_requires_the_same_financial_payload_even_after_the_balance_is_closed(): void
    {
        $this->sold($this->courier);
        $url = route('settings.sales-channels.pay', $this->courier);
        $data = $this->money(['amount' => 31.5, 'direction' => 'receive', 'external_reference' => 'RECEIPT-123']);
        $this->actingAs($this->admin->fresh())->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasNoErrors();

        $this->post($url, ['amount' => 30] + $data)->assertConflict();
        $this->post($url, ['direction' => 'pay'] + $data)->assertConflict();
        $this->post($url, ['external_reference' => 'RECEIPT-456'] + $data)->assertConflict();
        $this->post(route('settings.sales-channels.pay', $this->partner), $data)->assertConflict();

        $voucher = AccountingVoucher::query()->sole();
        $this->assertSame((int) $this->courier->id, (int) $voucher->sales_channel_id);
        $this->assertSame('posted', $voucher->status);
        $this->assertSame([31.5, 0.0, 0.0], [$this->book('1000'), $this->book('2450'), $this->balance($this->courier)]);
    }

    #[Test]
    public function a_channel_voucher_cannot_be_reclaimed_by_a_generic_voucher_request(): void
    {
        $this->sold($this->courier);
        $data = $this->money(['direction' => 'receive', 'amount' => 31.5]);
        $this->actingAs($this->admin->fresh())->post(route('settings.sales-channels.pay', $this->courier), $data)->assertSessionHasNoErrors();

        try {
            app(\App\Services\Finance\AccountingBookService::class)->createVoucher($data, null, $this->admin);
            $this->fail('A generic accounting request reclaimed the channel voucher.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        $this->assertSame((int) $this->courier->id, (int) AccountingVoucher::query()->sole()->sales_channel_id);
        $this->assertSame(31.5, $this->book('1000'));
    }

    #[Test]
    public function adjustment_retries_reject_a_changed_amount_side_or_reason(): void
    {
        $data = ['request_key' => (string) Str::uuid(), 'location_id' => $this->branch->id,
            'side' => 'us', 'amount' => 5, 'note' => 'تعويض عن طلب تالف'];
        $url = route('settings.sales-channels.adjust', $this->partner);
        $this->actingAs($this->admin->fresh())->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, ['amount' => 6] + $data)->assertConflict();
        $this->post($url, ['side' => 'channel'] + $data)->assertConflict();
        $this->post($url, ['note' => 'سبب مختلف للتسوية'] + $data)->assertConflict();
        $this->assertSame(1, \App\Models\SalesChannelCommission::query()->where('request_key', $data['request_key'])->count());
        $this->assertSame([-5.0, 5.0], [$this->balance($this->partner), $this->book('2450')]);
    }

    #[Test]
    public function cancelling_gives_the_money_back_through_the_app_and_leaves_nothing_owed(): void
    {
        $order = $this->sold($this->courier);
        $payment = Payment::query()->sole();
        $options = app(\App\Services\Orders\PaidOrderCancellationService::class)->options($order, $this->admin->fresh());
        $through = $payment->payment_method_id.':0';
        $this->assertSame($through, (string) array_key_first($options['payments'][0]['choices']));

        $this->actingAs($this->admin->fresh())->post(route('orders.cancel', $order), ['cancellation_reason' => 'ألغاه الزبون من التطبيق',
            'expected_refund' => 35, 'refund_via' => [$payment->id => $through], 'refund_confirmed' => 1, 'stock_disposition' => 'restore'])->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $order->fresh()->statusValue());
        $this->assertSame([0.0, 0.0, 0.0], [$this->book('1000'), $this->book('2450'), $this->book('6450')]);
        $this->assertSame(0.0, $this->balance($this->courier));
    }

    #[Test]
    public function part_of_the_money_goes_back_through_the_app_from_the_payments_page(): void
    {
        $this->sold($this->courier);
        $payment = Payment::query()->sole();
        $this->admin->givePermissionTo(Permission::findOrCreate('payments.refund', 'web'), Permission::findOrCreate('payments.view', 'web'));
        $this->actingAs($this->admin->fresh())->get(route('payments.index'))->assertOk()->assertSee('financeRefundChannel');
        $this->post(route('payments.refund', $payment), ['request_token' => (string) Str::uuid(), 'amount' => 10,
            'payment_method_id' => $payment->payment_method_id, 'reason' => 'صنف ناقص من الطلب'])->assertSessionHasNoErrors();

        $this->assertSame(0.0, $this->book('1000'));
        $this->assertSame($this->book('2450'), -$this->balance($this->courier));
        $this->assertSame(25.0, (float) app(\App\Services\SalesChannels\SalesChannelAccountService::class)->balances($this->courier, [$this->branch->id])->first()['collected']);
    }

    #[Test]
    public function an_adjustment_moves_the_balance_and_a_repeat_does_not(): void
    {
        $data = ['request_key' => (string) Str::uuid(), 'location_id' => $this->branch->id, 'side' => 'us', 'amount' => 5, 'note' => 'تعويض عن طلب تالف'];
        $url = route('settings.sales-channels.adjust', $this->partner);
        $this->actingAs($this->admin->fresh())->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->assertSame([-5.0, 5.0], [$this->balance($this->partner), $this->book('2450')]);
        $this->post($url, ['request_key' => (string) Str::uuid(), 'side' => 'channel', 'amount' => 8] + $data);
        $this->assertSame([3.0, -3.0], [$this->balance($this->partner), $this->book('2450')]);
        $this->actingAs($this->cashier->fresh())->post($url, ['request_key' => (string) Str::uuid()] + $data)->assertForbidden();
    }

    #[Test]
    public function an_order_put_on_the_wrong_channel_moves_with_its_commission(): void
    {
        $order = $this->sale(['sales_channel_id' => $this->partner->id, 'sales_channel_reference' => 'SN-1']);
        $other = $this->channel('آخر', 20, 'either');
        $url = route('restaurant.pos.orders.channel', $order);
        $data = ['sales_channel_id' => $other->id, 'sales_channel_reference' => 'X-1', 'reason' => 'اختيار خاطئ'];
        $this->actingAs($this->cashier->fresh())->post($url, $data)->assertForbidden();
        $this->actingAs($this->admin->fresh())->post($url, $data)->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame([$other->id, 'X-1', 7.0], [(int) $order->sales_channel_id, $order->sales_channel_reference, (float) $order->channel_commission_amount]);
        $this->assertSame([0.0, 7.0, -7.0], [$this->balance($this->partner), $this->balance($other), $this->book('2450')]);

        $this->post($url, ['sales_channel_id' => SalesChannel::query()->where('type', 'direct')->value('id')] + $data)->assertSessionHasNoErrors();
        $this->assertSame([0.0, 0.0, null], [$this->balance($other), $this->book('2450'), $order->fresh()->sales_channel_reference]);
    }


    #[Test]
    public function an_open_table_order_exposes_its_channel_and_permitted_hospitality_to_the_cashier(): void
    {
        foreach (['orders.view', 'restaurant_pos.orders.details', 'restaurant_pos.hospitality.convert_item'] as $permission) {
            $this->cashier->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $table = \App\Models\RestaurantTable::query()->create([
            'location_id' => $this->branch->id, 'code' => 'T1', 'name' => 'Table 1',
            'capacity' => 4, 'is_active' => true,
        ]);
        $direct = SalesChannel::query()->where('type', 'direct')->firstOrFail();
        $order = $this->sale([
            'pos_action' => 'kot_print', 'payment_method_id' => '', 'payment_received_confirmed' => 0,
            'service_type' => 'dine_in', 'restaurant_table_id' => $table->id, 'guest_count' => 2,
            'sales_channel_id' => $direct->id,
        ]);

        $this->assertSame('confirmed', $order->statusValue());
        $this->assertSame(0.0, (float) $order->invoice->paid_amount);
        $this->assertNotNull($order->restaurant_table_session_id);
        $snapshotUrl = route('restaurant.pos.orders.unified-edit.snapshot', $order);
        $channelUrl = route('restaurant.pos.orders.channel', $order);
        $this->actingAs($this->cashier->fresh())->getJson($snapshotUrl)
            ->assertOk()
            ->assertJsonPath('snapshot.sales_channel.id', $direct->id)
            ->assertJsonPath('snapshot.sales_channel.url', $channelUrl)
            ->assertJsonPath('snapshot.hospitality.total_cents', 3500)
            ->assertJsonPath('snapshot.hospitality.modes', ['append_item', 'convert_item']);

        $movements = DB::table('stock_movements')->count();
        $change = [
            'sales_channel_id' => $this->partner->id, 'sales_channel_reference' => 'TABLE-1',
            'expected_channel_id' => $direct->id, 'expected_channel_reference' => null,
            'reason' => 'تصحيح قناة بيع الطلب',
        ];
        $this->postJson($channelUrl, $change)->assertOk()->assertJsonPath('ok', true);
        $order->refresh();
        $this->assertSame($this->partner->id, (int) $order->sales_channel_id);
        $this->assertSame('TABLE-1', $order->sales_channel_reference);
        $this->assertSame(35.0, (float) $order->invoice->total_amount);
        $this->assertSame(0.0, (float) $order->invoice->paid_amount);
        $this->assertSame(0, $order->payments()->count());
        $this->assertSame($movements, DB::table('stock_movements')->count());

        $this->postJson($channelUrl, array_replace($change, ['sales_channel_id' => $direct->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('sales_channel_id');
        $this->assertSame($this->partner->id, (int) $order->fresh()->sales_channel_id);

        $this->getJson($snapshotUrl)->assertOk()
            ->assertJsonPath('snapshot.sales_channel.id', $this->partner->id)
            ->assertJsonPath('snapshot.hospitality.modes', []);

        $this->postJson($channelUrl, array_replace($change, [
            'sales_channel_id' => $direct->id, 'expected_channel_id' => $this->partner->id,
            'expected_channel_reference' => 'TABLE-1',
        ]))->assertOk();
        $this->getJson($snapshotUrl)->assertOk()
            ->assertJsonPath('snapshot.hospitality.modes', ['append_item', 'convert_item']);

        $item = $order->items()->orderBy('id')->firstOrFail();
        $this->postJson(route('restaurant.pos.orders.hospitality', $order), [
            'mode' => 'convert_item', 'operation_token' => (string) Str::uuid(),
            'reason' => 'ضيافة معتمدة', 'expected_total_cents' => 3500,
            'order_item_id' => $item->id,
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('total_cents', 1500);
        $this->assertTrue((bool) $item->fresh()->is_complimentary);
        $this->assertSame(15.0, (float) $order->fresh()->invoice->total_amount);
        $this->assertSame($movements, DB::table('stock_movements')->count());
    }

    #[Test]
    public function money_the_app_collected_moves_only_to_a_channel_that_collects(): void
    {
        $order = $this->sold($this->courier);
        $url = route('restaurant.pos.orders.channel', $order);
        $this->actingAs($this->admin->fresh())->post($url, ['sales_channel_id' => $this->partner->id, 'reason' => 'اختيار خاطئ'])->assertSessionHasErrors('sales_channel_id');
        $this->assertSame(-31.5, $this->balance($this->courier));

        $other = $this->channel('آخر', 20, 'channel');
        $this->post($url, ['sales_channel_id' => $other->id, 'reason' => 'اختيار خاطئ'])->assertSessionHasNoErrors();
        $this->assertSame([0.0, -28.0, 28.0], [$this->balance($this->courier), $this->balance($other), $this->book('2450')]);
    }

    #[Test]
    public function a_sale_entered_as_cash_is_corrected_to_the_app_that_really_collected_it(): void
    {
        $this->courier->update(['collected_by' => 'either']);
        $order = $this->sale(['sales_channel_id' => $this->courier->id]);
        $this->assertSame([35.0, 3.5], [$this->book('1000'), $this->balance($this->courier)]);
        $window = $this->actingAs($this->admin->fresh())->getJson(route('restaurant.pos.orders.correction', $order))->assertOk()->json();
        $via = PaymentMethod::salesChannel()->id.':0';
        $this->assertContains($via, array_column($window['methods'], 'via'));
        $this->postJson(route('restaurant.pos.orders.correction.store', $order), ['key' => (string) Str::uuid(), 'revision' => $window['revision'],
            'payments' => [['id' => $window['payments'][0]['id'], 'via' => $via]], 'restock' => false, 'expected_total' => 35, 'reason' => 'الزبون دفع للتطبيق'])->assertOk();

        $this->assertSame([0.0, -31.5, 31.5], [$this->book('1000'), $this->balance($this->courier), $this->book('2450')]);
        $this->assertTrue((bool) $order->fresh()->collected_by_channel);

        $plain = $this->sale();
        $window = $this->actingAs($this->admin->fresh())->getJson(route('restaurant.pos.orders.correction', $plain))->assertOk()->json();
        $this->assertNotContains($via, array_column($window['methods'], 'via'));
    }

    #[Test]
    public function the_statement_carries_the_balance_from_before_the_period(): void
    {
        $this->sold($this->courier, ['sales_channel_reference' => 'A-1']);
        $this->at('2026-12-26 12:00');
        $this->sold($this->courier, ['sales_channel_reference' => 'A-2']);
        $this->actingAs($this->admin->fresh())->post(route('settings.sales-channels.pay', $this->courier), $this->money(['amount' => 40, 'direction' => 'receive']))->assertSessionHasNoErrors();

        $statement = app(SalesChannelAccountService::class)->statement($this->courier, [$this->branch->id], '2026-12-25', '2026-12-31');
        $this->assertSame([-31.5, -23.0, 43.5, 35.0], [$statement['opening'], $statement['closing'], $statement['for_channel'], $statement['for_us']]);
        $this->assertCount(3, $statement['rows']);
        $this->assertSame(-23.0, $statement['rows']->last()['balance']);
        $this->assertSame($this->balance($this->courier), $statement['closing']);

        $url = fn (array $with): string => route('settings.sales-channels.statement', ['salesChannel' => $this->courier, 'from' => '2026-12-25', 'to' => '2026-12-31'] + $with);
        // The statement is on the channel's own page, for the period asked for; an older link leads there.
        $page = route('settings.sales-channels.show', ['salesChannel' => $this->courier, 'from' => '2026-12-25', 'to' => '2026-12-31']);
        $this->get($url([]))->assertRedirect($page.'#channel-statement');
        $this->get($page)->assertOk()->assertSeeInOrder(['id="channel-statement"', 'رصيد أول الفترة', '₪31.5', '₪23', 'A-2', 'مجموع الفترة والرصيد'], false);
        $this->get(route('settings.sales-channels.index'))->assertOk()->assertSee(route('settings.sales-channels.show', $this->courier).'#channel-statement', false);
        // On paper it names both sides and keeps its page margin and its date.
        $this->get($url(['format' => 'print']))->assertOk()->assertSee('margin: 8mm !important', false)
            ->assertSeeInOrder(['CH-'.$this->courier->id.'-20261231', '25 ديسمبر 2026 — 31 ديسمبر 2026', 'عدد الطلبات', 'قيمة الطلبات', '₪35',
                'دفعة من القناة للمطعم', 'A-2', '₪23 للمطعم', 'المبلغ المستحق للمطعم على القناة', '₪23', 'اعتماد المطعم', 'توقيع القناة'])
            ->assertDontSee('A-1')->assertDontSee(' لنا');
        $this->get($url(['format' => 'xlsx']))->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF', $this->get($url(['format' => 'pdf']))->assertOk()->streamedContent());
        $this->get($url(['location_id' => 999]))->assertSessionHasErrors('location_id');
        $this->actingAs($this->cashier->fresh())->get($url([]))->assertRedirect()->assertDontSee('A-2');
    }

    #[Test]
    public function the_agreed_day_says_what_is_due_and_what_is_late(): void
    {
        // Thursday 24 December; the week closes on Friday.
        $this->courier->update(['settlement_cycle' => 'weekly', 'settlement_days' => 2]);
        $this->sold($this->courier);
        $due = fn () => app(SalesChannelAccountService::class)->dueNow($this->courier->fresh(), [$this->branch->id]);
        $this->assertNull($due());
        // Part of the running week handed over early is not an old debt.
        $this->actingAs($this->admin->fresh())->post(route('settings.sales-channels.pay', $this->courier), $this->money(['amount' => 1, 'direction' => 'receive']))->assertSessionHasNoErrors();
        $this->assertNull($due());
        $this->at('2026-12-26 12:00');
        $this->sold($this->courier);
        $this->assertSame(['amount' => -30.5, 'until' => '2026-12-25', 'on' => '2026-12-28', 'late' => false], $due());
        $this->at('2026-12-29 12:00');
        $this->assertTrue($due()['late']);
        $this->actingAs($this->admin->fresh())->get(route('settings.sales-channels.show', $this->courier))->assertOk()->assertSee('متأخر');
        $this->post(route('settings.sales-channels.pay', $this->courier), $this->money(['amount' => 30.5, 'direction' => 'receive']))->assertSessionHasNoErrors();
        $this->assertNull($due());
        $this->courier->update(['settlement_cycle' => 'manual']);
        $this->assertNull($due());
    }

    #[Test]
    public function no_screen_offers_the_channel_as_an_ordinary_way_to_pay(): void
    {
        $this->assertNull(PaymentMethod::query()->active()->where('code', PaymentMethod::SALES_CHANNEL)->first());
        $method = PaymentMethod::salesChannel();
        $this->assertSame('مدفوع بالتطبيق', $method->name_ar);
        $page = $this->actingAs($this->cashier->fresh())->get(route('restaurant.pos.index', ['location_id' => $this->branch->id]))->assertOk()
            ->assertSee('data-collected-by="channel"', false)->assertDontSee('data-quick-method="'.$method->id.'"', false);
        $this->assertDoesNotMatchRegularExpression('/<option\s+value="'.$method->id.'"\s+data-type=/', $page->getContent());
    }

    private function channel(string $name, float $commission, string $collectedBy): SalesChannel
    {
        return SalesChannel::query()->create(['name' => $name, 'slug' => Str::random(8), 'type' => 'delivery_app', 'is_active' => true, 'commission_type' => 'percentage',
            'commission_value' => $commission, 'commission_base' => 'net_sales', 'collected_by' => $collectedBy]);
    }

    /** What the cashier page sends when it asks for no payment. */
    private function sold(SalesChannel $channel, array $with = []): Order
    {
        return $this->sale($with + ['sales_channel_id' => $channel->id, 'payment_method_id' => '', 'payment_received_confirmed' => 0]);
    }

    private function money(array $with): array
    {
        return $with + ['request_key' => (string) Str::uuid(), 'location_id' => $this->branch->id, 'payment_method_id' => $this->cash->id];
    }

    private function balance(SalesChannel $channel): float
    {
        return app(SalesChannelAccountService::class)->balances($channel, [$this->branch->id])->first()['balance'];
    }

    /** Debit less credit of an account. */
    private function book(string $code): float
    {
        $account = AccountingAccount::query()->where('code', $code)->firstOrFail();

        return round((float) DB::table('accounting_journal_lines')->where('accounting_account_id', $account->id)->selectRaw('SUM(debit - credit) as total')->value('total'), 2) + 0.0;
    }
}
