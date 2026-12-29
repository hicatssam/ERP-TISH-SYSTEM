<?php

namespace Tests\Feature\Restaurant;

use App\Models\LocationProduct;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** An item is announced as new to customers for its first two weeks on the menu. */
class NewMenuItemTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
    }

    /** @return array<string, bool> name => new, as the customer's page receives it */
    private function menu(): array
    {
        $items = $this->get(route('customer-menu.show', 'MN'))->assertOk()->viewData('menuItems');

        return collect($items)->mapWithKeys(fn (array $item): array => [$item['name'] => $item['is_new']])->all();
    }

    private function add(array $with = []): RestaurantMenuItem
    {
        $dish = Product::create(['category_id' => $this->dishes[0]->category_id, 'name' => 'Fresh', 'sku' => 'F', 'barcode' => 'F', 'base_selling_price' => 9, 'is_active' => true]);
        LocationProduct::query()->create(['location_id' => $this->branch->id, 'product_id' => $dish->id, 'is_available' => true]);
        $this->actingAs($this->admin)->post(route('restaurant.menu.store'), $with + ['location_id' => $this->branch->id,
            'product_id' => $dish->id, 'inventory_mode' => 'product'])->assertSessionHasNoErrors();

        return RestaurantMenuItem::query()->where('product_id', $dish->id)->sole();
    }

    public function test_items_already_on_the_menu_are_not_new(): void
    {
        $this->assertNotEmpty($this->menu());
        $this->assertNotContains(true, $this->menu());
    }

    public function test_an_added_item_is_new_for_two_weeks(): void
    {
        $this->add();
        $this->assertSame(['Fresh'], array_keys(array_filter($this->menu())));

        $this->at('2027-01-07 11:59');
        $this->assertTrue($this->menu()['Fresh']);
        $this->at('2027-01-07 12:01');
        $this->assertFalse($this->menu()['Fresh']);
    }

    public function test_the_manager_can_turn_the_mark_off_and_on(): void
    {
        $item = $this->add(['is_new' => 0]);
        $this->assertFalse($item->isNew());

        $save = fn (array $with) => $this->actingAs($this->admin)->put(route('restaurant.menu.update', $item->id),
            $with + ['location_id' => $this->branch->id, 'is_active' => 1, 'show_in_qr' => 1, 'is_available' => 1])->assertSessionHasNoErrors();
        $save(['is_new' => 1]);
        $until = $item->fresh()->new_until;
        $this->assertNotNull($until);

        // Another edit neither restarts the two weeks nor ends them.
        $this->at('2026-12-26 12:00');
        $save(['is_new' => 1]);
        $save([]);
        $this->assertEquals($until, $item->fresh()->new_until);

        $save(['is_new' => 0]);
        $this->assertFalse($item->fresh()->isNew());
    }

    private function press(array $with)
    {
        return $this->actingAs($this->admin)->post(route('restaurant.menu.new-items'), $with + ['location_id' => $this->branch->id]);
    }

    public function test_the_manager_can_stop_the_new_row_and_bring_it_back(): void
    {
        $item = $this->add();
        $this->press(['do' => 'hide'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($this->menu()['Fresh']);
        $this->assertTrue($item->fresh()->isNew());
        $this->actingAs($this->admin)->get(route('restaurant.menu.index'))->assertOk()->assertSee('متوقفة')->assertSee('تشغيل القسم');

        $this->press(['do' => 'show']);
        $this->assertTrue($this->menu()['Fresh']);
    }

    public function test_the_mark_can_be_ended_for_one_item_or_for_all(): void
    {
        $item = $this->add();
        $old = RestaurantMenuItem::query()->whereKeyNot($item->id)->firstOrFail();
        $old->update(['new_until' => now()->addDays(3)]);

        $this->press(['do' => 'end', 'item' => $item->id])->assertSessionHasNoErrors();
        $this->assertFalse($item->fresh()->isNew());
        $this->assertTrue($item->fresh()->is_active);
        $this->assertTrue($old->fresh()->isNew());
        $this->press(['do' => 'end', 'item' => $item->id])->assertNotFound();
        $this->press(['do' => 'end'])->assertSessionHasErrors('item');

        $this->press(['do' => 'end_all'])->assertSessionHasNoErrors();
        $this->assertNotContains(true, $this->menu());
    }

    public function test_only_who_manages_the_menu_may_stop_it(): void
    {
        $this->actingAs(\App\Models\User::factory()->create())->post(route('restaurant.menu.new-items'), ['do' => 'hide'])->assertForbidden();
        $this->assertTrue(\App\Http\Controllers\Restaurant\MenuNewItemsController::shown());
    }
}
