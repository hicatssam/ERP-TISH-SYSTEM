<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MenuAvailabilityController extends Controller
{
    /** Seconds after which the recipe and stock answers are worked out again. */
    private const FRESH = 15;

    /** Seconds an older answer may still be shown while that happens. */
    private const STALE = 600;

    private bool $checkFailed = false;

    /**
     * Whether each product and add-on can be sold, by recipe and stock. This is
     * the slow part, so visitors share the answer and it is renewed after the
     * response is sent. What staff switch on or off is read on every request,
     * and sending an order checks everything again.
     *
     * @return array{products: array<int, array{takeaway: bool, delivery: bool}>, modifiers: array<int, bool>}
     */
    private function sellable(int $locationId, Collection $published, Collection $modifierIds): array
    {
        $key = 'menu-sellable:' . $locationId . ':' . md5(json_encode([
            $published->map(fn ($row) => [(int) $row->product_id, (bool) $row->show_in_delivery])->sort()->values(),
            $modifierIds->map(fn ($id) => (int) $id)->sort()->values(),
        ]));

        $work = function () use ($key, $locationId, $published, $modifierIds): array {
            $this->checkFailed = false;
            $value = $this->calculate($locationId, $published, $modifierIds);
            // A product that could not be checked must not stay hidden for everyone.
            if (! $this->checkFailed) {
                Cache::put($key, ['at' => now()->getTimestamp(), 'value' => $value], self::STALE);
            }

            return $value;
        };

        $saved = Cache::get($key);
        if (! is_array($saved)) {
            return $work();
        }
        if (now()->getTimestamp() - $saved['at'] >= self::FRESH && Cache::add($key . ':renewing', 1, self::FRESH)) {
            defer($work);
        }

        return $saved['value'];
    }

    private function calculate(int $locationId, Collection $published, Collection $modifierIds): array
    {
        $products = [];
        foreach ($published as $row) {
            $id = (int) $row->product_id;
            $takeaway = $this->canSellOne($locationId, $id, 'takeaway');
            $products[$id] = [
                'takeaway' => $takeaway,
                'delivery' => $takeaway && (bool) $row->show_in_delivery
                    && $this->canSellOne($locationId, $id, 'delivery'),
            ];
        }

        $modifiers = [];
        foreach ($modifierIds as $id) {
            $modifiers[(int) $id] = $this->canAddModifier($locationId, (int) $id);
        }

        return ['products' => $products, 'modifiers' => $modifiers];
    }

    private function canAddModifier(int $locationId, int $modifierId): bool
    {
        $result = app(\App\Services\Inventory\TishMenuAvailabilityService::class)
            ->modifier($locationId, $modifierId);

        // TISH-GLOBAL-SALES-V38.2
        if (($result['reason'] ?? null) === 'INSUFFICIENT_STOCK') {
            $requirements = collect($result['requirements'] ?? []);

            return $requirements->isNotEmpty() && $requirements->every(
                fn ($row) => \App\Support\TishPosNegativeStock::canDefer($locationId, (int) $row['product_id'])
            );
        }

        return (bool) $result['available'];
    }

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

            $this->checkFailed = true;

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

        // TISH-MODIFIER-STOCK-V11.2

        $published = $rows->filter(fn ($row) =>
            $row->product_active && $row->menu_active && $row->show_in_qr
        )->unique('product_id')->values();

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
                $published->pluck('product_id')
            )
            ->where('link.is_active',1)
            ->where('g.is_active',1)
            ->where('m.is_active',1)
            ->whereNull('g.deleted_at')
            ->whereNull('m.deleted_at')
            ->distinct()
            ->pluck('m.id');

        $sellable = $this->sellable((int) $location->id, $published, $modifierIds);

        // TISH-PUBLIC-UNIFIED-AVAILABILITY-V29.4
        $products = $published->map(function ($row) use ($sellable, $showUnavailable) {
            $state = $sellable['products'][(int) $row->product_id];
            $available = (bool) $row->is_available && $state['takeaway'];

            return [
                'id' => (int) $row->product_id,
                'visible' => $available || $showUnavailable,
                'available' => $available,
                'delivery_available' => $available && $state['delivery'],
            ];
        })->filter(fn ($row) => $row['visible'])->values();

        // Public response: boolean status only.
        // Never expose ingredient stock or cost.
        $modifierAvailability = $modifierIds->map(fn ($id) => [
            'modifier_id' => (int) $id,
            'available' => $sellable['modifiers'][(int) $id],
        ])->values();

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
