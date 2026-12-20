<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

class InventoryReconciliationReviewService
{
    public function review(int $documentId): array
    {
        $document = DB::table('inventory_reconciliations')
            ->where('id', $documentId)
            ->first();

        abort_unless($document, 404);

        $items = DB::table('inventory_reconciliation_items as i')
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->where('i.reconciliation_id', $documentId)
            ->select('i.*', 'p.tracks_batch', 'p.tracks_expiry')
            ->get();

        $inventory = DB::table('inventories')
            ->where('location_id', $document->location_id)
            ->get()
            ->keyBy('product_id');

        $batches = DB::table('inventory_batches')
            ->where('location_id', $document->location_id)
            ->where('available_quantity', '>', 0)
            ->get()
            ->groupBy('product_id');

        $savedBatches = DB::table(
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

        $deferred = $items->mapWithKeys(fn($item) => [
            $item->product_id => app(\App\Services\Inventory\ReconciliationDeferredService::class)->pendingQuantity(
                (int)$document->location_id,
                (int)$item->product_id
            ),
        ]);

        $summary = array_fill_keys([
            'total',
            'not_counted',
            'negative',
            'increase',
            'decrease',
            'unchanged',
            'cost_review',
            'batch_review',
            'expired',
            'missing_expiry',
            'changed_balance',
            'deferred',
            'blocked',
            'reviewed',
        ], 0);

        $summary['total'] = $items->count();

        $rows = [];

        foreach ($items as $item) {
            $inv = $inventory->get($item->product_id);

            $current = (string) ($inv->quantity ?? 0);
            $book = (string) $item->book_quantity;

            $actual = $item->actual_quantity === null
                ? null
                : (string) $item->actual_quantity;

            $tracked = (bool) $item->tracks_batch
                || (bool) $item->tracks_expiry;

            $pending = (string) $deferred->get(
                $item->product_id, 0
            );

            $flags = [];

            $flag = function ($key, $label)
                use (&$summary, &$flags) {
                    $summary[$key]++;
                    $flags[] = $label;
                };

            if (bccomp($current, '0', 3) < 0) {
                $summary['negative']++;
            }

            if (bccomp($current, $book, 3) !== 0) {
                $flag('changed_balance', 'balance_changed');
            }

            if (bccomp($pending, '0', 3) > 0) {
                $flag('deferred', 'deferred_review');
            }

            $expired = false;
            $missingExpiry = false;

            foreach (
                $batches->get($item->product_id, collect())
                as $batch
            ) {
                if (
                    $batch->expiry_date &&
                    substr($batch->expiry_date, 0, 10)
                        < now()->toDateString()
                ) {
                    $expired = true;
                }

                if (
                    $item->tracks_expiry &&
                    !$batch->expiry_date
                ) {
                    $missingExpiry = true;
                }
            }

            if ($expired) {
                $flag('expired', 'expired_stock');
            }

            if ($missingExpiry) {
                $flag('missing_expiry', 'missing_expiry');
            }

            $difference = null;
            $value = null;

            if ($actual === null) {
                $flag('not_counted', 'not_counted');
            } else {
                $difference = bcsub($actual, $current, 3);

                $direction = bccomp($difference, '0', 3);

                $summary[
                    $direction > 0 ? 'increase' :
                    ($direction < 0 ? 'decrease' : 'unchanged')
                ]++;

                $cost = (string) (
                    $item->verified_unit_cost ?? 0
                );

                if (
                    bccomp($actual, '0', 3) > 0 &&
                    bccomp($cost, '0', 4) <= 0
                ) {
                    $flag('cost_review', 'cost_required');
                }

                if (bccomp($cost, '0', 4) > 0) {
                    $value = bcmul($actual, $cost, 4);
                }

                if ($tracked) {
                    $review = $savedBatches->get(
                        $item->id, collect()
                    );

                    $total = '0';

                    foreach ($review as $batch) {
                        $total = bcadd(
                            $total,
                            (string) $batch->actual_quantity,
                            3
                        );
                    }

                    if (
                        $review->isEmpty() ||
                        bccomp($total, $actual, 3) !== 0
                    ) {
                        $flag('batch_review', 'batch_review');
                    }
                }

                if (
                    bccomp(
                        (string) ($inv->reserved_quantity ?? 0),
                        $actual,
                        3
                    ) > 0
                ) {
                    $flags[] = 'reserved_conflict';
                }

                if (
                    bccomp(
                        (string) ($inv->damaged_quantity ?? 0),
                        '0', 3
                    ) > 0 ||
                    bccomp(
                        (string) ($inv->in_transit_quantity ?? 0),
                        '0', 3
                    ) > 0
                ) {
                    $flags[] = 'stock_state_review';
                }
            }

            $summary[$flags ? 'blocked' : 'reviewed']++;

            $rows[$item->id] = [
                'current_quantity' => $current,
                'difference' => $difference,
                'estimated_value' => $value,
                'tracked' => $tracked,
                'deferred_quantity' => $pending,
                'flags' => $flags,
                'posting_enabled' => false,
            ];
        }

        return [
            'summary' => $summary,
            'rows' => $rows,
            'posting_enabled' => false,
        ];
    }
}
