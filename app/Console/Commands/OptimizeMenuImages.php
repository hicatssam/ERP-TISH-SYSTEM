<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Category;
use App\Models\MenuBanner;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RestaurantMenuItem;
use App\Models\SystemSetting;
use App\Services\MenuImageOptimizer;
use Illuminate\Console\Command;
use Throwable;

class OptimizeMenuImages extends Command
{
    protected $signature = 'menu:optimize-images
        {--dry-run : Show what would be created or removed without writing anything}
        {--force : Create the copies again even when they exist}
        {--rollback : Remove only the copies that this tool created}';

    protected $description = 'Create small WebP copies of the customer menu images. Originals and the database are never changed.';

    public function handle(MenuImageOptimizer $optimizer): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($this->option('rollback')) {
            $files = $optimizer->rollback($dryRun);
            $this->info(($dryRun ? 'Would remove ' : 'Removed ').count($files).' generated copies. Originals are unchanged.');

            return self::SUCCESS;
        }

        $counts = ['created' => 0, 'ready' => 0, 'skipped' => 0, 'missing' => 0, 'failed' => 0];
        $before = $after = 0;

        foreach ($this->sources() as $path) {
            try {
                $result = $optimizer->optimize($path, (bool) $this->option('force'), $dryRun);
            } catch (Throwable $exception) {
                $counts['failed']++;
                $this->warn($path.': '.$exception->getMessage());

                continue;
            }

            $counts[$result['status']]++;
            if ($result['status'] === 'created') {
                $before += $result['before'];
                $after += $result['after'];
                $this->line(sprintf('%s  %d KB -> %d KB', $path, $result['before'] / 1024, $result['after'] / 1024));
            } elseif ($result['status'] === 'missing') {
                $this->warn($path.': file not found, or not an uploaded image');
            }
        }

        $this->info(($dryRun ? '[dry run] ' : '').collect($counts)->map(fn ($n, $name) => "{$name}: {$n}")->implode(', '));
        if ($before > 0) {
            $this->info(sprintf('Total (largest copy of each): %d KB -> %d KB', $before / 1024, $after / 1024));
        }

        return $counts['failed'] ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<int, string> */
    private function sources(): array
    {
        $paths = collect([
            Product::class, ProductVariant::class, Category::class,
            RestaurantMenuItem::class, MenuBanner::class, Banner::class,
        ])->flatMap(fn (string $model) => $model::query()->whereNotNull('image')->where('image', '<>', '')->pluck('image'));

        return $paths
            ->merge(SystemSetting::query()->whereIn('key', self::settingKeys())->pluck('value'))
            ->map(fn ($path) => trim((string) $path))
            // Artwork shipped with the application is already optimized.
            ->filter(fn (string $path): bool => MenuImageOptimizer::diskPath($path) !== null)
            ->unique()->values()->all();
    }

    /** @return array<int, string> */
    public static function settingKeys(): array
    {
        return ['customer_menu_cover_image', 'customer_menu_cover', 'customer_menu_header_image', 'brand_logo', 'brand_logo_small'];
    }
}
