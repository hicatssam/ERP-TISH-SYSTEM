<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Support\PosManagerDiscountGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** The manager sets how far each role may discount; the server keeps to it. */
class RoleDiscountLimitTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        $this->role = Role::findByName('Cashier', 'web');
        $this->role->givePermissionTo(Permission::findOrCreate('restaurant_pos.discount.percentage', 'web'));
        foreach (['roles.view', 'roles.update', 'restaurant_pos.discount.approve'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    private function discount(string $type, float $value)
    {
        return $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.orders.store'), $this->order([
            'discount_type' => $type, 'discount_value' => $value, 'discount_reason' => 'خصم خاص لزبون دائم',
        ]));
    }

    private function saveLimit($percentage, $fixed, $by = null, ?Role $role = null)
    {
        return $this->actingAs(($by ?? $this->admin)->fresh())->from(route('roles.index'))
            ->post(route('roles.discount-limits'), ['limits' => [($role ?? $this->role)->id => ['percentage' => $percentage, 'fixed' => $fixed]]]);
    }

    public function test_the_cashier_can_discount_up_to_the_limit_of_the_role_and_no_further(): void
    {
        $this->discount('percentage', 20)->assertJsonValidationErrors('discount_value');
        $this->saveLimit(20, 30)->assertRedirect(route('roles.index'))->assertSessionHasNoErrors();

        $this->discount('percentage', 20)->assertSuccessful();
        $this->assertEqualsWithDelta(28, (float) Order::query()->latest('id')->first()->total_amount, 0.001);
        $this->discount('percentage', 20.5)->assertJsonValidationErrors('discount_value');
        $this->discount('fixed', 30)->assertSuccessful();
        $this->discount('fixed', 30.5)->assertJsonValidationErrors('discount_value');
        $this->assertSame(2, Order::query()->count());
        $this->actingAs($this->cashier->fresh())->get(route('restaurant.pos.index'))->assertOk()
            ->assertSee('sensitiveDiscountPercentage = 20', false)->assertSee('sensitiveDiscountFixed = 30', false);
        $this->assertSame($this->admin->id, ActivityLog::query()->where('action', 'roles.discount_limits_updated')->sole()->user_id);
    }

    public function test_zero_stops_discounts_and_empty_boxes_return_to_the_general_limit(): void
    {
        $this->saveLimit(0, 0);
        $this->discount('fixed', 1)->assertJsonValidationErrors('discount_value');
        $this->saveLimit(null, null)->assertSessionHasNoErrors();
        $this->assertSame([], PosManagerDiscountGuard::roleLimits());
        $this->discount('percentage', 10)->assertSuccessful();
        $this->discount('percentage', 11)->assertJsonValidationErrors('discount_value');
    }

    public function test_wrong_numbers_change_nothing(): void
    {
        foreach ([[101, 20], [-1, 20], [15, null], [null, 15], ['x', 5]] as [$percentage, $fixed]) {
            $this->saveLimit($percentage, $fixed)->assertSessionHasErrors();
        }
        $this->actingAs($this->admin)->post(route('roles.discount-limits'), ['limits' => [99999 => ['percentage' => 5, 'fixed' => 5]]])->assertStatus(422);
        $this->assertSame([], PosManagerDiscountGuard::roleLimits());
    }

    public function test_only_who_edits_roles_sets_limits_and_never_above_their_own(): void
    {
        $this->saveLimit(50, 50, $this->cashier)->assertForbidden();
        $helper = $this->person('مسؤول الأدوار');
        $helper->givePermissionTo('roles.view', 'roles.update');
        $this->saveLimit(50, 5, $helper)->assertForbidden();
        $this->saveLimit(5, 50, $helper)->assertForbidden();
        $this->saveLimit(8, 15, $helper)->assertRedirect(route('roles.index'));
        $this->assertEquals([$this->role->id => ['percentage' => 8.0, 'fixed' => 15.0]], PosManagerDiscountGuard::roleLimits());
    }

    public function test_the_widest_role_counts_and_a_manager_has_no_limit(): void
    {
        $senior = Role::findOrCreate('كاشير أول', 'web');
        $this->saveLimit(5, 5);
        $this->saveLimit(25, 40, null, $senior);
        $this->assertEquals(['percentage' => 5, 'fixed' => 5], PosManagerDiscountGuard::limitsFor($this->cashier->fresh()));
        $this->cashier->assignRole($senior);
        $this->assertEquals(['percentage' => 25, 'fixed' => 40], PosManagerDiscountGuard::limitsFor($this->cashier->fresh()));
        $this->assertFalse(PosManagerDiscountGuard::requiresApproval(['discount_type' => 'percentage', 'discount_value' => 90], $this->admin->fresh()));
    }

    public function test_the_roles_page_shows_each_limit(): void
    {
        $this->saveLimit(20, 30);
        $page = fn () => $this->actingAs($this->admin->fresh())->get(route('roles.index'))->assertOk();
        $page()->assertSee('حد الخصم لكل دور')->assertSee("limits[{$this->role->id}][percentage]", false)->assertSee('value="20"', false);
        $this->role->givePermissionTo('restaurant_pos.discount.approve');
        $page()->assertDontSee("limits[{$this->role->id}][percentage]", false)->assertSee('مفعّلة لهذا الدور');
    }
}
