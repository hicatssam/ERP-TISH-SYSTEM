<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialPeriod;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Location;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DrinkSupplyTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Location::create(['name' => 'Main', 'code' => 'MN', 'type' => 'branch', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('Admin', 'web'));
        Currency::query()->update(['is_base' => false]);
        Currency::query()->updateOrCreate(['code' => 'ILS'], ['name' => 'Shekel', 'name_ar' => 'شيكل', 'symbol' => '₪',
            'decimal_places' => 2, 'is_base' => true, 'is_active' => true]);
        if (! FinancialPeriod::query()->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())->exists()) {
            FinancialPeriod::query()->create(['name' => 'Year', 'year' => today()->year, 'month' => today()->month, 'start_date' => today()->startOfYear(),
                'end_date' => today()->endOfYear(), 'status' => 'open', 'created_by' => $this->admin->id]);
        }
    }

    private function drink(string $name, array $with = [], string $category = 'Cold Drinks'): Product
    {
        $category = Category::firstOrCreate(['name' => $category], ['name_ar' => $category, 'is_active' => true]);

        return Product::create($with + ['category_id' => $category->id, 'name' => $name, 'name_ar' => $name, 'sku' => Str::slug($name),
            'barcode' => app(\App\Services\ProductCodeService::class)->generateEan13(), 'base_selling_price' => 5,
            'is_active' => true, 'is_raw_material' => false, 'unit' => 'piece']);
    }

    private function held(Product $drink, float $quantity, float $cost = 0): void
    {
        Inventory::create(['location_id' => $this->branch->id, 'product_id' => $drink->id, 'quantity' => $quantity, 'unit_cost' => $cost]);
    }

    private function came(array $drinks, array $with = [])
    {
        return $this->actingAs($this->admin)->post(route('procurement.receive.drinks'),
            $with + ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id, 'drinks' => $drinks]);
    }

    private function stock(Product $drink): array
    {
        $row = Inventory::query()->where('location_id', $this->branch->id)->where('product_id', $drink->id)->firstOrFail();

        return [(float) $row->quantity, (float) $row->unit_cost];
    }

    private function accounts(): array
    {
        return DB::table('accounting_journal_lines as line')->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->groupBy('account.code')->selectRaw('account.code, ROUND(SUM(line.debit - line.credit), 2) as net')
            ->pluck('net', 'code')->map(fn ($net): float => (float) $net)->filter()->all();
    }

    #[Test]
    public function a_quantity_alone_is_added_to_what_is_there(): void
    {
        $fanta = $this->drink('Fanta');
        $green = $this->drink('Green');
        $royal = $this->drink('Royal');
        $this->held($fanta, 19);
        $this->held($green, -3);

        $this->came([$fanta->id => ['quantity' => 24], $green->id => ['quantity' => '10', 'unit_price' => ''], $royal->id => ['quantity' => '']])
            ->assertSessionHasNoErrors()->assertRedirect(route('procurement.receive', ['drinks' => 1, 'location_id' => $this->branch->id]));

        $this->assertSame([43.0, 0.0], $this->stock($fanta));
        $this->assertSame([7.0, 0.0], $this->stock($green));
        $this->assertSame(0, Inventory::query()->where('product_id', $royal->id)->count());
        $this->assertSame(['stock_received'], StockMovement::query()->get()->map(fn ($move) => $move->reason->value)->unique()->all());
        $this->assertSame([], $this->accounts());
        $this->assertSame(0, Supplier::query()->count());
    }

    #[Test]
    public function a_price_is_kept_and_enters_the_accounts_once(): void
    {
        $fanta = $this->drink('Fanta');
        $this->held($fanta, 10);
        $token = (string) Str::uuid();

        $this->came([$fanta->id => ['quantity' => 30, 'unit_price' => 2]], ['token' => $token])->assertSessionHasNoErrors();
        $this->came([$fanta->id => ['quantity' => 30, 'unit_price' => 2]], ['token' => $token])->assertSessionHasNoErrors();

        $this->assertSame([40.0, 2.0], $this->stock($fanta));
        $this->assertEquals(['1200' => 80.0, '3000' => -80.0], $this->accounts());

        // Without a price the cost stays as it is known.
        $this->came([$fanta->id => ['quantity' => 5]])->assertSessionHasNoErrors();
        $this->assertSame([45.0, 2.0], $this->stock($fanta));
        $this->assertEquals(['1200' => 90.0, '3000' => -90.0], $this->accounts());
    }

    #[Test]
    public function a_drink_that_followed_dates_stops_following_them(): void
    {
        $cola = $this->drink('Cola', ['tracks_expiry' => true, 'tracks_batch' => true]);
        $this->held($cola, 5, 3);
        InventoryBatch::create(['product_id' => $cola->id, 'location_id' => $this->branch->id, 'batch_number' => 'OLD', 'expiry_date' => today()->subDay(),
            'received_quantity' => 5, 'available_quantity' => 5, 'unit_cost' => 3, 'base_unit_cost' => 3]);

        $this->came([$cola->id => ['quantity' => 12]])->assertSessionHasNoErrors();

        $this->assertSame([17.0, 3.0], $this->stock($cola));
        $this->assertFalse($cola->fresh()->tracks_expiry || $cola->fresh()->tracks_batch);
        $this->assertSame(0.0, (float) InventoryBatch::query()->sum('available_quantity'));
    }

    #[Test]
    public function only_ready_cold_drinks_are_listed_and_accepted(): void
    {
        $fanta = $this->drink('Fanta');
        $water = $this->drink('Water', ['sku' => 'PRD-ZGRJVIQJZA']);
        $juice = $this->drink('Juice');
        $burger = $this->drink('Burger', [], 'Burgers');
        $fresh = $this->drink('Fresh', ['sku' => 'PRD-43INMXWIZF'], 'Burgers');
        RestaurantMenuItem::create(['location_id' => $this->branch->id, 'product_id' => $juice->id, 'is_active' => true, 'inventory_mode' => 'recipe']);

        $page = $this->actingAs($this->admin)->get(route('procurement.receive'))->assertOk();
        $this->assertSame([$fanta->id, $fresh->id], $page->viewData('drinks')->pluck('id')->all());

        foreach ([$water, $juice, $burger] as $other) {
            $this->came([$fanta->id => ['quantity' => 1], $other->id => ['quantity' => 1]])->assertSessionHasErrors('drinks');
        }
        $this->came([$fanta->id => ['quantity' => '']])->assertSessionHasErrors('drinks');
        $this->came([$fanta->id => ['quantity' => 1.5]])->assertSessionHasErrors();
        $this->came([$fanta->id => ['quantity' => -2]])->assertSessionHasErrors();
        $this->assertSame(0, StockMovement::query()->count());
    }

    #[Test]
    public function receiving_needs_the_same_permissions_as_other_goods(): void
    {
        $fanta = $this->drink('Fanta');
        $this->actingAs(User::factory()->create())->post(route('procurement.receive.drinks'),
            ['token' => (string) Str::uuid(), 'location_id' => $this->branch->id, 'drinks' => [$fanta->id => ['quantity' => 5]]])->assertForbidden();
        $this->assertSame(0, StockMovement::query()->count());
    }

    #[Test]
    public function without_cold_drinks_the_page_stays_as_it_was(): void
    {
        $this->actingAs($this->admin)->get(route('procurement.receive'))->assertOk()->assertDontSee('مشروبات بالكمية');
    }
}
