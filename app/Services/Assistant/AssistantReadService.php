<?php

namespace App\Services\Assistant;

use App\Enums\CakeOrderStatus;
use App\Models\AttendanceRecord;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\IncomingBankTransfer;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\ShowroomCakeRequest;
use App\Models\ShowroomSweetsRequest;
use App\Models\SpecialCakeOrder;
use App\Models\User;
use App\Services\Finance\MoneyReceivedService;
use App\Support\BusinessTime;
use App\Support\SmartNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Every query is scoped again after the model chooses an intent. No arbitrary SQL or writes. */
class AssistantReadService
{
    public function __construct(
        private readonly AssistantAccessService $access,
        private readonly AssistantBusinessService $business,
    ) {}

    public function suggestions(User $user): array
    {
        return $this->offered($user, [
            ['summary', 'ملخص اليوم'],
            ['sales_compare', 'مبيعات اليوم مقارنة بالأمس'],
            ['top_items', 'ما أكثر الأصناف مبيعًا هذا الشهر؟'],
            ['profit', 'كم ربح هذا الشهر؟'],
            ['shopping', 'ما المواد التي يجب شراؤها؟'],
            ['low_stock', 'ما المنتجات التي قاربت على النفاد؟'],
            ['expenses', 'كم مصروفات هذا الشهر؟'],
            ['dish_cost', 'ما الأصناف التي بلا وصفة؟'],
            ['feedback', 'ما رأي الزبائن هذا الشهر؟'],
            ['transfers', 'كم حوالة تنتظر التحقق؟'],
            ['payroll', 'ما صافي دورة الرواتب الأخيرة؟'],
            ['priorities', 'هل توجد مشكلات تحتاج إلى تدخل الآن؟'],
        ]);
    }

    /** What is likely to be asked next, so the answer can be followed with one press. */
    private function next(User $user, string $intent, string $period): array
    {
        $other = fn (string $now, string $before): string => in_array($period, ['last_month', 'yesterday'], true) ? $now : $before;

        return $this->offered($user, match ($intent) {
            'summary' => in_array($period, ['month', 'last_month'], true)
                ? [['summary', $other('ملخص هذا الشهر', 'ملخص الشهر الماضي')], ['profit', $other('كم ربح الشهر الماضي؟', 'كم ربح هذا الشهر؟')], ['given', 'خصومات وهدر هذا الشهر']]
                : [['summary', $other('ملخص اليوم', 'ملخص أمس')], ['summary', 'ملخص هذا الشهر'], ['top_items', 'أكثر الأصناف مبيعًا اليوم']],
            'sales_compare' => [['sales_compare', 'مبيعات هذا الأسبوع'], ['sales_compare', $other('مبيعات هذا الشهر', 'مبيعات الشهر الماضي')], ['summary', 'أكثر يوم مبيعًا هذا الشهر']],
            'profit' => [['profit', $other('كم ربح هذا الشهر؟', 'كم ربح الشهر الماضي؟')], ['expenses', 'كم مصروفات هذا الشهر؟'], ['dish_cost', 'ما الأصناف التي بلا وصفة؟']],
            'top_items' => [['top_items', $other('أكثر الأصناف مبيعًا هذا الشهر', 'أكثر الأصناف مبيعًا الشهر الماضي')], ['dish_cost', 'ما الأصناف التي بلا وصفة؟']],
            'expenses' => [['expenses', $other('مصروفات هذا الشهر', 'مصروفات الشهر الماضي')], ['profit', 'كم ربح هذا الشهر؟']],
            'given' => [['given', 'خصومات وهدر هذا الشهر'], ['summary', 'ملخص اليوم']],
            'shopping', 'low_stock', 'stock_item', 'priorities' => [['shopping', 'ما المواد التي يجب شراؤها؟'], ['low_stock', 'ما المنتجات التي قاربت على النفاد؟']],
            'dish_cost' => [['dish_cost', 'ما الأصناف التي بلا وصفة؟'], ['top_items', 'ما أكثر الأصناف مبيعًا هذا الشهر؟']],
            'orders', 'invoices', 'payments' => [['summary', 'ملخص اليوم'], ['sales_compare', 'مبيعات اليوم مقارنة بالأمس']],
            default => [],
        });
    }

    /** @param list<array{0:string, 1:string}> $questions @return list<string> those the user may ask */
    private function offered(User $user, array $questions): array
    {
        $allowed = $this->access->allowedIntents($user);

        return array_values(array_unique(array_column(array_filter($questions, fn (array $row): bool => in_array($row[0], $allowed, true)), 1)));
    }

    public function answer(User $user, array $plan): array
    {
        $intent = $plan['intent'] ?? 'unknown';
        if ($intent === 'unknown' || ! in_array($intent, AssistantPlanner::INTENTS, true)) {
            return $this->result('أقرأ بيانات النظام وأحللها فقط، ولا أضيف أو أعدّل شيئًا. جرّب أحد هذه الأسئلة:') + ['suggestions' => array_slice($this->suggestions($user), 0, 6)];
        }

        abort_unless($this->allowed($user, $intent), 403, 'لا تملك صلاحية الاطلاع على هذه البيانات.');

        $period = $plan['period'] ?? 'none';
        $focus = $plan['focus'] ?? 'summary';
        $hour = $plan['hour'] ?? null;
        $payrollMonth = isset($plan['payroll_month'])
            ? (int) $plan['payroll_month']
            : null;
        $payrollYear = isset($plan['payroll_year'])
            ? (int) $plan['payroll_year']
            : null;

        if ($intent === 'sales_compare' && (in_array($period, ['week', 'month', 'last_month'], true) || ($period === 'yesterday' && ($plan['own'] ?? false)))) {
            $intent = 'sales';
        }

        $answer = match ($intent) {
            'sales', 'summary', 'profit', 'top_items', 'expenses', 'given', 'shopping', 'stock_item', 'dish_cost', 'feedback' => $this->business->answer($user, $intent, $period, $plan['subject'] ?? null),
            'low_stock' => $this->lowStock($user),
            'orders' => $this->orders($user, $period),
            'sales_compare' => $this->salesCompare($user),
            'payments' => $this->payments($user, $period),
            'invoices' => $this->invoices($user, $period),
            'transfers' => $this->transfers($user, $period),
            'attendance' => $this->attendance($user, $period),
            'payroll' => $this->payroll($user, $payrollMonth, $payrollYear, $focus),
            'priorities' => $this->priorities($user),
            'reports' => $this->reportSummary($user, $period),
            default => $this->result('لم أفهم السؤال. جرّب صياغة أقصر.'),
        };

        // Never the question that was just answered, whatever words it was asked with.
        $asked = [$plan['intent'], $period === 'none' ? 'today' : $period, $plan['subject'] ?? null];
        $next = array_filter($this->next($user, $plan['intent'], $period), function (string $question) use ($asked): bool {
            $read = app(AssistantQuestion::class)->plan($question);

            return $read === null || [$read['intent'], $read['period'] === 'none' ? 'today' : $read['period'], $read['subject']] !== $asked;
        });

        return $answer + ['suggestions' => array_values($next)];
    }

    private function allowed(User $user, string $intent): bool
    {
        return $this->access->canIntent($user, $intent);
    }

    private function locationIds(User $user, bool $global = false): Collection
    {
        return ($user->isAdmin() || ($global && $user->can('financial.global.view')))
            ? Location::query()->pluck('id')->map(fn ($id) => (int) $id)
            : collect([$user->primaryLocation()?->id])->filter()->map(fn ($id) => (int) $id);
    }

    private function assignedLocationIds(User $user): Collection
    {
        return $user->employee?->locations()->pluck('locations.id')
            ->map(fn ($id) => (int) $id) ?? collect();
    }

    private function cakes(User $user, bool $activeOnly = true): Builder
    {
        $active = collect(CakeOrderStatus::cases())
            ->reject(fn ($status) => $status->isTerminal() || $status === CakeOrderStatus::Draft)
            ->map(fn ($status) => $status->value)->all();

        $query = SpecialCakeOrder::query();
        if ($activeOnly) {
            $query->whereIn('status', $active);
        }

        if (! $user->isAdmin() && ! $user->can('cake_orders.view_all')) {
            $ids = $this->assignedLocationIds($user)->all();
            $query->where(fn (Builder $q) => $q->whereIn('origin_branch_id', $ids)
                ->orWhereIn('factory_location_id', $ids));
        }

        return $query;
    }

    private function cakeDue(User $user, string $period, string $focus, ?int $hour): array
    {
        if ($hour !== null && $hour >= 1 && $hour <= 12) {
            return $this->result("تقصد الساعة {$hour} صباحًا أم مساءً؟");
        }

        $query = $this->cakes($user);
        if ($focus === 'nearest' && $period === 'none') {
            $query->whereNotNull('required_time')
                ->where(fn (Builder $q) => $q->whereDate('required_date', '>', today())
                ->orWhere(fn (Builder $today) => $today
                    ->whereDate('required_date', today())
                    ->where('required_time', '>=', now()->format('H:i:s'))));
        } else {
            [$from, $to] = $this->dates($period);
            $query->whereDate('required_date', '>=', $from->toDateString())
                ->whereDate('required_date', '<=', $to->toDateString());
        }

        if ($hour !== null) {
            $query->where('required_time', 'like', sprintf('%02d:', $hour).'%');
        }

        $count = (clone $query)->count();
        $filtered = clone $query;
        $orders = $query->orderBy('required_date')
            ->orderByRaw('required_time IS NULL')
            ->orderBy('required_time')->orderBy('id')->limit($this->access->maxItems($user))->get();
        $cards = $orders->map(fn (SpecialCakeOrder $order) => $this->item(
            'طلب '.$order->order_number,
            route('cake-orders.show', $order),
            $order->required_date?->format('Y-m-d').' '.substr((string) $order->required_time, 0, 5)
        ))->all();

        if ($focus === 'nearest') {
            return $this->result($count ? 'أقرب طلب كيك للتسليم: '.$orders->first()->order_number.'، موعده '.$orders->first()->required_date?->format('Y-m-d').' '.substr((string) $orders->first()->required_time, 0, 5).'.' : 'لا يوجد طلب كيك قادم بوقت تسليم محدد.', $cards);
        }

        $label = $this->periodLabel($period);
        $message = "عدد طلبات الكيك النشطة {$label}: {$count}.";
        if ($hour !== null) {
            $message .= ' عند الساعة '.sprintf('%02d:00', $hour).'.';
        } elseif (in_array($period, ['today', 'none'], true) && $count > 0) {
            $now = now()->format('H:i:s');
            $deadline = now()->addHours(2);
            $limit = $deadline->isSameDay(now()) ? $deadline->format('H:i:s') : '23:59:59';
            $overdue = (clone $filtered)->whereNotNull('required_time')
                ->where('required_time', '<', $now)->count();
            $soon = (clone $filtered)->whereNotNull('required_time')
                ->where('required_time', '>=', $now)
                ->where('required_time', '<=', $limit)->count();
            $message .= " مواعيد فاتت: {$overdue}؛ خلال ساعتين: {$soon}.";
        }
        $maxItems = $this->access->maxItems($user);
        if ($count > $maxItems) {
            $message .= " أعرض أول {$maxItems} حسب موعد التسليم.";
        }

        return $this->result($message, $cards);
    }

    private function cakeTopBranch(User $user): array
    {
        [$from, $to] = $this->moments('week');
        $rows = $this->cakes($user, false)->whereBetween('created_at', [$from, $to])
            ->selectRaw('origin_branch_id, COUNT(*) as requests_count')
            ->groupBy('origin_branch_id')->orderByDesc('requests_count')->limit($this->access->maxItems($user))->get();
        $names = Location::query()->whereIn('id', $rows->pluck('origin_branch_id'))->pluck('name', 'id');
        $top = $rows->first();

        return $this->result($top
            ? 'أكثر فرع طلب كيك هذا الأسبوع ضمن الطلبات المتاحة لك: '.($names[$top->origin_branch_id] ?? 'فرع غير معروف').' ('.$top->requests_count.' طلب).'
            : 'لا توجد طلبات كيك لهذا الأسبوع ضمن الفروع المتاحة لك.',
            $rows->map(fn ($row) => $this->item(($names[$row->origin_branch_id] ?? 'فرع').' · '.$row->requests_count.' طلب', route('cake-orders.index')))->all());
    }

    private function branchRequests(User $user, string $period, bool $cakes): array
    {
        $model = $cakes ? ShowroomCakeRequest::class : ShowroomSweetsRequest::class;
        $permission = $cakes ? 'showroom_cake_requests.view_all' : 'showroom_sweets_requests.view_all';
        $route = $cakes ? 'showroom-cake-requests.show' : 'showroom-sweets-requests.show';
        $label = $cakes ? 'كيك الفروع' : 'حلويات الفروع';
        [$from, $to] = $this->dates($period);
        $query = $model::query()->whereDate('needed_by', '>=', $from->toDateString())
            ->whereDate('needed_by', '<=', $to->toDateString())
            ->whereNotIn('status', ['completed', 'cancelled', 'fulfilled', 'rejected']);

        if (! $user->isAdmin() && ! $user->can($permission)) {
            $ids = $this->assignedLocationIds($user)->all();
            $query->where(fn (Builder $q) => $q->whereIn('requesting_location_id', $ids)
                ->orWhereIn('factory_location_id', $ids));
        }

        $count = (clone $query)->count();
        $rows = $query->orderBy('needed_by')->limit($this->access->maxItems($user))->get();

        return $this->result("طلبات {$label} النشطة {$this->periodLabel($period)}: {$count}.",
            $rows->map(fn ($row) => $this->item($row->request_number, route($route, $row), $row->needed_by?->format('Y-m-d')))->all());
    }

    private function lowStock(User $user): array
    {
        $query = LocationProduct::query()
            ->whereIn('location_products.location_id', $this->locationIds($user)->all())
            ->where('location_products.minimum_stock_level', '>', 0)
            ->leftJoin('inventories as stock', fn ($join) => $join
                ->on('stock.location_id', '=', 'location_products.location_id')
                ->on('stock.product_id', '=', 'location_products.product_id'))
            ->whereRaw('COALESCE(stock.quantity, 0) - COALESCE(stock.reserved_quantity, 0) <= location_products.minimum_stock_level');
        $count = (clone $query)->count();
        $rows = $query->with(['product:id,name,name_ar', 'location:id,name'])
            ->select('location_products.*')
            ->selectRaw('COALESCE(stock.quantity, 0) - COALESCE(stock.reserved_quantity, 0) as available_stock')
            ->limit($this->access->maxItems($user))->get();

        return $this->result("المنتجات عند الحد الأدنى أو أقل: {$count}.",
            $rows->map(fn ($row) => $this->item(
                ($row->product?->name_ar ?: $row->product?->name ?: 'منتج').' · '.($row->location?->name ?: 'فرع'),
                route('inventory.index', ['location_id' => $row->location_id]),
                'المتاح '.number_format(max(0, (float) $row->available_stock), 3).' / الحد '.number_format((float) $row->minimum_stock_level, 3)
            ))->all());
    }

    private function orders(User $user, string $period): array
    {
        [$from, $to] = $this->moments($period);
        $query = Order::query()->whereIn('location_id', $this->locationIds($user)->all())
            ->whereBetween('created_at', [$from, $to]);
        $count = (clone $query)->count();
        $rows = $query->latest()->limit($this->access->maxItems($user))->get();

        return $this->result("الطلبات {$this->periodLabel($period)}: {$count}.",
            $rows->map(fn (Order $order) => $this->item($order->order_number, route('orders.show', $order), $order->statusValue()))->all());
    }

    private function salesCompare(User $user): array
    {
        $ids = $this->locationIds($user, true)->all();
        $total = fn (string $period) => (float) Invoice::query()
            ->whereIn('location_id', $ids)->where('status', 'active')
            ->whereBetween('issued_at', $this->moments($period))->sum('total_amount');
        $today = $total('today');
        $yesterday = $total('yesterday');
        $difference = $today - $yesterday;

        return $this->result('مبيعات اليوم حتى الآن: '.$this->money($today).'، وأمس كاملًا: '.$this->money($yesterday).'، '
            .(abs($difference) < 0.01 ? 'بلا فرق.' : ($difference > 0 ? 'أعلى' : 'أقل').' بقيمة '.$this->money(abs($difference)).'.'),
            $user->can('reports.view') ? [$this->item('فتح التقارير', route('reports.index'))] : []);
    }

    private function payments(User $user, string $period): array
    {
        [$from, $to] = $this->moments($period);
        $locations = $this->locationIds($user, true)->all();
        $confirmed = app(MoneyReceivedService::class)->totals($locations, $from, $to)['net'];
        $pending = Payment::query()->whereIn('location_id', $locations)->where('status', 'pending_verification')
            ->whereBetween('created_at', [$from, $to])->count();

        return $this->result('المقبوض بعد المرتجعات '.$this->periodLabel($period).': '.$this->money($confirmed).'؛ دفعات تنتظر التحقق: '.$pending.'.',
            [$this->item('فتح المدفوعات', route('payments.index'))]);
    }

    private function invoices(User $user, string $period): array
    {
        [$from, $to] = $this->moments($period);
        $query = Invoice::query()->whereIn('location_id', $this->locationIds($user, true)->all())
            ->where('status', 'active')->whereBetween('issued_at', [$from, $to]);
        $count = (clone $query)->count();
        $remaining = (clone $query)->sum('remaining_amount');

        return $this->result("الفواتير النشطة {$this->periodLabel($period)}: {$count}؛ المبلغ المتبقي: ".$this->money((float) $remaining).'.',
            [$this->item('فتح الفواتير', route('invoices.index'))]);
    }

    private function transfers(User $user, string $period): array
    {
        $query = IncomingBankTransfer::query()->whereIn('location_id', $this->locationIds($user, true)->all());
        // A pending inbox is a current-state question; historical totals use the selected period.
        if ($period !== 'none') {
            [$from, $to] = $this->moments($period);
            $query->whereBetween('received_at', [$from, $to]);
        }
        $pending = (clone $query)->where('status', 'pending_verification');
        $count = (clone $pending)->count();
        $amounts = (clone $pending)
            ->selectRaw('currency_code, SUM(amount) as total_amount')
            ->groupBy('currency_code')->get()
            ->map(fn ($row) => $this->money((float) $row->total_amount, $row->currency_code))
            ->implode('، ');

        return $this->result('الحوالات المنتظرة للتحقق'.($period === 'none' ? '' : ' '.$this->periodLabel($period)).': '.$count.'، بإجمالي '.($amounts ?: '0').'.',
            [$this->item('فتح الحوالات', route('incoming-bank-transfers.index'))]);
    }

    private function attendance(User $user, string $period): array
    {
        [$from, $to] = $this->dates($period);
        $employees = Employee::query()->select('employees.id');
        if (! $user->isAdmin()) {
            $locationId = $user->primaryLocation()?->id ?? -1;
            $employees->whereHas('employeeLocations', fn (Builder $q) => $q
                ->where('location_id', $locationId)
                ->where('is_primary', true)
                ->whereNull('ended_at'));
        }
        $query = AttendanceRecord::query()
            ->whereIn('employee_id', $employees)
            ->whereDate('work_date', '>=', $from->toDateString())
            ->whereDate('work_date', '<=', $to->toDateString());
        $present = (clone $query)->where('status', 'present')->count();
        $late = (clone $query)->where('late_minutes', '>', 0)->count();

        return $this->result("سجلات الحضور {$this->periodLabel($period)}: {$present} حاضر؛ {$late} تأخروا.",
            [$this->item('فتح الحضور', route('attendance.index'))]);
    }

    private function payroll(
        User $user,
        ?int $month = null,
        ?int $year = null,
        string $focus = 'summary'
    ): array
    {
        $query = PayrollPeriod::query();
        if (! $user->isAdmin()) {
            $locationId = $user->primaryLocation()?->id;
            $query->where(function (Builder $scope) use ($locationId): void {
                $scope->whereNull('location_id');
                if ($locationId) {
                    $scope->orWhere('location_id', $locationId);
                }
            });
        }

        if ($year !== null) {
            $query->whereYear('start_date', $year);
        }

        if ($month !== null && $month >= 1 && $month <= 12) {
            $target = Carbon::create($year ?: today()->year, $month, 1);
            $query->whereDate('start_date', '<=', $target->copy()->endOfMonth()->toDateString())
                ->whereDate('end_date', '>=', $target->copy()->startOfMonth()->toDateString());
        }

        $period = $query->latest('start_date')->first();
        if (! $period) {
            $requested = $month !== null
                ? ' لشهر '.sprintf('%02d', $month).($year ? ' '.$year : '')
                : '';

            return $this->result('لا توجد دورة رواتب'.$requested.' متاحة لك. أنشئ الدورة أولًا من صفحة الرواتب.', [
                $this->item('فتح الرواتب', route('payroll.index')),
            ]);
        }
        $items = PayrollItem::query()->where('payroll_period_id', $period->id);
        if (! $user->isAdmin()) {
            $items->whereHas('employee', fn (Builder $employee): Builder => $employee->accessibleBy($user));
        }

        $currency = Currency::query()->whereKey($period->currency_id)->value('code');
        $itemCount = (clone $items)->count();
        $net = (float) (clone $items)->sum('net_salary');
        $payable = (float) (clone $items)->sum('payable_amount');
        $status = \App\Support\ArabicDisplay::status($period->status);
        $prefix = $month !== null || $year !== null ? 'دورة الرواتب المطلوبة' : 'آخر دورة رواتب متاحة';
        $message = $prefix.': '.$period->name
            .'؛ الفترة: '.($period->start_date?->format('Y-m-d') ?? '—')
            .' إلى '.($period->end_date?->format('Y-m-d') ?? '—')
            .'؛ الحالة: '.$status
            .'؛ الموظفون: '.$itemCount
            .'؛ صافي الرواتب: '.$this->money($net, $currency)
            .'؛ المتبقي للدفع: '.$this->money($payable, $currency).'.';

        if ($period->status === 'draft' || $itemCount === 0) {
            $message .= ' الدورة لم تُحتسب بعد؛ افتحها واضغط «إعادة احتساب الرواتب» لإظهار تفاصيل الموظفين.';
        }

        $links = [$this->item('فتح دورة الرواتب', route('payroll.show', $period))];
        if ($user->isAdmin() || $user->can('payroll.reports.view')) {
            $links[] = $this->item('فتح تقرير الرواتب', route('payroll.reports.index', ['period_id' => $period->id]));
        }
        if ($focus === 'list') {
            $links[] = $this->item('كشف الموظفين', route('payroll.reports.index', ['period_id' => $period->id]));
        }

        return $this->result($message, array_slice($links, 0, $this->access->maxItems($user)));
    }

    private function priorities(User $user): array
    {
        $parts = [];
        $links = [];
        if ($this->allowed($user, 'cake_due')) {
            $late = $this->cakes($user)->whereDate('required_date', '<', today())->count();
            $today = $this->cakes($user)->whereDate('required_date', today())->count();
            $parts[] = "كيك متأخر: {$late}، مطلوب اليوم: {$today}";
            $links[] = $this->item('طلبات الكيك', route('cake-orders.index'));
        }
        if ($this->allowed($user, 'low_stock')) {
            $stock = $this->lowStock($user);
            $parts[] = $stock['message'];
            $links[] = $this->item('المخزون', route('inventory.index'));
        }
        if ($this->allowed($user, 'transfers')) {
            $count = IncomingBankTransfer::query()
                ->whereIn('location_id', $this->locationIds($user, true)->all())
                ->where('status', 'pending_verification')->count();
            $parts[] = "حوالات تنتظر التحقق: {$count}";
            $links[] = $this->item('الحوالات', route('incoming-bank-transfers.index'));
        }

        if ($this->allowed($user, 'expenses')) {
            $count = Expense::query()->whereIn('location_id', $this->locationIds($user)->all())
                ->whereIn('status', ['submitted', 'approved'])->count();
            $parts[] = "مصروفات تنتظر الموافقة: {$count}";
            $links[] = $this->item('المصروفات', route('costing.expenses.index'));
        }

        foreach ([['branch_cakes', true, 'طلبات كيك الفروع'], ['branch_sweets', false, 'طلبات حلويات الفروع']] as [$intent, $cakes, $label]) {
            if ($this->allowed($user, $intent)) {
                $parts[] = $this->branchRequests($user, 'today', $cakes)['message'];
                $links[] = $this->item($label, route($cakes ? 'showroom-cake-requests.index' : 'showroom-sweets-requests.index'));
            }
        }

        return $this->result(implode('؛ ', array_map(fn (string $part) => rtrim($part, '.'), $parts)).'.', $links);
    }

    private function reportSummary(User $user, string $period): array
    {
        $messages = [];
        $links = [$this->item('فتح مركز التقارير', route('reports.index'))];

        if ($this->allowed($user, 'sales_compare')) {
            $answer = $this->salesCompare($user);
            $messages[] = 'المبيعات: '.rtrim($answer['message'], '.');
        }

        if ($this->allowed($user, 'payments')) {
            $answer = $this->payments($user, $period);
            $messages[] = 'التحصيلات: '.rtrim($answer['message'], '.');
        }

        if ($this->allowed($user, 'invoices')) {
            $answer = $this->invoices($user, $period);
            $messages[] = 'الفواتير: '.rtrim($answer['message'], '.');
        }

        if ($this->allowed($user, 'transfers')) {
            $answer = $this->transfers($user, $period);
            $messages[] = 'الحوالات: '.rtrim($answer['message'], '.');
        }

        if ($this->allowed($user, 'low_stock')) {
            $answer = $this->lowStock($user);
            $messages[] = 'المخزون: '.rtrim($answer['message'], '.');
        }

        if ($this->allowed($user, 'payroll')) {
            $answer = $this->payroll($user);
            $messages[] = 'الرواتب: '.rtrim($answer['message'], '.');
        }

        if ($this->allowed($user, 'cake_due')) {
            $answer = $this->cakeDue($user, $period, 'summary', null);
            $messages[] = 'الكيك: '.rtrim($answer['message'], '.');
        }

        if ($messages === []) {
            return $this->result('صلاحية التقارير موجودة، لكن لا توجد أقسام بيانات إضافية مفعّلة لهذا الحساب.', $links);
        }

        return $this->result(
            "ملخص التقرير {$this->periodLabel($period)}:\n• ".implode("\n• ", $messages),
            array_slice($links, 0, $this->access->maxItems($user))
        );
    }

    /** The same days as moments, for what is stored with its time. */
    private function moments(string $period): array
    {
        return array_map(fn (Carbon $time) => BusinessTime::fromLocal($time->toDateTimeString()), $this->dates($period));
    }

    /** Days of the restaurant, for columns that hold a date only. */
    private function dates(string $period): array
    {
        $day = Carbon::parse(BusinessTime::today());
        return match ($period) {
            'yesterday' => [$day->copy()->subDay()->startOfDay(), $day->copy()->subDay()->endOfDay()],
            'tomorrow' => [$day->copy()->addDay()->startOfDay(), $day->copy()->addDay()->endOfDay()],
            'week' => [$day->copy()->startOfWeek()->startOfDay(), $day->copy()->endOfWeek()->endOfDay()],
            'month' => [$day->copy()->startOfMonth(), $day->copy()->endOfMonth()],
            'last_month' => [$day->copy()->startOfMonth()->subMonth(), $day->copy()->startOfMonth()->subSecond()],
            default => [$day->copy()->startOfDay(), $day->copy()->endOfDay()],
        };
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            'yesterday' => 'أمس',
            'tomorrow' => 'غدًا',
            'week' => 'هذا الأسبوع',
            'month' => 'هذا الشهر',
            'last_month' => 'الشهر الماضي',
            default => 'اليوم',
        };
    }

    private function item(string $label, string $url, ?string $meta = null): array
    {
        return compact('label', 'url', 'meta');
    }

    private function result(string $message, array $items = []): array
    {
        return compact('message', 'items');
    }

    private function money(float $amount, ?string $currency = null): string
    {
        $code = $currency ?: Currency::query()->where('is_base', true)->value('code');

        return $code === 'ILS' ? '₪'.SmartNumber::format($amount, 2) : trim(number_format($amount, 2).' '.($code ?: ''));
    }
}
