<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustInventoryRequest;
use App\Models\Inventory;
use App\Models\Location;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryService $inventoryService
    ) {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();

        $this->authorize('viewAny', Inventory::class);

        $locations = $user->isAdmin()
            ? Location::query()
                ->active()
                ->orderBy('name')
                ->get()
            : collect([$user->primaryLocation()])->filter();

        if ($user->isAdmin()) {
            $locationId = $request->filled('location_id')
                ? $request->integer('location_id')
                : null;
        } else {
            $locationId = $user->primaryLocation()?->id;
        }

        abort_unless(
            $user->isAdmin()
            || (
                $locationId
                && $locationId === $user->primaryLocation()?->id
            ),
            403
        );

        $location = $locationId
            ? Location::query()->findOrFail($locationId)
            : null;

        $showAllLocations =
            $user->isAdmin()
            && $location === null;


        // TISH-CURRENT-STOCK-V18

        $dashboard = app(
            \App\Services\Inventory\TishCurrentStockService::class
        )->build(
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

    public function show(Location $location): View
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

        return view(
            'inventory.show',
            [
                'location' => $location,
                'inventories' =>
                    Inventory::query()
                        ->whereHas('product', fn ($q) => $q->where('is_raw_material', true))
                        ->with([
                            'product.category',
                            'product.locationProducts'
                                => fn ($query) =>
                                    $query->where(
                                        'location_id',
                                        $location->id
                                    ),
                        ])
                        ->where(
                            'location_id',
                            $location->id
                        )
                        ->paginate(30),
            ]
        );
    }

    public function adjust(
        AdjustInventoryRequest $request
    ): RedirectResponse {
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

        $this->inventoryService->adjust(
            locationId:
                (int) $validated['location_id'],
            productId:
                (int) $validated['product_id'],
            quantity:
                (float) $validated['quantity'],
            reason:
                $validated['reason'],
            userId:
                $user->id,
            referenceType:
                'manual_inventory_adjustments',
            referenceId:
                null,
            note:
                $validated['note'] ?? null,
        );

        return back()->with(
            'success',
            'تم تعديل المخزون وتوثيق الحركة في السجل.'
        );
    }
}
