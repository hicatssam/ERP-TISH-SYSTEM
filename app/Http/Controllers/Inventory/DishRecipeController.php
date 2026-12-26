<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\Inventory\DishRecipeService;
use App\Services\Inventory\MenuDeductionService;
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

    public function edit(Request $request, RestaurantMenuItem $menuItem, DishRecipeService $dishes): View
    {
        $this->authorizeDish($request, $menuItem);
        $product = $menuItem->product()->with(['activeVariants', 'locationProducts' => fn ($at) => $at->where('location_id', $menuItem->location_id)])->firstOrFail();
        $size = $product->activeVariants->firstWhere('id', $request->integer('size'));
        $recipe = $dishes->current($product->id, $size?->id);
        $copies = $dishes->toCopy($product->id, (int) $menuItem->location_id);
        $used = $copies->pluck('items')->flatten(1)->pluck('id')->concat($recipe?->items->pluck('ingredient_product_id') ?? [])->unique();
        $sees = $request->user()->isAdmin() || $request->user()->can('recipes.cost.view');

        return view('inventory.dish-recipe', [
            'dish' => $menuItem, 'product' => $product, 'size' => $size, 'copies' => $copies, 'sees' => $sees,
            'price' => (float) ($size?->selling_price ?? $product->locationProducts->first()?->local_selling_price ?? $product->base_selling_price),
            'items' => DishRecipeService::items($recipe),
            'materials' => $dishes->materials($product->id, (int) $menuItem->location_id, $used, $sees),
        ]);
    }

    public function update(Request $request, RestaurantMenuItem $menuItem, DishRecipeService $dishes, MenuDeductionService $menu): RedirectResponse
    {
        $this->authorizeDish($request, $menuItem);
        $data = $request->validate([
            'size' => ['nullable', 'integer', Rule::exists('product_variants', 'id')->where('product_id', $menuItem->product_id)->where('is_active', true)],
        ] + DishRecipeService::rules(), DishRecipeService::messages());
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
