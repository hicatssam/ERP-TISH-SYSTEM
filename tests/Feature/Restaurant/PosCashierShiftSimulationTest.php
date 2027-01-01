<?php

namespace Tests\Feature\Restaurant;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Module;
use App\Models\KitchenStation;
use Illuminate\Support\Facades\Cache;
use App\Models\PaymentMethod;
use App\Models\CashSession;
use App\Models\RestaurantTable;
use App\Models\ProductVariant;
use App\Models\ModifierGroup;
use App\Models\Modifier;
use App\Models\ProductModifierGroup;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\SalesChannel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Realistic cashier scenarios. Database is isolated by RefreshDatabase.
 * No production payment provider or external service is contacted.
 */
class PosCashierShiftSimulationTest extends TestCase
{
    use RefreshDatabase;


    // TISH-POS-REGRESSION-V291272912
    private function grantPosTestPermissions(User $user): void
    {
        foreach ([
            'orders.create',
            'orders.confirm',
            'orders.complete',
            'orders.details',
            'orders.recent',
            'drafts.view',
            'drafts.update',
            'drafts.remove_items',
            'drafts.cancel',
            'drafts.update_others',
            'drafts.save_local',
            'drafts.restore_local',
            'drafts.delete_local',
            'cart.clear',
            'cart.remove_items',
            'followup.view',
            'qr.view',
            'discount.fixed',
            'discount.percentage',
            'payments.cash',
            'payments.electronic',
            'payments.partial',
            'payments.pickup',
            'payments.credit',
            'payments.split',
            'payments.approve',
            'payments.reject',
            'payments.proofs.view',
            'transfers.collect',
            'kitchen.dispatch',
            'kitchen.print',
            'kitchen.serve',
            'kitchen.view_queued',
            'kitchen.cancel_line',
            'invoice.print',
            'invoice.combined_print',
            'receipts.search',
            'tables.account',
            'tables.transfer',
            'tables.transfer_occupied',
            'customers.create',
            'availability.manage',
            'customer_screen.view',
            'customer_screen.settings',
            'customer_screen.media',
        ] as $action) {
            $user->givePermissionTo(
                Permission::findOrCreate(
                    'restaurant_pos.'.$action, 'web'
                )
            );
        }

        foreach ([
            'view_own',
            'open_own',
            'close_own',
            'report_own',
            'view_others',
            'close_others',
            'report_others',
        ] as $action) {
            $user->givePermissionTo(
                Permission::findOrCreate(
                    'cash_sessions.'.$action, 'web'
                )
            );
        }
    }

    /** Exactly what a supervisor needs to cancel a confirmed order and restore its stock. */
    private function grantConfirmedCancellation(User $user): void
    {
        foreach ([
            'orders.cancel',
            'restaurant_pos.cancellation.confirmed',
            'restaurant_pos.cancellation.restore',
        ] as $ability) {
            $user->givePermissionTo(Permission::findOrCreate($ability, 'web'));
        }
    }

    private function fixture(int $stock = 40, bool $fullPos = true): array
    {
        $this->withoutMiddleware(EnsureModuleEnabled::class);
        $branch = Location::query()->create([
            'name' => 'Test restaurant', 'code' => 'SIM-' . Str::random(7),
            'type' => 'branch', 'is_active' => true,
        ]);
        $employee = Employee::query()->create([
            'employee_number' => 'SIM-' . Str::random(8), 'full_name' => 'Shift Cashier',
        ]);
        $employee->locations()->attach($branch->id, ['is_primary' => true]);
        $cashier = User::factory()->create(['employee_id' => $employee->id]);

        // TISH-FINANCIAL-FIXTURE-V291273011
        // Accounting prerequisites for isolated POS tests.

        $this->assertTrue(app()->environment('testing'));
        // Never on a real database: in-memory SQLite, or the MySQL job's *_test one.
        $connection = \Illuminate\Support\Facades\DB::connection();
        $this->assertTrue(
            ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:')
            || ($connection->getDriverName() === 'mysql' && str_ends_with($connection->getDatabaseName(), '_test'))
        );

        if (! \App\Models\Currency::query()
            ->where('is_base', true)->exists()) {

            \App\Models\Currency::query()->create([
                'code' => 'ILS',
                'name' => 'Shekel',
                'is_base' => true,
                'is_active' => true,
            ]);
        }

        $financialDate = now();

        $period = \App\Models\FinancialPeriod::query()
            ->firstOrCreate(
                [
                    'year' => $financialDate->year,
                    'month' => $financialDate->month,
                ],
                [
                    'name' => $financialDate->format('F Y'),
                    'start_date' => $financialDate->copy()
                        ->startOfMonth()->toDateString(),
                    'end_date' => $financialDate->copy()
                        ->endOfMonth()->toDateString(),
                    'status' => 'open',
                    'opened_by' => $cashier->id,
                    'opened_at' => now(),
                ]
            );

        $this->assertTrue($period->isOpen());


        foreach (['restaurant.view', 'restaurant_pos.use', 'restaurant_menu.view', 'orders.create'] as $ability) {
            $cashier->givePermissionTo(Permission::findOrCreate($ability, 'web'));
        }
        $category = Category::query()->create([
            'name' => 'Burgers', 'name_ar' => 'برغر', 'is_active' => true,
        ]);
        $products = [];
        foreach (['BURGER', 'FRIES', 'DRINK'] as $i => $name) {
            $product = Product::query()->create([
                'category_id' => $category->id,
                'name' => $name, 'sku' => $name . '-' . Str::random(5),
                'barcode' => 'SIM-' . $name . '-' . Str::random(8),
                'base_selling_price' => 10 + $i * 5,
                'is_active' => true,
            ]);
            RestaurantMenuItem::query()->create([
                'location_id' => $branch->id, 'product_id' => $product->id,
                'is_active' => true, 'show_in_pos' => true, 'sort_order' => $i + 1,
                'inventory_mode' => 'product',
            ]);
            LocationProduct::query()->create([
                'location_id' => $branch->id, 'product_id' => $product->id,
                'is_available' => true,
            ]);
            Inventory::query()->create([
                'location_id' => $branch->id, 'product_id' => $product->id,
                'quantity' => $stock, 'reserved_quantity' => 0, 'unit_cost' => 4,
            ]);
            $products[] = $product;
        }
        $channel = SalesChannel::query()->create([
            'name' => 'Counter', 'slug' => 'counter-' . Str::random(7),
            'type' => 'direct', 'is_active' => true,
        ]);
        $method = PaymentMethod::query()->create([
            'name' => 'Simulation wallet', 'name_ar' => 'محفظة اختبار',
            'code' => 'sim-' . Str::random(9),
            'type' => 'electronic_wallet', 'is_active' => true,
            'requires_verification' => false,
        ]);
        if ($fullPos) {
            $this->grantPosTestPermissions($cashier);
        }

        return compact('branch', 'cashier', 'products', 'channel', 'method');
    }

    private function orderPayload(array $f, array $items): array
    {
        return [
            'pos_request_token' => (string) Str::uuid(),
            'pos_action' => 'bill_payment',
            'location_id' => $f['branch']->id,
            'service_type' => 'takeaway',
            'payment_arrangement' => 'pay_now',
            'payment_method_id' => $f['method']->id,
            'reference_number' => 'SIM-RECEIPT-' . Str::random(8),
            'payment_received_confirmed' => 1,
            'sales_channel_id' => $f['channel']->id,
            'items' => $items,
        ];
    }

    private function mixedPayload(array $f, float $firstAmount = 4, float $secondAmount = 6): array
    {
        $cashMethod = PaymentMethod::query()->create([
            'name' => 'Cash split test', 'name_ar' => 'نقد اختبار',
            'code' => 'cash-' . Str::random(8), 'type' => 'cash',
            'is_active' => true, 'requires_verification' => false,
        ]);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        unset($payload['payment_method_id'], $payload['reference_number'],
            $payload['payment_received_confirmed']);
        $payload['split_payments'] = [
            [
                'payment_method_id' => $cashMethod->id,
                'amount' => $firstAmount,
            ],
            [
                'payment_method_id' => $f['method']->id,
                'amount' => $secondAmount,
                'reference_number' => 'MIXED-'.Str::random(7),
                'payment_received_confirmed' => 1,
            ],
        ];
        return $payload;
    }

    #[Test]
    public function pos_51_split_tender_cash_and_wallet_are_atomic_and_replay_is_idempotent(): void
    {
        $f = $this->fixture();
        $payload = $this->mixedPayload($f);
        $first = $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated()->assertJsonPath('status', 'confirmed');
        $second = $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();

        $order = Order::query()->sole();
        $this->assertEquals($order->id, $first->json('order_id'));
        $this->assertEquals($order->id, $second->json('order_id'));
        $this->assertDatabaseCount('payments', 2);
        $this->assertEquals(10, $order->payments()->sum('amount'));
        $this->assertEquals(10, $order->fresh()->invoice?->paid_amount);
        $this->assertSame('paid', ($order->fresh()->payment_status?->value ?? (string) $order->fresh()->payment_status));
        $this->assertEquals(39, Inventory::query()
            ->where('product_id', $f['products'][0]->id)->sole()->quantity);
        $this->assertDatabaseCount('invoices', 1);
    }

    #[Test]
    public function pos_52_split_tender_total_mismatch_rolls_back_order_invoice_stock_and_payment(): void
    {
        $f = $this->fixture();
        $payload = $this->mixedPayload($f, 4, 5);
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('split_payments');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertEquals(40, Inventory::query()
            ->where('product_id', $f['products'][0]->id)->sole()->quantity);
    }

    #[Test]
    public function pos_53_split_tender_requires_receipt_confirmation_and_unique_methods(): void
    {
        $f = $this->fixture();
        $payload = $this->mixedPayload($f);
        unset($payload['split_payments'][1]['payment_received_confirmed']);
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('split_payments.1.payment_received_confirmed');
        $payload['split_payments'][1]['payment_received_confirmed'] = 1;
        $payload['split_payments'][1]['payment_method_id'] =
            $payload['split_payments'][0]['payment_method_id'];
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('split_payments');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_54_split_tender_requires_confirmation_for_verification_methods_and_rejects_disabled_methods(): void
    {
        $f = $this->fixture();
        $payload = $this->mixedPayload($f);
        $method = PaymentMethod::query()
            ->findOrFail($payload['split_payments'][1]['payment_method_id']);

        $method->update(['requires_verification' => true]);
        unset($payload['split_payments'][1]['reference_number']);
        $payload['split_payments'][1]['payment_received_confirmed'] = false;
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('split_payments.1.payment_received_confirmed');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);

        $payload['split_payments'][1]['payment_received_confirmed'] = true;
        // A genuinely disabled method remains forbidden even with a reference.
        $payload['split_payments'][1]['reference_number'] = 'VALID-REFERENCE-54';
        $method->update(['is_active' => false]);
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('split_payments.1.payment_method_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_55_cashier_cannot_apply_over_limit_discount_or_bypass_via_service(): void
    {
        config(['tish_pos.manager_discount_percentage' => 10]);
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['discount_type'] = 'percentage';
        $payload['discount_value'] = 15;
        $payload['discount_reason'] = 'Customer received delayed service';

        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('discount_value');
        try {
            app(\App\Services\Restaurant\RestaurantOrderService::class)
                ->createPosOrder($payload, $f['cashier']);
            $this->fail('The service must reject an unauthorized sensitive discount.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('discount_value', $exception->errors());
        }
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_56_normal_discount_is_unchanged_and_branch_manager_can_authorize_sensitive_discount(): void
    {
        config(['tish_pos.manager_discount_percentage' => 10]);
        $f = $this->fixture();
        $normal = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $normal['discount_type'] = 'percentage';
        $normal['discount_value'] = 10;
        $normal['discount_reason'] = 'Customer loyalty discount';
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $normal)
            ->assertCreated();
        $this->assertEquals(9, Order::query()->sole()->total_amount);

        $manager = Role::findOrCreate('Branch Manager', 'web');
        $f['cashier']->assignRole($manager);
        $large = $this->orderPayload($f, [
            ['product_id' => $f['products'][1]->id, 'quantity' => 1],
        ]);
        $large['discount_type'] = 'percentage';
        $large['discount_value'] = 20;
        $large['discount_reason'] = 'Manager approved for customer';
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $large)
            ->assertCreated();
        $this->assertDatabaseCount('orders', 2);
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertEquals(12, $order->total_amount);
        $this->assertEquals(12, $order->payments()->sum('amount'));
    }

    #[Test]
    public function pos_57_fixed_discount_above_threshold_requires_manager(): void
    {
        config(['tish_pos.manager_discount_fixed' => 20]);
        $f = $this->fixture();
        $payload = $this->orderPayload($f, array_map(
            static fn($p) => ['product_id' => $p->id, 'quantity' => 1],
            $f['products']
        ));
        $payload['discount_type'] = 'fixed';
        $payload['discount_value'] = 21;
        $payload['discount_reason'] = 'Manager-only large discount';
        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('discount_value');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_01_single_burger_creates_one_paid_order_invoice_and_stock_movement(): void
    {
        $f = $this->fixture();
        $p = $f['products'][0];
        $response = $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertCreated()->assertJsonPath('status', 'confirmed');

        $order = Order::query()->sole();
        $this->assertSame($order->id, $response->json('order_id'));
        $this->assertEquals(10, $order->total_amount);
        $this->assertEquals(10, $order->invoice?->total_amount);
        $this->assertEquals(10, $order->payments()->sole()->amount);
        $this->assertEquals(39, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
    }

    #[Test]
    public function pos_02_three_products_create_three_lines_and_one_payment(): void
    {
        $f = $this->fixture();
        $items = array_map(fn ($p) => ['product_id' => $p->id, 'quantity' => 1], $f['products']);
        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'), $this->orderPayload($f, $items)
        )->assertCreated();
        $order = Order::query()->sole();
        $this->assertSame(3, $order->items()->count());
        $this->assertEquals(45, $order->total_amount);
        $this->assertSame(1, $order->payments()->count());
        $this->assertSame(1, $order->invoice()->count());
    }

    #[Test]
    public function pos_03_ten_of_one_product_deducts_exactly_ten_units(): void
    {
        $f = $this->fixture(12);
        $p = $f['products'][0];
        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 10]])
        )->assertCreated();
        $this->assertEquals(100, Order::query()->sole()->total_amount);
        $this->assertEquals(2, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
    }

    #[Test]
    public function pos_04_posting_same_request_twice_returns_original_without_double_payment_or_stock(): void
    {
        $f = $this->fixture(10);
        $p = $f['products'][0];
        $payload = $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 2]]);
        $first = $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $second = $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $this->assertSame($first->json('order_id'), $second->json('order_id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertEquals(8, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
    }

    #[Test]
    public function pos_05_reusing_old_request_token_for_modified_order_is_rejected(): void
    {
        $f = $this->fixture();
        $p = $f['products'][0];
        $payload = $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $payload['items'][0]['quantity'] = 3;
        $this->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('pos_request_token');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function pos_06_reserved_inventory_is_preserved_during_deferred_sale(): void
    {
        $f = $this->fixture(1);
        $p = $f['products'][0];

        $inventory = Inventory::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $p->id)
            ->sole();

        $inventory->update([
            'reserved_quantity' => 1,
        ]);

        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [
                [
                    'product_id' => $p->id,
                    'quantity' => 4,
                ],
            ])
        )->assertCreated();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 1);

        $inventory->refresh();

        // Physical stock and existing reservations must remain intact.
        $this->assertEquals(1, $inventory->quantity);
        $this->assertEquals(1, $inventory->reserved_quantity);
        $this->assertEquals(0, $inventory->available_quantity);

        $order = Order::query()->sole();

        $consumption = \App\Models\OrderInventoryConsumption::query()
            ->where('order_id', $order->id)
            ->where('stock_product_id', $p->id)
            ->sole();

        $this->assertSame(
            'pos_deferred',
            $consumption->inventory_mode
        );

        $this->assertEquals(
            4,
            $consumption->consumed_quantity
        );

        $this->assertEquals(
            0,
            $consumption->unit_cost_snapshot
        );

        $this->assertEquals(
            0,
            $consumption->total_cost_snapshot
        );

        $this->assertNull($consumption->restored_at);

        $this->assertEquals(40, $order->total_amount);
        $this->assertEquals(40, $order->invoice->total_amount);
        $this->assertEquals(40, $order->invoice->paid_amount);
        $this->assertEquals(0, $order->invoice->remaining_amount);
    }

    #[Test]
    public function pos_07_unavailable_branch_product_is_rejected_without_creating_order(): void
    {
        $f = $this->fixture();
        $p = $f['products'][0];
        LocationProduct::query()->where('product_id', $p->id)->update(['is_available' => false]);
        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_08_wallet_requires_explicit_received_confirmation(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        unset($payload['payment_received_confirmed']);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('payment_received_confirmed');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_10_quantity_edit_preserves_channel_discount_and_invoice_total(): void
    {
        $f = $this->fixture();
        $f['channel']->update(['discount_type' => 'percentage', 'discount_value' => 10]);
        $p = $f['products'][0];
        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertCreated();

        $order = Order::query()->sole();
        $this->assertEquals(9, $order->total_amount);
        $item = $order->items()->sole();
        app(\App\Services\Orders\OrderService::class)->updateOrder($order, [
            'payment_arrangement' => 'pay_now',
            'items' => [['id' => $item->id, 'quantity' => 2]],
        ], $f['cashier']);

        $fresh = $order->fresh(['invoice', 'items']);
        $this->assertEquals(20, $fresh->subtotal);
        $this->assertEquals(18, $fresh->total_amount);
        $this->assertEquals(18, $fresh->invoice?->total_amount);
        $this->assertEquals(2, $fresh->items->first()->quantity);
    }

    #[Test]
    public function pos_11_zero_or_negative_quantity_never_creates_a_sale(): void
    {
        $f = $this->fixture();
        foreach ([0, -2] as $qty) {
            $this->actingAs($f['cashier'])->postJson(
                route('restaurant.pos.orders.store'),
                $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => $qty]])
            )->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        }
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_12_forged_client_price_cannot_change_server_sale_price(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1, 'unit_price' => 0.01],
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $this->assertEquals(10, Order::query()->sole()->items()->sole()->unit_price);
        $this->assertEquals(10, Order::query()->sole()->total_amount);
    }

    #[Test]
    public function pos_13_invalid_modifier_is_rejected_without_financial_footprint(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [[
            'product_id' => $f['products'][0]->id,
            'quantity' => 1,
            'modifiers' => [['modifier_id' => 999999, 'quantity' => 1]],
        ]]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.modifiers.0.modifier_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_14_pay_now_without_payment_method_is_rejected(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        unset($payload['payment_method_id']);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method_id');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_15_percentage_discount_over_one_hundred_is_rejected(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['discount_type'] = 'percentage';
        $payload['discount_value'] = 101;
        $payload['discount_reason'] = 'Management correction for test';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('discount_value');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_16_fixed_discount_above_subtotal_rolls_back_checkout(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['discount_type'] = 'fixed';
        $payload['discount_value'] = 20;
        $payload['discount_reason'] = 'Manager-approved price correction';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_17_valid_manual_discount_flows_to_payment_and_invoice(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['discount_type'] = 'fixed';
        $payload['discount_value'] = 2;
        $payload['discount_reason'] = 'Compensation for delayed service';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $order = Order::query()->sole();
        $this->assertEquals(8, $order->total_amount);
        $this->assertEquals(8, $order->payments()->sole()->amount);
        $this->assertEquals(8, $order->invoice?->total_amount);

        // The printed receipt says it once, and says when the money arrived once.
        $receipt = fn () => $this->get(route('restaurant.pos.orders.invoice-print', ['order' => $order, 'format' => 'thermal', 'preview' => 1]))
            ->assertOk()->getContent();
        $html = $receipt();
        $this->assertStringContainsString('<bdi>-2.00</bdi>', $html);
        // Two identical invoices for one print; each says it once.
        $copies = array_slice(explode('<section class="receipt customer-copy"', $html), 1);
        $this->assertCount(2, $copies);
        $this->assertSame(strstr($copies[0], '</section>', true), strstr($copies[1], '</section>', true));
        $this->assertSame(1, substr_count($copies[0], '<div class="status">'));
        $this->assertStringNotContainsString('Channel discount', $html);

        // A sales channel's own discount is printed on its own line.
        $order->forceFill(['channel_discount_amount' => 1.5])->saveQuietly();
        $this->assertStringContainsString('<bdi>-1.50</bdi>', $receipt());
    }

    #[Test]
    public function pos_18_wallet_without_reference_number_needs_the_cashier_confirmation(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        unset($payload['reference_number']);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            ['payment_received_confirmed' => 0] + $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('payment_received_confirmed');
        $this->assertDatabaseCount('payments', 0);

        $this->postJson(route('restaurant.pos.orders.store'), $payload)->assertCreated();
        $payment = \App\Models\Payment::query()->sole();
        $this->assertNull($payment->reference_number);
        $this->assertSame('confirmed', $payment->statusValue());
    }

    #[Test]
    public function pos_19_paid_order_cannot_be_cancelled_before_refund(): void
    {
        $f = $this->fixture();
        $this->grantConfirmedCancellation($f['cashier']);
        $p = $f['products'][0];
        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertCreated();
        $order = Order::query()->sole();

        try {
            app(\App\Services\Orders\OrderService::class)
                ->cancelOrder($order, 'Test cancellation before refund', $f['cashier']);
            $this->fail('A paid sale must not cancel without a refund.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }
        $this->assertSame('confirmed', $order->fresh()->statusValue());
        $this->assertEquals(39, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function pos_20_separate_checkout_tokens_create_two_independent_orders(): void
    {
        $f = $this->fixture(10);
        $p = $f['products'][0];
        foreach ([1, 2] as $quantity) {
            $this->actingAs($f['cashier'])->postJson(
                route('restaurant.pos.orders.store'),
                $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => $quantity]])
            )->assertCreated();
        }
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('invoices', 2);
        $this->assertEquals(7, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
    }

    #[Test]
    public function pos_21_same_token_from_second_cashier_cannot_read_original_order(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)->assertCreated();

        $employee = Employee::query()->create([
            'employee_number' => 'SIM-CASHIER-B', 'full_name' => 'Other cashier',
        ]);
        $employee->locations()->attach($f['branch']->id, ['is_primary' => true]);
        $second = User::factory()->create(['employee_id' => $employee->id]);
        foreach (['restaurant.view', 'restaurant_pos.use', 'restaurant_menu.view', 'orders.create'] as $ability) {
            $second->givePermissionTo(Permission::findOrCreate($ability, 'web'));
        }
        
        $this->grantPosTestPermissions($second);

        $this->assertTrue(
            \App\Support\PosPermissions::allows(
                $second, 'orders.create'
            )
        );

        $this->assertTrue(
            \App\Support\PosPermissions::allows(
                $second, 'payments.electronic'
            )
        );

        $this->actingAs($second)->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('pos_request_token');
        $this->assertDatabaseCount('orders', 1);
    }

    #[Test]
    public function pos_22_cashier_cannot_submit_order_to_another_branch(): void
    {
        $f = $this->fixture();
        $other = Location::query()->create([
            'name' => 'Other test branch', 'code' => 'SIM-OTHER',
            'type' => 'branch', 'is_active' => true,
        ]);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['location_id'] = $other->id;
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_23_huge_quantity_cannot_sell_beyond_available_stock(): void
    {
        $f = $this->fixture(5);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [
                ['product_id' => $f['products'][0]->id, 'quantity' => 9999999],
            ])
        )->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_24_nonexistent_product_cannot_be_purchased(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => 999999, 'quantity' => 1]])
        )->assertUnprocessable()->assertJsonValidationErrors('items.0.product_id');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_25_disabled_sales_channel_rejects_checkout(): void
    {
        $f = $this->fixture();
        $f['channel']->update(['is_active' => false]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]])
        )->assertUnprocessable()->assertJsonValidationErrors('sales_channel_id');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_26_inactive_wallet_rejects_checkout(): void
    {
        $f = $this->fixture();
        $f['method']->update(['is_active' => false]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]])
        )->assertUnprocessable()->assertJsonValidationErrors('payment_method_id');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_27_negative_paid_amount_is_rejected_by_validation(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['paid_amount'] = -100;
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_28_pending_verification_does_not_consume_inventory_or_issue_invoice(): void
    {
        $f = $this->fixture(20);
        $f['method']->update(['requires_verification' => true]);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['payment_arrangement'] = 'pending_verification';

        // The legacy pending-verification checkout is no longer
        // accepted by the current cashier workflow.

        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $payload
        )->assertUnprocessable()
            ->assertJsonValidationErrors('payment_arrangement');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('payments', 0);

        $this->assertEquals(
            20,
            Inventory::query()
                ->where('location_id', $f['branch']->id)
                ->where('product_id', $f['products'][0]->id)
                ->sole()->quantity
        );
    }

    #[Test]
    public function pos_drafts_endpoint_lists_only_current_branch_drafts_with_details(): void
    {
        $f = $this->fixture(20);

        // TISH-POS-DRAFT-FIXTURE-V19
        $draft = Order::query()->create([
            'order_number' => 'DRAFT-FEED-'.Str::random(8),
            'location_id' => $f['branch']->id,
            'created_by' => $f['cashier']->id,
            'status' => 'draft',
            'payment_status' => 'payment_pending',
            'payment_arrangement' => 'pay_on_pickup',
            'restaurant_service_type' => 'takeaway',
            'subtotal' => 10,
            'total_amount' => 10,
        ]);

        $draft->items()->create([
            'product_id' => $f['products'][0]->id,
            'product_name' => $f['products'][0]->name,
            'unit_price' => 10,
            'quantity' => 1,
            'line_total' => 10,
        ]);

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);

        $draft = Order::query()->sole();
        $this->actingAs($f['cashier'])->getJson(route('restaurant.pos.drafts', [
            'location_id' => $f['branch']->id,
        ]))->assertOk()
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.id', $draft->id)
            ->assertJsonPath('orders.0.status', 'draft')
            ->assertJsonPath('orders.0.items.0.name', $f['products'][0]->name);

        $this->actingAs($f['cashier'])->getJson(route('restaurant.pos.drafts', [
            'location_id' => $f['branch']->id, 'q' => 'nonexistent-order-xyz',
        ]))->assertOk()->assertJsonCount(0, 'orders');

        $other = Location::query()->create([
            'name' => 'Other branch', 'code' => 'DRAFTOTHER', 'type' => 'branch', 'is_active' => true,
        ]);
        $this->actingAs($f['cashier'])->getJson(route('restaurant.pos.drafts', [
            'location_id' => $other->id,
        ]))->assertForbidden();
    }

    #[Test]
    public function pos_stage_b_unpaid_server_draft_edits_quantity_and_notes_without_payment(): void
    {
        $f = $this->fixture(20);
        $order = Order::query()->create([
            'order_number' => 'DRAFT-'.Str::random(8),
            'location_id' => $f['branch']->id,
            'created_by' => $f['cashier']->id,
            'status' => 'draft',
            'payment_status' => 'payment_pending',
            'payment_arrangement' => 'pay_on_pickup',
            'restaurant_service_type' => 'takeaway',
            'subtotal' => 10, 'total_amount' => 10,
        ]);
        $item = $order->items()->create([
            'product_id' => $f['products'][0]->id,
            'product_name' => $f['products'][0]->name,
            'unit_price' => 10, 'quantity' => 1,
            'line_total' => 10,
        ]);
        $this->actingAs($f['cashier'])->getJson(route('restaurant.pos.drafts', [
            'location_id' => $f['branch']->id,
        ]))->assertOk()->assertJsonPath('orders.0.editable', true)
            ->assertJsonPath('orders.0.items.0.id', $item->id);

        $this->actingAs($f['cashier'])->patchJson(route('restaurant.pos.drafts.items.update', $order), [
            'items' => [['id' => $item->id, 'quantity' => 2, 'kitchen_notes' => 'بدون بصل']],
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('total', 20);

        $this->assertEquals(2, $item->fresh()->quantity);
        $this->assertSame('بدون بصل', $item->fresh()->kitchen_notes);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertEquals(20, Inventory::query()->where('product_id', $f['products'][0]->id)->sole()->quantity);
    }

    #[Test]
    public function pos_stage_b_unpaid_draft_can_cancel_one_line_without_new_payment(): void
    {
        $f = $this->fixture(20);
        $order = Order::query()->create([
            'order_number' => 'DRAFT-LINE-'.Str::random(8),
            'location_id' => $f['branch']->id,
            'created_by' => $f['cashier']->id,
            'status' => 'draft', 'payment_status' => 'payment_pending',
            'payment_arrangement' => 'pay_on_pickup',
            'restaurant_service_type' => 'takeaway',
            'subtotal' => 25, 'total_amount' => 25,
        ]);
        $burger = $order->items()->create([
            'product_id' => $f['products'][0]->id, 'product_name' => 'Burger',
            'unit_price' => 10, 'quantity' => 1, 'line_total' => 10,
        ]);
        $fries = $order->items()->create([
            'product_id' => $f['products'][1]->id, 'product_name' => 'Fries',
            'unit_price' => 15, 'quantity' => 1, 'line_total' => 15,
        ]);
        $this->actingAs($f['cashier'])->patchJson(route('restaurant.pos.drafts.items.update', $order), [
            'items' => [['id' => $burger->id, 'quantity' => 1]],
            'remove_item_ids' => [$fries->id],
        ])->assertOk()->assertJsonPath('total', 10);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertEquals(10, $order->fresh()->total_amount);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertEquals(20, Inventory::query()->where('product_id', $f['products'][1]->id)->sole()->quantity);

        $this->actingAs($f['cashier'])->patchJson(route('restaurant.pos.drafts.items.update', $order), [
            'items' => [],
            'remove_item_ids' => [$burger->id],
        ])->assertUnprocessable();
        $this->assertDatabaseCount('order_items', 1);
    }

    #[Test]
    public function pos_stage_b_manager_can_cancel_draft_with_reason_without_stock_or_payment_side_effects(): void
    {
        $f = $this->fixture(20);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.cancel', 'web'));
        $order = Order::query()->create([
            'order_number' => 'DRAFT-CANCEL-'.Str::random(8),
            'location_id' => $f['branch']->id,
            'created_by' => $f['cashier']->id,
            'status' => 'draft',
            'payment_status' => 'payment_pending',
            'payment_arrangement' => 'pay_on_pickup',
            'restaurant_service_type' => 'takeaway',
            'subtotal' => 10, 'total_amount' => 10,
        ]);
        $order->items()->create([
            'product_id' => $f['products'][0]->id,
            'product_name' => $f['products'][0]->name,
            'unit_price' => 10, 'quantity' => 1, 'line_total' => 10,
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.drafts.cancel', $order), [
            'cancellation_reason' => 'ألغى الزبون الطلب قبل المطبخ',
        ])->assertOk()->assertJsonPath('status', 'cancelled');
        $this->assertSame('cancelled', $order->fresh()->statusValue());
        $this->assertDatabaseCount('payments', 0);
        $this->assertEquals(20, Inventory::query()->where('product_id', $f['products'][0]->id)->sole()->quantity);
    }

    #[Test]
    public function pos_stage_b_cashier_without_cancel_permission_is_forbidden(): void
    {
        $f = $this->fixture(20);
        $order = Order::query()->create([
            'order_number' => 'DRAFT-RESTRICT-'.Str::random(8),
            'location_id' => $f['branch']->id,
            'created_by' => $f['cashier']->id,
            'status' => 'draft',
            'payment_status' => 'payment_pending',
            'payment_arrangement' => 'pay_on_pickup',
            'restaurant_service_type' => 'takeaway',
            'subtotal' => 10, 'total_amount' => 10,
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.drafts.cancel', $order), [
            'cancellation_reason' => 'سبب صالح للاختبار فقط',
        ])->assertForbidden();
        $this->assertSame('draft', $order->fresh()->statusValue());
    }

    #[Test]
    public function pos_stage_b_rejects_paid_or_kitchen_dispatched_order_amendments(): void
    {
        $f = $this->fixture(20);
        $this->kitchenFixture($f);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $this->actingAs($f['cashier'])->patchJson(route('restaurant.pos.drafts.items.update', $order), [
            'items' => [['id' => $item->id, 'quantity' => 2]],
        ])->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertEquals(1, $item->fresh()->quantity);
    }

    #[Test]
    public function pos_29_on_account_without_named_customer_is_rejected(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['payment_arrangement'] = 'on_account';
        unset($payload['payment_method_id']);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Enable real KDS ticket creation on the test branch; no external station.
     */
    private function kitchenFixture(array $f): void
    {
        Module::query()->firstOrCreate(['code' => 'kitchen'], [
            'name' => 'Kitchen', 'type' => 'industry', 'is_active' => true,
        ]);
        Cache::forget('modules:registry:v1');
        KitchenStation::query()->create([
            'location_id' => $f['branch']->id, 'name' => 'Main kitchen',
            'code' => 'MAIN', 'is_default' => true, 'is_active' => true,
        ]);
    }

    #[Test]
    public function pos_30_kitchen_ticket_is_idempotent_for_one_confirmed_order(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);
        $payload = $this->orderPayload($f, [[
            'product_id' => $f['products'][0]->id, 'quantity' => 2,
        ]]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated()->assertJsonPath('kitchen_dispatched', true);
        $order = Order::query()->sole();
        $this->assertSame(1, $order->kitchenTickets()->count());

        app(\App\Services\Kitchen\KitchenTicketService::class)
            ->dispatchConfirmedOrder($order, $f['cashier']);
        $this->assertSame(1, $order->kitchenTickets()->count());
        $this->assertSame(1, $order->kitchenTickets()->first()->items()->count());
        $this->assertEquals(38, Inventory::query()
            ->where('product_id', $f['products'][0]->id)->sole()->quantity);
    }

    #[Test]
    public function pos_kitchen_queued_unpaid_item_cancellation_restores_stock_updates_invoice_and_audits(): void
    {
        $f = $this->fixture(5);
        $this->grantConfirmedCancellation($f['cashier']);
        $this->kitchenFixture($f);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.cancel', 'web'));
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
            ['product_id' => $f['products'][1]->id, 'quantity' => 1],
        ]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated()->assertJsonPath('kitchen_dispatched', true);
        $order = Order::query()->sole();
        $burger = $order->items()->where('product_id', $f['products'][0]->id)->sole();

        $this->actingAs($f['cashier'])->getJson(route('restaurant.pos.orders.queued-lines', $order))
            ->assertOk()->assertJsonPath('items.0.eligible', true);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.cancel-queued-line', $order), [
            'order_item_id' => $burger->id,
            'cancellation_reason' => 'ألغى الزبون البرغر قبل التحضير',
        ])->assertOk()->assertJsonPath('total', 15);

        $this->assertEquals(0, $burger->fresh()->quantity);
        $this->assertEquals(15, $order->fresh()->total_amount);
        $this->assertEquals(15, $order->fresh()->invoice?->total_amount);
        $this->assertSame('cancelled', $burger->kitchenTicketItems()->sole()->status->value);
        $this->assertEquals(5, Inventory::query()->where('product_id', $f['products'][0]->id)->sole()->quantity);
        $this->assertEquals(4, Inventory::query()->where('product_id', $f['products'][1]->id)->sole()->quantity);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'restaurant.pos.kitchen_line_cancelled',
            'record_type' => 'orders',
            'record_id' => $order->id,
        ]);
        $this->assertDatabaseCount('payments', 0);

        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.cancel-queued-line', $order), [
            'order_item_id' => $burger->id,
            'cancellation_reason' => 'إعادة إرسال نفس الإلغاء بدون تعديل',
        ])->assertUnprocessable();
        $this->assertEquals(5, Inventory::query()->where('product_id', $f['products'][0]->id)->sole()->quantity);

        app(\App\Services\Orders\OrderService::class)->cancelOrder(
            $order->fresh(), 'إلغاء بقية الطلب قبل بدء التحضير', $f['cashier']
        );
        $this->assertEquals(5, Inventory::query()->where('product_id', $f['products'][0]->id)->sole()->quantity);
        $this->assertEquals(5, Inventory::query()->where('product_id', $f['products'][1]->id)->sole()->quantity);
    }

    #[Test]
    public function pos_kitchen_queued_cancel_never_changes_paid_or_preparing_items(): void
    {
        $f = $this->fixture(5);
        $this->grantConfirmedCancellation($f['cashier']);
        $this->kitchenFixture($f);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.cancel', 'web'));
        $items = [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
            ['product_id' => $f['products'][1]->id, 'quantity' => 1],
        ];
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, $items))->assertCreated();
        $paid = Order::query()->sole();
        $paidItem = $paid->items()->firstOrFail();
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.cancel-queued-line', $paid), [
            'order_item_id' => $paidItem->id,
            'cancellation_reason' => 'محاولة إلغاء عنصر مدفوع',
        ])->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->assertEquals(25, $paid->fresh()->invoice?->total_amount);
        $this->assertDatabaseCount('payments', 1);

        $payload = $this->orderPayload($f, $items);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $unpaid = Order::query()->latest('id')->firstOrFail();
        $ticket = $unpaid->kitchenTickets()->sole();
        app(\App\Services\Kitchen\KitchenTicketService::class)->start($ticket, $f['cashier']);
        $unpaidItem = $unpaid->items()->firstOrFail();
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.cancel-queued-line', $unpaid), [
            'order_item_id' => $unpaidItem->id,
            'cancellation_reason' => 'محاولة إلغاء عنصر بدأ تحضيره',
        ])->assertUnprocessable()->assertJsonValidationErrors('order_item_id');
        $this->assertEquals(25, $unpaid->fresh()->total_amount);
    }

    #[Test]
    public function pos_kitchen_queued_cancel_requires_explicit_orders_cancel_permission(): void
    {
        $f = $this->fixture(5);
        $this->kitchenFixture($f);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
            ['product_id' => $f['products'][1]->id, 'quantity' => 1],
        ]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $order = Order::query()->sole();
        $item = $order->items()->firstOrFail();
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.cancel-queued-line', $order), [
            'order_item_id' => $item->id,
            'cancellation_reason' => 'محاولة بدون صلاحية إلغاء',
        ])->assertForbidden();
        $this->assertEquals(25, $order->fresh()->total_amount);
    }

    #[Test]
    public function pos_31_kitchen_queued_order_rejects_quantity_edit_without_financial_changes(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);
        $payload = $this->orderPayload($f, [[
            'product_id' => $f['products'][0]->id, 'quantity' => 1,
        ]]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $order = Order::query()->sole();
        $item = $order->items()->sole();
        $this->assertSame('queued', $order->kitchenTickets()->sole()->statusValue());

        try {
            app(\App\Services\Orders\OrderService::class)->updateOrder($order, [
                'payment_arrangement' => 'pay_on_pickup',
                'items' => [['id' => $item->id, 'quantity' => 2]],
            ], $f['cashier']);
            $this->fail('Changing a kitchen-dispatched quantity must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
        $this->assertEquals(1, $order->fresh()->items()->sole()->quantity);
        $this->assertEquals(10, $order->fresh()->invoice?->total_amount);
        $this->assertEquals(39, Inventory::query()
            ->where('product_id', $f['products'][0]->id)->sole()->quantity);
    }

    #[Test]
    public function pos_32_kitchen_queued_order_rejects_note_change_without_changing_ticket(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);
        $payload = $this->orderPayload($f, [[
            'product_id' => $f['products'][0]->id, 'quantity' => 1,
            'kitchen_notes' => 'No onion',
        ]]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $order = Order::query()->sole();
        $item = $order->items()->sole();

        try {
            app(\App\Services\Orders\OrderService::class)->updateOrder($order, [
                'payment_arrangement' => 'pay_on_pickup',
                'items' => [['id' => $item->id, 'quantity' => 1, 'kitchen_notes' => 'Extra onion']],
            ], $f['cashier']);
            $this->fail('Kitchen notes must not change after dispatch.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
        $this->assertSame('No onion', $item->fresh()->kitchen_notes);
        $this->assertEquals(10, $order->fresh()->total_amount);
        $this->assertSame(1, $order->kitchenTickets()->count());
    }

    #[Test]
    public function pos_33_cashier_without_refund_permission_cannot_reverse_a_payment(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]])
        )->assertCreated();

        $payment = Payment::query()->sole();
        $this->actingAs($f['cashier'])->post(route('payments.refund', $payment), [
            'amount' => 3,
            'payment_method_id' => $f['method']->id,
            'reason' => 'Refund unauthorized test',
        ])->assertForbidden();
        $this->assertDatabaseCount('refunds', 0);
        $this->assertEquals(10, $payment->fresh()->amount);
    }

    #[Test]
    public function pos_34_partial_refund_preserves_original_payment_and_updates_invoice(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('payments.refund', 'web'));

        $sourceAccount = \App\Models\LocationPaymentAccount::query()->create([
            'location_id' => $f['branch']->id,
            'payment_method_id' => $f['method']->id,
            'name' => 'Simulation refund account',
            'account_holder_name' => 'Test restaurant',
            'account_number' => 'TEST-REFUND-ACCOUNT',
            'is_active' => true,
            'can_disburse' => true,
            'is_customer_visible' => false,
        ]);

        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]])
        )->assertCreated();
        $order = Order::query()->sole();
        $payment = $order->payments()->sole();

        $this->actingAs($f['cashier'])->post(route('payments.refund', $payment), [
            'amount' => 4,
            'payment_method_id' => $f['method']->id,
            'source_payment_account_id' => $sourceAccount->id,
            'reason' => 'Partial refund for test',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(10, $payment->fresh()->amount);
        $this->assertEquals(4, $payment->refunds()->sum('amount'));
        $this->assertSame('confirmed', $payment->fresh()->statusValue());
        $this->assertEquals(6, $order->fresh()->invoice?->paid_amount);
    }

    #[Test]
    public function pos_35_second_refund_above_remaining_balance_is_rejected(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('payments.refund', 'web'));

        $sourceAccount = \App\Models\LocationPaymentAccount::query()->create([
            'location_id' => $f['branch']->id,
            'payment_method_id' => $f['method']->id,
            'name' => 'Simulation refund account',
            'account_holder_name' => 'Test restaurant',
            'account_number' => 'TEST-REFUND-ACCOUNT',
            'is_active' => true,
            'can_disburse' => true,
            'is_customer_visible' => false,
        ]);

        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]])
        )->assertCreated();
        $payment = Payment::query()->sole();

        $this->actingAs($f['cashier'])->post(route('payments.refund', $payment), [
            'amount' => 6,
            'payment_method_id' => $f['method']->id,
            'source_payment_account_id' => $sourceAccount->id,
            'reason' => 'First partial refund',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($f['cashier'])->post(route('payments.refund', $payment), [
            'amount' => 5,
            'payment_method_id' => $f['method']->id,
            'source_payment_account_id' => $sourceAccount->id,
            'reason' => 'Invalid overrefund attempt',
        ])->assertSessionHasErrors('amount');

        $this->assertEquals(6, $payment->refunds()->sum('amount'));
        $this->assertDatabaseCount('refunds', 1);
    }

    #[Test]
    public function pos_36_full_refund_allows_order_cancellation_and_restores_stock(): void
    {
        $f = $this->fixture(5);
        $this->grantConfirmedCancellation($f['cashier']);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('payments.refund', 'web'));

        $sourceAccount = \App\Models\LocationPaymentAccount::query()->create([
            'location_id' => $f['branch']->id,
            'payment_method_id' => $f['method']->id,
            'name' => 'Simulation refund account',
            'account_holder_name' => 'Test restaurant',
            'account_number' => 'TEST-REFUND-ACCOUNT',
            'is_active' => true,
            'can_disburse' => true,
            'is_customer_visible' => false,
        ]);

        $p = $f['products'][0];
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertCreated();
        $order = Order::query()->sole();
        $payment = $order->payments()->sole();

        $this->actingAs($f['cashier'])->post(route('payments.refund', $payment), [
            'amount' => 10,
            'payment_method_id' => $f['method']->id,
            'source_payment_account_id' => $sourceAccount->id,
            'reason' => 'Full refund before cancellation',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('refunded', $payment->fresh()->statusValue());

        app(\App\Services\Orders\OrderService::class)
            ->cancelOrder($order, 'Customer asked to cancel', $f['cashier']);
        $this->assertSame('cancelled', $order->fresh()->statusValue());
        $this->assertEquals(5, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
        $this->assertSame('cancelled', $order->fresh()->invoice->statusValue());
        $this->assertDatabaseCount('refunds', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function a_paid_order_is_refunded_and_cancelled_in_one_step_or_not_at_all(): void
    {
        $f = $this->fixture(5);
        $this->grantConfirmedCancellation($f['cashier']);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.view', 'web'));
        $this->actingAs($f['cashier']->fresh());
        $p = $f['products'][0];
        $this->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]]))->assertCreated();
        $order = Order::query()->sole();
        $payment = $order->payments()->sole();
        $account = \App\Models\LocationPaymentAccount::query()->create([
            'location_id' => $f['branch']->id, 'payment_method_id' => $f['method']->id,
            'name' => 'حساب الصرف', 'account_holder_name' => 'Test restaurant', 'account_number' => 'TEST-CANCEL',
            'is_active' => true, 'can_disburse' => true, 'is_customer_visible' => false,
        ]);
        $via = $f['method']->id.':'.$account->id;
        $send = fn (array $change = []) => $this->postJson(route('orders.cancel', $order), $change + [
            'cancellation_reason' => 'طلب تجريبي', 'stock_disposition' => 'auto', 'expected_refund' => 10,
            'refund_confirmed' => 1, 'refund_via' => [$payment->id => $via],
        ]);
        $untouched = function () use ($order): void {
            $this->assertSame('confirmed', $order->fresh()->statusValue());
            $this->assertDatabaseCount('refunds', 0);
        };

        foreach (['payments.refund', 'payments.record', 'invoices.view', 'invoices.cancel'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        // Without the refund permission the window says why, and nothing passes.
        $this->get(route('orders.show', $order))->assertOk()->assertSee('data-cancel-blocked', false);
        $send()->assertForbidden();
        $untouched();

        $f['cashier']->givePermissionTo(Permission::findOrCreate('payments.refund', 'web'));
        $this->actingAs($f['cashier']->fresh());
        $this->get(route('orders.show', $order))->assertOk()
            ->assertDontSee('data-cancel-blocked', false)->assertSee('value="'.$via.'"', false);
        $send(['refund_confirmed' => 0])->assertJsonValidationErrors('refund_confirmed');
        $send(['expected_refund' => 9])->assertJsonValidationErrors('expected_refund');
        $send(['refund_via' => [$payment->id => $f['method']->id.':0']])->assertJsonValidationErrors('refund_via');
        $this->postJson(route('orders.cancel', $order), ['cancellation_reason' => 'طلب تجريبي'])
            ->assertJsonValidationErrors('order');
        $untouched();

        // The refund passes but the cancellation does not: the refund goes too.
        $send(['stock_disposition' => 'waste'])->assertForbidden();
        $untouched();
        $this->assertSame('confirmed', $payment->fresh()->statusValue());

        $send()->assertOk()->assertJson(['ok' => true, 'status' => 'cancelled']);
        $send()->assertForbidden();
        $this->assertSame('cancelled', $order->fresh()->statusValue());
        $this->assertSame('cancelled', $order->fresh()->invoice->statusValue());
        $this->assertSame('refunded', $payment->fresh()->statusValue());
        $refund = $payment->refunds()->sole();
        $this->assertEquals(10, $refund->amount);
        $this->assertEquals($account->id, $refund->source_payment_account_id);
        $this->assertEquals(5, Inventory::query()->where('product_id', $p->id)->sole()->quantity);
    }

    #[Test]
    public function previous_invoices_show_their_details_only_to_those_allowed(): void
    {
        $f = $this->fixture();
        $this->grantConfirmedCancellation($f['cashier']);
        foreach (['orders.view', 'invoices.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $f['cashier']->givePermissionTo('orders.view');
        $this->actingAs($f['cashier']->fresh());
        $sell = function (array $change = []) use ($f): Order {
            $this->postJson(route('restaurant.pos.orders.store'), $change + $this->orderPayload($f,
                [['product_id' => $f['products'][0]->id, 'quantity' => 1]]))->assertCreated();
            return Order::query()->latest('id')->firstOrFail();
        };
        $find = fn (array $query = []) => $this->getJson(route('restaurant.pos.receipt-search',
            ['location_id' => $f['branch']->id] + $query))->assertOk();

        $old = $sell();
        $old->invoice->forceFill(['issued_at' => now()->subDays(20)])->saveQuietly();
        $customer = \App\Models\Customer::query()->create(['name' => 'ليان التجريبية', 'phone' => '0599123456', 'is_active' => true]);
        $new = $sell(['discount_type' => 'fixed', 'discount_value' => 2, 'discount_reason' => 'تعويض عن التأخير']);
        $new->forceFill(['customer_id' => $customer->id])->saveQuietly();

        $row = $find(['period' => 'today'])->assertJsonCount(1, 'orders')->assertJsonPath('summary', null)->json('orders.0');
        $this->assertSame($new->order_number, $row['number']);
        $this->assertSame(['paid', 'مدفوعة', 'ليان التجريبية', true], [$row['state'], $row['state_label'], $row['customer'], $row['posted']]);
        $this->assertEquals([10, 2, 8, 8, 0], [$row['subtotal'], $row['discount'], $row['total'], $row['paid'], $row['remaining']]);
        $this->assertCount(1, $row['items']);
        $this->assertEquals(8, $row['payments'][0]['amount']);

        // Every day, and a search by name or phone that ignores the chosen day.
        $find()->assertJsonCount(2, 'orders');
        $find(['q' => 'ليان'])->assertJsonCount(1, 'orders');
        $find(['q' => '0599123456', 'period' => 'yesterday'])->assertJsonCount(1, 'orders');
        $find(['q' => '%'])->assertJsonCount(0, 'orders');
        $find(['state' => 'open'])->assertJsonCount(0, 'orders');
        $find(['before' => $new->id])->assertJsonCount(1, 'orders')->assertJsonPath('orders.0.id', $old->id);
        $this->getJson(route('restaurant.pos.receipt-search', ['state' => 'other']))->assertUnprocessable();

        // Cancelled invoices are listed only when asked for.
        $old->forceFill(['status' => 'cancelled'])->saveQuietly();
        $find()->assertJsonCount(1, 'orders');
        $find(['state' => 'cancelled'])->assertJsonCount(1, 'orders')->assertJsonPath('orders.0.state', 'cancelled');

        // Another cashier's sales, and the totals, need the invoices permission.
        $other = User::factory()->create();
        $new->forceFill(['created_by' => $other->id])->saveQuietly();
        // What this cashier collected stays theirs to see, until someone else collected it too.
        $find()->assertJsonCount(1, 'orders')->assertJsonPath('summary', null);
        $new->payments()->update(['received_by' => $other->id]);
        $find()->assertJsonCount(0, 'orders');
        $f['cashier']->givePermissionTo('invoices.view');
        $this->actingAs($f['cashier']->fresh());
        $find()->assertJsonCount(1, 'orders')->assertJsonPath('summary.count', 1)
            ->assertJsonPath('summary.total', fn ($value) => (float) $value === 8.0);
    }

    #[Test]
    public function pos_37_cashier_shift_opens_with_float_and_rejects_duplicate_open(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 100,
        ])->assertRedirect();
        $session = CashSession::query()->sole();
        $this->assertSame('open', $session->status->value);
        $this->assertEquals(100, $session->opening_balance);
        $this->assertEquals(100, $session->expected_cash);

        $this->post(route('cash-sessions.open'), ['opening_balance' => 50])
            ->assertSessionHasErrors('cash_session');
        $this->assertDatabaseCount('cash_sessions', 1);
    }

    #[Test]
    public function pos_38_cashier_shift_rejects_invalid_opening_float(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => -10,
        ])->assertSessionHasErrors('opening_balance');
        $this->assertDatabaseCount('cash_sessions', 0);
    }

    #[Test]
    public function pos_39_shift_close_records_cash_shortage_and_cannot_close_twice(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 100,
        ])->assertRedirect();
        $session = CashSession::query()->sole();
        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 95, 'closing_note' => 'Cash shortage confirmed in test',
        ])->assertRedirect();

        $this->assertSame('closed', $session->fresh()->status->value);
        $this->assertEquals(100, $session->fresh()->expected_cash);
        $this->assertEquals(-5, $session->fresh()->variance);
        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 95,
        ])->assertSessionHasErrors('cash_session');
        $this->assertDatabaseCount('cash_sessions', 1);
    }

    #[Test]
    public function shift_f01_overage_requires_explanation_and_records_audit_trail(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 40,
        ])->assertRedirect();
        $session = CashSession::query()->sole();

        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 45,
        ])->assertSessionHasErrors('closing_note');
        $this->assertTrue($session->fresh()->isOpen());

        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 45,
            'closing_note' => 'زيادة نقدية بعد مراجعة الصندوق',
        ])->assertRedirect();
        $this->assertSame('closed', $session->fresh()->status->value);
        $this->assertEquals(5, $session->fresh()->variance);
        $this->assertDatabaseHas('activity_logs', [
            'record_type' => 'cash_sessions',
            'record_id' => $session->id,
            'action' => 'cash_session.closed',
        ]);
    }

    #[Test]
    public function shift_f03_printed_report_requires_closed_session_and_access(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 25,
        ])->assertRedirect();
        $session = CashSession::query()->sole();

        $this->get(route('cash-sessions.report', $session))->assertNotFound();
        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 25,
        ])->assertRedirect();
        $this->get(route('cash-sessions.report', $session))
            ->assertOk()
            ->assertSee('تقرير إغلاق وردية الكاشير')
            ->assertSee('25.00');
        $this->assertSame('closed', $session->fresh()->status->value);
    }

    #[Test]
    public function shift_f02_outstanding_orders_require_explicit_handover_acknowledgement(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 50,
        ])->assertRedirect();
        $session = CashSession::query()->sole();

        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['pos_action'] = 'kot_print';
        $this->postJson(route('restaurant.pos.orders.store'), $payload)->assertCreated();

        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 50,
        ])->assertSessionHasErrors('acknowledge_pending_orders');
        $this->assertTrue($session->fresh()->isOpen());

        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 50,
            'acknowledge_pending_orders' => 1,
            'closing_note' => 'تسليم الطلب للمناوبة التالية',
        ])->assertRedirect();
        $this->assertSame('closed', $session->fresh()->status->value);
        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals(50, $session->fresh()->expected_cash);
    }

    /** Two people with the live role: the Cashier role may open nothing but the cashier screen. */
    private function twoCashiers(array $f): User
    {
        $f['method']->update(['type' => 'cash']);
        $role = \Spatie\Permission\Models\Role::findOrCreate('Cashier', 'web');
        foreach (['cash_sessions.manage', 'orders.view', 'orders.update', 'payments.record'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $role->givePermissionTo($f['cashier']->getDirectPermissions());
        $employee = Employee::query()->create(['employee_number' => 'SIM-'.Str::random(8), 'full_name' => 'كاشير المساء']);
        $employee->locations()->attach($f['branch']->id, ['is_primary' => true]);
        $second = User::factory()->create(['employee_id' => $employee->id]);
        $f['cashier']->syncPermissions([]);
        $f['cashier']->assignRole($role);
        $second->assignRole($role);

        return $second->fresh();
    }

    #[Test]
    public function one_button_starts_and_ends_attendance_and_the_cash_shift(): void
    {
        // A morning start, so the eight hours below stay inside one restaurant day.
        $this->travelTo(today()->setTime(7, 0));
        $f = $this->fixture();
        $this->twoCashiers($f);
        $cashier = $f['cashier']->fresh();
        $this->actingAs($cashier)->get(route('restaurant.pos.index'))->assertOk()->assertSee('id="rbShiftBtn" data-working="0"', false);
        // The pages behind it stay closed to this role.
        $this->get(route('cash-sessions.index'))->assertRedirect(route('restaurant.pos.index'));

        $this->postJson(route('restaurant.pos.shift.start'))->assertUnprocessable()->assertJsonValidationErrors('opening_balance');
        $this->assertDatabaseCount('employee_self_attendance_requests', 0);
        $this->postJson(route('restaurant.pos.shift.start'), ['opening_balance' => 100])->assertOk()
            ->assertJsonPath('messages', ['تم فتح الوردية.', 'تم تسجيل حضورك.'])->assertJsonPath('state.working', true);
        $this->postJson(route('restaurant.pos.shift.start'), ['opening_balance' => 100])->assertUnprocessable();
        $this->assertDatabaseCount('cash_sessions', 1);
        $this->assertDatabaseCount('employee_self_attendance_requests', 1);

        $this->travel(8)->hours();
        $this->postJson(route('restaurant.pos.orders.store'), $this->orderPayload($f,
            [['product_id' => $f['products'][0]->id, 'quantity' => 1]]))->assertCreated();
        // A shortage needs a reason, and nothing is half done until it is given.
        $this->postJson(route('restaurant.pos.shift.end'), ['actual_cash' => 105])->assertUnprocessable()->assertJsonValidationErrors('closing_note');
        $this->assertNull(\App\Models\EmployeeSelfAttendanceRequest::query()->sole()->check_out_at);
        $this->postJson(route('restaurant.pos.shift.end'), ['actual_cash' => 110])->assertOk()
            ->assertJsonPath('messages', ['تم إغلاق الوردية.', 'تم تسجيل انصرافك.'])
            ->assertJsonPath('closed.variance', fn ($value) => (float) $value === 0.0)->assertJsonPath('state.working', false);
        $day = \App\Models\EmployeeSelfAttendanceRequest::query()->sole();
        $this->assertNotNull($day->check_out_at);
        // It still waits for the attendance manager before payroll.
        $this->assertSame('pending', $day->status);
        $this->assertDatabaseCount('attendance_records', 0);

        // A second shift on the same day opens the till and says why attendance did not repeat.
        $again = $this->postJson(route('restaurant.pos.shift.start'), ['opening_balance' => 0])->assertOk()->json('messages');
        $this->assertStringContainsString('الحضور:', $again[1]);
        $this->assertDatabaseCount('employee_self_attendance_requests', 1);
    }

    #[Test]
    public function the_cashier_role_reaches_its_own_windows_and_is_shown_no_dead_links(): void
    {
        $f = $this->fixture();
        $this->twoCashiers($f);
        $cashier = $f['cashier']->fresh();
        $feed = route('kitchen.pos-feed', ['location_id' => $f['branch']->id]);
        // Opening the way does not replace the permission.
        $this->actingAs($cashier)->getJson($feed)->assertForbidden();
        $role = $cashier->roles->first();
        foreach (['kitchen.view', 'customers.view', 'inventory.view', 'reports.view', 'expenses.view', 'payment_methods.view',
            'restaurant_tables.view', 'payments.view', 'payments.refund'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->actingAs($cashier->fresh())->getJson($feed)->assertOk();
        $this->getJson(route('kitchen.pos-feed', ['location_id' => Location::query()->create([
            'name' => 'Other', 'code' => 'OTH-'.Str::random(6), 'type' => 'branch', 'is_active' => true])->id]))->assertForbidden();

        foreach (['restaurant.pos.index', 'restaurant.pos.report-center', 'restaurant.pos.finance-center', 'restaurant.pos.operations-center'] as $page) {
            $html = $this->get(route($page))->assertOk()->getContent();
            foreach (['cash-sessions.index', 'customers.index', 'inventory.index', 'reports.index', 'payment-methods.index',
                'restaurant.tables.index', 'kitchen.tickets.index', 'costing.expenses.index', 'restaurant.menu.index', 'chat.index'] as $closed) {
                $this->assertSame(0, preg_match('~href="'.preg_quote(route($closed), '~').'(\?[^"]*)?"~', $html), $page.' -> '.$closed);
            }
        }
        $this->get(route('customers.index'))->assertRedirect(route('restaurant.pos.index'));
        $this->postJson(route('restaurant.pos.orders.store'), $this->orderPayload($f,
            [['product_id' => $f['products'][0]->id, 'quantity' => 1]]))->assertCreated();
        $payment = Payment::query()->latest('id')->first();
        // The transfer picture opens here (this payment has none); refunds stay with the manager.
        $this->get(route('payments.proof', $payment))->assertNotFound();
        $this->postJson(route('payments.refund', $payment), ['amount' => 1])->assertForbidden();
        $this->assertDatabaseCount('refunds', 0);
    }

    #[Test]
    public function the_pos_attendance_switch_leaves_the_cash_shift_working(): void
    {
        $f = $this->fixture();
        $this->twoCashiers($f);
        \App\Models\SystemSetting::set('attendance_pos_punch_enabled', 0);
        \App\Models\SystemSetting::flushCache();
        $this->actingAs($f['cashier']->fresh())->postJson(route('restaurant.pos.shift.start'), ['opening_balance' => 10])
            ->assertOk()->assertJsonPath('messages', ['تم فتح الوردية.']);
        $this->assertDatabaseCount('employee_self_attendance_requests', 0);
    }

    #[Test]
    public function unpaid_invoices_pass_to_the_next_cashier_and_the_cash_counts_in_that_shift(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);
        $second = $this->twoCashiers($f);
        $first = $f['cashier']->fresh();
        $item = [['product_id' => $f['products'][0]->id, 'quantity' => 1]];

        $this->actingAs($first)->postJson(route('restaurant.pos.shift.start'), ['opening_balance' => 50])->assertOk();
        $this->postJson(route('restaurant.pos.orders.store'), $this->orderPayload($f, $item))->assertCreated();
        $paid = Order::query()->latest('id')->first();
        $this->postJson(route('restaurant.pos.orders.store'), ['pos_action' => 'kot_print'] + $this->orderPayload($f, $item))->assertCreated();
        $open = Order::query()->latest('id')->first();
        $this->travel(2)->hours();
        // The hand-over must have been seen.
        $this->postJson(route('restaurant.pos.shift.end'), ['actual_cash' => 60])->assertUnprocessable()->assertJsonValidationErrors('unpaid');
        $this->postJson(route('restaurant.pos.shift.end'), ['actual_cash' => 60, 'unpaid_seen' => 1])->assertOk();
        $this->assertEquals([$open->id], \App\Models\ActivityLog::query()->where('action', 'cash_session.closed')->sole()->metadata['handed_over_orders']);

        $this->actingAs($second)->postJson(route('restaurant.pos.shift.start'), ['opening_balance' => 60])->assertOk()
            ->assertJsonPath('unpaid.count', 1)->assertJsonPath('unpaid.orders.0.number', $open->order_number);
        // The unpaid one is visible and printable; the first cashier's paid one is not.
        $rows = $this->getJson(route('restaurant.pos.receipt-search'))->assertOk()->json('orders');
        $this->assertSame([$open->id], array_column($rows, 'id'));
        $this->assertTrue($rows[0]['other_cashier']);
        $this->assertNotNull($rows[0]['open_url']);
        $print = fn (Order $order) => $this->get(route('restaurant.pos.orders.invoice-print', ['order' => $order, 'format' => 'thermal']));
        $print($open)->assertOk();
        $print($paid)->assertForbidden();

        $balance = $this->getJson(route('restaurant.pos.orders.collect-transfer', $open))->assertOk()->json('balance');
        $this->postJson(route('restaurant.pos.orders.collect-transfer', $open), [
            'location_id' => $f['branch']->id, 'payment_method_id' => $f['method']->id,
            'amount' => $balance['remaining'], 'expected_remaining' => $balance['remaining'], 'payment_received_confirmed' => true,
        ])->assertSuccessful();
        $this->assertSame($second->id, (int) $open->payments()->sole()->received_by);
        $this->assertSame($first->id, (int) $open->fresh()->created_by);
        $print($open->fresh())->assertOk();

        $this->travel(1)->hours();
        $this->postJson(route('restaurant.pos.shift.end'), ['actual_cash' => 70])->assertOk()
            ->assertJsonPath('closed.expected', fn ($value) => (float) $value === 70.0);
        [$a, $b] = CashSession::query()->orderBy('id')->get()->all();
        $this->assertEquals([10, 10], [$a->cash_received, $b->cash_received]);
    }

    #[Test]
    public function pos_40_wallet_payment_does_not_inflate_physical_cash_shift(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 80,
        ])->assertRedirect();
        $this->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]])
        )->assertCreated();
        $session = CashSession::query()->sole();

        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 80,
        ])->assertRedirect();
        $this->assertEquals(0, $session->fresh()->cash_received);
        $this->assertEquals(80, $session->fresh()->expected_cash);
        $this->assertEquals(0, $session->fresh()->variance);
    }

    #[Test]
    public function pos_41_real_cash_sale_increases_expected_drawer_balance(): void
    {
        $f = $this->fixture();
        $f['method']->update(['type' => 'cash']);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('cash_sessions.manage', 'web'));
        $this->actingAs($f['cashier'])->post(route('cash-sessions.open'), [
            'opening_balance' => 50,
        ])->assertRedirect();
        $this->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 2]])
        )->assertCreated();
        $session = CashSession::query()->sole();

        $this->post(route('cash-sessions.close', $session), [
            'actual_cash' => 70,
            'acknowledge_pending_orders' => 1,
            'closing_note' => 'تم تسليم الطلب المؤكد إلى الوردية التالية',
        ])->assertRedirect();
        $this->assertEquals(20, $session->fresh()->cash_received);
        $this->assertEquals(70, $session->fresh()->expected_cash);
        $this->assertEquals(0, $session->fresh()->variance);
    }

    #[Test]
    public function pos_42_dine_in_sale_opens_table_session_with_guest_count(): void
    {
        $f = $this->fixture();
        $table = RestaurantTable::query()->create([
            'location_id' => $f['branch']->id, 'code' => 'T-05',
            'name' => 'Table 05', 'capacity' => 4, 'is_active' => true,
        ]);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['service_type'] = 'dine_in';
        $payload['restaurant_table_id'] = $table->id;
        $payload['guest_count'] = 2;
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated();
        $order = Order::query()->sole();
        $this->assertSame($table->id, $order->restaurant_table_id);
        $this->assertEquals(2, $order->guest_count);
        $this->assertNotNull($order->restaurant_table_session_id);
        $this->assertTrue($table->fresh()->isOccupied());
    }

    #[Test]
    public function pos_43_dine_in_without_table_is_rejected(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['service_type'] = 'dine_in';
        $payload['guest_count'] = 2;
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('restaurant_table_id');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_44_table_from_other_branch_is_rejected_without_payment(): void
    {
        $f = $this->fixture();
        $other = Location::query()->create([
            'name' => 'Other restaurant', 'code' => 'SIM-TABLE-OTHER',
            'type' => 'branch', 'is_active' => true,
        ]);
        $table = RestaurantTable::query()->create([
            'location_id' => $other->id, 'code' => 'T-88',
            'name' => 'Foreign table', 'capacity' => 4, 'is_active' => true,
        ]);
        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['service_type'] = 'dine_in';
        $payload['restaurant_table_id'] = $table->id;
        $payload['guest_count'] = 2;
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('restaurant_table_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function pos_45_delivery_and_outdoor_orders_remain_distinct(): void
    {
        $f = $this->fixture();
        foreach (['delivery', 'outdoor'] as $type) {
            $payload = $this->orderPayload($f, [
                ['product_id' => $f['products'][0]->id, 'quantity' => 1],
            ]);
            $payload['service_type'] = $type;
            $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)
                ->assertCreated();
        }
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(['delivery', 'outdoor'], Order::query()->orderBy('id')->get()
            ->map(fn ($order) => $order->restaurant_service_type->value)->all());
    }

    #[Test]
    public function pos_46_product_requiring_variant_rejects_unsized_order(): void
    {
        $f = $this->fixture();
        $p = $f['products'][0];
        $p->update(['product_type' => 'variant']);
        ProductVariant::query()->create([
            'product_id' => $p->id, 'name' => 'Large', 'name_ar' => 'كبير',
            'sku' => 'SIM-VAR-L', 'selling_price' => 18, 'is_active' => true,
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function pos_47_variant_price_comes_from_database_not_modified_checkout(): void
    {
        $f = $this->fixture();
        $p = $f['products'][0];
        $p->update(['product_type' => 'variant']);
        $variant = ProductVariant::query()->create([
            'product_id' => $p->id, 'name' => 'Large', 'name_ar' => 'كبير',
            'sku' => 'SIM-VAR-L', 'selling_price' => 18, 'is_active' => true,
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [[
                'product_id' => $p->id, 'product_variant_id' => $variant->id,
                'quantity' => 1, 'unit_price' => 0.01,
            ]])
        )->assertCreated();
        $this->assertEquals(18, Order::query()->sole()->total_amount);
        $this->assertSame($variant->id, Order::query()->sole()->items()->sole()->product_variant_id);
    }

    #[Test]
    public function pos_48_required_modifier_is_enforced_and_price_is_snapshotted(): void
    {
        $f = $this->fixture();
        $p = $f['products'][0];
        $group = ModifierGroup::query()->create([
            'code' => 'sim-sauce', 'name' => 'Sauce', 'name_ar' => 'صلصة',
            'selection_type' => 'single', 'is_required' => true, 'is_active' => true,
        ]);
        $modifier = Modifier::query()->create([
            'modifier_group_id' => $group->id, 'code' => 'sim-cheese',
            'name' => 'Cheese', 'name_ar' => 'جبنة', 'price_delta' => 2,
            'is_active' => true,
        ]);
        ProductModifierGroup::query()->create([
            'product_id' => $p->id, 'modifier_group_id' => $group->id,
            'is_active' => true,
        ]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [['product_id' => $p->id, 'quantity' => 1]])
        )->assertUnprocessable();
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [[
                'product_id' => $p->id, 'quantity' => 1,
                'modifiers' => [['modifier_id' => $modifier->id, 'quantity' => 1]],
            ]])
        )->assertCreated();
        $order = Order::query()->sole();
        $this->assertEquals(12, $order->total_amount);
        $this->assertEquals(12, $order->invoice?->total_amount);
        $this->assertSame(1, $order->items()->sole()->modifiers()->count());
    }

    #[Test]
    public function pos_49_ten_customers_five_kitchen_tickets_and_five_immediate_payments_balance(): void
    {
        // Sequential peak-hour workload: real transactions on an isolated DB,
        // not a latency benchmark or simultaneous browser traffic simulation.
        $f = $this->fixture(50);
        $this->kitchenFixture($f);
        $productId = $f['products'][0]->id;

        foreach (range(1, 10) as $customer) {
            $payload = $this->orderPayload($f, [
                ['product_id' => $productId, 'quantity' => 1],
            ]);
            if ($customer <= 5) {
                $payload['pos_action'] = 'kot_print';
            }
            $this->actingAs($f['cashier'])->postJson(
                route('restaurant.pos.orders.store'), $payload
            )->assertCreated();
        }

        $this->assertDatabaseCount('orders', 10);
        $this->assertDatabaseCount('order_items', 10);
        $this->assertDatabaseCount('invoices', 10);
        $this->assertDatabaseCount('kitchen_tickets', 10);
        $this->assertDatabaseCount('payments', 5);
        $this->assertEquals(40, Inventory::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $productId)->sole()->quantity);
        $this->assertEquals(50, Payment::query()->sum('amount'));
    }

    #[Test]
    public function pos_peak_two_cashiers_handle_ten_orders_with_five_kitchen_tickets_without_duplicate_payments(): void
    {
        // Alternating transactions model two cashiers on a busy shift.
        // True simultaneous last-stock races are covered by the MySQL CI workflow.
        $f = $this->fixture(20);
        $this->kitchenFixture($f);
        $employee = Employee::query()->create([
            'employee_number' => 'PEAK-'.Str::random(8),
            'full_name' => 'Second Shift Cashier',
        ]);
        $employee->locations()->attach($f['branch']->id, ['is_primary' => true]);
        $secondCashier = User::factory()->create(['employee_id' => $employee->id]);
        foreach (['restaurant.view', 'restaurant_pos.use', 'restaurant_menu.view', 'orders.create'] as $ability) {
            $secondCashier->givePermissionTo(Permission::findOrCreate($ability, 'web'));
        }

        $this->grantPosTestPermissions($secondCashier);

        $productId = $f['products'][0]->id;
        foreach (range(1, 10) as $index) {
            $cashier = $index % 2 ? $f['cashier'] : $secondCashier;
            $payload = $this->orderPayload($f, [
                ['product_id' => $productId, 'quantity' => 1],
            ]);
            if ($index <= 5) $payload['pos_action'] = 'kot_print';
            $result = $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), $payload)
                ->assertCreated();
            // Same request repeated due to a slow response must not double-charge.
            if ($index === 6) {
                $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), $payload)
                    ->assertCreated()
                    ->assertJsonPath('order_id', $result->json('order_id'));
            }
        }

        $this->assertDatabaseCount('orders', 10);
        $this->assertDatabaseCount('order_items', 10);
        $this->assertDatabaseCount('kitchen_tickets', 10);
        $this->assertDatabaseCount('payments', 5);
        $this->assertEquals(50, Payment::query()->sum('amount'));
        $this->assertEquals(10, Inventory::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $productId)->sole()->quantity);
    }

    #[Test]
    public function pos_50_existing_unpaid_order_can_collect_cash_and_card_separately_without_overpayment(): void
    {
        // This proves split settlement through PaymentService, not that the
        // current single-method POS checkout UI supports mixed tender.
        $f = $this->fixture();

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate('payments.record', 'web')
        );

        $this->kitchenFixture($f);
        $f['method']->update(['type' => 'cash']);
        $card = PaymentMethod::query()->create([
            'name' => 'Simulation card', 'name_ar' => 'بطاقة اختبار',
            'code' => 'sim-card-' . Str::random(8),
            'type' => 'card_pos', 'is_active' => true,
            'requires_verification' => false,
            'requires_reference' => false,
        ]);

        $payload = $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]);
        $payload['pos_action'] = 'kot_print';
        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'), $payload
        )->assertCreated();
        $order = Order::query()->sole();
        $service = app(\App\Services\Payments\PaymentService::class);

        $cash = $service->recordPayment([
            'order_type' => 'order', 'order_id' => $order->id,
            'payment_method_id' => $f['method']->id, 'amount' => 4,
        ], $f['cashier']);
        $cardPayment = $service->recordPayment([
            'order_type' => 'order', 'order_id' => $order->id,
            'payment_method_id' => $card->id, 'amount' => 6,
        ], $f['cashier']);

        $this->assertNotSame($cash->id, $cardPayment->id);
        $this->assertSame(2, $order->payments()->count());
        $this->assertEquals(10, $order->payments()->sum('amount'));
        $this->assertEquals(10, $order->fresh()->invoice?->paid_amount);

        try {
            $service->recordPayment([
                'order_type' => 'order', 'order_id' => $order->id,
                'payment_method_id' => $card->id, 'amount' => 1,
            ], $f['cashier']);
            $this->fail('Cannot collect money beyond the already settled order.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }
        $this->assertDatabaseCount('payments', 2);
    }

    #[Test]
    public function pos_09_unauthorized_cashier_cannot_create_paid_order(): void
    {
        $f = $this->fixture();
        $guest = User::factory()->create();
        $payload = $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]]);
        $this->actingAs($guest)->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }


    // TISH-POS-GRANULAR-TESTS-V291272910

    #[Test]
    public function granular_cashier_without_create_permission_is_forbidden(): void
    {
        $f = $this->fixture(fullPos: false);

        $this->assertTrue(
            \App\Support\PosPermissions::granular($f['cashier'])
        );

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $this->orderPayload($f, [
                    [
                        'product_id' => $f['products'][0]->id,
                        'quantity' => 1,
                    ],
                ])
            )->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function granular_cashier_without_electronic_permission_is_forbidden(): void
    {
        $f = $this->fixture(fullPos: false);

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate(
                'restaurant_pos.orders.create', 'web'
            )
        );

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $this->orderPayload($f, [
                    [
                        'product_id' => $f['products'][0]->id,
                        'quantity' => 1,
                    ],
                ])
            )->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function granular_cashier_without_cash_permission_is_forbidden(): void
    {
        $f = $this->fixture(fullPos: false);

        $f['method']->update(['type' => 'cash']);

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate(
                'restaurant_pos.orders.create', 'web'
            )
        );

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $this->orderPayload($f, [
                    [
                        'product_id' => $f['products'][0]->id,
                        'quantity' => 1,
                    ],
                ])
            )->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    #[Test]
    public function granular_cashier_cannot_open_customer_screen_without_permission(): void
    {
        $f = $this->fixture(fullPos: false);

        $this->actingAs($f['cashier'])
            ->get(route(
                'restaurant.pos.customer-screen',
                ['location_id' => $f['branch']->id]
            ))
            ->assertForbidden();
    }

    #[Test]
    public function cashier_pulse_gives_the_same_answers_as_the_separate_reads(): void
    {
        $f = $this->fixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.view', 'web'));
        $location = 'location_id='.$f['branch']->id;
        $this->actingAs($f['cashier']);

        $catalog = $this->getJson(route('restaurant.pos.catalog')."?{$location}&live_sync=1")->assertOk();
        $ready = $this->getJson(route('restaurant.pos.kitchen-ready-orders').'?'.$location)->assertOk();
        $alerts = $this->getJson(route('restaurant.pos.qr-orders')."?{$location}&live_alerts=1")->assertOk();
        $ask = ['parts' => ['catalog' => $location.'&live_sync=1', 'ready' => $location,
            'alerts' => $location.'&live_alerts=1', 'unknown' => '']];

        $pulse = $this->getJson(route('restaurant.pos.pulse', $ask))->assertOk();
        $this->assertSame(['alerts', 'ready', 'catalog'], array_keys($pulse->json('parts')));
        $this->assertSame($catalog->json(), $pulse->json('parts.catalog.body'));
        $this->assertSame($ready->json(), $pulse->json('parts.ready.body'));
        $this->assertSame($alerts->json(), $pulse->json('parts.alerts.body'));

        // Nothing changed: the catalogue is not sent again.
        $this->getJson(route('restaurant.pos.pulse', $ask + ['etags' => ['catalog' => $pulse->json('parts.catalog.etag')]]))
            ->assertOk()->assertJsonPath('parts.catalog.status', 304)->assertJsonPath('parts.catalog.body', null);
    }

    #[Test]
    public function cashier_pulse_refuses_only_the_parts_without_permission(): void
    {
        $f = $this->fixture(fullPos: false);
        $location = 'location_id='.$f['branch']->id;
        $ask = ['parts' => ['catalog' => $location.'&live_sync=1', 'ready' => $location, 'alerts' => $location.'&live_alerts=1']];

        $this->actingAs($f['cashier'])->getJson(route('restaurant.pos.pulse', $ask))->assertOk()
            ->assertJsonPath('parts.ready.status', $this->getJson(route('restaurant.pos.kitchen-ready-orders').'?'.$location)->status())
            ->assertJsonPath('parts.alerts.status', 403)
            ->assertJsonPath('parts.catalog.status', 200);
        // Another branch stays closed inside the shared request too.
        $this->getJson(route('restaurant.pos.pulse', ['parts' => ['catalog' => 'live_sync=1&location_id=999999']]))
            ->assertOk()->assertJsonPath('parts.catalog.status', 403);
        auth()->logout();
        $this->getJson(route('restaurant.pos.pulse', $ask))->assertUnauthorized();
    }

    #[Test]
    public function an_unpaid_order_opens_in_the_cart_and_a_paid_one_keeps_its_own_screens(): void
    {
        [$f, $order] = $this->batchAppendFixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.view', 'web'));
        $opens = fn () => \App\Services\Restaurant\PosUnifiedEditService::opensInCart($order->fresh(), $f['cashier']->fresh());
        $list = fn () => $this->actingAs($f['cashier']->fresh())
            ->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id, 'recent_orders_only' => 1]))->assertOk();

        $this->assertTrue($opens());
        // One way in: the separate "add item" button would repeat the cart.
        $list()->assertSee('data-unified-edit-order="'.$order->id.'"', false)
            ->assertDontSee('data-tish-append-url="'.route('restaurant.pos.orders.append-item', $order).'"', false);

        $order->invoice->update(['paid_amount' => 1]);
        $this->assertFalse($opens());
        $list()->assertDontSee('data-unified-edit-order="'.$order->id.'"', false)
            ->assertSee('data-tish-append-url="'.route('restaurant.pos.orders.append-item', $order).'"', false);

        $order->invoice->update(['paid_amount' => 0]);
        foreach (['complimentary', 'on_account'] as $arrangement) {
            \Illuminate\Support\Facades\DB::table('orders')->where('id', $order->id)->update(['payment_arrangement' => $arrangement]);
            $this->assertFalse($opens(), $arrangement);
        }
        $this->assertFalse(\App\Services\Restaurant\PosUnifiedEditService::opensInCart($order->fresh(), null));
    }

    #[Test]
    public function an_open_order_takes_a_customer_and_a_discount_and_the_books_follow(): void
    {
        [$f, $order] = $this->batchAppendFixture();
        foreach (['orders.view', 'restaurant_pos.discount.fixed', 'restaurant_pos.discount.percentage'] as $name) {
            $f['cashier']->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->actingAs($f['cashier']->fresh());
        $total = (float) $order->total_amount;
        $lines = $order->items()->get(['quantity', 'unit_price', 'line_total'])->toArray();
        $tickets = $order->kitchenTickets()->count();
        $stock = \App\Models\StockMovement::query()->count();
        $open = fn () => $this->getJson(route('restaurant.pos.orders.unified-edit.snapshot', $order))->assertOk()->json('snapshot');
        $save = fn (array $data, ?string $revision = null) => $this->postJson(
            route('restaurant.pos.orders.unified-edit.details', $order),
            $data + ['revision' => $revision ?? $open()['revision'], 'customer_id' => null, 'notes' => null,
                'discount_type' => 'none', 'discount_value' => 0]);
        $ledger = fn () => round((float) \App\Models\SalesLedgerEntry::query()->where('invoice_id', $order->invoice->id)
            ->get()->sum(fn ($entry) => $entry->getRawOriginal('entry_type') === 'sale_cancellation'
                ? -(float) $entry->amount : (float) $entry->amount), 2);
        $this->assertSame(round($total, 2), $ledger());

        $customer = \App\Models\Customer::query()->create(['name' => 'Open order customer', 'phone' => '0599000111',
            'scope' => 'branch', 'location_id' => $f['branch']->id]);
        $stale = $open()['revision'];

        // A discount needs its reason, as on a new sale.
        $save(['discount_type' => 'fixed', 'discount_value' => 1])->assertUnprocessable()->assertJsonValidationErrors('discount_reason');
        $save(['customer_id' => $customer->id, 'notes' => 'بدون استعجال', 'discount_type' => 'fixed', 'discount_value' => 1,
            'discount_reason' => 'تعويض عن التأخير'])->assertOk()->assertJsonPath('snapshot.customer_name', $customer->name);

        $order->refresh();
        $this->assertEqualsWithDelta($total - 1, (float) $order->total_amount, 0.001);
        $this->assertSame($customer->id, (int) $order->customer_id);
        $this->assertSame('بدون استعجال', $order->notes);
        $invoice = $order->invoice()->first();
        $this->assertSame($customer->id, (int) $invoice->customer_id);
        $this->assertEqualsWithDelta($total - 1, (float) $invoice->total_amount, 0.001);
        $this->assertEqualsWithDelta($total - 1, (float) $invoice->remaining_amount, 0.001);
        $this->assertEqualsWithDelta(1, (float) $invoice->discount_amount, 0.001);
        $this->assertSame(round($total - 1, 2), $ledger());
        // Items, kitchen and stock are untouched.
        $this->assertSame($lines, $order->items()->get(['quantity', 'unit_price', 'line_total'])->toArray());
        $this->assertSame($tickets, $order->kitchenTickets()->count());
        $this->assertSame($stock, \App\Models\StockMovement::query()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'restaurant.pos.order_details_updated', 'record_id' => $order->id]);

        // An older copy of the order never overwrites a newer one.
        $save([], $stale)->assertUnprocessable();
        // Above the cashier's limit, without the permission, or another branch's customer.
        $save(['discount_type' => 'percentage', 'discount_value' => 50, 'discount_reason' => 'خصم كبير جدًا'])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_value');
        $foreign = \App\Models\Customer::query()->create(['name' => 'Elsewhere', 'phone' => '0599000222', 'scope' => 'branch',
            'location_id' => Location::query()->create(['name' => 'Elsewhere', 'code' => 'SIM-ELSE', 'type' => 'branch', 'is_active' => true])->id]);
        $save(['customer_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->assertEqualsWithDelta($total - 1, (float) $order->fresh()->total_amount, 0.001);

        // Taking the discount off restores the price everywhere.
        $save(['customer_id' => $customer->id])->assertOk();
        $this->assertEqualsWithDelta($total, (float) $order->fresh()->total_amount, 0.001);
        $this->assertSame(round($total, 2), $ledger());

        $f['cashier']->syncPermissions($f['cashier']->fresh()->getAllPermissions()
            ->reject(fn ($permission) => $permission->name === 'restaurant_pos.discount.fixed'));
        $this->actingAs($f['cashier']->fresh());
        $save(['discount_type' => 'fixed', 'discount_value' => 1, 'discount_reason' => 'تعويض عن التأخير'])->assertForbidden();

        // Once money is on the invoice nothing changes from here.
        $order->invoice->update(['paid_amount' => 1]);
        $save(['customer_id' => null])->assertUnprocessable();
        $this->assertSame($customer->id, (int) $order->fresh()->customer_id);
    }

    #[Test]
    public function a_served_item_is_taken_back_once_from_the_cashier_and_its_cost_stays(): void
    {
        [$f, $order] = $this->batchAppendFixture();
        foreach (['orders.view', 'orders.complete', 'restaurant_pos.orders.details', 'restaurant_pos.orders.complete',
            'restaurant_orders.amend', 'restaurant_orders.correct_delivery', 'restaurant_pos.drafts.update'] as $name) {
            $f['cashier']->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->actingAs($f['cashier']->fresh());
        $open = fn () => $this->getJson(route('restaurant.pos.orders.unified-edit.snapshot', $order))->assertOk()->json('snapshot');

        // A second item, so that something is left on the bill.
        $this->postJson(route('restaurant.pos.orders.unified-edit.save', $order), [
            'revision' => $open()['revision'], 'token' => (string) Str::uuid(), 'reason' => 'الزبون أضاف صنفًا',
            'append_items' => [['product_id' => $f['products'][1]->id, 'quantity' => 2]],
        ])->assertOk();
        $order->refresh();
        $total = (float) $order->total_amount;
        $item = $order->items()->where('product_id', $f['products'][1]->id)->sole();
        $payload = fn (array $change = []) => $change + [
            'operation' => 'amend', 'amend_key' => (string) Str::uuid(), 'amend_item_id' => $item->id,
            'new_quantity' => 1, 'expected_quantity' => 2, 'expected_total' => $total,
            'amend_reason' => 'الزبون أرجع الصنف', 'amend_preparation' => 'prepared', 'amend_confirmed' => true,
            'complete_order' => true, 'expected_refund' => 0,
        ];
        $send = fn (array $data) => $this->postJson(route('orders.delivery-correction', $order), $data);

        // The kitchen has not finished: nothing is offered and nothing passes.
        $this->assertNull($open()['return']);
        $send($payload())->assertUnprocessable();
        $this->assertSame('confirmed', $order->fresh()->statusValue());

        $order->kitchenTickets()->update(['status' => 'served', 'served_at' => now()]);
        $offer = $open()['return'];
        $this->assertTrue($offer['completes']);
        $this->assertNull($offer['blocked']);

        // Completing the order is said openly, never a side effect.
        $send($payload(['complete_order' => false]))->assertUnprocessable();
        $this->assertEqualsWithDelta($total, (float) $order->fresh()->total_amount, 0.001);

        $cost = $item->cost_total_snapshot;
        $stock = \App\Models\StockMovement::query()->count();
        $attempt = $payload();
        $send($attempt)->assertOk()->assertJson(['ok' => true, 'status' => 'completed']);
        $left = $total - (float) $item->unit_price;
        // The same attempt after a lost answer changes nothing more.
        $send($attempt)->assertOk()->assertJsonPath('total', fn ($value) => abs($value - $left) < 0.001);

        $order->refresh();
        $invoice = $order->invoice()->first();
        $this->assertEqualsWithDelta($left, (float) $order->total_amount, 0.001);
        $this->assertEqualsWithDelta($left, (float) $invoice->total_amount, 0.001);
        $this->assertEqualsWithDelta($left, (float) $invoice->remaining_amount, 0.001);
        $this->assertEqualsWithDelta(1, (float) $item->fresh()->quantity, 0.001);
        $this->assertSame($cost, $item->fresh()->cost_total_snapshot);
        $this->assertSame($stock, \App\Models\StockMovement::query()->count());
        $this->assertSame(1, \App\Models\ActivityLog::query()->where('action', 'restaurant.order.amended')->count());
        $this->assertSame(1, \App\Models\ActivityLog::query()->where('action', 'order.completed')->count());
        $this->assertEqualsWithDelta($left, (float) \App\Models\SalesLedgerEntry::query()->where('invoice_id', $invoice->id)
            ->get()->sum(fn ($entry) => $entry->getRawOriginal('entry_type') === 'sale_cancellation'
                ? -(float) $entry->amount : (float) $entry->amount), 0.001);

        // The table account says the same, and offers nothing without the permission.
        $account = fn () => collect($this->getJson(route('restaurant.pos.tables.center.feed', [
            'location_id' => $f['branch']->id, 'table_id' => $order->restaurant_table_id, 'with_items' => 1,
        ]))->assertOk()->json('tables'))->firstWhere('id', $order->restaurant_table_id)['orders'][0]['return'];
        $this->assertFalse($account()['completes']);
        $f['cashier']->revokePermissionTo('restaurant_orders.amend');
        $this->actingAs($f['cashier']->fresh());
        $this->assertNull($account());
        $send($payload(['new_quantity' => 0, 'expected_quantity' => 1, 'expected_total' => $left]))->assertForbidden();
    }

    #[Test]
    public function a_sale_whose_answer_was_lost_is_found_by_its_token_only_by_its_cashier(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['cashier']);
        $token = (string) \Illuminate\Support\Str::uuid();
        $status = fn (string $token) => $this->getJson(route('restaurant.pos.sale-status', $token).'?location_id='.$f['branch']->id);

        $status($token)->assertOk()->assertExactJson(['ok' => true, 'order_id' => null]);
        $sale = $this->postJson(route('restaurant.pos.orders.store'), ['pos_request_token' => $token] + $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]))->assertCreated()->json();
        $orders = Order::count();
        $this->assertSame($sale, $status($token)->assertOk()->json());
        $this->assertSame($orders, Order::count());

        // Another cashier, or another kind of order, learns nothing.
        Order::whereKey($sale['order_id'])->update(['created_by' => User::factory()->create()->id]);
        $status($token)->assertOk()->assertJsonPath('order_id', null);
        $this->getJson('/restaurant/pos/sale-status/not-a-token')->assertNotFound();
        auth()->logout();
        $status($token)->assertUnauthorized();
    }

    #[Test]
    public function quick_payment_buttons_offer_the_most_used_methods_that_are_not_cash(): void
    {
        $f = $this->fixture();
        $methods = collect(['a', 'b', 'c', 'd'])->map(fn (string $code, int $i) => PaymentMethod::query()->create([
            'code' => 'quick-'.$code, 'name' => 'Quick '.$code, 'name_ar' => 'سريع '.$code, 'type' => 'bank_transfer', 'is_active' => true, 'sort_order' => 100 + $i,
        ]));
        $pay = fn (PaymentMethod $method, int $times) => collect(range(1, $times))->each(fn () => \Illuminate\Support\Facades\DB::table('payments')->insert([
            'order_type' => 'order', 'order_id' => 1, 'location_id' => $f['branch']->id, 'payment_method_id' => $method->id,
            'received_by' => $f['cashier']->id, 'amount' => 5, 'status' => 'confirmed', 'paid_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]));
        $pay($methods[2], 3);
        $pay($methods[1], 2);

        $page = $this->actingAs($f['cashier'])->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id]))->assertOk();
        $this->assertSame([$methods[2]->id, $methods[1]->id], $page->viewData('quickPaymentMethods')->pluck('id')->take(2)->all());
        $this->assertCount(3, $page->viewData('quickPaymentMethods'));

        // Pal Pay is always offered, even before its first use.
        $pal = PaymentMethod::query()->create(['code' => 'pal_pay', 'name' => 'Pal Pay', 'name_ar' => 'بال باي',
            'type' => 'electronic_wallet', 'is_active' => true, 'sort_order' => 200]);
        $page = $this->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id]))->assertOk();
        $this->assertSame([$pal->id, $methods[2]->id, $methods[1]->id], $page->viewData('quickPaymentMethods')->pluck('id')->all());
    }

    #[Test]
    public function cashier_page_opens_without_the_order_list_and_with_few_queries(): void
    {
        $f = $this->fixture();
        $this->actingAs($f['cashier']);
        $this->postJson(route('restaurant.pos.orders.store'), $this->orderPayload($f, [
            ['product_id' => $f['products'][0]->id, 'quantity' => 1],
        ]))->assertCreated();
        $number = Order::latest('id')->value('order_number');

        \Illuminate\Support\Facades\DB::enableQueryLog();
        $page = $this->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id]))->assertOk();
        $this->assertLessThan(90, count(\Illuminate\Support\Facades\DB::getQueryLog()));
        $page->assertDontSee('<strong>'.$number.'</strong>', false);
        $this->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id, 'recent_orders_only' => 1]))
            ->assertOk()->assertSee('<strong>'.$number.'</strong>', false);
    }

    #[Test]
    public function granular_cashier_cannot_list_recent_orders_without_permission(): void
    {
        $f = $this->fixture(fullPos: false);

        $this->actingAs($f['cashier'])
            ->get(route('restaurant.pos.index', [
                'location_id' => $f['branch']->id,
                'recent_orders_only' => 1,
            ]))
            ->assertForbidden();
    }

    #[Test]
    public function granular_cashier_permission_revocation_is_effective(): void
    {
        $f = $this->fixture(fullPos: false);

        $permission = Permission::findOrCreate(
            'restaurant_pos.payments.cash', 'web'
        );

        $f['cashier']->givePermissionTo($permission);

        $this->assertTrue(
            \App\Support\PosPermissions::allows(
                $f['cashier']->fresh(), 'payments.cash'
            )
        );

        $f['cashier']->revokePermissionTo($permission);

        $this->assertFalse(
            \App\Support\PosPermissions::allows(
                $f['cashier']->fresh(), 'payments.cash'
            )
        );

        $this->assertTrue(
            \App\Support\PosPermissions::granular(
                $f['cashier']->fresh()
            )
        );
    }



    // TISH-READY-TO-SELL-TESTS-V29127322

    #[Test]
    public function pos_ready_only_has_invoice_but_no_kitchen_ticket(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);

        $drink = $f['products'][2];

        RestaurantMenuItem::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $drink->id)
            ->update(['requires_kitchen' => false]);

        $payload = $this->orderPayload($f, [
            ['product_id' => $drink->id, 'quantity' => 2],
        ]);

        $payload['pos_action'] = 'bill_print';

        $response = $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload);

        $response->assertCreated()
            ->assertJsonPath('kitchen_dispatched', false)
            ->assertJsonPath('kitchen_print_url', null)
            ->assertJsonPath('thermal_kitchen_print_url', null);

        $order = Order::query()->findOrFail($response->json('order_id'));

        $this->assertSame(0, $order->kitchenTickets()->count());
        $this->assertNotNull($order->invoice);
        $this->assertEquals(40, $order->invoice->total_amount);
        $this->assertEquals(40, $order->invoice->paid_amount);

        $this->assertEquals(38, Inventory::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $drink->id)->sole()->quantity);

        parse_str(
            parse_url($response->json('combined_print_url'), PHP_URL_QUERY),
            $query
        );

        $this->assertSame('0', (string) ($query['kitchen'] ?? ''));
    }

    #[Test]
    public function pos_ready_mixed_dispatches_preparation_items_only(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);

        $burger = $f['products'][0];
        $drink = $f['products'][2];

        RestaurantMenuItem::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $drink->id)
            ->update(['requires_kitchen' => false]);

        $payload = $this->orderPayload($f, [
            ['product_id' => $burger->id, 'quantity' => 1],
            ['product_id' => $drink->id, 'quantity' => 2],
        ]);

        $payload['pos_action'] = 'bill_print';

        $response = $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload);

        $response->assertCreated()
            ->assertJsonPath('kitchen_dispatched', true);

        $order = Order::query()->findOrFail($response->json('order_id'));

        $this->assertSame(2, $order->items()->count());
        $this->assertNotNull($order->invoice);
        $this->assertEquals(50, $order->invoice->total_amount);
        $this->assertEquals(50, $order->invoice->paid_amount);
        $this->assertSame(1, $order->kitchenTickets()->count());

        $ticket = $order->kitchenTickets()->sole();

        $this->assertSame(1, $ticket->items()->count());
        $this->assertEquals(
            $burger->id,
            $ticket->items()->sole()->product_id
        );

        foreach ([
            [$burger->id, 39],
            [$drink->id, 38],
        ] as [$productId, $expected]) {
            $this->assertEquals($expected, Inventory::query()
                ->where('location_id', $f['branch']->id)
                ->where('product_id', $productId)->sole()->quantity);
        }

        parse_str(
            parse_url($response->json('combined_print_url'), PHP_URL_QUERY),
            $query
        );

        $this->assertSame('1', (string) ($query['kitchen'] ?? ''));
    }

    #[Test]
    public function pos_ready_pay_later_does_not_create_empty_kitchen_ticket(): void
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);

        $drink = $f['products'][2];

        RestaurantMenuItem::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $drink->id)
            ->update(['requires_kitchen' => false]);

        $payload = $this->orderPayload($f, [
            ['product_id' => $drink->id, 'quantity' => 1],
        ]);

        $payload['pos_action'] = 'kot_print';

        $response = $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'), $payload);

        $response->assertCreated()
            ->assertJsonPath('kitchen_dispatched', false)
            ->assertJsonPath('kitchen_print_url', null)
            ->assertJsonPath('thermal_kitchen_print_url', null);

        $order = Order::query()->findOrFail($response->json('order_id'));

        $this->assertSame(0, $order->kitchenTickets()->count());
        $this->assertNotNull($order->invoice);
        $this->assertEquals(20, $order->invoice->total_amount);
        $this->assertEquals(0, $order->invoice->paid_amount);

        $this->assertEquals(39, Inventory::query()
            ->where('location_id', $f['branch']->id)
            ->where('product_id', $drink->id)->sole()->quantity);
    }



    // TISH-COMPLIMENTARY-TEST-V29127403

    private function complimentaryPayload(array $f): array
    {
        $payload=$this->orderPayload($f,[
            [
                'product_id'=>$f['products'][0]->id,
                'quantity'=>2,
            ],
        ]);

        $payload['payment_arrangement']='complimentary';
        $payload['complimentary_reason']='Hospitality test';

        unset(
            $payload['payment_method_id'],
            $payload['paid_amount'],
            $payload['reference_number'],
            $payload['payment_received_confirmed'],
            $payload['split_payments']
        );

        return $payload;
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function complimentary_order_is_settled_without_collection(): void
    {
        $f=$this->fixture();

        $f['cashier']->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.complimentary.create','web'
            )
        );

        $payload=$this->complimentaryPayload($f);

        $response=$this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'),$payload)
            ->assertCreated();

        $order=\App\Models\Order::query()->sole();

        $this->assertSame(
            'complimentary',
            $order->getRawOriginal('payment_arrangement')
        );

        $this->assertEquals(20,$order->subtotal);
        $this->assertEquals(20,$order->discount_amount);
        $this->assertEquals(0,$order->total_amount);

        $this->assertEquals(
            0,$order->invoice->total_amount
        );

        $this->assertEquals(
            0,$order->invoice->paid_amount
        );

        $this->assertEquals(
            0,$order->invoice->remaining_amount
        );

        $this->assertSame(
            'confirmed',
            $order->getRawOriginal('status')
        );

        $this->assertSame(
            'paid',
            $order->getRawOriginal('payment_status')
        );

        $this->assertDatabaseCount('payments',0);
        $this->assertDatabaseCount('invoices',1);

        $this->assertEquals(
            38,
            \App\Models\Inventory::query()
                ->where('product_id',$f['products'][0]->id)
                ->sole()->quantity
        );

        $this->assertDatabaseMissing('sales_ledger_entries',[
            'invoice_id'=>$order->invoice->id,
            'entry_type'=>'sale',
        ]);

        $this->assertSame(
            'Hospitality test',
            data_get($order->public_order_meta,'complimentary.reason')
        );

        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'),$payload)
            ->assertCreated()
            ->assertJsonPath('order_id',$response->json('order_id'));

        $this->assertDatabaseCount('orders',1);
        $this->assertDatabaseCount('payments',0);
        $this->assertDatabaseCount('invoices',1);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function complimentary_order_requires_permission(): void
    {
        $f=$this->fixture();

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $this->complimentaryPayload($f)
            )
            ->assertUnprocessable();

        $this->assertDatabaseCount('orders',0);
        $this->assertDatabaseCount('payments',0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function complimentary_order_rejects_payment_method(): void
    {
        $f=$this->fixture();

        $f['cashier']->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.complimentary.create','web'
            )
        );

        $payload=$this->complimentaryPayload($f);

        $payload['payment_method_id']=$f['method']->id;

        $this->actingAs($f['cashier'])
            ->postJson(route('restaurant.pos.orders.store'),$payload)
            ->assertUnprocessable();

        $this->assertDatabaseCount('orders',0);
        $this->assertDatabaseCount('payments',0);
    }



    // TISH-COMPLIMENTARY-FINAL-TEST-V291274051

    #[\PHPUnit\Framework\Attributes\Test]
    public function complimentary_order_cannot_be_edited(): void
    {
        $f = $this->fixture();

        $f['cashier']->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.complimentary.create','web'
            )
        );

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $this->complimentaryPayload($f)
            )
            ->assertCreated();

        $order = \App\Models\Order::query()->sole();

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        app(\App\Services\Orders\OrderService::class)
            ->updateOrder(
                $order,
                ['payment_arrangement'=>'pay_now'],
                $f['cashier']
            );
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function complimentary_order_cancellation_has_no_financial_collection(): void
    {
        $f = $this->fixture();
        $this->grantConfirmedCancellation($f['cashier']);

        $f['cashier']->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.complimentary.create','web'
            )
        );

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $this->complimentaryPayload($f)
            )
            ->assertCreated();

        $order = \App\Models\Order::query()->sole();

        $invoiceId = $order->invoice->id;

        app(\App\Services\Orders\OrderService::class)
            ->cancelOrder(
                $order,
                'Cancelled hospitality test',
                $f['cashier']
            );

        $this->assertSame(
            'cancelled',
            $order->fresh()->getRawOriginal('status')
        );

        $this->assertDatabaseCount('payments',0);

        $this->assertDatabaseMissing('sales_ledger_entries',[
            'invoice_id'=>$invoiceId,
            'entry_type'=>'sale',
        ]);

        $this->assertDatabaseMissing('sales_ledger_entries',[
            'invoice_id'=>$invoiceId,
            'entry_type'=>'sale_cancellation',
        ]);
    }



    #[\PHPUnit\Framework\Attributes\Test]
    public function complimentary_order_supports_automatic_printing(): void
    {
        $f=$this->fixture();

        foreach ([
            'restaurant_pos.complimentary.create',
            'restaurant_pos.invoice.print',
            'restaurant_pos.invoice.combined_print',
            'restaurant_pos.kitchen.print',
        ] as $permission) {
            $f['cashier']->givePermissionTo(
                \Spatie\Permission\Models\Permission::findOrCreate(
                    $permission,'web'
                )
            );
        }

        $payload=$this->complimentaryPayload($f);

        $payload['pos_action']='bill_print';

        $response=$this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $payload
            )->assertCreated();

        $order=\App\Models\Order::query()->sole();

        $this->assertSame(
            'complimentary',
            $order->getRawOriginal('payment_arrangement')
        );

        $this->assertEquals(0,$order->invoice->total_amount);
        $this->assertEquals(0,$order->invoice->paid_amount);
        $this->assertEquals(0,$order->invoice->remaining_amount);

        $this->assertDatabaseCount('payments',0);
        $this->assertDatabaseCount('invoices',1);

        $printUrl=$response->json('combined_print_url')
            ?: $response->json('invoice_print_url');

        $this->assertNotEmpty(
            $printUrl,
            'Missing automatic print URL'
        );

        $this->get($printUrl)->assertOk();

        $this->assertDatabaseCount('orders',1);
        $this->assertDatabaseCount('payments',0);
    }



    // TISH-BATCH-TESTS-V73

    private function batchAppendFixture(): array
    {
        $f = $this->fixture();

        $this->kitchenFixture($f);

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate('orders.update', 'web')
        );

        config([
            'restaurant.pos_batch_append_enabled' => true
        ]);

        $table = RestaurantTable::query()->create([
            'location_id' => $f['branch']->id,
            'code' => 'BATCH-01',
            'name' => 'Batch test table',
            'capacity' => 4,
            'is_active' => true,
        ]);

        $payload = $this->orderPayload($f, [
            [
                'product_id' => $f['products'][0]->id,
                'quantity' => 1,
            ],
        ]);

        $payload['pos_action'] = 'kot_print';
        $payload['service_type'] = 'dine_in';
        $payload['restaurant_table_id'] = $table->id;
        $payload['guest_count'] = 2;

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $payload
            )
            ->assertCreated();

        $order = Order::query()->sole();

        $this->assertSame(
            'confirmed', $order->statusValue()
        );

        $this->assertEquals(10, $order->total_amount);
        $this->assertNotNull($order->invoice);

        $batch = [
            'batch_token' => (string) Str::uuid(),
            'expected_total' => 10,
            'items' => [
                [
                    'product_id' => $f['products'][1]->id,
                    'quantity' => 2,
                ],
                [
                    'product_id' => $f['products'][2]->id,
                    'quantity' => 1,
                ],
            ],
        ];

        return [$f, $order, $batch];
    }

    #[Test]
    public function pos_batch_success_and_replay(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $invoiceId = $order->invoice->id;
        $url = route(
            'restaurant.pos.orders.append-item', $order
        );

        $this->postJson($url, $batch)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->postJson($url, $batch)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $order = $order->fresh();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        $this->assertSame($invoiceId, $order->invoice->id);
        $this->assertEquals(60, $order->total_amount);
        $this->assertEquals(60, $order->invoice->total_amount);
        $this->assertSame(3, $order->items()->count());

        foreach ([39, 38, 39] as $i => $expected) {
            $this->assertEquals(
                $expected,
                Inventory::query()
                    ->where(
                        'product_id', $f['products'][$i]->id
                    )->sole()->quantity
            );
        }

        $this->assertSame(
            1, $order->kitchenTickets()->count()
        );

        $this->assertSame(
            3,
            $order->kitchenTickets()->first()
                ->items()->count()
        );

        $batch['items'][0]['quantity'] = 3;

        $this->postJson($url, $batch)
            ->assertUnprocessable();

        $this->assertEquals(
            60, $order->fresh()->total_amount
        );
    }

    #[Test]
    public function pos_batch_failure_rolls_back_all_lines(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $batch['items'][1]['product_id'] = 999999999;

        $this->postJson(
            route('restaurant.pos.orders.append-item', $order),
            $batch
        )->assertNotFound();

        $order = $order->fresh();

        $this->assertEquals(10, $order->total_amount);
        $this->assertEquals(10, $order->invoice->total_amount);
        $this->assertSame(1, $order->items()->count());

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        foreach ([39, 40, 40] as $i => $expected) {
            $this->assertEquals(
                $expected,
                Inventory::query()
                    ->where(
                        'product_id', $f['products'][$i]->id
                    )->sole()->quantity
            );
        }

        $this->assertSame(
            1,
            $order->kitchenTickets()->first()
                ->items()->count()
        );
    }

    #[Test]
    public function pos_batch_rejects_stale_total(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $batch['expected_total'] = 5;

        $this->postJson(
            route('restaurant.pos.orders.append-item', $order),
            $batch
        )->assertUnprocessable();

        $this->assertEquals(
            10, $order->fresh()->total_amount
        );

        $this->assertSame(
            1, $order->items()->count()
        );
    }

    #[Test]
    public function pos_batch_requires_update_permission(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $f['cashier']->revokePermissionTo('orders.update');

        $this->actingAs($f['cashier']->fresh())
            ->postJson(
                route('restaurant.pos.orders.append-item', $order),
                $batch
            )->assertForbidden();

        $this->assertEquals(
            10, $order->fresh()->total_amount
        );

        $this->assertSame(
            1, $order->items()->count()
        );
    }



    #[Test]
    public function pos_batch_preserves_partial_payment(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $f['method']->update(['type' => 'cash']);

        // TISH-BATCH-PAYMENT-V78

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate(
                'payments.record', 'web'
            )
        );

        $f['cashier']->refresh();


        $payment = app(
            \App\Services\Payments\PaymentService::class
        )->recordPayment([
            'order_type' => 'order',
            'order_id' => $order->id,
            'payment_method_id' => $f['method']->id,
            'amount' => 4,
        ], $f['cashier']);

        $order = $order->fresh();

        $this->assertEquals(
            4, $order->invoice->paid_amount
        );

        $invoiceId = $order->invoice->id;

        $url = route(
            'restaurant.pos.orders.append-item',
            $order
        );

        $this->postJson($url, $batch)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->postJson($url, $batch)
            ->assertOk();

        $order = $order->fresh();

        $this->assertSame(
            $invoiceId, $order->invoice->id
        );

        $this->assertEquals(60, $order->total_amount);
        $this->assertEquals(60, $order->invoice->total_amount);
        $this->assertEquals(4, $order->invoice->paid_amount);
        $this->assertEquals(56, $order->invoice->remaining_amount);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('orders', 1);

        $this->assertEquals(
            4, $payment->fresh()->amount
        );

        $this->assertSame(
            3, $order->items()->count()
        );

        $this->assertSame(
            'partially_paid',
            $order->payment_status?->value
                ?? (string) $order->payment_status
        );
    }

    #[Test]
    public function pos_batch_preserves_full_payment(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $f['method']->update(['type' => 'cash']);

        // TISH-BATCH-PAYMENT-V78

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate(
                'payments.record', 'web'
            )
        );

        $f['cashier']->refresh();


        $payment = app(
            \App\Services\Payments\PaymentService::class
        )->recordPayment([
            'order_type' => 'order',
            'order_id' => $order->id,
            'payment_method_id' => $f['method']->id,
            'amount' => 10,
        ], $f['cashier']);

        $order = $order->fresh();

        $this->assertEquals(
            10, $order->invoice->paid_amount
        );

        $this->assertEquals(
            0, $order->invoice->remaining_amount
        );

        $this->assertEquals(
            10, $order->invoice->total_amount
        );

        $this->assertSame(
            'paid',
            $order->payment_status?->value
                ?? (string) $order->payment_status
        );

        $invoiceId = $order->invoice->id;

        $url = route(
            'restaurant.pos.orders.append-item',
            $order
        );

        $this->postJson($url, $batch)
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->postJson($url, $batch)
            ->assertOk();

        $order = $order->fresh();

        $this->assertSame(
            $invoiceId, $order->invoice->id
        );

        $this->assertEquals(60, $order->total_amount);
        $this->assertEquals(60, $order->invoice->total_amount);
        $this->assertEquals(10, $order->invoice->paid_amount);
        $this->assertEquals(50, $order->invoice->remaining_amount);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('orders', 1);

        $this->assertEquals(
            10, $payment->fresh()->amount
        );

        $this->assertSame(
            3, $order->items()->count()
        );

        $this->assertSame(
            'partially_paid',
            $order->payment_status?->value
                ?? (string) $order->payment_status
        );
    }




    // TISH-RECOVERY-TESTS-V95

    #[Test]
    public function pos_batch_recovery_committed(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $url = route(
            'restaurant.pos.orders.append-item', $order
        );

        $statusUrl = $url . '?' . http_build_query([
            'batch_recovery' => 'status',
            'batch_token' => $batch['batch_token'],
        ]);

        $this->getJson($statusUrl)
            ->assertOk()
            ->assertJsonPath('state', 'unknown');

        $this->postJson($url, $batch)
            ->assertOk();

        $this->getJson($statusUrl)
            ->assertOk()
            ->assertJsonPath('state', 'committed');

        $this->postJson($url, [
            'batch_recovery' => 'cancel',
            'batch_token' => $batch['batch_token'],
        ])->assertOk()
            ->assertJsonPath('state', 'committed');

        $this->postJson($url, $batch)
            ->assertOk();

        $order = $order->fresh();

        $this->assertEquals(60, $order->total_amount);
        $this->assertEquals(60, $order->invoice->total_amount);
        $this->assertSame(3, $order->items()->count());

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        foreach ([39, 38, 39] as $i => $expected) {
            $this->assertEquals(
                $expected,
                Inventory::query()
                    ->where(
                        'product_id', $f['products'][$i]->id
                    )->sole()->quantity
            );
        }

        $this->assertSame(
            3,
            $order->kitchenTickets()->first()
                ->items()->count()
        );
    }

    #[Test]
    public function pos_batch_recovery_cancel_blocks_late_request(): void
    {
        [$f, $order, $batch] =
            $this->batchAppendFixture();

        $url = route(
            'restaurant.pos.orders.append-item', $order
        );

        $cancel = [
            'batch_recovery' => 'cancel',
            'batch_token' => $batch['batch_token'],
        ];

        $this->postJson($url, $cancel)
            ->assertOk()
            ->assertJsonPath('state', 'cancelled');

        $this->postJson($url, $cancel)
            ->assertOk()
            ->assertJsonPath('state', 'cancelled');

        $this->getJson(
            $url . '?' . http_build_query([
                'batch_recovery' => 'status',
                'batch_token' => $batch['batch_token'],
            ])
        )->assertOk()
            ->assertJsonPath('state', 'cancelled');

        $this->postJson($url, $batch)
            ->assertUnprocessable();

        $order = $order->fresh();

        $this->assertEquals(10, $order->total_amount);
        $this->assertEquals(10, $order->invoice->total_amount);
        $this->assertSame(1, $order->items()->count());

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        foreach ([39, 40, 40] as $i => $expected) {
            $this->assertEquals(
                $expected,
                Inventory::query()
                    ->where(
                        'product_id', $f['products'][$i]->id
                    )->sole()->quantity
            );
        }

        $this->assertSame(
            1,
            $order->kitchenTickets()->first()
                ->items()->count()
        );
    }


    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_existing_order_conversion_is_atomic(): void
    {
        [$f, $order] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.convert_order', 'web'
            )
        );

        $invoice = $order->invoice;
        $orderId = $order->id;
        $invoiceId = $invoice->id;
        $tableId = $order->restaurant_table_id;
        $sessionId = $order->restaurant_table_session_id;
        $invoiceNumber = $invoice->invoice_number;
        $orderNumber = $order->order_number;

        $this->assertEquals(0, $invoice->paid_amount);
        $this->assertEquals(10, $invoice->total_amount);
        $this->assertDatabaseCount('payments', 0);

        $stockBefore = \App\Models\Inventory::query()
            ->orderBy('id')->get()->toArray();

        $itemsBefore = $order->items()
            ->orderBy('id')->get();

        $token = (string) \Illuminate\Support\Str::uuid();

        $service = app(
            \App\Services\Restaurant\Hospitality\FullOrderHospitalityService::class
        );

        $event = $service->convert(
            $order,
            $actor,
            $token,
            'Approved hospitality integration test',
            1000
        );

        $order->refresh();
        $invoice->refresh();

        $this->assertSame($orderId, $order->id);
        $this->assertSame($invoiceId, $order->invoice->id);
        $this->assertSame($tableId, $order->restaurant_table_id);
        $this->assertSame($sessionId, $order->restaurant_table_session_id);
        $this->assertSame($orderNumber, $order->order_number);
        $this->assertSame($invoiceNumber, $invoice->invoice_number);

        $this->assertEquals(10, $order->subtotal);
        $this->assertEquals(10, $order->discount_amount);
        $this->assertEquals(0, $order->total_amount);

        $this->assertEquals(0, $invoice->total_amount);
        $this->assertEquals(0, $invoice->paid_amount);
        $this->assertEquals(0, $invoice->remaining_amount);

        $this->assertSame(
            'complimentary',
            $order->getRawOriginal('payment_arrangement')
        );

        $this->assertSame(
            'paid',
            $order->getRawOriginal('payment_status')
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        $this->assertSame(
            $stockBefore,
            \App\Models\Inventory::query()
                ->orderBy('id')->get()->toArray()
        );

        $itemsAfter = $order->items()
            ->orderBy('id')->get();

        $this->assertCount($itemsBefore->count(), $itemsAfter);

        foreach ($itemsBefore as $index => $item) {
            $this->assertSame(
                $item->id,
                $itemsAfter[$index]->id
            );

            $this->assertEquals(
                $item->quantity,
                $itemsAfter[$index]->quantity
            );

            $this->assertEquals(
                $item->unit_price,
                $itemsAfter[$index]->unit_price
            );
        }

        $this->assertDatabaseHas('pos_hospitality_events', [
            'operation_token' => $token,
            'order_id' => $orderId,
            'invoice_id' => $invoiceId,
            'mode' => 'convert_order',
            'gross_before_cents' => 1000,
            'gross_after_cents' => 1000,
            'hospitality_after_cents' => 1000,
            'net_before_cents' => 1000,
            'net_after_cents' => 0,
        ]);

        $replay = $service->convert(
            $order,
            $actor,
            $token,
            'Approved hospitality integration test',
            1000
        );

        $this->assertSame($event->id, $replay->id);

        $this->assertDatabaseCount(
            'pos_hospitality_events', 1
        );

        $this->assertDatabaseCount('payments', 0);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_existing_order_rejects_stale_total(): void
    {
        [$f, $order] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.convert_order', 'web'
            )
        );

        try {
            app(
                \App\Services\Restaurant\Hospitality\FullOrderHospitalityService::class
            )->convert(
                $order,
                $actor,
                (string) \Illuminate\Support\Str::uuid(),
                'Stale total integration test',
                999
            );

            $this->fail('Stale total must be rejected.');

        } catch (\Illuminate\Validation\ValidationException $e) {

            $this->assertArrayHasKey(
                'hospitality',
                $e->errors()
            );
        }

        $this->assertEquals(
            10, $order->fresh()->total_amount
        );

        $this->assertEquals(
            10, $order->fresh()->invoice->total_amount
        );

        $this->assertDatabaseCount(
            'pos_hospitality_events', 0
        );

        $this->assertDatabaseCount('payments', 0);
    }



    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_item_conversion_is_atomic(): void
    {
        [$f, $order, $batch] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.convert_item', 'web'
            )
        );

        app(\App\Services\Orders\OrderService::class)
            ->appendPosLine($order, [
                'product_id' => $f['products'][1]->id,
                'quantity' => 1,
                'expected_total' => 10,
                'append_token' =>
                    (string) \Illuminate\Support\Str::uuid(),
            ], $actor);

        $order->refresh();

        $this->assertEquals(25, $order->total_amount);

        $invoice = $order->invoice;

        $item = $order->items()
            ->where('product_id', $f['products'][1]->id)
            ->sole();

        $originalItem = $item->getAttributes();

        $stockBefore = \App\Models\Inventory::query()
            ->orderBy('id')->get()->toArray();

        $ticketsBefore = \Illuminate\Support\Facades\DB
            ::table('kitchen_tickets')
            ->orderBy('id')->get()->toArray();

        $ticketItemsBefore = \Illuminate\Support\Facades\DB
            ::table('kitchen_ticket_items')
            ->orderBy('id')->get()->toArray();

        $invoiceId = $invoice->id;
        $tableId = $order->restaurant_table_id;
        $sessionId = $order->restaurant_table_session_id;

        $token = (string) \Illuminate\Support\Str::uuid();

        $service = app(
            \App\Services\Restaurant\Hospitality\ItemHospitalityService::class
        );

        $event = $service->convert(
            $order,
            $actor,
            $item->id,
            $token,
            'Approved item hospitality test',
            2500
        );

        $order->refresh();
        $invoice->refresh();
        $item->refresh();

        $this->assertTrue($item->is_complimentary);

        $this->assertEquals(15, $item->unit_price);
        $this->assertEquals(15, $item->discount_amount);
        $this->assertEquals(0, $item->line_total);
        $this->assertEquals(1, $item->quantity);

        $this->assertEquals(10, $order->total_amount);
        $this->assertEquals(10, $invoice->total_amount);
        $this->assertEquals(10, $invoice->remaining_amount);
        $this->assertEquals(0, $invoice->paid_amount);

        $this->assertSame($invoiceId, $order->invoice->id);
        $this->assertSame($tableId, $order->restaurant_table_id);
        $this->assertSame(
            $sessionId,
            $order->restaurant_table_session_id
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoiceId,
            'order_item_id' => $item->id,
            'is_complimentary' => true,
            'discount_amount' => 15,
            'line_total' => 0,
        ]);

        $this->assertSame(
            $stockBefore,
            \App\Models\Inventory::query()
                ->orderBy('id')->get()->toArray()
        );

        $this->assertEquals(
            $ticketsBefore,
            \Illuminate\Support\Facades\DB
                ::table('kitchen_tickets')
                ->orderBy('id')->get()->toArray()
        );

        $this->assertEquals(
            $ticketItemsBefore,
            \Illuminate\Support\Facades\DB
                ::table('kitchen_ticket_items')
                ->orderBy('id')->get()->toArray()
        );

        $this->assertEquals(
            $originalItem['cost_total_snapshot'] ?? null,
            $item->cost_total_snapshot
        );

        if ($item->cost_snapshotted_at) {
            $this->assertEquals(
                0,
                $item->net_revenue_snapshot
            );

            $this->assertEquals(
                -(float) $item->cost_total_snapshot,
                $item->gross_profit_snapshot
            );
        }

        $this->assertDatabaseHas('pos_hospitality_events', [
            'operation_token' => $token,
            'order_id' => $order->id,
            'invoice_id' => $invoiceId,
            'order_item_id' => $item->id,
            'mode' => 'convert_item',
            'gross_before_cents' => 2500,
            'gross_after_cents' => 2500,
            'hospitality_after_cents' => 1500,
            'net_before_cents' => 2500,
            'net_after_cents' => 1000,
        ]);

        $this->assertDatabaseHas('sales_ledger_entries', [
            'invoice_id' => $invoiceId,
            'entry_type' => 'sale_cancellation',
            'amount' => 15,
        ]);

        $ledgerCount = \App\Models\SalesLedgerEntry::query()
            ->where('invoice_id', $invoiceId)->count();

        $replay = $service->convert(
            $order,
            $actor,
            $item->id,
            $token,
            'Approved item hospitality test',
            2500
        );

        $this->assertSame($event->id, $replay->id);

        $this->assertDatabaseCount(
            'pos_hospitality_events', 1
        );

        $this->assertEquals(
            $ledgerCount,
            \App\Models\SalesLedgerEntry::query()
                ->where('invoice_id', $invoiceId)->count()
        );

        $this->assertEquals(
            10,
            $order->fresh()->total_amount
        );
    }



    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_append_item_is_atomic(): void
    {

        \App\Models\Module::query()->updateOrCreate(
            ['code' => 'costing'],
            [
                'name' => 'Costing',
                'type' => 'optional',
                'is_active' => true,
            ]
        );

        app(\App\Services\ModuleService::class)
            ->invalidate();

        $this->assertTrue(
            app(\App\Services\Finance\CostingService::class)
                ->enabled(),
            'Costing must be enabled for this integration test.'
        );

        [$f, $order, $batch] = $this->batchAppendFixture();


        $this->assertTrue(
            app(\App\Services\Finance\CostingService::class)
                ->enabled(),
            'Costing must remain enabled after fixture creation.'
        );

        $actor = $f['cashier'];

        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.append_item', 'web'
            )
        );

        $invoiceId = $order->invoice->id;
        $orderId = $order->id;
        $tableId = $order->restaurant_table_id;
        $sessionId = $order->restaurant_table_session_id;

        $this->assertEquals(10, $order->total_amount);
        $this->assertEquals(1, $order->items()->count());

        $line = [
            'product_id' => $f['products'][1]->id,
            'quantity' => 1,
        ];

        $token = (string) \Illuminate\Support\Str::uuid();

        $service = app(
            \App\Services\Restaurant\Hospitality\AppendHospitalityService::class
        );

        $event = $service->append(
            $order,
            $actor,
            $line,
            $token,
            'Approved complimentary append test',
            1000
        );

        $order->refresh();
        $invoice = $order->invoice;

        $item = $order->items()
            ->where('product_id', $line['product_id'])
            ->sole();

        $this->assertEquals(2, $order->items()->count());

        $this->assertTrue($item->is_complimentary);
        $this->assertEquals(15, $item->unit_price);
        $this->assertEquals(15, $item->discount_amount);
        $this->assertEquals(0, $item->line_total);
        $this->assertEquals(1, $item->quantity);

        $this->assertEquals(10, $order->total_amount);
        $this->assertEquals(10, $invoice->total_amount);
        $this->assertEquals(10, $invoice->remaining_amount);
        $this->assertEquals(0, $invoice->paid_amount);

        $this->assertSame($orderId, $order->id);
        $this->assertSame($invoiceId, $invoice->id);
        $this->assertSame($tableId, $order->restaurant_table_id);
        $this->assertSame(
            $sessionId,
            $order->restaurant_table_session_id
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoiceId,
            'order_item_id' => $item->id,
            'is_complimentary' => true,
            'discount_amount' => 15,
            'line_total' => 0,
        ]);

        $this->assertDatabaseHas('kitchen_ticket_items', [
            'order_item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->assertEquals(
            1,
            \Illuminate\Support\Facades\DB
                ::table('kitchen_ticket_items')
                ->where('order_item_id', $item->id)
                ->count()
        );


        $this->assertNotNull($item->cost_snapshotted_at);

        $this->assertEquals(
            4,
            $item->unit_cost_snapshot
        );

        $this->assertEquals(
            4,
            $item->cost_total_snapshot
        );

        $this->assertSame(
            'inventory_consumption',
            $item->cost_source
        );

        $this->assertEquals(
            -4,
            $item->gross_profit_snapshot
        );

        $this->assertEquals(
            39,
            \App\Models\Inventory::query()
                ->where('location_id', $order->location_id)
                ->where('product_id', $item->product_id)
                ->sole()->quantity
        );



        $this->assertGreaterThan(
            0,
            (float) $item->cost_total_snapshot
        );

        $this->assertEquals(
            0,
            $item->net_revenue_snapshot
        );

        $this->assertEquals(
            -(float) $item->cost_total_snapshot,
            $item->gross_profit_snapshot
        );

        $this->assertDatabaseHas('pos_hospitality_events', [
            'operation_token' => $token,
            'order_id' => $orderId,
            'invoice_id' => $invoiceId,
            'order_item_id' => $item->id,
            'mode' => 'append_item',
            'gross_before_cents' => 1000,
            'gross_after_cents' => 2500,
            'hospitality_before_cents' => 0,
            'hospitality_after_cents' => 1500,
            'net_before_cents' => 1000,
            'net_after_cents' => 1000,
        ]);

        $ledger = \App\Models\SalesLedgerEntry::query()
            ->where('invoice_id', $invoiceId);

        $sales = (float) (clone $ledger)
            ->where('entry_type', 'sale')
            ->sum('amount');

        $cancellations = (float) (clone $ledger)
            ->where('entry_type', 'sale_cancellation')
            ->sum('amount');

        $this->assertEquals(
            10,
            $sales - $cancellations
        );

        $stockAfter = \App\Models\Inventory::query()
            ->orderBy('id')->get()->toArray();

        $ledgerCount = (clone $ledger)->count();

        $replay = $service->append(
            $order,
            $actor,
            $line,
            $token,
            'Approved complimentary append test',
            1000
        );

        $this->assertSame($event->id, $replay->id);

        $this->assertEquals(
            2,
            $order->items()->count()
        );

        $this->assertDatabaseCount(
            'pos_hospitality_events', 1
        );

        $this->assertSame(
            $stockAfter,
            \App\Models\Inventory::query()
                ->orderBy('id')->get()->toArray()
        );

        $this->assertEquals(
            $ledgerCount,
            (clone $ledger)->count()
        );

        $this->assertEquals(
            1,
            \Illuminate\Support\Facades\DB
                ::table('kitchen_ticket_items')
                ->where('order_item_id', $item->id)
                ->count()
        );

        $this->assertEquals(
            10,
            $order->fresh()->total_amount
        );
    }



    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_append_security_and_rollback(): void
    {
        [$f, $order, $batch] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $service = app(
            \App\Services\Restaurant\Hospitality\AppendHospitalityService::class
        );

        $permission =
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.append_item',
                'web'
            );

        $actor->revokePermissionTo($permission);

        $actor->refresh();

        $this->assertFalse(
            $actor->can('restaurant_pos.hospitality.append_item')
        );

        $line = [
            'product_id' => $f['products'][1]->id,
            'quantity' => 1,
        ];

        $snapshot = function () use ($order): array {
            $db = \Illuminate\Support\Facades\DB::class;

            $result = [];

            foreach ([
                'orders',
                'order_items',
                'invoices',
                'invoice_items',
                'inventories',
                'order_inventory_consumptions',
                'kitchen_tickets',
                'kitchen_ticket_items',
                'payments',
                'sales_ledger_entries',
                'pos_hospitality_events',
            ] as $table) {
                $result[$table] = $db::table($table)
                    ->orderBy('id')
                    ->get()
                    ->map(fn ($row) => (array) $row)
                    ->all();
            }

            return $result;
        };

        $before = $snapshot();

        // Unauthorized actor.
        try {
            $service->append(
                $order,
                $actor,
                $line,
                (string) \Illuminate\Support\Str::uuid(),
                'Unauthorized hospitality attempt',
                1000
            );

            $this->fail('Unauthorized hospitality accepted.');

        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertSame($before, $snapshot());

        $actor->givePermissionTo($permission);
        $actor->refresh();

        // Stale invoice total.
        try {
            $service->append(
                $order,
                $actor,
                $line,
                (string) \Illuminate\Support\Str::uuid(),
                'Stale invoice test',
                999
            );

            $this->fail('Stale invoice accepted.');

        } catch (
            \Illuminate\Validation\ValidationException $e
        ) {
            $this->assertTrue(true);
        }

        $this->assertSame($before, $snapshot());


        // Force a late failure after stock, kitchen and
        // invoice mutations, but before hospitality commit.

        $dispatcher = \App\Models\PosHospitalityEvent
            ::getEventDispatcher();

        $isolatedDispatcher = clone $dispatcher;

        $failureReached = false;

        $isolatedDispatcher->listen(
            'eloquent.creating: '
                . \App\Models\PosHospitalityEvent::class,
            function () use (&$failureReached) {
                $failureReached = true;

                throw new \RuntimeException(
                    'HOSPITALITY_FORCED_ROLLBACK'
                );
            }
        );

        \App\Models\PosHospitalityEvent
            ::setEventDispatcher($isolatedDispatcher);

        $rollbackToken =
            (string) \Illuminate\Support\Str::uuid();

        try {
            $service->append(
                $order,
                $actor,
                $line,
                $rollbackToken,
                'Forced late rollback test',
                1000
            );

            $this->fail(
                'Forced rollback did not occur.'
            );

        } catch (\RuntimeException $e) {
            $this->assertSame(
                'HOSPITALITY_FORCED_ROLLBACK',
                $e->getMessage()
            );
        } finally {
            \App\Models\PosHospitalityEvent
                ::setEventDispatcher($dispatcher);
        }

        $this->assertTrue($failureReached);

        $this->assertSame(
            $before,
            $snapshot(),
            'Late failure must roll back all database mutations.'
        );

        $this->assertDatabaseMissing(
            'pos_hospitality_events',
            ['operation_token' => $rollbackToken]
        );

        $order->refresh();

        // Valid operation.
        $token = (string) \Illuminate\Support\Str::uuid();

        $event = $service->append(
            $order,
            $actor,
            $line,
            $token,
            'Approved hospitality security test',
            1000
        );

        $this->assertNotNull($event->id);

        $after = $snapshot();

        // Reuse token with different quantity.
        try {
            $service->append(
                $order->fresh(),
                $actor,
                [
                    'product_id' => $line['product_id'],
                    'quantity' => 2,
                ],
                $token,
                'Approved hospitality security test',
                1000
            );

            $this->fail('Modified replay accepted.');

        } catch (
            \Illuminate\Validation\ValidationException $e
        ) {
            $this->assertTrue(true);
        }

        $this->assertSame($after, $snapshot());

        $this->assertDatabaseCount(
            'pos_hospitality_events', 1
        );

        $this->assertEquals(
            10,
            $order->fresh()->total_amount
        );
    }



    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_http_endpoint_is_secure(): void
    {
        [$f, $order, $batch] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $permission =
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.append_item', 'web'
            );

        $actor->revokePermissionTo($permission);
        $actor->refresh();

        $url = route(
            'restaurant.pos.orders.hospitality',
            $order
        );

        $payload = [
            'mode' => 'append_item',
            'operation_token' =>
                (string) \Illuminate\Support\Str::uuid(),
            'reason' => 'Approved HTTP hospitality test',
            'expected_total_cents' => 1000,
            'item' => [
                'product_id' => $f['products'][1]->id,
                'quantity' => 1,
            ],
        ];

        $this->actingAs($actor)
            ->postJson($url, $payload)
            ->assertForbidden();

        $this->assertDatabaseCount(
            'pos_hospitality_events', 0
        );

        $actor->givePermissionTo($permission);
        $actor->refresh();

        $this->actingAs($actor)
            ->postJson($url, array_replace(
                $payload,
                ['expected_total_cents' => 999]
            ))
            ->assertUnprocessable();

        $this->postJson($url, array_replace(
            $payload,
            ['reason' => '']
        ))->assertUnprocessable();

        $this->assertDatabaseCount(
            'pos_hospitality_events', 0
        );

        $response = $this->postJson($url, $payload)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('mode', 'append_item')
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('invoice_id', $order->invoice->id)
            ->assertJsonPath('total_cents', 1000)
            ->assertJsonPath('due_cents', 1000)
            ->assertJsonPath('paid_cents', 0)
            ->assertJsonPath('hospitality_cents', 1500);

        $eventId = $response->json('event_id');

        $this->postJson($url, $payload)
            ->assertOk()
            ->assertJsonPath('event_id', $eventId);

        $this->assertDatabaseCount(
            'pos_hospitality_events', 1
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        $this->assertSame(
            2,
            $order->items()->count()
        );

        $this->assertSame(
            1,
            $order->items()
                ->where('is_complimentary', true)
                ->count()
        );
    }




    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_mixed_order_conversion_is_atomic(): void
    {
        [$f, $order] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.append_item',
                'web'
            )
        );
        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.convert_order',
                'web'
            )
        );

        $invoiceId = $order->invoice->id;
        $tableId = $order->restaurant_table_id;
        $sessionId = $order->restaurant_table_session_id;

        $append = app(
            \App\Services\Restaurant\Hospitality\AppendHospitalityService::class
        );

        $first = $append->append(
            $order,
            $actor,
            [
                'product_id' => $f['products'][1]->id,
                'quantity' => 1,
                'modifiers' => [],
            ],
            (string) \Illuminate\Support\Str::uuid(),
            'Approved complimentary product',
            1000
        );

        $order->refresh();

        $this->assertEquals(10, $order->total_amount);

        $this->assertEquals(
            1500,
            $first->hospitality_after_cents
        );

        $stockBefore = \App\Models\Inventory::query()
            ->orderBy('id')->get()->toArray();

        $itemsBefore = $order->items()
            ->orderBy('id')->get()->toArray();

        $kitchenBefore = \Illuminate\Support\Facades\DB::table(
            'kitchen_ticket_items'
        )->orderBy('id')->get()->toArray();

        $service = app(
            \App\Services\Restaurant\Hospitality\FullOrderHospitalityService::class
        );

        $token = (string) \Illuminate\Support\Str::uuid();

        $event = $service->convert(
            $order,
            $actor,
            $token,
            'Approved complete hospitality',
            1000
        );

        $order->refresh();
        $invoice = $order->invoice;

        $this->assertEquals(2500, $event->gross_before_cents);
        $this->assertEquals(2500, $event->gross_after_cents);
        $this->assertEquals(1500, $event->hospitality_before_cents);
        $this->assertEquals(2500, $event->hospitality_after_cents);
        $this->assertEquals(1000, $event->net_before_cents);
        $this->assertEquals(0, $event->net_after_cents);

        $this->assertEquals(10, $order->subtotal);
        $this->assertEquals(10, $order->discount_amount);
        $this->assertEquals(0, $order->total_amount);

        $this->assertEquals(0, $invoice->total_amount);
        $this->assertEquals(0, $invoice->paid_amount);
        $this->assertEquals(0, $invoice->remaining_amount);

        $this->assertSame($invoiceId, $invoice->id);
        $this->assertSame($tableId, $order->restaurant_table_id);
        $this->assertSame($sessionId, $order->restaurant_table_session_id);

        $this->assertSame(
            'complimentary',
            $order->getRawOriginal('payment_arrangement')
        );

        $this->assertSame(
            'paid',
            $order->getRawOriginal('payment_status')
        );

        $this->assertEquals(
            $itemsBefore,
            $order->items()->orderBy('id')->get()->toArray()
        );

        $this->assertEquals(
            $stockBefore,
            \App\Models\Inventory::query()
                ->orderBy('id')->get()->toArray()
        );

        $this->assertEquals(
            $kitchenBefore,
            \Illuminate\Support\Facades\DB::table(
                'kitchen_ticket_items'
            )->orderBy('id')->get()->toArray()
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('pos_hospitality_events', 2);

        $replay = $service->convert(
            $order,
            $actor,
            $token,
            'Approved complete hospitality',
            1000
        );

        $this->assertSame($event->id, $replay->id);

        $this->assertDatabaseCount('pos_hospitality_events', 2);
    }



    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_reports_and_receipts_are_consistent(): void
    {
        [$f, $order] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        foreach ([
            'restaurant_pos.hospitality.append_item',
            'restaurant_pos.hospitality.convert_order',
            'restaurant_pos.orders.recent',
            'restaurant_pos.orders.details',
            'restaurant_pos.invoice.print',
            'orders.view',
        ] as $permission) {
            $actor->givePermissionTo(
                \Spatie\Permission\Models\Permission::findOrCreate(
                    $permission, 'web'
                )
            );
        }

        $this->actingAs($actor);

        $invoiceId = $order->invoice->id;

        $params = [
            'location_id' => $f['branch']->id,
            'from' => \Carbon\CarbonImmutable::now(
                'Asia/Gaza'
            )->toDateString(),
            'to' => \Carbon\CarbonImmutable::now(
                'Asia/Gaza'
            )->toDateString(),
        ];

        $reportUrl = route(
            'restaurant.pos.report-center',
            $params
        );

        $historyUrl = static function (string $mode)
            use ($params): string {

            return route(
                'restaurant.pos.order-center',
                $params + ['hospitality' => $mode]
            );
        };

        $printUrl = route(
            'restaurant.pos.orders.invoice-print',
            $order
        );

        // Baseline: ordinary unpaid account.

        $baseline = $this->get($reportUrl)
            ->assertOk()
            ->viewData('summary');

        $this->assertEquals(10, $baseline['order_value']);
        $this->assertEquals(0, $baseline['hospitality_value']);
        $this->assertEquals(0, $baseline['hospitality_count']);

        // Append one complimentary product.

        app(
            \App\Services\Restaurant\Hospitality\AppendHospitalityService::class
        )->append(
            $order,
            $actor,
            [
                'product_id' => $f['products'][1]->id,
                'quantity' => 1,
                'modifiers' => [],
            ],
            (string) \Illuminate\Support\Str::uuid(),
            'Approved complimentary product',
            1000
        );

        $order->refresh();

        $partial = $this->get($reportUrl)
            ->assertOk()
            ->viewData('summary');

        $this->assertEquals(1, $partial['approved_count']);
        $this->assertEquals(10, $partial['order_value']);
        $this->assertEquals(15, $partial['hospitality_value']);
        $this->assertEquals(1, $partial['hospitality_count']);
        $this->assertEquals(1, $partial['partial_hospitality_count']);
        $this->assertEquals(15, $partial['partial_hospitality_value']);
        $this->assertEquals(0, $partial['full_hospitality_count']);
        $this->assertEquals(0, $partial['full_hospitality_value']);
        $this->assertEquals(0, $partial['ordinary_discounts']);

        $partialHistory = $this->get($historyUrl('partial'))
            ->assertOk()
            ->viewData('orders');

        $this->assertEquals(1, $partialHistory->total());

        $this->assertEquals(
            $order->id,
            $partialHistory->first()->id
        );

        $this->assertEquals(
            15,
            $partialHistory->first()->hospitality_line_value
        );

        $this->assertEquals(
            0,
            $this->get($historyUrl('full'))
                ->assertOk()
                ->viewData('orders')
                ->total()
        );

        $this->assertEquals(
            1,
            $this->get($historyUrl('any'))
                ->assertOk()
                ->viewData('orders')
                ->total()
        );

        $this->get($printUrl)
            ->assertOk()
            ->assertSee('ضيافة / Complimentary')
            ->assertSee('قيمة الضيافة')
            ->assertSee('15.00');

        $this->assertEquals(
            10,
            $order->invoice->remaining_amount
        );

        $this->assertDatabaseCount('payments', 0);

        // Convert the mixed account to full hospitality.

        app(
            \App\Services\Restaurant\Hospitality\FullOrderHospitalityService::class
        )->convert(
            $order,
            $actor,
            (string) \Illuminate\Support\Str::uuid(),
            'Approved complete hospitality',
            1000
        );

        $order->refresh();

        $full = $this->get($reportUrl)
            ->assertOk()
            ->viewData('summary');

        $this->assertEquals(1, $full['approved_count']);
        $this->assertEquals(0, $full['order_value']);
        $this->assertEquals(25, $full['hospitality_value']);
        $this->assertEquals(1, $full['hospitality_count']);
        $this->assertEquals(1, $full['full_hospitality_count']);
        $this->assertEquals(25, $full['full_hospitality_value']);
        $this->assertEquals(0, $full['partial_hospitality_count']);
        $this->assertEquals(0, $full['partial_hospitality_value']);
        $this->assertEquals(0, $full['ordinary_discounts']);

        foreach ([
            'any' => 1,
            'full' => 1,
            'partial' => 0,
        ] as $mode => $count) {

            $history = $this->get($historyUrl($mode))
                ->assertOk()
                ->viewData('orders');

            $this->assertEquals(
                $count,
                $history->total()
            );
        }

        $this->get($printUrl)
            ->assertOk()
            ->assertSee('ضيافة / Complimentary')
            ->assertSee('قيمة الضيافة')
            ->assertSee('25.00')
            ->assertSee('المبلغ المحصل');

        $this->assertEquals(
            $invoiceId,
            $order->invoice->id
        );

        $this->assertEquals(0, $order->invoice->total_amount);
        $this->assertEquals(0, $order->invoice->paid_amount);
        $this->assertEquals(0, $order->invoice->remaining_amount);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('pos_hospitality_events', 2);
    }




    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_stale_order_update_is_rejected(): void
    {
        [$f, $order] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $actor->givePermissionTo(
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.convert_order',
                'web'
            )
        );

        $staleOrder = \App\Models\Order::query()
            ->findOrFail($order->id);

        $originalArrangement =
            $staleOrder->getRawOriginal('payment_arrangement');

        $originalInvoiceId = $order->invoice->id;

        $originalItems = $staleOrder->items()
            ->orderBy('id')->get()->toArray();

        app(
            \App\Services\Restaurant\Hospitality\FullOrderHospitalityService::class
        )->convert(
            $order,
            $actor,
            (string) \Illuminate\Support\Str::uuid(),
            'Approved full hospitality',
            1000
        );

        $this->assertSame(
            'complimentary',
            $order->fresh()->getRawOriginal('payment_arrangement')
        );

        $this->assertSame(
            $originalArrangement,
            $staleOrder->getRawOriginal('payment_arrangement')
        );

        try {

            app(
                \App\Services\Orders\OrderService::class
            )->updateOrder(
                $staleOrder,
                [
                    'customer_id' => $staleOrder->customer_id,
                    'payment_arrangement' => $originalArrangement,
                    'notes' => 'Stale cashier update',
                    'items' => [],
                ],
                $actor
            );

            $this->fail(
                'A stale update modified a complimentary order.'
            );

        } catch (
            \Illuminate\Validation\ValidationException $e
        ) {

            $this->assertArrayHasKey(
                'payment_arrangement',
                $e->errors()
            );
        }

        $order->refresh();

        $this->assertSame(
            'complimentary',
            $order->getRawOriginal('payment_arrangement')
        );

        $this->assertEquals(0, $order->total_amount);

        $this->assertEquals(
            $originalInvoiceId,
            $order->invoice->id
        );

        $this->assertEquals(0, $order->invoice->total_amount);
        $this->assertEquals(0, $order->invoice->paid_amount);
        $this->assertEquals(0, $order->invoice->remaining_amount);

        $this->assertEquals(
            $originalItems,
            $order->items()->orderBy('id')->get()->toArray()
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('pos_hospitality_events', 1);
    }




    #[\PHPUnit\Framework\Attributes\Test]
    public function hospitality_recovery_is_atomic(): void
    {
        [$f, $order] = $this->batchAppendFixture();

        $actor = $f['cashier'];

        $permission =
            \Spatie\Permission\Models\Permission::findOrCreate(
                'restaurant_pos.hospitality.append_item',
                'web'
            );

        $actor->revokePermissionTo($permission);
        $actor->refresh();

        $url = route(
            'restaurant.pos.orders.hospitality-recovery',
            $order
        );

        $apply = route(
            'restaurant.pos.orders.hospitality',
            $order
        );

        $token = (string) \Illuminate\Support\Str::uuid();

        $payload = [
            'mode' => 'append_item',
            'operation_token' => $token,
            'reason' => 'Hospitality recovery test',
            'expected_total_cents' => 1000,
            'item' => [
                'product_id' => $f['products'][1]->id,
                'quantity' => 1,
            ],
        ];

        $statusUrl = $url . '?' . http_build_query([
            'operation_token' => $token,
            'action' => 'status',
        ]);

        $this->actingAs($actor)
            ->getJson($statusUrl)
            ->assertForbidden();

        $this->postJson($url, [
            'operation_token' => $token,
            'action' => 'cancel',
        ])->assertForbidden();

        $actor->givePermissionTo($permission);
        $actor->refresh();

        $this->actingAs($actor)
            ->getJson($statusUrl)
            ->assertOk()
            ->assertJsonPath('state', 'not_found');

        $this->assertDatabaseCount(
            'pos_hospitality_cancellations', 0
        );

        $this->getJson($url . '?' . http_build_query([
            'operation_token' => $token,
            'action' => 'cancel',
        ]))->assertStatus(405);

        $this->postJson($url, [
            'operation_token' => $token,
            'action' => 'status',
        ])->assertStatus(405);

        $this->postJson($url, [
            'operation_token' => $token,
            'action' => 'cancel',
        ])->assertOk()
          ->assertJsonPath('state', 'cancelled');

        $this->postJson($url, [
            'operation_token' => $token,
            'action' => 'cancel',
        ])->assertOk()
          ->assertJsonPath('state', 'cancelled');

        $this->getJson($statusUrl)
            ->assertOk()
            ->assertJsonPath('state', 'cancelled');

        // Simulate a delayed request after cancellation.

        $this->postJson($apply, $payload)
            ->assertUnprocessable();

        $this->assertDatabaseCount(
            'pos_hospitality_events', 0
        );

        $this->assertDatabaseCount(
            'pos_hospitality_cancellations', 1
        );

        $this->assertSame(1, $order->items()->count());
        $this->assertEquals(10, $order->fresh()->total_amount);

        // A new token may be executed normally.

        $newToken = (string) \Illuminate\Support\Str::uuid();

        $payload['operation_token'] = $newToken;

        $response = $this->postJson($apply, $payload)
            ->assertOk();

        $eventId = $response->json('event_id');

        // Cancellation must never reverse a committed event.

        $this->postJson($url, [
            'operation_token' => $newToken,
            'action' => 'cancel',
        ])->assertOk()
          ->assertJsonPath('state', 'committed')
          ->assertJsonPath('event_id', $eventId)
          ->assertJsonPath('mode', 'append_item');

        $this->getJson($url . '?' . http_build_query([
            'operation_token' => $newToken,
            'action' => 'status',
        ]))->assertOk()
          ->assertJsonPath('state', 'committed')
          ->assertJsonPath('event_id', $eventId);

        $this->postJson($apply, $payload)
            ->assertOk()
            ->assertJsonPath('event_id', $eventId);

        $this->assertDatabaseCount(
            'pos_hospitality_events', 1
        );

        $this->assertDatabaseCount(
            'pos_hospitality_cancellations', 1
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 0);

        $this->assertSame(2, $order->items()->count());
        $this->assertEquals(10, $order->fresh()->total_amount);
        $this->assertEquals(
            10,
            $order->fresh()->invoice->remaining_amount
        );
    }



    #[Test]
    public function pos_payment_confirmation_policy_is_atomic(): void
    {
        $f = $this->fixture();

        foreach (['electronic_wallet', 'bank_transfer'] as $type) {

            $f['method']->update([
                'type' => $type,
                'requires_reference' => false,
                'requires_verification' => false,
            ]);

            foreach ([null, '', '   '] as $reference) {

                $payload = $this->orderPayload($f, [
                    [
                        'product_id' => $f['products'][0]->id,
                        'quantity' => 1,
                    ],
                ]);

                $payload['reference_number'] = $reference;
                unset($payload['payment_received_confirmed']);

                $this->actingAs($f['cashier'])
                    ->postJson(
                        route('restaurant.pos.orders.store'),
                        $payload
                    )
                    ->assertUnprocessable()
                    ->assertJsonValidationErrors('payment_received_confirmed');

                $this->assertDatabaseCount('orders', 0);
                $this->assertDatabaseCount('invoices', 0);
                $this->assertDatabaseCount('payments', 0);

                $this->assertEquals(
                    40,
                    Inventory::query()
                        ->where(
                            'product_id',
                            $f['products'][0]->id
                        )
                        ->sole()->quantity
                );
            }
        }

        $f['method']->update([
            'type' => 'electronic_wallet',
        ]);

        $payload = $this->orderPayload($f, [
            [
                'product_id' => $f['products'][0]->id,
                'quantity' => 1,
            ],
        ]);

        $this->actingAs($f['cashier'])
            ->postJson(
                route('restaurant.pos.orders.store'),
                $payload
            )
            ->assertCreated();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 1);
    }

    #[Test]
    public function pos_split_wallet_confirmation_alone_is_enough(): void
    {
        $f = $this->fixture();
        $payload = $this->mixedPayload($f);
        unset($payload['split_payments'][1]['reference_number']);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)->assertCreated();
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('payments', ['amount' => 6, 'sender_name' => null, 'reference_number' => null]);
    }

    #[Test]
    public function pos_split_bank_sender_is_independent_of_invoice_customer(): void
    {
        $f = $this->fixture();
        $f['method']->update(['type' => 'bank_transfer', 'requires_verification' => true]);
        $customer = \App\Models\Customer::query()->create(['name' => 'أحمد', 'phone' => '0599000111',
            'scope' => 'branch', 'location_id' => $f['branch']->id]);
        $payload = $this->mixedPayload($f);
        $payload['customer_id'] = $customer->id;
        unset($payload['split_payments'][1]['reference_number']);
        $payload['split_payments'][1]['sender_name'] = 'خالد';
        $payload['split_payments'][0]['sender_name'] = 'ignored';
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'), $payload)->assertCreated();
        $order = Order::query()->sole();
        $this->assertEquals($customer->id, $order->customer_id);
        $this->assertEquals($customer->id, $order->invoice->customer_id);
        $this->assertSame('أحمد', $customer->fresh()->name);
        $this->assertDatabaseHas('payments', ['amount' => 6, 'sender_name' => 'خالد', 'reference_number' => null]);
        $this->assertDatabaseHas('payments', ['amount' => 4, 'sender_name' => null]);
    }

    // TISH-FINANCIAL-REGRESSION-V16

    #[Test]
    public function pos_refund_requires_authorized_disbursement_account(): void
    {
        $f = $this->fixture();

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate('payments.refund', 'web')
        );

        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [
                [
                    'product_id' => $f['products'][0]->id,
                    'quantity' => 1,
                ],
            ])
        )->assertCreated();

        $payment = Payment::query()->sole();

        $account = \App\Models\LocationPaymentAccount::query()->create([
            'location_id' => $f['branch']->id,
            'payment_method_id' => $f['method']->id,
            'name' => 'Restricted refund account',
            'account_holder_name' => 'Test restaurant',
            'account_number' => 'TEST-RESTRICTED-ACCOUNT',
            'is_active' => true,
            'can_disburse' => false,
            'is_customer_visible' => false,
        ]);

        $payload = [
            'amount' => 4,
            'payment_method_id' => $f['method']->id,
            'reason' => 'Disbursement authorization test',
            'request_token' => (string) Str::uuid(),
        ];

        $this->postJson(
            route('payments.refund', $payment),
            $payload
        )->assertUnprocessable()
            ->assertJsonValidationErrors('source_payment_account_id');

        $payload['source_payment_account_id'] = $account->id;

        $this->postJson(
            route('payments.refund', $payment),
            $payload
        )->assertUnprocessable()
            ->assertJsonValidationErrors('source_payment_account_id');

        $account->update([
            'can_disburse' => true,
            'is_active' => false,
        ]);

        $this->postJson(
            route('payments.refund', $payment),
            $payload
        )->assertUnprocessable()
            ->assertJsonValidationErrors('source_payment_account_id');

        $this->assertDatabaseCount('refunds', 0);
        $this->assertEquals(10, $payment->fresh()->amount);
        $this->assertEquals(
            10,
            Order::query()->sole()->invoice->paid_amount
        );

        $account->update(['is_active' => true]);

        $this->post(
            route('payments.refund', $payment),
            $payload
        )->assertRedirect()->assertSessionHasNoErrors();

        $this->post(
            route('payments.refund', $payment),
            $payload
        )->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('refunds', 1);

        $refund = $payment->refunds()->sole();

        $this->assertEquals(4, $refund->amount);

        $this->assertEquals(
            $account->id,
            $refund->source_payment_account_id
        );

        $this->assertEquals(10, $payment->fresh()->amount);

        $this->assertEquals(
            6,
            Order::query()->sole()->invoice->paid_amount
        );
    }

    #[Test]
    public function pos_existing_order_collection_requires_financial_permission(): void
    {
        $f = $this->fixture();

        $this->kitchenFixture($f);

        $f['method']->update(['type' => 'cash']);

        $payload = $this->orderPayload($f, [
            [
                'product_id' => $f['products'][0]->id,
                'quantity' => 1,
            ],
        ]);

        $payload['pos_action'] = 'kot_print';

        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $payload
        )->assertCreated();

        $order = Order::query()->sole();

        $service = app(
            \App\Services\Payments\PaymentService::class
        );

        $data = [
            'order_type' => 'order',
            'order_id' => $order->id,
            'payment_method_id' => $f['method']->id,
            'amount' => 4,
        ];

        $this->assertFalse(
            $f['cashier']->can('payments.record')
        );

        try {
            $service->recordPayment($data, $f['cashier']);

            $this->fail(
                'Collection without permission must be forbidden.'
            );

        } catch (
            \Symfony\Component\HttpKernel\Exception\HttpException $e
        ) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertDatabaseCount('payments', 0);

        $this->assertEquals(
            0,
            $order->fresh()->invoice->paid_amount
        );

        $f['cashier']->givePermissionTo(
            Permission::findOrCreate('payments.record', 'web')
        );

        $payment = $service->recordPayment(
            $data,
            $f['cashier']
        );

        $this->assertEquals(4, $payment->amount);

        $this->assertDatabaseCount('payments', 1);

        $this->assertEquals(
            4,
            $order->fresh()->invoice->paid_amount
        );

        $this->assertEquals(
            6,
            $order->fresh()->invoice->remaining_amount
        );
    }



    // TISH-POS-POLICY-REGRESSION-V18

    #[Test]
    public function pos_negative_stock_policy_preserves_financial_integrity(): void
    {
        $f = $this->fixture(1);

        $product = $f['products'][0];

        $this->assertTrue(
            \App\Support\TishPosNegativeStock::product(
                $product, 0
            )
        );

        $this->actingAs($f['cashier'])->postJson(
            route('restaurant.pos.orders.store'),
            $this->orderPayload($f, [
                [
                    'product_id' => $product->id,
                    'quantity' => 4,
                ],
            ])
        )->assertCreated();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('payments', 1);

        $order = Order::query()->sole();

        $this->assertEquals(40, $order->total_amount);
        $this->assertEquals(40, $order->invoice->total_amount);
        $this->assertEquals(40, $order->invoice->paid_amount);
        $this->assertEquals(0, $order->invoice->remaining_amount);

        $this->assertEquals(
            -3,
            Inventory::query()
                ->where('location_id', $f['branch']->id)
                ->where('product_id', $product->id)
                ->sole()->quantity
        );
    }

    #[Test]
    public function pos_negative_stock_excludes_tracked_and_reserved_products(): void
    {
        $f = $this->fixture(1);

        $product = $f['products'][0];

        $this->assertTrue(
            \App\Support\TishPosNegativeStock::product($product, 0)
        );

        $this->assertFalse(
            \App\Support\TishPosNegativeStock::product($product, 1)
        );

        $product->forceFill([
            'tracks_batch' => true,
            'tracks_expiry' => false,
        ]);

        $this->assertFalse(
            \App\Support\TishPosNegativeStock::product($product, 0)
        );

        $product->forceFill([
            'tracks_batch' => false,
            'tracks_expiry' => true,
        ]);

        $this->assertFalse(
            \App\Support\TishPosNegativeStock::product($product, 0)
        );

        $product->forceFill([
            'tracks_batch' => false,
            'tracks_expiry' => false,
            'is_active' => false,
        ]);

        $this->assertFalse(
            \App\Support\TishPosNegativeStock::product($product, 0)
        );
    }


    private function mixedCollectionFixture(): array
    {
        $f = $this->fixture();
        $this->kitchenFixture($f);
        $f['products'][0]->update(['base_selling_price' => 56]);
        $f['method']->update(['type' => 'bank_transfer']);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('payments.record', 'web'));
        $account = \App\Models\LocationPaymentAccount::create([
            'location_id' => $f['branch']->id, 'payment_method_id' => $f['method']->id,
            'name' => 'Test bank', 'is_active' => true,
        ]);
        $orderData = $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]]);
        $this->actingAs($f['cashier'])->postJson(route('restaurant.pos.orders.store'),
            ['pos_action' => 'kot_print'] + $orderData)->assertCreated();
        $order = Order::query()->sole();
        $this->assertEquals(56, $order->total_amount);
        $cash = $this->collectionPayload($f, $order, 50, 56);
        $mixed = [
            'cash_method_id' => $cash['payment_method_id'],
            'cash_received' => 100, 'change_returned' => 50, 'transfer_amount' => 6,
            'payment_method_id' => $f['method']->id, 'location_payment_account_id' => $account->id,
            'reference_number' => 'TEST-123', 'payment_received_confirmed' => true,
            'location_id' => $f['branch']->id, 'expected_remaining' => 56,
            'request_token' => (string) Str::uuid(),
        ];

        return [$f, $order, route('restaurant.pos.orders.collect-transfer', $order), $mixed];
    }

    #[Test]
    public function pos_mixed_collection_records_net_cash_and_bank_once(): void
    {
        [$f, $order, $url, $mixed] = $this->mixedCollectionFixture();
        unset($mixed['reference_number']);
        $mixed['sender_name'] = 'سامي';
        $this->getJson($url.'?location_id='.$mixed['location_id'])->assertOk()->assertJsonPath('can_split', true);
        foreach ([false, true] as $replay) {
            $this->postJson($url, $mixed)->assertOk()->assertJsonPath('replayed', $replay)
                ->assertJsonPath('balance.remaining', 0)->assertJsonPath('balance.paid', 56);
        }
        $this->postJson($url, ['cash_received' => 101, 'change_returned' => 51] + $mixed)
            ->assertUnprocessable()->assertJsonValidationErrors('request_token');
        $this->postJson($url, ['request_token' => (string) Str::uuid()] + $mixed)
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => 50,
            'payment_method_id' => $mixed['cash_method_id'], 'location_payment_account_id' => null, 'reference_number' => null]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => 6,
            'payment_method_id' => $mixed['payment_method_id'], 'location_payment_account_id' => $mixed['location_payment_account_id'],
            'reference_number' => null, 'sender_name' => 'سامي']);
        $this->postJson($url, ['sender_name' => 'علي'] + $mixed)
            ->assertUnprocessable()->assertJsonValidationErrors('request_token');
        $this->assertEquals(56, $order->fresh()->invoice->paid_amount);
    }

    #[Test]
    public function pos_mixed_collection_rejects_mismatch_invalid_methods_and_missing_permission(): void
    {
        [$f, $order, $url, $mixed] = $this->mixedCollectionFixture();
        foreach ([
            ['transfer_amount' => 14], ['transfer_amount' => 5.99], ['change_returned' => 100],
            ['cash_received' => '100.005'], ['cash_method_id' => $mixed['payment_method_id']],
            ['payment_method_id' => $mixed['cash_method_id']], ['location_payment_account_id' => 99999],
            ['payment_received_confirmed' => false], ['sender_name' => str_repeat('x', 151)], ['request_token' => null],
            ['amount' => 6],
        ] as $invalid) {
            $this->postJson($url, $invalid + $mixed)->assertUnprocessable();
        }
        $f['cashier']->revokePermissionTo('restaurant_pos.payments.split');
        $this->actingAs($f['cashier']->fresh())->postJson($url, $mixed)->assertForbidden();
        $this->assertDatabaseCount('payments', 0);
        $this->assertEquals(0, $order->fresh()->invoice->paid_amount);
    }

    #[Test]
    public function pos_mixed_collection_uses_remaining_balance_and_rolls_back_both_on_failure(): void
    {
        [$f, $order, $url, $mixed] = $this->mixedCollectionFixture();
        $this->postJson($url, $this->collectionPayload($f, $order, 1.25, 56))->assertOk();
        $this->postJson($url, $mixed)->assertUnprocessable()->assertJsonValidationErrors('amount');
        unset($mixed['reference_number']);
        $mixed['expected_remaining'] = 54.75;
        $mixed['transfer_amount'] = 4.75;
        $fail = true;
        \Illuminate\Support\Facades\Event::listen('eloquent.creating: '.Payment::class,
            function (Payment $payment) use (&$fail, $mixed) {
                if ($fail && (int) $payment->payment_method_id === $mixed['payment_method_id']) {
                    $fail = false;
                    throw \Illuminate\Validation\ValidationException::withMessages(['bank' => 'Test failure']);
                }
            });
        $this->postJson($url, $mixed)->assertUnprocessable()->assertJsonValidationErrors('bank');
        $this->assertDatabaseCount('payments', 1);
        $this->assertEquals(1.25, $order->fresh()->invoice->paid_amount);
        $this->postJson($url, $mixed)->assertOk()->assertJsonPath('balance.remaining', 0);
        $this->assertDatabaseCount('payments', 3);
        $this->assertEquals(56, $order->fresh()->invoice->paid_amount);
    }

    private function collectionPayload(array $f, Order $order, float $amount, float $remaining): array
    {
        $cash = PaymentMethod::query()->firstOrCreate(['code' => 'cash-collection-test'], [
            'name' => 'Cash', 'name_ar' => 'نقد', 'type' => 'cash',
            'is_active' => true, 'requires_verification' => false,
        ]);

        return [
            'location_id' => $f['branch']->id,
            'payment_method_id' => $cash->id,
            'amount' => $amount,
            'expected_remaining' => $remaining,
            'request_token' => (string) Str::uuid(),
            'payment_received_confirmed' => 1,
        ];
    }

    #[Test]
    public function pos_collection_recovery_never_records_the_same_payment_twice(): void
    {
        [$f, $order] = $this->batchAppendFixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('payments.record', 'web'));
        $url = route('restaurant.pos.orders.collect-transfer', $order);
        $state = fn () => [
            \App\Models\Payment::query()->orderBy('id')->get()->toArray(),
            $order->fresh()->invoice->only(['paid_amount', 'remaining_amount', 'total_amount']),
            \Illuminate\Support\Facades\DB::table('accounting_journals')->orderBy('id')->get()->toArray(),
            \Illuminate\Support\Facades\DB::table('accounting_journal_lines')->count(),
        ];

        // Partial collection whose answer is lost, then recovered.
        $payload = $this->collectionPayload($f, $order, 4, 10);
        $first = $this->actingAs($f['cashier'])->postJson($url, $payload)
            ->assertOk()->assertJsonPath('replayed', false)
            ->assertJsonPath('balance.remaining', 6);
        $this->assertDatabaseCount('payments', 1);
        $saved = $state();

        foreach (range(1, 3) as $retry) {
            $this->postJson($url, $payload)->assertOk()
                ->assertJsonPath('replayed', true)
                ->assertJsonPath('payment_id', $first->json('payment_id'))
                ->assertJsonPath('balance.remaining', 6);
        }
        $this->assertEquals($saved, $state());

        // The token cannot carry another amount, nor another cashier.
        $this->postJson($url, ['amount' => 5] + $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('request_token');
        $other = User::factory()->create();
        $other->employee->locations()->attach($f['branch']->id, ['is_primary' => true]);
        $other->syncPermissions($f['cashier']->getAllPermissions());
        $this->actingAs($other)->postJson($url, $payload)->assertForbidden();
        $this->assertEquals($saved, $state());

        // A new token with an outdated balance is a duplicate in disguise.
        $this->actingAs($f['cashier'])
            ->postJson($url, ['request_token' => (string) Str::uuid()] + $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertEquals($saved, $state());

        // The rest is collected once and the account closes exactly.
        $rest = $this->collectionPayload($f, $order, 6, 6);
        $this->postJson($url, $rest)->assertOk()->assertJsonPath('balance.remaining', 0);
        $this->postJson($url, $rest)->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('payments', 2);
        $this->assertEquals(10, $order->fresh()->invoice->paid_amount);
        $this->assertEquals(0, $order->fresh()->invoice->remaining_amount);
    }

    #[Test]
    public function pos_transfer_reference_rule_matches_between_checkout_page_and_server(): void
    {
        $f = $this->fixture();
        $payload = $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]]);

        $page = $this->actingAs($f['cashier'])
            ->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id]))->assertOk()->getContent();
        // The page has no visible field for the number of a single payment and
        // sends it empty, so the server must accept exactly that request.
        $this->assertStringContainsString('<input type="hidden" name="reference_number" value="">', $page);
        $this->assertStringNotContainsString('id="rbReferenceNumber"', $page);

        $this->postJson(route('restaurant.pos.orders.store'), ['reference_number' => ''] + $payload)->assertCreated();
        $this->assertNull(\App\Models\Payment::query()->sole()->reference_number);
        // A number that is sent anyway is still recorded.
        $second = $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]]);
        $this->postJson(route('restaurant.pos.orders.store'), $second)->assertCreated();
        $this->assertDatabaseHas('payments', ['reference_number' => $second['reference_number']]);
    }

    #[Test]
    public function pos_kitchen_prints_only_the_added_items_after_an_edit(): void
    {
        [$f, $order] = $this->batchAppendFixture();
        $f['cashier']->givePermissionTo(Permission::findOrCreate('orders.view', 'web'));
        [$old, $added] = [$f['products'][0]->name, $f['products'][1]->name];
        // The saved order can be reopened for editing from the cashier's own list.
        $this->actingAs($f['cashier'])->get(route('restaurant.pos.index', ['location_id' => $f['branch']->id, 'recent_orders_only' => 1]))
            ->assertOk()->assertSee('data-unified-edit-url="'.route('restaurant.pos.orders.unified-edit.snapshot', $order).'"', false);
        $snapshot = $this->actingAs($f['cashier'])
            ->getJson(route('restaurant.pos.orders.unified-edit.snapshot', $order))->assertOk()->json('snapshot');
        $token = (string) Str::uuid();
        $this->postJson(route('restaurant.pos.orders.unified-edit.save', $order), [
            'revision' => $snapshot['revision'], 'token' => $token, 'reason' => 'الزبون أضاف صنفًا',
            'append_items' => [['product_id' => $f['products'][1]->id, 'quantity' => 2]],
        ])->assertOk()->assertJsonCount(1, 'appended_item_ids');

        $names = function (array $query) use ($order): array {
            $html = $this->get(route('restaurant.pos.orders.kitchen-print', ['order' => $order] + $query))
                ->assertOk()->getContent();
            preg_match_all('/<strong class="kitchen-name[^>]*>\s*(.*?)\s*<\/strong>/s', $html, $rows);

            return $rows[1];
        };

        foreach (['80', '58'] as $width) {
            $this->assertSame([$added], $names(['format' => 'thermal', 'width' => $width, 'addition_token' => $token]));
        }
        // Without the thermal layout the token must still never print everything.
        $this->assertSame([$added], $names(['addition_token' => $token]));
        // The invoice prints twice, the kitchen ticket once.
        $kitchen = $this->get(route('restaurant.pos.orders.kitchen-print', ['order' => $order, 'format' => 'thermal']))->getContent();
        $this->assertSame([1, 0], [substr_count($kitchen, 'data-document="kitchen"'), substr_count($kitchen, 'data-document="invoice"')]);
        foreach (['invoice.print', 'kitchen.print', 'invoice.combined_print'] as $name) {
            $f['cashier']->givePermissionTo(Permission::findOrCreate('restaurant_pos.'.$name, 'web'));
        }
        $both = $this->actingAs($f['cashier']->fresh())->get(route('restaurant.pos.orders.invoice-print',
            ['order' => $order, 'format' => 'thermal', 'kitchen' => 1]))->assertOk()->getContent();
        $this->assertSame([1, 2], [substr_count($both, 'data-document="kitchen"'), substr_count($both, 'data-document="invoice"')]);
        // A deliberate full reprint is unchanged.
        $this->assertEqualsCanonicalizing([$old, $added], $names(['format' => 'thermal']));

        $print = fn (string $value) => $this->get(route('restaurant.pos.orders.kitchen-print',
            ['order' => $order, 'format' => 'thermal', 'addition_token' => $value]));
        $print('not-a-token')->assertUnprocessable();
        $print((string) Str::uuid())->assertNotFound();

        $names(['addition_token' => $token.','.$token]);
        $print($token.','.Str::uuid())->assertNotFound();
        $print($token.',x')->assertUnprocessable();

        // Two edits saved before printing share one ticket; nothing is left out.
        $snapshot = $this->getJson(route('restaurant.pos.orders.unified-edit.snapshot', $order))->json('snapshot');
        $second = (string) Str::uuid();
        $this->postJson(route('restaurant.pos.orders.unified-edit.save', $order), [
            'revision' => $snapshot['revision'], 'token' => $second, 'reason' => 'الزبون أضاف صنفًا آخر',
            'append_items' => [['product_id' => $f['products'][0]->id, 'quantity' => 1]],
        ])->assertOk();
        $this->assertSame([$old], $names(['addition_token' => $second]));
        $this->assertEqualsCanonicalizing([$added, $old], $names(['addition_token' => $token.','.$second]));

        // Another cashier cannot print from someone else's edit.
        $other = User::factory()->create();
        $other->employee->locations()->attach($f['branch']->id, ['is_primary' => true]);
        $other->syncPermissions([...$f['cashier']->getAllPermissions(), Permission::findOrCreate('invoices.view', 'web')]);
        $this->actingAs($other);
        $print($token)->assertForbidden();
        $this->actingAs($f['cashier']);

        // An edit that added nothing has no additions ticket to print.
        $this->grantConfirmedCancellation($f['cashier']);
        $f['cashier']->givePermissionTo(Permission::findOrCreate('restaurant_pos.kitchen.cancel_line', 'web'));
        $snapshot = $this->getJson(route('restaurant.pos.orders.unified-edit.snapshot', $order))->json('snapshot');
        $line = collect($snapshot['items'])->firstWhere('product_id', $f['products'][1]->id);
        $reduced = (string) Str::uuid();
        $this->postJson(route('restaurant.pos.orders.unified-edit.save', $order), [
            'revision' => $snapshot['revision'], 'token' => $reduced, 'reason' => 'الزبون خفّض الكمية',
            'reduce_items' => [['order_item_id' => $line['order_item_id'], 'quantity' => 1]],
        ])->assertOk()->assertJsonCount(0, 'appended_item_ids');
        $print($reduced)->assertUnprocessable();
    }

    #[Test]
    public function pos_saved_order_is_reopened_only_for_a_cashier_who_may_edit_it(): void
    {
        $f = $this->fixture();
        $sell = fn (User $cashier) => $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'),
            ['pos_request_token' => (string) Str::uuid()]
            + $this->orderPayload($f, [['product_id' => $f['products'][0]->id, 'quantity' => 1]]))->assertCreated();

        $f['cashier']->syncPermissions($f['cashier']->getAllPermissions()
            ->reject(fn ($permission) => $permission->name === 'orders.update'));
        $f['cashier'] = $f['cashier']->fresh();
        $denied = $sell($f['cashier'])->assertJsonPath('unified_edit_url', null);
        $this->getJson(route('restaurant.pos.orders.unified-edit.snapshot', $denied->json('order_id')))->assertForbidden();

        foreach (['orders.view', 'orders.update', 'restaurant_pos.orders.details', 'restaurant_pos.drafts.update'] as $name) {
            $f['cashier']->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $f['cashier'] = $f['cashier']->fresh();
        $allowed = $sell($f['cashier']);
        $this->assertNotNull($allowed->json('unified_edit_url'));
        $this->getJson($allowed->json('unified_edit_url'))->assertOk();
    }
}
