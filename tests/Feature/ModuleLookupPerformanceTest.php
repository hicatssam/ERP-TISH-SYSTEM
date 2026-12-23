<?php

namespace Tests\Feature;

use App\Services\ModuleService;
use App\Support\InstalledTables;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ModuleLookupPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        InstalledTables::forget();
        parent::tearDown();
    }

    public function test_a_missing_table_is_checked_again_after_it_is_created(): void
    {
        $this->assertFalse(InstalledTables::has('installed_tables_probe'));

        Schema::create('installed_tables_probe', fn (Blueprint $table) => $table->id());

        $this->assertTrue(InstalledTables::has('installed_tables_probe'));
    }

    public function test_repeated_module_checks_read_the_schema_once(): void
    {
        InstalledTables::forget();
        $modules = app(ModuleService::class);
        $schemaQueries = 0;
        DB::listen(function ($query) use (&$schemaQueries): void {
            // SQLite and MySQL keep their table lists under different names.
            if (preg_match('/sqlite_master|information_schema/', $query->sql)) {
                $schemaQueries++;
            }
        });

        $first = $modules->isEnabled('restaurant');
        $afterFirst = $schemaQueries;
        $this->assertGreaterThan(0, $afterFirst);
        for ($i = 0; $i < 20; $i++) {
            $this->assertSame($first, $modules->isEnabled('restaurant'));
        }

        $this->assertSame($afterFirst, $schemaQueries);
    }

    public function test_the_module_registry_is_unpacked_once_per_request_and_never_goes_stale(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $reads = 0;
        Event::listen(CacheHit::class, function (CacheHit $event) use (&$reads): void {
            $reads += $event->key === 'modules:registry:v1' ? 1 : 0;
        });
        $states = [];
        Route::get('/_test/modules', function (ModuleService $modules) use (&$states) {
            $states[] = $modules->isEnabled('loyalty');
            // Switching a module is visible at once, even in the same request.
            $modules->setEnabled('loyalty', ! $states[0]);
            $states[] = $modules->isEnabled('loyalty');
        });
        Route::get('/_test/modules/again', function (ModuleService $modules) use (&$states, &$reads) {
            $reads = 0;
            for ($i = 0; $i < 20; $i++) {
                $modules->get('loyalty');
            }
            $states[] = $modules->isEnabled('loyalty');
        });

        $this->get('/_test/modules')->assertOk();
        $this->get('/_test/modules/again')->assertOk();

        $this->assertLessThanOrEqual(1, $reads);
        $this->assertSame([$states[0], ! $states[0], ! $states[0]], $states);
    }
}
