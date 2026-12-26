<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Inventory\MenuDeductionService;
use App\Services\Inventory\RecipeUsageService;
use App\Services\ModuleService;
use App\Services\Reports\DaySummaryService;
use App\Support\BusinessTime;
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

        $rows = $menu->rows($location);
        $costs = $request->user()->isAdmin() || $request->user()->can('recipes.cost.view');

        return view('inventory.menu', [
            'costs' => $costs,
            'locations' => $locations,
            'location' => $location,
            'groups' => ($costs ? $menu->withCosts($rows, $location) : $rows)->groupBy('state'),
            'days' => MenuDeductionService::DAYS,
        ]);
    }

    /** What the sales of some days should have used, beside what the stock really lost. */
    public function usage(Request $request, RecipeUsageService $usage, DaySummaryService $days): View
    {
        abort_unless(self::allows($request->user()), 404);
        $data = $request->validate(['date_from' => ['nullable', 'date_format:Y-m-d'], 'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from']]);
        $locations = $this->locations($request);
        $location = $locations->firstWhere('id', $request->integer('location_id')) ?? $locations->first();
        abort_unless($location, 403);
        $from = $data['date_from'] ?? BusinessTime::now()->startOfMonth()->toDateString();
        $to = $data['date_to'] ?? max($from, BusinessTime::today());
        $counted = $days->countDifferences($location->id, [BusinessTime::dayBounds($from)[0], BusinessTime::dayBounds($to)[1]]);

        return view('inventory.usage', [
            'locations' => $locations, 'location' => $location, 'from' => $from, 'to' => $to, 'counted' => $counted,
            'costs' => $request->user()->isAdmin() || $request->user()->can('recipes.cost.view'),
        ] + $usage->forPeriod($location->id, $from, $to));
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
