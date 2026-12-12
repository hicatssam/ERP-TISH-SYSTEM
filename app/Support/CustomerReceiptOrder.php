<?php

namespace App\Support;

use App\Models\InvoiceItem;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Presentation-only ordering. Never save or recalculate financial lines.
 */
final class CustomerReceiptOrder
{
    public static function sort(Collection $items): Collection
    {
        $items = $items->values();
        if ($items->count() < 2) {
            return $items;
        }

        // An invoice can contain more than one line for a single order item.
        // Resolve the parent product so those lines travel together.
        $parentIds = $items->filter(fn ($item) => $item instanceof InvoiceItem)
            ->pluck('order_item_id')->filter()->unique()->values();
        $parents = $parentIds->isEmpty() ? collect() : OrderItem::query()
            ->whereIn('id', $parentIds)->pluck('product_id', 'id');

        $productIds = $items->pluck('product_id')->merge($parents->values())
            ->filter()->unique()->values();
        $products = $productIds->isEmpty() ? collect() : Product::withTrashed()
            ->with('category:id,sort_order,slug')
            ->whereIn('id', $productIds)->get(['id', 'category_id'])->keyBy('id');

        $groups = $items->groupBy(fn ($item, $index) =>
            $item instanceof InvoiceItem && $item->order_item_id
                ? 'order:' . $item->order_item_id : 'line:' . $index);

        return $groups->sortBy(function (Collection $group) use ($parents, $products): array {
            $first = $group->first();
            $productId = $first instanceof InvoiceItem
                ? ($parents->get($first->order_item_id) ?? $first->product_id)
                : $first->product_id;
            $category = $products->get($productId)?->category;
            // Drinks and shakes are the closing section of the TISH receipt.
            // Other categories follow their configured display order.
            $section = $category
                ? (in_array($category->slug, ['burger-drinks', 'burger-shakes'], true) ? 2 : 0)
                : 1;

            return [$section, $category?->sort_order ?? PHP_INT_MAX, $category?->id ?? PHP_INT_MAX];
        }, SORT_REGULAR)->flatMap(function (Collection $group) use ($parents) {
            $first = $group->first();
            if (! $first instanceof InvoiceItem || ! $first->order_item_id) {
                return $group;
            }
            $parentProduct = $parents->get($first->order_item_id);
            // When a parent and additional financial lines exist, print the parent first.
            return $parentProduct === null ? $group : $group->sortBy(
                fn ($line) => (int) $line->product_id === (int) $parentProduct ? 0 : 1
            );
        })->values();
    }
}
