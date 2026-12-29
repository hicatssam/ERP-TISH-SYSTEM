<?php

namespace App\Services\Restaurant;

use App\Models\CashSession;
use App\Models\EmployeeSelfAttendanceRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AttendanceFeatureService;
use App\Services\EmployeeSelfAttendanceService;
use App\Services\Finance\CashSessionService;
use App\Services\Finance\ExpenseWorkflowService;
use App\Support\BusinessTime;
use App\Support\CashSessionPermissions;
use App\Support\PosInvoiceAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * One button on the cashier screen: attendance and the cash shift start and end
 * together, and the branch's unpaid invoices pass to whoever works next.
 */
final class PosShiftService
{
    public const SPEND = 'restaurant_pos.drawer_expense';

    public function __construct(
        private readonly AttendanceFeatureService $features,
        private readonly EmployeeSelfAttendanceService $attendance,
        private readonly CashSessionService $cash,
        private readonly ExpenseWorkflowService $expenses,
    ) {
    }

    /** @return array{available: bool, working: bool, since: ?string, asks_opening: bool, asks_closing: bool, may_spend: bool, spent: float} */
    public function state(User $user): array
    {
        $employee = $user->employee;
        $present = $this->openAttendance($user);
        $session = $this->cash->activeFor($employee);
        $since = collect([$present?->check_in_at, $session?->opened_at])->filter()->min();

        return [
            'available' => $present || $session
                || ($employee?->isActive() && ($this->features->posPunchEnabled() || $this->maySell($user, 'open_own'))),
            'working' => $present || $session,
            'since' => $since?->copy()->timezone('Asia/Gaza')->format('Y-m-d H:i'),
            'asks_opening' => ! $session && $this->maySell($user, 'open_own'),
            'asks_closing' => $session !== null && $user->can('close', $session),
            'may_spend' => $session !== null && $this->maySpend($user),
            'spent' => $session ? round((float) Expense::query()->where('cash_session_id', $session->id)->takenFromDrawer()->sum('amount'), 2) : 0.0,
        ];
    }

    public function maySpend(User $user): bool
    {
        return $user->isAdmin() || $user->checkPermissionTo(self::SPEND, 'web') || $user->can('expenses.create');
    }

    /** What can be paid from a drawer: neither salaries nor setting the project up. */
    public function spendingKinds(): Collection
    {
        return ExpenseCategory::query()->active()->whereNotIn('classification', ['setup', 'payroll'])
            ->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
    }

    /** @return string what happened, for the cashier */
    public function expense(User $user, Location $location, array $data): string
    {
        abort_unless($this->maySpend($user), 403, 'لا تمتلك صلاحية تسجيل مصروف من الدرج.');
        $kind = $this->spendingKinds()->firstWhere('id', (int) $data['expense_category_id']);
        $session = $this->cash->activeFor($user->employee);
        $cash = PaymentMethod::query()->active()->where('type', 'cash')->orderBy('sort_order')->orderBy('id')->first();
        if (! $kind || ! $cash) {
            throw ValidationException::withMessages(['expense_category_id' => 'اختر نوع المصروف.']);
        }
        if (! $session) {
            throw ValidationException::withMessages(['amount' => 'افتح ورديتك أولًا حتى يُخصم المصروف من درجك.']);
        }
        $expense = $this->expenses->record([
            'location_id' => $location->id,
            'expense_category_id' => $kind->id,
            'payment_method_id' => $cash->id,
            'cash_session_id' => $session->id,
            'amount' => $data['amount'],
            'expense_date' => BusinessTime::today(),
            'description' => trim((string) ($data['description'] ?? '')) ?: $kind->name,
            'request_key' => $data['request_key'],
        ], $user);

        return $expense->statusValue() === 'posted' ? 'تم تسجيل المصروف وخصمه من درجك.' : 'تم خصمه من درجك، وأُرسل إلى المدير للموافقة.';
    }

    /** Unpaid invoices of the branch, whoever sold them. Sales on a customer's account are not waiting for a shift. */
    public function unpaid(Location $location): array
    {
        $query = PosInvoiceAccess::unpaid(Order::query()
            ->where('location_id', $location->id)->whereNotNull('restaurant_service_type'))
            ->where(fn (Builder $query) => $query->whereNull('payment_arrangement')
                ->orWhere('payment_arrangement', '!=', 'on_account'));
        $orders = (clone $query)->with(['invoice', 'restaurantTable', 'customer', 'creator.employee'])
            ->latest('id')->limit(30)->get();
        $sums = Invoice::query()->where('order_type', 'order')
            ->whereIn('order_id', (clone $query)->select('orders.id'))
            ->selectRaw('count(*) as invoices, sum(remaining_amount) as remaining')->toBase()->first();

        return [
            'count' => (int) $sums->invoices,
            'total' => round((float) $sums->remaining, 2),
            'order_ids' => $orders->modelKeys(),
            'orders' => $orders->map(fn (Order $order): array => [
                'number' => $order->order_number,
                'name' => $order->restaurantTable?->displayName()
                    ?: ($order->guest_name ?: ($order->customer?->name ?: 'عميل نقدي')),
                'cashier' => trim((string) $order->creator?->employee?->full_name) ?: $order->creator?->username,
                'remaining' => round((float) $order->invoice->remaining_amount, 2),
            ])->all(),
        ];
    }

    /** @return list<string> what was done, then what could not be done */
    public function start(User $user, Location $location, mixed $openingBalance, ?string $ip, ?string $agent): array
    {
        return DB::transaction(function () use ($user, $location, $openingBalance, $ip, $agent): array {
            $opens = $this->state($user)['asks_opening'];
            if ($opens) {
                abort_unless((int) $user->primaryLocation()?->id === (int) $location->id, 403,
                    'الوردية تُفتح في فرعك الأساسي فقط.');
                if ($openingBalance === null || $openingBalance === '') {
                    throw ValidationException::withMessages(['opening_balance' => 'اكتب النقد الموجود في الصندوق الآن، أو 0.']);
                }
                $this->cash->open($user, $user->employee, (int) $location->id, $openingBalance);
            }

            return $this->report($opens ? 'تم فتح الوردية.' : null,
                $this->openAttendance($user) || ! $this->features->posPunchEnabled()
                    ? null : fn () => $this->punch($user, 'check_in', $ip, $agent),
                'تم تسجيل حضورك.');
        });
    }

    /** @return array{messages: list<string>, session: ?CashSession, unpaid: int} */
    public function end(User $user, Location $location, array $data, ?string $ip, ?string $agent): array
    {
        return DB::transaction(function () use ($user, $location, $data, $ip, $agent): array {
            $session = $this->cash->activeFor($user->employee);
            $unpaid = $this->unpaid($location);
            if ($session && $user->can('close', $session)) {
                if (! isset($data['actual_cash'])) {
                    throw ValidationException::withMessages(['actual_cash' => 'عدّ النقد الموجود في الصندوق واكتبه.']);
                }
                if ($unpaid['count'] > (int) ($data['unpaid_seen'] ?? 0)) {
                    throw ValidationException::withMessages(['unpaid' => 'توجد فواتير غير مدفوعة جديدة. راجع القائمة ثم أكّد التسليم.']);
                }
                $session = $this->cash->close($user, $session, $data + ['acknowledge_pending_orders' => true], [
                    'handed_over_orders' => $unpaid['order_ids'], // the latest ones
                    'handed_over_count' => $unpaid['count'],
                    'handed_over_total' => $unpaid['total'],
                ]);
            } else {
                $session = null;
            }

            return [
                'messages' => $this->report($session ? 'تم إغلاق الوردية.' : null,
                    $this->openAttendance($user) ? fn () => $this->punch($user, 'check_out', $ip, $agent) : null,
                    'تم تسجيل انصرافك.'),
                'session' => $session,
                'unpaid' => $unpaid['count'],
            ];
        });
    }

    /**
     * The till must not stay shut (or open) because attendance has a problem of
     * its own, such as a second shift on the same day: that is said, not hidden.
     */
    private function report(?string $cashDone, ?callable $punch, string $punchDone): array
    {
        $messages = array_filter([$cashDone]);
        try {
            if ($punch) {
                $punch();
                $messages[] = $punchDone;
            }
        } catch (ValidationException|HttpExceptionInterface $problem) {
            if (! $cashDone) throw $problem;
            $messages[] = 'الحضور: '.$problem->getMessage();
        }
        if (! $messages) {
            throw ValidationException::withMessages(['shift' => 'لا يوجد ما يُسجَّل الآن. حدّث الصفحة.']);
        }

        return array_values($messages);
    }

    private function punch(User $user, string $action, ?string $ip, ?string $agent): void
    {
        $submission = $this->attendance->punch($user, $action, $ip, $agent, fromPos: true);
        ActivityLogger::log(
            userId: $user->id,
            action: 'attendance.self.'.$action,
            module: 'attendance',
            recordType: 'employee_self_attendance_requests',
            recordId: $submission->id,
            newValues: [
                'employee_id' => $submission->employee_id,
                'check_in_at' => $submission->check_in_at->toDateTimeString(),
                'check_out_at' => $submission->check_out_at?->toDateTimeString(),
            ],
            metadata: ['location_id' => $submission->location_id, 'source' => 'restaurant_pos'],
            ipAddress: $ip
        );
    }

    private function openAttendance(User $user): ?EmployeeSelfAttendanceRequest
    {
        return $user->employee ? EmployeeSelfAttendanceRequest::query()
            ->where('employee_id', $user->employee->id)
            ->where('status', 'pending')->whereNull('check_out_at')
            ->where('check_in_at', '>=', now()->subDay())->latest('check_in_at')->first() : null;
    }

    private function maySell(User $user, string $action): bool
    {
        return $user->employee && CashSessionPermissions::allows($user, $action);
    }
}
