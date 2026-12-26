<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Module;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Assistant\AssistantReadService;
use App\Services\ModuleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The server counts in UTC. Every page must close the day at the restaurant's midnight. */
class RestaurantDayTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private User $admin;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        SystemSetting::set('timezone', 'Asia/Gaza');
        foreach (['sales', 'finance', 'restaurant', 'reports', 'invoices', 'chat', 'notifications'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        $category = Category::create(['name' => 'Food', 'name_ar' => 'طعام', 'is_active' => true]);
        $this->product = Product::create(['category_id' => $category->id, 'name' => 'Burger', 'sku' => 'B1', 'barcode' => 'B1',
            'base_selling_price' => 10, 'is_active' => true]);
    }

    /** A takeaway sale made at this hour of the restaurant. */
    private function sell(string $localTime, float $amount): void
    {
        $at = CarbonImmutable::parse($localTime, 'Asia/Gaza')->utc();
        $order = Order::create(['order_number' => 'O'.$amount, 'location_id' => $this->branch->id, 'status' => 'confirmed',
            'payment_arrangement' => 'pay_now', 'subtotal' => $amount, 'total_amount' => $amount, 'created_by' => $this->admin->id]);
        DB::table('orders')->where('id', $order->id)->update(['restaurant_service_type' => 'takeaway', 'created_at' => $at, 'confirmed_at' => $at]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $this->product->id, 'product_name' => 'Burger',
            'quantity' => 1, 'unit_price' => $amount, 'line_total' => $amount]);
        Invoice::create(['invoice_number' => 'I'.$amount, 'invoice_type' => 'regular_order', 'order_type' => 'order', 'order_id' => $order->id,
            'location_id' => $this->branch->id, 'subtotal' => $amount, 'discount_amount' => 0, 'tax_amount' => 0, 'total_amount' => $amount,
            'paid_amount' => $amount, 'remaining_amount' => 0, 'status' => 'active', 'issued_at' => $at, 'issued_by' => $this->admin->id]);
    }

    #[Test]
    public function a_sale_after_midnight_belongs_to_the_new_day_on_every_page(): void
    {
        $this->sell('2026-12-24 20:00', 7);
        $this->sell('2026-12-25 23:30', 40);
        $this->sell('2026-12-26 00:30', 25);
        // 01:15 at the restaurant, while the server still says the 25th.
        $this->travelTo(CarbonImmutable::parse('2026-12-26 01:15', 'Asia/Gaza')->utc());
        $this->actingAs($this->admin);

        $stats = $this->get(route('dashboard'))->assertOk()->viewData('stats');
        $this->assertSame([25.0, 1, 1], [$stats['sales_today'], $stats['orders_today'], $stats['restaurant']['orders_today']]);
        $this->assertSame(['24/12' => 7.0, '25/12' => 40.0, '26/12' => 25.0],
            array_slice(array_combine($stats['revenue_labels'], $stats['revenue_data']), -3));
        $this->assertCount(30, $stats['revenue_data']);

        $restaurant = $this->get(route('restaurant.dashboard'))->assertOk();
        $this->assertSame([25.0, 1], [$restaurant->viewData('todaySales'), $restaurant->viewData('todayOrderCount')]);

        $this->assertSame(25.0, $this->get(route('restaurant.takeaway-report.index'))->assertOk()->viewData('totals')['sales_total']);
        $this->assertSame(40.0, $this->get(route('restaurant.takeaway-report.index', ['date' => '2026-12-25']))->assertOk()->viewData('totals')['sales_total']);
        $this->get(route('restaurant.takeaway-report.index', ['date' => '2026-12-27']))->assertSessionHasErrors('date');

        $answer = (fn (User $user) => $this->salesCompare($user))->call(app(AssistantReadService::class), $this->admin);
        $this->assertStringContainsString('25.00', $answer['message'] ?? json_encode($answer, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('40.00', $answer['message'] ?? json_encode($answer, JSON_UNESCAPED_UNICODE));

        // The reports already counted this way: all pages say the same.
        $this->get(route('reports.show', ['type' => 'daily-sales', 'date_from' => '2026-12-26', 'date_to' => '2026-12-26']))
            ->assertOk()->assertViewHas('summary', fn (array $summary): bool => in_array('25', $summary, true));
    }
}
