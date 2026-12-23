<?php

namespace App\Services\Inventory;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReconciliationPostingService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ReconciliationDeferredService $deferred
    ) {}

    public function postUntracked(
        int $documentId,
        int $itemId,
        int $userId
    ): array {

        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Posting requires an outer transaction.'
            );
        }

        $actor = User::findOrFail($userId);

        if (!$actor->isAdmin() ||
            !$actor->can('inventory.count')) {
            throw new \RuntimeException(
                'Unauthorized reconciliation.'
            );
        }

        $document = DB::table('inventory_reconciliations')
            ->where('id', $documentId)
            ->lockForUpdate()
            ->first();

        if (!$document ||
            $document->status !== 'draft' ||
            (int)$document->location_id !== 1) {
            throw new \RuntimeException(
                'Invalid document.'
            );
        }

        $item = DB::table('inventory_reconciliation_items')
            ->where('id', $itemId)
            ->where('reconciliation_id', $documentId)
            ->lockForUpdate()
            ->first();

        if (!$item ||
            $item->status !== 'counted' ||
            $item->actual_quantity === null ||
            $item->counted_at === null ||
            $item->movement_watermark === null) {
            throw new \RuntimeException(
                'Verified count required.'
            );
        }

        $locationId = (int)$document->location_id;
        $productId = (int)$item->product_id;

        $product = DB::table('products')
            ->where('id', $productId)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (!$product ||
            $product->tracks_batch ||
            $product->tracks_expiry) {
            throw new \RuntimeException(
                'Tracked products require batch posting.'
            );
        }

        if (!$product->is_raw_material) {
            throw new \RuntimeException(
                'Physical stock classification required.'
            );
        }

        $stock = DB::table('inventories')
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            throw new \RuntimeException(
                'Missing inventory requires separate initialization.'
            );
        }

        $watermark = DB::table('stock_movements')
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->max('id') ?? 0;

        if ((int)$watermark !==
            (int)$item->movement_watermark ||
            bccomp(
                (string)$stock->quantity,
                (string)$item->book_quantity,
                3
            ) !== 0 ||
            bccomp(
                (string)$stock->unit_cost,
                (string)$item->book_unit_cost,
                4
            ) !== 0) {

            throw new \RuntimeException(
                'Stock changed after count. Recount required.'
            );
        }

        foreach ([
            'reserved_quantity',
            'damaged_quantity',
            'in_transit_quantity'
        ] as $field) {

            if (bccomp(
                (string)($stock->$field ?? 0),
                '0',
                3
            ) !== 0) {
                throw new \RuntimeException(
                    "Stock conflict: {$field}"
                );
            }
        }

        if (DB::table('inventory_batches')
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->where('available_quantity', '>', 0)
            ->exists()) {

            throw new \RuntimeException(
                'Unexpected active batches.'
            );
        }

        if ($this->deferred->pendingRows(
            $locationId,
            $productId,
            true
        ) !== []) {

            throw new \RuntimeException(
                'Deferred consumption requires confirmed settlement.'
            );
        }

        $actual = bcadd(
            (string)$item->actual_quantity,
            '0',
            3
        );

        $before = bcadd(
            (string)$stock->quantity,
            '0',
            3
        );


        // TISH V404 UNIT PRECISION

        $unit = DB::table('units')
            ->where('id', $product->unit_id)
            ->first();

        if (!$unit) {
            throw new \RuntimeException(
                'Verified inventory unit required.'
            );
        }

        $precision = $unit->allow_decimal
            ? max(0, min(3, (int)$unit->precision))
            : 0;

        if (bccomp(
            $actual,
            bcadd($actual, '0', $precision),
            3
        ) !== 0) {
            throw new \RuntimeException(
                'Invalid inventory unit precision.'
            );
        }

        $difference = bcsub($actual, $before, 3);

        if (bccomp($actual, '0', 3) < 0) {
            throw new \RuntimeException(
                'Negative physical count.'
            );
        }

        if (bccomp($actual, '0', 3) > 0 &&
            bccomp(
                (string)($item->verified_unit_cost ?? 0),
                '0',
                4
            ) <= 0) {

            throw new \RuntimeException(
                'Verified cost required.'
            );
        }

        return [
            'document_id' => $documentId,
            'item_id' => $itemId,
            'location_id' => $locationId,
            'product_id' => $productId,
            'before' => $before,
            'actual' => $actual,
            'difference' => $difference,
            'verified_unit_cost' => $item->verified_unit_cost,
            'validated' => true,
            'posted' => false,
        ];
    }

    public function executeUntracked(
        int $documentId,
        int $itemId,
        int $userId
    ): array {

        // TISH V405 EXECUTOR GUARD

        if (!config(
            'inventory_reconciliation.posting_enabled',
            false
        )) {
            throw new \RuntimeException(
                'Inventory reconciliation posting is disabled.'
            );
        }


        return DB::transaction(function () use (
            $documentId,
            $itemId,
            $userId
        ) {

            $plan = $this->postUntracked(
                $documentId,
                $itemId,
                $userId
            );

            $locationId = $plan['location_id'];
            $productId = $plan['product_id'];
            $difference = $plan['difference'];

            $key = "ir:{$documentId}:{$itemId}:quantity";

            if (DB::table('stock_movements')
                ->where('idempotency_key', $key)
                ->exists()) {

                throw new \RuntimeException(
                    'Quantity already posted.'
                );
            }

            if (bccomp($difference, '0', 3) > 0) {

                $this->inventory->increase(
                    locationId: $locationId,
                    productId: $productId,
                    quantity: (float)$difference,
                    reason: \App\Enums\MovementReason::StockCountAdjustment,
                    movementType: \App\Enums\MovementType::Adjustment,
                    userId: $userId,
                    referenceType: 'inventory_reconciliations',
                    referenceId: $documentId,
                    unitCost: (string)(
                        $plan['verified_unit_cost'] ?? 0
                    ),
                    idempotencyKey: $key,
                    note: 'Physical reconciliation increase'
                );

            } elseif (bccomp($difference, '0', 3) < 0) {

                $this->inventory->decrease(
                    locationId: $locationId,
                    productId: $productId,
                    quantity: (float)bcsub(
                        '0', $difference, 3
                    ),
                    reason: \App\Enums\MovementReason::StockCountAdjustment,
                    movementType: \App\Enums\MovementType::Adjustment,
                    userId: $userId,
                    referenceType: 'inventory_reconciliations',
                    referenceId: $documentId,
                    idempotencyKey: $key,
                    note: 'Physical reconciliation decrease'
                );
            }

            $stock = DB::table('inventories')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$stock ||
                bccomp(
                    (string)$stock->quantity,
                    $plan['actual'],
                    3
                ) !== 0) {

                throw new \RuntimeException(
                    'Final quantity verification failed.'
                );
            }

            $this->inventory->revalueReconciledInventory(
                $documentId,
                $itemId,
                $userId
            );

            $updated = DB::table(
                'inventory_reconciliation_items'
            )
                ->where('id', $itemId)
                ->where('reconciliation_id', $documentId)
                ->where('status', 'counted')
                ->update([
                    'status' => 'posted',
                    'revision' => DB::raw('revision + 1'),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                throw new \RuntimeException(
                    'Item status conflict.'
                );
            }

            $plan['posted'] = true;

            return $plan;
        });
    }


    public function executeTracked(
        int $documentId,
        int $itemId,
        int $userId
    ): array {

        // TISH V405 EXECUTOR GUARD

        if (!config(
            'inventory_reconciliation.posting_enabled',
            false
        )) {
            throw new \RuntimeException(
                'Inventory reconciliation posting is disabled.'
            );
        }


        return DB::transaction(function () use (
            $documentId,
            $itemId,
            $userId
        ) {

            $fail = static function (string $message): never {
                throw new \RuntimeException($message);
            };

            $actor = User::findOrFail($userId);

            if (!$actor->isAdmin() ||
                !$actor->can('inventory.count')) {
                $fail('Unauthorized batch reconciliation.');
            }

            $document = DB::table('inventory_reconciliations')
                ->where('id', $documentId)
                ->lockForUpdate()
                ->first();

            if (!$document ||
                $document->status !== 'draft' ||
                (int)$document->location_id !== 1) {
                $fail('Invalid document.');
            }

            $item = DB::table('inventory_reconciliation_items')
                ->where('id', $itemId)
                ->where('reconciliation_id', $documentId)
                ->lockForUpdate()
                ->first();

            if (!$item ||
                $item->status !== 'counted' ||
                $item->actual_quantity === null ||
                $item->counted_at === null ||
                $item->batch_snapshot === null) {
                $fail('Verified batch count required.');
            }

            $locationId = (int)$document->location_id;
            $productId = (int)$item->product_id;

            $product = DB::table('products')
                ->where('id', $productId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$product ||
                !$product->is_raw_material ||
                (!$product->tracks_batch &&
                 !$product->tracks_expiry)) {
                $fail('Invalid tracked physical product.');
            }

            $stock = DB::table('inventories')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $fail('Inventory initialization required.');
            }

            $watermark = DB::table('stock_movements')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->max('id') ?? 0;

            if ((int)$watermark !==
                (int)$item->movement_watermark ||
                bccomp(
                    (string)$stock->quantity,
                    (string)$item->book_quantity, 3
                ) !== 0 ||
                bccomp(
                    (string)$stock->unit_cost,
                    (string)$item->book_unit_cost, 4
                ) !== 0) {
                $fail('Stock changed. Recount required.');
            }

            foreach ([
                'reserved_quantity',
                'damaged_quantity',
                'in_transit_quantity'
            ] as $field) {

                if (bccomp(
                    (string)($stock->$field ?? 0),
                    '0', 3
                ) !== 0) {
                    $fail('Stock state conflict.');
                }
            }

            if ($this->deferred->pendingRows(
                $locationId, $productId, true
            ) !== []) {
                $fail('Deferred settlement required.');
            }

            $live = DB::table('inventory_batches')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $snapshot = collect(json_decode(
                $item->batch_snapshot,
                true,
                512,
                JSON_THROW_ON_ERROR
            ))->keyBy('id');

            if ($snapshot->count() !== $live->count()) {
                $fail('Batch list changed.');
            }

            $currentTotal = '0.000';

            foreach ($live as $id => $batch) {

                $old = $snapshot->get($id);

                if (!$old) {
                    $fail('Batch snapshot missing.');
                }

                foreach ([
                    'available_quantity',
                    'batch_number',
                    'manufacturing_date',
                    'expiry_date',
                    'unit_cost',
                    'base_unit_cost',
                    'currency_id',
                    'updated_at'
                ] as $field) {

                    if (!array_key_exists($field, $old) ||
                        (string)$old[$field] !==
                        (string)$batch->$field) {
                        $fail('Batch changed. Recount required.');
                    }
                }

                if (bccomp(
                    (string)$batch->available_quantity,
                    '0', 3
                ) < 0) {
                    $fail('Negative batch balance.');
                }

                $currentTotal = bcadd(
                    $currentTotal,
                    (string)$batch->available_quantity,
                    3
                );
            }

            if (bccomp(
                $currentTotal,
                (string)$stock->quantity, 3
            ) !== 0) {
                $fail('Book balance and batch total mismatch.');
            }

            $saved = DB::table(
                'inventory_reconciliation_batches'
            )
                ->where('reconciliation_item_id', $itemId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($saved->isEmpty()) {
                $fail('Batch review required.');
            }

            $total = '0.000';
            $value = '0.0000000';

            $existing = [];
            $new = [];
            $numbers = [];

            $target = bcadd(
                (string)$item->actual_quantity, '0', 3
            );

            if (bccomp($target, '0', 3) < 0) {
                $fail('Invalid physical quantity.');
            }


            $unit = DB::table('units')
                ->where('id', $product->unit_id)
                ->first();

            if (!$unit) {
                $fail('Verified inventory unit required.');
            }

            $precision = $unit->allow_decimal
                ? max(0, min(3, (int)$unit->precision))
                : 0;

            foreach ($saved as $row) {

                $qty = bcadd(
                    (string)$row->actual_quantity, '0', 3
                );

                $cost = bcadd(
                    (string)($row->verified_unit_cost ?? 0),
                    '0', 4
                );

                if (bccomp($qty, '0', 3) < 0) {
                    $fail('Negative physical batch.');
                }


                if (bccomp(
                    $qty,
                    bcadd($qty, '0', $precision),
                    3
                ) !== 0) {
                    $fail('Invalid batch unit precision.');
                }

                if ($product->unit === 'piece' &&
                    bccomp($qty, bcadd($qty,'0',0),3) !== 0) {
                    $fail('Invalid piece quantity.');
                }

                if (bccomp($qty, '0', 3) > 0) {

                    if (bccomp($cost, '0', 4) <= 0) {
                        $fail('Verified batch cost required.');
                    }

                    if ($product->tracks_expiry &&
                        !$row->expiry_date) {
                        $fail('Expiry date required.');
                    }

                    if ($row->expiry_date &&
                        $row->expiry_date <
                            today()->toDateString()) {
                        $fail('Expired stock requires quarantine.');
                    }

                    if ($row->manufacturing_date &&
                        $row->manufacturing_date >
                            today()->toDateString()) {
                        $fail('Future manufacturing date.');
                    }

                    if ($row->manufacturing_date &&
                        $row->expiry_date &&
                        $row->expiry_date <
                            $row->manufacturing_date) {
                        $fail('Invalid batch dates.');
                    }
                }

                if ($row->existing_batch_id) {

                    $id = (int)$row->existing_batch_id;

                    $batch = $live->get($id);

                    if (!$batch || isset($existing[$id])) {
                        $fail('Invalid or duplicate existing batch.');
                    }

                    if (bccomp(
                        $qty,
                        (string)$batch->available_quantity,
                        3
                    ) > 0) {
                        $fail('Additional quantity requires a new batch.');
                    }

                    if (bccomp($qty, '0', 3) > 0) {

                        if (bccomp(
                            $cost,
                            (string)$batch->base_unit_cost, 4
                        ) !== 0) {
                            $fail('Existing batch cost change requires review.');
                        }

                        foreach ([
                            'batch_number',
                            'manufacturing_date',
                            'expiry_date'
                        ] as $field) {

                            if ((string)$row->$field !==
                                (string)$batch->$field) {
                                $fail('Existing batch metadata changed.');
                            }
                        }
                    }

                    $existing[$id] = $qty;

                } elseif (bccomp($qty, '0', 3) > 0) {

                    $number = trim(
                        (string)$row->batch_number
                    );

                    $key = mb_strtolower($number);

                    if ($number === '' ||
                        isset($numbers[$key]) ||
                        DB::table('inventory_batches')
                            ->where('location_id', $locationId)
                            ->where('product_id', $productId)
                            ->where('batch_number', $number)
                            ->exists()) {
                        $fail('Invalid or duplicate batch number.');
                    }

                    $numbers[$key] = true;

                    $new[] = [
                        'row' => $row,
                        'quantity' => $qty,
                        'cost' => $cost,
                        'number' => $number,
                    ];
                }

                $total = bcadd($total, $qty, 3);

                $value = bcadd(
                    $value,
                    bcmul($qty, $cost, 7),
                    7
                );
            }

            foreach ($live as $id => $batch) {

                if (bccomp(
                    (string)$batch->available_quantity,
                    '0', 3
                ) > 0 && !isset($existing[$id])) {
                    $fail('Every positive batch must be counted.');
                }
            }

            if (bccomp($total, $target, 3) !== 0) {
                $fail('Physical batch total mismatch.');
            }

            $prefix = "ir:{$documentId}:{$itemId}:batch";

            if (DB::table('stock_movements')
                ->where('idempotency_key', 'like', $prefix.':%')
                ->exists()) {
                $fail('Batch movements already exist.');
            }

            foreach ($existing as $id => $qty) {

                $batch = $live->get($id);

                $difference = bcsub(
                    (string)$batch->available_quantity,
                    $qty, 3
                );

                if (bccomp($difference, '0', 3) <= 0) {
                    continue;
                }

                $this->inventory->decrease(
                    locationId: $locationId,
                    productId: $productId,
                    quantity: (float)$difference,
                    reason: \App\Enums\MovementReason::StockCountAdjustment,
                    userId: $userId,
                    referenceType: 'inventory_reconciliations',
                    referenceId: $documentId,
                    idempotencyKey: "{$prefix}:out:{$id}",
                    movementType: \App\Enums\MovementType::Adjustment,
                    note: 'Physical batch shortage',
                    unitCost: (string)$batch->base_unit_cost,
                    inventoryBatchId: $id
                );

                DB::table('inventory_batches')
                    ->where('id', $id)
                    ->update([
                        'available_quantity' => $qty,
                        'updated_at' => now(),
                    ]);
            }

            foreach ($new as $entry) {

                $row = $entry['row'];
                $qty = $entry['quantity'];
                $cost = $entry['cost'];

                $id = DB::table('inventory_batches')
                    ->insertGetId([
                        'product_id' => $productId,
                        'location_id' => $locationId,
                        'batch_number' => $entry['number'],
                        'manufacturing_date' =>
                            $row->manufacturing_date,
                        'expiry_date' => $row->expiry_date,
                        'received_quantity' => $qty,
                        'available_quantity' => $qty,
                        'unit_cost' => $cost,
                        'base_unit_cost' => $cost,
                        'goods_receipt_item_id' => null,
                        'production_batch_id' => null,
                        'currency_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                $this->inventory->increase(
                    locationId: $locationId,
                    productId: $productId,
                    quantity: (float)$qty,
                    reason: \App\Enums\MovementReason::StockCountAdjustment,
                    userId: $userId,
                    referenceType: 'inventory_reconciliations',
                    referenceId: $documentId,
                    unitCost: $cost,
                    inventoryBatchId: $id,
                    idempotencyKey: "{$prefix}:in:{$row->id}",
                    movementType: \App\Enums\MovementType::Adjustment,
                    note: 'Physical opening batch'
                );
            }

            $final = DB::table('inventories')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            $batchTotal = DB::table('inventory_batches')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->sum('available_quantity');

            if (!$final ||
                bccomp((string)$final->quantity,$target,3) !== 0 ||
                bccomp((string)$batchTotal,$target,3) !== 0) {
                $fail('Final batch verification failed.');
            }

            $expectedCost = bccomp($target,'0',3) > 0
                ? bcdiv($value,$target,4)
                : '0.0000';


            // TISH V450 TRACKED VALUATION

            $oldCost = bcadd(
                (string)$final->unit_cost,'0',4
            );

            $newCost = bcadd(
                $expectedCost,'0',4
            );

            if (bccomp($newCost,'0',4) < 0) {
                $fail('Invalid tracked valuation.');
            }

            if (bccomp($oldCost,$newCost,4) !== 0) {

                $key = "ir:{$documentId}:{$itemId}:valuation";

                if (DB::table(
                    'inventory_reconciliation_valuations'
                )->where('idempotency_key',$key)->exists()) {
                    $fail('Duplicate tracked valuation.');
                }

                $oldValue = bcmul($target,$oldCost,4);
                $newValue = bcmul($target,$newCost,4);

                DB::table(
                    'inventory_reconciliation_valuations'
                )->insert([
                    'reconciliation_id' => $documentId,
                    'reconciliation_item_id' => $itemId,
                    'location_id' => $locationId,
                    'product_id' => $productId,
                    'created_by' => $userId,
                    'quantity' => $target,
                    'old_unit_cost' => $oldCost,
                    'new_unit_cost' => $newCost,
                    'old_value' => $oldValue,
                    'new_value' => $newValue,
                    'value_difference' => bcsub(
                        $newValue,$oldValue,4
                    ),
                    'idempotency_key' => $key,
                    'notes' => 'Tracked batch reconciliation',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('inventories')
                    ->where('id',$final->id)
                    ->update([
                        'unit_cost' => $newCost,
                        'updated_at' => now(),
                    ]);
            }

            $verifiedCost = DB::table('inventories')
                ->where('id',$final->id)
                ->value('unit_cost');

            if (
                $verifiedCost === null ||
                bccomp(
                    (string)$verifiedCost,$expectedCost,4
                ) !== 0
            ) {
                $fail('Final tracked valuation failed.');
            }


            $updated = DB::table(
                'inventory_reconciliation_items'
            )
                ->where('id', $itemId)
                ->where('status', 'counted')
                ->update([
                    'status' => 'posted',
                    'revision' => DB::raw('revision + 1'),
                    'updated_at' => now(),
                ]);

            if ($updated !== 1) {
                $fail('Item status conflict.');
            }

            return [
                'document_id' => $documentId,
                'item_id' => $itemId,
                'product_id' => $productId,
                'actual_quantity' => $target,
                'batch_total' => (string)$batchTotal,
                'unit_cost' => $expectedCost,
                'posted' => true,
            ];
        });
    }

}
