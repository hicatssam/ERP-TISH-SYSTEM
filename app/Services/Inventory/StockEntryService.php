<?php

namespace App\Services\Inventory;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Finance\GeneralLedgerIntegrationService;
use App\Support\StockUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The everyday stock operations: write down what is on the shelf, and take out
 * what was wasted. Quantities only move through InventoryService, so each change
 * keeps its immutable movement, average cost and value in the accounts.
 */
class StockEntryService
{
    /** Reasons a person may choose when taking stock out by hand. */
    public const WRITE_OFF_REASONS = [
        MovementReason::Waste,
        MovementReason::Damaged,
        MovementReason::Expired,
        MovementReason::InternalUse,
    ];

    private const STOCK_VARIANCE = '6300';
    private const SOLD_GOODS = '5000';
    private const OPENING_CAPITAL = '3000';

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ReconciliationDeferredService $deferred,
        private readonly GeneralLedgerIntegrationService $ledger,
    ) {
    }

    /**
     * Make the balance equal to what was counted.
     *
     * Sales the POS made while stock was short are kept aside as pending. What is on
     * the shelf is already without them, so the count settles those of completed
     * orders. Orders still open keep theirs.
     *
     * A followed material whose batches do not add up to its balance is put right by the
     * same count: afterwards both equal what is on the shelf.
     *
     * A material may be counted without a price. It has no value until somebody writes one
     * here or it is bought.
     *
     * What matches is written down too, so it is known when each material was last counted.
     *
     * @param list<array{product_id:int, actual_quantity:float, seen_quantity:float, seen_pending:float, unit_cost?:?float, expiry_date?:?string}> $rows
     * @return array{document_id:?int, changed:int, settled:int, unpriced:int,
     *     differences:list<array{name:string, quantity:float, unit:string, value:float}>}
     *
     * @throws StockEntryChanged when something was sold or received after the page was read
     */
    public function count(int $locationId, array $rows, ?string $note, User $actor): array
    {
        return DB::transaction(function () use ($locationId, $rows, $note, $actor): array {
            $rows = collect($rows)->sortBy('product_id')->values();
            $products = Product::query()->whereIn('id', $rows->pluck('product_id'))->get()->keyBy('id');
            $read = [];
            $changed = [];

            foreach ($rows as $row) {
                $productId = (int) $row['product_id'];
                $stock = $this->lock($locationId, $productId);
                $pending = $this->deferred->pendingRows($locationId, $productId, true);
                $quantity = (float) ($stock?->quantity ?? 0);
                $pendingTotal = round(array_sum(array_column($pending, 'pending_quantity')), 3);

                if (! $this->same($quantity, $row['seen_quantity']) || ! $this->same($pendingTotal, $row['seen_pending'])) {
                    $changed[] = ['product_id' => $productId, 'quantity' => $quantity, 'pending' => $pendingTotal];
                }

                $read[$productId] = [$stock, $pending];
            }

            if ($changed !== []) {
                throw new StockEntryChanged($changed);
            }

            $documentId = null;
            $ledger = [];
            $changedCount = 0;
            $settledCount = 0;
            $unpriced = 0;
            $differences = [];

            foreach ($rows as $index => $row) {
                $product = $products->get((int) $row['product_id']);
                [$stock, $pending] = $read[(int) $row['product_id']];
                $before = (float) ($stock?->quantity ?? 0);
                $costBefore = (float) ($stock?->unit_cost ?? 0);
                $target = round((float) $row['actual_quantity'], 3);
                $difference = round($target - $before, 3);
                $cost = round((float) ($row['unit_cost'] ?? 0), 4) ?: $costBefore;
                $settled = $this->completed($pending);
                $unpriced += $target > 0 && $cost <= 0 ? 1 : 0;

                $this->assertCountable($product, $target, $stock, $index);
                $batches = $this->tracked($product) ? $this->batches($locationId, $product->id) : collect();
                $repair = $this->needsRepair($product, $batches, $before, $row['expiry_date'] ?? null);

                if ($repair && ! $actor->isAdmin()) {
                    $this->fail($index, $product, 'رصيدها لا يطابق دفعاتها، ويضبطها المدير فقط.');
                }

                if ($pending !== [] && $settled !== [] && ! $actor->isAdmin()) {
                    $this->fail($index, $product, 'عليها مبيعات كاشير معلّقة، ويسوّيها المدير فقط.');
                }
                // A balance that never had a cost gets one even if its quantity is right.
                $setsCost = $this->same($difference, 0) && $target > 0 && $costBefore <= 0 && $cost > 0;

                $documentId ??= $this->document($locationId, $note, $actor);
                $itemId = $this->line($documentId, $product->id, $before, $costBefore, $target, $cost, $pending, $actor,
                    $repair ? $batches : null);

                if ($this->same($difference, 0) && $settled === [] && ! $setsCost && ! $repair) {
                    continue;
                }

                $firstEntry = ! $this->everReceived($locationId, $product->id);
                $soldQuantity = $this->settle($documentId, $itemId, $settled, $actor);
                $settledCount += count($settled);

                if ($repair) {
                    $this->rebuildBatches($product, $locationId, $batches, $target, $cost, $row['expiry_date'] ?? null, $documentId, $index);
                }

                if ($difference > 0) {
                    $this->add($product, $locationId, $difference, $cost, $row['expiry_date'] ?? null,
                        $firstEntry, $documentId, $itemId, $index, $actor, ! $repair);
                } elseif ($difference < 0) {
                    $this->take($product, $locationId, -$difference, MovementReason::StockCountAdjustment,
                        'inventory_reconciliations', $documentId, "stock-entry:{$documentId}:{$itemId}",
                        $note, $actor, ! $repair);
                } elseif ($setsCost) {
                    $this->inventory->setMissingUnitCost($locationId, $product->id, $cost, $actor->id);
                }

                $after = $this->lock($locationId, $product->id);

                if ($after && ! $this->same($after->quantity, $target)) {
                    throw new \LogicException("Stock entry of product {$product->id} did not reach the counted quantity.");
                }

                $valueChange = (float) ($after?->quantity ?? 0) * (float) ($after?->unit_cost ?? 0) - $before * $costBefore;
                // What the pending sales used is cost of goods sold, not a loss.
                $sold = $difference < 0 ? min(-$difference, $soldQuantity) * $costBefore : 0.0;
                $account = $firstEntry || $setsCost ? self::OPENING_CAPITAL : self::STOCK_VARIANCE;
                $ledger[self::SOLD_GOODS] = ($ledger[self::SOLD_GOODS] ?? 0.0) - $sold;
                $ledger[$account] = ($ledger[$account] ?? 0.0) + $valueChange + $sold;
                $changedCount++;

                $unexplained = $difference < 0 ? min(0.0, round($difference + $soldQuantity, 3)) : $difference;
                if (! $firstEntry && ! $this->same($unexplained, 0)) {
                    $differences[] = ['name' => $product->name_ar ?: $product->name, 'quantity' => $unexplained,
                        'unit' => StockUnit::label($product->unit), 'value' => round($valueChange + $sold, 2)];
                }
            }

            if ($documentId !== null) {
                DB::table('inventory_reconciliations')->where('id', $documentId)->update([
                    'status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'updated_at' => now(),
                ]);
                $this->ledger->stockValueChange('stock_entries', $documentId, $locationId, $ledger,
                    "إدخال وجرد المخزون #{$documentId}", $actor);
                ActivityLogger::log($actor->id, 'stock_entry.recorded', 'inventory', 'inventory_reconciliations',
                    $documentId, null, ['counted' => $rows->count(), 'items' => $changedCount, 'settled_sales' => $settledCount],
                    ['location_id' => $locationId]);
            }

            return ['document_id' => $documentId, 'changed' => $changedCount, 'settled' => $settledCount, 'unpriced' => $unpriced,
                'differences' => $differences];
        });
    }

    /** Take wasted, damaged, expired or internally used stock out, at its current cost. */
    public function writeOff(
        int $locationId, Product $product, float $quantity, MovementReason $reason, ?string $note, string $token, User $actor
    ): void {
        if (! in_array($reason, self::WRITE_OFF_REASONS, true)) {
            throw ValidationException::withMessages(['reason' => 'اختر سبب الإخراج من القائمة.']);
        }

        DB::transaction(function () use ($locationId, $product, $quantity, $reason, $note, $token, $actor): void {
            $this->assertWholePieces($product, $quantity, 'quantity');
            $before = $this->lock($locationId, $product->id);
            $key = "write-off:{$token}";

            if (StockMovement::query()->where('idempotency_key', 'like', $key.'%')->exists()) {
                return;
            }

            $this->take($product, $locationId, $quantity, $reason, 'stock_write_offs', null, $key, $note, $actor);

            $movementId = (int) StockMovement::query()->where('idempotency_key', 'like', $key.'%')->min('id');
            $this->ledger->stockValueChange('stock_write_offs', $movementId, $locationId,
                [self::STOCK_VARIANCE => -$quantity * (float) ($before?->unit_cost ?? 0)],
                "{$reason->label()}: ".($product->name_ar ?: $product->name), $actor);
        });
    }

    private function add(
        Product $product, int $locationId, float $quantity, float $cost, ?string $expiry,
        bool $firstEntry, int $documentId, int $itemId, int $index, User $actor, bool $toBatch = true
    ): void {
        $batchId = null;
        $unitCost = number_format($cost, 4, '.', '');

        if ($toBatch && $this->tracked($product)) {
            $batchId = $this->newBatch($product, $locationId, $quantity, $unitCost, $expiry, $documentId, $index)->id;
        }

        $this->inventory->increase(
            locationId: $locationId,
            productId: $product->id,
            quantity: $quantity,
            reason: $firstEntry ? MovementReason::OpeningStock : MovementReason::StockCountAdjustment,
            userId: $actor->id,
            referenceType: 'inventory_reconciliations',
            referenceId: $documentId,
            unitCost: $unitCost,
            inventoryBatchId: $batchId,
            idempotencyKey: "stock-entry:{$documentId}:{$itemId}",
            movementType: $firstEntry ? MovementType::In : MovementType::Adjustment,
        );
    }

    private function newBatch(
        Product $product, int $locationId, float $quantity, string $unitCost, ?string $expiry, int $documentId, int $index
    ): InventoryBatch {
        if ($product->tracks_expiry && ! $expiry) {
            $this->fail($index, $product, 'اكتب تاريخ انتهاء الكمية الزائدة.');
        }

        return InventoryBatch::query()->create([
            'product_id' => $product->id, 'location_id' => $locationId,
            'batch_number' => "INV-{$documentId}-{$product->id}", 'expiry_date' => $expiry,
            'received_quantity' => $quantity, 'available_quantity' => $quantity,
            'unit_cost' => $unitCost, 'base_unit_cost' => $unitCost,
        ]);
    }

    /** @return Collection<int, InventoryBatch> the batch that expires first comes first */
    private function batches(int $locationId, int $productId): Collection
    {
        return InventoryBatch::query()->where('location_id', $locationId)->where('product_id', $productId)
            ->where('available_quantity', '!=', 0)
            ->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->orderBy('id')->lockForUpdate()->get();
    }

    /** Batches that disagree with the balance, or that wait for the expiry date now written. */
    private function needsRepair(Product $product, Collection $batches, float $balance, ?string $expiry): bool
    {
        if (! $this->tracked($product)) {
            return false;
        }

        return ! $this->same($batches->sum(fn ($batch) => (float) $batch->available_quantity), $balance)
            || ($product->tracks_expiry && $expiry && $batches->contains(fn ($batch) => $batch->expiry_date === null));
    }

    /**
     * Make the batches add up to the counted quantity. What is gone left the batch that
     * expires first; what no dated batch covers becomes a batch of this count. The balance
     * itself still moves only through InventoryService.
     */
    private function rebuildBatches(
        Product $product, int $locationId, Collection $batches, float $target, float $cost, ?string $expiry, int $documentId, int $index
    ): void {
        $usable = fn (InventoryBatch $batch): bool => (float) $batch->available_quantity > 0
            && ! ($product->tracks_expiry && $batch->expiry_date === null);
        $covered = round($batches->filter($usable)->sum(fn ($batch) => (float) $batch->available_quantity), 3);
        $extra = max(0.0, round($covered - $target, 3));

        foreach ($batches as $batch) {
            $held = (float) $batch->available_quantity;
            $gone = $usable($batch) ? min($held, $extra) : $held;
            $extra = $usable($batch) ? round($extra - $gone, 3) : $extra;
            if (! $this->same($gone, 0)) {
                $batch->update(['available_quantity' => round($held - $gone, 3)]);
            }
        }

        if ($target - $covered > 0.0005) {
            $this->newBatch($product, $locationId, round($target - $covered, 3), number_format($cost, 4, '.', ''),
                $expiry, $documentId, $index);
        }
    }

    /** Tracked stock leaves the batch that expires first. */
    private function take(
        Product $product, int $locationId, float $quantity, MovementReason $reason,
        string $referenceType, ?int $referenceId, string $key, ?string $note, User $actor, bool $fromBatches = true
    ): void {
        $parts = [[null, $quantity]];

        if ($fromBatches && $this->tracked($product)) {
            $parts = [];
            $left = $quantity;
            foreach ($this->batches($locationId, $product->id) as $batch) {
                $part = round(min($left, (float) $batch->available_quantity), 3);
                if ($part > 0) {
                    $parts[] = [$batch, $part];
                    $left = round($left - $part, 3);
                }
            }
            if ($left > 0.0005) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية أكبر من مجموع دفعات '.($product->name_ar ?: $product->name).'.',
                ]);
            }
        }

        foreach ($parts as [$batch, $part]) {
            $this->inventory->decrease(
                locationId: $locationId,
                productId: $product->id,
                quantity: $part,
                reason: $reason,
                userId: $actor->id,
                referenceType: $referenceType,
                referenceId: $referenceId,
                idempotencyKey: $batch ? "{$key}:{$batch->id}" : $key,
                movementType: $reason === MovementReason::StockCountAdjustment ? MovementType::Adjustment : null,
                note: $note,
                inventoryBatchId: $batch?->id,
            );
            $batch?->decrement('available_quantity', $part);
        }
    }

    private function assertCountable(?Product $product, float $target, ?Inventory $stock, int $index): void
    {
        if (! $product || ! $product->is_active || (! $product->is_raw_material && ! $stock)) {
            $this->fail($index, $product, 'ليست مادة مخزون مفعّلة.');
        }
        if ($target < 0) {
            $this->fail($index, $product, 'لا يمكن أن تكون الكمية سالبة.');
        }
        $this->assertWholePieces($product, $target, "items.{$index}");
        if ((float) ($stock?->reserved_quantity ?? 0) > $target) {
            $this->fail($index, $product, 'الكمية أقل من المحجوز منها.');
        }
    }

    private function assertWholePieces(Product $product, float $quantity, string $field): void
    {
        if ($product->unit === 'piece' && ! $this->same($quantity, round($quantity))) {
            throw ValidationException::withMessages([
                $field => ($product->name_ar ?: $product->name).': عدد القطع يجب أن يكون صحيحاً بلا كسور.',
            ]);
        }
    }

    /** @param list<array<string, mixed>> $pending */
    private function completed(array $pending): array
    {
        if ($pending === []) {
            return [];
        }
        $done = DB::table('orders')->whereIn('id', array_column($pending, 'order_id'))
            ->where('status', 'completed')->pluck('id')->flip();

        return array_values(array_filter($pending, fn (array $row): bool => $done->has($row['order_id'])));
    }

    private function settle(int $documentId, int $itemId, array $rows, User $actor): float
    {
        foreach ($rows as $row) {
            DB::table('inventory_reconciliation_deferred_settlements')->insert([
                'reconciliation_id' => $documentId,
                'reconciliation_item_id' => $itemId,
                'consumption_id' => $row['consumption_id'],
                'location_id' => $row['location_id'],
                'product_id' => $row['product_id'],
                'consumed_quantity' => $row['consumed_quantity'],
                'previously_settled_quantity' => $row['settled_quantity'],
                'settled_quantity' => $row['pending_quantity'],
                'consumption_revision' => $row['revision'],
                'settled_by' => $actor->id,
                'counted_at' => now(),
                'idempotency_key' => "ir:{$documentId}:{$itemId}:deferred:{$row['consumption_id']}",
                'notes' => 'Covered by confirmed physical count',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return (float) array_sum(array_column($rows, 'pending_quantity'));
    }

    private function document(int $locationId, ?string $note, User $actor): int
    {
        return (int) DB::table('inventory_reconciliations')->insertGetId([
            'token' => (string) Str::uuid(), 'location_id' => $locationId, 'created_by' => $actor->id,
            // Never a draft: the foundation count screen picks up drafts as its own.
            'status' => 'posting', 'revision' => 1, 'notes' => $note, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function line(
        int $documentId, int $productId, float $before, float $costBefore, float $target, float $cost, array $pending, User $actor,
        ?Collection $batchesBefore = null
    ): int {
        return (int) DB::table('inventory_reconciliation_items')->insertGetId([
            'reconciliation_id' => $documentId,
            'product_id' => $productId,
            'book_quantity' => $before,
            'book_unit_cost' => $costBefore,
            'actual_quantity' => $target,
            'verified_unit_cost' => $cost > 0 ? $cost : null,
            'deferred_quantity' => round(array_sum(array_column($pending, 'pending_quantity')), 3),
            'counted_at' => now(),
            'counted_by' => $actor->id,
            // What the batches said before the count put them right.
            'batch_snapshot' => $batchesBefore?->map(fn ($batch) => $batch->only(['id', 'batch_number', 'available_quantity']) + [
                'expiry_date' => $batch->expiry_date?->toDateString(),
            ])->values()->toJson(),
            'status' => 'posted',
            'revision' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function everReceived(int $locationId, int $productId): bool
    {
        return StockMovement::query()->where('location_id', $locationId)->where('product_id', $productId)
            ->where('reason', '!=', MovementReason::OrderCancellation->value)
            ->whereColumn('balance_after', '>', 'balance_before')->exists();
    }

    private function lock(int $locationId, int $productId): ?Inventory
    {
        return Inventory::query()->where('location_id', $locationId)->where('product_id', $productId)
            ->lockForUpdate()->first();
    }

    private function tracked(Product $product): bool
    {
        return $product->tracks_batch || $product->tracks_expiry;
    }

    private function same(mixed $a, mixed $b): bool
    {
        return abs((float) $a - (float) $b) <= 0.0005;
    }

    private function fail(int $index, ?Product $product, string $message): never
    {
        throw ValidationException::withMessages([
            "items.{$index}" => ($product ? ($product->name_ar ?: $product->name) : 'مادة').': '.$message,
        ]);
    }
}
