<?php
// Enters the shelf count of 2026-12-23 through the application's own count service.
// Fed to PHP by live-count-2312.sh from the site's folder: check = everything is rolled back.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\MaterialDatesService;
use App\Services\Inventory\ReconciliationDeferredService;
use App\Services\Inventory\StockEntryService;
use App\Support\BusinessTime;
use App\Support\StockUnit;
use Illuminate\Support\Facades\DB;

const NOTE = 'جرد الرف 23-12-2026 مساءً من ملف الإكسل';
$apply = ($argv[1] ?? 'check') === 'apply';
$since = BusinessTime::fromLocal('2026-12-23 21:12:00');
$stop = function (string $why): never { fwrite(STDERR, "STOP: {$why}\n"); exit(1); };
$n = fn ($v): string => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');

// product id, SKU, counted, price of one unit or null, package, how many units in it
$rows = [
    [100, 'BRG-ING-JALAPENO', 11.25, null, 'jar', 1.25],
    [116, 'BRG-ING-MAYO', 20, 16, 'bucket', 5],
    [112, 'BRG-ING-CRUMBS', 16, 12, 'carton', 8],
    [222, 'TISH-RAW-COOKING-CREAM', 12, null, 'carton', 6],
    [186, 'TISH-RAW-SUGAR', 25, 4, 'bundle', 10],
    [274, 'TISH-RAW-SALT', 25, 3.2, 'bundle', 10],
    [303, 'TISH-RAW-SESAME-OIL', 60, 7.6, 'carton', 12],
    [187, 'TISH-RAW-BUTTER', 14, 20, 'pack', 0.2],
    [265, 'TISH-RAW-HONEY', 7.2, null, 'pack', 0.8],
    [233, 'TISH-SUPPLY-KRAFT-ROUND-HIGH', 50, null, 'bundle', 25],
    [237, 'TISH-SUPPLY-PAPER-CUP-L', 1000, null, 'bundle', 25],
    [236, 'TISH-SUPPLY-PAPER-CUP-S', 775, null, 'bundle', 25],
    [240, 'TISH-SUPPLY-CLEAR-GLOVE', 5000, null, 'bundle', 50],
    [307, 'TISH-PKG-PARCHMENT', 80, null, 'packet', 10],
    [239, 'TISH-SUPPLY-COLA-STRAW', 300, null, 'bag', 100],
    [308, 'TISH-PKG-FOIL', 3, null, null, null],
    [310, 'TISH-PKG-SALAD-CUP-100ML', 200, null, 'bundle', 50],
    [305, 'TISH-PKG-FORK', 700, null, 'packet', 50],
    [306, 'TISH-PKG-SPOON', 200, null, 'packet', 100],
    [232, 'TISH-SUPPLY-SAUCE-CUP-15OZ', 4000, null, 'bundle', 50],
];
// name, SKU, unit, counted, price, package, size
$new = [
    ['كاتشاب وجبات (ظرف)', 'TISH-SUPPLY-KETCHUP-SACHET', 'piece', 3000, null, 'carton', 1000],
    ['كاسة عصير مع غطاء', 'TISH-SUPPLY-JUICE-CUP-LID', 'piece', 500, null, 'carton', 500],
    ['كاسة قهوة 2 أوز', 'TISH-SUPPLY-COFFEE-CUP-2OZ', 'piece', 300, null, 'bundle', 50],
    ['نايلون شنطة شفاف', 'TISH-SUPPLY-CLEAR-BAG', 'kg', 4, null, 'bag', 0.5],
    ['قفاز أسود', 'TISH-SUPPLY-BLACK-GLOVE', 'piece', 200, null, 'carton', 100],
    ['كلنس طاولات', 'TISH-SUPPLY-TABLE-TISSUE', 'piece', 50, 0.36, 'packet', 5],
    ['ممسحة أرض', 'TISH-SUPPLY-FLOOR-MOP', 'piece', 2, null, null, null],
    ['بريل جلي', 'TISH-SUPPLY-DISH-SOAP', 'piece', 12, 7, 'carton', 12],
];

$places = Location::query()->active()->orderBy('id')->get();
$place = $places->count() === 1 ? $places->first() : $stop('more than one active branch');
$actor = User::query()->where('is_active', true)->when($argv[2] ?? null, fn ($q, $name) => $q->where('username', $name))
    ->orderBy('id')->get()->first(fn (User $user): bool => $user->isAdmin()) ?? $stop('no active admin user');
if (DB::table('inventory_reconciliations')->where('notes', NOTE)->exists()) {
    $stop('this count was already entered; nothing was changed');
}

if (! $apply) {
    // Nothing of a trial may reach a phone or a queue.
    Illuminate\Support\Facades\Notification::fake();
    Illuminate\Support\Facades\Mail::fake();
    Illuminate\Support\Facades\Queue::fake();
}

DB::beginTransaction();
try {
    $supply = Product::query()->where('sku', 'TISH-SUPPLY-TRASH-BAG')->first() ?? $stop('the supplies category was not found');
    $created = [];
    foreach ($new as [$name, $sku, $unit, $counted, $price, $pack, $size]) {
        if (Product::withTrashed()->where('sku', $sku)->orWhere('barcode', $sku)->orWhere(fn ($q) => $q->where('is_active', true)->where('name_ar', $name))->exists()) {
            $stop("a material like «{$name}» already exists");
        }
        $unitId = Product::query()->where('unit', $unit)->where('is_raw_material', true)->whereNotNull('unit_id')->value('unit_id');
        $product = Product::query()->create(['category_id' => $supply->category_id, 'name' => $name, 'name_ar' => $name, 'sku' => $sku, 'barcode' => $sku,
            'unit' => $unit, 'unit_id' => $unitId, 'product_type' => $supply->product_type, 'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true,
            'tracks_batch' => false, 'tracks_expiry' => false]);
        $created[$product->id] = true;
        $rows[] = [$product->id, $sku, $counted, $price, $pack, $size];
    }

    $items = $report = $skipped = $undated = [];
    foreach ($rows as [$id, $sku, $counted, $price, $pack, $size]) {
        $product = Product::query()->find($id);
        if (! $product || $product->sku !== $sku || ! $product->is_active) {
            $stop("material #{$id} is not the one expected ({$sku})");
        }
        $moves = DB::table('stock_movements')->where('location_id', $place->id)->where('product_id', $id)->where('created_at', '>=', $since);
        if ((clone $moves)->whereIn('reason', ['stock_count_adjustment', 'opening_stock', 'manual_adjustment'])->exists()) {
            $skipped[] = "{$product->name_ar}: انعد أو انعدل بعد 23-12";
            continue;
        }
        if ($product->tracks_expiry || $product->tracks_batch) {
            if (DB::table('inventory_batches')->where('location_id', $place->id)->where('product_id', $id)->where('available_quantity', '!=', 0)->whereNotNull('expiry_date')->exists()) {
                $skipped[] = "{$product->name_ar}: إلها دفعات بتاريخ، لازم تنعد من صفحة الجرد";
                continue;
            }
            $undated[] = $id;
        }
        // On the shelf now: what was counted, less what was sold since, with what came in or went out otherwise.
        $sold = (float) DB::table('order_inventory_consumptions')->where('location_id', $place->id)->where('stock_product_id', $id)->whereNull('restored_at')
            ->where('created_at', '>=', $since)->sum('consumed_quantity');
        $other = (float) (clone $moves)->where(fn ($q) => $q->whereNull('reference_type')->orWhere('reference_type', '!=', 'orders'))
            ->selectRaw('COALESCE(SUM(balance_after - balance_before), 0) as net')->value('net');
        $pending = app(ReconciliationDeferredService::class)->pendingRows($place->id, $id);
        $open = DB::table('orders')->whereIn('id', array_column($pending, 'order_id'))->where('status', '!=', 'completed')->pluck('id')->flip();
        // The count leaves an open order's materials set aside, and they are taken off what may be used.
        // They are added to the balance here so that they are not taken off twice.
        $waiting = array_sum(array_map(fn (array $row): float => $open->has($row['order_id']) ? (float) $row['pending_quantity'] : 0.0, $pending));
        $target = round($counted - $sold + $other + $waiting, 3);
        if ($target < 0) {
            $skipped[] = "{$product->name_ar}: انباع منها أكثر من المعدود ({$n($sold)})";
            continue;
        }
        $stock = Inventory::query()->where('location_id', $place->id)->where('product_id', $id)->first();
        $before = (float) ($stock?->quantity ?? 0);
        $items[] = ['product_id' => $id, 'actual_quantity' => $target, 'seen_quantity' => $before,
            'seen_pending' => round(array_sum(array_column($pending, 'pending_quantity')), 3), 'unit_cost' => $price, 'expiry_date' => null];
        $report[$id] = [$product, $counted, $sold, $other, $waiting, $before, $target, $pack, $size];
    }

    app(MaterialDatesService::class)->set([], $undated, $actor);
    $result = $items === [] ? null : app(StockEntryService::class)->count($place->id, $items, NOTE, $actor);

    $value = 0.0;
    echo "الفرع: {$place->name} — باسم: ".$actor->displayName()."\n\n";
    foreach ($report as $id => [$product, $counted, $sold, $other, $waiting, $before, $target, $pack, $size]) {
        if ($pack && ! $product->pack_unit) {
            Product::query()->whereKey($id)->update(['pack_unit' => $pack, 'pack_size' => $size]);
        }
        $after = Inventory::query()->where('location_id', $place->id)->where('product_id', $id)->first();
        if (! $after || abs((float) $after->quantity - $target) > 0.0005) {
            throw new RuntimeException("#{$id} did not reach {$target}");
        }
        $value += (float) $after->quantity * (float) $after->unit_cost;
        $why = array_filter([$sold ? 'انباع '.$n($sold) : '', $other ? 'حركات '.$n($other) : '', $waiting ? 'طلبات مفتوحة '.$n($waiting) : '']);
        echo '#', $id, ' ', $product->name_ar, isset($created[$id]) ? ' (جديد)' : '', ': كان ', $n($before), ' ← صار ', $n($target), ' ', StockUnit::label($product->unit),
            $why ? ' (معدود '.$n($counted).'، '.implode('، ', $why).')' : '', ' | ', (float) $after->unit_cost > 0 ? 'سعر '.$n($after->unit_cost) : 'بلا سعر', "\n";
    }
    foreach ($skipped as $line) {
        echo "ما بينعمل إله شي — {$line}\n";
    }
    echo "\nمواد: ", count($items), '، منها جديدة ', count(array_intersect_key($report, $created)), '، صارت بلا تاريخ انتهاء ', count($undated),
        '، قيمتها ₪', $n($value), '، بلا سعر ', $result['unpriced'] ?? 0, "\n";
    foreach ($result['differences'] ?? [] as $row) {
        echo $row['quantity'] < 0 ? 'ناقص' : 'زائد', " عن النظام: {$row['name']} {$n(abs($row['quantity']))} {$row['unit']} (₪{$n(abs($row['value']))})\n";
    }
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
