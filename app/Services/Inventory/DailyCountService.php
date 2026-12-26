<?php

namespace App\Services\Inventory;

use App\Support\BusinessTime;
use Illuminate\Support\Facades\DB;

/**
 * The short count of every day. Counting everything daily is too much, so only the
 * materials that cost the most to use are asked for; a manager may add or remove any.
 */
class DailyCountService
{
    public const SIZE = 10;

    public function __construct(private readonly StockUsageService $usage)
    {
    }

    /** @return list<int> the products to count today, the costliest first */
    public function materials(int $locationId): array
    {
        $usage = $this->usage->daily($locationId);
        $rows = DB::table('products as p')
            ->leftJoin('inventories as i', fn ($join) => $join->on('i.product_id', '=', 'p.id')->where('i.location_id', $locationId))
            ->leftJoin('location_products as lp', fn ($join) => $join->on('lp.product_id', '=', 'p.id')->where('lp.location_id', $locationId))
            ->where('p.is_active', true)->where('p.is_raw_material', true)->whereNull('p.deleted_at')
            ->where(fn ($query) => $query->whereNull('lp.daily_count')->orWhere('lp.daily_count', true))
            ->get(['p.id', 'i.quantity', 'i.unit_cost', 'lp.daily_count'])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'chosen' => $row->daily_count !== null,
                'used' => ($usage["{$locationId}:{$row->id}"] ?? 0.0) * (float) $row->unit_cost,
                'held' => max(0.0, (float) $row->quantity) * (float) $row->unit_cost,
            ])
            ->sortBy([['used', 'desc'], ['held', 'desc'], ['id', 'asc']]);
        [$chosen, $others] = $rows->partition('chosen');

        return $chosen->concat($others->filter(fn (array $row): bool => $row['used'] > 0 || $row['held'] > 0)
            ->take(max(0, self::SIZE - $chosen->count())))->pluck('id')->values()->all();
    }

    /** @return array<int, string> product => the last time it was counted on that day, matching counts too */
    public function countedOn(int $locationId, string $date): array
    {
        [$from, $to] = BusinessTime::dayBounds($date);

        return DB::table('inventory_reconciliation_items as item')
            ->join('inventory_reconciliations as document', 'document.id', '=', 'item.reconciliation_id')
            ->where('document.location_id', $locationId)->where('document.status', 'approved')
            ->where('item.counted_at', '>=', $from)->where('item.counted_at', '<', $to)
            ->groupBy('item.product_id')->selectRaw('item.product_id, MAX(item.counted_at) as at')
            ->pluck('at', 'product_id')->all();
    }
}
