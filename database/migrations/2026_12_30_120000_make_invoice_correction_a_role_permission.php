<?php

use App\Services\Restaurant\PaidInvoiceCorrectionService;
use App\Support\TishCashierMode;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::findOrCreate(PaidInvoiceCorrectionService::PERMISSION, 'web');

        // Until now a tick on a cashier role did nothing. It must not start working
        // by itself: the manager ticks it again on the roles page.
        Role::query()->where('guard_name', 'web')->get()
            ->filter(fn (Role $role): bool => TishCashierMode::isCashierRole($role->name))
            ->each(fn (Role $role) => $role->revokePermissionTo($permission));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // The permission may be in use by managers, so it stays.
    }
};
