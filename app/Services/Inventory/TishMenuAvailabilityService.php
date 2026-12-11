<?php

namespace App\Services\Inventory;

use App\Models\Order;
use App\Models\Modifier;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TishMenuAvailabilityService
{
    public function __construct(
        private readonly TishUsableStockService $stock,
        private readonly RestaurantOrderInventoryService $engine
    ) {}

    /**
     * Calculate modifier availability for a given
     * location and requested quantity.
     *
     * This is a standalone modifier preview.
     * Final order validation must combine base recipe,
     * all selected modifiers and packaging.
     */
    public function modifier(
        int $locationId,
        int $modifierId,
        int $mealQuantity = 1,
        int $modifierQuantity = 1
    ): array {

        if ($mealQuantity < 1 ||
            $modifierQuantity < 1) {

            throw ValidationException::withMessages([
                'items' => 'الكمية المطلوبة غير صالحة.',
            ]);
        }

        $modifier = Modifier::query()
            ->with('ingredientAdjustments')
            ->find($modifierId);

        if (!$modifier || !$modifier->is_active) {

            return [
                'modifier_id' => $modifierId,
                'available' => false,
                'reason' => 'MANUALLY_DISABLED',
                'requirements' => [],
            ];
        }

        if (
            !$modifier->group ||
            !$modifier->group->is_active
        ) {

            return [
                'modifier_id' => $modifierId,
                'available' => false,
                'reason' => 'GROUP_DISABLED',
                'requirements' => [],
            ];
        }

        if (
            $modifierQuantity > 1 &&
            !$modifier->allow_quantity
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    'هذه الإضافة لا تسمح بتكرار الكمية.',
            ]);
        }

        if (
            $modifier->max_quantity > 0 &&
            $modifierQuantity > $modifier->max_quantity
        ) {
            throw ValidationException::withMessages([
                'items' =>
                    'تم تجاوز الحد الأقصى للإضافة.',
            ]);
        }

        $requirements = [];
        $available = true;
        $requiresOrderContext = false;

        $adjustments = $modifier
            ->ingredientAdjustments
            ->groupBy('ingredient_product_id');

        foreach ($adjustments as $id=>$rows) {

            $perUnit = $rows->sum(
                fn ($row) =>
                    $row->stockQuantityDelta()
            );

            if ($perUnit < 0) {
                $requiresOrderContext = true;
                continue;
            }

            $required = round(
                $perUnit *
                $mealQuantity *
                $modifierQuantity,
                3
            );

            if ($required <= 0) {
                continue;
            }

            $stock = $this->stock->inspect(
                $locationId,
                (int)$id
            );

            $shortage = max(
                0,
                round(
                    $required-$stock['available'],
                    3
                )
            );

            if ($shortage > 0) {
                $available = false;
            }

            $requirements[] = [
                'product_id' => (int)$id,
                'required' => $required,
                'available' => $stock['available'],
                'shortage' => $shortage,
            ];
        }

        return [
            'modifier_id' => $modifierId,
            'available' => $available,
            'reason' => $available
                ? null
                : 'INSUFFICIENT_STOCK',
            'requires_order_context' =>
                $requiresOrderContext,
            'requirements' => $requirements,
        ];
    }

    /**
     * Preview a complete order using the same stock
     * plan that is used during confirmation.
     */
    public function order(Order $order): array
    {
        try {

            return $this->engine
                ->previewAvailability($order);

        } catch (ValidationException $e) {

            return [
                'available' => false,
                'requirements' => [],
                'errors' => $e->errors(),
            ];
        }
    }

    /**
     * Report stock capacity for repeating an entire
     * identical order or meal configuration.
     */
    public function capacity(Order $order): array
    {
        $preview = $this->order($order);

        $maximum = null;

        foreach (
            $preview['requirements'] ?? []
            as $row
        ) {

            $required = (float)$row['required'];

            if ($required <= 0) {
                continue;
            }

            $possible = max(
                0,
                (int) floor(
                    (
                        (float)$row['available']
                        + 0.0000001
                    ) / $required
                )
            );

            $maximum = $maximum === null
                ? $possible
                : min($maximum,$possible);
        }

        return [
            'available' => $preview['available'],
            'maximum_identical_orders' =>
                $preview['available']
                    ? ($maximum ?? 0)
                    : 0,
            'requirements' =>
                $preview['requirements'] ?? [],
            'errors' =>
                $preview['errors'] ?? [],
        ];
    }
}
