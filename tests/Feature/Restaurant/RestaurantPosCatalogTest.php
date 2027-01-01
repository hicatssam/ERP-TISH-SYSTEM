<?php

namespace Tests\Feature\Restaurant;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Inventory;
use App\Models\KitchenStation;
use App\Models\Module;
use App\Models\LocationPaymentMethod;
use App\Models\PaymentMethod;
use App\Models\SalesChannel;
use App\Models\Order;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductModifierGroup;
use App\Models\ProductVariant;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RestaurantPosCatalogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function popular_catalog_ranks_recent_completed_branch_units_and_excludes_unavailable_and_other_orders(): void
    {
        $branch = $this->branch('POPULAR-A');
        $other = $this->branch('POPULAR-B');
        $cashier = $this->cashier($branch);
        $category = $this->category();
        $first = $this->product($category, 'POPULAR-FIRST');
        $second = $this->product($category, 'POPULAR-SECOND');
        $stopped = $this->product($category, 'POPULAR-STOPPED');
        $unsold = $this->product($category, 'POPULAR-UNSOLD');

        foreach ([$second, $first, $stopped, $unsold] as $i => $product) {
            $this->onMenu($branch, $product, $i + 1);
            $this->atBranch($branch, $product, $product->id !== $stopped->id);
        }

        $makeOrder = function (string $number, Location $location, string $status, int $days, array $lines) use ($cashier): Order {
            $order = Order::query()->create([
                'order_number' => $number,
                'location_id' => $location->id,
                'order_source' => 'restaurant_pos',
                'restaurant_service_type' => 'takeaway',
                'status' => $status,
                'payment_arrangement' => 'pay_on_pickup',
                'created_by' => $cashier->id,
                'completed_at' => now()->subDays($days),
            ]);
            foreach ($lines as [$product, $quantity]) {
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => 10,
                    'line_total' => $quantity * 10,
                ]);
            }
            return $order;
        };

        $makeOrder('POPULAR-LOCAL', $branch, 'completed', 1, [[$first, 8], [$second, 2], [$stopped, 50]]);
        $makeOrder('POPULAR-LOCAL-2', $branch, 'completed', 3, [[$second, 3]]);
        $makeOrder('POPULAR-CANCEL', $branch, 'cancelled', 1, [[$second, 100]]);
        $makeOrder('POPULAR-DRAFT', $branch, 'draft', 1, [[$second, 100]]);
        $makeOrder('POPULAR-OLD', $branch, 'completed', 31, [[$second, 100]]);
        $makeOrder('POPULAR-OTHER', $other, 'completed', 1, [[$second, 100]]);
        $makeOrder('POPULAR-DELETED', $branch, 'completed', 1, [[$second, 100]])->delete();

        $url = route('restaurant.pos.catalog', ['location_id' => $branch->id, 'popular' => 1]);
        $this->actingAs($cashier)->getJson($url)->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('products.0.id', $first->id)
            ->assertJsonPath('products.1.id', $second->id);

        $this->getJson(route('restaurant.pos.catalog', [
            'location_id' => $branch->id, 'popular' => 1, 'q' => 'POPULAR-SECOND',
        ]))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('products.0.id', $second->id);

        $this->getJson(route('restaurant.pos.catalog', [
            'location_id' => $branch->id,
        ]))->assertOk()->assertJsonPath('total', 3)->assertJsonPath('products.0.id', $second->id);
    }

    #[Test]
    public function manager_can_stop_and_restore_branch_menu_with_reason_and_mandatory_audit(): void
    {
        $branch = $this->branch('MANAGER-AV');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.availability.manage', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_menu.manage', 'web'));
        $product = $this->product($this->category(), 'BREAD-SHORTAGE');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        $endpoint = route('restaurant.pos.menu-availability.set');

        $this->actingAs($cashier)->getJson(route('restaurant.pos.menu-availability', [
            'location_id' => $branch->id, 'q' => 'BREAD-SHORTAGE',
        ]))->assertOk()->assertJsonPath('products.0.available', true);

        $this->postJson($endpoint, [
            'location_id' => $branch->id, 'product_id' => $product->id,
            'is_available' => false, 'reason' => 'نفاد خبز البرغر في المطبخ',
        ])->assertOk()->assertJsonPath('is_available', false);

        $this->assertDatabaseHas('location_products', [
            'location_id' => $branch->id, 'product_id' => $product->id, 'is_available' => 0,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'restaurant.pos.menu_availability_changed', 'record_type' => 'location_products',
        ]);
        $this->getJson(route('restaurant.pos.cart-availability', [
            'location_id' => $branch->id, 'ids' => [$product->id],
        ]))->assertOk()->assertJsonPath('unavailable_ids.0', $product->id);

        // An identical replay does not create another audit change.
        $this->postJson($endpoint, [
            'location_id' => $branch->id, 'product_id' => $product->id,
            'is_available' => false, 'reason' => 'نفاد خبز البرغر في المطبخ',
        ])->assertOk();
        $this->assertDatabaseCount('activity_logs', 1);

        $this->postJson($endpoint, [
            'location_id' => $branch->id, 'product_id' => $product->id,
            'is_available' => true, 'reason' => 'وصل الخبز إلى المطبخ مجددًا',
        ])->assertOk()->assertJsonPath('is_available', true);
        $this->assertDatabaseCount('activity_logs', 2);
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function the_menu_management_link_follows_the_menu_control_permission(): void
    {
        $branch = $this->branch('MENU-LINK');
        $user = $this->cashier($branch);
        foreach (['restaurant_pos.use', 'restaurant_menu.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $pos = route('restaurant.pos.index', ['location_id' => $branch->id]);

        $this->actingAs($user->fresh())->get($pos)->assertOk()
            ->assertDontSee('id="tishPosMenuManage"', false)->assertDontSee('id="rbManageAvailabilityBtn"', false);

        $user->givePermissionTo(Permission::findOrCreate('restaurant_pos.availability.manage', 'web'));
        $this->actingAs($user->fresh())->get($pos)->assertOk()
            ->assertSee('id="tishPosMenuManage"', false)->assertSee('id="rbManageAvailabilityBtn"', false);
    }

    #[Test]
    public function cashier_with_only_the_pos_permission_controls_selling_and_the_customer_menu(): void
    {
        $branch = $this->branch('POS-MENU');
        $cashier = $this->cashier($branch);
        foreach (['use', 'availability.manage'] as $action) {
            $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.'.$action, 'web'));
        }
        $product = $this->product($this->category(), 'POS-MENU-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        $item = \App\Models\RestaurantMenuItem::query()->where('product_id', $product->id)->firstOrFail();
        $item->update(['show_in_qr' => true, 'show_in_pos' => true]);
        $this->assertFalse($cashier->can('restaurant_menu.manage'));

        $this->actingAs($cashier)->get(route('restaurant.pos.index', ['location_id' => $branch->id]))->assertOk()
            ->assertSee('id="rbManageAvailabilityBtn"', false)->assertSee('id="rbMenuAvailabilityModal"', false);

        $send = fn (array $change) => $this->postJson(route('restaurant.pos.menu-availability.set'),
            ['location_id' => $branch->id, 'product_id' => $product->id] + $change);
        $list = fn () => $this->getJson(route('restaurant.pos.menu-availability', ['location_id' => $branch->id]))->assertOk();

        // Hidden from the customers alone: the cashier still sells it, and can bring it back.
        $send(['show_in_menu' => false])->assertOk();
        $this->assertFalse($item->fresh()->show_in_qr);
        $this->assertTrue($item->fresh()->show_in_pos);
        $list()->assertJsonPath('products.0.in_menu', false)->assertJsonPath('products.0.available', true);
        $this->getJson(route('restaurant.pos.cart-availability', ['location_id' => $branch->id, 'ids' => [$product->id]]))
            ->assertOk()->assertJsonCount(0, 'unavailable_ids');
        $send(['show_in_menu' => true])->assertOk();
        $this->assertTrue($item->fresh()->show_in_qr);
        $this->assertDatabaseCount('activity_logs', 2);
        $this->assertDatabaseHas('activity_logs', ['action' => 'restaurant.pos.menu_visibility_changed', 'user_id' => $cashier->id]);

        // One change at a time, and nothing without a change.
        $send(['show_in_menu' => false, 'is_available' => false])->assertStatus(422);
        $send([])->assertStatus(422);

        // Sold through the menu only: hiding it there would leave it nowhere.
        $item->update(['show_in_pos' => false]);
        $list()->assertJsonPath('products.0.can_hide', false);
        $send(['show_in_menu' => false])->assertNotFound();
        $send(['is_available' => false])->assertOk();

        // Taken off both screens by the manager: not the cashier's to bring back.
        $item->update(['show_in_qr' => false]);
        $list()->assertJsonCount(0, 'products');
        $send(['is_available' => true])->assertNotFound();
        $other = $this->branch('POS-MENU-OTHER');
        $this->postJson(route('restaurant.pos.menu-availability.set'), ['location_id' => $other->id, 'product_id' => $product->id, 'is_available' => true])->assertForbidden();
    }

    #[Test]
    public function cashier_without_menu_manage_cannot_change_availability(): void
    {
        $branch = $this->branch('CASHIER-AV');
        $cashier = $this->cashier($branch);
        $product = $this->product($this->category(), 'NO-AUTH-AV');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        $this->actingAs($cashier)->postJson(route('restaurant.pos.menu-availability.set'), [
            'location_id' => $branch->id, 'product_id' => $product->id,
            'is_available' => false, 'reason' => 'غير مصرح لهذا المستخدم',
        ])->assertForbidden();
        $this->assertDatabaseHas('location_products', [
            'location_id' => $branch->id, 'product_id' => $product->id, 'is_available' => 1,
        ]);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    #[Test]
    public function cart_availability_checks_live_branch_menu_without_creating_orders(): void
    {
        $branch = $this->branch('AVAILCHECK');
        $cashier = $this->cashier($branch);
        $category = $this->category();
        $available = $this->product($category, 'AVAIL-YES');
        $unavailable = $this->product($category, 'AVAIL-NO');
        $this->onMenu($branch, $available, 1);
        $this->onMenu($branch, $unavailable, 2);
        $this->atBranch($branch, $available, true);
        $this->atBranch($branch, $unavailable, false);

        $this->actingAs($cashier)->getJson(route('restaurant.pos.cart-availability', [
            'location_id' => $branch->id,
            'ids' => [$available->id, $unavailable->id],
        ]))->assertOk()
            ->assertJsonPath('available_ids.0', $available->id)
            ->assertJsonPath('unavailable_ids.0', $unavailable->id);

        $this->assertDatabaseCount('orders', 0);
        $this->actingAs($cashier)->getJson(route('restaurant.pos.cart-availability', [
            'location_id' => $branch->id,
            'ids' => [$available->id, $available->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors('ids.1');
    }

    #[Test]
    public function receipt_search_only_returns_authorized_invoiced_restaurant_orders(): void
    {
        $branch = $this->branch('RECEIPTBR');
        $cashier = $this->cashier($branch);

        $this->actingAs($cashier)->getJson(route(
            'restaurant.pos.receipt-search',
            ['location_id' => $branch->id]
        ))->assertForbidden();

        $cashier->givePermissionTo(Permission::findOrCreate(
            'restaurant_pos.receipts.search', 'web'
        ));


        $this->actingAs($cashier)->getJson(route('restaurant.pos.receipt-search', [
            'location_id' => $branch->id, 'q' => 'nonexistent',
        ]))->assertOk()->assertJsonCount(0, 'orders');

        $this->actingAs($cashier)->getJson(route('restaurant.pos.receipt-search', [
            'location_id' => $branch->id, 'q' => str_repeat('x', 151),
        ]))->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    #[Test]
    public function catalog_serves_uploaded_images_and_falls_back_to_product_when_menu_image_is_missing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/cake.png', 'product image');
        Storage::disk('public')->put('restaurant-menu/menu.png', 'menu image');

        $branch = $this->branch('IMAGE');
        $cashier = $this->cashier($branch);
        $product = $this->product($this->category(), 'IMAGE-CAKE', [
            'image' => 'storage/products/cake.png',
        ]);
        $this->onMenu($branch, $product, 1, ['image' => 'restaurant-menu/missing.png']);
        $this->atBranch($branch, $product, true);

        $productUrl = route('customer-menu.assets.show', ['path' => 'products/cake.png'], false);
        $menuUrl = route('customer-menu.assets.show', ['path' => 'restaurant-menu/menu.png'], false);
        $this->actingAs($cashier)->getJson(route('restaurant.pos.catalog'))
            ->assertOk()->assertJsonPath('products.0.image', $productUrl);
        $this->assertSame('product image', $this->get($productUrl)->assertOk()->streamedContent());

        $product->restaurantMenuItems()->first()->update(['image' => 'storage/restaurant-menu/menu.png']);
        $this->getJson(route('restaurant.pos.catalog'))
            ->assertOk()->assertJsonPath('products.0.image', $menuUrl);
        $this->assertSame('menu image', $this->get($menuUrl)->assertOk()->streamedContent());
    }

    #[Test]
    public function payment_configuration_hides_disabled_checkout_option_and_rejects_forged_pos_submission(): void
    {
        $branch = $this->branch('SETTINGS');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));

        app(\App\Services\Payments\PaymentCheckoutSettings::class)
            ->save(['pay_on_pickup'], true, false);

        $page = $this->actingAs($cashier)->get(route('restaurant.pos.index'))->assertOk();
        $page->assertSee('value="pay_on_pickup"', false)
            ->assertDontSee('value="pay_now"', false)
            ->assertDontSee('value="on_account"', false);

        $channel = SalesChannel::query()->create([
            'name' => 'Payment settings test', 'slug' => 'pos-policy',
            'type' => 'direct', 'is_active' => true,
        ]);
        $product = $this->product($this->category(), 'POLICY-ITEM');
        $method = PaymentMethod::query()->create([
            'name' => 'Cash', 'name_ar' => 'نقدي', 'code' => 'policy-cash',
            'type' => 'cash', 'is_active' => true,
        ]);
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);

        $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), [
            'service_type' => 'takeaway',
            'payment_arrangement' => 'pay_now',
            'payment_method_id' => $method->id,
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_arrangement');

        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function empty_payment_configuration_shows_actionable_warning_without_inventing_methods(): void
    {
        $branch = $this->branch('NO-PAY');
        $cashier = $this->cashier($branch);

        $this->actingAs($cashier)->get(route('restaurant.pos.index', ['location_id' => $branch->id]))
            ->assertOk()
            ->assertSee('لا توجد طرق دفع نشطة ومتاحة لفرع')
            ->assertSee('الدفع المختلط غير متاح')
            ->assertSee('id="rbSplitTenderToggle" disabled', false);

        $this->assertFalse(PaymentMethod::query()->active()->exists());
    }

    #[Test]
    public function payment_configuration_with_only_one_immediate_method_disables_split_but_keeps_cash(): void
    {
        $branch = $this->branch('ONE-PAY');
        $cashier = $this->cashier($branch);
        PaymentMethod::query()->create([
            'name' => 'Cash only', 'name_ar' => 'نقدي',
            'code' => 'cash-only-pos', 'type' => 'cash', 'is_active' => true,
            'requires_verification' => false,
        ]);

        $this->actingAs($cashier)->get(route('restaurant.pos.index', ['location_id' => $branch->id]))
            ->assertOk()
            ->assertSee('نقدي')
            ->assertSee('الدفع المختلط غير متاح')
            ->assertSee('id="rbSplitTenderToggle" disabled', false);
    }

    #[Test]
    public function split_checkout_accepts_confirmed_cash_plus_bank_transfer(): void
    {
        Storage::fake('local');
        $branch = $this->branch('SPLIT-BANK');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));
        $channel = SalesChannel::query()->create([
            'name' => 'Split checkout', 'slug' => 'split-bank-pos',
            'type' => 'direct', 'is_active' => true,
        ]);
        $cash = PaymentMethod::query()->create([
            'name' => 'Cash', 'name_ar' => 'نقدًا', 'code' => 'split-cash',
            'type' => 'cash', 'is_active' => true, 'requires_verification' => false,
        ]);
        $bank = PaymentMethod::query()->create([
            'name' => 'Bank', 'name_ar' => 'تحويل بنكي', 'code' => 'split-bank',
            'type' => 'bank_transfer', 'is_active' => true,
            'requires_reference' => true, 'requires_verification' => true,
        ]);
        $product = $this->product($this->category(), 'SPLIT-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        Inventory::query()->create([
            'location_id' => $branch->id, 'product_id' => $product->id,
            'quantity' => 10, 'reserved_quantity' => 0, 'unit_cost' => 4,
        ]);

        $this->actingAs($cashier)
            ->get(route('restaurant.pos.index', ['location_id' => $branch->id]))
            ->assertOk()
            ->assertSee('تقسيم الدفع بين أي طريقتين متاحتين')
            ->assertSee('data-verification="1"', false)
            ->assertDontSee('id="rbSplitProof0"', false);

        $payload = [
            'pos_action' => 'bill_payment', 'location_id' => $branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pay_now',
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'split_payments' => [
                ['payment_method_id' => $cash->id, 'amount' => 4],
                ['payment_method_id' => $bank->id, 'amount' => 6,
                    'reference_number' => 'BANK-SPLIT-123',
                    'payment_received_confirmed' => 1],
            ],
        ];

        // Cashier explicitly confirms receipt of the transfer.
        // No uploaded transfer proof is required.
        $this->actingAs($cashier)->post(route('restaurant.pos.orders.store'), $payload, [
            'Accept' => 'application/json',
        ])->assertCreated()->assertJsonPath('status', 'confirmed');

        $order = Order::query()->sole();
        $payments = $order->payments()->get()->keyBy('payment_method_id');
        $this->assertCount(2, $payments);
        $this->assertSame('confirmed', $payments[$cash->id]->statusValue());
        $this->assertSame('confirmed', $payments[$bank->id]->statusValue());
        $this->assertNull($payments[$bank->id]->payment_proof);
        $this->assertSame('BANK-SPLIT-123', $payments[$bank->id]->reference_number);
        $this->assertSame('paid', $order->fresh()->payment_status->value ?? $order->fresh()->payment_status);
        $this->assertEquals(10, $order->invoice->paid_amount);
        $this->assertEquals(0, $order->invoice->remaining_amount);
        $this->assertNotNull($order->fresh()->invoice);

        // Paid-invoice shortcut must reject an unconfirmed transfer.
        $payload['pos_action'] = 'bill_print';
        unset($payload['split_payments'][1]['payment_received_confirmed']);

        $rejected = $this->actingAs($cashier)->postJson(
            route('restaurant.pos.orders.store'), $payload
        )->assertUnprocessable();

        $rejected->assertJsonValidationErrors(
            'split_payments.1.payment_received_confirmed'
        );

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('invoices', 1);
        $this->assertEquals(10, $order->invoice->fresh()->paid_amount);
        $this->assertEquals(0, $order->invoice->fresh()->remaining_amount);
    }

    #[Test]
    public function cashier_only_sees_branch_payment_methods_and_cannot_submit_another_branch_method(): void
    {
        $branch = $this->branch('PAY-A');
        $other = $this->branch('PAY-B');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));
        $channel = SalesChannel::query()->create([
            'name' => 'Cashier channel', 'slug' => 'pos-checkout', 'type' => 'direct',
            'discount_type' => 'percentage', 'discount_value' => 10, 'is_active' => true,
        ]);
        $global = PaymentMethod::query()->create([
            'name' => 'Global cash', 'name_ar' => 'نقد عام', 'code' => 'pos-global-cash',
            'type' => 'cash', 'is_active' => true,
        ]);
        $otherOnly = PaymentMethod::query()->create([
            'name' => 'Other branch cash', 'name_ar' => 'نقد فرع آخر', 'code' => 'pos-other-cash',
            'type' => 'cash', 'is_active' => true,
        ]);
        LocationPaymentMethod::query()->create([
            'location_id' => $other->id, 'payment_method_id' => $otherOnly->id, 'is_active' => true,
        ]);
        $product = $this->product($this->category(), 'PAY-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);

        $this->actingAs($cashier)->get(route('restaurant.pos.index'))->assertOk()
            ->assertSee(route('pwa.cashier-manifest'), false)
            ->assertSee('تثبيت تطبيق الكاشير')
            ->assertSee('نقد عام')->assertDontSee('نقد فرع آخر')
            ->assertSee('rbChannelDiscount')->assertSee('"discount_value":10', false);

        $payload = [
            'location_id' => $branch->id, 'service_type' => 'takeaway',
            'payment_arrangement' => 'pay_now', 'payment_method_id' => $otherOnly->id,
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];
        $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method_id');
        $this->assertDatabaseCount('orders', 0);
        $this->assertNotSame($global->id, $otherOnly->id);

        $payload['payment_method_id'] = $global->id;
        $payload['payment_arrangement'] = 'pending_verification';
        $payload['reference_number'] = 'POS-CHECK-100';
        $payload['payment_proof'] = UploadedFile::fake()->image('transfer.jpg');
        $this->actingAs($cashier)->post(route('restaurant.pos.orders.store'), $payload, [
            'Accept' => 'application/json',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('payment_arrangement');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('invoices', 0);

        unset($payload['payment_proof']);

        $payload['pos_action'] = 'bill_payment';
        $payload['payment_arrangement'] = 'pay_now';
        $payload['payment_received_confirmed'] = 1;

        $this->actingAs($cashier)
            ->postJson(route('restaurant.pos.orders.store'), $payload)
            ->assertCreated()
            ->assertJsonPath('status', 'confirmed');

        $order = \App\Models\Order::query()->sole();
        $this->assertEquals(10, $order->subtotal);
        $this->assertEquals(1, $order->channel_discount_amount);
        $this->assertEquals(9, $order->total_amount);
        $this->assertEquals(9, $order->payments()->sole()->amount);
        $this->assertSame('confirmed', $order->payments()->sole()->statusValue());
        $this->assertNotNull($order->invoice);
        $this->assertEquals(9, $order->invoice->total_amount);
        $this->assertEquals(9, $order->invoice->paid_amount);
        $this->assertEquals(0, $order->invoice->remaining_amount);
    }

    #[Test]
    public function qr_drawer_queries_real_customer_menu_orders_scoped_to_cashier_branch(): void
    {
        $branch = $this->branch('QR-A');
        $other = $this->branch('QR-B');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.qr.view', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.details', 'web'));

        foreach ([
            ['POS-QR-LOCAL', $branch->id, 'customer_menu'],
            ['POS-QR-FOREIGN', $other->id, 'customer_menu'],
            ['POS-QR-NORMAL', $branch->id, null],
        ] as [$number, $locationId, $source]) {
            Order::query()->create([
                'order_number' => $number, 'location_id' => $locationId,
                'order_source' => $source, 'status' => 'draft',
                'payment_arrangement' => 'pay_on_pickup',
                'created_by' => $cashier->id,
            ]);
        }
        $localOrder = Order::query()->where('order_number', 'POS-QR-LOCAL')->firstOrFail();
        $product = $this->product($this->category(), 'QR-CAKE');
        $localOrder->items()->create([
            'product_id' => $product->id, 'product_name' => 'كعكة QR',
            'quantity' => 2, 'unit_price' => 10, 'line_total' => 20,
        ]);

        $this->actingAs($cashier)->getJson(route('restaurant.pos.qr-orders'))
            ->assertOk()->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.number', 'POS-QR-LOCAL')
            ->assertJsonPath('orders.0.items.0.name', 'كعكة QR')
            ->assertJsonPath('orders.0.items.0.quantity', 2)
            ->assertJsonPath('orders.0.url', null);
        $cashier->givePermissionTo(Permission::findOrCreate('orders.view', 'web'));
        $this->actingAs($cashier)->getJson(route('restaurant.pos.qr-orders'))
            ->assertJsonPath('orders.0.url', route('orders.show', $localOrder));
        $this->actingAs($cashier)->getJson(route('restaurant.pos.qr-orders', ['q' => 'not-found']))
            ->assertOk()->assertJsonCount(0, 'orders');
        $this->actingAs($cashier)->getJson(route('restaurant.pos.qr-orders', ['location_id' => $other->id]))
            ->assertForbidden();

        $page = $this->actingAs($cashier)->get(route('restaurant.pos.index'))->assertOk()->getContent();
        preg_match('/\\.rb-pos\\s*\\{[^}]*z-index:\\s*(\\d+)/s', $page, $posLayer);
        preg_match('/\\.rb-drawer\\s*\\{[^}]*z-index:\\s*(\\d+)/s', $page, $drawerLayer);
        $this->assertNotEmpty($posLayer);
        $this->assertNotEmpty($drawerLayer);
        $this->assertGreaterThan((int) $posLayer[1], (int) $drawerLayer[1]);
    }

    #[Test]
    public function manually_confirmed_wallet_checkout_creates_paid_invoice_and_deducts_stock(): void
    {
        $branch = $this->branch('PAID');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));
        $channel = SalesChannel::query()->create([
            'name' => 'Wallet checkout', 'slug' => 'wallet-checkout',
            'type' => 'direct', 'discount_type' => 'percentage',
            'discount_value' => 10, 'is_active' => true,
        ]);
        $method = PaymentMethod::query()->create([
            'name' => 'Wallet', 'name_ar' => 'محفظة', 'code' => 'pos-wallet',
            'type' => 'electronic_wallet', 'is_active' => true,
            'requires_verification' => false,
        ]);
        $product = $this->product($this->category(), 'WALLET-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        Inventory::query()->create([
            'location_id' => $branch->id, 'product_id' => $product->id,
            'quantity' => 10, 'reserved_quantity' => 0, 'unit_cost' => 4,
        ]);

        $checkout = $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), [
            'pos_action' => 'bill_print',
            'location_id' => $branch->id, 'service_type' => 'takeaway',
            'payment_arrangement' => 'pay_now', 'payment_method_id' => $method->id,
            'payment_received_confirmed' => 1, 'reference_number' => 'WALLET-PAID-1',
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('status', 'confirmed')
            ->assertJsonStructure(['invoice_print_url']);

        $order = Order::query()->sole();
        $this->assertSame(route('restaurant.pos.orders.invoice-print', $order), $checkout->json('invoice_print_url'));
        $this->assertSame(route('restaurant.pos.index', ['order_created' => $order->order_number]), $checkout->json('redirect_url'));
        $this->actingAs($cashier)->get($checkout->json('invoice_print_url'))->assertOk();
        $this->assertEquals(9, $order->total_amount);
        $this->assertEquals(9, $order->invoice?->total_amount);
        $this->assertEquals(9, $order->invoice?->paid_amount);
        $this->assertEquals(9, $order->payments()->sole()->amount);
        $this->assertSame('confirmed', $order->payments()->sole()->statusValue());
        $this->assertEquals(9, Inventory::query()->where('product_id', $product->id)->sole()->quantity);
    }

    #[Test]
    public function kitchen_action_creates_confirmed_unpaid_order_and_real_kitchen_ticket(): void
    {
        $branch = $this->branch('KOT');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.kitchen.dispatch', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.kitchen.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));
        Module::query()->create(['code' => 'kitchen', 'name' => 'Kitchen', 'type' => 'industry', 'is_active' => true]);
        Cache::forget('modules:registry:v1');
        KitchenStation::query()->create([
            'location_id' => $branch->id, 'name' => 'Main', 'code' => 'MAIN',
            'is_default' => true, 'is_active' => true,
        ]);
        $channel = SalesChannel::query()->create([
            'name' => 'Counter', 'slug' => 'pos-kot', 'type' => 'direct', 'is_active' => true,
        ]);
        $product = $this->product($this->category(), 'KOT-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        Inventory::query()->create([
            'location_id' => $branch->id, 'product_id' => $product->id,
            'quantity' => 10, 'reserved_quantity' => 0, 'unit_cost' => 4,
        ]);

        $response = $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), [
            'pos_action' => 'kot_print', 'location_id' => $branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pay_now',
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('kitchen_dispatched', true);

        $order = Order::query()->sole();
        $this->assertSame($order->order_number, $response->json('order_number'));
        $this->assertSame(route('restaurant.pos.orders.kitchen-print', $order), $response->json('kitchen_print_url'));
        $this->actingAs($cashier)->get($response->json('kitchen_print_url'))
            ->assertOk()->assertSee($order->order_number);
        $this->assertSame('pay_on_pickup', $order->payment_arrangement->value);
        $this->assertEquals(0, $order->payments()->count());
        $this->assertNotNull($order->invoice);
        $this->assertEquals(1, $order->kitchenTickets()->count());
    }

    #[Test]
    public function kitchen_ready_feed_requires_all_stations_and_prevents_duplicate_alerts(): void
    {
        $branch = $this->branch('KOT');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.kitchen.dispatch', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.kitchen.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));
        Module::query()->create(['code' => 'kitchen', 'name' => 'Kitchen', 'type' => 'industry', 'is_active' => true]);
        Cache::forget('modules:registry:v1');
        KitchenStation::query()->create([
            'location_id' => $branch->id, 'name' => 'Main', 'code' => 'MAIN',
            'is_default' => true, 'is_active' => true,
        ]);
        $channel = SalesChannel::query()->create([
            'name' => 'Counter', 'slug' => 'pos-kot', 'type' => 'direct', 'is_active' => true,
        ]);
        $product = $this->product($this->category(), 'KOT-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);
        Inventory::query()->create([
            'location_id' => $branch->id, 'product_id' => $product->id,
            'quantity' => 10, 'reserved_quantity' => 0, 'unit_cost' => 4,
        ]);

        $response = $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), [
            'pos_action' => 'kot_print', 'location_id' => $branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pay_now',
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('status', 'confirmed')
            ->assertJsonPath('kitchen_dispatched', true);

        $order = Order::query()->sole();
        $this->assertSame($order->order_number, $response->json('order_number'));
        $this->assertSame(route('restaurant.pos.orders.kitchen-print', $order), $response->json('kitchen_print_url'));
        $this->actingAs($cashier)->get($response->json('kitchen_print_url'))
            ->assertOk()->assertSee($order->order_number);
        $this->assertSame('pay_on_pickup', $order->payment_arrangement->value);
        $this->assertEquals(0, $order->payments()->count());
        $this->assertNotNull($order->invoice);
        $this->assertEquals(1, $order->kitchenTickets()->count());
    
        $cashier->givePermissionTo(
            Permission::findOrCreate('orders.view', 'web')
        );

        $cashier->givePermissionTo(
            Permission::findOrCreate(
                'restaurant_pos.orders.details', 'web'
            )
        );

        $url = route(
            'restaurant.pos.kitchen-ready-orders',
            ['location_id' => $branch->id]
        );

        $first = $order->kitchenTickets()->sole();

        $station = KitchenStation::query()->create([
            'location_id' => $branch->id,
            'name' => 'Second Station',
            'code' => 'SECOND',
            'is_default' => false,
            'is_active' => true,
        ]);

        $second = \App\Models\KitchenTicket::query()->create([
            'ticket_number' => 'READY-TEST-SECOND',
            'order_id' => $order->id,
            'location_id' => $branch->id,
            'kitchen_station_id' => $station->id,
            'status' => 'queued',
            'priority' => 0,
            'queued_at' => now(),
            'dispatched_by' => $cashier->id,
        ]);

        // Both queued: no ready notification.
        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 0);

        // One ready, one queued: still not ready.
        $first->update([
            'status' => 'ready',
            'ready_at' => now(),
        ]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 0);

        // Second station preparing: still not ready.
        $second->update(['status' => 'preparing']);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 0);

        // All stations ready: exactly one order.
        $second->update([
            'status' => 'ready',
            'ready_at' => now(),
        ]);

        $ready = $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('location_id', $branch->id)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('orders.0.id', $order->id)
            ->assertJsonPath(
                'orders.0.number', $order->order_number
            )
            ->assertJsonCount(2, 'orders.0.stations');

        $key = $ready->json('orders.0.ready_key');

        $this->assertIsString($key);
        $this->assertSame(64, strlen($key));

        // Repeated polling: same notification identity.
        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('orders.0.ready_key', $key);

        // Partial serving: no duplicate notification.
        $first->update([
            'status' => 'served',
            'served_at' => now(),
        ]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('orders.0.ready_key', $key)
            ->assertJsonCount(1, 'orders.0.stations');

        // Foreign branch access must be denied.
        $otherBranch = $this->branch('READY-OTHER');

        $this->getJson(route(
            'restaurant.pos.kitchen-ready-orders',
            ['location_id' => $otherBranch->id]
        ))->assertForbidden();

        // All served: remove notification.
        $second->update([
            'status' => 'served',
            'served_at' => now(),
        ]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 0);

        // Cancelled order must never appear.
        $second->update(['status' => 'ready']);
        $order->update(['status' => 'cancelled']);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('count', 0);

        // Missing order permission must deny access.
        $cashier->revokePermissionTo('orders.view');

        $this->actingAs($cashier)
            ->getJson($url)
            ->assertForbidden();
    }

    #[Test]
    public function invoice_print_rejects_unverified_payment_before_creating_order(): void
    {
        $branch = $this->branch('PRINT');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.create', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.cash', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.electronic', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.split', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.pickup', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.partial', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.payments.credit', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.invoice.print', 'web'));

        $cashier->givePermissionTo(Permission::findOrCreate('orders.create', 'web'));
        $channel = SalesChannel::query()->create([
            'name' => 'Print', 'slug' => 'pos-print', 'type' => 'direct', 'is_active' => true,
        ]);
        $method = PaymentMethod::query()->create([
            'name' => 'Transfer', 'name_ar' => 'حوالة', 'code' => 'pos-print-transfer',
            'type' => 'bank_transfer', 'is_active' => true, 'requires_verification' => true,
        ]);
        $product = $this->product($this->category(), 'PRINT-ITEM');
        $this->onMenu($branch, $product, 1);
        $this->atBranch($branch, $product, true);

        $this->actingAs($cashier)->postJson(route('restaurant.pos.orders.store'), [
            'pos_action' => 'bill_print', 'location_id' => $branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pending_verification',
            'payment_method_id' => $method->id, 'reference_number' => 'PRINT-001',
            'payment_proof' => UploadedFile::fake()->image('transfer.jpg'),
            'sales_channel_id' => $channel->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_arrangement');
        $this->assertDatabaseCount('orders', 0);
    }

    #[Test]
    public function cashier_sees_only_available_branch_menu_in_menu_order_with_branch_prices(): void
    {
        $branch = $this->branch('A');
        $other = $this->branch('B');
        $cashier = $this->cashier($branch);
        $category = $this->category();
        $brand = Brand::query()->create([
            'code' => 'COFFEE', 'name' => 'Coffee', 'name_ar' => 'قهوة', 'is_active' => true,
        ]);

        $later = $this->product($category, 'LATER');
        $first = $this->product($category, 'FIRST', [
            'brand_id' => $brand->id, 'barcode' => '6291234567890',
            'description' => 'الوصف من المنتج', 'base_selling_price' => 10,
            'product_type' => 'variant', 'image' => 'https://example.test/product.webp',
        ]);
        $hidden = $this->product($category, 'HIDDEN');
        $off = $this->product($category, 'OFF');
        $foreign = $this->product($category, 'FOREIGN');

        $this->onMenu($branch, $later, 20);
        $this->onMenu($branch, $first, 1, [
            'display_name_ar' => 'اسم المنيو', 'description' => 'وصف المنيو',
            'image' => 'https://example.test/menu.webp',
        ]);
        $this->onMenu($branch, $hidden, 0, ['show_in_pos' => false]);
        $this->onMenu($branch, $off, 0);
        $this->onMenu($other, $foreign, 0);

        foreach ([$later, $first, $hidden] as $product) {
            $this->atBranch($branch, $product, true, $product->id === $first->id ? 14.5 : null);
        }
        $this->atBranch($branch, $off, false);
        $this->atBranch($other, $foreign, true);
        $this->atBranch($other, $first, true, 99);
        $variant = ProductVariant::query()->create([
            'product_id' => $first->id, 'name_ar' => 'كبير', 'name' => 'Large',
            'sku' => 'FIRST-L', 'selling_price' => 18, 'is_active' => true,
        ]);
        $group = ModifierGroup::query()->create([
            'code' => 'milk', 'name' => 'Milk', 'name_ar' => 'الحليب',
            'selection_type' => 'single', 'is_required' => true, 'is_active' => true,
        ]);
        $modifier = Modifier::query()->create([
            'modifier_group_id' => $group->id, 'code' => 'oat',
            'name' => 'Oat', 'name_ar' => 'شوفان', 'price_delta' => 2,
            'is_active' => true,
        ]);
        ProductModifierGroup::query()->create([
            'product_id' => $first->id, 'modifier_group_id' => $group->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($cashier)->get(route('restaurant.pos.index'));
        $response->assertOk()->assertSee('rbProductOptionsModal')->assertSee('rbLoadMore');

        preg_match('/let products = (.*?);\s*const catalogUrl/s', $response->getContent(), $match);
        $this->assertCount(2, $match);
        $catalog = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([$first->id, $later->id], array_column($catalog, 'id'));
        $this->assertSame('اسم المنيو', $catalog[0]['name']);
        $this->assertSame('وصف المنيو', $catalog[0]['description']);
        $this->assertSame('قهوة', $catalog[0]['brand']);
        $this->assertSame('6291234567890', $catalog[0]['barcode']);
        $this->assertSame('https://example.test/menu.webp', $catalog[0]['image']);
        $this->assertSame(14.5, $catalog[0]['price']);
        $this->assertTrue($catalog[0]['requires_variant']);
        $this->assertSame($variant->id, $catalog[0]['variants'][0]['id']);
        $this->assertEquals(18, $catalog[0]['variants'][0]['price']);
        $this->assertSame($modifier->id, $catalog[0]['modifier_groups'][0]['modifiers'][0]['id']);
        $this->assertEquals(10.0, $catalog[1]['price']);

        $this->actingAs($cashier)->get(route('restaurant.pos.index', ['location_id' => $other->id]))
            ->assertForbidden();
    }

    #[Test]
    public function paged_catalog_search_and_draft_lookup_respect_branch_and_menu_visibility(): void
    {
        $branch = $this->branch('A');
        $other = $this->branch('B');
        $cashier = $this->cashier($branch);
        // TISH-POS-TEST-PERMISSIONS-V291273010
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.drafts.view', 'web'));
        $cashier->givePermissionTo(Permission::findOrCreate('restaurant_pos.orders.details', 'web'));

        $category = $this->category();
        $brand = Brand::query()->create([
            'code' => 'POS-BRAND', 'name' => 'Brand', 'name_ar' => 'ماركة', 'is_active' => true,
        ]);

        for ($index = 1; $index <= 100; $index++) {
            $product = $this->product($category, 'ITEM-'.$index, [
                'brand_id' => $index === 100 ? $brand->id : null,
            ]);
            $this->onMenu($branch, $product, $index, $index === 100
                ? ['display_name_ar' => 'آخر منتج في المنيو'] : []);
            $this->atBranch($branch, $product, true, $index === 100 ? 27 : null);
            if ($index === 100) {
                $last = $product;
            }
        }

        $foreign = $this->product($category, 'OTHER-BRANCH');
        $hidden = $this->product($category, 'HIDDEN-ITEM');
        $this->onMenu($other, $foreign, 0);
        $this->onMenu($branch, $hidden, 0, ['show_in_pos' => false]);
        $this->atBranch($other, $foreign, true);
        $this->atBranch($branch, $hidden, true);

        $initial = $this->actingAs($cashier)->get(route('restaurant.pos.index'))->assertOk();
        preg_match('/let products = (.*?);\s*const catalogUrl/s', $initial->getContent(), $match);
        $firstPage = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(96, $firstPage);
        $this->assertSame('ITEM-1', $firstPage[0]['sku']);

        $page2 = $this->getJson(route('restaurant.pos.catalog', ['page' => 2]))->assertOk()
            ->assertJsonPath('total', 100)->assertJsonPath('has_more', false);
        $this->assertCount(4, $page2->json('products'));
        $this->assertSame($last->id, $page2->json('products.3.id'));

        $this->getJson(route('restaurant.pos.catalog', [
            'q' => 'آخر منتج', 'category_id' => $category->id, 'brand_id' => $brand->id,
        ]))->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.id', $last->id)
            ->assertJsonPath('products.0.price', 27);

        $lookup = $this->getJson(route('restaurant.pos.catalog', [
            'ids' => [$last->id, $foreign->id, $hidden->id],
        ]))->assertOk();
        $this->assertSame([$last->id], array_column($lookup->json('products'), 'id'));

        $this->getJson(route('restaurant.pos.catalog', ['location_id' => $other->id]))
            ->assertForbidden();
        $this->getJson(route('restaurant.pos.catalog', ['ids' => [$last->id, $last->id]]))
            ->assertUnprocessable();
    }

    #[Test]
    public function unavailable_menu_filter_includes_products_without_branch_listing(): void
    {
        $branch = $this->branch('A');
        $cashier = $this->cashier($branch);
        $category = $this->category();
        $missing = $this->product($category, 'MISSING');
        $disabled = $this->product($category, 'DISABLED');
        $ready = $this->product($category, 'READY');
        $this->onMenu($branch, $missing, 1);
        $this->onMenu($branch, $disabled, 2);
        $this->onMenu($branch, $ready, 3);
        $this->atBranch($branch, $disabled, false);
        $this->atBranch($branch, $ready, true);

        $response = $this->actingAs($cashier)->get(route('restaurant.menu.index', [
            'status' => 'unavailable',
        ]));

        $response->assertOk()
            ->assertViewHas('menuItems');

        $filtered = $response->viewData('menuItems');

        $this->assertEqualsCanonicalizing(
            [$missing->id, $disabled->id],
            $filtered->getCollection()
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $this->assertSame(2, $filtered->total());

        $this->assertNotContains(
            $ready->id,
            $filtered->getCollection()->pluck('product_id')->all()
        );

        $response->assertSee('MISSING')
            ->assertSee('DISABLED')
            ->assertDontSee('READY');
    }

    private function branch(string $code): Location
    {
        return Location::query()->create([
            'name' => 'Branch '.$code, 'code' => 'POS-'.$code,
            'type' => 'branch', 'is_active' => true,
        ]);
    }

    private function cashier(Location $branch): User
    {
        $this->withoutMiddleware(EnsureModuleEnabled::class);
        $employee = Employee::query()->create([
            'employee_number' => 'POS-'.$branch->id, 'full_name' => 'Cashier',
        ]);
        $employee->locations()->attach($branch->id, ['is_primary' => true]);
        $user = User::factory()->create(['employee_id' => $employee->id]);

        // TISH-FINANCIAL-FIXTURE-V291273011
        // Accounting prerequisites for isolated POS tests.

        $this->assertTrue(app()->environment('testing'));
        $connection = \Illuminate\Support\Facades\DB::connection();

        // The dedicated CI MySQL service also runs these fixtures. Never allow
        // this test to operate against a non-test or remote MySQL database.
        if ($connection->getDriverName() === 'mysql') {
            $this->assertSame('tish_erp_test', $connection->getDatabaseName());
            $this->assertContains($connection->getConfig('host'), ['127.0.0.1', 'localhost']);
        } else {
            $this->assertSame('sqlite', $connection->getDriverName());
            $this->assertSame(':memory:', $connection->getDatabaseName());
        }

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
                    'opened_by' => $user->id,
                    'opened_at' => now(),
                ]
            );

        $this->assertTrue($period->isOpen());


        foreach (['restaurant.view', 'restaurant_pos.use', 'restaurant_menu.view'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function category(): Category
    {
        return Category::query()->create(['name' => 'Drinks', 'name_ar' => 'مشروبات', 'is_active' => true]);
    }

    private function product(Category $category, string $sku, array $extra = []): Product
    {
        return Product::query()->create([
            'category_id' => $category->id, 'name' => $sku, 'sku' => $sku,
            'barcode' => 'BC-'.$sku,
            'base_selling_price' => 10, 'is_active' => true, ...$extra,
        ]);
    }

    private function onMenu(Location $location, Product $product, int $sortOrder, array $extra = []): void
    {
        RestaurantMenuItem::query()->create([
            'location_id' => $location->id, 'product_id' => $product->id,
            'sort_order' => $sortOrder, 'is_active' => true, 'show_in_pos' => true,
            ...$extra,
        ]);
    }

    private function atBranch(Location $branch, Product $product, bool $available, ?float $price = null): void
    {
        LocationProduct::query()->create([
            'location_id' => $branch->id, 'product_id' => $product->id,
            'is_available' => $available, 'local_selling_price' => $price,
        ]);
    }
}
