#!/bin/bash
# The roles screen lists only the permissions registered in the database. This
# finds the cashier permissions the code asks for that were never registered.
#
#   live-permissions.sh check   read-only: what is missing, and what cashier roles have
#   live-permissions.sh cashiers  read-only: each cashier account, what is ready and what is not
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

if ($argv[1] === 'cashiers') {
    $yes = fn ($ok) => $ok ? 'yes' : 'NO';
    $setting = fn ($key, $default) => (bool) App\Models\SystemSetting::get($key, $default) ? 'on' : 'off';
    $module = fn ($code) => app(App\Services\ModuleService::class)->isEnabled($code) ? 'on' : 'off';
    echo 'Attendance: ', $setting('attendance_enabled', true), '; button on the cashier screen: ', $setting('attendance_pos_punch_enabled', true),
        '; modules: cashier ', $module('restaurant_pos'), ', kitchen ', $module('kitchen'), "\n\n";
    $inBranch = [];
    $users = App\Models\User::query()->with(['roles.permissions', 'permissions', 'employee'])->orderBy('id')->get()
        ->filter(fn ($u) => ! $u->isAdmin() && $u->checkPermissionTo('restaurant_pos.use', 'web')
            || $u->roles->contains(fn ($r) => (int) $r->id === 3));
    echo "Accounts that sell (admins left out): {$users->count()}\n";
    foreach ($users as $u) {
        $e = $u->employee;
        $branch = $u->primaryLocation();
        $problems = array_keys(array_filter([
            'account is switched off' => ! $u->is_active,
            'account is locked now' => $u->login_locked_until && Illuminate\Support\Carbon::parse($u->login_locked_until)->isFuture(),
            'must change the password at next login' => $u->must_change_password,
            'no employee: attendance and the cash shift cannot work' => ! $e,
            'employee is not active: attendance cannot work' => $e && ! $e->isActive(),
            'no main branch: the cashier screen cannot open' => $e && ! $branch,
            'main branch is switched off' => $branch && ! $branch->is_active,
            'more than one role' => $u->roles->count() > 1,
            'another account uses the same employee' => $e && App\Models\User::query()->where('employee_id', $e->id)->count() > 1,
            'cannot open a cash shift' => ! App\Support\CashSessionPermissions::allows($u, 'open_own'),
            'cannot close own cash shift' => ! App\Support\CashSessionPermissions::allows($u, 'close_own'),
        ]));
        $open = $e ? App\Models\CashSession::query()->where('employee_id', $e->id)->where('status', 'open')->latest('opened_at')->first() : null;
        echo "\n#{$u->id} {$u->username}: role ", $u->roles->pluck('name')->implode(' + ') ?: 'none',
            '; employee ', $e?->full_name ?? '-', '; branch ', $branch?->name ?? '-',
            '; cashier screen only: ', $yes(App\Support\TishCashierMode::applies($u)),
            '; last login ', $u->last_login_at ?? 'never', '; open shift since ', $open?->opened_at?->format('Y-m-d H:i') ?? '-', "\n";
        echo $problems ? "  To fix:\n".$list($problems) : "  Ready.\n";
        if ($u->permissions->isNotEmpty()) echo "  Granted to this account besides its role:\n", $list($u->permissions->pluck('name'));
        if ($branch) $inBranch[$branch->id] = $branch;
    }
    $sensitive = ['cash_sessions.view_others', 'cash_sessions.close_others', 'cash_sessions.report_others', 'restaurant_pos.discount.approve',
        'restaurant_pos.customer_screen.settings', 'restaurant_pos.customer_screen.media', 'restaurant_pos.cancellation.retain',
        'restaurant_pos.cancellation.waste', 'restaurant_pos.cancellation.confirmed', 'restaurant_pos.complimentary.create',
        'restaurant_pos.payments.approve', 'payments.verify', 'payments.refund', 'invoices.view', 'roles.manage', 'users.manage', 'settings.manage'];
    foreach ($users->flatMap->roles->unique('id') as $role) {
        $has = $role->permissions->pluck('name')->sort()->values();
        echo "\nRole {$role->name} (id {$role->id}): {$has->count()} permissions\n  Sensitive ones it has:\n", $list($has->intersect($sensitive)),
            "  Other permissions outside the cashier list:\n", $list($has->diff($needed)->diff($sensitive)),
            "  Cashier permissions it lacks:\n", $list($needed->intersect($registered)->diff($has));
    }
    foreach ($inBranch as $branch) {
        $unpaid = app(App\Services\Restaurant\PosShiftService::class)->unpaid($branch);
        echo "\nBranch {$branch->name}: {$unpaid['count']} unpaid invoices, {$unpaid['total']} in all\n";
    }
    echo "\nNothing was changed.\n";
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
    cashiers) run cashiers ;;
    add)
        run check || exit 1
        read -r -p "Register the missing permissions above, without granting them to anyone? Type YES: " answer
        [ "$answer" = YES ] || { echo "Cancelled; nothing was changed."; exit 1; }
        run add ;;
    *) sed -n '2,11p' "$0"; exit 2 ;;
esac
