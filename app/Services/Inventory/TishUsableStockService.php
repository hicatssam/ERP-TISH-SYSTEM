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

            $batches = DB::table('inventory_batches')
                ->where('location_id', $locationId)
                ->where('product_id', $productId)
                ->get();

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

        // TISH-POS-DEFERRED-V35
        // Outstanding consumption reduces sellable stock
        // without changing the physical batch balances.

        $pendingPos = (float) DB::table(
            'order_inventory_consumptions'
        )
            ->where('location_id',$locationId)
            ->where('stock_product_id',$productId)
            ->where('inventory_mode','pos_deferred')
            ->whereNull('restored_at')
            ->sum('consumed_quantity');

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
