<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

class TishUsableStockService
{
    public function inspect(
        int $locationId,
        int $productId
    ): array {

        $product = DB::table('products')
            ->where('id', $productId)
            ->whereNull('deleted_at')
            ->first();

        $inventory = DB::table('inventories')
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->first();

        $tracked = $product && ($product->tracks_batch || $product->tracks_expiry);

        $batches = $tracked
            ? DB::table('inventory_batches')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->get()
            : [];

        // TISH-POS-DEFERRED-V35
        // Outstanding consumption reduces sellable stock
        // without changing the physical batch balances.
        $pendingPos = (float) app(ReconciliationDeferredService::class)
            ->pendingQuantity($locationId, $productId);

        return $this->summarize($locationId, $productId, $product, $inventory, $batches, $pendingPos);
    }

    /**
     * inspect() for a whole list, with four queries instead of several per row.
     *
     * @param iterable<object{location_id:int,product_id:int}> $pairs
     * @return array<string, array<string, mixed>> keyed "location:product"
     */
    public function inspectMany(iterable $pairs, ?int $locationId = null): array
    {
        $pairs = collect($pairs);

        if ($pairs->isEmpty()) {
            return [];
        }

        $inLocation = fn ($query) => $query->when(
            $locationId, fn ($query) => $query->where('location_id', $locationId)
        );
        $key = fn ($row): string => $row->location_id.':'.$row->product_id;

        $products = DB::table('products')->whereNull('deleted_at')->get()->keyBy('id');
        $inventories = $inLocation(DB::table('inventories'))->get()->keyBy($key);
        $batches = $inLocation(DB::table('inventory_batches'))->get()->groupBy($key);
        $pending = app(ReconciliationDeferredService::class)->pendingTotals($locationId);

        return $pairs->mapWithKeys(fn ($pair): array => [
            $key($pair) => $this->summarize(
                (int) $pair->location_id,
                (int) $pair->product_id,
                $products->get($pair->product_id),
                $inventories->get($key($pair)),
                $batches->get($key($pair), []),
                (float) ($pending[$key($pair)] ?? 0)
            ),
        ])->all();
    }

    private function summarize(
        int $locationId,
        int $productId,
        ?object $product,
        ?object $inventory,
        iterable $batches,
        float $pendingPos
    ): array {

        $onHand = (float) ($inventory?->quantity ?? 0);
        $reserved = (float) (
            $inventory?->reserved_quantity ?? 0
        );

        $available = max(0, $onHand - $reserved);

        $valid = 0;
        $expired = 0;
        $undated = 0;
        $batchTotal = 0;

        $tracked = $product &&
            ($product->tracks_batch ||
             $product->tracks_expiry);

        if (!$product) {
            $available = 0;
        }

        if ($tracked) {

            $today = today()->toDateString();

            foreach ($batches as $batch) {

                $qty = (float) $batch->available_quantity;

                $batchTotal += $qty;

                if ($qty <= 0) {
                    continue;
                }

                if (
                    $product->tracks_expiry &&
                    !$batch->expiry_date
                ) {
                    $undated += $qty;
                    continue;
                }

                if (
                    $batch->expiry_date &&
                    $batch->expiry_date < $today
                ) {
                    $expired += $qty;
                    continue;
                }

                $valid += $qty;
            }

            // Fail closed when inventory and batch
            // balances do not agree.

            if (abs($batchTotal-$onHand)>0.0005) {
                $available = 0;
            } else {
                $available = min(
                    $available,
                    max(0, $valid-$reserved)
                );
            }
        }

        $available = max(
            0,
            round($available-$pendingPos,3)
        );

        return [
            'product_id' => $productId,
            'location_id' => $locationId,
            'pending_pos_consumption' => round($pendingPos,3),
            'on_hand' => round($onHand,3),
            'reserved' => round($reserved,3),
            'available' => round($available,3),
            'expired' => round($expired,3),
            'undated' => round($undated,3),
            'batch_total' => round($batchTotal,3),
            'tracked' => (bool) $tracked,
            'batch_mismatch' => $tracked &&
                abs($batchTotal-$onHand)>0.0005,
        ];
    }

    public function available(
        int $locationId,
        int $productId
    ): float {

        return $this->inspect(
            $locationId,
            $productId
        )['available'];
    }
}
