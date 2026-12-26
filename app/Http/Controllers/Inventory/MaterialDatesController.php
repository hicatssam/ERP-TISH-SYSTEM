<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Inventory\MaterialDatesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Choose once which materials have an expiry date; the rest are never asked for one. */
class MaterialDatesController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(MaterialDatesService::allows($request->user()), 403);

        return view('inventory.expiry.materials', [
            'groups' => Product::query()->with('category')->where('is_active', true)->where('is_raw_material', true)->get()
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name_ar ?: $product->name,
                    'category' => $product->category?->name_ar ?: $product->category?->name ?: 'بدون فئة',
                    'dated' => (bool) $product->tracks_expiry,
                ])->sortBy([['category', 'asc'], ['name', 'asc']])->groupBy('category'),
        ]);
    }

    /** The whole list. Only what was ticked or unticked on the page changes. */
    public function update(Request $request, MaterialDatesService $dates): RedirectResponse
    {
        abort_unless(MaterialDatesService::allows($request->user()), 403);
        $data = $request->validate([
            'was' => ['nullable', 'string', 'regex:/^\d+(,\d+)*$/'],
            'dated' => ['nullable', 'array', 'max:2000'], 'dated.*' => ['integer'],
        ]);
        $was = array_map('intval', array_filter(explode(',', $data['was'] ?? '')));
        $dated = array_map('intval', $data['dated'] ?? []);
        $materials = fn (array $ids): array => Product::query()->where('is_raw_material', true)->whereIn('id', $ids)->pluck('id')->all();
        $result = $dates->set($materials(array_diff($dated, $was)), $materials(array_diff($was, $dated)), $request->user());

        return to_route('inventory.expiry.materials')->with('success', match (true) {
            $result['changed'] === 0 => 'لم يتغير شيء.',
            $result['waiting'] !== [] => 'تم الحفظ. '.count($result['waiting']).' مادة لها رصيد بلا تاريخ: اجردها واكتب تاريخ انتهاء الموجود.',
            default => 'تم الحفظ. لن يُطلب التاريخ إلا للمواد المحددة.',
        });
    }

    /** One material, from the page that is asking for its date. */
    public function item(Request $request, Product $product, MaterialDatesService $dates): JsonResponse
    {
        abort_unless(MaterialDatesService::allows($request->user()), 403);
        abort_unless($product->is_raw_material, 404);
        $dated = (bool) $request->validate(['dated' => ['required', 'boolean']])['dated'];
        $result = $dates->set($dated ? [$product->id] : [], $dated ? [] : [$product->id], $request->user());

        return response()->json(['message' => match (true) {
            ! $dated => 'لن يُطلب تاريخ انتهاء هذه المادة بعد الآن.',
            $result['waiting'] !== [] => 'سيُطلب تاريخ انتهائها. اجردها الآن واكتب تاريخ الموجود منها.',
            default => 'سيُطلب تاريخ انتهاء هذه المادة.',
        }]);
    }
}
