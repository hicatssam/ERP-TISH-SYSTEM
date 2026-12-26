<?php

namespace App\Services\Inventory;

use App\Enums\MovementReason;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Services\Finance\ProfitabilityService;
use App\Services\Production\RecipeCostService;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use App\Support\BusinessTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What the dishes sold in a period should have used, by today's recipes and prices.
 * The rules are the ones the sale itself uses, and nothing is written.
 */
class RecipeUsageService
{
    public function __construct(
        private readonly RestaurantOrderInventoryService $engine,
        private readonly RecipeCostService $costs,
        private readonly ProfitabilityService $sales,
    ) {
    }

    /**
     * @return array{
     *   materials: Collection<int, array{product_id:int, name:string, unit:string, expected:float, deducted:float, wasted:float, cost:?float}>,
     *   dishes: Collection<int, array{product_id:int, name:string, quantity:float, revenue:float, cost:?float, problem:?string, unpriced:array<int, string>}>,
     *   unpriced: Collection<int, array{product_id:int, name:string, revenue:float}>, the sales each missing price hides
     *   revenue: float, known: float, cost: float
     * }
     */
    public function forPeriod(int $locationId, string $from, string $to): array
    {
        $lines = $this->sales->soldLines([$locationId], $from, $to)->where('order_items.quantity', '>', 0);
        $plans = $this->plans($locationId, clone $lines);
        $materialIds = $plans->pluck('uses')->flatMap(fn (array $uses): array => array_keys($uses))->unique()->values()->all();
        $prices = array_map(fn (array $cost): float => $cost['unit_cost'], $this->costs->currentUnitCosts($materialIds, $locationId));

        $deducted = DB::table('order_inventory_consumptions')->where('location_id', $locationId)->whereNull('restored_at')
            ->whereIn('order_item_id', (clone $lines)->select('order_items.id')->toBase())->where(fn ($query) => $query
                ->whereColumn('stock_product_id', '!=', 'sold_product_id')->orWhereIn('stock_product_id', $materialIds))
            ->groupBy('stock_product_id')->selectRaw('stock_product_id, SUM(consumed_quantity) as quantity')->pluck('quantity', 'stock_product_id');
        $wasted = DB::table('stock_movements')->where('location_id', $locationId)
            ->whereIn('reason', array_map(fn (MovementReason $reason): string => $reason->value, MovementReason::WASTED));
        BusinessTime::betweenDays($wasted, 'created_at', $from, $to);
        $wasted = $wasted->groupBy('product_id')->selectRaw('product_id, SUM(quantity) as quantity')->pluck('quantity', 'product_id');

        $expected = [];
        foreach ($plans as $plan) {
            foreach ($plan['uses'] as $id => $quantity) {
                $expected[$id] = ($expected[$id] ?? 0) + $quantity;
            }
        }
        $names = Product::withTrashed()->whereIn('id', array_merge(array_keys($expected), $deducted->keys()->all()))->get()->keyBy('id');
        $materials = $names->map(fn (Product $product): array => [
            'product_id' => $product->id, 'name' => $product->name_ar ?: $product->name, 'unit' => (string) $product->unit,
            'expected' => round($expected[$product->id] ?? 0, 3), 'deducted' => round((float) ($deducted[$product->id] ?? 0), 3),
            'wasted' => round(abs((float) ($wasted[$product->id] ?? 0)), 3),
            'cost' => ($prices[$product->id] ?? 0) > 0 ? round(($expected[$product->id] ?? 0) * $prices[$product->id], 2) : null,
        ])->sortBy([fn (array $a, array $b): int => $b['cost'] <=> $a['cost'], fn (array $a, array $b): int => $b['expected'] <=> $a['expected']])->values();

        $dishes = $plans->groupBy('product_id')->map(function (Collection $sold, int $id) use ($prices, $names): array {
            $unpriced = $sold->flatMap(fn (array $plan): array => array_keys(array_filter($plan['uses'], fn (float $quantity, int $used): bool => $quantity > 0 && $prices[$used] <= 0, ARRAY_FILTER_USE_BOTH)))
                ->unique()->mapWithKeys(fn (int $used): array => [$used => $names[$used]?->name_ar ?: ($names[$used]?->name ?? '')]);
            $problem = $sold->pluck('problem')->filter()->first()
                ?? ($unpriced->isEmpty() ? null : 'بلا سعر: '.$unpriced->take(3)->implode('، ').($unpriced->count() > 3 ? ' و'.($unpriced->count() - 3).' غيرها' : ''));

            return ['product_id' => $id, 'name' => $sold->first()['name'], 'quantity' => round($sold->sum('quantity'), 3), 'revenue' => round($sold->sum('revenue'), 2),
                'cost' => $problem !== null ? null : round($sold->sum(fn (array $plan): float => collect($plan['uses'])->map(fn (float $quantity, int $used): float => $quantity * $prices[$used])->sum()), 2),
                'problem' => $problem, 'unpriced' => $unpriced->all()];
        })->sortByDesc('revenue')->values();
        $known = $dishes->whereNotNull('cost');
        $hidden = $dishes->flatMap(fn (array $dish): array => array_map(fn (int $id): array => ['product_id' => $id, 'name' => $dish['unpriced'][$id], 'revenue' => $dish['revenue']], array_keys($dish['unpriced'])))
            ->groupBy('product_id')->map(fn (Collection $rows): array => ['revenue' => round($rows->sum('revenue'), 2)] + $rows->first())->sortByDesc('revenue')->values();

        return ['materials' => $materials, 'dishes' => $dishes, 'unpriced' => $hidden, 'revenue' => round((float) $dishes->sum('revenue'), 2),
            'known' => round((float) $known->sum('revenue'), 2), 'cost' => round((float) $known->sum('cost'), 2)];
    }

    /**
     * The same dish with the same size, additions and way of serving uses the same materials, so it is worked out once.
     *
     * @return Collection<int, array{product_id:int, name:string, quantity:float, revenue:float, uses:array<int, float>, problem:?string}>
     */
    private function plans(int $locationId, $lines): Collection
    {
        $additions = DB::table('order_item_modifiers')->whereIn('order_item_id', (clone $lines)->select('order_items.id')->toBase())
            ->orderBy('modifier_id')->orderBy('id')->get(['order_item_id', 'modifier_id', 'quantity'])
            ->groupBy('order_item_id')->map(fn (Collection $rows): string => $rows->map(fn (object $row): string => "{$row->modifier_id}x{$row->quantity}")->implode(','));
        $groups = $lines->toBase()->get(['order_items.id', 'order_items.product_id', 'order_items.product_variant_id', 'order_items.product_name', 'order_items.quantity',
            'orders.restaurant_service_type as service', DB::raw('COALESCE(order_items.net_revenue_snapshot, order_items.line_total) as revenue')])
            ->groupBy(fn (object $line): string => implode('|', [$line->product_id, $line->product_variant_id, $line->service, $additions[$line->id] ?? '']));
        $examples = OrderItem::query()->with(['product' => fn ($product) => $product->withTrashed(), 'productVariant', 'modifiers.modifier.ingredientAdjustments'])
            ->whereIn('id', $groups->map(fn (Collection $rows): int => $rows->first()->id))->get()->keyBy('id');
        $asBought = RestaurantMenuItem::query()->where('location_id', $locationId)->where('inventory_mode', 'product')->pluck('product_id')->flip();

        return $groups->map(function (Collection $rows) use ($examples, $locationId, $asBought): array {
            $line = $examples[$rows->first()->id];
            $quantity = (float) $rows->sum('quantity');
            $order = new Order();
            $order->forceFill(['location_id' => $locationId, 'order_source' => 'restaurant_pos', 'restaurant_service_type' => $rows->first()->service]);
            $order->setRelation('items', collect([$line->setAttribute('quantity', $quantity)]));
            $problem = null;
            try {
                $plan = collect($this->engine->planFor($order));
            } catch (ValidationException $error) {
                [$plan, $problem] = [collect(), 'وصفته تحتاج مراجعة'];
            }
            // Sold from its own counter although nobody said it is bought ready: its ingredients are not known.
            if ($plan->contains(fn (array $row): bool => $row['source'] === 'product') && ! $asBought->has($line->product_id)) {
                [$plan, $problem] = [$plan->where('source', '!=', 'product'), 'لا توجد له وصفة جاهزة'];
            }

            return ['product_id' => (int) $line->product_id, 'name' => $line->product?->name_ar ?: $rows->first()->product_name, 'quantity' => $quantity,
                'revenue' => (float) $rows->sum('revenue'), 'problem' => $problem,
                'uses' => $plan->groupBy('stock_product_id')->map(fn (Collection $used): float => (float) $used->sum('consumed_quantity'))->all()];
        })->values();
    }
}
