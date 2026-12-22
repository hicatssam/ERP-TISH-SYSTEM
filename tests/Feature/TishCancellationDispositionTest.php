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

class TishCancellationDispositionTest extends TestCase
{
    use RefreshDatabase;

    public static function modes(): array
    {
        return [
            'retain' => ['retain'],
            'waste' => ['waste'],
            'restore' => ['restore'],
            'split' => ['split'],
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

    #[DataProvider('modes')]
    public function test_cancellation_disposition(string $mode): void
    {
        [$branch, $admin, $order, $before] = $this->fixture();

        $afterSale = $this->stock($branch->id);
        $records = $this->consumptions($order);
        $items = $order->items()->orderBy('id')->get();

        $this->assertCount(2, $items);
        $this->assertNotEmpty($records);
        $this->assertTrue(
            $records->every(fn ($r) =>
                $r->inventory_mode !== 'pos_deferred')
        );

        $this->assertGreaterThan(
            0,
            (float) $items->sum('cost_total_snapshot')
        );

        $this->assertTrue(
            $this->journals($order)->contains(
                'source_type', 'order_costs'
            ),
            'Original accounting cost journal must exist'
        );

        $choices = [
            $items[0]->id => $mode === 'split' ? 'restore' : $mode,
            $items[1]->id => $mode === 'split' ? 'waste' : $mode,
        ];

        $expected = $afterSale;

        foreach ($records as $record) {
            if ($choices[$record->order_item_id] === 'restore') {
                $id = $record->stock_product_id;
                $expected[$id] += (float) $record->consumed_quantity;
            }
        }

        app(OrderService::class)->cancelOrder(
            $order->fresh(),
            'Isolated cancellation disposition test',
            $admin,
            $mode,
            $mode === 'split' ? $choices : []
        );

        $this->assertSame('cancelled', $order->fresh()->statusValue());

        $this->assertSame(
            'cancelled',
            $order->fresh()->invoice->getRawOriginal('status')
        );

        $actual = $this->stock($branch->id);

        foreach ($expected as $id => $quantity) {
            $this->assertEqualsWithDelta(
                $quantity, $actual[$id], 0.001,
                "Stock mismatch for product {$id}"
            );
        }

        foreach ($this->consumptions($order) as $record) {
            $choice = $choices[$record->order_item_id];

            $this->assertSame(
                $choice === 'restore',
                $record->restored_at !== null
            );

            $this->assertSame(
                $choice === 'waste',
                $record->wasted_at !== null
            );
        }

        $journals = $this->journals($order);

        $this->assertSame(
            in_array('restore', $choices, true) ? 1 : 0,
            $journals->where(
                'source_type', 'order_cost_cancellations'
            )->count()
        );

        $this->assertSame(
            in_array('waste', $choices, true) ? 1 : 0,
            $journals->where(
                'source_type', 'order_waste'
            )->count()
        );

        // Repeated cancellation must not modify stock or accounting.
        try {
            app(OrderService::class)->cancelOrder(
                $order->fresh(),
                'Repeated cancellation must fail',
                $admin,
                $mode,
                $mode === 'split' ? $choices : []
            );

            $this->fail('Repeated cancellation was accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('order', $e->errors());
        }

        $this->assertSame($actual, $this->stock($branch->id));

        $this->assertEquals(
            $journals->all(),
            $this->journals($order)->all()
        );
    }
}
