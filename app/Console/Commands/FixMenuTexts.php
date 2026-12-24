<?php

namespace App\Console\Commands;

use App\Models\SystemSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class FixMenuTexts extends Command
{
    protected $signature = 'menu:fix-texts
        {--dry-run : Show the changes without writing anything}
        {--rollback : Put back the texts this tool changed}';

    protected $description = 'Correct known spelling mistakes in customer menu names and texts. Prices, orders and availability are never touched.';

    /** Whole English names only, so no other product is affected. */
    private const NAMES = [
        'Grild Chicken Burger' => 'Grilled Chicken Burger',
        'Buffalo Ckicken Burger' => 'Buffalo Chicken Burger',
        'Barbkue Suace' => 'Barbecue Sauce',
        'Buffalo sause' => 'Buffalo Sauce',
        'denamite Sauce' => 'Dynamite Sauce',
        'sause burger' => 'Burger Sauce',
        'Mozzarella finger' => 'Mozzarella Sticks',
    ];

    /** Corrected wherever the word appears inside a text. */
    private const WORDS = ['إختيار' => 'اختيار'];

    private const COLUMNS = [
        'products' => ['name', 'name_ar', 'description', 'description_en'],
        'restaurant_menu_items' => ['display_name', 'display_name_ar', 'description'],
        'categories' => ['name', 'name_ar', 'description'],
        'product_variants' => ['name', 'name_ar'],
        'modifiers' => ['name', 'name_ar'],
        'modifier_groups' => ['name', 'name_ar'],
        'system_settings' => ['value'],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        return $this->option('rollback') ? $this->rollback($dryRun) : $this->fix($dryRun);
    }

    private function fix(bool $dryRun): int
    {
        $changes = [];
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                $rows = DB::table($table)
                    ->when($table === 'system_settings', fn ($query) => $query->where('key', 'like', 'customer_menu_%'))
                    ->whereNotNull($column)->orderBy('id')->pluck($column, 'id');
                foreach ($rows as $id => $old) {
                    $new = $this->corrected((string) $old);
                    if ($new !== (string) $old) {
                        $changes[] = compact('table', 'column', 'id', 'old', 'new');
                    }
                }
            }
        }

        foreach ($changes as $change) {
            $this->line("{$change['table']}.{$change['column']} #{$change['id']}: {$change['old']} -> {$change['new']}");
        }

        if (! $dryRun && $changes !== []) {
            // Written before the database so that a rollback is always possible.
            $this->record([...$this->recorded(), ...$changes]);
            DB::transaction(fn () => array_map(
                fn (array $change) => $this->replace($change, $change['old'], $change['new']),
                $changes
            ));
            SystemSetting::flushCache();
        }
        $this->info(($dryRun ? '[dry run] would change ' : 'Changed ').count($changes).' texts.');

        return self::SUCCESS;
    }

    private function rollback(bool $dryRun): int
    {
        $restored = 0;
        $changes = array_reverse($this->recorded());
        $run = function () use ($changes, $dryRun, &$restored): void {
            foreach ($changes as $change) {
                // A text edited by the restaurant since then is left as it is.
                $current = DB::table($change['table'])->where('id', $change['id'])->value($change['column']);
                if ($current !== $change['new']) {
                    continue;
                }
                $this->line("{$change['table']}.{$change['column']} #{$change['id']}: {$change['new']} -> {$change['old']}");
                $dryRun || $this->replace($change, $change['new'], $change['old']);
                $restored++;
            }
        };
        DB::transaction($run);

        if (! $dryRun) {
            File::delete($this->recordPath());
            SystemSetting::flushCache();
        }
        $this->info(($dryRun ? '[dry run] would restore ' : 'Restored ')."{$restored} texts.");

        return self::SUCCESS;
    }

    private function corrected(string $text): string
    {
        foreach (self::NAMES as $wrong => $right) {
            if (strcasecmp(trim($text), $wrong) === 0) {
                return $right;
            }
        }

        return strtr($text, self::WORDS);
    }

    private function replace(array $change, string $from, string $to): void
    {
        DB::table($change['table'])->where('id', $change['id'])
            ->where($change['column'], $from)->update([$change['column'] => $to]);
    }

    /** @return list<array{table: string, column: string, id: int, old: string, new: string}> */
    private function recorded(): array
    {
        return File::exists($this->recordPath()) ? File::json($this->recordPath()) : [];
    }

    private function record(array $changes): void
    {
        File::ensureDirectoryExists(dirname($this->recordPath()));
        File::put($this->recordPath(), json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), true);
    }

    private function recordPath(): string
    {
        return storage_path('app/menu-text-fixes.json');
    }
}
