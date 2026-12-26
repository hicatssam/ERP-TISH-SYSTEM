<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Services\Inventory\MaterialDatesService;
use App\Services\Inventory\StockEntryChanged;
use App\Services\Inventory\StockEntryService;
use App\Services\Inventory\TishUsableStockService;
use App\Support\StockUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** One page to write down what is on the shelf: first entry and later counts alike. */
class StockEntryController extends Controller
{
    public function create(Request $request, TishUsableStockService $stock): View
    {
        $locations = $this->locations($request);
        $location = $locations->firstWhere('id', $request->integer('location_id')) ?? $locations->first();
        abort_unless($location, 403);

        // Raw materials, and the products this branch sells straight from stock.
        $products = Product::query()->with('category')->where('is_active', true)
            ->where(fn ($query) => $query->where('is_raw_material', true)
                ->orWhereHas('inventories', fn ($stock) => $stock->where('location_id', $location->id)->where('quantity', '!=', 0)))
            ->get();
        $balances = $stock->inspectMany(
            $products->map(fn (Product $product): object => (object) [
                'location_id' => $location->id, 'product_id' => $product->id,
            ]),
            $location->id
        );
        // Dishes made to order have a counter, not a shelf. They are kept apart from what is counted.
        $dishes = RestaurantMenuItem::query()->where('location_id', $location->id)->where('is_active', true)
            ->where('inventory_mode', '!=', 'product')->pluck('product_id')->flip();
        $costs = DB::table('inventories')->where('location_id', $location->id)->pluck('unit_cost', 'product_id');

        return view('inventory.entry', [
            'locations' => $locations,
            'location' => $location,
            'canDate' => MaterialDatesService::allows($request->user()),
            'rows' => $products->map(function (Product $product) use ($balances, $costs, $dishes, $location): array {
                $balance = $balances[$location->id.':'.$product->id];

                return [
                    'id' => $product->id,
                    'name' => $product->name_ar ?: $product->name,
                    'sku' => (string) $product->sku,
                    'category' => $product->category?->name_ar ?: $product->category?->name ?: 'بدون فئة',
                    'unit' => StockUnit::label($product->unit),
                    'whole' => $product->unit === 'piece',
                    'quantity' => $balance['on_hand'],
                    'pending' => $balance['pending_pos_consumption'],
                    'cost' => (float) ($costs[$product->id] ?? 0),
                    'dish' => ! $product->is_raw_material && ! $balance['tracked'] && $dishes->has($product->id)
                        && (float) ($costs[$product->id] ?? 0) <= 0,
                    'expiry' => (bool) $product->tracks_expiry,
                    // Batches that do not match the balance, or have no date: this count puts them right.
                    'repair' => $balance['batch_mismatch'] || $balance['undated'] > 0,
                    'dated' => round($balance['batch_total'] - $balance['undated'], 3),
                ];
            })->sortBy([['category', 'asc'], ['name', 'asc']])->values(),
            'drafts' => DB::table('opening_stock_drafts')->where('created_by', $request->user()->id)
                ->where('status', 'draft')->where('location_id', $location->id)
                ->orderByDesc('updated_at')->limit(5)->get(['token', 'updated_at'])
                // The query builder gives the time as text; the page shows it in the restaurant's time.
                ->each(fn (object $draft) => $draft->updated_at = Carbon::parse($draft->updated_at)),
        ]);
    }

    public function store(Request $request, StockEntryService $entries): JsonResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.actual_quantity' => ['required', 'numeric', 'min:0', 'max:9999999', 'decimal:0,3'],
            'items.*.seen_quantity' => ['required', 'numeric'],
            'items.*.seen_pending' => ['required', 'numeric'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999', 'decimal:0,4'],
            'items.*.expiry_date' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ], [
            'items.*.actual_quantity.*' => 'اكتب كمية صحيحة، حتى 3 خانات عشرية.',
            'items.*.unit_cost.*' => 'اكتب تكلفة صحيحة، حتى 4 خانات عشرية.',
            'items.*.expiry_date.*' => 'تاريخ الانتهاء يجب أن يكون بعد اليوم.',
        ]);
        abort_unless($this->locations($request)->contains('id', (int) $data['location_id']), 403);

        try {
            $result = $entries->count((int) $data['location_id'], array_values($data['items']), $data['note'] ?? null, $request->user());
        } catch (StockEntryChanged $changed) {
            return response()->json(['message' => $changed->getMessage(), 'changed' => $changed->changed], 409);
        }

        $message = $result['changed'] === 0
            ? 'الكميات مطابقة لما في النظام، ولم يتغير شيء.'
            : "تم تحديث {$result['changed']} مادة."
                .($result['settled'] > 0 ? " وتمت تسوية {$result['settled']} من مبيعات الكاشير المعلّقة." : '');
        if ($result['unpriced'] > 0) {
            $message .= " {$result['unpriced']} مادة بلا سعر: لا تدخل في قيمة المخزون ولا تكلفة الأطباق حتى تكتب سعرها أو تستلمها من مورد.";
        }

        return response()->json(['message' => $message] + $result);
    }

    /** @return Collection<int, Location> */
    private function locations(Request $request): Collection
    {
        return $request->user()->isAdmin()
            ? Location::query()->active()->orderBy('id')->get()
            : collect([$request->user()->primaryLocation()])->filter()->values();
    }
}
