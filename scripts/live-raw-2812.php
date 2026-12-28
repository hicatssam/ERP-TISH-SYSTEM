<?php
// Makes every sale take raw materials, then takes off the balances what was sold since each was last filled.
// - a dish that holds a burger patty, a cheese finger or caramelised onion takes their raw materials itself,
//   so nobody has to write the kitchen's preparing down;
// - the eight dishes that have a recipe but sold from their own counter use the recipe;
// - onion gets its price, until the next purchase sets it.
// Fed to PHP by live-count-2312.sh (COUNT=live-raw-2812) from the site's folder: check = everything is rolled back.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\OrderType;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\ModifierIngredientAdjustment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Inventory\DishRecipeService;
use App\Services\Inventory\MenuDeductionService;
use App\Services\Inventory\ReconciliationDeferredService;
use App\Services\Inventory\StockEntryService;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use App\Support\BusinessTime;
use App\Support\StockUnit;
use Illuminate\Support\Facades\DB;

const NOTE = 'خصم المبيع من آخر تعبئة حسب الوصفات (28-12-2026)';
$apply = ($argv[1] ?? 'check') === 'apply';
$stop = function (string $why): never { fwrite(STDERR, "STOP: {$why}\n"); exit(1); };
$n = fn ($v): string => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.') ?: '0';

$made = [212 => 'TISH-SEMI-BEEF-PATTY-90', 213 => 'TISH-SEMI-BEEF-PATTY-140', 181 => 'TISH-RAW-CHEESE-STICKS', 184 => 'TISH-RAW-CARAMEL-ONION'];
$counter = [164, 161, 169, 158, 152, 154, 156, 159];
$onion = [98, 'BRG-ING-ONION', 7.0];
$counted = BusinessTime::fromLocal('2026-12-23 21:12:00')->format('Y-m-d H:i:s');
// material, SKU, filled at (UTC), what was filled then, whether that is the first movement (true) or a shelf count (false)
$filled = [
    [85, 'BRG-ING-BEEF', '2026-12-17 10:50:21', 141.5, true],
    [199, 'PRD-NNTROOCXDC', '2026-12-01 11:14:44', 10, true],
    [194, 'TISH-RAW-CRISPY-POTATO', '2026-12-09 13:03:03', 42.5, true],
    [112, 'BRG-ING-CRUMBS', $counted, 16, false],
    [186, 'TISH-RAW-SUGAR', $counted, 25, false],
    [187, 'TISH-RAW-BUTTER', $counted, 14, false],
];

$places = Location::query()->active()->orderBy('id')->get();
$place = $places->count() === 1 ? $places->first() : $stop('more than one active branch');
$actor = User::query()->where('is_active', true)->when($argv[2] ?? null, fn ($q, $name) => $q->where('username', $name))
    ->orderBy('id')->get()->first(fn (User $user): bool => $user->isAdmin()) ?? $stop('no active admin user');
if (DB::table('inventory_reconciliations')->where('notes', NOTE)->exists()) {
    $stop('this was already entered; nothing was changed');
}
if (! $apply) {
    // Nothing of a trial may reach a phone or a queue.
    Illuminate\Support\Facades\Notification::fake();
    Illuminate\Support\Facades\Mail::fake();
    Illuminate\Support\Facades\Queue::fake();
}

DB::beginTransaction();
try {
    $names = fn (int $id): string => Product::withTrashed()->find($id)?->name_ar ?? "#{$id}";
    echo "الفرع: {$place->name} — باسم: ".$actor->displayName()."\n\n";

    // 1. The recipes: what is made in the kitchen is replaced by what it is made of.
    $parts = [];
    foreach ($made as $id => $sku) {
        $product = Product::query()->find($id);
        $recipe = Recipe::query()->with('items')->where('product_id', $id)->approved()->active()->whereNull('product_variant_id')->orderByDesc('version')->first();
        if (! $product || $product->sku !== $sku || ! $recipe || (float) $recipe->yield_quantity <= 0) {
            $stop("no ready recipe for the prepared material #{$id}");
        }
        foreach ($recipe->items as $item) {
            $parts[$id][(int) $item->ingredient_product_id] = $item->effectiveQuantity(1 / (float) $recipe->yield_quantity);
        }
    }
    $menu = RestaurantMenuItem::query()->where('location_id', $place->id)->get()->keyBy('product_id');
    $recipes = Recipe::query()->with('items')->approved()->active()->whereIn('product_id', $menu->keys())
        ->whereHas('items', fn ($q) => $q->whereIn('ingredient_product_id', array_keys($made)))->orderBy('product_id')->get();
    echo "الوصفات (كمية الحبة الواحدة):\n";
    foreach ($recipes as $recipe) {
        $items = [];
        $text = [];
        foreach (DishRecipeService::items($recipe) as $row) {
            if (! isset($made[$row['id']])) {
                $items[$row['id']] = ['ingredient_product_id' => $row['id'], 'quantity' => $row['quantity'] + ($items[$row['id']]['quantity'] ?? 0), 'expected_waste_percent' => $row['waste']];
                continue;
            }
            foreach ($parts[$row['id']] as $raw => $one) {
                $quantity = round($one * $row['quantity'] * (1 + $row['waste'] / 100), 3);
                if ($quantity < 0.001) {
                    continue; // a pinch of spice is smaller than what the stock counts
                }
                if (isset($items[$raw]) && $items[$raw]['expected_waste_percent'] > 0) {
                    $stop("recipe #{$recipe->id} holds #{$raw} twice with waste");
                }
                $items[$raw] = ['ingredient_product_id' => $raw, 'quantity' => round($quantity + ($items[$raw]['quantity'] ?? 0), 3), 'expected_waste_percent' => 0];
                $text[] = $names($raw).' '.$n($quantity);
            }
        }
        $dish = $menu[$recipe->product_id];
        app(DishRecipeService::class)->save($dish, $recipe->product_variant_id, array_values($items), $actor);
        echo "  {$dish->displayName()}: ", implode('، ', $text), "\n";
    }
    $options = ModifierIngredientAdjustment::query()->with('modifier')->whereIn('ingredient_product_id', array_keys($made))->get();
    foreach ($options as $option) {
        echo '  انتبه، إضافة بتخصم مادة محضّرة: ', $option->modifier?->name_ar ?: $option->modifier?->name, ' (', $names((int) $option->ingredient_product_id), ")\n";
    }

    // 2. The dishes that sold from their own counter although their recipe is ready.
    foreach ($counter as $id) {
        $dish = ($menu[$id] ?? $stop("dish #{$id} is not in the menu"))->fresh();
        if ($dish->inventory_mode === 'product') {
            $dish->update(['inventory_mode' => 'auto']);
            ActivityLogger::log($actor->id, 'menu_item.stock_source_changed', 'inventory', 'restaurant_menu_items', $dish->id,
                ['inventory_mode' => 'product'], ['inventory_mode' => 'auto'], ['location_id' => $place->id]);
        }
    }
    $states = app(MenuDeductionService::class)->rows($place)->keyBy('product_id');
    foreach (array_unique([...$counter, ...$recipes->pluck('product_id')->all()]) as $id) {
        if (isset($states[$id]) && $states[$id]['state'] !== MenuDeductionService::READY) {
            throw new RuntimeException("{$states[$id]['name']}: {$states[$id]['reason']}");
        }
    }
    echo "\nصارت تخصم من وصفاتها: ", implode('، ', array_map(fn (int $id): string => $menu[$id]->displayName(), $counter)), "\n";

    // 3. Onion: a price for a material with nothing on the shelf has no value in the accounts.
    $stock = Inventory::query()->where('location_id', $place->id)->where('product_id', $onion[0])->lockForUpdate()->first();
    if (Product::query()->find($onion[0])?->sku !== $onion[1]) {
        $stop('onion was not found');
    }
    if ((float) ($stock?->unit_cost ?? 0) > 0) {
        echo "\nالبصل: إله سعر {$n($stock->unit_cost)}، ما تغيّر\n";
    } elseif ((float) ($stock?->quantity ?? 0) != 0.0) {
        $stop('onion has a balance without a price; write its price on the count page');
    } else {
        $stock ??= Inventory::query()->create(['location_id' => $place->id, 'product_id' => $onion[0], 'quantity' => 0, 'reserved_quantity' => 0, 'unit_cost' => 0]);
        $stock->update(['unit_cost' => $onion[2]]);
        ActivityLogger::log($actor->id, 'inventory.cost_added', 'inventory', 'inventories', $stock->id, ['unit_cost' => 0], ['unit_cost' => $onion[2]], ['quantity' => 0]);
        echo "\nالبصل: السعر {$n($onion[2])} للكيلو، وبتغيّره أول فاتورة شراء\n";
    }

    // 4. What every line sold should have used, by the recipes as they are now.
    $first = min(array_column($filled, 2));
    $sold = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')->whereNull('orders.deleted_at')
        ->where('orders.location_id', $place->id)->whereIn('orders.status', ['confirmed', 'completed'])->where('order_items.quantity', '>', 0)
        ->whereRaw('COALESCE(orders.confirmed_at, orders.created_at) >= ?', [$first])
        ->whereExists(fn ($q) => $q->selectRaw('1')->from('invoices')->whereColumn('invoices.order_id', 'orders.id')
            ->where('invoices.order_type', OrderType::Order->value)->where('invoices.status', 'active')->whereNull('invoices.deleted_at'))
        ->with(['product' => fn ($product) => $product->withTrashed(), 'productVariant', 'modifiers.modifier.ingredientAdjustments'])
        ->select('order_items.*', 'orders.restaurant_service_type as sold_service', DB::raw('COALESCE(orders.confirmed_at, orders.created_at) as sold_at'))->get();
    $use = array_fill_keys(array_column($filled, 0), []);
    $unknown = [];
    foreach ($sold as $line) {
        $order = (new Order())->forceFill(['location_id' => $place->id, 'order_source' => 'restaurant_pos', 'restaurant_service_type' => $line->sold_service]);
        try {
            $plan = app(RestaurantOrderInventoryService::class)->planFor($order->setRelation('items', collect([$line])));
        } catch (Illuminate\Validation\ValidationException) {
            $unknown[$line->product_name] = ($unknown[$line->product_name] ?? 0) + (float) $line->quantity;
            continue;
        }
        foreach ($plan as $row) {
            if (isset($use[$row['stock_product_id']])) {
                $use[$row['stock_product_id']][] = [(string) $line->sold_at, (float) $row['consumed_quantity']];
            }
        }
    }
    foreach ($unknown as $name => $quantity) {
        echo "ما انحسب، وصفته بدها مراجعة: {$name} × {$n($quantity)}\n";
    }

    $items = $report = [];
    foreach ($filled as [$id, $sku, $since, $amount, $movement]) {
        $product = Product::query()->find($id);
        if (! $product || $product->sku !== $sku || ! $product->is_active) {
            $stop("material #{$id} is not the one expected ({$sku})");
        }
        $moves = DB::table('stock_movements')->where('location_id', $place->id)->where('product_id', $id)->where('created_at', '>=', $since);
        if ((clone $moves)->whereIn('reason', ['stock_count_adjustment', 'manual_adjustment'])->exists()) {
            echo "ما بيتغير، انعد بعد آخر تعبئة: {$product->name_ar}\n";
            continue;
        }
        $other = (clone $moves)->where(fn ($q) => $q->whereNull('reference_type')->orWhere('reference_type', '!=', 'orders'));
        if ($movement) {
            $start = (clone $other)->orderBy('id')->first();
            if (! $start || $start->created_at !== $since || abs((float) $start->balance_after - (float) $start->balance_before - $amount) > 0.0005) {
                $stop("the entry of {$product->name_ar} at {$since} was not found");
            }
            $in = 0.0;
        } else {
            $in = (float) $amount;
            $other->where('reason', '!=', 'opening_stock');
        }
        $in += (float) $other->selectRaw('COALESCE(SUM(balance_after - balance_before), 0) as net')->value('net');
        $used = array_sum(array_map(fn (array $row): float => $row[0] >= $since ? $row[1] : 0.0, $use[$id]));
        $pending = app(ReconciliationDeferredService::class)->pendingRows($place->id, $id);
        $open = DB::table('orders')->whereIn('id', array_column($pending, 'order_id'))->where('status', '!=', 'completed')->pluck('id')->flip();
        // An open order's materials stay set aside and are taken off what may be used, so they are not taken off twice.
        $waiting = array_sum(array_map(fn (array $row): float => $open->has($row['order_id']) ? (float) $row['pending_quantity'] : 0.0, $pending));
        $target = round($in - $used + $waiting, 3);
        $stock = Inventory::query()->where('location_id', $place->id)->where('product_id', $id)->first();
        $before = (float) ($stock?->quantity ?? 0);
        if ($target < 0 || $target > $before + 0.0005) {
            echo "ما بيتغير، بده عدّ: {$product->name_ar} (دخل {$n($in)}، انباع {$n($used)}، بالنظام {$n($before)})\n";
            continue;
        }
        $items[] = ['product_id' => $id, 'actual_quantity' => $target, 'seen_quantity' => $before,
            'seen_pending' => round(array_sum(array_column($pending, 'pending_quantity')), 3), 'unit_cost' => null, 'expiry_date' => null];
        $report[] = [$product, $in, $used, $waiting, $before, $target, (float) ($stock?->unit_cost ?? 0)];
    }
    if ($items === []) {
        $stop('no balance to change');
    }
    app(StockEntryService::class)->count($place->id, $items, NOTE, $actor);

    echo "\nالأرصدة:\n";
    $value = 0.0;
    foreach ($report as [$product, $in, $used, $waiting, $before, $target, $cost]) {
        $after = (float) Inventory::query()->where('location_id', $place->id)->where('product_id', $product->id)->value('quantity');
        if (abs($after - $target) > 0.0005) {
            throw new RuntimeException("#{$product->id} did not reach {$target}");
        }
        $value += ($before - $target) * $cost;
        echo "  {$product->name_ar}: دخل {$n($in)}، انباع {$n($used)}", $waiting ? "، طلبات مفتوحة {$n($waiting)}" : '',
            " | كان {$n($before)} ← صار {$n($target)} ", StockUnit::label($product->unit), "\n";
    }
    echo "\nقيمة اللي انخصم: ₪", $n(round($value, 2)), "\n";
    if ($apply) {
        DB::commit();
        echo "DONE\n";
    } else {
        DB::rollBack();
        echo "CHECK ONLY: nothing was changed\n";
    }
} catch (Throwable $error) {
    DB::rollBack();
    $stop($error instanceof Illuminate\Validation\ValidationException ? collect($error->errors())->flatten()->implode(' ') : get_class($error).': '.$error->getMessage());
}
