<?php

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

class ReconciliationClassificationService
{
    public function classify(int $documentId): array
    {
        $document = DB::table('inventory_reconciliations')
            ->where('id', $documentId)
            ->first();

        if (!$document) {
            throw new \RuntimeException(
                'Reconciliation document not found.'
            );
        }

        $location = (int) $document->location_id;

        $products = DB::table('inventory_reconciliation_items as i')
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->where('i.reconciliation_id', $documentId)
            ->select(
                'i.id as item_id',
                'i.book_quantity',
                'p.id',
                'p.name',
                'p.is_raw_material',
                'p.tracks_batch',
                'p.tracks_expiry',
                'p.deleted_at'
            )
            ->orderBy('p.id')
            ->get();

        $ids = $products->pluck('id')->all();

        $menus = DB::table('restaurant_menu_items')
            ->where('location_id', $location)
            ->whereIn('product_id', $ids)
            ->get()
            ->groupBy('product_id');

        $recipes = DB::table('recipes')
            ->whereIn('product_id', $ids)
            ->get()
            ->groupBy('product_id');

        $ingredientCounts = DB::table('recipe_items')
            ->selectRaw('recipe_id, COUNT(*) as total')
            ->groupBy('recipe_id')
            ->pluck('total', 'recipe_id');

        $stocks = DB::table('inventories')
            ->where('location_id', $location)
            ->whereIn('product_id', $ids)
            ->get()
            ->keyBy('product_id');

        $batches = DB::table('inventory_batches')
            ->where('location_id', $location)
            ->whereIn('product_id', $ids)
            ->where('available_quantity', '>', 0)
            ->get()
            ->groupBy('product_id');

        $history = DB::table('order_inventory_consumptions')
            ->where('location_id', $location)
            ->whereIn('sold_product_id', $ids)
            ->selectRaw(
                'sold_product_id, source, inventory_mode, COUNT(*) as total'
            )
            ->groupBy(
                'sold_product_id',
                'source',
                'inventory_mode'
            )
            ->get()
            ->groupBy('sold_product_id');

        $rows = [];

        foreach ($products as $p) {

            $menuRows = $menus->get($p->id, collect());

            $modes = $menuRows
                ->pluck('inventory_mode')
                ->map(fn($m) => $m ?: 'auto')
                ->unique()
                ->values()
                ->all();

            $mode = count($modes) === 1
                ? $modes[0]
                : 'auto';

            $definitions = $recipes->get(
                $p->id, collect()
            );

            $active = $definitions->filter(
                fn($r) =>
                    !$r->deleted_at
                    && $r->status === 'approved'
                    && (bool)$r->is_active
                    && (float)$r->yield_quantity > 0
                    && (int)$ingredientCounts->get($r->id, 0) > 0
            );

            $stock = $stocks->get($p->id);

            $batchRows = $batches->get(
                $p->id, collect()
            );

            $tracked = (bool)$p->tracks_batch
                || (bool)$p->tracks_expiry;

            $flags = [];

            if ($p->deleted_at) {
                $flags[] = 'archived_product';
            }

            if ($menuRows->count() > 1) {
                $flags[] = 'multiple_menu_rows';
            }

            if (count($modes) > 1) {
                $flags[] = 'conflicting_menu_modes';
            }

            if (!$tracked && $batchRows->isNotEmpty()) {
                $flags[] = 'untracked_positive_batches';
            }

            if (!$stock) {
                $flags[] = 'missing_inventory';
            }

            if ($stock && (float)$stock->quantity < 0) {
                $flags[] = 'negative_balance';
            }

            if (
                $stock
                && (float)$stock->quantity > 0
                && (float)$stock->unit_cost <= 0
            ) {
                $flags[] = 'missing_cost';
            }

            if ($p->is_raw_material) {

                $classification = 'raw_material';

            } elseif ($mode === 'product') {

                $classification = 'direct_stock';

            } elseif (
                in_array($mode, ['recipe', 'auto'], true)
                && $active->isNotEmpty()
            ) {

                $classification = 'recipe_candidate';

            } elseif (
                $mode === 'recipe'
                || $definitions->isNotEmpty()
            ) {

                $classification = 'incomplete_recipe';

            } else {

                $classification = 'direct_stock_candidate';
            }

            if (!$p->is_raw_material) {
                $flags[] = 'physical_stock_review_required';
            }

            if (
                $classification === 'recipe_candidate'
                && $active->every(
                    fn($r) => $r->product_variant_id !== null
                )
            ) {
                $flags[] = 'variant_recipe_review';
            }

            if (
                $classification === 'recipe_candidate'
                && $batchRows->isNotEmpty()
            ) {
                $flags[] = 'recipe_with_physical_batches';
            }

            $rows[] = [
                'item_id' => (int)$p->item_id,
                'product_id' => (int)$p->id,
                'name' => $p->name,
                'classification' => $classification,
                'menu_mode' => $mode,
                'menu_modes' => $modes,
                'book_quantity' => (string)$p->book_quantity,
                'live_quantity' => $stock
                    ? (string)$stock->quantity : null,
                'unit_cost' => $stock
                    ? (string)$stock->unit_cost : null,
                'tracked' => $tracked,
                'positive_batches' => $batchRows->count(),
                'active_recipes' => $active
                    ->pluck('id')->values()->all(),
                'consumption_history' => $history
                    ->get($p->id, collect())
                    ->values()->all(),
                'flags' => $flags,
            ];
        }

        return [
            'document_id' => $documentId,
            'location_id' => $location,
            'generated_at' => now()->toIso8601String(),
            'summary' => collect($rows)
                ->countBy('classification')->all(),
            'items' => $rows,
            'posting_authorized' => false,
        ];
    }
}
