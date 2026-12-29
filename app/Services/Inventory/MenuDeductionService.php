<?php

namespace App\Services\Inventory;

use App\Enums\RecipeStatus;
use App\Models\Location;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Services\Production\RecipeCostService;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use App\Support\TishPosNegativeStock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What each menu item takes from the stock when it is sold.
 *
 * The answer comes from the rules the sale itself uses, so this page and the
 * cashier can never disagree. An item without a usable recipe is still sold, but
 * only its own counter goes down and its ingredients stay as they were.
 */
class MenuDeductionService
{
    public const DAYS = 30;

    /** Takes its ingredients; sold as bought; or needs someone to put it right. */
    public const READY = 'ready';
    public const AS_IS = 'as_is';
    public const FIX = 'fix';

    public function __construct(private readonly RestaurantOrderInventoryService $engine, private readonly RecipeCostService $costs)
    {
    }

    /**
     * What each row costs to make now beside what it sells for, one line for each size.
     *
     * @return Collection<int, array<string, mixed>> the rows, each with 'costs'
     */
    public function withCosts(Collection $rows, Location $location): Collection
    {
        $products = Product::query()->with(['locationProducts' => fn ($at) => $at->where('location_id', $location->id)])
            ->whereIn('id', $rows->pluck('product_id'))->get()->keyBy('id');

        return $rows->map(function (array $row) use ($products, $location): array {
            $product = $products[$row['product_id']];
            $price = (float) ($product->locationProducts->first()?->local_selling_price ?? $product->base_selling_price);
            $made = array_map(function (array $one) use ($location, $price): array {
                $estimate = $this->costs->estimate($one['recipe'], $location->id, 1);

                return $this->costLine($one['variant']?->displayName(), (float) ($one['variant']?->selling_price ?? $price),
                    (float) $estimate['unit_material_cost'], $estimate['missing_costs']);
            }, $row['recipes']);
            if ($row['state'] === self::AS_IS) {
                $cost = $this->costs->currentUnitCost($row['product_id'], $location->id)['unit_cost'];
                $made = [$this->costLine(null, $price, $cost, $cost > 0 ? [] : ['سعر شرائه'])];
            }

            return ['costs' => $made] + $row;
        });
    }

    /** @return array{size:?string, price:float, cost:?float, share:?int, missing:array<int, string>} share: how much of the price the materials take */
    private function costLine(?string $size, float $price, float $cost, array $missing): array
    {
        return ['size' => $size, 'price' => $price, 'cost' => $missing === [] ? round($cost, 2) : null,
            'share' => $missing === [] && $price > 0 ? (int) round($cost / $price * 100) : null, 'missing' => $missing];
    }

    /** @return Collection<int, array<string, mixed>> those that need work first, the most sold on top */
    public function rows(Location $location): Collection
    {
        $items = RestaurantMenuItem::query()->with('product.activeVariants')
            ->where('location_id', $location->id)->where('is_active', true)->whereNull('menu_archived_at')
            ->whereHas('product', fn ($product) => $product->where('is_active', true)->where('is_raw_material', false))
            ->get();
        $recipes = Recipe::withTrashed()->with('items.ingredient')->whereIn('product_id', $items->pluck('product_id'))
            ->orderByDesc('version')->get()->groupBy('product_id');
        $lines = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.location_id', $location->id)->whereNull('o.deleted_at')->whereNotIn('o.status', ['draft', 'cancelled'])
            ->where('o.created_at', '>=', now()->subDays(self::DAYS))->groupBy('i.product_id')
            ->selectRaw('i.product_id, SUM(i.quantity) as quantity');
        $sold = (clone $lines)->pluck('quantity', 'product_id');
        // Of those, the lines that took the item itself instead of its ingredients.
        $missed = $lines->whereExists(fn ($query) => $query->from('order_inventory_consumptions as c')
            ->whereColumn('c.order_item_id', 'i.id')->whereColumn('c.stock_product_id', 'i.product_id')
            ->where('c.source', 'product')->whereNull('c.restored_at'))->pluck('quantity', 'product_id');

        return $items->map(function (RestaurantMenuItem $item) use ($recipes, $sold, $missed): array {
            $answer = $this->inspect($item, $recipes->get($item->product_id, collect()));

            return $answer + [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->displayName(),
                'sold' => (float) ($sold[$item->product_id] ?? 0),
                'missed' => $answer['state'] === self::AS_IS ? 0.0 : (float) ($missed[$item->product_id] ?? 0),
            ];
        })->sortBy([
            fn (array $a, array $b): int => ($b['state'] === self::FIX) <=> ($a['state'] === self::FIX),
            fn (array $a, array $b): int => $b['missed'] <=> $a['missed'],
            fn (array $a, array $b): int => $b['sold'] <=> $a['sold'],
            ['name', 'asc'],
        ])->values();
    }

    /**
     * @param Collection<int, Recipe> $recipes every recipe of the product, newest first, deleted ones included
     * @return array{state:string, reason:?string, recipe_id:?int, can_switch:bool, recipes:array<int, array{variant:mixed, recipe:Recipe}>}
     */
    private function inspect(RestaurantMenuItem $item, Collection $recipes): array
    {
        $product = $item->product;
        $mode = $item->inventory_mode ?: 'auto';
        $variants = $product->activeVariants->isEmpty() ? collect([null]) : $product->activeVariants;
        $ready = [];

        foreach ($variants as $variant) {
            $checked = $mode === 'product' ? 'auto' : $mode;
            [$recipe, $reason, $recipeId] = $this->usable($product, $variant?->id, $checked, (int) $item->location_id, $recipes);

            if ($mode === 'product') {
                // Someone chose to sell it as bought. A ready recipe says otherwise.
                return $recipe
                    ? $this->answer(self::FIX, 'وصفته جاهزة، لكنه مضبوط على البيع من رصيده', $recipe->id, true)
                    : $this->answer(self::AS_IS);
            }
            if (! $recipe) {
                return $this->answer(self::FIX, ($variant ? $variant->displayName().': ' : '').$reason, $recipeId);
            }
            $ready[] = ['variant' => $variant, 'recipe' => $recipe];
        }

        return ['recipes' => $ready] + $this->answer(self::READY, null, $ready[0]['recipe']->id);
    }

    /** @return array{0:?Recipe, 1:?string, 2:?int} the recipe a sale would use, or why it would not */
    private function usable(Product $product, ?int $variantId, string $mode, int $locationId, Collection $recipes): array
    {
        $recipe = null;

        try {
            $recipe = $this->engine->recipeForInventoryMode($product->id, $variantId, $mode, $product->name_ar ?: $product->name);
        } catch (ValidationException) {
            // The reason is worked out below, in words that say what to do.
        }

        if ($recipe && ! TishPosNegativeStock::temporaryProductMode($product, $locationId, $variantId, $mode, 1)) {
            return [$recipe, null, null];
        }

        $mine = $recipes->filter(fn (Recipe $one): bool => in_array($one->product_variant_id, [null, $variantId], true));
        $kept = $mine->reject->trashed();
        $live = $recipe ?? $kept->first(fn (Recipe $one): bool => $one->is_active && $one->status === RecipeStatus::Approved);
        $draft = $kept->first(fn (Recipe $one): bool => $one->status === RecipeStatus::Draft);

        if ($live) {
            return [null, $this->fault($live), $draft?->id ?? $live->id];
        }
        if ($draft) {
            return [null, $draft->items->isEmpty() ? 'وصفته مسودة بلا مكوّنات' : 'وصفته مكتوبة، وتنتظر الاعتماد', $draft->id];
        }

        return $kept->isNotEmpty()
            ? [null, 'وصفته مؤرشفة', $kept->first()->id]
            : [null, $mine->isNotEmpty() ? 'وصفته محذوفة' : 'لا توجد له وصفة', null];
    }

    private function fault(Recipe $recipe): string
    {
        $items = $recipe->items;
        $gone = $items->first(fn ($item): bool => ! $item->ingredient || ! $item->ingredient->is_active);

        return match (true) {
            $items->isEmpty() => 'وصفته بلا مكوّنات',
            (float) $recipe->yield_quantity <= 0 => 'ناتج الوصفة غير صحيح',
            $gone !== null => 'توجد في وصفته مادة موقوفة: '.($gone->ingredient?->name_ar ?: $gone->ingredient?->name ?: 'محذوفة'),
            default => 'كميات وصفته صفر',
        };
    }

    /** @return array{state:string, reason:?string, recipe_id:?int, can_switch:bool, recipes:array} */
    private function answer(string $state, ?string $reason = null, ?int $recipeId = null, bool $canSwitch = false): array
    {
        return ['state' => $state, 'reason' => $reason, 'recipe_id' => $recipeId, 'can_switch' => $canSwitch, 'recipes' => []];
    }
}
