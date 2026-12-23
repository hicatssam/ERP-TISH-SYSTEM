<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessProfileArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(DatabaseSeeder::class)->seedArchitectureRegistryOnly();
    }

    public function test_business_profiles_are_registered(): void
    {
        foreach (['restaurant','cafe','clothing','shoes','retail','general_trading','manufacturing'] as $code) {
            $this->assertDatabaseHas('business_profiles', ['code' => $code]);
        }
        $this->assertDatabaseMissing('business_profiles', ['code' => 'bakery_sweets']);
    }

    public function test_no_profile_offers_the_retired_bakery_modules(): void
    {
        foreach (BusinessProfile::query()->with('modules')->get() as $profile) {
            $codes = $profile->modules->pluck('code')->all();
            $this->assertNotContains('cake_orders', $codes, $profile->code);
            $this->assertNotContains('bakery', $codes, $profile->code);
        }

        $restaurant = BusinessProfile::query()->where('code', 'restaurant')->firstOrFail()
            ->modules()->pluck('modules.code')->all();
        foreach (['inventory', 'purchasing', 'finance', 'restaurant_tables'] as $code) {
            $this->assertContains($code, $restaurant);
        }
    }
}
