<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TishRetiredCakeRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_pages_are_closed_even_for_an_administrator(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Admin', 'web'));
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! preg_match('/^(cake-orders|showroom-(cake|sweets|daily)[a-z-]*|reports\.(showroom-sweets-requests|tomorrow-preparation))(\.|$)/', $name)
                || ! in_array('GET', $route->methods(), true)
                || $route->parameterNames() !== []) {
                continue;
            }

            $this->actingAs($admin)->get('/'.ltrim($route->uri(), '/'))->assertNotFound();
            $checked++;
        }

        $this->assertGreaterThan(5, $checked);
    }

    public function test_restaurant_pages_are_not_affected(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Admin', 'web'));

        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
    }
}
