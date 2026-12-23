<?php

namespace Tests\Feature;

use App\Models\Inventory;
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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TishPosUnifiedEditSaveTest extends TestCase
{
    use RefreshDatabase;

    public static function modes(): array
    {
        return [
            'automatic_restore' => ['auto'],
        ];
    }

    private function stock(int $location): array
    {
        return Inventory::query()
            ->where('location_id', $location)
            ->orderBy('product_id')
            ->pluck('quantity', 'product_id')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    private function fixture(): array
    {
        $this->seed(DatabaseSeeder::class);

        $branch = Location::query()
            ->where('code', 'B01')->firstOrFail();

        $admin = User::query()
            ->where('username', 'admin')->firstOrFail();

        $burger = Product::query()
            ->where('sku', 'BRG-BEEF-CLASSIC')->firstOrFail();

        $second = Product::query()
            ->where('id', '!=', $burger->id)
            ->where('sku', 'like', 'BRG-%')
            ->where('is_raw_material', false)
            ->whereIn('id',
                DB::table('restaurant_menu_items')
                    ->where('location_id', $branch->id)
                    ->where('inventory_mode', 'recipe')
                    ->select('product_id')
            )->orderBy('id')->firstOrFail();

        $before = $this->stock($branch->id);

        $service = app(OrderService::class);

        $order = $service->createOrder([
            'location_id' => $branch->id,
            'sales_channel_id' => SalesChannel::query()
                ->where('slug', 'tish-direct')->value('id'),
            'restaurant_service_type' => 'takeaway',
            'order_source' => 'restaurant_pos',
            'payment_arrangement' => 'pay_on_pickup',
            'items' => [
                ['product_id' => $burger->id, 'quantity' => 2],
                ['product_id' => $second->id, 'quantity' => 1],
            ],
            'notes' => 'ISOLATED-CANCEL-QA',
        ], $admin, false);

        $order = $service->confirmOrder($order, $admin);

        $this->assertSame('confirmed', $order->statusValue());

        return [$branch, $admin, $order, $before];
    }

    private function consumptions(Order $order)
    {
        return DB::table('order_inventory_consumptions')
            ->where('order_id', $order->id)
            ->orderBy('id')->get();
    }

    private function journals(Order $order)
    {
        return DB::table('accounting_journals')
            ->where('source_id', $order->id)
            ->whereIn('source_type', [
                'order_costs',
                'order_cost_cancellations',
                'order_waste',
            ])->orderBy('id')->get();
    }



    private function editor()
    {
        return app(
            \App\Services\Restaurant\PosUnifiedEditService::class
        );
    }

    private function payload(array $snapshot, int $id): array
    {
        return [
            'revision' => $snapshot['revision'],
            'token' => (string) \Illuminate\Support\Str::uuid(),
            'cancel_items' => [$id],
            'reason' => 'Unified POS isolated QA cancellation',
        ];
    }

    private function state(Order $order, int $location): array
    {
        $order = $order->fresh();

        return [
            'order' => $order->getRawOriginal(),
            'invoice' => $order->invoice->getRawOriginal(),
            'items' => $order->items()->orderBy('id')->get()->toArray(),
            'invoice_items' => $order->invoice->items()
                ->orderBy('id')->get()->toArray(),
            'stock' => $this->stock($location),
            'consumptions' => $this->consumptions($order)->toArray(),
            'journals' => $this->journals($order)->toArray(),
            'kitchen' => $order->kitchenTickets()
                ->with('items')->orderBy('id')->get()->toArray(),
        ];
    }

    public function test_save_and_replay_preserve_integrity(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $service = $this->editor();
        $before = $service->snapshot($order, $admin);

        $line = collect($before['items'])->first(
            fn ($line) => $line['capabilities']['cancel_queued']
        );

        $this->assertNotNull(
            $line,
            'Fixture must contain a cancellable queued line'
        );

        $id = $line['order_item_id'];
        $expectedStock = $this->stock($branch->id);

        $records = $this->consumptions($order)
            ->where('order_item_id', $id);

        $this->assertNotEmpty($records);

        foreach ($records as $record) {
            $expectedStock[$record->stock_product_id] +=
                (float) $record->consumed_quantity;
        }

        $payload = $this->payload($before, $id);

        $orderCount = Order::query()->count();
        $invoiceCount = \App\Models\Invoice::query()->count();

        $result = $service->save($order, $admin, $payload);

        $this->assertTrue($result['ok']);
        $this->assertFalse($result['replayed']);

        $after = $result['snapshot'];

        $this->assertSame(
            $before['order_id'], $after['order_id']
        );

        $this->assertSame(
            $before['invoice_id'], $after['invoice_id']
        );

        $this->assertCount(1, $after['items']);

        $this->assertEqualsWithDelta(
            $before['total'] - $line['line_total'],
            $after['total'],
            0.005
        );

        $this->assertEqualsWithDelta(
            $after['total'],
            (float) $order->fresh()->invoice->total_amount,
            0.005
        );

        $this->assertSame(
            $orderCount, Order::query()->count()
        );

        $this->assertSame(
            $invoiceCount,
            \App\Models\Invoice::query()->count()
        );

        $actualStock = $this->stock($branch->id);

        foreach ($expectedStock as $productId => $quantity) {
            $this->assertEqualsWithDelta(
                $quantity,
                $actualStock[$productId],
                0.001,
                "Stock mismatch: {$productId}"
            );
        }

        foreach (
            $this->consumptions($order)
                ->where('order_item_id', $id) as $record
        ) {
            $original = $records->firstWhere('id', $record->id);

            $this->assertNotNull($original);

            $this->assertEqualsWithDelta(
                0.0, (float) $record->consumed_quantity, 0.0001
            );

            $this->assertEqualsWithDelta(
                0.0, (float) $record->order_quantity, 0.0001
            );

            $this->assertEqualsWithDelta(
                0.0, (float) $record->total_cost_snapshot, 0.0001
            );

            $this->assertSame(
                (int) $original->revision + 1,
                (int) $record->revision
            );

            $this->assertNull($record->wasted_at);
        }

        $state = $this->state($order, $branch->id);

        $replay = $service->save($order, $admin, $payload);

        $this->assertTrue($replay['ok']);
        $this->assertTrue($replay['replayed']);

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );

        $payload['reason'] = 'Changed request must be rejected';

        try {
            $service->save($order, $admin, $payload);
            $this->fail('Changed token payload accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );
    }

    public function test_stale_revision_is_rejected(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $service = $this->editor();
        $snapshot = $service->snapshot($order, $admin);

        $payload = $this->payload(
            $snapshot,
            $snapshot['items'][0]['order_item_id']
        );

        $order->fresh()->update([
            'notes' => 'Concurrent order update',
        ]);

        $state = $this->state($order, $branch->id);

        try {
            $service->save($order, $admin, $payload);
            $this->fail('Stale revision accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );
    }

    public function test_removing_all_items_is_rejected(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $service = $this->editor();
        $snapshot = $service->snapshot($order, $admin);

        $payload = $this->payload(
            $snapshot,
            $snapshot['items'][0]['order_item_id']
        );

        $payload['cancel_items'] = array_column(
            $snapshot['items'], 'order_item_id'
        );

        $state = $this->state($order, $branch->id);

        try {
            $service->save($order, $admin, $payload);
            $this->fail('Removal of all items accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );
    }

    public function test_full_cancellation_after_edit_does_not_restore_twice(): void
    {
        [$branch, $admin, $order, $originalStock] =
            $this->fixture();

        $service = $this->editor();

        $snapshot = $service->snapshot($order, $admin);

        $line = collect($snapshot['items'])->first(
            fn ($line) => $line['capabilities']['cancel_queued']
        );

        $this->assertNotNull($line);

        $result = $service->save(
            $order,
            $admin,
            $this->payload(
                $snapshot,
                $line['order_item_id']
            )
        );

        $this->assertTrue($result['ok']);

        $this->assertCount(
            1,
            $result['snapshot']['items']
        );

        app(OrderService::class)->cancelOrder(
            $order->fresh(),
            'Full cancellation after unified edit QA',
            $admin,
            'auto',
            []
        );

        $this->assertSame(
            'cancelled',
            $order->fresh()->statusValue()
        );

        $this->assertSame(
            'cancelled',
            $order->fresh()->invoice->getRawOriginal('status')
        );

        $actualStock = $this->stock($branch->id);

        $this->assertSame(
            array_keys($originalStock),
            array_keys($actualStock)
        );

        foreach ($originalStock as $id => $quantity) {
            $this->assertEqualsWithDelta(
                $quantity,
                $actualStock[$id],
                0.001,
                "Double restoration detected: {$id}"
            );
        }

        foreach ($this->consumptions($order) as $record) {
            $this->assertNull($record->wasted_at);

            $this->assertTrue(
                $record->restored_at !== null
                || (float) $record->consumed_quantity === 0.0
            );
        }
    }

}
