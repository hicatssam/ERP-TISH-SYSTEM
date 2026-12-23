<?php

namespace Tests\Feature\Restaurant;

use App\Models\User;
use App\Support\PermissionUi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PosGranularPermissionMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const HOSPITALITY = [
        'restaurant_pos.hospitality.append_item',
        'restaurant_pos.hospitality.convert_item',
        'restaurant_pos.hospitality.convert_order',
    ];

    private const CANCELLATION = [
        'restaurant_pos.cancellation.confirmed',
        'restaurant_pos.cancellation.restore',
        'restaurant_pos.cancellation.retain',
        'restaurant_pos.cancellation.waste',
        'restaurant_pos.cancellation.split',
    ];

    private function clearPermissions(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }

    public function test_all_permissions_are_registered_and_documented(): void
    {
        $labels = PermissionUi::permissionLabels();

        foreach (array_merge(
            self::HOSPITALITY,
            self::CANCELLATION
        ) as $code) {
            $this->assertDatabaseHas('permissions', [
                'name' => $code,
                'guard_name' => 'web',
            ]);

            $this->assertArrayHasKey($code, $labels);

            $this->assertNotSame(
                '',
                trim(PermissionUi::permissionSection($code))
            );
        }
    }

    public function test_permissions_are_independent(): void
    {
        $user = User::factory()->create();

        $codes = array_merge(
            self::HOSPITALITY,
            self::CANCELLATION
        );

        foreach ($codes as $selected) {
            $user->syncPermissions([$selected]);

            $this->clearPermissions();

            $actor = $user->fresh();

            foreach ($codes as $code) {
                $this->assertSame(
                    $selected === $code,
                    $actor->checkPermissionTo($code, 'web'),
                    "Permission isolation: {$selected} / {$code}"
                );
            }
        }

        $user->syncPermissions([]);

        $this->clearPermissions();

        foreach ($codes as $code) {
            $this->assertFalse(
                $user->fresh()->checkPermissionTo($code, 'web')
            );
        }
    }

    public function test_hospitality_migration_preserves_existing_grants(): void
    {
        $this->verifyMigration(
            'restaurant_pos.complimentary.create',
            self::HOSPITALITY,
            '2026_12_22_220000_add_granular_hospitality_permissions.php'
        );
    }

    public function test_cancellation_migration_preserves_existing_grants(): void
    {
        $this->verifyMigration(
            'orders.cancel',
            self::CANCELLATION,
            '2026_12_22_220100_add_granular_cancellation_permissions.php'
        );
    }

    private function verifyMigration(
        string $legacy,
        array $codes,
        string $file
    ): void {
        $old = Permission::findOrCreate($legacy, 'web');

        $allowedRole = Role::findOrCreate(
            'QA Allowed Role', 'web'
        );

        $deniedRole = Role::findOrCreate(
            'QA Denied Role', 'web'
        );

        $allowedRole->givePermissionTo($old);

        $roleUser = User::factory()->create();
        $roleUser->assignRole($allowedRole);

        $directUser = User::factory()->create();
        $directUser->givePermissionTo($old);

        $deniedUser = User::factory()->create();
        $deniedUser->assignRole($deniedRole);

        $unassignedUser = User::factory()->create();

        $tables = config('permission.table_names');

        $ids = DB::table($tables['permissions'])
            ->whereIn('name', $codes)
            ->where('guard_name', 'web')
            ->pluck('id');

        DB::table($tables['role_has_permissions'])
            ->whereIn('permission_id', $ids)->delete();

        DB::table($tables['model_has_permissions'])
            ->whereIn('permission_id', $ids)->delete();

        DB::table($tables['permissions'])
            ->whereIn('id', $ids)->delete();

        $this->clearPermissions();

        $migration = require database_path(
            'migrations/'.$file
        );

        $migration->up();

        $this->clearPermissions();

        foreach ($codes as $code) {
            $this->assertTrue(
                $roleUser->fresh()
                    ->checkPermissionTo($code, 'web')
            );

            $this->assertTrue(
                $directUser->fresh()
                    ->checkPermissionTo($code, 'web')
            );

            $this->assertFalse(
                $deniedUser->fresh()
                    ->checkPermissionTo($code, 'web')
            );

            $this->assertFalse(
                $unassignedUser->fresh()
                    ->checkPermissionTo($code, 'web')
            );
        }

        $this->assertTrue(
            $roleUser->fresh()
                ->checkPermissionTo($legacy, 'web')
        );

        $this->assertTrue(
            $directUser->fresh()
                ->checkPermissionTo($legacy, 'web')
        );

        $allowedRole->fresh()->revokePermissionTo(
            $codes[0]
        );

        $this->clearPermissions();

        $this->assertFalse(
            $roleUser->fresh()
                ->checkPermissionTo($codes[0], 'web')
        );

        foreach (array_slice($codes, 1) as $code) {
            $this->assertTrue(
                $roleUser->fresh()
                    ->checkPermissionTo($code, 'web')
            );
        }
    }
}
