<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\MovementReason;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AdjustInventoryRequest;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Services\Inventory\StockEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        $this->stockEntry->writeOff(
            (int) $validated['location_id'],
            Product::query()->findOrFail($validated['product_id']),
            (float) $validated['quantity'],
            MovementReason::from($validated['reason']),
            $validated['note'] ?? null,
            $validated['token'],
            $user
        );

        return back()->with(
            'success',
            'تم إخراج الكمية من المخزون وتسجيلها في الحركات.'
        );
    }
}
