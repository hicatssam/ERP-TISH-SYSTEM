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

class TishConfirmedQuantityAuthorizationTest extends TestCase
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


    public static function revokedPermissions(): array
    {
        return [
            ['orders.cancel'],
            ['restaurant_pos.cancellation.confirmed'],
            ['restaurant_pos.cancellation.restore'],
            ['restaurant_pos.kitchen.cancel_line'],
        ];
    }

    #[DataProvider('revokedPermissions')]
    public function test_reduction_requires_permission(
        string $revoked
    ): void {
        [$branch, $admin, $order, $before] = $this->fixture();

        $actor = User::query()->get()->first(
            fn ($user) =>
                !$user->isAdmin()
                && (int) ($user->primaryLocation()?->id ?? 0)
                    === (int) $branch->id
        );

        $this->assertNotNull($actor);

        $actor->syncRoles([]);
        $actor->syncPermissions([
            'orders.view',
            'orders.update',
            'orders.cancel',
            'restaurant_pos.cancellation.confirmed',
            'restaurant_pos.cancellation.restore',
            'restaurant_pos.kitchen.cancel_line',
        ]);

        $actor->revokePermissionTo($revoked);

        app(
            \Spatie\Permission\PermissionRegistrar::class
        )->forgetCachedPermissions();

        $actor = $actor->fresh();

        $this->assertFalse($actor->isAdmin());
        $this->assertFalse(
            $actor->checkPermissionTo($revoked, 'web')
        );

        $stock = $this->stock($branch->id);
        $consumptions = $this->consumptions($order)->toJson();
        $journals = $this->journals($order)->toJson();
        $invoice = $order->fresh()->invoice->getAttributes();
        $items = $order->items()->orderBy('id')->get();
        $snapshot = $items->toJson();

        $item = $items->first(
            fn ($line) => (float) $line->quantity > 1
        );

        $this->assertNotNull($item);

        try {
            app(OrderService::class)->updateOrder(
                $order->fresh(),
                [
                    'customer_id' => $order->customer_id,
                    'payment_arrangement' =>
                        $order->getRawOriginal('payment_arrangement'),
                    'notes' => $order->notes,
                    'items' => [
                        [
                            'id' => $item->id,
                            'quantity' => (float) $item->quantity - 1,
                        ],
                    ],
                ],
                $actor
            );

            $this->fail(
                'Quantity reduction succeeded without permission'
            );
        } catch (
            \Symfony\Component\HttpKernel\Exception\HttpException
            $exception
        ) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame(
            'confirmed',
            $order->fresh()->statusValue()
        );

        $this->assertSame(
            $snapshot,
            $order->items()->orderBy('id')->get()->toJson()
        );

        $this->assertSame(
            $stock,
            $this->stock($branch->id)
        );

        $this->assertSame(
            $consumptions,
            $this->consumptions($order)->toJson()
        );

        $this->assertSame(
            $journals,
            $this->journals($order)->toJson()
        );

        $this->assertSame(
            $invoice,
            $order->fresh()->invoice->getAttributes()
        );
    }

    /**
     * Positive control: with every permission the request passes the
     * authorization gate, and the kitchen guard is what still protects a
     * ticket that was already sent.
     */
    public function test_full_permissions_pass_authorization_but_not_the_kitchen_guard(): void
    {
        [$branch, $admin, $order] = $this->fixture();
        $actor = User::query()->get()->first(fn ($user) => ! $user->isAdmin()
            && (int) ($user->primaryLocation()?->id ?? 0) === (int) $branch->id);
        $actor->syncRoles([]);
        $actor->syncPermissions(['orders.view', 'orders.update', 'orders.cancel',
            'restaurant_pos.cancellation.confirmed', 'restaurant_pos.cancellation.restore',
            'restaurant_pos.kitchen.cancel_line']);
        $stock = $this->stock($branch->id);
        $item = $order->items()->where('quantity', '>', 1)->firstOrFail();

        try {
            app(OrderService::class)->updateOrder($order->fresh(), [
                'customer_id' => $order->customer_id,
                'payment_arrangement' => $order->getRawOriginal('payment_arrangement'),
                'notes' => $order->notes,
                'items' => [['id' => $item->id, 'quantity' => (float) $item->quantity - 1]],
            ], $actor->fresh());
            $this->fail('A line already sent to the kitchen was silently changed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertSame($stock, $this->stock($branch->id));
    }
}
