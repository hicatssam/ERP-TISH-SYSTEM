<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

class InventoryReconciliationPlanService
{
    private function decimal($value, int $scale = 3): string
    {
        return bcadd((string) ($value ?? 0), '0', $scale);
    }

    private function normalizeRows($rows, array $fields): array
    {
        return collect($rows)
            ->sortBy('id')
            ->values()
            ->map(function ($row) use ($fields) {
                $row = (array) $row;
                $result = [];

                foreach ($fields as $field) {
                    $result[$field] = isset($row[$field])
                        ? (string) $row[$field]
                        : null;
                }

                return $result;
            })->all();
    }

    public function build(int $documentId): array
    {
        return DB::transaction(function () use ($documentId) {
            $document = DB::table('inventory_reconciliations')
                ->where('id', $documentId)
                ->where('location_id', 1)
                ->firstOrFail();

            $location = $document->location_id;

            $items = DB::table('inventory_reconciliation_items as i')
                ->join('products as p', 'p.id', '=', 'i.product_id')
                ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
                ->where('i.reconciliation_id', $documentId)
                ->select(
                    'i.*',
                    'p.name',
                    'p.name_ar',
                    'p.unit',
                    'p.tracks_batch',
                    'p.tracks_expiry',
                    'p.product_type',
                    'p.is_raw_material',
                    'u.allow_decimal',
                    'u.precision as unit_precision'
                )
                ->orderBy('i.product_id')
                ->get();

            $inventories = DB::table('inventories')
                ->where('location_id', $location)
                ->get()
                ->keyBy('product_id');

            $movements = DB::table('stock_movements')
                ->where('location_id', $location)
                ->selectRaw('product_id, MAX(id) AS watermark')
                ->groupBy('product_id')
                ->pluck('watermark', 'product_id');

            $batches = DB::table('inventory_batches')
                ->where('location_id', $location)
                ->orderBy('id')
                ->get()
                ->groupBy('product_id');

            $draftBatches = DB::table(
                'inventory_reconciliation_batches as b'
            )
                ->join(
                    'inventory_reconciliation_items as i',
                    'i.id',
                    '=',
                    'b.reconciliation_item_id'
                )
                ->where('i.reconciliation_id', $documentId)
                ->select('b.*')
                ->get()
                ->groupBy('reconciliation_item_id');

            $deferred = DB::table('order_inventory_consumptions')
                ->where('location_id', $location)
                ->where('inventory_mode', 'pos_deferred')
                ->whereNull('restored_at')
                ->orderBy('id')
                ->get()
                ->groupBy('stock_product_id');

            $summary = [
                'total' => $items->count(),
                'counted' => 0,
                'posted' => 0,
                'not_counted' => 0,
                'ready_for_review' => 0,
                'blocked' => 0,
                'movement_conflicts' => 0,
                'deferred_conflicts' => 0,
                'batch_conflicts' => 0,
                'negative' => 0,
                'cost_revaluation' => 0,
                'deferred_candidates' => 0,
                'book_value' => '0.00',
                'target_value' => '0.00',
                'quantity_value_effect' => '0.00',
                'revaluation_effect' => '0.00',
            ];

            $rows = [];

            $batchFields = [
                'id',
                'batch_number',
                'available_quantity',
                'received_quantity',
                'unit_cost',
                'base_unit_cost',
                'currency_id',
                'manufacturing_date',
                'expiry_date',
                'updated_at',
            ];

            $deferredFields = [
                'id',
                'order_id',
                'order_item_id',
                'inventory_mode',
                'consumed_quantity',
                'order_quantity',
                'revision',
                'restored_at',
                'wasted_at',
                'updated_at',
            ];

            foreach ($items as $item) {
                $pid = $item->product_id;

                $inv = $inventories->get($pid);

                $current = $this->decimal($inv->quantity ?? 0);
                $oldCost = $this->decimal($inv->unit_cost ?? 0, 4);

                $actual = $item->actual_quantity === null
                    ? null
                    : $this->decimal($item->actual_quantity);

                $cost = $item->verified_unit_cost === null
                    ? null
                    : $this->decimal($item->verified_unit_cost, 4);

                $tracked = (bool) $item->tracks_batch
                    || (bool) $item->tracks_expiry;

                $liveBatches = $batches->get($pid, collect());

                $savedBatches = $draftBatches->get(
                    $item->id,
                    collect()
                );

                $liveDeferred = $deferred->get($pid, collect());

                $liveWatermark = (int) $movements->get($pid, 0);

                $flags = [];


                // TISH V3943
                $pendingRows = app(
                    ReconciliationDeferredService::class
                )->pendingRows(
                    (int)$location,
                    (int)$pid
                );

                $pending = '0.000';

                foreach ($pendingRows as $entry) {
                    $pending = bcadd(
                        $pending,
                        $entry['pending_quantity'],
                        3
                    );
                }

                if (bccomp($current, '0', 3) < 0) {
                    $summary['negative']++;
                }

                $difference = null;
                $targetValue = null;
                $quantityEffect = null;
                $revaluationEffect = null;

                $deferredCandidates = [];

                if ($actual === null) {
                    $summary['not_counted']++;
                    $flags[] = 'not_counted';
                } else {
                    $summary['counted']++;

                    if (!$item->counted_at) {
                        $flags[] = 'missing_count_timestamp';
                    }

                    if (
                        $item->movement_watermark === null ||
                        (int) $item->movement_watermark !==
                            $liveWatermark ||
                        bccomp(
                            $current,
                            (string) $item->book_quantity,
                            3
                        ) !== 0 ||
                        bccomp(
                            $oldCost,
                            (string) $item->book_unit_cost,
                            4
                        ) !== 0
                    ) {
                        $flags[] = 'movement_conflict';
                        $summary['movement_conflicts']++;
                    }

                    $snapshot = json_decode(
                        $item->batch_snapshot ?? 'null',
                        true
                    );

                    $deferredSnapshot = json_decode(
                        $item->deferred_snapshot ?? 'null',
                        true
                    );

                    if (!is_array($deferredSnapshot)) {
                        $flags[] = 'missing_deferred_snapshot';
                    } elseif (
                        $this->normalizeRows(
                            $deferredSnapshot,
                            $deferredFields
                        ) !==
                        $this->normalizeRows(
                            $liveDeferred,
                            $deferredFields
                        )
                    ) {
                        $flags[] = 'deferred_conflict';
                        $summary['deferred_conflicts']++;
                    } else {
                        foreach ($pendingRows as $entry) {
                            $deferredCandidates[] = [
                                'id' => $entry['consumption_id'],
                                'revision' => $entry['revision'],
                                'quantity' => $entry['pending_quantity'],
                            ];
                        }
                    }

                    foreach ([
                        'reserved_quantity',
                        'damaged_quantity',
                        'in_transit_quantity'
                    ] as $field) {
                        if (
                            bccomp(
                                (string) ($inv->{$field} ?? 0),
                                '0',
                                3
                            ) !== 0
                        ) {
                            $flags[] = 'stock_state_conflict';
                            break;
                        }
                    }

                    $precision = $item->allow_decimal === null
                        ? 3
                        : (
                            $item->allow_decimal
                                ? min(3, (int) $item->unit_precision)
                                : 0
                        );

                    if (
                        bccomp(
                            $actual,
                            bcadd($actual, '0', $precision),
                            3
                        ) !== 0
                    ) {
                        $flags[] = 'invalid_unit_precision';
                    }

                    if ($tracked) {
                        if (
                            !is_array($snapshot) ||
                            $this->normalizeRows(
                                $snapshot,
                                $batchFields
                            ) !==
                            $this->normalizeRows(
                                $liveBatches,
                                $batchFields
                            )
                        ) {
                            $flags[] = 'batch_conflict';
                            $summary['batch_conflicts']++;
                        }

                        $batchTotal = '0.000';
                        $batchValue = '0.0000000';
                        $seen = [];

                        foreach ($savedBatches as $batch) {
                            $qty = $this->decimal(
                                $batch->actual_quantity
                            );

                            $batchTotal = bcadd(
                                $batchTotal, $qty, 3
                            );

                            if ($batch->existing_batch_id) {
                                if (
                                    isset($seen[
                                        $batch->existing_batch_id
                                    ]) ||
                                    !$liveBatches->contains(
                                        'id',
                                        $batch->existing_batch_id
                                    )
                                ) {
                                    $flags[] = 'invalid_batch';
                                }

                                $seen[
                                    $batch->existing_batch_id
                                ] = true;
                            }

                            if (bccomp($qty, '0', 3) > 0) {
                                if (
                                    $item->tracks_expiry &&
                                    !$batch->expiry_date
                                ) {
                                    $flags[] = 'missing_expiry';
                                }

                                if (
                                    $batch->expiry_date &&
                                    $batch->expiry_date <
                                        now()->toDateString()
                                ) {
                                    $flags[] = 'expired_batch_review';
                                }

                                if (
                                    $batch->verified_unit_cost === null ||
                                    bccomp(
                                        (string) $batch->verified_unit_cost,
                                        '0', 4
                                    ) <= 0
                                ) {
                                    $flags[] = 'batch_cost_required';
                                }
                            }

                            $batchValue = bcadd(
                                $batchValue,
                                bcmul(
                                    $qty,
                                    (string) (
                                        $batch->verified_unit_cost ?? 0
                                    ),
                                    7
                                ),
                                7
                            );
                        }

                        if (
                            $savedBatches->isEmpty() ||
                            bccomp($batchTotal, $actual, 3) !== 0
                        ) {
                            $flags[] = 'batch_total_mismatch';
                        }

                        if (bccomp($actual, '0', 3) > 0) {
                            $cost = bcdiv($batchValue, $actual, 4);
                        }
                    } else {
                        if (
                            !is_array($snapshot) ||
                            !array_key_exists('inventory', $snapshot)
                        ) {
                            $flags[] = 'missing_inventory_snapshot';
                        }

                        if (
                            $liveBatches->contains(
                                fn ($b) =>
                                    bccomp(
                                        (string) $b->available_quantity,
                                        '0', 3
                                    ) > 0
                            )
                        ) {
                            $flags[] = 'unexpected_batches';
                        }
                    }

                    if (
                        bccomp($actual, '0', 3) > 0 &&
                        (
                            $cost === null ||
                            bccomp($cost, '0', 4) <= 0
                        )
                    ) {
                        $flags[] = 'cost_required';
                    }

                    $difference = bcsub($actual, $current, 3);

                    $quantityEffect = bcmul(
                        $difference,
                        $oldCost,
                        2
                    );

                    if ($cost !== null) {
                        $targetValue = bcmul($actual, $cost, 2);

                        $revaluationEffect = bcmul(
                            $actual,
                            bcsub($cost, $oldCost, 4),
                            2
                        );

                        if (
                            bccomp($revaluationEffect, '0', 2) !== 0
                        ) {
                            $summary['cost_revaluation']++;
                        }
                    }

                    if ($deferredCandidates) {
                        $flags[] = 'deferred_confirmation_required';
                    }

                    $summary['deferred_candidates'] +=
                        count($deferredCandidates);
                }

                if ($item->status === 'posted') {
                    $summary['posted']++;
                    $flags = ['already_posted'];
                    $deferredCandidates = [];
                }

                $flags = array_values(array_unique($flags));

                $bookValue = bcmul($current, $oldCost, 2);

                if ($actual !== null && $targetValue !== null) {
                    $summary['book_value'] = bcadd(
                        $summary['book_value'], $bookValue, 2
                    );

                    $summary['target_value'] = bcadd(
                        $summary['target_value'], $targetValue, 2
                    );

                    $summary['quantity_value_effect'] = bcadd(
                        $summary['quantity_value_effect'],
                        $quantityEffect ?? '0', 2
                    );

                    $summary['revaluation_effect'] = bcadd(
                        $summary['revaluation_effect'],
                        $revaluationEffect ?? '0', 2
                    );
                }

                if ($item->status !== 'posted') {
                    $summary[
                        $flags ? 'blocked' : 'ready_for_review'
                    ]++;
                }

                $rows[] = [
                    'item_id' => $item->id,
                    'product_id' => $pid,
                    'name' => $item->name_ar ?: $item->name,
                    'unit' => $item->unit,
                    'product_type' => $item->product_type,
                    'is_raw_material' => $item->is_raw_material,
                    'current_quantity' => $current,
                    'actual_quantity' => $actual,
                    'difference' => $difference,
                    'current_cost' => $oldCost,
                    'target_cost' => $cost,
                    'book_value' => $bookValue,
                    'target_value' => $targetValue,
                    'quantity_effect' => $quantityEffect,
                    'revaluation_effect' => $revaluationEffect,
                    'pending_deferred' => $pending,
                    'deferred_candidates' => $deferredCandidates,
                    'movement_watermark' => $liveWatermark,
                    'revision' => $item->revision,
                    'flags' => $flags,
                    'posting_enabled' => false,
                ];
            }

            return [
                'document' => $document,
                'summary' => $summary,
                'rows' => $rows,
                'generated_at' => now()->toDateTimeString(),
                'posting_enabled' => false,
            ];
        });
    }
}
