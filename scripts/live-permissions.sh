#!/bin/bash
# The roles screen lists only the permissions registered in the database. This
# finds the cashier permissions the code asks for that were never registered.
#
#   live-permissions.sh check   read-only: what is missing, and what cashier roles have
#   live-permissions.sh add     registers the missing ones (asks first)
#
# Nothing is granted to any role or user here: that stays a decision on the roles
# screen. Run as root. SITE=/path overrides the site folder.
set -uo pipefail
umask 022

SITE=${SITE:-/home/user/htdocs/srv2185190.hstgr.cloud}
PHP=${PHP:-php}
[ -f "$SITE/artisan" ] || { echo "STOP: site not found: $SITE" >&2; exit 1; }
OWNER=$(stat -c %U "$SITE/artisan")

run() {
    local as=(); [ "$(id -un)" = "$OWNER" ] || as=(runuser -u "$OWNER" --)
    (cd "$SITE" && "${as[@]}" "$PHP" -- "$1") <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Support\ActivityModules;
use App\Support\PermissionUi;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

$list = fn ($codes) => collect($codes)->map(fn ($c) => "    $c\n")->implode('') ?: "    none\n";
$needed = collect(array_keys(PermissionUi::permissionLabels()))
    ->filter(fn ($c) => preg_match('/^(restaurant_pos|restaurant_tables|orders|cash_sessions)\.|^payments\.record$/', $c))
    ->sort()->values();
$registered = Permission::query()->where('guard_name', 'web')->pluck('name');
$missing = $needed->diff($registered)->values();

if ($argv[1] === 'add') {
    DB::transaction(fn () => $missing->each(fn ($c) => Permission::query()->create(['name' => $c, 'guard_name' => 'web'])));
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    echo 'Registered now: ', $missing->count(), "\n", $list($missing), "No role was changed. Grant them from the roles screen.\n";
    exit;
}

echo 'Cashier permissions registered: ', $needed->count() - $missing->count(), ' of ', $needed->count(), "\n";
echo "Not registered, so the roles screen cannot show them:\n", $list($missing);
echo "Registered, but hidden because their module is switched off:\n",
    $list($needed->intersect($registered)->reject(fn ($c) => ActivityModules::permissionEnabled($c)));
$roles = Role::query()->where('guard_name', 'web')->with('permissions')->withCount('users')->orderBy('id')->get()
    ->filter(fn ($r) => ! in_array(strtolower($r->name), ['admin', 'super-admin'], true)
        && ($r->id === 3 || $r->permissions->contains('name', 'restaurant_pos.use')));
foreach ($roles as $role) {
    echo "Role {$role->name} (id {$role->id}, users {$role->users_count}) does not have:\n",
        $list($needed->intersect($registered)->diff($role->permissions->pluck('name')));
}
PHP
}

case "${1:-}" in
    check) run check ;;
    add)
        run check || exit 1
        read -r -p "Register the missing permissions above, without granting them to anyone? Type YES: " answer
        [ "$answer" = YES ] || { echo "Cancelled; nothing was changed."; exit 1; }
        run add ;;
    *) sed -n '2,10p' "$0"; exit 2 ;;
esac
