<?php

namespace App\Services\Restaurant;

use App\Enums\MovementReason;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderInventoryConsumption;
use App\Models\KitchenTicketItem;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Inventory\SaleBatchAllocationService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class RestaurantOrderInventoryService
{
    public function __construct(
        private readonly InventoryService $inventoryService,
        private readonly SaleBatchAllocationService $batchAllocations,
    ) {
    }

    /**
     * Freeze the physical stock plan for a new confirmation, validate all
     * required stock first, then deduct through InventoryService only.
     *
     * Normal/non-restaurant orders remain direct finished-product sales.
     * Restaurant orders can use menu inventory_mode:
     * - product: deduct sold Product itself
     * - recipe: deduct active recipe ingredients
     * - auto: approved active recipe when defined; never silently fall back
     *   to finished stock for a product with a recipe definition.
     */
    public function consumeForConfirmation(
        Order $order,
        User $user,
        ?array $onlyItemIds = null,
        bool $paidCorrection = false
    ): void
    {
        // TISH-APPEND-V36

        if ($onlyItemIds !== null) {

            // A paid invoice is corrected after the order was completed too.
            if (
                !\App\Support\TishPosNegativeStock::saleOrder($order,$user)
                || (!$paidCorrection && !\App\Support\TishPosNegativeStock::order($order,$user))
                || !in_array($order->statusValue(), $paidCorrection ? ['confirmed','completed'] : ['confirmed'], true)
                || \Illuminate\Support\Facades\DB::transactionLevel() < 1
                || !$onlyItemIds
            ) {
                throw ValidationException::withMessages([
                    'order'=>'لا يمكن تنفيذ استهلاك الأصناف المضافة.'
                ]);
            }

            $onlyItemIds=array_values(array_unique(
                array_map('intval',$onlyItemIds)
            ));

            $order=clone $order;

            $order->setRelation(
                'items',
                $order->items()
                    ->whereIn('id',$onlyItemIds)
                    ->with([
                        'product',
                        'productVariant',
                        'modifiers.modifier.ingredientAdjustments'
                    ])->get()
            );

            if ($order->items->count() !== count($onlyItemIds)) {
                throw ValidationException::withMessages([
                    'items'=>'الأصناف المضافة لا تتبع الطلب الحالي.'
                ]);
            }
        }

        $order->loadMissing([
            'items.product',
            'items.productVariant',
            'items.modifiers.modifier.ingredientAdjustments',
        ]);

        if (
            OrderInventoryConsumption::query()
                ->where('order_id', $order->id)
                ->when(
                    $onlyItemIds !== null,
                    fn ($q) => $q->whereIn(
                        'order_item_id',$onlyItemIds
                    )
                )
                ->exists()
        ) {
            if ($onlyItemIds !== null) {
                throw ValidationException::withMessages([
                    'items'=>'تم تسجيل استهلاك الصنف المضاف سابقًا.'
                ]);
            }
            return;
        }

        // TISH-POS-NEGATIVE-STOCK-V32
        $allowNegative = \App\Support\TishPosNegativeStock::saleOrder($order, $user);

        $plan = $this->buildPlan($order, $allowNegative);

        // TISH-POS-DEFERRED-V35

        $deferred = [];

        if ($allowNegative) {

            $deferred = $this->deferredProducts(
                (int)$order->location_id,
                collect($plan)
            );

        } else {

            $this->assertAvailable(
                (int)$order->location_id,
                collect($plan)
            );
        }

        foreach ($plan as $row) {

            $pendingStock = isset(
                $deferred[(int)$row['stock_product_id']]
            );

            if ($pendingStock) {
                $row['inventory_mode'] = 'pos_deferred';
            }
            $inventory = Inventory::query()
                ->where('location_id', $order->location_id)
                ->where('product_id', $row['stock_product_id'])
                ->first();

            // Deferred rows have no confirmed stock valuation.
            // Their real cost is resolved during reconciliation.

            $unitCost = $pendingStock
                ? 0.0
                : (float) ($inventory?->unit_cost ?? 0);

            $consumption = OrderInventoryConsumption::query()->create([
                'order_id' => $order->id,
                'order_item_id' => $row['order_item_id'],
                'location_id' => $order->location_id,
                'sold_product_id' => $row['sold_product_id'],
                'stock_product_id' => $row['stock_product_id'],
                'recipe_id' => $row['recipe_id'],
                'recipe_item_id' => $row['recipe_item_id'],
                'source' => $row['source'],
                'inventory_mode' => $row['inventory_mode'],
                'order_quantity' => $row['order_quantity'],
                'recipe_yield_quantity' => $row['recipe_yield_quantity'],
                'quantity_per_yield' => $row['quantity_per_yield'],
                'waste_percent' => $row['waste_percent'],
                'consumed_quantity' => $row['consumed_quantity'],
                'unit_cost_snapshot' => $unitCost,
                'total_cost_snapshot' => round(
                    $unitCost * $row['consumed_quantity'],
                    4
                ),
                'revision' => 0,
            ]);

            // The consumption snapshot is the pending-stock ledger.
            // Do not invent a physical batch movement.

            if ($pendingStock) {
                continue;
            }

            $this->batchAllocations->consume(
                locationId: (int) $order->location_id,
                productId: (int) $row['stock_product_id'],
                quantity: (float) $row['consumed_quantity'],
                userId: (int) $user->id,
                referenceType: 'orders',
                referenceId: (int) $order->id,
                idempotencyKey: "order:{$order->id}:consumption:{$consumption->id}:confirm",
                note: $this->movementNote($consumption, 'sale'),
                allowNegative: $allowNegative,
            );
        }
    }

    /**
     * Keep the frozen confirmation recipe/product basis when a confirmed order
     * quantity is edited. We never re-read the current active recipe here.
     *
     * @param array<int, float|int|string> $newQuantityByOrderItemId
     */
    public function syncConfirmedQuantities(
        Order $order,
        array $newQuantityByOrderItemId,
        User $user
    ): void {
        if ($newQuantityByOrderItemId === []) {
            return;
        }

        $this->lockDeferredOrderStock($order);

        $consumptions = OrderInventoryConsumption::query()
            ->where('order_id', $order->id)
            ->whereNull('restored_at')
            ->orderBy('id')
            ->get();

        // Backward compatibility:
        // orders confirmed before installing this feature were deducted directly
        // from sold Product stock. Keep that exact historical behavior.
        if ($consumptions->isEmpty()) {

            // TISH-HISTORICAL-SYNC-V9
            if (OrderInventoryConsumption::query()
                ->where('order_id', $order->id)
                ->exists()) {

                throw ValidationException::withMessages([
                    'items' =>
                        'لا يمكن تعديل طلب تم استرجاع مخزونه بالكامل.',
                ]);
            }


            $this->syncLegacyDirectQuantities(
                $order,
                $newQuantityByOrderItemId,
                $user
            );

            return;
        }

        $rows = [];

        foreach ($consumptions as $consumption) {
            $orderItemId = (int) $consumption->order_item_id;

            if (! array_key_exists($orderItemId, $newQuantityByOrderItemId)) {
                continue;
            }

            $oldOrderQty = (float) $consumption->order_quantity;
            $newOrderQty = round(
                (float) $newQuantityByOrderItemId[$orderItemId],
                3
            );

            if ($newOrderQty < 0 || ($newOrderQty == 0.0
                && ! $this->isCancelledKitchenLine($orderItemId))) {
                throw ValidationException::withMessages([
                    'items' => 'كمية صفر متاحة فقط لعنصر أُلغِي رسميًا من تذكرة المطبخ.',
                ]);
            }

            // A line cancelled earlier already gave its stock back. It must not
            // block the next change to the other lines of the same order.
            if ($oldOrderQty == 0.0 && $newOrderQty == 0.0) {
                continue;
            }

            if ($oldOrderQty <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'تعذر احتساب استهلاك المخزون لسطر طلب قديم.',
                ]);
            }

            $oldConsumed = (float) $consumption->consumed_quantity;
            $newConsumed = $this->stockQuantity(
                ($oldConsumed / $oldOrderQty) * $newOrderQty
            );

            $delta = $this->stockQuantity(
                $newConsumed - $oldConsumed
            );

            $rows[] = [
                'model' => $consumption,
                'new_order_quantity' => $newOrderQty,
                'new_consumed_quantity' => $newConsumed,
                'delta' => $delta,
            ];
        }

        $positive = collect($rows)
            ->filter(fn (array $row) =>
                $row['delta'] > 0
                && $row['model']->inventory_mode !== 'pos_deferred'
            )
            ->map(fn (array $row) => [
                'stock_product_id' =>
                    (int) $row['model']->stock_product_id,
                'consumed_quantity' =>
                    (float) $row['delta'],
            ]);

        $allowNegative = \App\Support\TishPosNegativeStock::saleOrder($order, $user);

        $this->assertAvailable(
            (int) $order->location_id,
            $positive,
            $allowNegative
        );

        foreach ($rows as $row) {
            /** @var OrderInventoryConsumption $consumption */
            $consumption = $row['model'];
            $delta = (float) $row['delta'];

            if ($delta == 0.0) {
                if (
                    (float) $consumption->order_quantity
                    !== (float) $row['new_order_quantity']
                ) {
                    $consumption->update([
                        'order_quantity' => $row['new_order_quantity'],
                    ]);
                }

                continue;
            }

            $nextRevision = ((int) $consumption->revision) + 1;
            $direction = $delta > 0 ? 'out' : 'in';

            if ($consumption->inventory_mode === 'pos_deferred') {

                // The existing snapshot update below changes
                // the pending quantity without a stock movement.

            } elseif ($delta > 0) {
                $this->batchAllocations->consume(
                    locationId: (int) $order->location_id,
                    productId: (int) $consumption->stock_product_id,
                    quantity: $delta,
                    userId: (int) $user->id,
                    referenceType: 'orders',
                    referenceId: (int) $order->id,
                    idempotencyKey: "order:{$order->id}:consumption:{$consumption->id}:revision:{$nextRevision}:{$direction}",
                    note: $this->movementNote($consumption, 'edit+'),
                    allowNegative: $allowNegative,
                );
            } else {
                $this->restoreOrderConsumption(
                    $order, $consumption, abs($delta), $user,
                    "order:{$order->id}:consumption:{$consumption->id}:revision:{$nextRevision}:{$direction}",
                    'edit-'
                );
            }

            $unitCost = (float) ($consumption->unit_cost_snapshot ?? 0);

            $consumption->update([
                'order_quantity' => $row['new_order_quantity'],
                'consumed_quantity' =>
                    $row['new_consumed_quantity'],
                'total_cost_snapshot' => round(
                    $unitCost * $row['new_consumed_quantity'],
                    4
                ),
                'revision' => $nextRevision,
            ]);
        }
    }

    /**
     * Reverse exactly what was frozen and consumed at confirmation.
     * If an old order has no snapshots, restore the direct sold Products because
     * that is how historical OrderService deducted them.
     */
    public function restoreForCancellation(Order $order, User $user, ?array $itemIds = null): void
    {
        $this->lockDeferredOrderStock($order);

        $consumptions = OrderInventoryConsumption::query()
            ->where('order_id', $order->id)
            ->whereNull('restored_at')
            ->whereNull('wasted_at')
            ->when($itemIds !== null, fn ($query) => $query->whereIn('order_item_id', $itemIds))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($consumptions->isEmpty()) {

            // TISH-HISTORICAL-RESTORE-V9
            if (OrderInventoryConsumption::query()
                ->where('order_id', $order->id)
                ->exists()) {
                return;
            }


            // Never fall back to a direct product increase for an already
            // restored/wasted order or a selective cancellation.
            if ($itemIds !== null || OrderInventoryConsumption::query()->where('order_id', $order->id)->exists()) {
                return;
            }
            $order->loadMissing('items');

            foreach ($order->items as $item) {
                if ((float) $item->quantity <= 0) continue;
                $legacyProduct = Product::query()->findOrFail($item->product_id);
                if ($legacyProduct->tracks_batch || $legacyProduct->tracks_expiry) {
                    throw ValidationException::withMessages(['items' =>
                        'إلغاء طلب قديم لمادة متتبعة يحتاج تسوية دفعات موثقة، ولا يمكن إعادة المخزون الإجمالي فقط.'
                    ]);
                }
                $this->inventoryService->increase(
                    locationId: (int) $order->location_id,
                    productId: (int) $item->product_id,
                    quantity: (float) $item->quantity,
                    reason: MovementReason::OrderCancellation,
                    userId: (int) $user->id,
                    referenceType: 'orders',
                    referenceId: (int) $order->id,
                    idempotencyKey:
                        "order:{$order->id}:legacy-item:{$item->id}:cancel",
                    note: 'إلغاء طلب قديم قبل تفعيل سجل استهلاك الوصفات.',
                );
            }

            return;
        }

        foreach ($consumptions as $consumption) {
            // A previously cancelled kitchen line already returned its stock.
            if ((float) $consumption->consumed_quantity <= 0) {
                $consumption->update(['restored_at' => now()]);
                continue;
            }
            $this->restoreOrderConsumption(
                $order, $consumption, (float) $consumption->consumed_quantity,
                $user, "order:{$order->id}:consumption:{$consumption->id}:cancel",
                'cancel'
            );

            $consumption->update([
                'restored_at' => now(),
            ]);
        }
    }

    /**
     * Restore the exact consumed batches for tracked products; preserve
     * historical aggregate-stock behavior for non-tracked products.
     */
    private function restoreOrderConsumption(
        Order $order,
        OrderInventoryConsumption $consumption,
        float $quantity,
        User $user,
        string $key,
        string $action,
    ): void {
        // Deferred consumption never removed physical stock.
        // Its cancellation must never create physical stock.

        if ($consumption->inventory_mode === 'pos_deferred') {
            return;
        }

        $product = Product::query()->findOrFail($consumption->stock_product_id);
        if ($product->tracks_batch || $product->tracks_expiry) {
            $prefix = "order:{$order->id}:consumption:{$consumption->id}:";
            $fromBatches = min($quantity, $this->batchAllocations->allocated(
                (int) $order->location_id, (int) $consumption->stock_product_id, 'orders', (int) $order->id, $prefix, $key
            ));
            if ($fromBatches > 0) {
                $this->batchAllocations->restore(
                    locationId: (int) $order->location_id,
                    productId: (int) $consumption->stock_product_id,
                    quantity: $fromBatches,
                    userId: (int) $user->id,
                    referenceType: 'orders',
                    referenceId: (int) $order->id,
                    consumptionPrefix: $prefix,
                    idempotencyKey: $key,
                    note: $this->movementNote($consumption, $action),
                );
            }
            // Sold before its dates were followed: it left no batch, so it goes back to the
            // balance only, and the next count asks for its date.
            $quantity = round($quantity - $fromBatches, 3);
            if ($quantity <= 0.0005) {
                return;
            }
        }

        $this->inventoryService->increase(
            locationId: (int) $order->location_id,
            productId: (int) $consumption->stock_product_id,
            quantity: $quantity,
            reason: MovementReason::OrderCancellation,
            userId: (int) $user->id,
            referenceType: 'orders',
            referenceId: (int) $order->id,
            unitCost: $consumption->unit_cost_snapshot !== null
                ? (string) $consumption->unit_cost_snapshot : null,
            idempotencyKey: $key,
            note: $this->movementNote($consumption, $action),
        );
    }

    /**
     * Never grant ordinary updates permission to zero a sold item. The only
     * exception is a separately audited KDS cancellation already committed
     * inside the surrounding database transaction.
     */
    private function isCancelledKitchenLine(int $orderItemId): bool
    {
        $lines = KitchenTicketItem::query()->where('order_item_id', $orderItemId);
        return (clone $lines)->where('status', 'cancelled')->exists()
            && ! $lines->where('status', '!=', 'cancelled')->exists();
    }


    /**
     * Preview exact requirements without writing stock.
     * Confirmation must still validate and lock inventory.
     */
    public function previewAvailability(
        Order $order,
        bool $allowTemporary = false
    ): array {

        // TISH-POS-PREVIEW-V32.2
        // Temporary preview is limited to unsaved POS orders.

        $allowTemporary = $allowTemporary
            && !$order->exists
            && $order->order_source === 'restaurant_pos';

        $plan = collect(
            $this->buildPlan($order, $allowTemporary)
        );

        $required = $plan
            ->groupBy('stock_product_id')
            ->map(
                fn ($rows) =>
                    round(
                        $rows->sum(
                            'consumed_quantity'
                        ),
                        3
                    )
            );

        $service = app(
            \App\Services\Inventory\TishUsableStockService::class
        );

        $results = [];
        $available = true;

        foreach (
            $required->sortKeys()
            as $id=>$quantity
        ) {

            $stock = $service->inspect(
                (int) $order->location_id,
                (int) $id
            );

            $usable = (float)$stock['available'];

            $shortage = max(
                0,
                round($quantity-$usable,3)
            );

            if ($shortage>0) {
                $available = false;
            }

            $results[] = [
                'product_id'=>(int)$id,
                'required'=>$quantity,
                'available'=>$usable,
                'shortage'=>$shortage,
                'expired'=>$stock['expired'],
                'batch_mismatch'=>
                    $stock['batch_mismatch'],
            ];
        }

        return [
            'available'=>$available,
            'requirements'=>$results,
        ];
    }

    /**
     * What the lines of an order would take from the stock by today's recipes. Nothing is written.
     *
     * @return array<int, array<string, mixed>>
     */
    public function planFor(Order $order): array
    {
        return $this->buildPlan($order, true);
    }

    // TISH-GLOBAL-SALES-V38.2

    public function previewSaleAvailability(
        Order $order
    ): array {

        if (!$order->isRestaurantOrder()) {
            throw ValidationException::withMessages([
                'items'=>'نوع الطلب غير صالح.'
            ]);
        }

        if ($order->exists &&
            $order->order_source !== 'customer_menu') {

            throw ValidationException::withMessages([
                'items'=>'مصدر الطلب غير صالح.'
            ]);
        }

        $order=clone $order;

        $order->order_source='customer_menu';

        $rows=collect(
            $this->buildPlan($order,true)
        );

        $required=$rows
            ->groupBy('stock_product_id')
            ->map(fn($group)=>round(
                $group->sum('consumed_quantity'),3
            ));

        $service=app(
            \App\Services\Inventory\TishUsableStockService::class
        );

        $requirements=[];

        foreach ($required as $id=>$quantity) {

            if (
                !\App\Support\TishPosNegativeStock::canDefer(
                    (int)$order->location_id,
                    (int)$id
                )
            ) {

                throw ValidationException::withMessages([
                    'items'=>'يوجد مكوّن غير صالح في الطلب.'
                ]);
            }

            $stock=$service->inspect(
                (int)$order->location_id,
                (int)$id
            );

            $usable=(float)$stock['available'];

            $requirements[]=[
                'product_id'=>(int)$id,
                'required'=>$quantity,
                'available'=>$usable,
                'shortage'=>max(
                    0,round($quantity-$usable,3)
                ),
                'expired'=>$stock['expired'],
                'batch_mismatch'=>$stock['batch_mismatch'],
            ];
        }

        return [
            'available'=>true,
            'requirements'=>$requirements,
            'stock_advisory_only'=>true
        ];
    }


    private function buildPlan(
        Order $order,
        bool $allowTemporary = false
    ): array
    {
        $plan = [];
        $isRestaurant = $order->isRestaurantOrder();

        $order->loadMissing([
            'items.product',
            'items.productVariant',
            'items.modifiers.modifier.ingredientAdjustments',
        ]);

        foreach ($order->items as $orderItem) {
            $product = $orderItem->product;

            if (! $product) {
                throw ValidationException::withMessages([
                    'items' =>
                        "المنتج المرتبط بسطر الطلب #{$orderItem->id} غير موجود.",
                ]);
            }

            $orderQty = $this->stockQuantity((float) $orderItem->quantity);

            if ($orderQty <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'كل كميات الطلب يجب أن تكون أكبر من صفر.',
                ]);
            }

            $menuItem = null;
            $inventoryMode = 'product';

            if ($isRestaurant) {
                $menuItem = RestaurantMenuItem::query()
                    ->where('location_id', $order->location_id)
                    ->where('product_id', $product->id)
                    ->first();

                $inventoryMode = $menuItem?->inventory_mode ?: 'auto';
            }

            // TISH-POS-TEMPORARY-V32.1

            $temporary = $isRestaurant
                && $allowTemporary
                && in_array(
                    $order->order_source,
                    ['restaurant_pos','customer_menu'],
                    true
                )
                && $menuItem
                && $menuItem->is_active
                && (
                    $order->order_source === 'restaurant_pos'
                        ? $menuItem->show_in_pos
                        : $menuItem->show_in_qr
                )
                && \App\Support\TishPosNegativeStock::temporaryProductMode(
                    $product,
                    (int)$order->location_id,
                    $orderItem->product_variant_id
                        ? (int)$orderItem->product_variant_id
                        : null,
                    $inventoryMode,
                    $orderQty
                );

            if ($temporary) {
                $inventoryMode = 'product';
            }

            $recipe = $isRestaurant
                ? $this->recipeForInventoryMode(
                    (int) $product->id,
                    $orderItem->product_variant_id,
                    $inventoryMode,
                    $menuItem?->displayName() ?: $product->name_ar ?: $product->name
                )
                : null;

            $useRecipe = $recipe !== null;

            /** @var array<int, array<string, mixed>> $itemPlan */
            $itemPlan = [];

            if (! $useRecipe) {
                $itemPlan[(int) $product->id] = [
                    'order_item_id' => (int) $orderItem->id,
                    'sold_product_id' => (int) $product->id,
                    'stock_product_id' => (int) $product->id,
                    'recipe_id' => null,
                    'recipe_item_id' => null,
                    'source' => 'product',
                    'inventory_mode' => $temporary
                        ? 'pos_temporary'
                        : $inventoryMode,
                    'order_quantity' => $orderQty,
                    'recipe_yield_quantity' => null,
                    'quantity_per_yield' => null,
                    'waste_percent' => 0,
                    'consumed_quantity' => $orderQty,
                ];
            } else {
                $yield = (float) $recipe->yield_quantity;

                if ($yield <= 0) {
                    throw ValidationException::withMessages([
                        'stock' => [
                            'الوصفة الفعالة للمنتج "'
                            . ($product->name_ar ?: $product->name)
                            . '" لديها كمية إنتاج Yield غير صالحة.',
                        ],
                    ]);
                }

                $batchFactor = $orderQty / $yield;

                foreach ($recipe->items as $recipeItem) {
                    $consumed = $this->stockQuantity(
                        $recipeItem->effectiveQuantity($batchFactor)
                    );

                    if ($consumed <= 0) {
                        continue;
                    }

                    $stockProductId = (int) $recipeItem->ingredient_product_id;

                    // TISH-RECIPE-DUPLICATE-GUARD-V1.1
                    if (isset($itemPlan[$stockProductId])) {
                        throw ValidationException::withMessages([
                            'stock' => 'توجد مادة مكررة في وصفة '
                                .($product->name_ar ?: $product->name)
                                .'، يجب تصحيح الوصفة قبل البيع.',
                        ]);
                    }


                    $itemPlan[$stockProductId] = [
                        'order_item_id' => (int) $orderItem->id,
                        'sold_product_id' => (int) $product->id,
                        'stock_product_id' => $stockProductId,
                        'recipe_id' => (int) $recipe->id,
                        'recipe_item_id' => (int) $recipeItem->id,
                        'source' => 'recipe',
                        'inventory_mode' => $inventoryMode,
                        'order_quantity' => $orderQty,
                        'recipe_yield_quantity' => $yield,
                        'quantity_per_yield' => (float) $recipeItem->quantity,
                        'waste_percent' => (float) $recipeItem->expected_waste_percent,
                        'consumed_quantity' => $consumed,
                    ];
                }
            }

            /*
             * Apply structured cafe modifiers to the frozen physical stock plan.
             * Negative deltas reduce an ingredient already present in the base
             * recipe; positive deltas consume additional/new ingredients.
             */
            if ($isRestaurant) {
                foreach ($orderItem->modifiers as $selectedModifier) {
                    $modifier = $selectedModifier->modifier;

                    if (! $modifier) {
                        continue;
                    }

                    $modifierQty = max(1, (int) $selectedModifier->quantity);

                    foreach ($modifier->ingredientAdjustments as $adjustment) {
                        $stockProductId = (int) $adjustment->ingredient_product_id;
                        $delta = $this->stockQuantity(
                            $adjustment->stockQuantityDelta()
                            * $orderQty
                            * $modifierQty
                        );

                        if ($delta == 0.0) {
                            continue;
                        }

                        if (! isset($itemPlan[$stockProductId])) {
                            if ($delta < 0) {

                                if ($temporary) {

                                    // There is no verified base ingredient
                                    // to subtract from this temporary plan.
                                    continue;
                                }

                                throw ValidationException::withMessages([
                                    'items' =>
                                        'إعداد الإضافة "'
                                        . $selectedModifier->modifier_name_snapshot
                                        . '" يحاول تقليل مكوّن غير موجود في الوصفة الأساسية.',
                                ]);
                            }

                            $itemPlan[$stockProductId] = [
                                'order_item_id' => (int) $orderItem->id,
                                'sold_product_id' => (int) $product->id,
                                'stock_product_id' => $stockProductId,
                                'recipe_id' => $recipe?->id,
                                'recipe_item_id' => null,
                                'source' => 'modifier',
                                'inventory_mode' => $inventoryMode,
                                'order_quantity' => $orderQty,
                                'recipe_yield_quantity' => $recipe?->yield_quantity,
                                'quantity_per_yield' => null,
                                'waste_percent' => 0,
                                'consumed_quantity' => $delta,
                            ];

                            continue;
                        }

                        $next = $this->stockQuantity(
                            (float) $itemPlan[$stockProductId]['consumed_quantity'] + $delta
                        );

                        if ($next < 0) {
                            throw ValidationException::withMessages([
                                'items' =>
                                    'إعداد الإضافة "'
                                    . $selectedModifier->modifier_name_snapshot
                                    . '" يخفض استهلاك أحد المكونات إلى قيمة سالبة.',
                            ]);
                        }

                        $itemPlan[$stockProductId]['consumed_quantity'] = $next;
                        $itemPlan[$stockProductId]['source'] =
                            $itemPlan[$stockProductId]['source'] === 'recipe'
                                ? 'recipe_modifier'
                                : $itemPlan[$stockProductId]['source'];
                    }
                }
            }


            // TISH-PACKAGING-V8
            if ($isRestaurant) {

                $packagingRequirements = app(
                    \App\Services\Inventory\TishPackagingService::class
                )->requirements(
                    $order,
                    (int) $product->id,
                    $orderQty
                );

                foreach (
                    $packagingRequirements
                    as $packagingId => $required
                ) {

                    $packagingId = (int) $packagingId;

                    // Reject duplicate definitions rather
                    // than silently deducting packaging twice.

                    if (isset($itemPlan[$packagingId])) {
                        throw ValidationException::withMessages([
                            'items' =>
                                'مستلزم التغليف موجود مسبقاً في الوصفة أو الإضافات.',
                        ]);
                    }

                    $itemPlan[$packagingId] = [
                        'order_item_id' =>
                            (int) $orderItem->id,
                        'sold_product_id' =>
                            (int) $product->id,
                        'stock_product_id' =>
                            $packagingId,
                        'recipe_id' => null,
                        'recipe_item_id' => null,
                        'source' => 'modifier',
                        'inventory_mode' =>
                            $inventoryMode,
                        'order_quantity' =>
                            $orderQty,
                        'recipe_yield_quantity' => null,
                        'quantity_per_yield' => null,
                        'waste_percent' => 0,
                        'consumed_quantity' =>
                            $required,
                    ];
                }
            }

            $itemRows = collect($itemPlan)
                ->filter(
                    fn (array $row): bool =>
                        (float) $row['consumed_quantity'] > 0
                )
                ->values();

            if ($itemRows->isEmpty()) {
                throw ValidationException::withMessages([
                    'stock' => [
                        'سطر الطلب "'
                        . ($orderItem->product_name ?: $product->name_ar ?: $product->name)
                        . '" لا ينتج أي استهلاك مخزني صالح.',
                    ],
                ]);
            }

            foreach ($itemRows as $row) {
                $plan[] = $row;
            }
        }

        return $plan;
    }

    /**
     * Single recipe policy for stock confirmation and POS advisory checks.
     * Explicit product mode remains available for genuine ready-stock sales.
     * Auto may use direct stock only when no recipe definition exists at all.
     */
    public function recipeForInventoryMode(
        int $productId,
        ?int $variantId,
        string $mode,
        ?string $productName = null
    ): ?Recipe {
        if ($mode === 'product') {
            return null;
        }

        $recipe = $this->resolveActiveRecipe($productId, $variantId);

        if ($recipe && $recipe->items->isNotEmpty()) {
            if ((float) $recipe->yield_quantity <= 0) {
                throw ValidationException::withMessages([
                    'stock' => 'كمية إنتاج الوصفة غير صالحة: '.($productName ?: " #{$productId}"),
                ]);
            }

            return $recipe;
        }

        // Include archived and deleted definitions: deleting or archiving a
        // recipe must not silently convert a prepared item into a stock sale.
        if ($mode === 'recipe' || Recipe::withTrashed()->where('product_id', $productId)->exists()) {
            throw ValidationException::withMessages([
                'stock' => 'الصنف "'.($productName ?: " #{$productId}")
                    .'" يحتاج إلى وصفة معتمدة وفعالة تحتوي على مكونات للحجم المحدد. '
                    .'راجع الوصفات قبل تأكيد الطلب؛ لن يتم خصم المنتج النهائي تلقائيًا.',
            ]);
        }

        return null;
    }

    private function resolveActiveRecipe(
        int $productId,
        ?int $variantId
    ): ?Recipe {
        $base = Recipe::query()
            ->where('product_id', $productId)
            ->approved()
            ->active()
            ->with('items.ingredient');

        if ($variantId) {
            $variantRecipe = (clone $base)
                ->where('product_variant_id', $variantId)
                ->orderByDesc('version')
                ->first();

            if ($variantRecipe) {
                return $variantRecipe;
            }
        }

        return (clone $base)
            ->whereNull('product_variant_id')
            ->orderByDesc('version')
            ->first();
    }

    /**
     * @param Collection<int, array<string, mixed>> $rows
     */

    /**
     * Identify protected stock that cannot currently be allocated.
     * Preserve normal FEFO and negative untracked consumption.
     */
    private function deferredProducts(
        int $locationId,
        Collection $rows
    ): array {

        if (
            \Illuminate\Support\Facades\DB::transactionLevel() < 1
        ) {
            throw new \RuntimeException(
                'POS inventory allocation requires a transaction.'
            );
        }

        $deferred = [];

        foreach (
            $rows->groupBy('stock_product_id')->sortKeys()
            as $productId => $group
        ) {

            if (
                !\App\Support\TishPosNegativeStock::canDefer(
                    $locationId,
                    (int)$productId
                )
            ) {
                throw ValidationException::withMessages([
                    'items' => 'يوجد مكوّن غير صالح في الطلب.',
                ]);
            }

            try {

                $this->assertAvailable(
                    $locationId,
                    $group,
                    true
                );

            } catch (ValidationException $error) {

                $messages = collect(
                    $error->errors()['items'] ?? []
                );

                // Only a genuine inventory-shortage exception
                // can become deferred consumption.

                if (
                    $messages->isEmpty()
                    || !$messages->every(
                        fn ($message) => str_starts_with(
                            $message,
                            'المخزون غير كافٍ'
                        )
                    )
                ) {
                    throw $error;
                }

                $deferred[(int)$productId] = true;
            }
        }

        return $deferred;
    }

    private function assertAvailable(
        int $locationId,
        Collection $rows,
        bool $allowNegative = false
    ): void {
        $requiredByProduct = $rows
            ->groupBy('stock_product_id')
            ->map(
                fn (Collection $group) =>
                    $this->stockQuantity(
                        $group->sum('consumed_quantity')
                    )
            );

        $stockErrors = [];

        foreach ($requiredByProduct->sortKeys() as $productId => $required) {
            Inventory::query()->firstOrCreate(
                [
                    'location_id' => $locationId,
                    'product_id' => (int) $productId,
                ],
                [
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                    'damaged_quantity' => 0,
                    'in_transit_quantity' => 0,
                    'unit_cost' => 0,
                ]
            );

            $inventory = Inventory::query()
                ->where('location_id', $locationId)
                ->where('product_id', (int) $productId)
                ->lockForUpdate()
                ->firstOrFail();

            $available = max(
                0,
                round(
                    (float) $inventory->quantity
                    - (float) $inventory->reserved_quantity,
                    3
                )
            );


            // TISH-USABLE-STOCK-V7
            // On-hand stock alone is not sufficient
            // for expiry-tracked restaurant products.

            $available = min(
                $available,
                app(
                    \App\Services\Inventory\TishUsableStockService::class
                )->available(
                    $locationId,
                    (int) $productId
                )
            );

            if ($available + 0.0005 >= $required) {
                continue;
            }

            $stockProduct = Product::query()
                ->find((int) $productId);

            if ($allowNegative && \App\Support\TishPosNegativeStock::product(
                $stockProduct,
                (float) $inventory->reserved_quantity
            )) {
                continue;
            }

            $productName =
                $stockProduct?->name_ar
                ?? $stockProduct?->name
                ?? "Product #{$productId}";

            $stockErrors[] =
                'المخزون غير كافٍ للمكوّن/المنتج "'
                . $productName
                . '". المطلوب: '
                . number_format($required, 3)
                . '، المتاح: '
                . number_format($available, 3)
                . '، العجز: '
                . number_format(max(0, $required - $available), 3)
                . '.';
        }

        if ($stockErrors !== []) {
            throw ValidationException::withMessages([
                'items' => $stockErrors,
            ]);
        }
    }

    /**
     * Historical fallback for confirmed orders that pre-date consumption
     * snapshots. Their original stock deduction was direct Product quantity.
     *
     * @param array<int, float|int|string> $newQuantityByOrderItemId
     */
    private function syncLegacyDirectQuantities(
        Order $order,
        array $newQuantityByOrderItemId,
        User $user
    ): void {
        $order->loadMissing('items.product');

        $positiveRows = [];
        $deltas = [];

        foreach ($order->items as $item) {
            if (! array_key_exists((int) $item->id, $newQuantityByOrderItemId)) {
                continue;
            }

            $newQty = $this->stockQuantity(
                (float) $newQuantityByOrderItemId[(int) $item->id]
            );

            if ($newQty < 0 || ($newQty == 0.0
                && ! $this->isCancelledKitchenLine((int) $item->id))) {
                throw ValidationException::withMessages([
                    'items' => 'كمية صفر متاحة فقط لعنصر أُلغِي رسميًا من تذكرة المطبخ.',
                ]);
            }

            $delta = $this->stockQuantity(
                $newQty - (float) $item->quantity
            );

            $deltas[] = [
                'item' => $item,
                'delta' => $delta,
                'new_quantity' => $newQty,
            ];

            $legacyProduct = Product::query()->findOrFail($item->product_id);
            if ($legacyProduct->tracks_batch || $legacyProduct->tracks_expiry) {
                throw ValidationException::withMessages(['items' =>
                    'تعديل طلب قديم لمادة متتبعة يحتاج تسوية دفعات موثقة.'
                ]);
            }

            if ($delta > 0) {
                $positiveRows[] = [
                    'stock_product_id' => (int) $item->product_id,
                    'consumed_quantity' => $delta,
                ];
            }
        }

        $this->assertAvailable(
            (int) $order->location_id,
            collect($positiveRows)
        );

        foreach ($deltas as $row) {
            $delta = (float) $row['delta'];

            if ($delta > 0) {
                $this->inventoryService->decrease(
                    locationId: (int) $order->location_id,
                    productId: (int) $row['item']->product_id,
                    quantity: $delta,
                    reason: MovementReason::OrderSale,
                    userId: (int) $user->id,
                    referenceType: 'orders',
                    referenceId: (int) $order->id,
                    note: 'تعديل كمية طلب مؤكد قديم.',
                );
            } elseif ($delta < 0) {
                $this->inventoryService->increase(
                    locationId: (int) $order->location_id,
                    productId: (int) $row['item']->product_id,
                    quantity: abs($delta),
                    reason: MovementReason::OrderCancellation,
                    userId: (int) $user->id,
                    referenceType: 'orders',
                    referenceId: (int) $order->id,
                    note: 'تخفيض كمية طلب مؤكد قديم.',
                );
            }
        }
    }

    private function movementNote(
        OrderInventoryConsumption $consumption,
        string $action
    ): string {
        $source = $consumption->source === 'recipe'
            ? 'مكوّن وصفة'
            : 'منتج مباشر';

        return "طلب مطعم — {$source} — {$action}"
            . " — sold_product_id={$consumption->sold_product_id}"
            . " — order_item_id={$consumption->order_item_id}";
    }

    private function stockQuantity(float|int|string|null $value): float
    {
        return round((float) ($value ?? 0), 3);
    }


    /**
     * TISH V491
     * Serialize deferred order mutations against physical reconciliation.
     */
    private function lockDeferredOrderStock(Order $order): void
    {
        $db = \Illuminate\Support\Facades\DB::class;

        $products = $db::table('order_inventory_consumptions')
            ->where('order_id', $order->id)
            ->where('inventory_mode', 'pos_deferred')
            ->whereNull('restored_at')
            ->distinct()
            ->orderBy('stock_product_id')
            ->pluck('stock_product_id');

        if ($products->isEmpty()) {
            return;
        }

        if ($db::transactionLevel() < 1) {
            throw new \RuntimeException(
                'Deferred stock mutation requires a transaction.'
            );
        }

        foreach ($products as $productId) {

            $stock = Inventory::query()
                ->where('location_id', $order->location_id)
                ->where('product_id', (int)$productId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                throw ValidationException::withMessages([
                    'items' => 'سجل المخزون المؤجل غير موجود.',
                ]);
            }
        }

        $rows = $db::table('order_inventory_consumptions')
            ->where('order_id', $order->id)
            ->where('inventory_mode', 'pos_deferred')
            ->whereNull('restored_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($rows as $row) {

            $settlement = $db::table(
                'inventory_reconciliation_deferred_settlements'
            )->where('consumption_id', $row->id)
             ->lockForUpdate()
             ->first();

            if ($settlement) {
                throw ValidationException::withMessages([
                    'items' =>
                        'تمت تسوية استهلاك هذا الطلب بالجرد. '
                        .'أي تعديل لاحق يحتاج معالجة مخزنية موثقة.',
                ]);
            }
        }
    }


}
