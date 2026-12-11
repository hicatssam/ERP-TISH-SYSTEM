<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\Recipe;
use App\Models\Modifier;
use App\Models\RestaurantMenuItem;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TishCartDemandService
{
    public function __construct(
        private readonly TishUsableStockService $stock,
        private readonly TishPackagingService $packaging
    ) {}

    public function inspect(
        int $locationId,
        array $items,
        string $serviceType = 'dine_in',
        bool $allowTemporary = false
    ): array {

        $demand = [];
        $sources = [];

        $order = new Order();

        $order->location_id = $locationId;
        $order->restaurant_service_type =
            $serviceType;

        foreach ($items as $item) {

            $productId =
                (int)$item['product_id'];

            $quantity =
                (float)$item['quantity'];

            $variantId =
                (int)($item['product_variant_id'] ?? 0);

            if (
                !is_finite($quantity) ||
                $quantity <= 0
            ) {

                $this->reject(
                    'كمية المنتج غير صالحة.'
                );
            }

            $product = Product::query()
                ->findOrFail($productId);

            $menu = RestaurantMenuItem::query()
                ->where('location_id',$locationId)
                ->where('product_id',$productId)
                ->first();

            $linked = DB::table('location_products')
                ->where('location_id',$locationId)
                ->where('product_id',$productId)
                ->where('is_available',1)
                ->exists();

            if (
                !$product->is_active ||
                !$menu ||
                !$menu->is_active ||
                !$menu->show_in_pos ||
                !$linked
            ) {

                $this->reject(
                    'أحد منتجات السلة غير متاح.'
                );
            }

            $mode = $menu->inventory_mode
                ?: 'auto';

            // TISH-POS-TEMPORARY-V32.1

            if (
                $allowTemporary
                && \App\Support\TishPosNegativeStock::temporaryProductMode(
                    $product,
                    $locationId,
                    $variantId ?: null,
                    $mode,
                    $quantity
                )
            ) {
                $mode = 'product';
            }

            $recipe = null;

            if ($mode !== 'product') {

                $base = Recipe::query()
                    ->where('product_id',$productId)
                    ->approved()
                    ->active()
                    ->with('items');

                if ($variantId) {

                    $recipe = (clone $base)
                        ->where(
                            'product_variant_id',
                            $variantId
                        )
                        ->orderByDesc('version')
                        ->first();
                }

                $recipe ??= (clone $base)
                    ->whereNull('product_variant_id')
                    ->orderByDesc('version')
                    ->first();
            }

            $line = [];

            if (!$recipe) {

                $hasDefinition = Recipe::withTrashed()
                    ->where('product_id',$productId)
                    ->where(function($q) use($variantId){

                        $q->whereNull('product_variant_id');

                        if ($variantId) {
                            $q->orWhere(
                                'product_variant_id',
                                $variantId
                            );
                        }
                    })
                    ->exists();

                if (
                    $mode === 'recipe' ||
                    ($mode === 'auto' &&
                     $hasDefinition)
                ) {

                    $this->reject(
                        'لا توجد وصفة معتمدة للصنف: '.
                        ($product->name_ar ?: $product->name)
                    );
                }

                $line[$productId] = $quantity;

            } else {

                $yield =
                    (float)$recipe->yield_quantity;

                if (
                    $yield <= 0 ||
                    $recipe->items->isEmpty()
                ) {

                    $this->reject(
                        'وصفة غير صالحة.'
                    );
                }

                foreach ($recipe->items as $ingredient) {

                    $id = (int)
                        $ingredient->ingredient_product_id;

                    if (isset($line[$id])) {

                        $this->reject(
                            'مكوّن مكرر في الوصفة.'
                        );
                    }

                    $line[$id] = round(
                        $ingredient->effectiveQuantity(
                            $quantity/$yield
                        ),
                        3
                    );
                }
            }

            $seen = [];

            foreach (
                $item['modifiers'] ?? []
                as $selected
            ) {

                $modifierId =
                    (int)$selected['modifier_id'];

                $count =
                    (int)$selected['quantity'];

                if (isset($seen[$modifierId])) {

                    $this->reject(
                        'إضافة مكررة في سطر الطلب.'
                    );
                }

                $seen[$modifierId] = true;

                $modifier = Modifier::query()
                    ->with([
                        'group',
                        'ingredientAdjustments'
                    ])
                    ->findOrFail($modifierId);

                if (
                    !$modifier->is_active ||
                    !$modifier->group ||
                    !$modifier->group->is_active ||
                    $count < 1 ||
                    $count > max(
                        1,
                        (int)$modifier->max_quantity
                    ) ||
                    (!$modifier->allow_quantity &&
                     $count !== 1)
                ) {

                    $this->reject(
                        'إضافة غير متاحة أو كمية غير صالحة.'
                    );
                }

                $belongs = DB::table(
                    'product_modifier_groups'
                )
                    ->where('product_id',$productId)
                    ->where(
                        'modifier_group_id',
                        $modifier->modifier_group_id
                    )
                    ->where('is_active',1)
                    ->where(function($q) use($variantId){

                        $q->whereNull('product_variant_id');

                        if ($variantId) {
                            $q->orWhere(
                                'product_variant_id',
                                $variantId
                            );
                        }
                    })
                    ->exists();

                if (!$belongs) {

                    $this->reject(
                        'الإضافة لا تتبع المنتج المحدد.'
                    );
                }

                foreach (
                    $modifier->ingredientAdjustments
                    as $adjustment
                ) {

                    $id = (int)
                        $adjustment->ingredient_product_id;

                    $delta = round(
                        $adjustment->stockQuantityDelta()
                        * $quantity * $count,
                        3
                    );

                    $line[$id] = round(
                        ($line[$id] ?? 0)+$delta,
                        3
                    );

                    if ($line[$id] < 0) {

                        $this->reject(
                            'استهلاك سالب غير صالح.'
                        );
                    }
                }
            }

            // Packaging remains disabled until the
            // actual restaurant rules are approved.

            foreach (
                $this->packaging->requirements(
                    $order,
                    $productId,
                    $quantity
                ) as $id=>$required
            ) {

                if (isset($line[$id])) {

                    $this->reject(
                        'تغليف مكرر في خطة الاستهلاك.'
                    );
                }

                $line[$id] = $required;
            }

            foreach ($line as $id=>$required) {

                if ($required <= 0) continue;

                $demand[$id] = round(
                    ($demand[$id] ?? 0)+$required,
                    3
                );

                $sources[$id][$productId] = true;
            }
        }


        // TISH-UNIFIED-DEMAND-V13
        // Use the real confirmation engine with
        // an unsaved in-memory order.

        // TISH-POS-PREVIEW-V32.2

        $previewOrder = new Order();

        if ($allowTemporary) {
            $previewOrder->order_source = 'restaurant_pos';
        }

        $previewOrder->location_id = $locationId;

        $previewOrder->restaurant_service_type =
            $serviceType;

        $previewItems = new
            \Illuminate\Database\Eloquent\Collection();

        foreach ($items as $index=>$item) {

            $product = Product::query()
                ->findOrFail(
                    (int)$item['product_id']
                );

            $line = new \App\Models\OrderItem();

            // Synthetic identifiers are never persisted.
            $line->id = $index+1;

            $line->product_id = $product->id;

            $line->product_name =
                $product->name_ar ?: $product->name;

            $line->quantity =
                (float)$item['quantity'];

            $variantId =
                (int)($item['product_variant_id'] ?? 0);

            $variant = null;

            if ($variantId) {

                $variant = \App\Models\ProductVariant::query()
                    ->where('product_id',$product->id)
                    ->findOrFail($variantId);
            }

            $line->product_variant_id =
                $variant?->id;

            $line->setRelation(
                'product',$product
            );

            $line->setRelation(
                'productVariant',$variant
            );

            $selectedRows = new
                \Illuminate\Database\Eloquent\Collection();

            foreach (
                $item['modifiers'] ?? []
                as $selected
            ) {

                $modifier = Modifier::query()
                    ->with('ingredientAdjustments')
                    ->findOrFail(
                        (int)$selected['modifier_id']
                    );

                $selection = new
                    \App\Models\OrderItemModifier();

                $selection->modifier_id =
                    $modifier->id;

                $selection->quantity =
                    (int)$selected['quantity'];

                $selection->modifier_name_snapshot =
                    $modifier->name_ar ?: $modifier->name;

                $selection->setRelation(
                    'modifier',$modifier
                );

                $selectedRows->push($selection);
            }

            $line->setRelation(
                'modifiers',$selectedRows
            );

            $previewItems->push($line);
        }

        $previewOrder->setRelation(
            'items',$previewItems
        );

        $engine = app(
            \App\Services\Restaurant\RestaurantOrderInventoryService::class
        );

        $preview = $engine->previewAvailability(
            $previewOrder,
            $allowTemporary
        );

        $requirements = [];
        $shortages = [];

        foreach (
            $preview['requirements']
            as $requirement
        ) {

            $id = (int)$requirement['product_id'];

            $material = Product::query()
                ->find($id);

            $row = [
                'stock_product_id'=>$id,

                'product_ids'=>array_keys(
                    $sources[$id] ?? []
                ),

                'ingredient'=>
                    $material?->name_ar
                    ?: $material?->name
                    ?: "#{$id}",

                'required'=>
                    $requirement['required'],

                'available'=>
                    $requirement['available'],

                'shortage'=>
                    $requirement['shortage'],
            ];

            $requirements[] = $row;

            if ($row['shortage']>0) {

                $shortages[] = $row;
            }
        }

        return [
            'available'=>$preview['available'],
            'requirements'=>$requirements,
            'ingredient_shortages'=>$shortages,
        ];
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'items'=>$message,
        ]);
    }
}
