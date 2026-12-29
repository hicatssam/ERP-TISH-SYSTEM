<?php

namespace App\Services\Inventory;

use App\Enums\RestaurantServiceType;
use App\Models\Modifier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Production\RecipeCostService;
use App\Services\Production\RecipeService;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use App\Support\StockUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The recipe of a dish in one step: written, in use, and proven not to stop a sale. */
class DishRecipeService
{
    public function __construct(
        private readonly RecipeService $recipes,
        private readonly RestaurantOrderInventoryService $engine,
        private readonly RecipeCostService $costs,
    ) {
    }

    /** The recipe to start from: the one in use for this size, else what was last written for it. */
    public function current(int $productId, ?int $variantId): ?Recipe
    {
        return Recipe::query()->with('items.ingredient')->where('product_id', $productId)->has('items')
            ->where(fn ($query) => $query->where('product_variant_id', $variantId)->orWhereNull('product_variant_id'))
            ->orderByRaw('CASE WHEN product_variant_id IS NULL THEN 1 ELSE 0 END')->orderByDesc('is_active')->orderByDesc('version')->first();
    }

    /**
     * @param array<int, array{ingredient_product_id:int, quantity:float, expected_waste_percent:?float}> $items for one dish
     * @return ?string what stopped a sale of it before, and still does
     */
    public function save(RestaurantMenuItem $dish, ?int $variantId, array $items, User $user): ?string
    {
        return DB::transaction(function () use ($dish, $variantId, $items, $user): ?string {
            // What already stops a sale is not the fault of this recipe.
            $before = array_filter($this->faults($dish, $variantId), fn (string $key): bool => ! str_ends_with($key, ':itself'), ARRAY_FILTER_USE_KEY);
            $recipe = $this->recipes->approve($this->recipes->create([
                'product_id' => $dish->product_id, 'product_variant_id' => $variantId, 'name' => $dish->displayName(), 'yield_quantity' => 1, 'items' => $items,
            ], $user), $user);
            if ($dish->inventory_mode === 'product') {
                $dish->update(['inventory_mode' => 'auto']);
                ActivityLogger::log($user->id, 'menu_item.stock_source_changed', 'inventory', 'restaurant_menu_items', $dish->id,
                    ['inventory_mode' => 'product'], ['inventory_mode' => 'auto'], ['location_id' => $dish->location_id, 'recipe_id' => $recipe->id]);
            }
            $after = $this->faults($dish, $variantId);
            if ($new = array_diff_key($after, $before)) {
                throw ValidationException::withMessages(['items' => reset($new)]);
            }

            return $after === [] ? null : reset($after);
        });
    }

    /**
     * Sells the dish on paper, each way of serving and with each of its options.
     *
     * @return array<string, string> what stopped a sale, or sold the dish itself instead of its ingredients
     */
    private function faults(RestaurantMenuItem $dish, ?int $variantId): array
    {
        $product = Product::query()->findOrFail($dish->product_id);
        $variant = $variantId ? ProductVariant::query()->find($variantId) : null;
        $groups = $product->modifierGroupLinks()->where('is_active', true)
            ->where(fn ($link) => $link->whereNull('product_variant_id')->when($variantId, fn ($link) => $link->orWhere('product_variant_id', $variantId)))->pluck('modifier_group_id');
        $options = Modifier::query()->with('ingredientAdjustments')->where('is_active', true)->whereIn('modifier_group_id', $groups)->has('ingredientAdjustments')->get();
        $faults = [];

        foreach ([RestaurantServiceType::DineIn, RestaurantServiceType::Takeaway, RestaurantServiceType::Outdoor, RestaurantServiceType::Delivery] as $service) {
            foreach (collect([null])->concat($options) as $option) {
                $line = (new OrderItem())->forceFill(['product_id' => $product->id, 'product_variant_id' => $variantId, 'quantity' => 1, 'product_name' => $dish->displayName()]);
                $line->setRelation('product', $product)->setRelation('productVariant', $variant);
                $line->setRelation('modifiers', $option ? collect([(new OrderItemModifier())
                    ->forceFill(['modifier_id' => $option->id, 'quantity' => $option->allow_quantity ? max(1, (int) $option->max_quantity) : 1, 'modifier_name_snapshot' => $option->name_ar ?: $option->name])->setRelation('modifier', $option)]) : collect());
                $order = (new Order())->forceFill(['location_id' => $dish->location_id, 'order_source' => 'restaurant_pos', 'restaurant_service_type' => $service->value]);
                $key = $service->value.':'.$option?->id;
                try {
                    if (collect($this->engine->planFor($order->setRelation('items', collect([$line]))))->contains('source', 'product')) {
                        $faults["{$key}:itself"] = 'توجد في الوصفة مادة موقوفة، أو كميتها أصغر من أن تُخصم.';
                    }
                } catch (ValidationException $error) {
                    $faults[$key] = (string) collect($error->errors())->flatten()->first();
                }
            }
        }

        return $faults;
    }

    /**
     * The dishes, or the prepared materials, whose recipe can be copied, one that left the menu too: what replaced it is made much the same.
     *
     * @return Collection<int, array{id:int, name:string, items:array<int, array{id:int, quantity:float, waste:float}>}>
     */
    public function toCopy(int $productId, int $locationId, bool $prepared = false): Collection
    {
        $names = RestaurantMenuItem::query()->with('product')->where('location_id', $locationId)->get()->keyBy('product_id');

        return Recipe::query()->with(['items', 'product'])->approved()->active()->has('items')->where('yield_quantity', '>', 0)->where('product_id', '!=', $productId)
            ->whereHas('product', fn ($query) => $query->where('is_raw_material', $prepared))->orderBy('product_variant_id')->get()->unique('product_id')
            ->map(fn (Recipe $recipe): array => ['id' => $recipe->id, 'items' => self::items($recipe),
                'name' => $names->get($recipe->product_id)?->displayName() ?? ($recipe->product->name_ar ?: $recipe->product->name)])
            ->sortBy('name')->values();
    }

    /** The materials a recipe may hold, with what each costs if that may be seen. */
    public function materials(int $exceptId, int $locationId, Collection $used, bool $sees): Collection
    {
        $materials = Product::query()->where('id', '!=', $exceptId)->where(fn ($query) => $query->whereIn('id', $used)
            ->orWhere(fn ($query) => $query->where('is_active', true)->where('is_raw_material', true)))->orderByRaw('COALESCE(name_ar, name)')->get();
        $prices = $sees ? $this->costs->currentUnitCosts($materials->pluck('id')->all(), $locationId) : [];

        return $materials->map(fn (Product $material): array => ['id' => $material->id, 'name' => $material->name_ar ?: $material->name,
            'code' => strtolower((string) $material->unit), 'unit' => StockUnit::label($material->unit), 'cost' => $prices[$material->id]['unit_cost'] ?? 0,
            'stopped' => ! $material->is_active])->values();
    }

    /** @return array<string, mixed> the rules of the lines of the form, a dish's or a prepared material's */
    public static function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:60'],
            'items.*.ingredient_product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:9999'],
            'items.*.expected_waste_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['items.required' => 'أضف مادة واحدة على الأقل.', 'items.*.quantity.*' => 'اكتب كمية كل مادة.',
            'items.*.ingredient_product_id.distinct' => 'توجد مادة مكررة. اجمعها في سطر واحد.', 'items.*.ingredient_product_id.*' => 'توجد في الوصفة مادة موقوفة. احذفها أو فعّلها.'];
    }

    /** @return array<int, array{id:int, quantity:float, waste:float}> for one dish, whatever the recipe was written for */
    public static function items(?Recipe $recipe, bool $batch = false): array
    {
        $yield = $batch ? 1 : max(0.001, (float) $recipe?->yield_quantity);

        return $recipe ? $recipe->items->map(fn ($item): array => ['id' => (int) $item->ingredient_product_id,
            'quantity' => round((float) $item->quantity / $yield, 3), 'waste' => (float) $item->expected_waste_percent])->values()->all() : [];
    }
}
