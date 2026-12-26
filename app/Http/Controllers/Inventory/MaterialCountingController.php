<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\Inventory\MaterialDatesService;
use App\Support\StockUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** How a material is counted: in which package, and whether every day. It changes no stock. */
class MaterialCountingController extends Controller
{
    /** An empty size means the material is counted loose. */
    public function pack(Request $request, Product $product): JsonResponse
    {
        abort_unless(MaterialDatesService::allows($request->user()), 403);
        abort_unless($product->is_raw_material, 404);
        $data = $request->validate([
            'unit' => ['nullable', 'required_with:size', Rule::in(StockUnit::PACKS)],
            'size' => ['nullable', 'numeric', 'gt:0', 'max:999999', $product->unit === 'piece' ? 'integer' : 'decimal:0,3'],
        ], [
            'unit.*' => 'اختر نوع العبوة من القائمة.',
            'size.*' => $product->unit === 'piece' ? 'اكتب عدد القطع، رقماً صحيحاً أكبر من صفر.' : 'اكتب كمية أكبر من صفر، حتى 3 خانات عشرية.',
        ]);
        $before = $product->only(['pack_unit', 'pack_size']);
        $size = isset($data['size']) ? (float) $data['size'] : null;
        $product->update(['pack_unit' => $size ? $data['unit'] : null, 'pack_size' => $size]);

        if ($product->wasChanged()) {
            ActivityLogger::log($request->user()->id, 'inventory.pack_changed', 'inventory', 'products', $product->id,
                $before, $product->only(['pack_unit', 'pack_size']));
        }
        $pack = $product->pack();
        $unit = StockUnit::label($product->unit);

        return response()->json(['pack' => $pack, 'message' => $pack
            ? "تم الحفظ: ال{$pack['name']} فيها ".StockUnit::number($pack['size'])." {$unit}."
            : "تم الحفظ: تُعدّ بال{$unit}."]);
    }

    public function daily(Request $request, Product $product): JsonResponse
    {
        abort_unless(MaterialDatesService::allows($request->user()), 403);
        abort_unless($product->is_raw_material, 404);
        $data = $request->validate(['location_id' => ['required', 'integer'], 'daily' => ['required', 'boolean']]);
        abort_unless($request->user()->isAdmin() ? Location::query()->active()->whereKey($data['location_id'])->exists()
            : $request->user()->primaryLocation()?->id === (int) $data['location_id'], 403);

        LocationProduct::query()->updateOrCreate(
            ['location_id' => $data['location_id'], 'product_id' => $product->id], ['daily_count' => $data['daily']]
        );

        return response()->json(['message' => $data['daily'] ? 'أُضيفت إلى جرد اليوم.' : 'لن تُطلب في جرد اليوم.']);
    }
}
