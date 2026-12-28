<?php

namespace Tests\Feature\Admin;

use App\Support\StaffDoor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** While the protection is on, a stranger does not even see the sign-in page. */
class StaffDoorTest extends TestCase
{
    use RefreshDatabase, SellsAtTheRestaurant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
    }

    public function test_nothing_changes_until_the_manager_switches_it_on(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_a_stranger_sees_no_sign_in_page_and_customers_see_no_change(): void
    {
        StaffDoor::turnOn();
        $this->get('/')->assertRedirect(route('customer-menu.index'));
        foreach (['/login', '/dashboard', '/restaurant/pos', '/settings', '/orders'] as $page) {
            $this->get($page)->assertNotFound()->assertDontSee('login')->assertDontSee('staff');
        }
        $this->getJson('/restaurant/pos/qr-orders')->assertNotFound();
        $this->post('/login', ['login' => $this->admin->username, 'password' => 'password'])->assertNotFound();
        $this->assertGuest();
        $this->get(route('customer-menu.show', $this->branch->code))->assertOk();
        $this->get(route('customer-menu.products', $this->branch->code))->assertOk();
        $this->get('/up')->assertOk();
    }

    public function test_the_staff_link_opens_the_sign_in_page_on_that_device_only(): void
    {
        StaffDoor::turnOn();
        $this->get('/staff/'.str_repeat('a', 40))->assertNotFound()->assertCookieMissing(StaffDoor::COOKIE);
        $mark = $this->get(StaffDoor::link())->assertRedirect(route('login'))->getCookie(StaffDoor::COOKIE)->getValue();
        $this->withCookie(StaffDoor::COOKIE, $mark)->get('/login')->assertOk();
        $this->withCookie(StaffDoor::COOKIE, $mark)->get('/dashboard')->assertRedirect(route('login'));
        $this->withCookie(StaffDoor::COOKIE, 'x'.$mark)->get('/login')->assertNotFound();

        StaffDoor::renew();
        $this->withCookie(StaffDoor::COOKIE, $mark)->get('/login')->assertNotFound();
    }

    public function test_whoever_is_signed_in_when_it_is_switched_on_keeps_the_device(): void
    {
        $this->actingAs($this->admin)->post(route('settings.staff-door.update'), ['action' => 'on'])
            ->assertRedirect(route('settings.staff-door'))->assertCookie(StaffDoor::COOKIE);
        $this->get(route('settings.staff-door'))->assertOk()->assertSee(StaffDoor::link());

        $mark = $this->actingAs($this->cashier->fresh())->get('/restaurant/pos')->assertOk()->getCookie(StaffDoor::COOKIE)->getValue();
        Auth::logout();
        $this->withCookie(StaffDoor::COOKIE, $mark)->get('/login')->assertOk();
    }

    public function test_only_an_administrator_sees_or_changes_the_link(): void
    {
        $this->cashier->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('settings.manage', 'web'));
        $this->cashier->syncRoles([]);
        $this->actingAs($this->cashier->fresh())->get(route('settings.staff-door'))->assertForbidden();
        $this->post(route('settings.staff-door.update'), ['action' => 'on'])->assertForbidden();
        $this->assertFalse(StaffDoor::isOn());
    }

    public function test_the_command_is_the_way_back_in(): void
    {
        StaffDoor::turnOn();
        $this->artisan('staff-door')->expectsOutputToContain(StaffDoor::link())->assertSuccessful();
        $this->artisan('staff-door', ['action' => 'off'])->assertSuccessful();
        $this->get('/login')->assertOk();
    }

    public function test_every_signed_in_route_passes_the_door(): void
    {
        $this->get('/up'); // loads the middleware groups
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $all = Route::gatherRouteMiddleware($route);
            $auth = array_filter($all, fn ($m) => is_string($m) && str_starts_with($m, \Illuminate\Auth\Middleware\Authenticate::class));
            if ($auth === []) {
                continue;
            }
            $checked++;
            $door = array_search(\App\Http\Middleware\GuardStaffDoor::class, $all, true);
            $this->assertNotFalse($door, $route->uri());
            $this->assertLessThan(array_key_first($auth), $door, $route->uri());
        }
        $this->assertGreaterThan(300, $checked);
    }
}
