<?php

namespace App\Services\Reports;

use App\Enums\MovementReason;
use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\PosHospitalityEvent;
use App\Models\Product;
use App\Models\Refund;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Inventory\DailyCountService;
use App\Services\Inventory\TishCurrentStockService;
use App\Services\Procurement\PurchasePriceService;
use App\Support\BusinessTime;
use App\Support\SmartNumber;
use App\Support\StockUnit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One day of a branch on one page. It has no figures of its own: each one comes from the
 * rows and the restaurant's day that its detailed report uses, so the two always agree.
 */
class DaySummaryService
{
    public function __construct(
        private readonly DailyCountService $counts,
        private readonly PurchasePriceService $prices,
        private readonly TishCurrentStockService $stock,
    ) {
    }

    /** @return array<string, mixed> */
    public function forDay(int $locationId, string $date): array
    {
        $day = BusinessTime::dayBounds($date);
        $weekAgo = BusinessTime::dayBounds(CarbonImmutable::parse($date)->subWeek()->toDateString());
        if ($date === BusinessTime::today()) {
            // A day still open is compared with the same hours, not with a whole day.
            $weekAgo[1] = CarbonImmutable::now()->subWeek();
        }
        $sales = $this->sales($locationId, $day);
        $before = $this->sales($locationId, $weekAgo)['total'];
        [$discounts, $free] = $this->given($locationId, $day);
        $lists = [
            'discounts' => $discounts, 'free' => $free, 'cancelled' => $this->cancelled($locationId, $day),
            'removed' => $this->removed($locationId, $day), 'waste' => $this->waste($locationId, $day),
        ];
        $names = User::query()->with(['employee' => fn ($employee) => $employee->withTrashed()])->whereIn('id', collect($lists)->flatten(1)->pluck('by')->filter()->unique())->get()
            ->mapWithKeys(fn (User $user): array => [$user->id => trim((string) $user->employee?->full_name) ?: $user->username]);

        return [
            'sales' => $sales,
            'change' => $before > 0 && $sales['invoices'] > 0 ? (int) round(($sales['total'] - $before) / $before * 100) : null,
            'money' => $this->money($locationId, $day),
            'returned' => round((float) $this->within(Refund::query()->returnedToCustomer()
                ->whereHas('payment', fn ($payment) => $payment->where('location_id', $locationId)), 'processed_at', $day)->sum('amount'), 2),
            'shifts' => $this->shifts($locationId, $day),
            'counts' => $this->counts($locationId, $date, $day),
            'dearer' => $this->dearer($locationId, $day),
        ] + array_map(fn (Collection $rows): Collection => $rows->sortByDesc('amount')->values()
            ->map(fn (array $row): array => ['by' => $names[$row['by']] ?? null] + $row), $lists);
    }

    /** What to buy now, as the shopping list ticks it: used at some time, or followed by an alert. @return Collection<int, string> */
    public function toBuy(int $locationId): Collection
    {
        return $this->stock->shoppingList($locationId)
            ->filter(fn (array $row): bool => $row['daily'] > 0 || $row['minimum'] > 0)->pluck('name')->values();
    }

    /**
     * The day in a few lines, or nothing when the branch did not work.
     *
     * @return array{title:string, message:string}|null
     */
    public function notice(int $locationId, string $date, string $branch = ''): ?array
    {
        $day = $this->forDay($locationId, $date);
        $sum = fn (string $list): float => round((float) $day[$list]->sum('amount'), 2);
        $money = fn (float $amount): string => '₪'.SmartNumber::format($amount, 2);
        if ($day['sales']['invoices'] === 0 && $day['cancelled']->isEmpty() && $day['waste']->isEmpty()) {
            return null;
        }
        $short = -(float) $day['counts']['differences']->where('amount', '<', 0)->sum('amount');
        $drawer = round((float) $day['shifts']->sum('amount'), 2);
        $toBuy = $this->toBuy($locationId);
        $lines = array_filter([
            "عدد الفواتير: {$day['sales']['invoices']}".($day['change'] === null ? '' : '، والمبيعات '.self::change($day['change'])),
            $sum('discounts') > 0 ? 'خصومات: '.$money($sum('discounts')) : null,
            $sum('free') > 0 ? 'ضيافة: '.$money($sum('free')) : null,
            $day['cancelled']->isNotEmpty() ? "طلبات ملغاة: {$day['cancelled']->count()} بقيمة ".$money($sum('cancelled')) : null,
            $sum('removed') > 0 ? 'أصناف حُذفت بعد الإرسال: '.$money($sum('removed')) : null,
            $day['waste']->isNotEmpty() ? 'هدر وتلف: '.$money($sum('waste')) : null,
            $short >= 0.01 ? 'نقص الجرد: '.$money($short) : null,
            abs($drawer) >= 0.01 ? ($drawer < 0 ? 'نقص الصندوق: ' : 'زيادة الصندوق: ').$money(abs($drawer)) : null,
            $day['dearer']->isNotEmpty() ? 'غلي سعرها: '.$day['dearer']->pluck('name')->take(3)->implode('، ') : null,
            $toBuy->isNotEmpty() ? "مواد للشراء: {$toBuy->count()}" : null,
        ]);

        return [
            'title' => 'ملخص '.CarbonImmutable::parse($date)->locale('ar')->dayName.' '.CarbonImmutable::parse($date)->format('d/m')
                .($branch !== '' ? " — {$branch}" : '').': مبيعات '.$money($day['sales']['total']),
            'message' => implode('. ', $lines).'.',
        ];
    }

    /** A day still open was compared up to the same hour only. */
    public static function change(int $percent, bool $open = false): string
    {
        $than = $open ? 'نفس الوقت الأسبوع الماضي' : 'نفس اليوم الأسبوع الماضي';

        return match (true) {
            $percent > 0 => "أعلى {$percent}% من {$than}",
            $percent < 0 => 'أقل '.abs($percent)."% من {$than}",
            default => "مثل {$than}",
        };
    }

    private function within($query, string $column, array $day)
    {
        return $query->where($column, '>=', $day[0])->where($column, '<', $day[1]);
    }

    private function sales(int $locationId, array $day): array
    {
        $row = $this->within(Invoice::query()->where('location_id', $locationId)->active(), 'issued_at', $day)
            ->selectRaw('COUNT(*) as invoices, SUM(CASE WHEN total_amount > 0 THEN 1 ELSE 0 END) as charged,
                SUM(total_amount) as total, SUM(remaining_amount) as remaining')->toBase()->first();

        return ['invoices' => (int) $row->invoices, 'total' => round((float) $row->total, 2), 'remaining' => round((float) $row->remaining, 2),
            'average' => $row->charged > 0 ? round((float) $row->total / $row->charged, 2) : 0.0];
    }

    /**
     * What stayed in by each way of paying, refunds taken off. Cash is worked out as on the daily cash page.
     *
     * @return Collection<int, array{name:string, amount:float}>
     */
    private function money(int $locationId, array $day): Collection
    {
        $payments = fn () => DB::table('payments as p')->where('p.location_id', $locationId)
            ->whereIn('p.status', ['confirmed', 'corrected', 'refunded']);
        $corrections = fn () => $payments()->join('payment_corrections as c', 'c.original_payment_id', '=', 'p.id');
        $change = 'c.corrected_amount - c.original_amount';
        $net = [];
        foreach ([
            [1, $payments(), 'p.paid_at', 'p.payment_method_id', 'p.amount'],
            // A corrected amount replaces the old one in place; the difference belongs to the day it was corrected.
            [-1, $corrections(), 'p.paid_at', 'p.payment_method_id', $change],
            [1, $corrections(), 'c.created_at', 'p.payment_method_id', $change],
            [1, DB::table('customer_payments as a')->where('a.location_id', $locationId)->where('a.status', 'confirmed'),
                'a.paid_at', 'a.payment_method_id', 'a.amount'],
            [-1, DB::table('refunds as r')->join('payments as p', 'p.id', '=', 'r.payment_id')->where('p.location_id', $locationId),
                'r.processed_at', 'r.payment_method_id', 'r.amount'],
        ] as [$sign, $query, $time, $method, $amount]) {
            foreach ($this->within($query, $time, $day)->groupBy($method)->selectRaw("{$method} as method, SUM({$amount}) as amount")->get() as $row) {
                $net[(int) $row->method] = ($net[(int) $row->method] ?? 0.0) + $sign * (float) $row->amount;
            }
        }
        // A method that is no longer offered still took this money.
        $names = PaymentMethod::withTrashed()->whereIn('id', array_keys($net))->get()
            ->mapWithKeys(fn (PaymentMethod $method): array => [$method->id => $method->name_ar ?: $method->name]);

        return collect($net)->map(fn (float $amount, int $id): array => [
            'name' => $names[$id] ?? 'غير محدد', 'amount' => round($amount, 2),
        ])->filter(fn (array $row): bool => $row['amount'] != 0)->sortByDesc('amount')->values();
    }

    /** @return array{0: Collection, 1: Collection} discounts, and what was given for free */
    private function given(int $locationId, array $day): array
    {
        $orders = fn () => $this->within(DB::table('invoices as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('i.order_type', 'order')->where('i.location_id', $locationId)->where('i.status', 'active')
            ->whereNull('i.deleted_at'), 'i.issued_at', $day);
        [$wholly, $discounts] = $orders()->where('i.discount_amount', '>', 0)
            ->get(['o.id', 'o.order_number', 'o.payment_arrangement', 'o.public_order_meta', 'i.discount_amount as amount'])
            ->partition(fn (object $row): bool => $row->payment_arrangement === 'complimentary');
        // A single dish given for free is on its own line, not in the discount of the invoice.
        $dishes = $orders()->join('order_items as line', 'line.order_id', '=', 'o.id')
            ->where('line.is_complimentary', true)->where('line.discount_amount', '>', 0)
            ->groupBy('o.id', 'o.order_number')->selectRaw('o.id, o.order_number, SUM(line.discount_amount) as amount')->get();
        $free = $wholly->concat($dishes)->groupBy('id');

        $reasons = ActivityLog::query()->where('record_type', 'orders')->whereIn('record_id', $discounts->pluck('id'))
            ->whereIn('action', ['restaurant.order.created', 'restaurant.pos.order_details_updated', 'restaurant.invoice.corrected'])
            ->orderBy('id')->get()
            ->filter(fn (ActivityLog $log): bool => filled($log->metadata['manual_discount_reason'] ?? null)
                || ($log->action === 'restaurant.invoice.corrected' && Arr::only($log->old_values ?? [], ['discount_type', 'discount_value'])
                    != Arr::only($log->new_values ?? [], ['discount_type', 'discount_value'])))
            ->keyBy('record_id');
        // An order given for free at the checkout keeps its reason itself; one changed later has an event.
        $events = PosHospitalityEvent::query()->whereIn('order_id', $free->keys())->orderBy('id')->get()->keyBy('order_id');
        $checkout = $wholly->mapWithKeys(fn (object $row): array => [$row->id => json_decode((string) $row->public_order_meta, true)['complimentary'] ?? []]);

        return [
            $discounts->map(fn (object $row): array => [
                'order_id' => $row->id, 'title' => $row->order_number, 'amount' => (float) $row->amount, 'by' => $reasons[$row->id]?->user_id ?? null,
                'reason' => $reasons[$row->id]?->metadata['manual_discount_reason'] ?? $reasons[$row->id]?->metadata['reason'] ?? null,
            ])->values(),
            $free->map(fn (Collection $rows, int $id): array => [
                'order_id' => $id, 'title' => $rows->first()->order_number, 'amount' => (float) $rows->sum('amount'),
                'by' => $events[$id]?->actor_id ?? $checkout[$id]['approved_by'] ?? null, 'reason' => $events[$id]?->reason ?? $checkout[$id]['reason'] ?? null,
            ])->values(),
        ];
    }

    /** Orders that already had an invoice; a draft that was dropped is not a lost sale. */
    private function cancelled(int $locationId, array $day): Collection
    {
        return $this->within(Order::query()->where('location_id', $locationId)->where('status', 'cancelled')->has('invoice'), 'cancelled_at', $day)
            ->get()->toBase()->map(fn (Order $order): array => ['order_id' => $order->id, 'title' => $order->order_number,
                'amount' => (float) $order->total_amount, 'by' => $order->cancelled_by, 'reason' => $order->cancellation_reason]);
    }

    /** Dishes taken off an order after it was sent, or off a paid invoice. */
    private function removed(int $locationId, array $day): Collection
    {
        $logs = $this->within(ActivityLog::query()->where('metadata->location_id', $locationId)->whereIn('action', [
            'restaurant.order.amended', 'restaurant.pos.kitchen_line_cancelled', 'restaurant.pos.kitchen_line_reduced', 'restaurant.invoice.corrected',
        ]), 'created_at', $day)->orderBy('id')->get()->toBase();
        $numbers = Order::withTrashed()->whereIn('id', $logs->pluck('record_id'))->pluck('order_number', 'id');
        $dishes = OrderItem::query()->whereIn('id', $logs->pluck('old_values.order_item_id')->filter())->pluck('product_name', 'id');

        return $logs->map(function (ActivityLog $log) use ($numbers, $dishes): array {
            [$old, $new, $about] = [$log->old_values ?? [], $log->new_values ?? [], $log->metadata ?? []];
            if ($log->action === 'restaurant.invoice.corrected') {
                $after = collect($new['items'] ?? [])->keyBy('id');
                $less = collect($old['items'] ?? [])->filter(fn (array $item): bool => ($after[$item['id']]['quantity'] ?? 0) < $item['quantity']);
                // Its discount is counted with the discounts, so only the dishes are compared here.
                $amount = collect($old['items'] ?? [])->sum('line_total') - $after->sum('line_total');
                $dish = $less->pluck('name')->implode('، ');
            } else {
                $amount = $new['reduction'] ?? ($about['previous_total'] ?? 0) - ($about['new_total'] ?? 0);
                $dish = $old['product_name'] ?? $dishes[$old['order_item_id'] ?? 0] ?? '';
            }

            return ['order_id' => $log->record_id, 'title' => trim($dish.' — '.($numbers[$log->record_id] ?? ''), ' —'),
                'amount' => round((float) $amount, 2), 'by' => $log->user_id, 'reason' => $about['reason'] ?? null];
        })->filter(fn (array $row): bool => $row['amount'] > 0)->values();
    }

    private function waste(int $locationId, array $day): Collection
    {
        $materials = $this->within(StockMovement::query()->with(['product' => fn ($product) => $product->withTrashed()])->where('location_id', $locationId)
            ->whereIn('reason', MovementReason::WASTED), 'created_at', $day)->get()->toBase()
            ->groupBy(fn (StockMovement $move): string => $move->product_id.$move->reason->value)
            ->map(fn (Collection $moves): array => [
                'title' => $this->name($moves->first()->product), 'amount' => round((float) $moves->sum('base_total_cost'), 2),
                'by' => $moves->first()->created_by, 'reason' => $moves->first()->reason->label().' · '
                    .StockUnit::number((float) $moves->sum('quantity')).' '.StockUnit::label($moves->first()->product?->unit),
            ])->values();
        // Prepared, then its order was cancelled: the ledger holds these at their recorded cost too.
        $dishes = $this->within(DB::table('order_inventory_consumptions as used')->join('order_items as line', 'line.id', '=', 'used.order_item_id')
            ->join('orders as o', 'o.id', '=', 'line.order_id')->where('used.location_id', $locationId), 'used.wasted_at', $day)
            ->distinct()->get(['line.id', 'line.product_name', 'line.cost_total_snapshot', 'o.id as order_id', 'o.order_number', 'o.cancelled_by'])
            ->map(fn (object $line): array => ['order_id' => $line->order_id, 'title' => $line->product_name,
                'amount' => round((float) $line->cost_total_snapshot, 2), 'by' => $line->cancelled_by, 'reason' => "من طلب ملغى {$line->order_number}"]);

        return $materials->concat($dishes);
    }

    /** @return array{done:int, asked:int, counted:int, differences: Collection} */
    private function counts(int $locationId, string $date, array $day): array
    {
        $counted = array_keys($this->counts->countedOn($locationId, $date));
        $asked = $this->counts->materials($locationId);
        $sold = $this->within(DB::table('inventory_reconciliation_deferred_settlements')->where('location_id', $locationId), 'counted_at', $day)
            ->groupBy('reconciliation_id', 'product_id')->selectRaw('reconciliation_id, product_id, SUM(settled_quantity) as quantity')->get()
            ->keyBy(fn (object $row): string => "{$row->reconciliation_id}:{$row->product_id}");
        $differences = $this->within(StockMovement::query()->with(['product' => fn ($product) => $product->withTrashed()])->where('location_id', $locationId)
            ->where('reason', MovementReason::StockCountAdjustment->value), 'created_at', $day)->get()->toBase()
            ->groupBy(fn (StockMovement $move): string => "{$move->reference_id}:{$move->product_id}")
            ->map(function (Collection $moves, string $count) use ($sold): array {
                $quantity = (float) $moves->sum(fn (StockMovement $move): float => ($move->isIncrease() ? 1 : -1) * (float) $move->quantity);
                // What the cashier sold while the stock was short is not missing.
                $quantity = $quantity < 0 ? min(0.0, $quantity + (float) ($sold[$count]->quantity ?? 0)) : $quantity;

                return ['product' => $moves->first()->product, 'quantity' => round($quantity, 3),
                    'amount' => $quantity * (float) $moves->first()->base_unit_cost];
            })
            ->groupBy(fn (array $row): int => (int) $row['product']?->id)
            ->map(fn (Collection $rows): array => ['title' => $this->name($rows->first()['product']), 'quantity' => round($rows->sum('quantity'), 3),
                'unit' => StockUnit::label($rows->first()['product']?->unit), 'amount' => round($rows->sum('amount'), 2)])
            ->filter(fn (array $row): bool => $row['quantity'] != 0)->sortBy('amount')->values();

        return ['done' => count(array_intersect($asked, $counted)), 'asked' => count($asked), 'counted' => count($counted), 'differences' => $differences];
    }

    private function dearer(int $locationId, array $day): Collection
    {
        $rises = $this->prices->risenBetween($locationId, ...$day);
        $products = Product::withTrashed()->whereIn('id', $rises->keys())->get()->keyBy('id');

        return $rises->sortByDesc('percent')->map(function (array $rise) use ($products): array {
            $product = $products[$rise['product_id']] ?? null;

            return ['name' => $this->name($product), 'text' => PurchasePriceService::describe($rise, StockUnit::label($product?->unit)), 'supplier' => $rise['supplier']];
        })->values();
    }

    private function shifts(int $locationId, array $day): Collection
    {
        return $this->within(CashSession::query()->with(['employee' => fn ($employee) => $employee->withTrashed()])->where('location_id', $locationId), 'closed_at', $day)
            ->orderBy('closed_at')->get()->toBase()->map(fn (CashSession $shift): array => [
                'name' => $shift->employee?->full_name ?: 'كاشير', 'amount' => (float) $shift->variance, 'note' => $shift->closing_note]);
    }

    private function name(?Product $product): string
    {
        return $product?->name_ar ?: ($product?->name ?: 'مادة محذوفة');
    }
}
