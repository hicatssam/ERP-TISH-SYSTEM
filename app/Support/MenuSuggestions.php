<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;

/**
 * Which menu sections are offered under an item: a burger brings sides and cold
 * drinks, tea brings nothing. The manager decides per section, and may decide
 * differently for one item. Items linked to one meal by hand
 * (TishLinkedProductsV5087) are separate and come first.
 */
final class MenuSuggestions
{
    private const KEY = 'customer_menu_suggestions';

    /** @return array{categories: array<int, array<int, int>>, products: array<int, array<int, int>>} */
    public static function rules(): array
    {
        $saved = json_decode((string) SystemSetting::get(self::KEY, ''), true);
        $clean = static fn (mixed $rows): array => collect(is_array($rows) ? $rows : [])
            ->mapWithKeys(static fn ($ids, $key): array => [(int) $key => array_values(array_unique(array_map('intval', (array) $ids)))])
            ->all();

        return ['categories' => $clean($saved['categories'] ?? []), 'products' => $clean($saved['products'] ?? [])];
    }

    /** @param array{categories: array, products: array} $rules */
    public static function save(array $rules): void
    {
        // Objects, so that the ids stay keys and an empty list still means "offer nothing".
        SystemSetting::set(self::KEY, json_encode([
            'categories' => (object) $rules['categories'], 'products' => (object) $rules['products'],
        ], JSON_THROW_ON_ERROR));
    }

    /** What a section is, from its name: used only until the manager chooses. */
    public static function kind(Category $category): string
    {
        $name = mb_strtolower($category->name.' '.$category->name_ar);

        return match (true) {
            preg_match('/ساخن|hot (drink|beverage)|قهوة|coffee/u', $name) === 1 => 'hot',
            preg_match('/شيك|shake|dessert|حلويات/u', $name) === 1 => 'treat',
            preg_match('/مشروب|عصير|عصائر|drink|beverage|juice/u', $name) === 1 => 'cold',
            preg_match('/صوص|صلص|sauce|dip/u', $name) === 1 => 'sauce',
            preg_match('/مقبلات|فرايز|بطاط|appeti[sz]er|sides?\b|fries/u', $name) === 1 => 'side',
            preg_match('/فطور|breakfast/u', $name) === 1 => 'breakfast',
            default => 'meal',
        };
    }

    /**
     * @param Collection<int, Category> $categories
     * @return array<int, int>
     */
    public static function defaults(Category $category, Collection $categories): array
    {
        $wanted = match (self::kind($category)) {
            'meal' => ['side', 'cold'],
            'breakfast' => ['hot', 'cold'],
            'side' => ['sauce', 'cold'],
            default => [],
        };

        return $categories
            ->filter(fn (Category $other): bool => $other->id !== $category->id && in_array(self::kind($other), $wanted, true))
            ->sortBy(fn (Category $other): int => (int) array_search(self::kind($other), $wanted, true))
            ->map(fn (Category $other): int => (int) $other->id)->values()->all();
    }

    /**
     * The sections offered with every given item, in the order they are shown.
     *
     * @param Collection<int, array<string, mixed>> $menuItems rows of the customer menu
     * @return array<int, array<int, int>> product id => section ids
     */
    public static function forItems(Collection $menuItems): array
    {
        $rules = self::rules();
        $categories = Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'name_ar', 'sort_order']);
        $byId = $categories->keyBy('id');
        $sections = $categories->mapWithKeys(fn (Category $category): array => [
            (int) $category->id => $rules['categories'][$category->id] ?? self::defaults($category, $categories),
        ])->all();

        return $menuItems->mapWithKeys(static function (array $row) use ($rules, $sections, $byId): array {
            $chosen = $rules['products'][(int) $row['product_id']] ?? $sections[(int) ($row['category_id'] ?? 0)] ?? [];

            return [(int) $row['product_id'] => array_values(array_filter($chosen, static fn (int $id): bool => $byId->has($id)))];
        })->all();
    }

    /** Everything the manager's form shows. */
    public static function panel(): array
    {
        $rules = self::rules();
        $categories = Category::query()->where('is_active', true)
            ->whereHas('products', self::onTheMenu(...))
            ->with(['products' => fn ($query) => self::onTheMenu($query)->orderBy('name_ar')])
            ->orderBy('sort_order')->orderBy('id')->get();

        return [
            'categories' => $categories,
            'sections' => $categories->mapWithKeys(fn (Category $category): array => [
                $category->id => $rules['categories'][$category->id] ?? self::defaults($category, $categories),
            ])->all(),
            'products' => $rules['products'],
        ];
    }

    private static function onTheMenu($query)
    {
        return $query->where('is_active', true)->where('is_raw_material', false)
            ->whereHas('restaurantMenuItems', fn ($items) => $items->where('is_active', true));
    }

    /** @return Collection<int, int> */
    public static function menuProductIds(): Collection
    {
        return self::onTheMenu(Product::query())->pluck('id')->map(fn ($id): int => (int) $id);
    }
}
