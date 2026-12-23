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

class TishPosUnifiedEditSnapshotTest extends TestCase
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


    public function test_snapshot_preserves_original_order(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $order = $order->fresh();

        $beforeOrder = $order->getRawOriginal();
        $beforeInvoice = $order->invoice->getRawOriginal();
        $beforeStock = $this->stock($branch->id);
        $beforeConsumption = $this->consumptions($order)->all();
        $beforeJournals = $this->journals($order)->all();

        $service = app(
            \App\Services\Restaurant\PosUnifiedEditService::class
        );

        $snapshot = $service->snapshot($order, $admin);

        $this->assertSame(
            (int) $order->id,
            $snapshot['order_id']
        );

        $this->assertSame(
            (int) $order->invoice->id,
            $snapshot['invoice_id']
        );

        $this->assertSame(
            $order->order_number,
            $snapshot['order_number']
        );

        $this->assertSame(
            'confirmed',
            $snapshot['status']
        );

        $this->assertCount(2, $snapshot['items']);

        $this->assertEqualsWithDelta(
            (float) $order->total_amount,
            $snapshot['total'],
            0.001
        );

        $this->assertFalse($snapshot['has_payments']);
        $this->assertFalse($snapshot['has_hospitality']);

        foreach ($snapshot['items'] as $line) {
            $item = $order->items()
                ->findOrFail($line['order_item_id']);

            $this->assertSame(
                (int) $item->product_id,
                $line['product_id']
            );

            $this->assertEqualsWithDelta(
                (float) $item->quantity,
                $line['quantity'],
                0.001
            );

            $this->assertEqualsWithDelta(
                (float) $item->unit_price,
                $line['unit_price'],
                0.001
            );

            $this->assertEqualsWithDelta(
                (float) $item->line_total,
                $line['line_total'],
                0.001
            );

            $this->assertFalse(
                $line['capabilities']['change_options']
            );
        }

        $this->assertMatchesRegularExpression(
            '/^[a-f0-9]{64}$/',
            $snapshot['revision']
        );

        $second = $service->snapshot($order, $admin);

        $this->assertSame(
            $snapshot['revision'],
            $second['revision']
        );

        $this->assertSame(
            $beforeOrder,
            $order->fresh()->getRawOriginal()
        );

        $this->assertSame(
            $beforeInvoice,
            $order->fresh()->invoice->getRawOriginal()
        );

        $this->assertSame(
            $beforeStock,
            $this->stock($branch->id)
        );

        $this->assertEquals(
            $beforeConsumption,
            $this->consumptions($order)->all()
        );

        $this->assertEquals(
            $beforeJournals,
            $this->journals($order)->all()
        );

        $order->fresh()->update([
            'notes' => 'UNIFIED-EDIT-REVISION-CHANGED'
        ]);

        $changed = $service->snapshot($order, $admin);

        $this->assertNotSame(
            $snapshot['revision'],
            $changed['revision']
        );
    }
}
