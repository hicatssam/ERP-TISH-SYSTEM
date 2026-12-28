<?php
// Completes the shelf count of 2026-12-23 with the owner's packaging list (9 lines, 1700).
// What came on top of the count is added; what was already counted only gets its price.
// Fed to PHP by live-count-2312.sh from the site's folder: check = everything is rolled back.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Models\User;
use App\Services\Finance\GeneralLedgerIntegrationService;
use App\Services\Inventory\InventoryService;
use App\Services\Inventory\ReconciliationDeferredService;
use App\Services\Inventory\StockEntryService;
use App\Support\StockUnit;
use Illuminate\Support\Facades\DB;

const NOTE = 'تكملة جرد 23-12-2026: مواد التغليف (تحويل، بدون مورد)';
const CAPITAL = '3000';
$apply = ($argv[1] ?? 'check') === 'apply';
$stop = function (string $why): never { fwrite(STDERR, "STOP: {$why}\n"); exit(1); };
$n = fn ($v): string => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');

// product id, SKU, added, price of one unit
$rows = [
    [310, 'TISH-PKG-SALAD-CUP-100ML', 500, 0.70],   // 10 bundles of 50 at 35
    [313, 'TISH-PKG-KRAFT-RECT', 300, 1.80],
    [305, 'TISH-PKG-FORK', 2000, 0.075],            // 40 packets of 50 at 3.75
    [233, 'TISH-SUPPLY-KRAFT-ROUND-HIGH', 0, 1.80], // the 50 already counted
];
// Kept by the packet, without what is inside it. name, SKU, packets, price
$new = [
    ['معالق صغيرة (باكيت)', 'TISH-SUPPLY-SPOON-PACKET', 10, 35],
    ['أكياس نفايات 75×90 ألوان (باكيت)', 'TISH-SUPPLY-TRASH-BAG-PACKET', 3, 20],
    ['كفات مطاط XL (باكيت)', 'TISH-SUPPLY-RUBBER-GLOVE-XL', 5, 16],
    ['فوط سحرية (باكيت)', 'TISH-SUPPLY-MAGIC-CLOTH', 1, 20],
];

$places = Location::query()->active()->orderBy('id')->get();
$place = $places->count() === 1 ? $places->first() : $stop('more than one active branch');
$actor = User::query()->where('is_active', true)->when($argv[2] ?? null, fn ($q, $name) => $q->where('username', $name))
    ->orderBy('id')->get()->first(fn (User $user): bool => $user->isAdmin()) ?? $stop('no active admin user');
if (DB::table('inventory_reconciliations')->where('notes', NOTE)->exists()) {
    $stop('this list was already entered; nothing was changed');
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
    foreach ($new as [$name, $sku, $packets, $price]) {
        if (Product::withTrashed()->where('sku', $sku)->orWhere('barcode', $sku)->orWhere(fn ($q) => $q->where('is_active', true)->where('name_ar', $name))->exists()) {
            $stop("a material like «{$name}» already exists");
        }
        $product = Product::query()->create(['category_id' => $supply->category_id, 'name' => $name, 'name_ar' => $name, 'sku' => $sku, 'barcode' => $sku,
            'unit' => 'packet', 'product_type' => $supply->product_type, 'base_selling_price' => 0, 'is_active' => true, 'is_raw_material' => true,
            'tracks_batch' => false, 'tracks_expiry' => false]);
        $created[$product->id] = true;
        $rows[] = [$product->id, $sku, $packets, $price];
    }

    $stock = fn (int $id): ?Inventory => Inventory::query()->where('location_id', $place->id)->where('product_id', $id)->first();
    $value = fn (?Inventory $row): float => (float) ($row?->quantity ?? 0) * (float) ($row?->unit_cost ?? 0);
    $items = $report = [];
    foreach ($rows as [$id, $sku, $added, $price]) {
        $product = Product::query()->find($id);
        if (! $product || $product->sku !== $sku || ! $product->is_active || $product->tracks_batch || $product->tracks_expiry) {
            $stop("material #{$id} is not the one expected ({$sku})");
        }
        if (app(ReconciliationDeferredService::class)->pendingRows($place->id, $id) !== []) {
            $stop("{$product->name_ar} has sales waiting for a count");
        }
        $row = $stock($id);
        $before = (float) ($row?->quantity ?? 0);
        if ($before < 0) {
            $stop("{$product->name_ar} is below zero ({$n($before)})");
        }
        // What lies there without a price gets this one first, so the average stays the price paid.
        $items[] = ['product_id' => $id, 'actual_quantity' => $before, 'seen_quantity' => $before, 'seen_pending' => 0,
            'unit_cost' => $price, 'expiry_date' => null];
        $report[$id] = [$product, $before, (float) ($row?->unit_cost ?? 0), $added, $price];
    }

    $document = app(StockEntryService::class)->count($place->id, $items, NOTE, $actor)['document_id'];

    // Bought goods, not stock found by counting: their value may not look like a gain of the month.
    $worth = 0.0;
    foreach ($report as $id => [$product, , , $added, $price]) {
        if ($added <= 0) {
            continue;
        }
        $was = $value($stock($id));
        app(InventoryService::class)->increase(locationId: $place->id, productId: $id, quantity: $added, reason: MovementReason::OpeningStock,
            userId: $actor->id, referenceType: 'inventory_reconciliations', referenceId: $document, unitCost: number_format($price, 4, '.', ''),
            idempotencyKey: "supplies-2312:{$id}", movementType: MovementType::In, note: NOTE);
        $worth += $value($stock($id)) - $was;
    }
    app(GeneralLedgerIntegrationService::class)->stockValueChange('stock_entry_additions', $document, $place->id, [CAPITAL => $worth], NOTE." #{$document}", $actor);

    echo "الفرع: {$place->name} — باسم: ".$actor->displayName()."\n\n";
    foreach ($report as $id => [$product, $before, $costBefore, $added, $price]) {
        $after = $stock($id);
        if (! $after || abs((float) $after->quantity - $before - $added) > 0.0005) {
            throw new RuntimeException("#{$id} did not reach ".$n($before + $added));
        }
        echo '#', $id, ' ', $product->name_ar, isset($created[$id]) ? ' (جديد)' : '', ': كان ', $n($before), ' + ', $n($added), ' ← صار ', $n($after->quantity), ' ',
            StockUnit::label($product->unit), ' | السعر ', $costBefore > 0 ? 'كان '.$n($costBefore).' ← ' : '', 'صار ', $n($after->unit_cost), "\n";
    }
    echo "شلمونة كولا (239): معدودة وإلها سعر بالنظام، ما بيتغير عليها شي\n";
    echo "\nقيمة المضاف ₪", $n(round($worth, 2)), "\n";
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
