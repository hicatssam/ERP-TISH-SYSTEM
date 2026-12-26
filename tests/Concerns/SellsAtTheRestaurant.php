<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\FinancialPeriod;
use App\Models\Inventory;
use App\Models\KitchenStation;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Module;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\SalesChannel;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ModuleService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** A small restaurant that sells through the real cashier screen. */
trait SellsAtTheRestaurant
{
    private Location $branch;
    private User $admin;
    private User $cashier;
    private PaymentMethod $cash;
    private PaymentMethod $bank;
    /** @var array<int, Product> prices 10, 15 and 20; cost 4 each; 40 in stock */
    private array $dishes = [];

    /** A branch with a manager, a cashier, three dishes and two ways to pay; the open month is December 2026. */
    private function openRestaurant(): void
    {
        SystemSetting::set('timezone', 'Asia/Gaza');
        $this->at('2026-12-24 12:00');
        foreach (['dashboard', 'sales', 'finance', 'restaurant', 'reports', 'invoices', 'orders', 'inventory', 'procurement', 'costing',
            'restaurant_pos', 'restaurant_tables', 'chat', 'notifications', 'kitchen'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        Currency::query()->update(['is_base' => false]);
        Currency::query()->updateOrCreate(['code' => 'ILS'], ['name' => 'Shekel', 'name_ar' => 'شيكل', 'symbol' => '₪',
            'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->admin = $this->person('مدير المطعم');
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        FinancialPeriod::query()->delete();
        FinancialPeriod::query()->create(['name' => 'December', 'year' => 2026, 'month' => 12, 'start_date' => '2026-12-01',
            'end_date' => '2026-12-31', 'status' => 'open', 'opened_by' => $this->admin->id]);
        foreach (['payments.refund', 'payments.record', 'restaurant_pos.invoice.correct', 'invoices.view', 'invoices.cancel', 'reports.view',
            'orders.view', 'inventory.view', 'inventory.count', 'inventory.adjust', 'financial.cash.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $role = Role::findOrCreate('Cashier', 'web');
        foreach (['restaurant.view', 'restaurant_pos.use', 'orders.create', 'orders.update', 'payments.record', 'cash_sessions.manage',
            'restaurant_pos.orders.create', 'restaurant_pos.orders.confirm', 'restaurant_pos.kitchen.dispatch', 'restaurant_pos.kitchen.print', 'restaurant_pos.payments.cash', 'restaurant_pos.discount.fixed',
            'restaurant_pos.drafts.update', 'restaurant_pos.complimentary.create', 'restaurant_pos.hospitality.append_item',
            'orders.cancel', 'restaurant_pos.cancellation.confirmed', 'restaurant_pos.cancellation.waste', 'payments.refund'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $this->cashier = $this->person('كاشير الصباح');
        $this->cashier->assignRole($role);

        $category = Category::create(['name' => 'Food', 'name_ar' => 'طعام', 'is_active' => true]);
        foreach ([10, 15, 20] as $i => $price) {
            $dish = Product::create(['category_id' => $category->id, 'name' => "Dish $price", 'sku' => "D$i", 'barcode' => "D$i",
                'base_selling_price' => $price, 'is_active' => true]);
            RestaurantMenuItem::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'is_active' => true,
                'show_in_pos' => true, 'sort_order' => $i, 'inventory_mode' => 'product']);
            LocationProduct::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'is_available' => true]);
            Inventory::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'quantity' => 40, 'reserved_quantity' => 0, 'unit_cost' => 4]);
            $this->dishes[] = $dish;
        }
        KitchenStation::query()->create(['location_id' => $this->branch->id, 'name' => 'Main', 'code' => 'MAIN', 'is_default' => true, 'is_active' => true]);
        SalesChannel::query()->create(['name' => 'Counter', 'slug' => 'counter', 'type' => 'direct', 'is_active' => true]);
        $method = fn (string $name, string $type) => PaymentMethod::query()->create(['name' => $name, 'name_ar' => $name,
            'code' => Str::random(9), 'type' => $type, 'is_active' => true, 'requires_verification' => $type !== 'cash']);
        $this->cash = $method('نقدي', 'cash');
        $this->bank = $method('بنك', 'bank_transfer');
    }

    private function at(string $restaurantTime): void
    {
        $this->travelTo(CarbonImmutable::parse($restaurantTime, 'Asia/Gaza')->utc());
    }

    private function person(string $name, ?Location $branch = null): User
    {
        $employee = Employee::query()->create(['employee_number' => Str::random(8), 'full_name' => $name]);
        $employee->locations()->attach(($branch ?? $this->branch)->id, ['is_primary' => true]);

        return User::factory()->create(['employee_id' => $employee->id]);
    }

    /** Two of the first dish and one of the second: 35, paid in cash. */
    private function sale(array $with = []): Order
    {
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), $this->order($with))->assertSuccessful();

        return Order::query()->latest('id')->firstOrFail();
    }

    private function order(array $with = []): array
    {
        return $with + [
            'pos_request_token' => (string) Str::uuid(), 'pos_action' => 'bill_payment', 'location_id' => $this->branch->id,
            'service_type' => 'takeaway', 'payment_arrangement' => 'pay_now', 'payment_method_id' => $this->cash->id, 'payment_received_confirmed' => 1,
            'items' => [['product_id' => $this->dishes[0]->id, 'quantity' => 2], ['product_id' => $this->dishes[1]->id, 'quantity' => 1]],
        ];
    }
}
