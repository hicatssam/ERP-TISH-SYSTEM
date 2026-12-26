<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\Inventory\DishRecipeService;
use App\Services\Inventory\MenuDeductionService;
use App\Services\Production\RecipeCostService;
use App\Support\StockUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Writing the recipe of a menu dish: its materials, in use as soon as it is saved. */
class DishRecipeController extends Controller
{
    /** Saving here also approves, so it needs both permissions. */
    public static function allows(?User $user): bool
    {
        return MenuDeductionController::allows($user) && $user->can('recipes.manage') && $user->can('recipes.approve');
    }

    public function edit(Request $request, RestaurantMenuItem $menuItem, DishRecipeService $dishes, RecipeCostService $costs): View
    {
        $this->authorizeDish($request, $menuItem);
        $product = $menuItem->product()->with(['activeVariants', 'locationProducts' => fn ($at) => $at->where('location_id', $menuItem->location_id)])->firstOrFail();
        $size = $product->activeVariants->firstWhere('id', $request->integer('size'));
        $recipe = $dishes->current($product->id, $size?->id);
        $copies = $dishes->toCopy($menuItem);
        $used = $copies->pluck('items')->flatten(1)->pluck('id')->concat($recipe?->items->pluck('ingredient_product_id') ?? [])->unique();
        $materials = Product::query()->where('id', '!=', $product->id)->where(fn ($query) => $query->whereIn('id', $used)
            ->orWhere(fn ($query) => $query->where('is_active', true)->where('is_raw_material', true)))->orderByRaw('COALESCE(name_ar, name)')->get();
        $sees = $request->user()->isAdmin() || $request->user()->can('recipes.cost.view');
        $prices = $sees ? $costs->currentUnitCosts($materials->pluck('id')->all(), (int) $menuItem->location_id) : [];

        return view('inventory.dish-recipe', [
            'dish' => $menuItem, 'product' => $product, 'size' => $size, 'recipe' => $recipe, 'copies' => $copies, 'sees' => $sees,
            'price' => (float) ($size?->selling_price ?? $product->locationProducts->first()?->local_selling_price ?? $product->base_selling_price),
            'items' => DishRecipeService::items($recipe),
            'materials' => $materials->map(fn (Product $material): array => ['id' => $material->id, 'name' => $material->name_ar ?: $material->name,
                'code' => strtolower((string) $material->unit), 'unit' => StockUnit::label($material->unit), 'cost' => $prices[$material->id]['unit_cost'] ?? 0,
                'stopped' => ! $material->is_active])->values(),
        ]);
    }

    public function update(Request $request, RestaurantMenuItem $menuItem, DishRecipeService $dishes, MenuDeductionService $menu): RedirectResponse
    {
        $this->authorizeDish($request, $menuItem);
        $data = $request->validate([
            'size' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $menuItem->product_id)->where('is_active', true)],
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.ingredient_product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:9999'],
            'items.*.expected_waste_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], ['items.required' => 'أضف مادة واحدة على الأقل.', 'items.*.quantity.*' => 'اكتب كمية كل مادة.',
            'items.*.ingredient_product_id.distinct' => 'في مادة مكررة. خلّيها سطر واحد.', 'items.*.ingredient_product_id.*' => 'في الوصفة مادة موقوفة. احذفها أو فعّلها.']);
        $still = $dishes->save($menuItem, isset($data['size']) ? (int) $data['size'] : null, array_values($data['items']), $request->user());

        $left = $menu->rows($menuItem->location()->firstOrFail())->filter(fn (array $row): bool => $row['state'] === MenuDeductionService::FIX && ! $row['can_switch'] && $row['id'] !== $menuItem->id);
        $message = "تم حفظ وصفة «{$menuItem->displayName()}»، ومن الآن تُخصم موادها.".($left->isNotEmpty() ? " باقي {$left->count()} صنف بلا وصفة." : ' كل أصناف المنيو جاهزة.');

        return ($request->boolean('next') && $left->isNotEmpty() ? to_route('inventory.menu.recipe', $left->first()['id']) : to_route('inventory.menu', ['location_id' => $menuItem->location_id]))
            ->with('success', $message)->with('warning', $still);
    }

    private function authorizeDish(Request $request, RestaurantMenuItem $dish): void
    {
        abort_unless(self::allows($request->user()), 403);
        abort_unless($request->user()->isAdmin() || (int) $request->user()->primaryLocation()?->id === (int) $dish->location_id, 403);
    }
}
