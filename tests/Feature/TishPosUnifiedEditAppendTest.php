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

class TishPosUnifiedEditAppendTest extends TestCase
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


    private function appendPayload(
        array $snapshot,
        bool $cancel = false
    ): array {
        return [
            'revision' => $snapshot['revision'],
            'token' => (string) \Illuminate\Support\Str::uuid(),
            'cancel_items' => $cancel
                ? [$snapshot['items'][0]['order_item_id']]
                : [],
            'append_items' => [
                [
                    'product_id' => $snapshot['items'][1]['product_id'],
                    'quantity' => 1,
                    'modifiers' => [],
                    'kitchen_notes' => 'Unified edit QA',
                ],
            ],
            'reason' => 'Unified POS append isolated QA',
        ];
    }

    #[DataProvider('editModes')]
    public function test_append_and_combined_edit(
        bool $cancel
    ): void {
        [$branch, $admin, $order, $initialStock] =
            $this->fixture();

        $service = $this->editor();

        $before = $service->snapshot($order, $admin);

        $payload = $this->appendPayload($before, $cancel);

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

        $this->assertCount(
            $cancel ? 2 : 3,
            $after['items']
        );

        $oldIds = array_column(
            $before['items'], 'order_item_id'
        );

        $newLines = collect($after['items'])->filter(
            fn ($line) => !in_array(
                $line['order_item_id'], $oldIds, true
            )
        )->values();

        $this->assertCount(1, $newLines);

        $added = $newLines->first();

        $this->assertSame(
            $payload['append_items'][0]['product_id'],
            $added['product_id']
        );

        $this->assertEqualsWithDelta(
            1.0, $added['quantity'], 0.001
        );

        $this->assertSame(
            'Unified edit QA',
            $added['kitchen_notes']
        );

        $this->assertEqualsWithDelta(
            $before['total']
            - ($cancel ? $before['items'][0]['line_total'] : 0)
            + $added['line_total'],
            $after['total'],
            0.005
        );

        $this->assertSame(
            $orderCount, Order::query()->count()
        );

        $this->assertSame(
            $invoiceCount,
            \App\Models\Invoice::query()->count()
        );

        $invoice = $order->fresh()->invoice;

        $this->assertEqualsWithDelta(
            $after['total'],
            (float) $invoice->total_amount,
            0.005
        );

        $this->assertTrue(
            $invoice->items()
                ->where('order_item_id', $added['order_item_id'])
                ->exists()
        );

        $addedItem = $order->items()
            ->findOrFail($added['order_item_id']);

        $this->assertTrue(
            $addedItem->kitchenTicketItems()->exists()
        );

        $consumptions = $this->consumptions($order);

        $this->assertNotEmpty(
            $consumptions->where(
                'order_item_id',
                $added['order_item_id']
            )
        );

        $expectedStock = $initialStock;

        foreach ($consumptions as $record) {
            if ($record->restored_at === null) {
                $expectedStock[$record->stock_product_id] -=
                    (float) $record->consumed_quantity;
            }
        }

        $actualStock = $this->stock($branch->id);

        foreach ($expectedStock as $id => $quantity) {
            $this->assertEqualsWithDelta(
                $quantity,
                $actualStock[$id],
                0.001,
                "Inventory mismatch: {$id}"
            );
        }

        $state = $this->state($order, $branch->id);

        $replay = $service->save(
            $order, $admin, $payload
        );

        $this->assertTrue($replay['ok']);
        $this->assertTrue($replay['replayed']);

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );
    }

    public static function editModes(): array
    {
        return [
            'append_only' => [false],
            'cancel_and_append' => [true],
        ];
    }

    public function test_failed_append_rolls_back_everything(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $service = $this->editor();
        $before = $service->snapshot($order, $admin);

        $payload = $this->appendPayload($before, true);

        $payload['append_items'][] = [
            'product_id' => ((int) Product::max('id')) + 100000,
            'quantity' => 1,
            'modifiers' => [],
        ];

        $state = $this->state($order, $branch->id);

        $orderCount = Order::query()->count();
        $invoiceCount = \App\Models\Invoice::query()->count();

        $rejected = false;

        try {
            $service->save($order, $admin, $payload);
        } catch (
            ValidationException |
            \Illuminate\Database\Eloquent\ModelNotFoundException $e
        ) {
            $rejected = true;
        }

        $this->assertTrue(
            $rejected,
            'Invalid product must reject the entire edit'
        );

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );

        $this->assertSame(
            $orderCount, Order::query()->count()
        );

        $this->assertSame(
            $invoiceCount,
            \App\Models\Invoice::query()->count()
        );

        $this->assertSame(
            $before['revision'],
            $service->snapshot(
                $order->fresh(), $admin
            )['revision']
        );
    }
}
