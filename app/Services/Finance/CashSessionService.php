<?php

namespace App\Services\Finance;

use App\Models\CashSession;
use App\Models\Employee;
use App\Models\Order;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Opens and closes a cashier's cash shift. Callers check the permission first. */
final class CashSessionService
{
    public function activeFor(?Employee $employee): ?CashSession
    {
        return $employee ? CashSession::query()->where('employee_id', $employee->id)
            ->where('status', 'open')->latest('opened_at')->first() : null;
    }

    public function open(User $user, Employee $employee, int $locationId, mixed $openingBalance): CashSession
    {
        $session = DB::transaction(function () use ($employee, $locationId, $openingBalance): CashSession {
            Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($this->activeFor($employee)) {
                throw ValidationException::withMessages(['cash_session' => 'لديك جلسة كاشير مفتوحة بالفعل.']);
            }

            return CashSession::create([
                'employee_id' => $employee->id,
                'location_id' => $locationId,
                'opening_balance' => $openingBalance,
                'opened_at' => now(),
                'status' => 'open',
                'cash_received' => 0,
                'cash_refunds' => 0,
                'expected_cash' => $openingBalance,
            ]);
        });

        ActivityLogger::log(
            userId:     $user->id,
            action:     'cash_session.opened',
            module:     'finance',
            recordType: 'cash_sessions',
            recordId:   $session->id,
            oldValues:  null,
            newValues:  ['opening_balance' => $session->opening_balance, 'status' => 'open'],
            metadata:   ['location_id' => $locationId, 'employee_id' => $employee->id],
        );

        return $session;
    }

    /**
     * @param array{actual_cash: mixed, closing_note?: ?string, acknowledge_pending_orders?: bool} $data
     * @param array<string, mixed> $metadata
     */
    public function close(User $user, CashSession $cashSession, array $data, array $metadata = []): CashSession
    {
        $cashSession = DB::transaction(function () use ($user, $cashSession, $data): CashSession {
            $cashSession = CashSession::query()->lockForUpdate()->findOrFail($cashSession->id);
            if (($cashSession->status?->value ?? $cashSession->status) !== 'open') {
                throw ValidationException::withMessages(['cash_session' => 'الجلسة مغلقة بالفعل.']);
            }

            $cashierUserId = DB::table('users')
                ->where('employee_id', $cashSession->employee_id)
                ->value('id');
            abort_unless($cashierUserId, 422, 'لا يوجد مستخدم مرتبط بموظف جلسة الكاشير.');

            $pendingOrders = $this->pendingOrderCount($cashSession, (int) $cashierUserId);
            if ($pendingOrders > 0 && ! ($data['acknowledge_pending_orders'] ?? false)) {
                throw ValidationException::withMessages([
                    'acknowledge_pending_orders' => "هناك {$pendingOrders} طلب معلق لهذا الكاشير. راجعها وأكّد تسليمها للوردية التالية قبل الإغلاق.",
                ]);
            }

            $cashReceived = (float) DB::table('payments as p')
                ->join('payment_methods as pm', 'pm.id', '=', 'p.payment_method_id')
                ->where('p.received_by', $cashierUserId)
                ->where('p.location_id', $cashSession->location_id)
                ->whereIn('p.status', ['confirmed', 'corrected', 'refunded'])
                ->where('pm.type', 'cash')
                ->whereBetween('p.paid_at', [$cashSession->opened_at, now()])
                ->sum('p.amount');

            $cashReceived += (float) DB::table('customer_payments as cp')
                ->join('payment_methods as pm', 'pm.id', '=', 'cp.payment_method_id')
                ->where('cp.received_by', $cashierUserId)
                ->where('cp.location_id', $cashSession->location_id)
                ->where('cp.status', 'confirmed')
                ->where('pm.type', 'cash')
                ->whereBetween('cp.paid_at', [$cashSession->opened_at, now()])
                ->sum('cp.amount');

            $cashRefunds = (float) DB::table('refunds as r')
                ->join('payments as p', 'p.id', '=', 'r.payment_id')
                ->join('payment_methods as pm', 'pm.id', '=', 'r.payment_method_id')
                ->where('r.processed_by', $cashierUserId)
                ->where('p.location_id', $cashSession->location_id)
                ->where('pm.type', 'cash')
                ->whereBetween('r.processed_at', [$cashSession->opened_at, now()])
                ->sum('r.amount');

            $cashExpenses = (float) \App\Models\Expense::query()->where('cash_session_id', $cashSession->id)->takenFromDrawer()->sum('amount');

            $expected = round((float) $cashSession->opening_balance + $cashReceived - $cashRefunds - $cashExpenses, 2);
            $variance = round((float) $data['actual_cash'] - $expected, 2);
            $note = trim((string) ($data['closing_note'] ?? ''));
            if (abs($variance) >= 0.01 && mb_strlen($note) < 8) {
                throw ValidationException::withMessages([
                    'closing_note' => 'عند وجود عجز أو زيادة في الصندوق يجب تسجيل سبب أو ملاحظة من 8 أحرف على الأقل.',
                ]);
            }

            $cashSession->update([
                'status' => 'closed',
                'cash_received' => $cashReceived,
                'cash_refunds' => $cashRefunds,
                'cash_expenses' => $cashExpenses,
                'expected_cash' => $expected,
                'actual_cash' => $data['actual_cash'],
                'variance' => $variance,
                'closing_note' => $note !== '' ? $note : null,
                'closed_at' => now(),
                'closed_by' => $user->id,
            ]);

            return $cashSession->fresh();
        });

        ActivityLogger::log(
            userId:     $user->id,
            action:     'cash_session.closed',
            module:     'finance',
            recordType: 'cash_sessions',
            recordId:   $cashSession->id,
            oldValues:  ['status' => 'open'],
            newValues:  ['status' => 'closed', 'actual_cash' => $data['actual_cash'], 'variance' => $cashSession->variance],
            metadata:   [
                'location_id' => $cashSession->location_id,
                'employee_id' => $cashSession->employee_id,
                'cash_received' => $cashSession->cash_received,
                'cash_refunds' => $cashSession->cash_refunds,
                'cash_expenses' => $cashSession->cash_expenses,
                'expected_cash' => $cashSession->expected_cash,
                'pending_orders_acknowledged' => (bool) ($data['acknowledge_pending_orders'] ?? false),
                'closing_note' => $cashSession->closing_note,
            ] + $metadata,
        );

        return $cashSession;
    }

    public function pendingOrderCount(CashSession $session, ?int $cashierUserId = null): int
    {
        $cashierUserId ??= (int) DB::table('users')
            ->where('employee_id', $session->employee_id)
            ->value('id');
        if (! $cashierUserId) return 0;

        // Only orders made by this cashier during this session. Other
        // cashiers' pending orders must not prevent their shift handover.
        return Order::query()
            ->where('location_id', $session->location_id)
            ->where('created_by', $cashierUserId)
            ->whereNotNull('restaurant_service_type')
            ->where('created_at', '>=', $session->opened_at)
            ->whereIn('status', ['draft', 'confirmed'])
            ->count();
    }
}
