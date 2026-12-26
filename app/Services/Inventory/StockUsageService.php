<?php

namespace App\Services\Inventory;

use App\Enums\MovementReason;
use Illuminate\Support\Facades\DB;

/** How fast each material is used, from what the sold orders and the kitchen's own preparations really consumed. */
class StockUsageService
{
    public const WINDOW_DAYS = 14;

    /** Fewer days than this say nothing reliable about tomorrow. */
    public const MINIMUM_DAYS = 3;

    /**
     * Average use per day. Orders whose materials went back to the shelf are left out;
     * sales made while the stock was short are included, though no movement shows them yet.
     *
     * @return array<string, float> keyed "location:product"; a branch with too little history is absent
     */
    public function daily(?int $locationId = null): array
    {
        $rows = DB::table('order_inventory_consumptions')
            ->whereNull('restored_at')
            ->where('created_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->when($locationId, fn ($query) => $query->where('location_id', $locationId))
            ->groupBy('location_id', 'stock_product_id')
            ->selectRaw('location_id, stock_product_id, SUM(consumed_quantity) as used, MIN(created_at) as first_at')
            ->get();
        $made = DB::table('stock_movements')->where('reason', MovementReason::ProductionConsumption->value)
            ->where('created_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->when($locationId, fn ($query) => $query->where('location_id', $locationId))
            ->groupBy('location_id', 'product_id')
            ->selectRaw('location_id, product_id as stock_product_id, SUM(quantity) as used, MIN(created_at) as first_at')
            ->get();
        $rows = $rows->concat($made);
        $days = $rows->groupBy('location_id')->map(
            fn ($branch): float => min(self::WINDOW_DAYS, now()->parse($branch->min('first_at'))->diffInDays(now(), true))
        );

        return $rows->filter(fn ($row): bool => $days[$row->location_id] >= self::MINIMUM_DAYS && $row->used > 0)
            ->groupBy(fn ($row): string => $row->location_id.':'.$row->stock_product_id)
            ->map(fn ($uses): float => $uses->map(fn ($row): float => (float) $row->used)->sum() / $days[$uses[0]->location_id])->all();
    }
}
