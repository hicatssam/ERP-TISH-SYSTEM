<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

class ReconciliationDeferredService
{
    public function pendingRows(
        int $locationId,
        int $productId,
        bool $lock = false
    ): array {

        if ($lock && DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Deferred locking requires a transaction.'
            );
        }

        $query = DB::table('order_inventory_consumptions')
            ->where('location_id', $locationId)
            ->where('stock_product_id', $productId)
            ->where('inventory_mode', 'pos_deferred')
            ->whereNull('restored_at')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $rows = $query->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $settled = DB::table(
            'inventory_reconciliation_deferred_settlements'
        )
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->whereIn('consumption_id', $rows->pluck('id'))
            ->selectRaw(
                'consumption_id, SUM(settled_quantity) AS total'
            )
            ->groupBy('consumption_id')
            ->pluck('total', 'consumption_id');

        $result = [];

        foreach ($rows as $row) {

            $consumed = bcadd(
                (string)$row->consumed_quantity,
                '0',
                3
            );

            $covered = bcadd(
                (string)($settled[$row->id] ?? 0),
                '0',
                3
            );

            $pending = bcsub(
                $consumed,
                $covered,
                3
            );

            if (bccomp($pending, '0', 3) <= 0) {
                continue;
            }

            $result[] = [
                'consumption_id' => (int)$row->id,
                'order_id' => (int)$row->order_id,
                'location_id' => $locationId,
                'product_id' => $productId,
                'revision' => (int)$row->revision,
                'consumed_quantity' => $consumed,
                'settled_quantity' => $covered,
                'pending_quantity' => $pending,
            ];
        }

        return $result;
    }

    public function pendingQuantity(
        int $locationId,
        int $productId
    ): string {

        $total = '0.000';

        foreach (
            $this->pendingRows($locationId, $productId)
            as $row
        ) {
            $total = bcadd(
                $total,
                $row['pending_quantity'],
                3
            );
        }

        return $total;
    }

    /**
     * Pending quantity of many products at once, keyed "location:product".
     * Same rule as pendingRows(), without one query per product.
     *
     * @return array<string, string>
     */
    public function pendingTotals(?int $locationId = null): array
    {
        $settled = DB::table('inventory_reconciliation_deferred_settlements')
            ->selectRaw('consumption_id, SUM(settled_quantity) AS total')
            ->groupBy('consumption_id');

        $totals = [];

        DB::table('order_inventory_consumptions as c')
            ->leftJoinSub($settled, 's', 's.consumption_id', '=', 'c.id')
            ->where('c.inventory_mode', 'pos_deferred')
            ->whereNull('c.restored_at')
            ->when($locationId, fn ($query) => $query->where('c.location_id', $locationId))
            ->orderBy('c.id')
            ->select('c.location_id', 'c.stock_product_id', 'c.consumed_quantity', 's.total as settled')
            ->get()
            ->each(function ($row) use (&$totals): void {
                $pending = bcsub(
                    bcadd((string) $row->consumed_quantity, '0', 3),
                    bcadd((string) ($row->settled ?? 0), '0', 3),
                    3
                );

                if (bccomp($pending, '0', 3) > 0) {
                    $key = $row->location_id.':'.$row->stock_product_id;
                    $totals[$key] = bcadd($totals[$key] ?? '0', $pending, 3);
                }
            });

        return $totals;
    }

    public function settleConfirmed(
        int $documentId,
        int $itemId,
        int $userId,
        array $confirmedRows
    ): string {

        $this->assertDeferredSnapshotUnchanged(
            $documentId,
            $itemId
        );


        if (DB::transactionLevel() < 1) {
            throw new \LogicException(
                'Settlement requires an outer transaction.'
            );
        }

        $actor = \App\Models\User::findOrFail($userId);

        if (!$actor->isAdmin() ||
            !$actor->can('inventory.count')) {
            throw new \RuntimeException(
                'Unauthorized settlement.'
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
                'Invalid reconciliation document.'
            );
        }

        $item = DB::table('inventory_reconciliation_items')
            ->where('id', $itemId)
            ->where('reconciliation_id', $documentId)
            ->lockForUpdate()
            ->first();

        if (!$item ||
            $item->actual_quantity === null ||
            $item->counted_at === null ||
            $item->movement_watermark === null ||
            $item->deferred_snapshot === null ||
            $item->status !== 'counted') {
            throw new \RuntimeException(
                'A verified physical count is required.'
            );
        }

        $locationId = (int)$document->location_id;
        $productId = (int)$item->product_id;

        $live = $this->pendingRows(
            $locationId,
            $productId,
            true
        );

        $snapshot = json_decode(
            $item->deferred_snapshot,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $saved = [];

        foreach ($snapshot as $row) {

            if (!isset(
                $row['id'],
                $row['revision'],
                $row['consumed_quantity']
            )) {
                throw new \RuntimeException(
                    'Invalid deferred snapshot.'
                );
            }

            $saved[(int)$row['id']] = [
                'revision' => (int)$row['revision'],
                'quantity' => bcadd(
                    (string)$row['consumed_quantity'],
                    '0',
                    3
                ),
            ];
        }

        $confirmed = [];

        foreach ($confirmedRows as $row) {

            $id = (int)$row['consumption_id'];

            if (isset($confirmed[$id])) {
                throw new \RuntimeException(
                    'Duplicate confirmation.'
                );
            }

            $confirmed[$id] = bcadd(
                (string)$row['pending_quantity'],
                '0',
                3
            );
        }

        if (count($confirmed) !== count($live)) {
            throw new \RuntimeException(
                'Deferred consumption changed. Recount required.'
            );
        }

        $total = '0.000';

        foreach ($live as $row) {

            $id = $row['consumption_id'];

            if (!isset($saved[$id], $confirmed[$id]) ||
                $saved[$id]['revision'] !== $row['revision'] ||
                $saved[$id]['quantity'] !== $row['consumed_quantity'] ||
                $confirmed[$id] !== $row['pending_quantity']) {

                throw new \RuntimeException(
                    'Deferred snapshot changed. Recount required.'
                );
            }

            $order = DB::table('orders')
                ->where('id', $row['order_id'])
                ->first();

            if (!$order || $order->status !== 'completed') {
                throw new \RuntimeException(
                    'Only completed orders may be settled.'
                );
            }

            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->insert([
                'reconciliation_id' => $documentId,
                'reconciliation_item_id' => $itemId,
                'consumption_id' => $id,
                'location_id' => $locationId,
                'product_id' => $productId,
                'consumed_quantity' => $row['consumed_quantity'],
                'previously_settled_quantity' => $row['settled_quantity'],
                'settled_quantity' => $row['pending_quantity'],
                'consumption_revision' => $row['revision'],
                'settled_by' => $userId,
                'counted_at' => $item->counted_at,
                'idempotency_key' => "ir:{$documentId}:{$itemId}:deferred:{$id}",
                'notes' => 'Covered by confirmed physical count',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $total = bcadd(
                $total,
                $row['pending_quantity'],
                3
            );
        }

        return $total;
    }



    /**
     * TISH V480: Compare the complete deferred consumption
     * snapshot, including rows removed since physical counting.
     */
    public function assertDeferredSnapshotUnchanged(
        int $documentId,
        int $itemId
    ): void {

        if (DB::transactionLevel() < 1) {
            throw new \RuntimeException(
                'Deferred snapshot validation requires a transaction.'
            );
        }

        $document = DB::table('inventory_reconciliations')
            ->where('id', $documentId)
            ->lockForUpdate()
            ->first();

        $item = DB::table('inventory_reconciliation_items')
            ->where('id', $itemId)
            ->where('reconciliation_id', $documentId)
            ->lockForUpdate()
            ->first();

        if (
            !$document
            || !$item
            || $document->status !== 'draft'
            || $item->status !== 'counted'
            || !$item->counted_at
            || $item->deferred_snapshot === null
        ) {
            throw new \RuntimeException(
                'A valid deferred count snapshot is required.'
            );
        }

        $snapshot = json_decode(
            $item->deferred_snapshot,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($snapshot)) {
            throw new \RuntimeException(
                'Invalid deferred snapshot.'
            );
        }

        $live = DB::table('order_inventory_consumptions')
            ->where('location_id', $document->location_id)
            ->where('stock_product_id', $item->product_id)
            ->where('inventory_mode', 'pos_deferred')
            ->whereNull('restored_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->map(fn($row) => (array)$row)
            ->all();

        $normalize = static function(array $rows): array {

            $result = [];

            foreach ($rows as $row) {

                if (
                    !isset(
                        $row['id'],
                        $row['revision'],
                        $row['consumed_quantity']
                    )
                ) {
                    throw new \RuntimeException(
                        'Invalid deferred snapshot row.'
                    );
                }

                $id = (int)$row['id'];

                if (isset($result[$id])) {
                    throw new \RuntimeException(
                        'Duplicate deferred snapshot row.'
                    );
                }

                $result[$id] = [
                    'revision' => (int)$row['revision'],
                    'quantity' => bcadd(
                        (string)$row['consumed_quantity'],
                        '0',
                        3
                    ),
                ];
            }

            ksort($result);

            return $result;
        };

        if ($normalize($snapshot) !== $normalize($live)) {

            throw new \RuntimeException(
                'Deferred consumption changed. Reload and recount.'
            );
        }
    }


}
