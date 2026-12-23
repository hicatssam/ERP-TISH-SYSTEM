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

class TishAutomaticCancellationAuthorizationTest extends TestCase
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


    public static function deniedModes(): array
    {
        return [
            'confirmed' => ['confirmed', 'auto'],
            'restore' => ['restore', 'auto'],
            'retain' => ['retain', 'auto'],
        ];
    }

    #[DataProvider('deniedModes')]
    public function test_revoked_permission_denies_cancellation(
        string $revoked,
        string $mode
    ): void {
        [$branch, $admin, $order, $before] = $this->fixture();

        $actor = User::query()->get()->first(
            fn ($user) =>
                !$user->isAdmin()
                && (int) ($user->primaryLocation()?->id ?? 0)
                    === (int) $branch->id
        );

        $this->assertNotNull(
            $actor,
            'A non-admin branch user is required'
        );

        $actor->syncRoles([]);

        $permissions = ['orders.cancel'];

        foreach (
            ['confirmed', 'restore', 'retain', 'waste', 'split']
            as $permission
        ) {
            $permissions[] =
                'restaurant_pos.cancellation.' . $permission;
        }

        $actor->syncPermissions($permissions);
        $actor = $actor->fresh();

        $this->assertFalse($actor->isAdmin());
        $this->assertTrue($actor->can('cancel', $order));

        $actor->revokePermissionTo(
            'restaurant_pos.cancellation.' . $revoked
        );

        app(
            \Spatie\Permission\PermissionRegistrar::class
        )->forgetCachedPermissions();

        $actor = $actor->fresh();

        $this->assertFalse(
            $actor->checkPermissionTo(
                'restaurant_pos.cancellation.' . $revoked,
                'web'
            )
        );


        if ($revoked === 'retain') {
            $tickets = $order->kitchenTickets()->get();
            $this->assertNotEmpty($tickets);
            foreach ($tickets as $ticket) {
                $ticket->forceFill([
                    'status' => 'preparing',
                    'started_at' => now(),
                ])->save();
            }
        }
        $stock = $this->stock($branch->id);
        $consumptions = $this->consumptions($order)->toJson();
        $journals = $this->journals($order)->toJson();
        $invoice = $order->fresh()->invoice->getAttributes();

        $items = $order->items()->orderBy('id')->get();

        $choices = [
            $items[0]->id => 'restore',
            $items[1]->id => 'waste',
        ];

        try {
            app(OrderService::class)->cancelOrder(
                $order->fresh(),
                'Permission denial regression test',
                $actor,
                $mode,
                $mode === 'split' ? $choices : []
            );

            $this->fail(
                'Cancellation succeeded without permission'
            );

        } catch (
            \Symfony\Component\HttpKernel\Exception\HttpException
            $exception
        ) {
            $this->assertSame(
                403,
                $exception->getStatusCode()
            );
        }

        $this->assertSame(
            'confirmed',
            $order->fresh()->statusValue()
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

    public static function kitchenStates(): array
    {
        return [
            'nothing started: every ingredient returns' => ['none', ['restore', 'restore']],
            'everything started: nothing returns' => ['all', ['retain', 'retain']],
            'one line started: only the other returns' => ['one', ['retain', 'restore']],
        ];
    }

    /** Positive control: the 403s above come from the revoked permission. */
    #[DataProvider('kitchenStates')]
    public function test_automatic_cancellation_follows_the_kitchen_state(string $state, array $expected): void
    {
        [$branch, $admin, $order, $before] = $this->fixture();
        $actor = User::query()->get()->first(fn ($user) => ! $user->isAdmin()
            && (int) ($user->primaryLocation()?->id ?? 0) === (int) $branch->id);
        $actor->syncRoles([]);
        $actor->syncPermissions(['orders.cancel', 'restaurant_pos.cancellation.confirmed',
            'restaurant_pos.cancellation.restore', 'restaurant_pos.cancellation.retain']);

        $items = $order->items()->orderBy('id')->get();
        $lines = \App\Models\KitchenTicketItem::query()
            ->whereIn('order_item_id', $items->pluck('id'))->orderBy('order_item_id')->get();
        $this->assertCount(2, $lines);
        // The two lines may share a parent ticket, so only lines are started.
        foreach ($state === 'all' ? $lines : ($state === 'one' ? $lines->take(1) : []) as $line) {
            $line->forceFill(['status' => 'preparing', 'started_at' => now()])->save();
        }

        app(OrderService::class)->cancelOrder(
            $order->fresh(), 'Automatic cancellation', $actor->fresh(), 'auto'
        );

        $this->assertSame('cancelled', $order->fresh()->statusValue());
        $this->assertSame('cancelled', $order->fresh()->invoice->statusValue());
        foreach ($items as $index => $item) {
            $rows = DB::table('order_inventory_consumptions')
                ->where('order_id', $order->id)->where('order_item_id', $item->id)->get();
            $this->assertNotEmpty($rows);
            foreach ($rows as $row) {
                $expected[$index] === 'restore'
                    ? $this->assertNotNull($row->restored_at)
                    : $this->assertNull($row->restored_at);
            }
        }
        $state === 'none'
            ? $this->assertEquals($before, $this->stock($branch->id))
            : $this->assertNotEquals($before, $this->stock($branch->id));

        foreach ($this->journals($order) as $journal) {
            $sum = DB::table('accounting_journal_lines')->where('accounting_journal_id', $journal->id)
                ->selectRaw('SUM(debit) d, SUM(credit) c')->first();
            $this->assertEqualsWithDelta((float) $sum->d, (float) $sum->c, 0.001);
        }
    }

    public function test_cashier_window_request_accepts_auto_and_answers_json(): void
    {
        [$branch, $admin, $order] = $this->fixture();

        $this->actingAs($admin)->postJson(route('orders.cancel', $order), [
            'cancellation_reason' => 'طلب الزبون إلغاء الطلب',
            'stock_disposition' => 'auto',
        ])->assertOk()->assertExactJson([
            'ok' => true, 'order_id' => $order->id, 'status' => 'cancelled',
            'message' => 'تم إلغاء الطلب.',
        ])->assertHeader('Cache-Control', 'no-store, private');

        // A repeated click must not reverse the stock a second time.
        $stock = $this->stock($branch->id);
        $this->actingAs($admin)->postJson(route('orders.cancel', $order), [
            'cancellation_reason' => 'طلب الزبون إلغاء الطلب',
            'stock_disposition' => 'auto',
        ])->assertUnprocessable();
        $this->assertSame($stock, $this->stock($branch->id));
    }

    public function test_cashier_account_can_cancel_automatically_only_when_permitted(): void
    {
        [$branch, , $order, $before] = $this->fixture();
        $cashier = User::factory()->create();
        $cashier->employee->locations()->attach($branch->id, ['is_primary' => true]);
        $cashier->assignRole(\Spatie\Permission\Models\Role::findOrCreate('كاشير', 'web'));
        $grant = function (string ...$names) use ($cashier): User {
            foreach ($names as $name) {
                $cashier->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($name, 'web'));
            }
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

            return $cashier->fresh();
        };
        $request = ['cancellation_reason' => 'طلب الزبون إلغاء الطلب', 'stock_disposition' => 'auto'];

        $user = $grant('restaurant_pos.use', 'orders.cancel');
        $this->assertTrue(\App\Support\TishCashierMode::applies($user));
        $this->actingAs($user)->postJson(route('orders.cancel', $order), $request)->assertForbidden();
        $this->assertSame('confirmed', $order->fresh()->statusValue());

        $user = $grant('restaurant_pos.cancellation.confirmed', 'restaurant_pos.cancellation.restore');
        $this->actingAs($user)->postJson(route('orders.cancel', $order),
            ['stock_disposition' => 'unknown'] + $request)->assertUnprocessable();
        $this->assertSame('confirmed', $order->fresh()->statusValue());

        $this->actingAs($user)->postJson(route('orders.cancel', $order), $request)
            ->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertSame($before, $this->stock($branch->id));
    }
}
