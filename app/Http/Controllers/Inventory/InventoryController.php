<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\MovementReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustInventoryRequest;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\MaterialDatesService;
use App\Services\Inventory\StockEntryService;
use App\Services\Inventory\TishCurrentStockService;
use App\Services\Procurement\PurchasePriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly StockEntryService $stockEntry
    ) {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();

        $this->authorize('viewAny', Inventory::class);

        $locations = $this->locations($user);

        if ($user->isAdmin()) {
            // With a single branch there is nothing to choose, so its name is not repeated on every row.
            $locationId = $request->filled('location_id')
                ? $request->integer('location_id')
                : ($locations->count() === 1 && ! $this->stockOutside($locations->first()) ? $locations->first()->id : null);
        } else {
            $locationId = $user->primaryLocation()?->id;
        }

        abort_unless($user->isAdmin() || $locationId, 403);

        $location = $locationId
            ? Location::query()->findOrFail($locationId)
            : null;

        $showAllLocations =
            $user->isAdmin()
            && $location === null;


        // TISH-CURRENT-STOCK-V18

        $dashboard = app(TishCurrentStockService::class)->build(
            $request,
            $location ? (int)$location->id : null,
            $showAllLocations
        );

        return view('inventory.index',array_merge(
            compact(
                'locations',
                'location',
                'showAllLocations'
            ),
            $dashboard
        ));
    }

    public function show(Location $location): RedirectResponse
    {
        $user = Auth::user();

        $this->authorize(
            'viewAny',
            Inventory::class
        );

        abort_unless(
            $user->isAdmin()
            || $location->id === $user->primaryLocation()?->id,
            403
        );

        // The old per-branch page never had a view; the current stock page shows it.
        return redirect()->route('inventory.index', ['location_id' => $location->id]);
    }

    /** Everything about one material: what is left, how long it lasts and what happened to it. */
    public function item(Request $request, Product $product, TishCurrentStockService $stock, PurchasePriceService $prices): View
    {
        $location = $this->chosenLocation($request);
        $row = $stock->items($location->id, false, $product->id)->first();
        abort_unless($row, 404);

        return view('inventory.item', [
            'row' => $row,
            'location' => $location,
            'tracksExpiry' => (bool) $product->tracks_expiry,
            'pack' => $product->pack(),
            'prices' => $prices->purchases([$product->id])->first()?->take(5) ?? collect(),
            'batches' => InventoryBatch::query()->where('location_id', $location->id)->where('product_id', $product->id)
                ->where('available_quantity', '>', 0)->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->get(),
            'movements' => StockMovement::query()->with('creator')->where('location_id', $location->id)
                ->where('product_id', $product->id)->latest('created_at')->latest('id')->limit(10)->get(),
            'can' => [
                'count' => $request->user()->can('inventory.count'),
                'write_off' => $product->is_raw_material && $request->user()->can('adjust', Inventory::class) && $row['on_hand'] > 0,
                'minimum' => $this->maySetMinimum($request->user()),
                'set_up' => $product->is_raw_material && MaterialDatesService::allows($request->user()),
            ],
        ]);
    }

    /** The quantity below which a material counts as low. It changes no stock. */
    public function minimum(Request $request, Product $product): JsonResponse
    {
        abort_unless($this->maySetMinimum($request->user()), 403);
        $location = $this->chosenLocation($request);
        $data = $request->validate(
            ['minimum' => ['required', 'numeric', 'min:0', 'max:999999', 'decimal:0,3']],
            ['minimum.*' => 'اكتب كمية صحيحة، حتى 3 خانات عشرية.']
        );
        abort_unless($product->is_raw_material || Inventory::query()->where('location_id', $location->id)
            ->where('product_id', $product->id)->exists(), 404);

        LocationProduct::query()->updateOrCreate(
            ['location_id' => $location->id, 'product_id' => $product->id],
            ['minimum_stock_level' => $data['minimum']]
        );

        return response()->json(['message' => (float) $data['minimum'] > 0 ? 'تم حفظ حد التنبيه.' : 'أُلغي حد التنبيه.']);
    }

    public function shopping(Request $request, TishCurrentStockService $stock): View
    {
        $location = $this->chosenLocation($request);
        // What the kitchen makes itself is not bought.
        $made = PreparedMaterialController::allows($request->user()) ? PreparedMaterialController::recipes()->pluck('product_id')->all() : [];
        $rows = $stock->shoppingList($location->id);

        return view('inventory.shopping', [
            'location' => $location,
            'locations' => $this->locations($request->user()),
            'rows' => $rows->whereNotIn('product_id', $made)->values(),
            'toMake' => $rows->whereIn('product_id', $made)->values(),
        ]);
    }

    /** @return Collection<int, Location> */
    private function locations(User $user): Collection
    {
        return $user->isAdmin()
            ? Location::query()->active()->orderBy('name')->get()
            : collect([$user->primaryLocation()])->filter()->values();
    }

    private function chosenLocation(Request $request): Location
    {
        $locations = $this->locations($request->user());
        $location = $request->filled('location_id')
            ? $locations->firstWhere('id', $request->integer('location_id'))
            : $locations->first();
        abort_unless($location, 403);

        return $location;
    }

    private function stockOutside(Location $location): bool
    {
        return Inventory::query()->where('location_id', '!=', $location->id)
            ->where(fn ($query) => $query->where('quantity', '!=', 0)->orWhere('reserved_quantity', '!=', 0))->exists();
    }

    /** The same permission the product page asks for. */
    private function maySetMinimum(User $user): bool
    {
        return $user->isAdmin() || $user->can('products.update');
    }

    public function adjust(
        AdjustInventoryRequest $request
    ): RedirectResponse|JsonResponse {
        $this->authorize(
            'adjust',
            Inventory::class
        );

        $validated = $request->validated();
        $user = $request->user();

        abort_unless(
            $user->isAdmin()
            || (int) $validated['location_id']
                === $user->primaryLocation()?->id,
            403
        );

        $this->stockEntry->writeOff(
            (int) $validated['location_id'],
            Product::query()->findOrFail($validated['product_id']),
            (float) $validated['quantity'],
            MovementReason::from($validated['reason']),
            $validated['note'] ?? null,
            $validated['token'],
            $user
        );

        $message = 'تم إخراج الكمية من المخزون وتسجيلها في الحركات.';

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('success', $message);
    }
}
