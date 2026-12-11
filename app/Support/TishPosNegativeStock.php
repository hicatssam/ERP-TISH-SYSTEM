<?php

namespace App\Support;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

final class TishPosNegativeStock
{
    // TISH-POS-NEGATIVE-STOCK-V32

    public static function actor(?User $user): bool
    {
        return $user !== null
            && $user->can('restaurant_pos.use')
            && $user->can('orders.create');
    }

    public static function order(
        Order $order,
        ?User $user
    ): bool {
        return $order->order_source === 'restaurant_pos'
            && self::actor($user);
    }


    // TISH-GLOBAL-SALES-V38.2

    /**
     * Inventory policy only.
     * This does not grant order or payment permissions.
     */
    // TISH-GLOBAL-INVENTORY-V40.2.1

    public static function saleOrder(
        Order $order,
        ?User $user
    ): bool {

        if (!$user || !$order->exists) {
            return false;
        }

        if (self::order($order,$user)) {
            return true;
        }

        if (
            $order->isRestaurantOrder()
            && $order->order_source === 'customer_menu'
        ) {
            return true;
        }

        if (
            $order->isRestaurantOrder()
            || !in_array(
                $order->order_source,
                [null,'','manual'],
                true
            )
        ) {
            return false;
        }

        if (!in_array(
            $order->statusValue(),
            ['draft','confirmed','completed'],
            true
        )) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if (
            (int)($user->primaryLocation()?->id ?? 0)
                !== (int)$order->location_id
        ) {
            return false;
        }

        return (
            (int)$order->created_by === (int)$user->id
            && $user->can('orders.create')
        )
        || $user->can('orders.confirm')
        || $user->can('orders.update');
    }

    public static function product(
        ?Product $product,
        float $reserved = 0
    ): bool {
        return $product !== null
            && (bool) $product->is_active
            && !$product->tracks_batch
            && !$product->tracks_expiry
            && $reserved == 0.0;
    }

    public static function material(
        int $locationId,
        int $productId
    ): bool {
        $product = Product::query()->find($productId);

        $inventory = Inventory::query()
            ->where('location_id', $locationId)
            ->where('product_id', $productId)
            ->first();

        return self::product(
            $product,
            (float) ($inventory?->reserved_quantity ?? 0)
        );
    }

    // TISH-POS-TEMPORARY-V32.1


    public static function temporaryProductMode(
        Product $product,
        int $locationId,
        ?int $variantId,
        string $mode,
        float $quantity
    ): bool {

        if (
            $mode === 'product'
            || $product->is_raw_material
            || !$product->is_active
            || $quantity <= 0
        ) {
            return false;
        }

        $engine=app(
            \App\Services\Restaurant\RestaurantOrderInventoryService::class
        );

        try {

            $recipe=$engine->recipeForInventoryMode(
                (int)$product->id,
                $variantId,
                $mode,
                $product->name
            );

        } catch (
            \Illuminate\Validation\ValidationException $error
        ) {

            return true;
        }

        if (!$recipe) {
            return false;
        }

        $yield=(float)$recipe->yield_quantity;

        if ($yield<=0) {
            return true;
        }

        $seen=[];
        $positive=false;

        foreach ($recipe->items as $item) {

            $ingredientId=(int)$item->ingredient_product_id;

            if (isset($seen[$ingredientId])) {
                return true;
            }

            $seen[$ingredientId]=true;

            $ingredient=Product::query()
                ->find($ingredientId);

            if (!$ingredient || !$ingredient->is_active) {
                return true;
            }

            $required=round(
                $item->effectiveQuantity(
                    $quantity/$yield
                ),
                3
            );

            if ($required>0) {
                $positive=true;
            }
        }

        return !$positive;
    }

    // TISH-POS-DEFERRED-V35

    public static function canDefer(
        int $locationId,
        int $productId
    ): bool {

        return $locationId > 0
            && $productId > 0
            && Product::query()
                ->whereKey($productId)
                ->exists();
    }

}
