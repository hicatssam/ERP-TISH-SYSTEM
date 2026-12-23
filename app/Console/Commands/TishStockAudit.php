<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * READ-ONLY inventory integrity audit. It never writes to the database.
 *
 *   php artisan tish:stock-audit
 *   php artisan tish:stock-audit --limit=40
 *
 * Exit code is 1 when any CRITICAL check returns rows (usable from cron/CI).
 * Window functions require MySQL 8+, MariaDB 10.2+ or SQLite 3.25+.
 */
class TishStockAudit extends Command
{
    protected $signature = 'tish:stock-audit {--limit=15 : Sample rows printed per check}';

    protected $description = 'Read-only audit: balances vs ledger, batches, in-transit, stuck transfer discrepancies, opening stock';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $criticalFailures = 0;

        $this->line('');
        $this->info('TISH stock audit (read-only) - '.now()->toDateTimeString());
        $this->line(str_repeat('-', 78));

        $criticalFailures += $this->auditUniqueIndex();

        foreach ($this->checks() as $check) {
            try {
                $rows = DB::select($check['sql']);
            } catch (Throwable $e) {
                $this->warn("[SKIP] {$check['title']}");
                $this->line('       '.mb_substr($e->getMessage(), 0, 160));
                continue;
            }

            $count = count($rows);
            $tag = match (true) {
                $check['severity'] === 'INFO' => 'INFO',
                $count === 0 => ' OK ',
                default => $check['severity'],
            };

            $line = $check['severity'] === 'INFO'
                ? sprintf('[%s] %s', $tag, $check['title'])
                : sprintf('[%s] %s  (%d)', $tag, $check['title'], $count);

            if ($check['severity'] === 'INFO' || $count === 0) {
                $this->line($line);
            } elseif ($check['severity'] === 'CRITICAL') {
                $this->error($line);
                $criticalFailures++;
            } else {
                $this->warn($line);
            }

            if ($count > 0) {
                if ($check['hint'] !== '') {
                    $this->line('       '.$check['hint']);
                }

                $this->table(
                    array_keys((array) $rows[0]),
                    array_map(fn ($r) => array_values((array) $r), array_slice($rows, 0, $limit))
                );

                if ($count > $limit) {
                    $this->line('       ... '.($count - $limit).' more rows (use --limit)');
                }
            }
        }

        $this->line(str_repeat('-', 78));
        $criticalFailures > 0
            ? $this->error("{$criticalFailures} critical check(s) need attention.")
            : $this->info('No critical integrity failures detected.');

        return $criticalFailures > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** A missing unique key lets concurrent firstOrCreate() create duplicate balance rows. */
    private function auditUniqueIndex(): int
    {
        try {
            $indexes = Schema::getIndexes('inventories');
        } catch (Throwable $e) {
            $this->warn('[SKIP] inventories unique index check: '.mb_substr($e->getMessage(), 0, 120));

            return 0;
        }

        $hasUnique = collect($indexes)->contains(function ($index): bool {
            $columns = array_map('strtolower', $index['columns'] ?? []);
            sort($columns);

            return ($index['unique'] ?? false) && $columns === ['location_id', 'product_id'];
        });

        if ($hasUnique) {
            $this->line('[ OK ] inventories has UNIQUE(location_id, product_id)');

            return 0;
        }

        $this->error('[CRITICAL] inventories has NO unique key on (location_id, product_id)');
        $this->line('       Concurrent firstOrCreate() can create duplicate balance rows.');

        return 1;
    }

    /** @return array<int, array{title:string, severity:string, hint:string, sql:string}> */
    private function checks(): array
    {
        return [
            [
                'title' => 'Duplicate balance rows per (location, product)',
                'severity' => 'CRITICAL',
                'hint' => 'Balances are split across rows. Merge them before adding the unique key.',
                'sql' => <<<'SQL'
SELECT location_id, product_id, COUNT(*) AS row_count, SUM(quantity) AS total_quantity
FROM inventories
GROUP BY location_id, product_id
HAVING COUNT(*) > 1
SQL,
            ],
            [
                'title' => 'Balance differs from last ledger balance_after',
                'severity' => 'CRITICAL',
                'hint' => 'inventories.quantity was changed without a matching stock movement (or a movement was removed).',
                'sql' => <<<'SQL'
SELECT i.location_id, i.product_id, i.quantity AS on_hand, m.balance_after AS ledger_last,
       ROUND(i.quantity - m.balance_after, 3) AS diff
FROM inventories i
JOIN (
    SELECT location_id, product_id, balance_after,
           ROW_NUMBER() OVER (PARTITION BY location_id, product_id ORDER BY id DESC) AS rn
    FROM stock_movements
) m ON m.location_id = i.location_id AND m.product_id = i.product_id AND m.rn = 1
WHERE ABS(i.quantity - m.balance_after) > 0.0005
ORDER BY ABS(i.quantity - m.balance_after) DESC
SQL,
            ],
            [
                'title' => 'Ledger chain breaks (balance_before <> previous balance_after)',
                'severity' => 'CRITICAL',
                'hint' => 'A gap in the movement chain: some quantity changed outside the ledger at that point.',
                'sql' => <<<'SQL'
SELECT location_id, product_id, COUNT(*) AS breaks, MIN(id) AS first_break_movement_id
FROM (
    SELECT id, location_id, product_id, balance_before,
           LAG(balance_after) OVER (PARTITION BY location_id, product_id ORDER BY id) AS prev_after
    FROM stock_movements
) t
WHERE prev_after IS NOT NULL AND ABS(balance_before - prev_after) > 0.0005
GROUP BY location_id, product_id
ORDER BY breaks DESC
SQL,
            ],
            [
                'title' => 'Stock with NO ledger at all (entered outside InventoryService)',
                'severity' => 'CRITICAL',
                'hint' => 'On-hand quantity exists but no movement explains it: legacy / manual opening balances.',
                'sql' => <<<'SQL'
SELECT i.location_id, i.product_id, i.quantity AS on_hand, i.unit_cost
FROM inventories i
WHERE ABS(i.quantity) > 0.0005
  AND NOT EXISTS (
      SELECT 1 FROM stock_movements m
      WHERE m.location_id = i.location_id AND m.product_id = i.product_id
  )
ORDER BY i.quantity DESC
SQL,
            ],
            [
                'title' => 'First movement starts from a non-zero balance (opening stock outside ledger)',
                'severity' => 'WARNING',
                'hint' => 'The ledger begins mid-way: the opening quantity was never recorded as a movement.',
                'sql' => <<<'SQL'
SELECT location_id, product_id, balance_before AS opening_outside_ledger, id AS first_movement_id
FROM (
    SELECT id, location_id, product_id, balance_before,
           ROW_NUMBER() OVER (PARTITION BY location_id, product_id ORDER BY id) AS rn
    FROM stock_movements
) t
WHERE rn = 1 AND ABS(balance_before) > 0.0005
ORDER BY ABS(balance_before) DESC
SQL,
            ],
            [
                'title' => 'Tracked products: SUM(batches) differs from on-hand',
                'severity' => 'CRITICAL',
                'hint' => 'Write-offs/returns/count changes reduced on-hand without reducing the batch (expiry reports lie).',
                'sql' => <<<'SQL'
SELECT i.location_id, i.product_id, i.quantity AS on_hand,
       COALESCE(b.batch_qty, 0) AS batches_qty,
       ROUND(i.quantity - COALESCE(b.batch_qty, 0), 3) AS diff
FROM inventories i
JOIN products p ON p.id = i.product_id
LEFT JOIN (
    SELECT location_id, product_id, SUM(available_quantity) AS batch_qty
    FROM inventory_batches
    GROUP BY location_id, product_id
) b ON b.location_id = i.location_id AND b.product_id = i.product_id
WHERE (p.tracks_batch = 1 OR p.tracks_expiry = 1)
  AND ABS(i.quantity - COALESCE(b.batch_qty, 0)) > 0.0005
ORDER BY ABS(i.quantity - COALESCE(b.batch_qty, 0)) DESC
SQL,
            ],
            [
                'title' => 'in_transit_quantity differs from dispatched, un-received transfers',
                'severity' => 'CRITICAL',
                'hint' => 'The in-transit counter drifted (it has no per-transfer record and no idempotency).',
                'sql' => <<<'SQL'
SELECT location_id, product_id, ROUND(SUM(actual), 3) AS counter, ROUND(SUM(expected), 3) AS expected
FROM (
    SELECT location_id, product_id, in_transit_quantity AS actual, 0 AS expected
    FROM inventories
    WHERE ABS(in_transit_quantity) > 0.0005
    UNION ALL
    SELECT t.to_location_id, ti.product_id, 0, ti.sent_quantity
    FROM stock_transfers t
    JOIN stock_transfer_items ti ON ti.stock_transfer_id = t.id
    WHERE t.status = 'dispatched'
) x
GROUP BY location_id, product_id
HAVING ABS(SUM(actual) - SUM(expected)) > 0.0005
SQL,
            ],
            [
                'title' => 'Transfer shortages/damage never resolved (open forever, no write-off)',
                'severity' => 'WARNING',
                'hint' => 'No code path resolves these or posts a loss movement: stock left the source and vanished.',
                'sql' => <<<'SQL'
SELECT d.discrepancy_type AS type, COUNT(*) AS open_rows,
       ROUND(SUM(d.variance), 3) AS total_qty,
       ROUND(SUM(d.variance * COALESCE(ti.unit_cost, 0)), 2) AS est_value_lost
FROM transfer_discrepancies d
LEFT JOIN stock_transfer_items ti
       ON ti.stock_transfer_id = d.stock_transfer_id AND ti.product_id = d.product_id
WHERE d.status = 'open'
GROUP BY d.discrepancy_type
SQL,
            ],
            [
                'title' => 'Negative or inconsistent balances',
                'severity' => 'WARNING',
                'hint' => 'Negative stock is allowed for POS / customer-menu sales with no cap. Review and count these items.',
                'sql' => <<<'SQL'
SELECT location_id, product_id, quantity, reserved_quantity, in_transit_quantity, damaged_quantity
FROM inventories
WHERE quantity < 0 OR reserved_quantity < 0 OR in_transit_quantity < 0 OR damaged_quantity < 0
   OR reserved_quantity > quantity + 0.0005
ORDER BY quantity ASC
SQL,
            ],
            [
                'title' => 'Stock on hand valued at zero cost',
                'severity' => 'WARNING',
                'hint' => 'COGS and inventory value are understated for these items.',
                'sql' => <<<'SQL'
SELECT location_id, product_id, quantity, unit_cost
FROM inventories
WHERE quantity > 0.0005 AND (unit_cost IS NULL OR unit_cost <= 0)
ORDER BY quantity DESC
SQL,
            ],
            [
                'title' => 'How each (location, product) ledger STARTED (first movement reason)',
                'severity' => 'INFO',
                'hint' => '',
                'sql' => <<<'SQL'
SELECT reason AS first_reason, COUNT(*) AS pairs
FROM (
    SELECT reason, ROW_NUMBER() OVER (PARTITION BY location_id, product_id ORDER BY id) AS rn
    FROM stock_movements
) t
WHERE rn = 1
GROUP BY reason
ORDER BY pairs DESC
SQL,
            ],
            [
                'title' => "Movements with reason 'opening_stock' (dead enum value if 0)",
                'severity' => 'INFO',
                'hint' => '',
                'sql' => <<<'SQL'
SELECT COUNT(*) AS opening_stock_movements
FROM stock_movements
WHERE reason = 'opening_stock'
SQL,
            ],
        ];
    }
}
