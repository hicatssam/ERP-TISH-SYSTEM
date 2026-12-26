<?php

namespace App\Services\Finance;

use App\Enums\ExpenseStatus;
use App\Enums\LedgerEntryType;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\SalesLedgerEntry;
use App\Models\User;
use App\Notifications\ExpenseWorkflowNotification;
use App\Services\ActivityLogger;
use App\Support\BusinessTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseWorkflowService
{
    public function __construct(
        private FinancialPeriodResolver $periods,
        private OperationalJournalService $journals,
    ) {}

    /**
     * One step: the expense is written and, when its writer may approve and post, it is in the books at once.
     * Otherwise it waits for one tap of the manager. A repeated request returns the expense it already made.
     */
    public function record(array $data, User $user): Expense
    {
        return DB::transaction(function () use ($data, $user): Expense {
            $made = isset($data['request_key']) ? Expense::withTrashed()->where('request_key', $data['request_key'])->first() : null;
            if ($made) {
                abort_unless((int) $made->created_by === (int) $user->id, 409);

                return $made;
            }

            $expense = $this->submit($this->createDraft($data, $user), $user, notify: ! $this->maySettle($user));

            return $this->maySettle($user) ? $this->settle($expense, $user) : $expense;
        });
    }

    /** Approve and post together. */
    public function settle(Expense $expense, User $user): Expense
    {
        return DB::transaction(fn (): Expense => $this->post($this->approve($expense, $user), $user));
    }

    private function maySettle(User $user): bool
    {
        return $user->can('expenses.approve') && $user->can('expenses.approve_own') && $user->can('expenses.post');
    }

    /** The drawer is an open one of the branch, and what leaves it leaves it today. */
    private function assertDrawer(int $sessionId, array $data): void
    {
        $session = CashSession::query()->lockForUpdate()->findOrFail($sessionId);
        if (! $session->isOpen() || (int) $session->location_id !== (int) $data['location_id']) {
            throw ValidationException::withMessages(['source' => 'هذه الوردية مغلقة. حدّث الصفحة واختر درجًا مفتوحًا.']);
        }
        if ((string) $data['expense_date'] !== BusinessTime::today()) {
            throw ValidationException::withMessages(['expense_date' => 'مصروف الدرج يُسجّل بتاريخ اليوم.']);
        }
    }

    public function createDraft(array $data, User $user): Expense
    {
        return DB::transaction(function () use ($data, $user): Expense {
            $expense = Expense::create($data + [
                'expense_number' => null,
                'status' => ExpenseStatus::Draft,
                'created_by' => $user->id,
            ]);

            $expense->update([
                'expense_number' => sprintf(
                    'EXP-%s-%06d',
                    $expense->expense_date?->format('Y') ?? now()->format('Y'),
                    $expense->id
                ),
            ]);

            $this->log($expense, $user, 'expense.created', null, ['status' => 'draft']);

            return $expense->fresh(['category', 'location']);
        });
    }

    public function updateDraft(Expense $expense, array $data, User $user): Expense
    {
        return DB::transaction(function () use ($expense, $data, $user): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isEditable()) {
                throw ValidationException::withMessages([
                    'expense' => 'لا يمكن تعديل المصروف بعد إرساله للاعتماد.',
                ]);
            }

            if ($data['cash_session_id'] ?? null) {
                $this->assertDrawer((int) $data['cash_session_id'], $data);
            }

            $old = $locked->only([
                'expense_category_id', 'location_id', 'amount', 'expense_date',
                'payee', 'reference_number', 'description', 'status',
            ]);

            $locked->update($data + [
                // Editing a rejected expense explicitly creates a new Draft.
                // Therefore it cannot be re-submitted without an actual edit.
                'status' => ExpenseStatus::Draft,
                'submitted_by' => null,
                'submitted_at' => null,
                'approved_by' => null,
                'approved_at' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $fresh = $locked->fresh();
            $this->log($fresh, $user, 'expense.updated', $old, $fresh->toArray());

            return $fresh->load(['category', 'location']);
        });
    }

    public function submit(Expense $expense, User $user, bool $notify = true): Expense
    {
        return DB::transaction(function () use ($expense, $user, $notify): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            // A rejected item MUST be edited first. updateDraft() turns it back
            // into Draft; direct rejected -> submitted is intentionally forbidden.
            if ($locked->statusValue() !== ExpenseStatus::Draft->value) {
                throw ValidationException::withMessages([
                    'expense' => $locked->statusValue() === ExpenseStatus::Rejected->value
                        ? 'المصروف المرفوض يجب تعديله أولًا ثم إرساله من جديد.'
                        : 'يمكن إرسال مسودة المصروف فقط للاعتماد.',
                ]);
            }
            if ($locked->cash_session_id) {
                $this->assertDrawer((int) $locked->cash_session_id, ['expense_date' => $locked->expense_date->toDateString()] + $locked->only('location_id'));
            }

            $locked->update([
                'status' => ExpenseStatus::Submitted,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
                'approved_by' => null,
                'approved_at' => null,
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $this->log($locked, $user, 'expense.submitted', ['status' => 'draft'], ['status' => 'submitted']);
            if ($notify) {
                $this->notifyReviewers($locked, $user, 'submitted');
            }

            return $locked->fresh();
        });
    }

    public function approve(Expense $expense, User $user): Expense
    {
        return DB::transaction(function () use ($expense, $user): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->statusValue() !== ExpenseStatus::Submitted->value) {
                throw ValidationException::withMessages(['expense' => 'المصروف ليس بانتظار الاعتماد.']);
            }

            $this->assertIndependentReviewer($locked, $user);

            $locked->update([
                'status' => ExpenseStatus::Approved,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'rejected_by' => null,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $this->log($locked, $user, 'expense.approved', ['status' => 'submitted'], ['status' => 'approved']);
            $this->notifyCreator($locked, $user, 'approved');

            return $locked->fresh();
        });
    }

    public function reject(Expense $expense, string $reason, User $user): Expense
    {
        return DB::transaction(function () use ($expense, $reason, $user): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()
                ->whereKey($expense->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->statusValue() !== ExpenseStatus::Submitted->value) {
                throw ValidationException::withMessages(['expense' => 'المصروف ليس بانتظار الاعتماد.']);
            }

            // Rejection is also an approval-control decision and therefore uses
            // the same segregation-of-duties rule as approval.
            $this->assertIndependentReviewer($locked, $user);

            $locked->update([
                'status' => ExpenseStatus::Rejected,
                'rejected_by' => $user->id,
                'rejected_at' => now(),
                'rejection_reason' => trim($reason),
                'approved_by' => null,
                'approved_at' => null,
            ]);

            $this->log(
                $locked,
                $user,
                'expense.rejected',
                ['status' => 'submitted'],
                ['status' => 'rejected'],
                ['reason' => trim($reason)]
            );
            $this->notifyCreator($locked, $user, 'rejected');

            return $locked->fresh();
        });
    }

    public function post(Expense $expense, User $user): Expense
    {
        return DB::transaction(function () use ($expense, $user): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($locked->statusValue() === ExpenseStatus::Posted->value) {
                return $locked;
            }

            if ($locked->statusValue() !== ExpenseStatus::Approved->value) {
                throw ValidationException::withMessages([
                    'expense' => 'يجب اعتماد المصروف قبل ترحيله محاسبيًا.',
                ]);
            }

            if ($locked->payment_method_id) {
                app(CashDayGuard::class)->forMethod(
                    (int) $locked->location_id,
                    \App\Models\PaymentMethod::withTrashed()->findOrFail($locked->payment_method_id),
                    $locked->expense_date->toDateString()
                );
            }
            $date = $locked->expense_date->toDateString();
            // The project was set up before its first month: it changes no month's profit, so it is booked today.
            if ($locked->category?->isSetup() && ! $this->periods->isOpen($date)) {
                $date = BusinessTime::today();
            }
            $period = $this->periods->openForDate($date, true);
            $key = 'expense:' . $locked->id . ':post';

            $entry = SalesLedgerEntry::query()->firstOrCreate(
                ['idempotency_key' => $key],
                [
                    'location_id' => $locked->location_id,
                    'financial_period_id' => $period->id,
                    'entry_date' => $date,
                    'entry_type' => LedgerEntryType::Expense,
                    'amount' => $locked->amount,
                    'reference_type' => 'expenses',
                    'reference_id' => $locked->id,
                    'description' => 'مصروف ' . $locked->expense_number . ($locked->payee ? ' — ' . $locked->payee : ''),
                    'currency_code' => 'ILS',
                    'created_by' => $user->id,
                ]
            );
            $this->journals->post($entry, $user);

            $locked->update([
                'financial_period_id' => $period->id,
                'status' => ExpenseStatus::Posted,
                'posted_by' => $user->id,
                'posted_at' => now(),
            ]);

            $this->log($locked, $user, 'expense.posted', ['status' => 'approved'], ['status' => 'posted'], ['financial_period_id' => $period->id]);
            $this->notifyCreator($locked, $user, 'posted');

            return $locked->fresh();
        });
    }

    /** By mistake: the money never left, so the drawer and the day count without it. */
    public function void(Expense $expense, string $reason, User $user, bool $mistake = false): Expense
    {
        return DB::transaction(function () use ($expense, $reason, $user, $mistake): Expense {
            /** @var Expense $locked */
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($locked->statusValue() === ExpenseStatus::Void->value) {
                return $locked;
            }

            if ($locked->statusValue() !== ExpenseStatus::Posted->value) {
                throw ValidationException::withMessages([
                    'expense' => 'لا يمكن الإلغاء المحاسبي إلا لمصروف مرحّل.',
                ]);
            }

            // Reversals are posted in the currently open period. This preserves
            // closed historical periods instead of silently rewriting them.
            $date = BusinessTime::today();
            if ($mistake) {
                $this->assertStillCorrectable($locked);
                $booked = SalesLedgerEntry::query()->where('idempotency_key', 'expense:'.$locked->id.':post')->first()?->entry_date?->toDateString();
                $date = $booked && $this->periods->isOpen($booked) ? $booked : $date;
                $locked->update(['entered_by_mistake' => true]);
            }
            $period = $this->periods->openForDate($date, true);
            $key = 'expense:' . $locked->id . ':void';

            $entry = SalesLedgerEntry::query()->firstOrCreate(
                ['idempotency_key' => $key],
                [
                    'location_id' => $locked->location_id,
                    'financial_period_id' => $period->id,
                    'entry_date' => $date,
                    'entry_type' => LedgerEntryType::ExpenseReversal,
                    'amount' => $locked->amount,
                    'reference_type' => 'expenses',
                    'reference_id' => $locked->id,
                    'description' => 'عكس المصروف ' . $locked->expense_number . ' — ' . trim($reason),
                    'currency_code' => 'ILS',
                    'created_by' => $user->id,
                ]
            );
            $this->journals->post($entry, $user);

            $locked->update([
                'status' => ExpenseStatus::Void,
                'voided_by' => $user->id,
                'voided_at' => now(),
                'void_reason' => trim($reason),
            ]);

            $this->log($locked, $user, 'expense.voided', ['status' => 'posted'], ['status' => 'void'], [
                'reason' => trim($reason),
                'reversal_period_id' => $period->id,
            ]);

            $this->notifyCreator($locked, $user, 'voided');

            return $locked->fresh();
        });
    }

    private function assertStillCorrectable(Expense $expense): void
    {
        if ($expense->cash_session_id && ! CashSession::query()->lockForUpdate()->findOrFail($expense->cash_session_id)->isOpen()) {
            throw ValidationException::withMessages(['reason' => 'وردية هذا المصروف انقفلت وانعدّ درجها. اختر «المبلغ اندفع فعلًا».']);
        }
        if ($expense->payment_method_id) {
            app(CashDayGuard::class)->forMethod((int) $expense->location_id, $expense->paymentMethod, $expense->expense_date->toDateString());
        }
    }

    private function assertIndependentReviewer(Expense $expense, User $user): void
    {
        if ((int) $expense->created_by === (int) $user->id && ! $user->can('expenses.approve_own')) {
            throw ValidationException::withMessages([
                'expense' => 'لا يجوز لمن أنشأ المصروف مراجعة نفس العملية. يلزم اعتماد مستقل.',
            ]);
        }
    }

    private function notifyReviewers(Expense $expense, User $actor, string $event): void
    {
        User::query()
            ->where('is_active', true)
            ->permission('expenses.approve')
            ->with('employee.locations')
            ->get()
            ->filter(function (User $user) use ($expense): bool {
                if (
                    (int) $user->id === (int) $expense->created_by
                    && ! $user->can('expenses.approve_own')
                ) {
                    return false;
                }

                if ($user->isAdmin() || $user->can('expenses.view_all_locations')) {
                    return true;
                }

                return (int) ($user->primaryLocation()?->id ?? 0) === (int) $expense->location_id;
            })
            ->each(fn (User $user) => $user->notify(new ExpenseWorkflowNotification($expense, $event, $actor)));
    }

    private function notifyCreator(Expense $expense, User $actor, string $event): void
    {
        $creator = User::query()->find($expense->created_by);

        if ($creator && $creator->is_active && (int) $creator->id !== (int) $actor->id) {
            $creator->notify(new ExpenseWorkflowNotification($expense, $event, $actor));
        }
    }

    private function log(Expense $expense, User $user, string $action, ?array $old, ?array $new, array $metadata = []): void
    {
        ActivityLogger::log(
            userId: $user->id,
            action: $action,
            module: 'costing',
            recordType: 'expenses',
            recordId: $expense->id,
            oldValues: $old,
            newValues: $new,
            metadata: array_merge(['location_id' => $expense->location_id], $metadata),
        );
    }
}
