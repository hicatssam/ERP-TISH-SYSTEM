<?php

namespace App\Services\Inventory;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReconciliationApprovalService
{
    public function __construct(
        private readonly ReconciliationPostingService $posting
    ) {}

    public function approve(
        int $documentId,
        int $userId,
        array $selectedItems,
        bool $approveAll = false,
        array $confirmedDeferred = [], array $expectedRevisions = []
    ): array {


        // TISH V404 SERVICE SAFETY SWITCH

        if (!config(
            'inventory_reconciliation.posting_enabled',
            false
        )) {
            throw new \RuntimeException(
                'Inventory reconciliation posting is disabled.'
            );
        }

        $actor = User::findOrFail($userId);

        if (!$actor->isAdmin() ||
            !$actor->can('inventory.count')) {
            throw new \RuntimeException(
                'Unauthorized reconciliation approval.'
            );
        }

        return DB::transaction(function () use (
            $documentId,
            $userId,
            $selectedItems,
            $approveAll,
            $confirmedDeferred,
            $expectedRevisions
        ) {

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

            $items = DB::table(
                'inventory_reconciliation_items'
            )
                ->where('reconciliation_id', $documentId)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new \RuntimeException(
                    'Empty reconciliation document.'
                );
            }

            $remaining = $items->filter(
                fn($item) => $item->status !== 'posted'
            );

            if ($approveAll) {

                $selected = $remaining;

            } else {

                $requested = collect($selectedItems)
                    ->map(fn($id) => (int)$id)
                    ->unique()
                    ->values();

                if ($requested->isEmpty()) {
                    throw new \RuntimeException(
                        'Select at least one item.'
                    );
                }

                $selected = $remaining->filter(
                    fn($item) => $requested->contains(
                        (int)$item->id
                    )
                );

                if ($selected->count() !==
                    $requested->count()) {
                    throw new \RuntimeException(
                        'Invalid or already posted selection.'
                    );
                }
            }

            if ($selected->isEmpty()) {
                throw new \RuntimeException(
                    'No pending items.'
                );
            }

            foreach ($selected as $item) {

                if ($item->status !== 'counted' ||
                    $item->actual_quantity === null ||
                    $item->counted_at === null) {

                    throw new \RuntimeException(
                        "Item {$item->id} requires physical count."
                    );
                }
            }



            // TISH V440 REVISION PROTECTION

            if ($expectedRevisions !== []) {
                foreach ($selected as $item) {
                    if (
                        !isset($expectedRevisions[$item->id]) ||
                        (int)$expectedRevisions[$item->id]
                            !== (int)$item->revision
                    ) {
                        throw new \RuntimeException(
                            "Item {$item->id} changed. Reload and review."
                        );
                    }
                }
            }

            // TISH V405 DEFERRED CONFIRMATION

            $selectedIds = $selected
                ->pluck('id')
                ->map(fn($id) => (int)$id)
                ->all();

            foreach ($confirmedDeferred as $id => $rows) {

                if (!in_array(
                    (int)$id,
                    $selectedIds,
                    true
                ) || !is_array($rows)) {

                    throw new \RuntimeException(
                        'Invalid deferred confirmation selection.'
                    );
                }
            }

            $results = [];

            foreach ($selected as $item) {

                $product = DB::table('products')
                    ->where('id', $item->product_id)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \RuntimeException(
                        'Product no longer exists.'
                    );
                }


                $stock = DB::table('inventories')
                    ->where('location_id', $document->location_id)
                    ->where('product_id', $item->product_id)
                    ->lockForUpdate()
                    ->first();


                // TISH V420 SAFE STOCK INITIALIZATION

                if (!$stock) {

                    $locationId = (int)$document->location_id;
                    $productId = (int)$item->product_id;

                    if (
                        !$product->is_raw_material ||
                        $product->tracks_batch ||
                        $product->tracks_expiry ||
                        bccomp((string)$item->book_quantity,'0',3) !== 0 ||
                        bccomp((string)$item->book_unit_cost,'0',4) !== 0 ||
                        $item->movement_watermark === null ||
                        (int)$item->movement_watermark !== 0
                    ) {
                        throw new \RuntimeException(
                            'Unsafe missing inventory baseline.'
                        );
                    }

                    $snapshot = json_decode(
                        $item->batch_snapshot ?? 'null',
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    if (
                        !is_array($snapshot) ||
                        !array_key_exists('inventory',$snapshot) ||
                        $snapshot['inventory'] !== null
                    ) {
                        throw new \RuntimeException(
                            'Missing inventory snapshot required.'
                        );
                    }

                    if (DB::table('stock_movements')
                        ->where('location_id',$locationId)
                        ->where('product_id',$productId)
                        ->exists()
                    ) {
                        throw new \RuntimeException(
                            'Missing inventory has historical movements.'
                        );
                    }

                    if (DB::table('inventory_batches')
                        ->where('location_id',$locationId)
                        ->where('product_id',$productId)
                        ->exists()
                    ) {
                        throw new \RuntimeException(
                            'Missing inventory has batch records.'
                        );
                    }

                    if (app(ReconciliationDeferredService::class)
                        ->pendingRows($locationId,$productId,true) !== []
                    ) {
                        throw new \RuntimeException(
                            'Missing inventory has deferred consumption.'
                        );
                    }

                    DB::table('inventories')->insert([
                        'location_id' => $locationId,
                        'product_id' => $productId,
                        'quantity' => 0,
                        'unit_cost' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $stock = DB::table('inventories')
                        ->where('location_id',$locationId)
                        ->where('product_id',$productId)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        throw new \RuntimeException(
                            'Inventory initialization failed.'
                        );
                    }
                }


                $deferred = app(
                    ReconciliationDeferredService::class
                );


                // TISH V482 DEFERRED SNAPSHOT GUARD
                $deferred->assertDeferredSnapshotUnchanged(
                    $documentId,
                    (int)$item->id
                );

                $pending = $deferred->pendingRows(
                    (int)$document->location_id,
                    (int)$item->product_id,
                    true
                );

                $confirmed = $confirmedDeferred[
                    (int)$item->id
                ] ?? [];

                if ($pending !== []) {

                    if ($confirmed === []) {
                        throw new \RuntimeException(
                            "Item {$item->id}: deferred confirmation required."
                        );
                    }

                    $deferred->settleConfirmed(
                        $documentId,
                        (int)$item->id,
                        $userId,
                        $confirmed
                    );

                    if ($deferred->pendingRows(
                        (int)$document->location_id,
                        (int)$item->product_id,
                        true
                    ) !== []) {
                        throw new \RuntimeException(
                            'Deferred settlement incomplete.'
                        );
                    }

                } elseif ($confirmed !== []) {

                    throw new \RuntimeException(
                        'Unexpected deferred confirmation.'
                    );
                }

                if ($product->tracks_batch ||
                    $product->tracks_expiry) {

                    $result = $this->posting->executeTracked(
                        $documentId,
                        (int)$item->id,
                        $userId
                    );

                } else {

                    $result = $this->posting->executeUntracked(
                        $documentId,
                        (int)$item->id,
                        $userId
                    );
                }

                if (empty($result['posted'])) {
                    throw new \RuntimeException(
                        'Posting verification failed.'
                    );
                }

                $results[] = $result;
            }

            $pendingCount = DB::table(
                'inventory_reconciliation_items'
            )
                ->where('reconciliation_id', $documentId)
                ->where('status', '!=', 'posted')
                ->count();

            $postedCount = DB::table(
                'inventory_reconciliation_items'
            )
                ->where('reconciliation_id', $documentId)
                ->where('status', 'posted')
                ->count();

            $changes = [
                'revision' => DB::raw('revision + 1'),
                'updated_at' => now(),
            ];

            if ($pendingCount === 0) {

                $changes['status'] = 'approved';
                $changes['approved_by'] = $userId;
                $changes['approved_at'] = now();
            }

            DB::table('inventory_reconciliations')
                ->where('id', $documentId)
                ->update($changes);

            return [
                'document_id' => $documentId,
                'posted_now' => count($results),
                'posted_total' => $postedCount,
                'remaining' => $pendingCount,
                'status' => $pendingCount === 0
                    ? 'approved'
                    : 'draft',
                'results' => $results,
            ];
        });
    }
}
