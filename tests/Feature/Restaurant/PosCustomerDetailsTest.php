<?php

namespace Tests\Feature\Restaurant;

use App\Http\Middleware\EnsureModuleEnabled;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PosCustomerDetailsTest extends TestCase
{
    use RefreshDatabase;

    private Location $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureModuleEnabled::class);
        $this->branch = $this->location('ONE');
    }

    private function location(string $code): Location
    {
        return Location::create(['name' => 'Branch '.$code, 'code' => $code, 'type' => 'branch', 'is_active' => true]);
    }

    private function cashier(string ...$extra): User
    {
        $user = User::factory()->create();
        $user->employee->locations()->attach($this->branch->id, ['is_primary' => true]);
        foreach (['restaurant.view', 'restaurant_pos.use', ...$extra] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }

    private function customer(array $data = []): Customer
    {
        return Customer::create($data + ['location_id' => $this->branch->id, 'customer_type' => 'individual',
            'scope' => 'branch', 'name' => 'Old name', 'phone' => '0599000001', 'notes' => 'Keep me']);
    }

    public function test_the_cashier_corrects_contact_details_only_and_it_is_logged(): void
    {
        $customer = $this->customer();
        $cashier = $this->cashier('customers.update');

        $this->actingAs($cashier)->getJson(route('restaurant.pos.customers.details', $customer))
            ->assertOk()->assertJsonPath('customer.phone', '0599000001')->assertJsonMissingPath('customer.credit_limit');

        $this->patchJson(route('restaurant.pos.customers.details.update', $customer), [
            'name' => 'Right name', 'phone' => '0599000002', 'secondary_phone' => null, 'address' => 'Gaza',
            'allow_credit' => true, 'credit_limit' => 9000, 'scope' => 'global', 'location_id' => 99,
        ])->assertOk()->assertJsonPath('customer.name', 'Right name');

        $customer->refresh();
        $this->assertSame(['Right name', '0599000002', 'Gaza', 'Keep me', 'branch', $this->branch->id],
            [$customer->name, $customer->phone, $customer->address, $customer->notes, $customer->scope, $customer->location_id]);
        $this->assertFalse($customer->allow_credit);
        $this->assertNull($customer->credit_limit);

        $log = ActivityLog::where('action', 'restaurant.pos.customer_updated')->sole();
        $this->assertSame([$cashier->id, $customer->id], [$log->user_id, (int) $log->record_id]);
        $this->assertSame('Old name', $log->old_values['name']);

        // Saving the same values again writes nothing.
        $this->patchJson(route('restaurant.pos.customers.details.update', $customer), [
            'name' => 'Right name', 'phone' => '0599000002', 'address' => 'Gaza',
        ])->assertOk();
        $this->assertSame(1, ActivityLog::where('action', 'restaurant.pos.customer_updated')->count());
    }

    public function test_a_phone_of_another_customer_and_an_empty_name_are_refused(): void
    {
        $this->customer(['name' => 'Other', 'phone' => '0599000009']);
        $customer = $this->customer();
        $this->actingAs($this->cashier('customers.update'))
            ->patchJson(route('restaurant.pos.customers.details.update', $customer), ['name' => 'A', 'phone' => '0599000009'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->patchJson(route('restaurant.pos.customers.details.update', $customer), ['name' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertSame('Old name', $customer->fresh()->name);
    }

    public function test_it_needs_the_permission_the_branch_and_the_office_for_shared_customers(): void
    {
        $own = $this->customer();
        $foreign = $this->customer(['location_id' => $this->location('TWO')->id, 'phone' => '0599000003']);
        $shared = $this->customer(['customer_type' => 'company', 'scope' => 'global', 'phone' => '0599000004']);
        $try = fn (Customer $customer) => $this->patchJson(route('restaurant.pos.customers.details.update', $customer), ['name' => 'X']);

        $this->actingAs($this->cashier('customers.create', 'restaurant_pos.customers.create'));
        $try($own)->assertForbidden();
        $this->getJson(route('restaurant.pos.customers.details', $own))->assertForbidden();

        $this->actingAs($this->cashier('customers.update'));
        $try($foreign)->assertForbidden();
        $try($shared)->assertForbidden();
        $this->assertSame(3, Customer::where('name', 'Old name')->count());

        $this->actingAs($this->cashier('customers.update', 'customers.view_all'));
        $try($shared)->assertOk();
    }
}
