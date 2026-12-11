<?php

namespace App\Services\Inventory;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TishPackagingService
{
    public function requirements(
        Order $order,
        int $soldProductId,
        float $quantity
    ): array {

        // TISH-GLOVE-CONSUMPTION-V20
        $packagingEnabled = config(
            'tish_packaging.enabled', false
        );

        $glovesEnabled =
            config('tish_gloves.enabled', false)
            && (int)$order->location_id ===
                (int)config('tish_gloves.location_id', 1)
            && in_array(
                $soldProductId,
                config('tish_gloves.product_ids', []),
                true
            );

        // TISH-SUPPLY-CENTER-V22

        $centralEnabled = config(
            'tish_supply_center.enabled', false
        );

        if (!$packagingEnabled &&
            !$glovesEnabled &&
            !$centralEnabled) {
            return [];
        }

        if (!$order->isRestaurantOrder()) {
            return [];
        }

        $type = $order->restaurant_service_type;

        $serviceType = $type instanceof \BackedEnum
            ? $type->value
            : (string) $type;

        if ($serviceType === 'take_away') {
            $serviceType = 'takeaway';
        }

        $central = [];

        if ($centralEnabled) {

            if (config('tish_gloves.enabled', false)) {
                throw ValidationException::withMessages([
                    'items' => 'يجب تعطيل قواعد القفازات القديمة قبل تشغيل الربط المركزي.',
                ]);
            }

            $rows = DB::table('tish_supply_rule_sets')
                ->where('location_id', $order->location_id)
                ->where('enabled', 1)
                ->whereIn('material_id', [239,240])
                ->get();

            foreach ($rows as $row) {

                $products = json_decode(
                    $row->product_ids, true, 512,
                    JSON_THROW_ON_ERROR
                );

                $types = json_decode(
                    $row->service_types, true, 512,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($products) ||
                    !is_array($types)) {
                    throw ValidationException::withMessages([
                        'items' => 'تعريف مستلزم غير صالح.',
                    ]);
                }

                if (!in_array(
                    $soldProductId,
                    array_map('intval',$products),
                    true
                ) || !in_array(
                    $serviceType,$types,true
                )) {
                    continue;
                }

                $perUnit = (int)$row->quantity;

                if ($perUnit < 1 || $perUnit > 1000) {
                    throw ValidationException::withMessages([
                        'items' => 'كمية المستلزم غير صالحة.',
                    ]);
                }

                $central[(int)$row->material_id] = $perUnit;
            }
        }

        if (!$packagingEnabled &&
            !$glovesEnabled &&
            $central === []) {
            return [];
        }

        $supported = config(
            'tish_packaging.service_types',
            []
        );

        if (!in_array(
            $serviceType,
            $supported,
            true
        )) {
            throw ValidationException::withMessages([
                'items' =>
                    'نوع الطلب غير معروف في قواعد التغليف.',
            ]);
        }

        $rules = config(
            'tish_packaging.product_rules',
            []
        );

        $selected =
            $packagingEnabled
                ? ($rules[$soldProductId][$serviceType] ?? [])
                : [];

        if (!is_array($selected)) {
            throw ValidationException::withMessages([
                'items' =>
                    'إعداد التغليف لهذا المنتج غير صالح.',
            ]);
        }

        $allowed = array_map(
            'intval',
            array_values(
                config('tish_packaging.materials',[])
            )
        );

        if ($glovesEnabled) {

            if (array_key_exists(240, $selected)) {
                throw ValidationException::withMessages([
                    'items' => 'قاعدة استهلاك القفازات مكررة.',
                ]);
            }

            $selected[240] = 2;
            $allowed[] = 240;
        }

        foreach ($central as $materialId => $perUnit) {

            if (array_key_exists($materialId,$selected)) {
                throw ValidationException::withMessages([
                    'items' => 'يوجد تعريف مكرر لاستهلاك المستلزم.',
                ]);
            }

            $selected[$materialId] = $perUnit;
            $allowed[] = $materialId;
        }

        $requirements = [];

        foreach ($selected as $id=>$perUnit) {

            $id = (int) $id;

            if (!is_numeric($perUnit) ||
                (float)$perUnit <= 0 ||
                !in_array($id,$allowed,true) ||
                $id === 238 ||
                ($id === 240 &&
                    !$glovesEnabled &&
                    !isset($central[240]))) {

                throw ValidationException::withMessages([
                    'items' =>
                        'قاعدة تغليف غير صالحة.',
                ]);
            }

            $product = DB::table('products')
                ->where('id',$id)
                ->whereNull('deleted_at')
                ->first();

            if (!$product ||
                !$product->is_active ||
                !$product->is_raw_material ||
                $product->unit !== 'piece') {

                throw ValidationException::withMessages([
                    'items' =>
                        "مستلزم التغليف #{$id} غير جاهز.",
                ]);
            }

            $mapped = DB::table('location_products')
                ->where(
                    'location_id',
                    $order->location_id
                )
                ->where('product_id',$id)
                ->exists();

            if (!$mapped) {
                throw ValidationException::withMessages([
                    'items' =>
                        "مستلزم التغليف #{$id} غير مرتبط بالفرع.",
                ]);
            }

            $required =
                (float)$perUnit * $quantity;

            if (!is_finite($required) ||
                abs(
                    $required-round($required)
                )>0.000001) {

                throw ValidationException::withMessages([
                    'items' =>
                        'كمية التغليف يجب أن تكون عدداً صحيحاً.',
                ]);
            }

            $requirements[$id] =
                round($required,3);
        }

        return $requirements;
    }
}
