<?php

namespace App\Services\Reports;

use App\Enums\ExpenseCategoryType;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\Finance\MoneyReceivedService;
use App\Services\Finance\ProfitabilityService;
use App\Services\Inventory\RecipeUsageService;
use App\Support\BusinessTime;
use App\Support\SmartNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * One month of a branch on one page. Like the day summary it has no figures of its own:
 * sales, money, profit and costs come from the services their own pages use.
 */
class MonthReportService
{
    public function __construct(
        private readonly DaySummaryService $days,
        private readonly MoneyReceivedService $money,
        private readonly ProfitabilityService $profit,
        private readonly RecipeUsageService $usage,
    ) {
    }

    /**
     * What stands between the owner and a real profit for the month, each with the page that puts it right.
     *
     * @return array<int, array{text:string, route:string}>
     */
    public static function missing(array $report): array
    {
        $usage = $report['usage'];
        $books = $report['profit']['books'];

        return array_values(array_filter([
            $books === null ? ['text' => 'العملة الأساسية في الدفاتر تحتاج إلى ضبط', 'route' => 'costing.profitability'] : null,
            $usage['known'] < $usage['revenue'] ? ['text' => 'تكلفة أصناف مباعة بقيمة ₪'.SmartNumber::format($usage['revenue'] - $usage['known'], 2).' غير معروفة: تنقصها وصفة أو سعر مادة', 'route' => 'inventory.usage'] : null,
            $usage['known'] >= $usage['revenue'] && $report['profit']['missing_cost_items'] > 0
                ? ['text' => number_format($report['profit']['missing_cost_items']).' سطر بيع سُجّل قبل تجهيز وصفته أو سعره', 'route' => 'inventory.usage'] : null,
            $report['unposted'] >= 0.01 ? ['text' => 'تكلفة ₪'.SmartNumber::format($report['unposted'], 2).' معروفة وغير مسجّلة في الدفاتر', 'route' => 'costing.profitability'] : null,
            $report['expenses']->isEmpty() ? ['text' => 'لا يوجد أي مصروف مسجّل: إيجار، كهرباء، محروقات', 'route' => 'costing.expenses.index'] : null,
            $report['salaries'] ? null : ['text' => 'الرواتب غير مسجّلة', 'route' => 'payroll.index'],
        ]));
    }

    /**
     * Every dish has a recipe and prices now, though the sales themselves did not hold their cost.
     * Null when part of the cost is unknown: half a cost would show a profit that is not there.
     */
    public static function estimate(array $report): ?float
    {
        $usage = $report['usage'];
        $books = $report['profit']['books'];

        return $books && ! $report['profit']['is_profit_reliable'] && $usage['revenue'] > 0 && $usage['known'] >= $usage['revenue']
            ? round($books['revenue'] - $usage['cost'] - $books['other'], 2) : null;
    }

    /** @param string $month 2026-12 @return array<string, mixed> */
    public function forMonth(int $locationId, string $month, bool $withProfit): array
    {
        $first = CarbonImmutable::parse("{$month}-01");
        $from = $first->toDateString();
        $to = min($first->endOfMonth()->toDateString(), max($from, BusinessTime::today()));
        $open = $to === BusinessTime::today();
        $range = [BusinessTime::dayBounds($from)[0], BusinessTime::dayBounds($to)[1]];

        $before = $first->subMonth();
        $previous = [BusinessTime::dayBounds($before->toDateString())[0], $range[0]];
        if ($open) {
            // A month still open is compared with as much of the month before it.
            $previous[1] = min($previous[1], BusinessTime::fromLocal($before->toDateString().' '.BusinessTime::now()->format('H:i:s'))
                ->addDays(BusinessTime::now()->day - 1));
        }
        $sales = $this->days->sales($locationId, $range);
        $last = $this->days->sales($locationId, $previous)['total'];

        return [
            'from' => $from, 'to' => $to, 'open' => $open,
            'sales' => $sales, 'before' => $last,
            'change' => $last > 0 && $sales['invoices'] > 0 ? (int) round(($sales['total'] - $last) / $last * 100) : null,
            'money' => $this->money->byMethod([$locationId], ...$range)->get()
                ->map(fn (object $row): array => ['name' => $row->payment_method_name, 'amount' => round((float) $row->total_collected, 2)])
                ->filter(fn (array $row): bool => $row['amount'] != 0)->values(),
            'returned' => $this->money->totals([$locationId], ...$range)['returned'],
            'drawers' => $this->days->shifts($locationId, $range)->filter(fn (array $shift): bool => abs($shift['amount']) >= 0.01)->groupBy('name')
                ->map(fn (Collection $shifts, string $name): array => ['name' => $name, 'amount' => round($shifts->sum('amount'), 2), 'count' => $shifts->count()])->sortBy('amount')->values(),
            'given' => $this->days->given($locationId, $range),
        ] + $this->when($locationId, $range, $from, $to) + $this->dishes($locationId, $from, $to, $withProfit)
            + ($withProfit ? $this->profit($locationId, $from, $to) : []);
    }

    /** Sales by day, weekday, hour and by who took the order. */
    private function when(int $locationId, array $range, string $from, string $to): array
    {
        // Thousands of invoices: the two zones are read once.
        [$utc, $zone] = [new \DateTimeZone('UTC'), new \DateTimeZone(BusinessTime::timezone())];
        $rows = Invoice::query()->where('invoices.status', 'active')->leftJoin('orders', fn ($join) => $join->on('orders.id', '=', 'invoices.order_id')->where('invoices.order_type', 'order'))
            ->where('invoices.location_id', $locationId)->where('invoices.issued_at', '>=', $range[0])->where('invoices.issued_at', '<', $range[1])
            ->toBase()->get(['invoices.issued_at', 'invoices.total_amount', 'orders.created_by', 'orders.order_source'])
            ->map(function (object $row) use ($utc, $zone): object {
                $time = (new \DateTimeImmutable($row->issued_at, $utc))->setTimezone($zone);
                [$row->day, $row->hour, $row->amount] = [$time->format('Y-m-d'), (int) $time->format('G'), (float) $row->total_amount];

                return $row;
            });
        $byDay = $rows->groupBy('day');
        $days = collect();
        for ($day = CarbonImmutable::parse($from); $day->toDateString() <= $to; $day = $day->addDay()) {
            $sold = $byDay[$day->toDateString()] ?? collect();
            $days->push(['date' => $day->toDateString(), 'weekday' => $day->dayOfWeek, 'invoices' => $sold->count(), 'amount' => round($sold->sum('amount'), 2)]);
        }
        $names = $this->days->people($rows->pluck('created_by'));
        // The restaurant's evening runs past midnight, so its day starts at six here.
        $hours = $rows->groupBy('hour');

        return [
            'days' => $days,
            // A day the restaurant was closed does not lower the average of its weekday.
            'weekdays' => $days->where('invoices', '>', 0)->groupBy('weekday')->map(fn (Collection $same, int $day): array => ['weekday' => $day,
                'name' => CarbonImmutable::now()->startOfWeek(CarbonImmutable::SUNDAY)->addDays($day)->locale('ar')->dayName, 'days' => $same->count(),
                'average' => round($same->avg('amount'), 2)])->sortByDesc('average')->values(),
            'hours' => collect(range(6, 29))->map(fn (int $hour): array => ['hour' => $hour % 24, 'invoices' => ($hours[$hour % 24] ?? collect())->count(),
                'amount' => round(($hours[$hour % 24] ?? collect())->sum('amount'), 2)]),
            'sellers' => $rows->groupBy(fn (object $row): string => $row->order_source === 'customer_menu' ? 'طلبات المنيو' : ($names[$row->created_by] ?? 'غير مسجّل'))
                ->map(fn (Collection $sold, string $name): array => ['name' => $name, 'invoices' => $sold->count(), 'amount' => round($sold->sum('amount'), 2)])
                ->sortByDesc('amount')->values(),
        ];
    }

    /** What was sold, the most first, and by category. */
    private function dishes(int $locationId, string $from, string $to, bool $withProfit): array
    {
        $usage = $this->usage->forPeriod($locationId, $from, $to);
        $categories = Product::withTrashed()->with('category')->whereIn('id', $usage['dishes']->pluck('product_id'))->get()
            ->mapWithKeys(fn (Product $product): array => [$product->id => $product->category?->name_ar ?: ($product->category?->name ?? 'بدون تصنيف')]);

        return [
            'dishes' => $usage['dishes']->map(fn (array $dish): array => ['category' => $categories[$dish['product_id']] ?? 'بدون تصنيف'] + ($withProfit ? $dish : ['cost' => null] + $dish)),
            'categories' => $usage['dishes']->groupBy(fn (array $dish): string => $categories[$dish['product_id']] ?? 'بدون تصنيف')
                ->map(fn (Collection $dishes, string $name): array => ['name' => $name, 'amount' => round($dishes->sum('revenue'), 2), 'quantity' => $dishes->sum('quantity')])
                ->sortByDesc('amount')->values(),
        ] + ($withProfit ? ['usage' => $usage] : []);
    }

    private function profit(int $locationId, string $from, string $to): array
    {
        $start = CarbonImmutable::parse($from, BusinessTime::timezone())->startOfDay();
        $end = CarbonImmutable::parse($to, BusinessTime::timezone())->endOfDay();

        $summary = $this->profit->summary([$locationId], $start, $end);

        return [
            'profit' => $summary,
            'unposted' => (float) $this->profit->unpostedCosts([$locationId], $from, $to)->sum(),
            'expenses' => $this->profit->expensesByCategory([$locationId], $start, $end)->filter(fn ($row): bool => abs((float) $row->amount) >= 0.01)
                ->map(fn ($row): array => ['name' => $row->name, 'amount' => round((float) $row->amount, 2)])->values(),
            'setup' => round((float) Expense::query()->where('location_id', $locationId)->where('status', 'posted')
                ->whereHas('category', fn ($category) => $category->where('classification', ExpenseCategoryType::Setup->value))->sum('amount'), 2),
            'salaries' => (bool) ($summary['books'] ?? null) && $summary['books']['lines']->contains('code', '6100'),
        ];
    }
}
