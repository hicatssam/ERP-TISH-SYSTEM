#!/bin/bash
# What the live system holds, to prepare a stock count written on paper or in Excel.
#
#   live-stock.sh list ["2026-12-23 21:12"]   read-only: every material with its unit, balance,
#                       unsettled sales, and what moved since the given restaurant time
#
#   live-stock.sh usage ["2026-11-26"]        read-only: what the dishes sold since that day should have
#                       used by today's recipes, what was deducted, and what came in or was counted
#
# Both are saved in this repository under storage/app (never in Git). They hold no
# customer data. Run as root. SITE=/path overrides the site folder.
set -uo pipefail
umask 022

SITE=${SITE:-/home/user/htdocs/srv2185190.hstgr.cloud}
PHP=${PHP:-php}
REPO=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
OUT=$REPO/storage/app/live-stock.txt
[ -f "$SITE/artisan" ] || { echo "STOP: site not found: $SITE" >&2; exit 1; }
OWNER=$(stat -c %U "$SITE/artisan")

site() { # site <arguments>, the PHP comes on stdin
    local as=(); [ "$(id -un)" = "$OWNER" ] || as=(runuser -u "$OWNER" --)
    (cd "$SITE" && "${as[@]}" "$PHP" -- "$@")
}

list() {
    site "$@" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Support\BusinessTime;
use Illuminate\Support\Facades\DB;

$since = BusinessTime::fromLocal($argv[1]);
$n = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.') ?: '0';
$line = fn (...$cells) => print(implode("\t", array_map(fn ($c) => str_replace(["\t", "\n", "\r"], ' ', (string) $c), $cells))."\n");
$materials = DB::table('products')->whereNull('deleted_at')->where(fn ($q) => $q->where('is_raw_material', 1)
    ->orWhereIn('id', DB::table('inventories')->where('quantity', '!=', 0)->select('product_id'))
    ->orWhereIn('id', DB::table('order_inventory_consumptions')->select('stock_product_id')))->orderBy('id')->get();

echo 'now ', BusinessTime::now()->format('Y-m-d H:i'), ', since ', $argv[1], "\n";
foreach (DB::table('locations')->where('is_active', 1)->orderBy('id')->get() as $place) {
    $stock = DB::table('inventories')->where('location_id', $place->id)->get()->keyBy('product_id');
    $sold = DB::table('order_inventory_consumptions as c')->join('orders as o', 'o.id', '=', 'c.order_id')
        ->where('c.location_id', $place->id)->whereNull('c.restored_at')->groupBy('c.stock_product_id')
        ->selectRaw("c.stock_product_id as id, SUM(c.consumed_quantity) as ever,
            SUM(CASE WHEN c.created_at >= ? THEN c.consumed_quantity ELSE 0 END) as since,
            SUM(CASE WHEN c.created_at >= ? AND c.inventory_mode = 'pos_deferred' THEN c.consumed_quantity ELSE 0 END) as since_pending,
            SUM(CASE WHEN c.inventory_mode = 'pos_deferred' AND o.status <> 'completed' THEN c.consumed_quantity ELSE 0 END) as open_pending",
            [$since, $since])->get()->keyBy('id');
    $moved = DB::table('stock_movements')->where('location_id', $place->id)->where('created_at', '>=', $since)
        ->where(fn ($q) => $q->whereNull('reference_type')->orWhere('reference_type', '!=', 'orders'))
        ->groupBy('product_id')->selectRaw('product_id, SUM(balance_after - balance_before) as net')->pluck('net', 'product_id');
    $counted = DB::table('stock_movements')->where('location_id', $place->id)
        ->whereIn('reason', ['stock_count_adjustment', 'opening_stock', 'manual_adjustment'])
        ->groupBy('product_id')->selectRaw('product_id, MAX(created_at) as at')->pluck('at', 'product_id');
    $recipes = DB::table('recipe_items as i')->join('recipes as r', 'r.id', '=', 'i.recipe_id')->where('r.is_active', 1)
        ->whereNull('r.deleted_at')->groupBy('i.ingredient_product_id')
        ->selectRaw('i.ingredient_product_id as id, COUNT(DISTINCT r.product_id) as n')->pluck('n', 'id');
    $balances = app(App\Services\Inventory\TishUsableStockService::class)->inspectMany(
        $materials->map(fn ($p) => (object) ['location_id' => $place->id, 'product_id' => $p->id]), (int) $place->id);

    echo "\n# place {$place->id} {$place->name}\n";
    $line('id', 'name', 'sku', 'unit', 'raw', 'active', 'balance', 'pending_sales', 'pending_open_orders', 'cost', 'follows_dates',
        'dated_batches', 'expired', 'undated', 'mismatch', 'in_recipes', 'sold_ever', 'sold_since', 'sold_since_pending', 'other_moves_since', 'last_count_utc');
    foreach ($materials as $p) {
        $b = $balances[$place->id.':'.$p->id];
        $s = $sold->get($p->id);
        $line($p->id, $p->name_ar ?: $p->name, $p->sku, $p->unit, $p->is_raw_material, $p->is_active, $n($b['on_hand']), $n($b['pending_pos_consumption']),
            $n($s->open_pending ?? 0), $n($stock->get($p->id)->unit_cost ?? 0), $p->tracks_expiry || $p->tracks_batch ? 1 : 0,
            $n($b['batch_total'] - $b['undated']), $n($b['expired']), $n($b['undated']), $b['batch_mismatch'] ? 1 : 0, $recipes[$p->id] ?? 0,
            $n($s->ever ?? 0), $n($s->since ?? 0), $n($s->since_pending ?? 0), $n($moved[$p->id] ?? 0), $counted[$p->id] ?? '-');
    }

    // Sold from the menu without taking any material: no recipe and no stock link.
    echo "\n# sold without taking stock, place {$place->id}: product, name, quantity, orders\n";
    DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')->where('o.location_id', $place->id)
        ->whereNull('o.deleted_at')->where('o.status', 'completed')->where('i.quantity', '>', 0)
        ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('order_inventory_consumptions as c')->whereColumn('c.order_item_id', 'i.id'))
        ->groupBy('i.product_id')->selectRaw('i.product_id, MAX(i.product_name) as name, SUM(i.quantity) as q, COUNT(DISTINCT i.order_id) as orders')
        ->orderByDesc('q')->get()->each(fn ($r) => $line($r->product_id, $r->name, $n($r->q), $r->orders));
}

echo "\n# packing rules: material, quantity, enabled, products, service types\n";
DB::table('tish_supply_rule_sets')->orderBy('id')->get()
    ->each(fn ($r) => $line($r->material_id, $r->quantity, $r->enabled, $r->product_ids, $r->service_types));
echo "end\n";
PHP
}

usage() {
    site "$@" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Services\Inventory\RecipeUsageService;
use App\Support\BusinessTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

$from = Carbon::createFromFormat('!Y-m-d', $argv[1])->toDateString();
$n = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.') ?: '0';
$line = fn (...$cells) => print(implode("\t", array_map(fn ($c) => str_replace(["\t", "\n", "\r"], ' ', (string) $c), $cells))."\n");
echo 'now ', BusinessTime::now()->format('Y-m-d H:i'), ', from ', $from, "\n";
foreach (DB::table('locations')->where('is_active', 1)->orderBy('id')->get() as $place) {
    echo "\n# place {$place->id} {$place->name}\n";
    echo "\n# orders: status, orders, with an active invoice, first, last (UTC)\n";
    $invoiced = DB::table('invoices')->where('status', 'active')->where('order_type', App\Enums\OrderType::Order->value)
        ->whereNull('deleted_at')->select('order_id')->distinct();
    DB::table('orders as o')->leftJoinSub($invoiced, 'v', 'v.order_id', '=', 'o.id')->where('o.location_id', $place->id)->whereNull('o.deleted_at')
        ->groupBy('o.status')->selectRaw('o.status, COUNT(*) as n, COUNT(v.order_id) as invoiced, MIN(o.created_at) as began, MAX(o.created_at) as ended')->get()
        ->each(fn ($r) => $line($r->status, $r->n, $r->invoiced, $r->began, $r->ended));

    echo "\n# dishes of the whole period: product, name, quantity, problem\n";
    $service = app(RecipeUsageService::class);
    foreach ($service->forPeriod((int) $place->id, $from, BusinessTime::today())['dishes'] as $dish) {
        $line($dish['product_id'], $dish['name'], $n($dish['quantity']), $dish['problem'] ?? '-');
    }
    echo "\n# use by day: day, material, name, unit, expected by recipes, deducted, wasted\n";
    for ($day = $from; $day <= BusinessTime::today(); $day = Carbon::parse($day)->addDay()->toDateString()) {
        foreach ($service->forPeriod((int) $place->id, $day, $day)['materials'] as $row) {
            $line($day, $row['product_id'], $row['name'], $row['unit'], $n($row['expected']), $n($row['deducted']), $n($row['wasted']));
        }
    }
    echo "\n# every other stock movement: time (UTC), material, reason, change, balance after, reference\n";
    DB::table('stock_movements')->where('location_id', $place->id)
        ->where(fn ($q) => $q->whereNull('reference_type')->orWhere('reference_type', '!=', 'orders'))->orderBy('id')->get()
        ->each(fn ($m) => $line($m->created_at, $m->product_id, $m->reason, $n($m->balance_after - $m->balance_before), $n($m->balance_after), $m->reference_type));
}
echo "\n# active recipes: dish, material, quantity, waste percent, makes\n";
DB::table('recipe_items as i')->join('recipes as r', 'r.id', '=', 'i.recipe_id')->where('r.is_active', 1)->whereNull('r.deleted_at')
    ->orderBy('r.product_id')->get(['r.product_id', 'i.ingredient_product_id', 'i.quantity', 'i.expected_waste_percent', 'r.yield_quantity'])
    ->each(fn ($r) => $line($r->product_id, $r->ingredient_product_id, $n($r->quantity), $n($r->expected_waste_percent), $n($r->yield_quantity)));
echo "end\n";
PHP
}

save() { # save <file> <text>
    [ "${2##*$'\n'}" = end ] || { echo "$2" | tail -5; echo "STOP: the list was not finished; nothing was changed."; exit 1; }
    printf '%s\n' "$2" > "$1" && chown --reference="$REPO" "$1"
    echo "Saved $(printf '%s\n' "$2" | wc -l) lines to $1. Nothing was changed on the site."
}

case "${1:-}" in
    list)
        text=$(list "${2:-$(date -d yesterday +%F) 00:00}"); save "$OUT" "$text" ;;
    usage)
        text=$(usage "${2:-2026-11-26}"); save "${OUT%stock.txt}usage.txt" "$text" ;;
    *) sed -n '2,13p' "$0"; exit 2 ;;
esac
