<?php

namespace Tests\Feature\CustomerOrdering;

use App\Models\Category;
use App\Models\InvoiceItem;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\CustomerReceiptOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerReceiptOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_display_order_respects_category_configuration_and_leaves_drinks_last(): void
    {
        $beef = $this->product('burger-beef', 10);
        $chicken = $this->product('burger-chicken', 20);
        $appetizer = $this->product('burger-appetizers', 40);
        $sauce = $this->product('burger-sauces', 50);
        // Even a drink category accidentally moved to the top stays last.
        $drink = $this->product('burger-drinks', 1);
        $items = collect([
            new OrderItem(['product_id' => $drink->id, 'product_name' => 'Drink', 'line_total' => 5]),
            new OrderItem(['product_id' => $sauce->id, 'product_name' => 'Sauce', 'line_total' => 3]),
            new OrderItem(['product_id' => $chicken->id, 'product_name' => 'Chicken', 'line_total' => 45]),
            new OrderItem(['product_id' => $appetizer->id, 'product_name' => 'Fries', 'line_total' => 10]),
            new OrderItem(['product_id' => $beef->id, 'product_name' => 'Beef A', 'line_total' => 32, 'kitchen_notes' => 'No onions']),
            new OrderItem(['product_id' => $beef->id, 'product_name' => 'Beef B', 'line_total' => 35]),
            new OrderItem(['product_name' => 'Historical item', 'line_total' => 2]),
        ]);
        $sorted = CustomerReceiptOrder::sort($items);

        $this->assertSame(['Beef A', 'Beef B', 'Chicken', 'Fries', 'Sauce', 'Historical item', 'Drink'], $sorted->pluck('product_name')->all());
        $this->assertSame('No onions', $sorted->first()->kitchen_notes);
        $this->assertSame($items->sum('line_total'), $sorted->sum('line_total'));
        $this->assertSame('Drink', $items->first()->product_name);
        $this->assertSame($items[4], $sorted->first());

        $chicken->category()->update(['sort_order' => 5]);
        $this->assertSame('Chicken', CustomerReceiptOrder::sort($items)->first()->product_name);
    }

    public function test_invoice_lines_associated_with_a_parent_stay_together(): void
    {
        $burger = $this->product('burger-beef', 10);
        $sauce = $this->product('burger-sauces', 50);
        $drink = $this->product('burger-drinks', 60);
        $location = Location::create(['name' => 'Receipt branch', 'code' => 'REC', 'type' => 'branch', 'is_active' => true]);
        $actor = User::factory()->create();
        $order = Order::create([
            'order_number' => 'RECEIPT-TEST', 'location_id' => $location->id,
            'created_by' => $actor->id, 'status' => 'draft', 'payment_status' => 'payment_pending',
            'subtotal' => 40, 'total_amount' => 40, 'order_source' => 'customer_menu',
        ]);
        $parent = $order->items()->create([
            'product_id' => $burger->id, 'product_name' => 'Burger', 'quantity' => 1,
            'unit_price' => 32, 'line_total' => 32,
        ]);
        $lines = collect([
            new InvoiceItem(['product_id' => $drink->id, 'description' => 'Drink', 'line_total' => 5]),
            new InvoiceItem(['product_id' => $sauce->id, 'order_item_id' => $parent->id, 'description' => 'Extra sauce', 'line_total' => 3]),
            new InvoiceItem(['product_id' => $burger->id, 'order_item_id' => $parent->id, 'description' => 'Burger', 'line_total' => 32]),
        ]);
        $sorted = CustomerReceiptOrder::sort($lines);
        $this->assertSame(['Burger', 'Extra sauce', 'Drink'], $sorted->pluck('description')->all());
        $this->assertSame($lines->sum('line_total'), $sorted->sum('line_total'));
        $this->assertSame(1, $order->items()->count());
    }

    private function product(string $slug, int $sortOrder): Product
    {
        $category = Category::create(['name' => $slug, 'slug' => $slug, 'sort_order' => $sortOrder]);
        return Product::create(['category_id' => $category->id, 'name' => $slug, 'sku' => $slug, 'barcode' => $slug]);
    }
}
