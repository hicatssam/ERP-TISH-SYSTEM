<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;

class MenuAvailabilityController extends Controller
{

    private function canSellOne(
        int $locationId,
        int $productId,
        string $serviceType
    ): bool {

        try {

            $product = \App\Models\Product::query()
                ->find($productId);

            if (!$product || !$product->is_active) {
                return false;
            }

            $variants = \App\Models\ProductVariant::query()
                ->where('product_id', $productId)
                ->get();

            if ($variants->isEmpty()) {
                $variants = collect([null]);
            } else {
                $variants = $variants->filter(
                    fn ($variant) =>
                        !isset($variant->is_active) ||
                        (bool) $variant->is_active
                );
            }

            $engine = app(
                \App\Services\Restaurant\RestaurantOrderInventoryService::class
            );

            foreach ($variants as $variant) {

                $order = new \App\Models\Order();

                $order->location_id = $locationId;
                $order->order_source = 'customer_menu';
                $order->restaurant_service_type = $serviceType;

                $item = new \App\Models\OrderItem();

                $item->id = 1;
                $item->product_id = $productId;
                $item->product_variant_id = $variant?->id;
                $item->product_name =
                    $product->name_ar ?: $product->name;

                $item->quantity = 1;

                $item->setRelation('product', $product);
                $item->setRelation('productVariant', $variant);

                $item->setRelation(
                    'modifiers',
                    new \Illuminate\Database\Eloquent\Collection()
                );

                $order->setRelation(
                    'items',
                    new \Illuminate\Database\Eloquent\Collection([$item])
                );

                try {

                    $result = $engine->previewSaleAvailability($order);

                    if (($result['available'] ?? false) === true) {
                        return true;
                    }

                } catch (\Illuminate\Validation\ValidationException $e) {

                    // Invalid recipe or configuration.
                    // Other variants may still be available.

                    continue;
                }
            }

            return false;

        } catch (\Throwable $e) {

            \Illuminate\Support\Facades\Log::warning(
                'TISH_PUBLIC_AVAILABILITY_CHECK_FAILED',
                [
                    'location_id' => $locationId,
                    'product_id' => $productId,
                    'exception_type' => get_class($e),
                ]
            );

            return false;
        }
    }

    public function __invoke(Location $location)
    {
        abort_unless(
            $location->is_active && $location->isBranch(),
            404
        );

        $showUnavailable = (bool) SystemSetting::get(
            'customer_menu_show_unavailable',
            false
        );

        $rows = DB::table('restaurant_menu_items as m')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('location_products as lp', function ($join) {
                $join->on('lp.product_id', '=', 'm.product_id')
                    ->on('lp.location_id', '=', 'm.location_id');
            })
            ->where('m.location_id', $location->id)
            ->whereNull('p.deleted_at')
            ->select([
                'm.product_id',
                'p.is_active as product_active',
                'm.is_active as menu_active',
                'm.show_in_qr',
                'm.show_in_delivery',
                'lp.is_available',
            ])
            ->get();

        // TISH-COLA-STOCK-AVAILABILITY
        $colaStock = \App\Models\Inventory::query()
            ->where('location_id', $location->id)
            ->where('product_id', 168)
            ->first();

        $colaValidBatches = \App\Models\InventoryBatch::query()
            ->where('location_id', $location->id)
            ->where('product_id', 168)
            ->where('available_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', today())
            ->sum('available_quantity');

        $colaAvailable = min(
            (float) ($colaStock?->available_quantity ?? 0),
            (float) $colaValidBatches
        ) >= 1;

        $products = $rows->map(function ($row) use ($showUnavailable, $colaAvailable, $location) {

            $published = (bool) $row->product_active
                && (bool) $row->menu_active
                && (bool) $row->show_in_qr;

            $available = $published
                && (bool) $row->is_available;

            if ((int) $row->product_id === 167) {
                $available = $available && $colaAvailable;
            }


            // TISH-PUBLIC-UNIFIED-AVAILABILITY-V29.4

            if ($available) {
                $available = $this->canSellOne(
                    (int) $location->id,
                    (int) $row->product_id,
                    'takeaway'
                );
            }

            $deliveryAvailable = $available
                && (bool) $row->show_in_delivery;

            if ($deliveryAvailable) {
                $deliveryAvailable = $this->canSellOne(
                    (int) $location->id,
                    (int) $row->product_id,
                    'delivery'
                );
            }

            return [
                'id' => (int) $row->product_id,
                'visible' => $published
                    && ($available || $showUnavailable),
                'available' => $available,
                'delivery_available' => $deliveryAvailable,
            ];
        })->filter(fn ($row) => $row['visible'])
            ->values();


        // TISH-MODIFIER-STOCK-V11.2

        $publishedIds = $rows
            ->filter(fn ($row) =>
                $row->product_active &&
                $row->menu_active &&
                $row->show_in_qr
            )
            ->pluck('product_id')
            ->unique()
            ->values();

        $modifierIds = DB::table(
            'product_modifier_groups as link'
        )
            ->join(
                'modifier_groups as g',
                'g.id','=','link.modifier_group_id'
            )
            ->join(
                'modifiers as m',
                'm.modifier_group_id','=','g.id'
            )
            ->whereIn(
                'link.product_id',
                $publishedIds
            )
            ->where('link.is_active',1)
            ->where('g.is_active',1)
            ->where('m.is_active',1)
            ->whereNull('g.deleted_at')
            ->whereNull('m.deleted_at')
            ->distinct()
            ->pluck('m.id');

        $stockService = app(
            \App\Services\Inventory\TishMenuAvailabilityService::class
        );

        $modifierAvailability = [];

        foreach ($modifierIds as $modifierId) {

            $result = $stockService->modifier(
                (int)$location->id,
                (int)$modifierId
            );

            // TISH-GLOBAL-SALES-V38.2

            if (
                ($result['reason'] ?? null)
                    === 'INSUFFICIENT_STOCK'
            ) {

                $requirements=collect(
                    $result['requirements'] ?? []
                );

                if (
                    $requirements->isNotEmpty()
                    && $requirements->every(
                        fn($row)=>
                            \App\Support\TishPosNegativeStock::canDefer(
                                (int)$location->id,
                                (int)$row['product_id']
                            )
                    )
                ) {
                    $result['available']=true;
                    $result['reason']=null;
                }
            }



            // Public response: boolean status only.
            // Never expose ingredient stock or cost.

            $modifierAvailability[] = [
                'modifier_id'=>(int)$modifierId,
                'available'=>
                    (bool)$result['available'],
            ];
        }

        return response()->json([
            'products' => $products,
            'modifier_availability' =>
                $modifierAvailability,
        ])->header(
            'Cache-Control',
            'no-store, no-cache, must-revalidate, max-age=0'
        );
    }
}
