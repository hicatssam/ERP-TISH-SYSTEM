#!/bin/bash
# What the live system holds, to prepare a stock count written on paper or in Excel.
#
#   live-stock.sh list ["2026-12-23 21:12"]   read-only: every material with its unit, balance,
#                       unsettled sales, and what moved since the given restaurant time
#
# The list is saved in this repository under storage/app (never in Git). It holds no
# customer data. Run as root. SITE=/path overrides the site folder.
set -uo pipefail
umask 022

SITE=${SITE:-/home/user/htdocs/srv2185190.hstgr.cloud}
PHP=${PHP:-php}
REPO=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
OUT=$REPO/storage/app/live-stock.txt
[ -f "$SITE/artisan" ] || { echo "STOP: site not found: $SITE" >&2; exit 1; }
OWNER=$(stat -c %U "$SITE/artisan")

run() {
    local as=(); [ "$(id -un)" = "$OWNER" ] || as=(runuser -u "$OWNER" --)
    (cd "$SITE" && "${as[@]}" "$PHP" -- "$@") <<'PHP'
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

case "${1:-}" in
    list)
        since=${2:-$(date -d yesterday +%F) 00:00}
        text=$(run "$since") && [ "${text##*$'\n'}" = end ] || { echo "$text" | tail -5; echo "STOP: the list was not finished; nothing was changed."; exit 1; }
        printf '%s\n' "$text" > "$OUT" && chown --reference="$REPO" "$OUT"
        echo "Saved $(printf '%s\n' "$text" | wc -l) lines to $OUT. Nothing was changed on the site." ;;
    *) sed -n '2,10p' "$0"; exit 2 ;;
esac
