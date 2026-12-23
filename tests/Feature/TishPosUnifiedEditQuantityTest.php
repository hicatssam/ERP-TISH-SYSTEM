<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\KitchenTicketItem;
use App\Models\Location;
use App\Models\Order;
use App\Models\Product;
use App\Models\SalesChannel;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Services\Restaurant\PosUnifiedEditService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TishPosUnifiedEditQuantityTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;

    private User $admin;

    private function order(array $extra = []): Order
    {
        $this->seed(DatabaseSeeder::class);
        $this->branch = Location::query()->where('code', 'B01')->firstOrFail();
        $this->admin = User::query()->where('username', 'admin')->firstOrFail();
        $products = Product::query()->whereIn('sku', ['BRG-BEEF-CLASSIC', 'BRG-BEEF-DOUBLE'])
            ->orderBy('sku')->pluck('id');
        $this->assertCount(2, $products);

        $order = app(OrderService::class)->createOrder(array_merge([
            'location_id' => $this->branch->id,
            'sales_channel_id' => SalesChannel::query()->where('slug', 'tish-direct')->value('id'),
            'restaurant_service_type' => 'takeaway',
            'order_source' => 'restaurant_pos',
            'payment_arrangement' => 'pay_on_pickup',
            'items' => [
                ['product_id' => $products[0], 'quantity' => 3],
                ['product_id' => $products[1], 'quantity' => 1],
            ],
        ], $extra), $this->admin, false);

        return app(OrderService::class)->confirmOrder($order, $this->admin)->fresh();
    }

    private function editor(): PosUnifiedEditService
    {
        return app(PosUnifiedEditService::class);
    }

    private function payload(array $snapshot, float $quantity, array $extra = []): array
    {
        return array_merge([
            'revision' => $snapshot['revision'],
            'token' => (string) Str::uuid(),
            'reduce_items' => [[
                'order_item_id' => $snapshot['items'][0]['order_item_id'],
                'quantity' => $quantity,
            ]],
            'reason' => 'الزبون خفّض الكمية',
        ], $extra);
    }

    private function stock(): array
    {
        return Inventory::query()->where('location_id', $this->branch->id)->orderBy('product_id')
            ->pluck('quantity', 'product_id')->map(fn ($value) => (float) $value)->all();
    }

    private function state(Order $order): array
    {
        $order = $order->fresh();

        return [
            $order->getRawOriginal(), $order->invoice->getRawOriginal(), $this->stock(),
            $order->items()->orderBy('id')->get()->toArray(),
            $order->invoice->items()->orderBy('id')->get()->toArray(),
            $order->kitchenTickets()->with('items')->orderBy('id')->get()->toArray(),
            DB::table('order_inventory_consumptions')->orderBy('id')->get()->toArray(),
            DB::table('accounting_journals')->orderBy('id')->get()->toArray(),
            DB::table('stock_movements')->count(),
        ];
    }

    private function assertLedgerBalanced(): void
    {
        $this->assertNotEmpty(DB::table('accounting_journals')->get());
        foreach (DB::table('accounting_journal_lines')->groupBy('accounting_journal_id')
            ->selectRaw('SUM(debit) d, SUM(credit) c')->get() as $row) {
            $this->assertEqualsWithDelta((float) $row->d, (float) $row->c, 0.001);
        }
    }

    public function test_lowering_a_queued_line_moves_kitchen_stock_invoice_and_ledger_together(): void
    {
        $order = $this->order();
        $before = $this->editor()->snapshot($order, $this->admin);
        $line = $before['items'][0];
        $this->assertTrue($line['capabilities']['reduce_quantity']);
        $stock = $this->stock();
        $consumed = DB::table('order_inventory_consumptions')
            ->where('order_item_id', $line['order_item_id'])->get();
        $this->assertNotEmpty($consumed);
        $untouched = $stock;
        foreach (DB::table('order_inventory_consumptions')->where('order_id', $order->id)->get() as $row) {
            $untouched[$row->stock_product_id] += (float) $row->consumed_quantity;
        }

        $payload = $this->payload($before, 1);
        $result = $this->editor()->save($order, $this->admin, $payload);
        $this->assertFalse($result['replayed']);
        $this->assertSame([], $result['appended_item_ids']);

        $after = $result['snapshot'];
        $total = $before['total'] - 2 * $line['unit_price'];
        $this->assertEqualsWithDelta($total, $after['total'], 0.005);
        $this->assertSame($before['invoice_id'], $after['invoice_id']);

        $order->refresh();
        $this->assertEqualsWithDelta($total, (float) $order->invoice->total_amount, 0.005);
        $this->assertEqualsWithDelta($total, (float) $order->invoice->remaining_amount, 0.005);
        $this->assertEquals(1, $order->invoice->items()
            ->where('order_item_id', $line['order_item_id'])->sole()->quantity);

        // The kitchen screen shows the new quantity and keeps the line queued.
        $ticketLine = KitchenTicketItem::query()->where('order_item_id', $line['order_item_id'])->sole();
        $this->assertEquals(1, $ticketLine->quantity);
        $this->assertSame('queued', $ticketLine->status->value);

        // Two thirds of each ingredient return to the branch, once.
        $expected = $stock;
        foreach ($consumed as $row) {
            $expected[$row->stock_product_id] += (float) $row->consumed_quantity * 2 / 3;
        }
        $actual = $this->stock();
        foreach ($expected as $id => $quantity) {
            $this->assertEqualsWithDelta($quantity, $actual[$id], 0.002);
        }
        $this->assertLedgerBalanced();
        $this->assertDatabaseHas('activity_logs', ['action' => 'restaurant.pos.kitchen_line_reduced', 'record_id' => $order->id]);

        // A lost answer is retried: nothing moves a second time.
        $state = $this->state($order);
        $this->assertTrue($this->editor()->save($order, $this->admin, $payload)['replayed']);
        $this->assertEquals($state, $this->state($order));

        // The same token cannot carry another quantity.
        $payload['reduce_items'][0]['quantity'] = 2;
        $this->assertRefused($order, $payload);

        // Cancelling afterwards returns the rest: the branch is as if never sold.
        app(OrderService::class)->cancelOrder($order->fresh(), 'إلغاء بعد التعديل', $this->admin, 'auto');
        $restored = $this->stock();
        foreach ($untouched as $id => $quantity) {
            $this->assertEqualsWithDelta($quantity, $restored[$id], 0.003);
        }
    }

    public function test_reduce_cancel_and_append_are_saved_as_one_edit(): void
    {
        $order = $this->order();
        $before = $this->editor()->snapshot($order, $this->admin);
        [$first, $second] = $before['items'];

        $result = $this->editor()->save($order, $this->admin, $this->payload($before, 2, [
            'cancel_items' => [$second['order_item_id']],
            'append_items' => [['product_id' => $second['product_id'], 'quantity' => 2]],
        ]));

        $this->assertCount(1, $result['appended_item_ids']);
        $this->assertEqualsWithDelta(
            2 * $first['unit_price'] + 2 * $second['unit_price'], $result['snapshot']['total'], 0.005
        );
        $this->assertLedgerBalanced();
    }

    public function test_a_discounted_order_is_repriced_and_stays_consistent(): void
    {
        $order = $this->order(['discount_type' => 'percentage', 'discount_value' => 10]);
        $before = $this->editor()->snapshot($order, $this->admin);
        $this->assertGreaterThan(0, $before['discount_amount']);

        $after = $this->editor()->save($order, $this->admin, $this->payload($before, 1))['snapshot'];

        $this->assertEqualsWithDelta($before['subtotal'] - 2 * $before['items'][0]['unit_price'], $after['subtotal'], 0.005);
        $this->assertEqualsWithDelta($after['subtotal'] * 0.9, $after['total'], 0.011);
        $this->assertEqualsWithDelta($after['total'], (float) $order->fresh()->invoice->total_amount, 0.005);
        $this->assertLedgerBalanced();
    }

    public function test_only_a_smaller_positive_quantity_is_accepted(): void
    {
        $order = $this->order();
        foreach ([3, 4, 0, -1] as $quantity) {
            $this->assertRefused($order, $this->payload($this->editor()->snapshot($order, $this->admin), $quantity));
        }
    }

    public function test_a_line_the_kitchen_started_or_a_paid_order_is_refused(): void
    {
        $order = $this->order();
        $line = KitchenTicketItem::query()->whereIn('order_item_id', $order->items()->pluck('id'))
            ->orderBy('order_item_id')->firstOrFail();
        $line->ticket()->update(['status' => 'preparing', 'started_at' => now()]);

        $snapshot = $this->editor()->snapshot($order, $this->admin);
        $this->assertFalse($snapshot['items'][0]['capabilities']['reduce_quantity']);
        $this->assertRefused($order, $this->payload($snapshot, 1));

        $line->ticket()->update(['status' => 'queued', 'started_at' => null]);
        $order->invoice->update(['paid_amount' => 5]);
        $snapshot = $this->editor()->snapshot($order, $this->admin);
        $this->assertFalse($snapshot['items'][0]['capabilities']['reduce_quantity']);
        $this->assertRefused($order, $this->payload($snapshot, 1));
    }

    public function test_a_cashier_needs_every_reduction_permission(): void
    {
        $order = $this->order();
        $actor = User::query()->get()->first(fn (User $user) => ! $user->isAdmin()
            && (int) ($user->primaryLocation()?->id ?? 0) === (int) $this->branch->id);
        $needed = ['orders.cancel', 'restaurant_pos.cancellation.confirmed',
            'restaurant_pos.cancellation.restore', 'restaurant_pos.kitchen.cancel_line'];
        $actor->syncRoles([]);

        foreach ([...$needed, null] as $missing) {
            $actor->syncPermissions(array_diff(['restaurant_pos.use', 'restaurant_pos.orders.details',
                'restaurant_pos.drafts.update', 'orders.view', 'orders.create',
                'orders.update', ...$needed], [$missing]));
            $actor = $actor->fresh();
            $snapshot = $this->editor()->snapshot($order, $actor);
            $this->assertSame($missing === null, $snapshot['items'][0]['capabilities']['reduce_quantity'], (string) $missing);
            $payload = $this->payload($snapshot, 2);

            if ($missing === null) {
                $this->assertEquals(2, $this->editor()->save($order, $actor, $payload)['snapshot']['items'][0]['quantity']);
            } else {
                $this->assertRefused($order, $payload, $actor);
            }
        }
    }

    private function assertRefused(Order $order, array $payload, ?User $actor = null): void
    {
        $state = $this->state($order);
        try {
            $this->editor()->save($order, $actor ?? $this->admin, $payload);
            $this->fail('The edit was accepted.');
        } catch (ValidationException) {
        }
        $this->assertEquals($state, $this->state($order));
    }
}
