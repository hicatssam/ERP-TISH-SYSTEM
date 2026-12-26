<?php

namespace App\Services\Finance;

use App\Enums\ExpenseCategoryType;
use App\Enums\LedgerEntryType;
use App\Enums\OrderType;
use App\Models\EmployeePurchase;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\OrderItem;
use App\Models\SalesLedgerEntry;
use App\Models\User;
use App\Support\BusinessTime;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfitabilityService
{
    private const COSTED = "( order_items.cost_snapshotted_at IS NOT NULL AND order_items.cost_total_snapshot IS NOT NULL AND NOT EXISTS ( SELECT 1 FROM order_inventory_consumptions AS deferred WHERE deferred.order_item_id = order_items.id AND deferred.inventory_mode = 'pos_deferred' AND deferred.restored_at IS NULL ) )";

    public function __construct(private readonly AccountingReportService $books)
    {
    }

    /**
     * The profit of the income statement, so there is one figure for it: sales and other income, less the
     * cost of what was sold, expenses, salaries, waste and count differences. Null while the books cannot be added up.
     *
     * @return array{lines: Collection<int, array{code:string, name:string, amount:float}>, revenue:float, cost:float, other:float, net:float, missing:int, gap:float}|null
     */
    public function books(Collection|array $locationIds, string $from, string $to): ?array
    {
        try {
            $report = $this->books->report($this->normalizeLocationIds($locationIds), $from, $to);
        } catch (ValidationException) {
            return null;
        }
        $lines = collect($report['rows'])->filter(fn (array $row): bool => in_array($row['account']->type, ['revenue', 'expense'], true))
            ->map(fn (array $row): array => ['code' => (string) $row['account']->code, 'name' => $row['account']->name,
                // Added to the profit when positive, taken off it when negative.
                'amount' => ($row['period_credit'] - $row['period_debit']) / 100])
            ->filter(fn (array $line): bool => $line['amount'] != 0)->values();
        $cost = -(float) $lines->where('code', '5000')->sum('amount');

        return ['lines' => $lines, 'revenue' => $report['income']['revenue'] / 100, 'cost' => $cost,
            'other' => round($report['income']['expenses'] / 100 - $cost, 2),
            'net' => $report['income']['net'] / 100, 'missing' => $report['unlinked_operations'],
            'gap' => round($this->soldInPeriod($this->normalizeLocationIds($locationIds), $from, $to) - (float) $lines->where('code', '4000')->sum('amount'), 2)];
    }

    /** What salaries cost is for whoever reads the books; the profit is the same for everyone. */
    public function booksFor(User $user, ?array $books): ?array
    {
        if (! $books || $user->can('accounting.reports.view') || $user->can('financial.reports.view')) {
            return $books;
        }
        [$expenses, $rest] = $books['lines']->partition(fn (array $line): bool => (bool) preg_match('/^6[01]\d\d$/', $line['code']));
        $books['lines'] = $expenses->isEmpty() ? $rest->values()
            : $rest->push(['code' => '6000', 'name' => 'مصروفات ورواتب', 'amount' => (float) $expenses->sum('amount')])->values();

        return $books;
    }

    /** What the sales account should hold: the invoices, and what employees took on their accounts. */
    private function soldInPeriod(array $ids, string $from, string $to): float
    {
        $invoices = Invoice::query()->whereIn('location_id', $ids)->where('status', 'active');
        BusinessTime::betweenDays($invoices, 'issued_at', $from, $to);
        $employees = EmployeePurchase::query()->whereIn('location_id', $ids);
        BusinessTime::betweenDays($employees, 'purchased_at', $from, $to);

        return (float) $invoices->sum('total_amount') + (float) $employees->sum('total_amount');
    }

    /** Dishes sold without a full cost: the profit is less than it looks. */
    public function linesWithoutCost(Collection|array $locationIds, string $from, string $to): int
    {
        return $this->costedItemsQuery($this->normalizeLocationIds($locationIds), $from, $to)
            ->whereRaw('NOT '.self::COSTED)->count('order_items.id');
    }

    /** Known cost of what was sold in the period that the books do not hold. */
    public function unpostedCosts(Collection|array $locationIds, string $from, string $to): Collection
    {
        return app(GeneralLedgerIntegrationService::class)->unpostedOrderCosts(
            $this->costedItemsQuery($this->normalizeLocationIds($locationIds), $from, $to)->select('orders.id')
        );
    }

    public function summary(Collection|array $locationIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $ids = $this->normalizeLocationIds($locationIds);
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        if ($ids === []) {
            return $this->emptySummary();
        }

        /*
        |--------------------------------------------------------------------------
        | Sales population
        |--------------------------------------------------------------------------
        |
        | Total sales can include Special Cake invoices.  Current COGS snapshots
        | are on normal order_items only, therefore we MUST NOT present those
        | unsupported invoice types as if they had known COGS.
        |
        */
        $totalNetSales = $this->invoiceNetSales($ids, $fromDate, $toDate);
        $costableNetSales = $this->invoiceNetSales(
            $ids,
            $fromDate,
            $toDate,
            OrderType::Order->value
        );
        $excludedSales = max(0, round($totalNetSales - $costableNetSales, 2));

        $costQuery = $this->costedItemsQuery($ids, $fromDate, $toDate);

        $costedNetSales = (float) (clone $costQuery)
            ->whereRaw(self::COSTED)
            ->sum(DB::raw('COALESCE(order_items.net_revenue_snapshot, order_items.line_total)'));

        $cogs = (float) (clone $costQuery)
            ->whereRaw(self::COSTED)
            ->sum('order_items.cost_total_snapshot');

        $missingCostItems = (int) (clone $costQuery)
            ->whereRaw('NOT '.self::COSTED)
            ->count('order_items.id');

        $missingCostRevenue = (float) (clone $costQuery)
            ->whereRaw('NOT '.self::COSTED)
            ->sum(DB::raw('COALESCE(order_items.net_revenue_snapshot, order_items.line_total)'));


        // TISH-FIN-HOSPITALITY-V1
        // TISH-FIN-COST-QUALITY-V2
        $hospitalityQuery = (clone $costQuery)
            ->where(function ($q) {
                $q->where(
                    'orders.payment_arrangement',
                    'complimentary'
                )->orWhere(
                    'order_items.is_complimentary',
                    true
                );
            });

        $hospitalityCost = (float) (clone $hospitalityQuery)
            ->whereRaw(self::COSTED)
            ->sum('order_items.cost_total_snapshot');

        $hospitalityMissing = (int) (clone $hospitalityQuery)
            ->whereRaw('NOT '.self::COSTED)
            ->count('order_items.id');

        $hospitalityOrders = (clone $costQuery)
            ->select('orders.id')
            ->distinct();

        $fullOrders = DB::table('orders')
            ->whereIn('id', clone $hospitalityOrders)
            ->where('payment_arrangement', 'complimentary');

        $lineHospitality = (float) (clone $costQuery)
            ->where('order_items.is_complimentary', true)
            ->sum('order_items.discount_amount');

        $fullValue = (float) (clone $fullOrders)
            ->sum('discount_amount');

        $fullCount = (clone $fullOrders)->count();

        $partialCount = (clone $hospitalityQuery)
            ->where(function ($q) {
                $q->whereNull('orders.payment_arrangement')
                  ->orWhere(
                      'orders.payment_arrangement',
                      '!=',
                      'complimentary'
                  );
            })
            ->distinct()
            ->count('orders.id');

        $ordinaryDiscounts = (float) DB::table('orders')
            ->whereIn('id', clone $hospitalityOrders)
            ->where(function ($q) {
                $q->whereNull('payment_arrangement')
                  ->orWhere(
                      'payment_arrangement',
                      '!=',
                      'complimentary'
                  );
            })
            ->sum('discount_amount');

        $ordinaryDiscounts += (float) (clone $costQuery)
            ->where(function ($q) {
                $q->whereNull('orders.payment_arrangement')
                  ->orWhere(
                      'orders.payment_arrangement',
                      '!=',
                      'complimentary'
                  );
            })
            ->where('order_items.is_complimentary', false)
            ->sum('order_items.discount_amount');

        
        // TISH-FIN-WASTE-V1
        $start = BusinessTime::dayBounds($fromDate)[0];
        $end = BusinessTime::dayBounds($toDate)[1];

        $wasteQuery = DB::table('order_inventory_consumptions')
            ->whereIn('location_id', $ids)
            ->whereNotNull('wasted_at')
            ->whereNull('restored_at')
            ->where('wasted_at', '>=', $start)
            ->where('wasted_at', '<', $end);

        $knownWaste = (clone $wasteQuery)
            ->where('inventory_mode', '!=', 'pos_deferred')
            ->where('unit_cost_snapshot', '>', 0)
            ->whereNotNull('total_cost_snapshot');

        $wasteCost = (float) (clone $knownWaste)
            ->sum('total_cost_snapshot');

        $wasteMissing = (clone $wasteQuery)->count()
            - (clone $knownWaste)->count();

        $wasteOrders = (clone $wasteQuery)
            ->distinct()
            ->count('order_id');

        $cancelledOrders = DB::table('orders')
            ->whereIn('location_id', $ids)
            ->whereNull('deleted_at')
            ->where('status', 'cancelled')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->count();

        $totalCostItems = (clone $costQuery)
            ->count('order_items.id');

        $itemCoverage = $totalCostItems > 0
            ? 100 * ($totalCostItems - $missingCostItems)
                / $totalCostItems
            : 100.0;

        $knownGrossProfit = $costedNetSales - $cogs;

        $coverage = $costableNetSales > 0
            ? min(100, max(0, ($costedNetSales / $costableNetSales) * 100))
            : 100.0;

        $costComplete = $missingCostItems === 0;
        $scopeComplete = $excludedSales <= 0.009;
        $reliable = $costComplete && $scopeComplete;

        return [
            'net_sales' => $totalNetSales,
            'costable_net_sales' => $costableNetSales,
            'excluded_sales_revenue' => $excludedSales,
            'costed_net_sales' => $costedNetSales,
            'cogs' => $cogs,
            'hospitality_cost' => round($hospitalityCost, 2),
            'waste_cost' => round($wasteCost, 2),
            'waste_missing_cost_rows' => $wasteMissing,
            'waste_orders_count' => $wasteOrders,
            'cancelled_orders_count' => $cancelledOrders,
            'item_cost_coverage_percent' => $itemCoverage,

            'ordinary_cogs' => round($cogs - $hospitalityCost, 2),
            'hospitality_value' => round($fullValue + $lineHospitality, 2),
            'full_hospitality_count' => $fullCount,
            'partial_hospitality_count' => $partialCount,
            'hospitality_missing_cost_items' => $hospitalityMissing,
            'hospitality_cost_complete' => $hospitalityMissing === 0,
            'ordinary_discounts' => round($ordinaryDiscounts, 2),

            'gross_profit_costed' => $knownGrossProfit,
            'gross_margin_costed' => $costedNetSales > 0 ? ($knownGrossProfit / $costedNetSales) * 100 : 0,
            'books' => $this->books($ids, $fromDate, $toDate),
            'missing_cost_items' => $missingCostItems,
            'missing_cost_revenue' => $missingCostRevenue,
            'cost_coverage_percent' => $coverage,
            'is_cost_complete' => $costComplete,
            'is_scope_complete' => $scopeComplete,
            'is_profit_reliable' => $reliable,
        ];
    }

    public function products(Collection|array $locationIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $ids = $this->normalizeLocationIds($locationIds);

        if ($ids === []) {
            return collect();
        }

        return $this->costedItemsQuery($ids, $from->toDateString(), $to->toDateString())
            ->select([
                'order_items.product_id',
                'order_items.product_name',
            ])
            ->selectRaw('SUM(order_items.quantity) AS qty')
            ->selectRaw('SUM(COALESCE(order_items.net_revenue_snapshot, order_items.line_total)) AS revenue')
            ->selectRaw('SUM(CASE WHEN '.self::COSTED.' THEN COALESCE(order_items.net_revenue_snapshot, order_items.line_total) ELSE 0 END) AS costed_revenue')
            ->selectRaw('SUM(CASE WHEN '.self::COSTED.' THEN COALESCE(order_items.cost_total_snapshot, 0) ELSE 0 END) AS cogs')
            ->selectRaw('SUM(CASE WHEN NOT '.self::COSTED.' THEN COALESCE(order_items.net_revenue_snapshot, order_items.line_total) ELSE 0 END) AS missing_cost_revenue')
            ->selectRaw('SUM(CASE WHEN NOT '.self::COSTED.' THEN 1 ELSE 0 END) AS missing_cost_items')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(200)
            ->get()
            ->map(function ($row) {
                $revenue = (float) $row->revenue;
                $costedRevenue = (float) $row->costed_revenue;
                $cogs = (float) $row->cogs;

                // Profit and margin are calculated ONLY for lines with known cost.
                // Unknown-cost revenue is never treated as zero-cost profit.
                $row->profit = $costedRevenue - $cogs;
                $row->margin = $costedRevenue > 0 ? ($row->profit / $costedRevenue) * 100 : 0;
                $row->coverage_percent = $revenue > 0
                    ? min(100, max(0, ($costedRevenue / $revenue) * 100))
                    : 100;

                return $row;
            });
    }

    public function expensesByCategory(Collection|array $locationIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $ids = $this->normalizeLocationIds($locationIds);

        if ($ids === []) {
            return collect();
        }

        return SalesLedgerEntry::query()
            ->join('expenses', function ($join) {
                $join->on('expenses.id', '=', 'sales_ledger_entries.reference_id')
                    ->where('sales_ledger_entries.reference_type', '=', 'expenses');
            })
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->where('expense_categories.classification', '!=', ExpenseCategoryType::Setup->value)
            ->whereIn('sales_ledger_entries.location_id', $ids)
            ->whereDate('sales_ledger_entries.entry_date', '>=', $from->toDateString())
            ->whereDate('sales_ledger_entries.entry_date', '<=', $to->toDateString())
            ->whereIn('sales_ledger_entries.entry_type', [
                LedgerEntryType::Expense->value,
                LedgerEntryType::ExpenseReversal->value,
            ])
            ->select('expense_categories.id', 'expense_categories.name', 'expense_categories.classification')
            ->selectRaw(
                'SUM(CASE WHEN sales_ledger_entries.entry_type = ? THEN sales_ledger_entries.amount ELSE -sales_ledger_entries.amount END) AS amount',
                [LedgerEntryType::Expense->value]
            )
            ->groupBy('expense_categories.id', 'expense_categories.name', 'expense_categories.classification')
            ->orderByDesc('amount')
            ->get()
            ->map(function ($row) {
                $row->classification_label = ExpenseCategoryType::tryFrom((string) $row->classification)?->label() ?? (string) $row->classification;
                return $row;
            });
    }

    public function locations(Collection|array $locationIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $ids = $this->normalizeLocationIds($locationIds);

        if ($ids === []) {
            return collect();
        }

        $locations = Location::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name']);

        return $locations->map(function (Location $location) use ($from, $to) {
            $summary = $this->summary([$location->id], $from, $to);

            return (object) array_merge([
                'location_id' => $location->id,
                'location_name' => $location->name,
            ], $summary);
        });
    }

    private function invoiceNetSales(array $ids, string $from, string $to, ?string $orderType = null): float
    {
        return (float) Invoice::query()
            ->whereIn('location_id', $ids)
            ->where('status', 'active')
            ->where('issued_at', '>=', BusinessTime::dayBounds($from)[0])
            ->where('issued_at', '<', BusinessTime::dayBounds($to)[1])
            ->when($orderType !== null, fn ($query) => $query->where('order_type', $orderType))
            ->selectRaw('COALESCE(SUM(subtotal - discount_amount), 0) AS value')
            ->value('value');
    }

    /** Every line sold in the period: confirmed, invoiced, and not cancelled. */
    public function soldLines(Collection|array $locationIds, string $from, string $to)
    {
        return $this->costedItemsQuery($this->normalizeLocationIds($locationIds), $from, $to);
    }

    private function costedItemsQuery(array $ids, string $from, string $to)
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.location_id', $ids)
            ->whereIn('orders.status', ['confirmed', 'completed'])
            ->where(DB::raw('COALESCE(orders.confirmed_at, orders.created_at)'), '>=', BusinessTime::dayBounds($from)[0])
            ->where(DB::raw('COALESCE(orders.confirmed_at, orders.created_at)'), '<', BusinessTime::dayBounds($to)[1])
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('invoices')
                    ->whereColumn('invoices.order_id', 'orders.id')
                    ->where('invoices.order_type', OrderType::Order->value)
                    ->where('invoices.status', 'active')
                    ->whereNull('invoices.deleted_at');
            });
    }

    private function normalizeLocationIds(Collection|array $locationIds): array
    {
        return collect($locationIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function emptySummary(): array
    {
        return [
            'net_sales' => 0,
            'costable_net_sales' => 0,
            'excluded_sales_revenue' => 0,
            'costed_net_sales' => 0,
            'cogs' => 0,
            'hospitality_cost' => 0,
            'waste_cost' => 0,
            'waste_missing_cost_rows' => 0,
            'waste_orders_count' => 0,
            'cancelled_orders_count' => 0,
            'item_cost_coverage_percent' => 100,

            'ordinary_cogs' => 0,
            'hospitality_value' => 0,
            'full_hospitality_count' => 0,
            'partial_hospitality_count' => 0,
            'hospitality_missing_cost_items' => 0,
            'hospitality_cost_complete' => true,
            'ordinary_discounts' => 0,

            'gross_profit_costed' => 0,
            'gross_margin_costed' => 0,
            'books' => null,
            'missing_cost_items' => 0,
            'missing_cost_revenue' => 0,
            'cost_coverage_percent' => 100,
            'is_cost_complete' => true,
            'is_scope_complete' => true,
            'is_profit_reliable' => true,
        ];
    }
}
