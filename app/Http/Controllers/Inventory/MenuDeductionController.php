<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Inventory\MenuDeductionService;
use App\Services\ModuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Which menu items take their ingredients from the stock, and which do not yet. */
class MenuDeductionController extends Controller
{
    public static function allows(?User $user): bool
    {
        $modules = app(ModuleService::class);

        return (bool) $user?->can('inventory.view') && $modules->isEnabled('restaurant') && $modules->isEnabled('recipes');
    }

    public function index(Request $request, MenuDeductionService $menu): View
    {
        abort_unless(self::allows($request->user()), 404);
        $locations = $this->locations($request);
        $location = $locations->firstWhere('id', $request->integer('location_id')) ?? $locations->first();
        abort_unless($location, 403);

        return view('inventory.menu', [
            'locations' => $locations,
            'location' => $location,
            'groups' => $menu->rows($location)->groupBy('state'),
            'days' => MenuDeductionService::DAYS,
        ]);
    }

    /** Sold as bought, like a bottle of water, or made from a recipe. */
    public function update(Request $request, RestaurantMenuItem $menuItem): RedirectResponse
    {
        abort_unless(self::allows($request->user()), 404);
        abort_unless($request->user()->can('restaurant_menu.manage')
            && $this->locations($request)->contains('id', $menuItem->location_id), 403);
        $mode = $request->validate(['mode' => ['required', 'in:auto,product']])['mode'];
        $before = $menuItem->inventory_mode;

        if ($before !== $mode) {
            $menuItem->update(['inventory_mode' => $mode]);
            ActivityLogger::log($request->user()->id, 'menu_item.stock_source_changed', 'inventory', 'restaurant_menu_items',
                $menuItem->id, ['inventory_mode' => $before], ['inventory_mode' => $mode], ['location_id' => $menuItem->location_id]);
        }

        return to_route('inventory.menu', ['location_id' => $menuItem->location_id])->with('success', $mode === 'product'
            ? "«{$menuItem->displayName()}» يُباع جاهزاً، ويُخصم من رصيده."
            : "«{$menuItem->displayName()}» يُخصم من وصفته.");
    }

    /** @return Collection<int, Location> */
    private function locations(Request $request): Collection
    {
        return $request->user()->isAdmin()
            ? Location::query()->active()->orderBy('id')->get()
            : collect([$request->user()->primaryLocation()])->filter()->values();
    }
}
