<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class HideDuplicateMaterials extends Command
{
    protected $signature = 'stock:hide-duplicates
        {--dry-run : Show what would be hidden without writing anything}
        {--rollback : Show again the materials this tool hid}';

    protected $description = 'Hide materials that were entered twice, when the second one holds nothing and is used nowhere. Nothing is deleted and no quantity changes.';

    /** SKU to hide => SKU of the same material that stays. */
    private const PAIRS = [
        'TISH-PKG-SAUCE-CUP-15OZ' => 'TISH-SUPPLY-SAUCE-CUP-15OZ',
        'TISH-PKG-KRAFT-ROUND-HIGH' => 'TISH-SUPPLY-KRAFT-ROUND-HIGH',
        'TISH-PKG-CUP-SMALL-LID' => 'TISH-SUPPLY-PAPER-CUP-S',
        'TISH-PKG-CUP-LARGE-LID' => 'TISH-SUPPLY-PAPER-CUP-L',
        'TISH-PKG-TRASH-BAG' => 'TISH-SUPPLY-TRASH-BAG',
        'TISH-PKG-STRAW-8MM' => 'TISH-SUPPLY-COLA-STRAW',
        'TISH-PKG-GLOVES-CLEAR' => 'TISH-SUPPLY-CLEAR-GLOVE',
        'TISH-RAW-CITRIC-ACID' => 'PRD-EK7GIDOD7U',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        return $this->option('rollback') ? $this->rollback($dryRun) : $this->hide($dryRun);
    }

    private function hide(bool $dryRun): int
    {
        $hidden = DB::transaction(function () use ($dryRun): array {
            $products = Product::query()->whereIn('sku', [...array_keys(self::PAIRS), ...array_values(self::PAIRS)])
                ->where('is_raw_material', true)->where('is_active', true)->lockForUpdate()->get()->keyBy('sku');
            $chosen = [];
            foreach (self::PAIRS as $copy => $original) {
                $extra = $products->get($copy);
                $stays = $products->get($original);
                if (! $extra) {
                    continue;
                }
                $reason = $stays ? $this->inUse($extra->id) : "{$original} is not active";
                if ($reason !== null) {
                    $this->warn("left as it is: #{$extra->id} {$extra->name_ar} ({$reason})");

                    continue;
                }
                $this->line("hide #{$extra->id} {$extra->name_ar}   (stays: #{$stays->id} {$stays->name_ar})");
                $chosen[] = $extra->id;
            }

            if (! $dryRun && $chosen !== []) {
                // Written first so that a rollback is always possible.
                $this->record([...$this->recorded(), ...$chosen]);
                Product::query()->whereKey($chosen)->update(['is_active' => false]);
            }

            return $chosen;
        });
        $this->info(($dryRun ? '[dry run] would hide ' : 'Hid ').count($hidden).' materials.');

        return self::SUCCESS;
    }

    private function rollback(bool $dryRun): int
    {
        $products = Product::query()->whereKey($this->recorded())->where('is_active', false)->get();
        $products->each(fn (Product $product) => $this->line("show #{$product->id} {$product->name_ar}"));

        if (! $dryRun) {
            Product::query()->whereKey($products->modelKeys())->update(['is_active' => true]);
            File::delete($this->recordPath());
        }
        $this->info(($dryRun ? '[dry run] would show ' : 'Showed ').$products->count().' materials again.');

        return self::SUCCESS;
    }

    /** Why this material may not be hidden, or null when nothing depends on it. */
    private function inUse(int $id): ?string
    {
        $uses = [
            'it has a balance' => DB::table('inventories')->where('product_id', $id)->where(fn ($query) => $query
                ->where('quantity', '!=', 0)->orWhere('reserved_quantity', '!=', 0)
                ->orWhere('damaged_quantity', '!=', 0)->orWhere('in_transit_quantity', '!=', 0)),
            'it has dated batches' => DB::table('inventory_batches')->where('product_id', $id)->where('available_quantity', '>', 0),
            'it is in a recipe' => DB::table('recipe_items as i')->join('recipes as r', 'r.id', '=', 'i.recipe_id')
                ->whereNull('r.deleted_at')->where('i.ingredient_product_id', $id),
            'an add-on uses it' => DB::table('modifier_ingredient_adjustments')->where('ingredient_product_id', $id),
            'sales used it' => DB::table('order_inventory_consumptions')->where('stock_product_id', $id)->whereNull('restored_at'),
            'it is on the menu' => DB::table('restaurant_menu_items')->where('product_id', $id),
        ];
        foreach ($uses as $reason => $query) {
            if ($query->exists()) {
                return $reason;
            }
        }

        return null;
    }

    /** @return list<int> */
    private function recorded(): array
    {
        return File::exists($this->recordPath()) ? File::json($this->recordPath()) : [];
    }

    /** @param list<int> $ids */
    private function record(array $ids): void
    {
        File::ensureDirectoryExists(dirname($this->recordPath()));
        File::put($this->recordPath(), json_encode(array_values(array_unique($ids)), JSON_THROW_ON_ERROR), true);
    }

    private function recordPath(): string
    {
        return storage_path('app/hidden-duplicate-materials.json');
    }
}
