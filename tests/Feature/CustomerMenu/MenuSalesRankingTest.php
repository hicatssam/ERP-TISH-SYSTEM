<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MenuSalesRankingTest extends TestCase
{
    use RefreshDatabase;

    private int $orders = 0;

    private function sell(Location $branch, Product $product, int $quantity, int $daysAgo, string $status = 'completed'): void
    {
        $at = now()->subDays($daysAgo);
        $order = DB::table('orders')->insertGetId([
            'order_number' => 'R-'.++$this->orders, 'location_id' => $branch->id, 'status' => $status,
            'created_by' => User::query()->value('id') ?? User::factory()->create()->id, 'created_at' => $at, 'updated_at' => $at,
        ]);
        DB::table('order_items')->insert([
            'order_id' => $order, 'product_id' => $product->id, 'product_name' => $product->name, 'unit_price' => 10,
            'quantity' => $quantity, 'line_total' => 10 * $quantity, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    #[Test]
    public function the_last_thirty_days_of_this_branch_decide_what_is_popular(): void
    {
        $branch = Location::query()->create(['name' => 'فرع', 'code' => 'B01', 'type' => 'branch', 'is_active' => true]);
        $other = Location::query()->create(['name' => 'فرع 2', 'code' => 'B02', 'type' => 'branch', 'is_active' => true]);
        $category = Category::query()->create(['name' => 'Food', 'name_ar' => 'طعام', 'slug' => 'food', 'is_active' => true]);
        [$old, $recent, $older, $cancelled, $elsewhere] = array_map(fn (string $name) => Product::query()->create([
            'category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => $name, 'barcode' => $name,
            'product_type' => 'standard', 'is_active' => true,
        ]), ['old', 'recent', 'older', 'cancelled', 'elsewhere']);

        $this->sell($branch, $old, 100, 90);
        $this->sell($branch, $older, 5, 60);
        $this->sell($branch, $recent, 2, 3);
        $this->sell($branch, $cancelled, 50, 1, 'cancelled');
        $this->sell($other, $elsewhere, 50, 1);

        $page = $this->get(route('customer-menu.show', 'B01'))->assertOk();
        $this->assertSame([$recent->id, $old->id, $older->id], $page->viewData('salesRanking')->all());
        $this->assertSame([$recent->id, $old->id, $older->id], $this->get(route('customer-menu.products', 'B01'))->assertOk()->viewData('popularProductIds')->all());
    }
}
