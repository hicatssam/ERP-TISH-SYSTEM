<?php

namespace App\Services\Assistant;

use App\Enums\ExpenseCategoryType;
use App\Enums\ExpenseStatus;
use App\Models\Expense;
use App\Models\Location;
use App\Models\User;
use App\Services\Finance\ProfitabilityService;
use App\Services\Inventory\MenuDeductionService;
use App\Services\Inventory\RecipeUsageService;
use App\Services\Inventory\TishCurrentStockService;
use App\Services\Reports\DaySummaryService;
use App\Services\Reports\MonthReportService;
use App\Services\Restaurant\OrderFeedback;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\ArabicDate;
use App\Support\BusinessTime;
use App\Support\SmartNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The assistant's answers about the work of a branch. It has no figures of its own: each
 * one comes from the service behind the page it links to, so both always say the same.
 */
class AssistantBusinessService
{
    public function __construct(
        private readonly AssistantAccessService $access,
        private readonly RestaurantContextService $context,
        private readonly DaySummaryService $days,
        private readonly MonthReportService $months,
        private readonly ProfitabilityService $profit,
        private readonly RecipeUsageService $usage,
        private readonly TishCurrentStockService $stock,
        private readonly MenuDeductionService $menu,
        private readonly OrderFeedback $feedback,
    ) {}

    /** The caller has already checked that the user may ask about this topic. */
    public function answer(User $user, string $intent, string $period, ?string $subject): array
    {
        $location = $this->context->resolveLocation($user);
        $limit = $this->access->maxItems($user);
        $answer = match ($intent) {
            'summary' => in_array($period, ['month', 'last_month'], true) ? $this->month($location, $period) : $this->day($location, $period),
            'sales' => $this->sales($location, $period),
            'profit' => $this->profit($user, $location, $period),
            'top_items' => $this->topItems($location, $period, $limit),
            'expenses' => $this->expenses($location, $period, $limit),
            'given' => $this->given($location, $period, $limit),
            'shopping' => $this->shopping($location, $limit),
            'stock_item' => $this->stockItem($location, (string) $subject, $limit),
            'dish_cost' => $this->dishCost($location, (string) $subject, $limit),
            'feedback' => $this->opinions($location, $period),
        };
        if ($this->context->selectableLocations($user)->count() > 1) {
            $answer['message'] = $location->name.' — '.$answer['message'];
        }

        return $answer + ['items' => [], 'rows' => []];
    }

    private function day(Location $location, string $period): array
    {
        $date = $period === 'yesterday' ? CarbonImmutable::parse(BusinessTime::today())->subDay()->toDateString() : BusinessTime::today();
        $day = $this->days->forDay($location->id, $date);
        $sum = fn (string $list): float => round((float) $day[$list]->sum('amount'), 2);
        $drawer = round((float) $day['shifts']->sum('amount'), 2);

        return [
            'message' => ($period === 'yesterday' ? 'ملخص أمس' : 'ملخص اليوم').': '.($day['sales']['invoices'] === 0 ? 'لا توجد مبيعات.'
                : 'المبيعات '.$this->money($day['sales']['total']).'، وعدد الفواتير '.number_format($day['sales']['invoices'])
                    .($day['change'] === null ? '.' : '، '.DaySummaryService::change($day['change'], $date === BusinessTime::today()).'.')),
            'rows' => $this->rows([
                ['متوسط الفاتورة', $day['sales']['average'] > 0 ? $this->money($day['sales']['average']) : null],
                ...$day['money']->map(fn (array $row): array => [$row['name'], $this->money($row['amount'])])->all(),
                ['غير مدفوع', $day['sales']['remaining'] >= 0.01 ? $this->money($day['sales']['remaining']) : null],
                ['خصومات', $sum('discounts') > 0 ? $this->money($sum('discounts')) : null],
                ['ضيافة', $sum('free') > 0 ? $this->money($sum('free')) : null],
                ['طلبات ملغاة', $day['cancelled']->isNotEmpty() ? $day['cancelled']->count().' بقيمة '.$this->money($sum('cancelled')) : null],
                ['هدر وتلف', $sum('waste') > 0 ? $this->money($sum('waste')) : null],
                ['فرق الصندوق', abs($drawer) >= 0.01 ? ($drawer < 0 ? 'ناقص ' : 'زائد ').$this->money(abs($drawer)) : null],
                ['ارتفع سعرها', $day['dearer']->isNotEmpty() ? $day['dearer']->pluck('name')->take(3)->implode('، ') : null],
            ]),
            'items' => [$this->link('فتح ملخص اليوم', route('reports.day', ['date' => $date, 'location_id' => $location->id]))],
        ];
    }

    private function month(Location $location, string $period): array
    {
        $month = $this->monthOf($period);
        $report = $this->months->forMonth($location->id, $month, false);
        $best = $report['days']->sortByDesc('amount')->first();
        $hour = $report['hours']->sortByDesc('amount')->first();
        $worked = $report['days']->where('invoices', '>', 0)->count();

        return [
            'message' => 'ملخص '.$this->monthName($month).': '.($report['sales']['invoices'] === 0 ? 'لا توجد مبيعات.'
                : 'المبيعات '.$this->money($report['sales']['total']).'، وعدد الفواتير '.number_format($report['sales']['invoices'])
                    .($report['change'] === null ? '.' : '، '.$this->change($report['change'], $report['open'] ? 'الأيام نفسها من الشهر السابق' : 'الشهر السابق').'.')),
            'rows' => $report['sales']['invoices'] === 0 ? [] : $this->rows([
                ['متوسط يوم العمل', $worked > 0 ? $this->money($report['sales']['total'] / $worked) : null],
                ['متوسط الفاتورة', $this->money($report['sales']['average'])],
                ['أفضل يوم', $best && $best['amount'] > 0 ? ArabicDate::date($best['date']).' — '.$this->money($best['amount']) : null],
                ['أقوى أيام الأسبوع', ($day = $report['weekdays']->first()) ? $day['name'].' بمتوسط '.$this->money($day['average']) : null],
                ['ساعة الذروة', $hour && $hour['amount'] > 0 ? $this->hour($hour['hour']) : null],
                ['أكثر الأصناف مبيعًا', $report['dishes']->sortByDesc('quantity')->take(3)->pluck('name')->implode('، ') ?: null],
            ]),
            'items' => [$this->link('فتح تقرير الشهر', route('reports.month', ['month' => $month, 'location_id' => $location->id]))],
        ];
    }

    /** Any period but the open day, beside the period of the same length before it. */
    private function sales(Location $location, string $period): array
    {
        [$from, $to] = $this->between($period);
        $first = match ($period) {
            'month', 'last_month' => $from->subMonth(),
            'week' => $from->subWeek(),
            default => $from->subDay(),
        };
        $range = $this->bounds($from, $to);
        $before = [BusinessTime::dayBounds($first->toDateString())[0], $range[0]];
        if ($to->toDateString() === BusinessTime::today()) {
            // What is still open is compared up to the same hour, as the month report does.
            $before[1] = min($before[1], BusinessTime::fromLocal($first->toDateString().' '.BusinessTime::now()->format('H:i:s'))->addDays((int) $from->diffInDays($to)));
        }
        $now = $this->days->sales($location->id, $range);
        $last = $this->days->sales($location->id, $before)['total'];
        $than = ['month' => 'الأيام نفسها من الشهر السابق', 'last_month' => 'الشهر الذي قبله', 'week' => 'الأيام نفسها من الأسبوع السابق'][$period] ?? 'اليوم الذي قبله';

        return [
            'message' => 'المبيعات '.$this->label($period).': '.($now['invoices'] === 0 ? 'لا توجد' : $this->money($now['total']).'، وعدد الفواتير '.number_format($now['invoices']))
                .($last > 0 && $now['invoices'] > 0 ? '، '.$this->change((int) round(($now['total'] - $last) / $last * 100), $than) : '').'.',
            'rows' => $this->rows([
                ['متوسط الفاتورة', $now['average'] > 0 ? $this->money($now['average']) : null],
                ['غير مدفوع', $now['remaining'] >= 0.01 ? $this->money($now['remaining']) : null],
                ['مبيعات '.$than, $last > 0 ? $this->money($last) : null],
            ]),
        ];
    }

    private function profit(User $user, Location $location, string $period): array
    {
        $month = $this->monthOf($period);
        $report = $this->months->forMonth($location->id, $month, true);
        $books = $this->profit->booksFor($user, $report['profit']['books']);
        $sure = $books && $report['profit']['is_profit_reliable'];
        $estimate = MonthReportService::estimate($report);
        $missing = collect(MonthReportService::missing($report))->pluck('text')->unique();
        $name = $this->monthName($month);

        return [
            'message' => match (true) {
                (bool) $sure => 'صافي '.($books['net'] < 0 ? 'خسارة ' : 'ربح ').$name.': '.$this->money(abs($books['net'])).'.',
                $estimate !== null => 'الربح التقديري لـ'.$name.': '.($estimate < 0 ? 'خسارة ' : '').$this->money(abs($estimate)).'، من وصفات وأسعار اليوم.',
                default => 'ربح '.$name.' غير معروف بعد، لأن بعض البيانات ناقصة.',
            },
            'rows' => $this->rows([
                ['المبيعات', $this->money($report['sales']['total'])],
                ['تكلفة المواد', $report['usage']['cost'] > 0 ? $this->money($report['usage']['cost']).($report['usage']['known'] < $report['usage']['revenue'] ? ' (للأصناف المعروفة فقط)' : '') : null],
                ['المصروفات والرواتب والهدر', $books ? $this->money($books['other']) : null],
                ['تأسيس المشروع (غير مخصوم)', $report['setup'] > 0 ? $this->money($report['setup']) : null],
                ...($sure ? [] : $missing->map(fn (string $text): array => ['ينقص', $text])->all()),
            ]),
            'items' => $user->can('reports.view') || $user->isAdmin()
                ? [$this->link('فتح تقرير الشهر', route('reports.month', ['month' => $month, 'location_id' => $location->id]))] : [],
        ];
    }

    private function topItems(Location $location, string $period, int $limit): array
    {
        $period = $period === 'none' ? 'month' : $period;
        [$from, $to] = $this->between($period);
        $dishes = $this->usage->forPeriod($location->id, $from->toDateString(), $to->toDateString())['dishes']->sortByDesc('quantity')->values();
        $row = fn (array $dish): array => [$dish['name'], SmartNumber::format($dish['quantity'], 2).' — '.$this->money($dish['revenue'])];
        $top = $dishes->take($limit);
        $few = $dishes->slice($top->count())->reverse()->take(3);

        return [
            'message' => $dishes->isEmpty() ? 'لا توجد مبيعات '.$this->label($period).'.'
                : 'أكثر الأصناف مبيعًا '.$this->label($period).': '.$dishes[0]['name'].'.'.($few->isEmpty() ? '' : ' والأقل: '.$few->pluck('name')->implode('، ').'.'),
            'rows' => $this->rows($top->map($row)->all()),
        ];
    }

    private function expenses(Location $location, string $period, int $limit): array
    {
        $period = $period === 'none' ? 'month' : $period;
        [$from, $to] = $this->between($period);
        $all = Expense::query()->where('location_id', $location->id)
            ->whereHas('category', fn ($category) => $category->where('classification', '!=', ExpenseCategoryType::Setup->value));
        $kinds = (clone $all)->where('status', ExpenseStatus::Posted)->whereDate('expense_date', '>=', $from->toDateString())->whereDate('expense_date', '<=', $to->toDateString())
            ->with('category')->get()->groupBy('expense_category_id')
            ->map(fn (Collection $rows): array => ['name' => $rows->first()->category->name, 'amount' => (float) $rows->sum('amount')])->sortByDesc('amount');
        $waiting = Expense::query()->where('location_id', $location->id)->whereIn('status', [ExpenseStatus::Submitted, ExpenseStatus::Approved])->count();

        return [
            'message' => 'المصروفات '.$this->label($period).': '.($kinds->isEmpty() ? 'لا يوجد شيء مسجّل.' : $this->money($kinds->sum('amount')).'.')
                .($waiting > 0 ? " مصروفات تنتظر الموافقة: {$waiting}." : ''),
            'rows' => $this->rows($kinds->take($limit)->map(fn (array $kind): array => [$kind['name'], $this->money($kind['amount'])])->values()->all()),
            'items' => [$this->link('فتح المصروفات', route('costing.expenses.index', ['date_from' => $from->toDateString(), 'date_to' => $to->toDateString()]))],
        ];
    }

    private function given(Location $location, string $period, int $limit): array
    {
        [$from, $to] = $this->between($period);
        $given = $this->days->given($location->id, $this->bounds($from, $to));
        $names = ['discounts' => 'خصومات', 'free' => 'ضيافة', 'cancelled' => 'طلبات ملغاة', 'removed' => 'أصناف محذوفة', 'waste' => 'هدر وتلف'];
        $found = collect($names)->filter(fn (string $name, string $list): bool => $given[$list]->isNotEmpty());
        $people = collect($given)->flatten(1)->filter(fn (array $row): bool => (bool) $row['by'])->groupBy('by')
            ->map(fn (Collection $rows): float => (float) $rows->sum('amount'))->sortDesc()->take(min(3, $limit));

        return [
            'message' => $found->isEmpty() ? 'لا توجد خصومات أو إلغاءات أو هدر '.$this->label($period).'.' : 'الخصومات والإلغاءات والهدر '.$this->label($period).':',
            'rows' => $this->rows([
                ...$found->map(fn (string $name, string $list): array => [$name, $given[$list]->count().' بقيمة '.$this->money((float) $given[$list]->sum('amount'))])->values()->all(),
                ...$people->map(fn (float $amount, string $name): array => ['نفّذها '.$name, $this->money($amount)])->values()->all(),
            ]),
            'items' => $from->eq($to) ? [$this->link('فتح ملخص اليوم', route('reports.day', ['date' => $from->toDateString(), 'location_id' => $location->id]))]
                : [$this->link('فتح تقرير الشهر', route('reports.month', ['month' => $from->format('Y-m'), 'location_id' => $location->id]))],
        ];
    }

    private function shopping(Location $location, int $limit): array
    {
        $list = $this->stock->shoppingList($location->id)->filter(fn (array $row): bool => $row['daily'] > 0 || $row['minimum'] > 0)->values();

        return [
            'message' => $list->isEmpty() ? 'لا توجد مواد تحتاج إلى شراء الآن.'
                : "مواد تحتاج إلى شراء: {$list->count()}".($list->count() > $limit ? "، وهذه الأكثر حاجة ({$limit}):" : ':'),
            'rows' => $this->rows($list->take($limit)->map(fn (array $row): array => [$row['name'], $this->quantity($row)
                .($row['buy_quantity'] > 0 ? '، المقترح '.SmartNumber::format($row['buy_quantity'], 2).' '.$row['unit'] : '')])->all()),
            'items' => [$this->link('فتح قائمة الشراء', route('inventory.shopping', ['location_id' => $location->id]))],
        ];
    }

    private function stockItem(Location $location, string $subject, int $limit): array
    {
        // The materials first; a drink or another ready item only when no material has this name.
        $found = collect();
        foreach ($this->stock->items($location->id, false)->filter(fn (array $row): bool => $row['on_hand'] != 0 || ($row['active'] && $row['kind'] !== 'finished'))
            ->sortBy(fn (array $row): bool => $row['kind'] === 'finished')->groupBy(fn (array $row): string => $row['kind'] === 'finished' ? 'ready' : 'material') as $items) {
            $items = $items->keyBy('product_id');
            $found = $items->only(AssistantQuestion::matching($subject, $items->map(fn (array $row): string => $row['name'].' '.$row['name_en'])))->values();
            if ($found->isNotEmpty()) {
                break;
            }
        }

        return [
            'message' => match (true) {
                $found->isEmpty() => "لم أجد في المخزون مادة باسم «{$subject}».",
                $found->count() === 1 => $found[0]['name'].': '.$this->quantity($found[0]).'.',
                default => "المواد المطابقة: {$found->count()}".($found->count() > $limit ? "، وهذه أول {$limit}:" : ':'),
            },
            'rows' => $found->count() < 2 ? [] : $this->rows($found->take($limit)->map(fn (array $row): array => [$row['name'], $this->quantity($row)])->all()),
            'items' => [$this->link('فتح المخزون', route('inventory.index', ['location_id' => $location->id]))],
        ];
    }

    private function dishCost(Location $location, string $subject, int $limit): array
    {
        $rows = $this->menu->rows($location)->keyBy('id');
        $links = [$this->link('فتح خصم المنيو وتكلفته', route('inventory.menu', ['location_id' => $location->id]))];
        $found = $subject === '' ? collect() : $rows->only(AssistantQuestion::matching($subject, $rows->pluck('name', 'id')))->values();
        if ($found->isNotEmpty()) {
            return [
                'message' => $found->count() === 1 ? 'تكلفة «'.$found[0]['name'].'» بأسعار اليوم:' : "تكلفة الأصناف المطابقة بأسعار اليوم ({$found->count()}):",
                'rows' => $this->rows($this->menu->withCosts($found->take($limit), $location)->flatMap(fn (array $row): array => $row['costs'] === []
                    ? [[$row['name'], 'بلا وصفة جاهزة']]
                    : array_map(fn (array $cost): array => [trim($row['name'].' '.$cost['size']), $cost['cost'] === null
                        ? 'ينقص: '.implode('، ', array_slice($cost['missing'], 0, 3))
                        : $this->money($cost['cost']).($cost['share'] === null ? '' : " — {$cost['share']}% من سعر البيع {$this->money($cost['price'])}")], $row['costs']))->all()),
                'items' => $links,
            ];
        }
        $fix = $rows->where('state', MenuDeductionService::FIX)->sortByDesc('sold')->values();

        return [
            'message' => $fix->isEmpty() ? 'كل أصناف المنيو لها وصفة جاهزة.' : "أصناف بلا وصفة جاهزة: {$fix->count()}، والأكثر مبيعًا منها أولًا:",
            'rows' => $this->rows($fix->take($limit)->map(fn (array $row): array => [$row['name'], $row['sold'] > 0
                ? 'بيع '.SmartNumber::format($row['sold'], 2).' في '.MenuDeductionService::DAYS.' يومًا' : 'لم يُبع مؤخرًا'])->all()),
            'items' => $links,
        ];
    }

    private function opinions(Location $location, string $period): array
    {
        $period = $period === 'none' ? 'month' : $period;
        $from = $this->between($period)[0];
        // The report runs from a day until now, so a past month is told from its first day.
        $report = $this->feedback->report($location->id, $from->shiftTimezone(BusinessTime::timezone()));

        return [
            'message' => $report['count'] === 0 ? 'لا توجد آراء من الزبائن منذ '.ArabicDate::date($from->toDateString()).'.'
                : "متوسط تقييم الزبائن {$report['average']} من 5 منذ ".ArabicDate::date($from->toDateString())."؛ عدد الآراء: {$report['count']}، والشكاوى: {$report['complaints']}.",
            'rows' => $this->rows([
                ...$report['reasons']->map(fn (array $reason): array => ['سبب: '.$reason['label'], (string) $reason['count']])->all(),
                ...$report['dishes']->take(3)->map(fn (object $dish): array => ['في طلبات فيها '.$dish->name, "{$dish->complaints} شكوى من {$dish->orders}"])->all(),
            ]),
            'items' => [$this->link('فتح آراء الزبائن', route('restaurant.menu.feedback.index', ['location_id' => $location->id]))],
        ];
    }

    private function quantity(array $row): string
    {
        return SmartNumber::format($row['available'], 3).' '.$row['unit']
            .($row['available'] > 0 && $row['days_left'] !== null ? ' — تكفي '.TishCurrentStockService::daysLabel((int) $row['days_left']) : '');
    }

    /** @return array{0:CarbonImmutable, 1:CarbonImmutable} the first and last day, never after today */
    private function between(string $period): array
    {
        $today = CarbonImmutable::parse(BusinessTime::today());

        return match ($period) {
            'yesterday' => [$today->subDay(), $today->subDay()],
            'week' => [$today->startOfWeek()->startOfDay(), $today],
            'month' => [$today->startOfMonth(), $today],
            'last_month' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()->subDay()],
            default => [$today, $today],
        };
    }

    private function bounds(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return [BusinessTime::dayBounds($from->toDateString())[0], BusinessTime::dayBounds($to->toDateString())[1]];
    }

    private function monthOf(string $period): string
    {
        return $this->between($period === 'last_month' ? 'last_month' : 'month')[0]->format('Y-m');
    }

    private function monthName(string $month): string
    {
        $first = CarbonImmutable::parse($month.'-01');

        return $first->locale('ar')->monthName.' '.$first->year;
    }

    private function label(string $period): string
    {
        return ['yesterday' => 'أمس', 'week' => 'هذا الأسبوع', 'month' => 'هذا الشهر', 'last_month' => 'الشهر الماضي'][$period] ?? 'اليوم';
    }

    private function change(int $percent, string $than): string
    {
        return $percent === 0 ? 'مثل '.$than : ($percent > 0 ? 'أعلى ' : 'أقل ').abs($percent).'% من '.$than;
    }

    private function hour(int $hour): string
    {
        return ($hour % 12 ?: 12).' '.($hour < 12 ? 'صباحًا' : 'مساءً');
    }

    private function money(float $amount): string
    {
        return '₪'.SmartNumber::format($amount, 2);
    }

    private function link(string $label, string $url): array
    {
        return ['label' => $label, 'url' => $url, 'meta' => null];
    }

    /** @param array<int, array{0:string, 1:?string}> $rows @return list<array{label:string, value:string}> those that have something to say */
    private function rows(array $rows): array
    {
        return array_values(array_map(fn (array $row): array => ['label' => $row[0], 'value' => $row[1]], array_filter($rows, fn (array $row): bool => $row[1] !== null)));
    }
}
