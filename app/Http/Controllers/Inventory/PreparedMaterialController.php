<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Inventory\DishRecipeService;
use App\Services\ModuleService;
use App\Services\Production\ProductionOrderService;
use App\Services\Production\RecipeService;
use App\Support\SmartNumber;
use App\Support\StockUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** What the kitchen makes itself, a sauce or a dough: its mix, and one button when a batch of it is made. */
class PreparedMaterialController extends Controller
{
    /** The one button is every step of a production order, so it asks for the permission of each. */
    public static function allows(?User $user): bool
    {
        $modules = app(ModuleService::class);

        return $user && $user->can('inventory.view') && $modules->isEnabled('recipes') && $modules->isEnabled('production')
            && collect(['create', 'release', 'start', 'complete'])->every(fn (string $step): bool => $user->can("production.{$step}"))
            && (! $modules->isEnabled('quality_control') || $user->can('quality_control.decide'));
    }

    private static function writes(User $user): bool
    {
        return $user->can('recipes.manage') && $user->can('recipes.approve');
    }

    public function index(Request $request): View
    {
        abort_unless(self::allows($request->user()), 403);
        $locations = $this->locations($request->user());
        $location = $this->location($request);
        $recipes = self::recipes()->with(['product', 'items.ingredient'])->get()->unique('product_id');
        $stock = Inventory::query()->where('location_id', $location->id)->whereIn('product_id', $recipes->pluck('product_id')->concat($recipes->flatMap->items->pluck('ingredient_product_id'))->unique())
            ->get()->keyBy('product_id');
        $name = fn (?Product $product): string => (string) ($product?->name_ar ?: $product?->name);

        return view('inventory.prepared', [
            'location' => $location, 'locations' => $locations, 'writes' => self::writes($request->user()), 'token' => bin2hex(random_bytes(12)),
            'rows' => $recipes->map(fn (Recipe $recipe): array => ['id' => $recipe->product_id, 'name' => $name($recipe->product), 'code' => strtolower((string) $recipe->product->unit),
                'unit' => StockUnit::label($recipe->product->unit), 'yield' => (float) $recipe->yield_quantity, 'quantity' => (float) ($stock->get($recipe->product_id)?->quantity ?? 0),
                'items' => $recipe->items->map(fn ($item): array => ['name' => $name($item->ingredient), 'unit' => StockUnit::label($item->ingredient?->unit),
                    'need' => (float) $item->grossQuantity(1), 'free' => $this->free($stock->get($item->ingredient_product_id))])->values()])->sortBy('name')->values(),
            'others' => self::writes($request->user()) ? Product::query()->where('is_active', true)->where('is_raw_material', true)->whereNotIn('id', $recipes->pluck('product_id'))
                ->orderByRaw('COALESCE(name_ar, name)')->get(['id', 'name', 'name_ar']) : collect(),
            'made' => ProductionOrder::query()->with(['product', 'creator'])->where('location_id', $location->id)->where('status', 'completed')
                ->whereHas('product', fn ($query) => $query->where('is_raw_material', true))->latest('id')->limit(15)->get(),
        ]);
    }

    public function store(Request $request, ProductionOrderService $production): RedirectResponse
    {
        abort_unless(self::allows($request->user()), 403);
        $data = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['required', 'numeric', 'min:0.001', 'max:9999'], 'token' => ['required', 'string', 'max:64']],
            ['quantity.*' => 'اكتب الكمية التي تم تحضيرها.']);
        $location = $this->location($request);
        $recipe = self::recipes()->with(['product', 'items.ingredient'])->where('product_id', $data['product_id'])->firstOrFail();
        $quantity = round((float) $data['quantity'], 3);
        $this->assertEnough($recipe, $location->id, $quantity);

        // A second press of the same button is the same batch.
        $key = "stock-prepared:{$request->user()->id}:{$data['token']}";
        if (! Cache::add($key, true, now()->addDay())) {
            return to_route('inventory.prepared', ['location_id' => $location->id])->with('success', 'هذا التحضير مسجّل.');
        }
        try {
            $production->make($recipe, $location->id, $quantity, $request->user());
        } catch (Throwable $error) {
            Cache::forget($key);
            throw $error;
        }

        return to_route('inventory.prepared', ['location_id' => $location->id])->with('success', 'أُضيف '.SmartNumber::format($quantity, 3).' '.StockUnit::label($recipe->product->unit)
            .' «'.($recipe->product->name_ar ?: $recipe->product->name).'» إلى المخزون، وخُصمت موادها.');
    }

    public function edit(Request $request, Product $product, DishRecipeService $dishes): View
    {
        $location = $this->authorizeRecipe($request, $product);
        $recipe = $dishes->current($product->id, null);
        $copies = $dishes->toCopy($product->id, $location->id, true);
        $used = $copies->pluck('items')->flatten(1)->pluck('id')->concat($recipe?->items->pluck('ingredient_product_id') ?? [])->unique();
        $sees = $request->user()->isAdmin() || $request->user()->can('recipes.cost.view');

        return view('inventory.dish-recipe', ['dish' => null, 'product' => $product, 'size' => null, 'copies' => $copies, 'sees' => $sees, 'price' => 0, 'location' => $location,
            'items' => DishRecipeService::items($recipe, true), 'materials' => $dishes->materials($product->id, $location->id, $used, $sees),
            'yield' => $recipe ? (float) $recipe->yield_quantity : null, 'unit' => StockUnit::label($product->unit)]);
    }

    public function update(Request $request, Product $product, RecipeService $recipes): RedirectResponse
    {
        $location = $this->authorizeRecipe($request, $product);
        $data = $request->validate(['yield' => ['required', 'numeric', 'min:0.001', 'max:9999']] + DishRecipeService::rules(),
            ['yield.*' => 'اكتب الكمية الناتجة عن الخلطة.'] + DishRecipeService::messages());
        DB::transaction(fn () => $recipes->approve($recipes->create(['product_id' => $product->id, 'name' => $product->name_ar ?: $product->name,
            'yield_quantity' => $data['yield'], 'items' => array_values($data['items'])], $request->user()), $request->user()));

        return to_route('inventory.prepared', ['location_id' => $location->id])->with('success', 'تم حفظ خلطة «'.($product->name_ar ?: $product->name).'».');
    }

    /** The mixes in use, the newest first. */
    public static function recipes(): Builder
    {
        return Recipe::query()->approved()->active()->whereNull('product_variant_id')->has('items')->where('yield_quantity', '>', 0)
            ->whereHas('product', fn ($query) => $query->where('is_raw_material', true)->where('is_active', true))->orderByDesc('version');
    }

    /** Names everything that is short at once, with how much. */
    private function assertEnough(Recipe $recipe, int $locationId, float $quantity): void
    {
        $stock = Inventory::query()->where('location_id', $locationId)->whereIn('product_id', $recipe->items->pluck('ingredient_product_id'))->get()->keyBy('product_id');
        $short = $recipe->items->map(function ($item) use ($recipe, $quantity, $stock): ?string {
            $need = round($item->grossQuantity($quantity / (float) $recipe->yield_quantity), 3);
            $free = $this->free($stock->get($item->ingredient_product_id));
            $name = $item->ingredient?->name_ar ?: $item->ingredient?->name;

            return $need <= 0 ? "{$name}: الكمية أصغر من أن تُخصم" : ($need > $free
                ? "{$name}: المطلوب ".SmartNumber::format($need, 3).' والموجود '.SmartNumber::format($free, 3).' '.StockUnit::label($item->ingredient?->unit) : null);
        })->filter();
        if ($short->isNotEmpty()) {
            throw ValidationException::withMessages(['quantity' => 'لم يُسجَّل شيء. '.$short->implode('، ').'. عدّ المادة أو استلمها بالنظام أولاً.']);
        }
    }

    private function free(?Inventory $row): float
    {
        return round(max(0, (float) $row?->quantity - (float) $row?->reserved_quantity), 3);
    }

    private function authorizeRecipe(Request $request, Product $product): Location
    {
        abort_unless(self::allows($request->user()) && self::writes($request->user()), 403);
        abort_unless($product->is_raw_material && $product->is_active, 404);

        return $this->location($request);
    }

    private function location(Request $request): Location
    {
        $locations = $this->locations($request->user());
        $location = $request->filled('location_id') ? $locations->firstWhere('id', $request->integer('location_id')) : $locations->first();
        abort_unless($location, 403);

        return $location;
    }

    /** @return Collection<int, Location> */
    private function locations(User $user): Collection
    {
        return $user->isAdmin() ? Location::query()->active()->orderBy('name')->get() : collect([$user->primaryLocation()])->filter()->values();
    }
}
