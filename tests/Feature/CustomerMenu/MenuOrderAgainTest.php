<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Location;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** An earlier order goes back in the basket from its own secret link, and orders nothing by itself. */
class MenuOrderAgainTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    private const TOKEN = 'again-token-000000000000000001';

    private function again(mixed $token, ?Location $branch = null): ?array
    {
        auth()->logout();
        return $this->get(route('customer-menu.cart', [($branch ?? $this->branch)->code, 'again' => $token]))->assertOk()->viewData('again');
    }

    public function test_the_basket_receives_the_choices_and_never_an_old_price(): void
    {
        $this->openRestaurant();
        $order = $this->sale();
        $order->forceFill(['order_source' => 'customer_menu', 'public_token' => self::TOKEN])->save();
        $group = ModifierGroup::create(['code' => 'G', 'name' => 'Extra', 'selection_type' => 'multiple', 'min_selections' => 0, 'max_selections' => 3, 'is_active' => true]);
        $cheese = Modifier::create(['modifier_group_id' => $group->id, 'code' => 'C', 'name' => 'Cheese', 'price_delta' => 3, 'is_active' => true]);
        $order->items()->orderBy('id')->first()->modifiers()->create(['modifier_group_id' => $group->id, 'modifier_id' => $cheese->id,
            'group_name_snapshot' => 'Extra', 'modifier_name_snapshot' => 'Cheese', 'price_delta_snapshot' => 3, 'quantity' => 2, 'total_delta_snapshot' => 6]);
        $orders = \App\Models\Order::query()->count();

        $this->assertSame([
            ['id' => $this->dishes[0]->id, 'name' => $this->dishes[0]->name, 'quantity' => 2, 'options' => ['variantId' => null, 'modifiers' => [['modifier_id' => $cheese->id, 'quantity' => 2]]]],
            ['id' => $this->dishes[1]->id, 'name' => $this->dishes[1]->name, 'quantity' => 1, 'options' => ['variantId' => null, 'modifiers' => []]],
        ], $this->again(self::TOKEN));
        $this->assertSame($orders, \App\Models\Order::query()->count());
    }

    public function test_only_a_menu_orders_own_link_in_its_own_branch_opens_it(): void
    {
        $this->openRestaurant();
        $order = $this->sale();
        $order->forceFill(['public_token' => self::TOKEN])->save();
        $this->assertNull($this->again(self::TOKEN), 'a cashier order');
        $order->forceFill(['order_source' => 'customer_menu'])->save();
        $this->assertNotNull($this->again(self::TOKEN));
        $other = Location::create(['name' => 'Other', 'code' => 'OT', 'type' => 'branch', 'is_active' => true]);
        $this->assertNull($this->again(self::TOKEN, $other));
        foreach (['', (string) $order->id, $order->order_number, 'x', ['a'], self::TOKEN.'0'] as $wrong) $this->assertNull($this->again($wrong));
        $this->assertNull($this->get(route('customer-menu.cart', $this->branch->code))->viewData('again'));
    }
}
