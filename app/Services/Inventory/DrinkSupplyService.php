<?php

namespace App\Services\Inventory;

use App\Enums\MovementReason;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Finance\GeneralLedgerIntegrationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Drinks that arrive ready and are sold by the piece. What came is written down by its
 * quantity alone: no supplier, no invoice, no expiry date, and a price only if known.
 */
class DrinkSupplyService
{
    /** Zero and water: the owner does not follow them here. */
    private const LEFT_OUT = ['PRD-1QEBIEZCLP', 'PRD-ZGRJVIQJZA'];

    /** Sunrise, Royal and Fresh TISH: asked for by the owner, whichever category they are kept in. */
    private const ALWAYS = ['PRD-UAV1QQJWEM', 'PRD-P7LLTXHG9Y', 'PRD-43INMXWIZF'];

    private const OPENING_CAPITAL = '3000';

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly MaterialDatesService $dates,
        private readonly GeneralLedgerIntegrationService $ledger,
    ) {
    }

    /** @return Collection<int, Product> the ready drinks of a branch, not those mixed from a recipe */
    public function drinks(int $locationId): Collection
    {
        return Product::query()->where('is_active', true)->where('is_raw_material', false)->whereNotIn('sku', self::LEFT_OUT)
            ->where(fn ($query) => $query->whereIn('sku', self::ALWAYS)
                ->orWhereHas('category', fn ($category) => $category->where('name', 'Cold Drinks')->orWhere('name_ar', 'المشروبات الباردة')))
            ->whereNotIn('id', RestaurantMenuItem::query()->where('location_id', $locationId)->where('inventory_mode', 'recipe')->select('product_id'))
            ->orderBy('id')->get();
    }

    /**
     * Add what came to the balance. The same token never adds twice.
     *
     * @param array<int, array{quantity:int, unit_price:?float}> $came product id => what came
     * @return int how many drinks were added; 0 when this token was already saved
     */
    public function receive(int $locationId, array $came, string $token, ?string $note, User $actor): int
    {
        return DB::transaction(function () use ($locationId, $came, $token, $note, $actor): int {
            // Two saves of the same page wait for each other here.
            DB::table('locations')->where('id', $locationId)->lockForUpdate()->first();
            if (StockMovement::query()->where('idempotency_key', 'like', "drink-supply:{$token}:%")->exists()) {
                return 0;
            }

            $drinks = $this->drinks($locationId)->keyBy('id');
            $worth = 0.0;
            ksort($came);

            foreach ($came as $productId => $row) {
                $drink = $drinks->get($productId)
                    ?? throw ValidationException::withMessages(['drinks' => 'اختر المشروبات من القائمة.']);
                $before = $this->value($locationId, $productId);
                // Nobody writes a date for these, so a dated balance would stop selling once the old dates pass.
                $this->dates->set([], [$productId], $actor);

                $price = $row['unit_price'];
                $stock = Inventory::query()->where('location_id', $locationId)->where('product_id', $productId)->first();
                if ($price && $stock && (float) $stock->quantity > 0 && (float) $stock->unit_cost <= 0) {
                    // What lay there without a price gets this one, or the average would be too low.
                    $this->inventory->setMissingUnitCost($locationId, $productId, $price, $actor->id);
                }
                $this->inventory->increase(
                    locationId: $locationId,
                    productId: $productId,
                    quantity: (float) $row['quantity'],
                    reason: MovementReason::StockReceived,
                    userId: $actor->id,
                    referenceType: 'drink_supplies',
                    unitCost: $price ? number_format($price, 4, '.', '') : null,
                    idempotencyKey: "drink-supply:{$token}:{$productId}",
                    note: $note,
                );
                $worth += $this->value($locationId, $productId) - $before;
            }

            // Who was paid is not asked here, so the value enters as the owner's own goods.
            $movementId = (int) StockMovement::query()->where('idempotency_key', 'like', "drink-supply:{$token}:%")->min('id');
            $this->ledger->stockValueChange('drink_supplies', $movementId, $locationId, [self::OPENING_CAPITAL => $worth],
                "توريد مشروبات #{$movementId}", $actor);

            return count($came);
        });
    }

    private function value(int $locationId, int $productId): float
    {
        $stock = Inventory::query()->where('location_id', $locationId)->where('product_id', $productId)->first();

        return (float) ($stock?->quantity ?? 0) * (float) ($stock?->unit_cost ?? 0);
    }
}
