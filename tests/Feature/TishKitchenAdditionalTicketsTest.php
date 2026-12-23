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

class TishKitchenAdditionalTicketsTest extends TestCase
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


    public static function kitchenStates(): array
    {
        return [
            'preparing' => ['preparing'],
            'ready' => ['ready'],
            'served' => ['served'],
        ];
    }

    #[DataProvider('kitchenStates')]
    public function test_append_after_kitchen_progress(
        string $status
    ): void {
        [$branch, $admin, $order, $initialStock] =
            $this->fixture();

        $tickets = $order->kitchenTickets()->get();

        $this->assertNotEmpty($tickets);

        foreach ($tickets as $ticket) {
            $timestamps = [
                'status' => $status,
                'started_at' => now(),
            ];

            if (in_array($status, ['ready', 'served'])) {
                $timestamps['ready_at'] = now();
            }

            if ($status === 'served') {
                $timestamps['served_at'] = now();
            }

            $ticket->update($timestamps);
            $ticket->items()->update($timestamps);
        }

        $order->refresh();

        $oldTickets = $order->kitchenTickets()
            ->with('items')->orderBy('id')->get();

        $oldTicketIds = $oldTickets->pluck('id')->all();

        $oldKitchen = $oldTickets->toArray();

        $oldItems = $order->items()->pluck('id')->all();

        $oldConsumption = $this->consumptions($order)
            ->toArray();

        $invoiceId = $order->invoice->id;
        $oldTotal = (float) $order->total_amount;

        $productId = $order->items()
            ->orderBy('id')->firstOrFail()->product_id;

        $payload = [
            'batch_token' => (string)
                \Illuminate\Support\Str::uuid(),
            'expected_total' => $oldTotal,
            'items' => [
                [
                    'product_id' => $productId,
                    'quantity' => 1,
                    'modifiers' => [],
                ],
                [
                    'product_id' => $productId,
                    'quantity' => 2,
                    'modifiers' => [],
                ],
            ],
        ];

        $service = app(
            \App\Services\Orders\PosBatchAppendService::class
        );

        $updated = $service->append(
            $order, $payload, $admin
        );

        $this->assertSame($order->id, $updated->id);

        $this->assertSame(
            $invoiceId, $updated->invoice->id
        );

        $this->assertEquals(
            $oldKitchen,
            $updated->kitchenTickets()
                ->whereIn('id', $oldTicketIds)
                ->with('items')
                ->orderBy('id')->get()->toArray()
        );

        $newItems = $updated->items()
            ->whereNotIn('id', $oldItems)->get();

        $this->assertCount(2, $newItems);

        $newTickets = $updated->kitchenTickets()
            ->whereNotIn('id', $oldTicketIds)
            ->with('items')->get();

        $this->assertCount(1, $newTickets);

        $newTicket = $newTickets->first();

        $this->assertSame(
            'queued', $newTicket->statusValue()
        );

        $this->assertCount(2, $newTicket->items);

        $this->assertEqualsCanonicalizing(
            $newItems->pluck('id')->all(),
            $newTicket->items->pluck('order_item_id')->all()
        );

        $this->assertEqualsWithDelta(
            $oldTotal + $newItems->sum('line_total'),
            (float) $updated->total_amount,
            0.005
        );

        $this->assertEqualsWithDelta(
            (float) $updated->total_amount,
            (float) $updated->invoice->total_amount,
            0.005
        );

        $this->assertEquals(
            $oldConsumption,
            $this->consumptions($updated)
                ->whereIn('order_item_id', $oldItems)
                ->values()->toArray()
        );

        $savedState = $this->state(
            $updated, $branch->id
        );

        // Repeating the same request must not add items again.
        $service->append(
            $updated, $payload, $admin
        );

        $this->assertEquals(
            $savedState,
            $this->state($updated, $branch->id)
        );
    }
}
