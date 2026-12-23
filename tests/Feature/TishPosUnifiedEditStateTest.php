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

class TishPosUnifiedEditStateTest extends TestCase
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


    public function test_queued_and_served_line_capabilities(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $service = $this->editor();

        $queued = $service->snapshot($order, $admin);

        foreach ($queued['items'] as $line) {
            $this->assertSame(
                'queued', $line['kitchen_state']
            );

            $this->assertTrue(
                $line['capabilities']['cancel_queued']
            );

            $this->assertNull(
                $line['cancel_block_reason']
            );

            $this->assertFalse(
                $line['capabilities']['change_quantity']
            );
        }

        foreach ($order->kitchenTickets()->get() as $ticket) {
            $ticket->items()->update([
                'status' => 'served',
                'started_at' => now(),
                'ready_at' => now(),
            ]);

            $ticket->update([
                'status' => 'served',
                'started_at' => now(),
                'ready_at' => now(),
                'served_at' => now(),
            ]);
        }

        $served = $service->snapshot(
            $order->fresh(), $admin
        );

        $this->assertNotSame(
            $queued['revision'],
            $served['revision']
        );

        foreach ($served['items'] as $line) {
            $this->assertSame(
                'served', $line['kitchen_state']
            );

            $this->assertFalse(
                $line['capabilities']['cancel_queued']
            );

            $this->assertFalse(
                $line['capabilities']['change_quantity']
            );

            $this->assertTrue(
                $line['capabilities']['requires_financial_correction']
            );

            $this->assertTrue(
                $line['capabilities']['append_additional_quantity']
            );

            $this->assertNotEmpty(
                $line['cancel_block_reason']
            );
        }

        $state = $this->state($order, $branch->id);

        $payload = $this->payload(
            $served,
            $served['items'][0]['order_item_id']
        );

        $rejected = false;

        try {
            $service->save($order, $admin, $payload);
        } catch (ValidationException $e) {
            $rejected = true;
        }

        $this->assertTrue($rejected);

        $this->assertEquals(
            $state,
            $this->state($order, $branch->id)
        );
    }
}
