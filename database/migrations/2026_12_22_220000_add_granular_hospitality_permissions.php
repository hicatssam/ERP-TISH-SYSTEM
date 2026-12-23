<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const OLD = 'restaurant_pos.complimentary.create';

    private const NEW = [
        'restaurant_pos.hospitality.append_item',
        'restaurant_pos.hospitality.convert_item',
        'restaurant_pos.hospitality.convert_order',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $tables = config('permission.table_names');

            $permissions = $tables['permissions'];
            $rolePivot = $tables['role_has_permissions'];
            $modelPivot = $tables['model_has_permissions'];

            $old = DB::table($permissions)
                ->where('name', self::OLD)
                ->where('guard_name', 'web')
                ->first();

            // Fresh databases may not have been seeded yet.
            // Never grant permissions without a legacy grant.

            foreach (self::NEW as $name) {
                $existing = DB::table($permissions)
                    ->where('name', $name)
                    ->where('guard_name', 'web')
                    ->exists();

                if ($existing) {
                    throw new RuntimeException(
                        'Unexpected existing permission: '.$name
                    );
                }
            }

            $roles = ($old
                ? DB::table($rolePivot)
                    ->where('permission_id', $old->id)
                    ->get()
                : collect());

            $models = ($old
                ? DB::table($modelPivot)
                    ->where('permission_id', $old->id)
                    ->get()
                : collect());

            foreach (self::NEW as $name) {
                $id = DB::table($permissions)->insertGetId([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($roles as $role) {
                    $row = (array) $role;
                    $row['permission_id'] = $id;

                    DB::table($rolePivot)->insert($row);
                }

                foreach ($models as $model) {
                    $row = (array) $model;
                    $row['permission_id'] = $id;

                    DB::table($modelPivot)->insert($row);
                }
            }
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Permission rollback requires explicit review of role grants.'
        );
    }
};
