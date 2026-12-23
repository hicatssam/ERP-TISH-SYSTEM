<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Models\User;

return new class extends Migration
{
    private const CODES = [
        'restaurant_pos.cancellation.confirmed',
        'restaurant_pos.cancellation.restore',
        'restaurant_pos.cancellation.retain',
        'restaurant_pos.cancellation.waste',
        'restaurant_pos.cancellation.split',
    ];

    public function up(): void
    {
        $old = Permission::query()
            ->where('name', 'orders.cancel')
            ->where('guard_name', 'web')
            ->first();

        foreach (self::CODES as $code) {
            $permission = Permission::findOrCreate($code, 'web');

            if (!$old) {
                continue;
            }

            Role::query()
                ->where('guard_name', 'web')
                ->whereHas('permissions', fn ($q) =>
                    $q->where('permissions.id', $old->id)
                )
                ->each(fn ($role) =>
                    $role->givePermissionTo($permission)
                );

            User::query()
                ->whereHas('permissions', fn ($q) =>
                    $q->where('permissions.id', $old->id)
                )
                ->each(fn ($user) =>
                    $user->givePermissionTo($permission)
                );
        }

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', self::CODES)
            ->delete();

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
};
