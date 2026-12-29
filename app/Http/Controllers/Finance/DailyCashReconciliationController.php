<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\BranchCashMovement;
use App\Models\CashSession;
use App\Models\Currency;
use App\Models\DailyCashReconciliation;
use App\Models\Expense;
use App\Models\Location;
use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use App\Services\Finance\DailyCashReconciliationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DailyCashReconciliationController extends Controller
{
    public function __construct(private readonly DailyCashReconciliationService $cash) {}

    public function index(Request $request): View
    {
        $this->permit($request, 'financial.cash.view');
        $validated = $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.\App\Support\BusinessTime::today()],
        ]);
        $locations = $this->locations($request);
        $locationId = (int) ($validated['location_id'] ?? $locations->first()->id);
        $this->assertLocation($request, $locationId);
        $date = $validated['date'] ?? \App\Support\BusinessTime::today();
        $nextDate = CarbonImmutable::parse($date)->addDay()->toDateString();

        $closed = DailyCashReconciliation::query()->with('closedBy')
            ->where('location_id', $locationId)
            ->where('business_date', '>=', $date)->where('business_date', '<', $nextDate)->first();
        $prior = DailyCashReconciliation::query()->where('location_id', $locationId)
            ->where('business_date', '<', $date)->latest('business_date')->first();
        $hasLaterClose = DailyCashReconciliation::query()->where('location_id', $locationId)
            ->where('business_date', '>=', $nextDate)->exists();
        $canCarry = $prior && $prior->business_date->toDateString() === CarbonImmutable::parse($date)->subDay()->toDateString();
        $opening = $closed?->opening_balance ?? ($canCarry ? $prior->actual_closing : null);
        $live = $this->cash->forDay($locationId, $date);
        [$start, $end] = \App\Support\BusinessTime::dayBounds($date);
        $movements = BranchCashMovement::query()->with('creator')
            ->where('location_id', $locationId)
            ->where('occurred_at', '>=', $start)->where('occurred_at', '<', $end)
            ->latest('occurred_at')->latest('id')->get();
        $drift = $closed && collect(DailyCashReconciliationService::COMPONENTS)
            ->contains(fn (string $key) => abs((float) $closed->$key - $live['components'][$key]) > 0.005);
        $canClassify = $request->user()->isAdmin()
            || ($request->user()->can('expenses.view') && $request->user()->can('expenses.post'));

        return view('finance.daily-cash.index', [
            'locations' => $locations, 'locationId' => $locationId, 'date' => $date,
            'closed' => $closed, 'prior' => $prior, 'hasLaterClose' => $hasLaterClose,
            'canCarry' => $canCarry, 'opening' => $opening, 'live' => $live,
            'movements' => $movements, 'drift' => $drift,
            'currencySymbol' => Currency::query()->where('is_base', true)->value('symbol') ?: '₪',
            'canManageMovements' => $request->user()->isAdmin() || $request->user()->can('financial.cash.movements.manage'),
            'canClose' => $request->user()->isAdmin() || $request->user()->can('financial.cash.close'),
            'unclassifiedExpenses' => $canClassify && ! $closed ? Expense::query()
                ->where('location_id', $locationId)
                ->where('expense_date', '>=', $date)->where('expense_date', '<', $nextDate)
                ->whereIn('status', ['posted', 'void'])->whereNull('payment_method_id')->where('paid_by_owner', false)
                ->orderBy('id')->get() : collect(),
            'cashPaymentMethods' => $canClassify && ! $closed ? PaymentMethod::active()->orderBy('sort_order')->get() : collect(),
        ]);
    }

    public function storeMovement(Request $request): RedirectResponse
    {
        $this->permit($request, 'financial.cash.movements.manage');
        $data = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.\App\Support\BusinessTime::today()],
            'type' => ['required', Rule::in(['other_income', 'transfer_in', 'transfer_out'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'reference' => ['required_if:type,transfer_in,transfer_out', 'nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $this->assertLocation($request, (int) $data['location_id']);

        $movement = DB::transaction(function () use ($request, $data): BranchCashMovement {
            Location::query()->whereKey($data['location_id'])->lockForUpdate()->firstOrFail();
            $this->assertDayEditable((int) $data['location_id'], $data['date']);
            $localNow = \App\Support\BusinessTime::now();
            $occurredAt = $data['date'] === $localNow->toDateString()
                ? $localNow->utc()
                : \App\Support\BusinessTime::fromLocal($data['date'].' 12:00:00');

            $movement = BranchCashMovement::query()->create([
                'location_id' => $data['location_id'], 'type' => $data['type'],
                'amount' => $data['amount'], 'occurred_at' => $occurredAt,
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'], 'created_by' => $request->user()->id,
            ]);
            app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                ->cashMovement($movement, $request->user());

            return $movement;
        });
        ActivityLogger::log(
            userId: $request->user()->id, action: 'branch_cash.movement_created',
            module: 'finance', recordType: 'branch_cash_movements', recordId: $movement->id,
            oldValues: null, newValues: $movement->only(['type', 'amount', 'location_id', 'occurred_at']),
        );

        return redirect()->route('daily-cash.index', ['location_id' => $data['location_id'], 'date' => $data['date']])
            ->with('success', 'تم تسجيل الحركة النقدية.');
    }

    public function voidMovement(Request $request, BranchCashMovement $movement): RedirectResponse
    {
        $this->permit($request, 'financial.cash.movements.manage');
        $this->assertLocation($request, (int) $movement->location_id);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $date = \App\Support\BusinessTime::localDate($movement->occurred_at);

        DB::transaction(function () use ($request, $movement, $date, $data): void {
            Location::query()->whereKey($movement->location_id)->lockForUpdate()->firstOrFail();
            $locked = BranchCashMovement::query()->lockForUpdate()->findOrFail($movement->id);
            if ($locked->voided_at) {
                throw ValidationException::withMessages(['movement' => 'الحركة ملغاة مسبقًا.']);
            }
            $this->assertDayEditable((int) $locked->location_id, $date);
            $locked->update([
                'voided_at' => now(), 'voided_by' => $request->user()->id,
                'void_reason' => $data['reason'],
            ]);
            app(\App\Services\Finance\GeneralLedgerIntegrationService::class)
                ->reverseCashMovement($locked, $request->user());
        });
        ActivityLogger::log(
            userId: $request->user()->id, action: 'branch_cash.movement_voided',
            module: 'finance', recordType: 'branch_cash_movements', recordId: $movement->id,
            oldValues: ['voided_at' => null], newValues: ['voided_at' => now()->toDateTimeString(), 'reason' => $data['reason']],
        );

        return redirect()->route('daily-cash.index', ['location_id' => $movement->location_id, 'date' => $date])
            ->with('success', 'تم إلغاء الحركة مع الاحتفاظ بأثرها للتدقيق.');
    }

    public function close(Request $request): RedirectResponse
    {
        $this->permit($request, 'financial.cash.close');
        $data = $request->validate([
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.\App\Support\BusinessTime::today()],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'actual_closing' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->assertLocation($request, (int) $data['location_id']);

        $closed = DB::transaction(function () use ($request, $data): DailyCashReconciliation {
            Location::query()->whereKey($data['location_id'])->lockForUpdate()->firstOrFail();
            $this->assertNobodySelling((int) $data['location_id'], $data['date']);
            $this->assertDayEditable((int) $data['location_id'], $data['date']);
            $prior = DailyCashReconciliation::query()->where('location_id', $data['location_id'])
                ->where('business_date', '<', $data['date'])->latest('business_date')->first();
            if ($prior && $prior->business_date->toDateString() !== CarbonImmutable::parse($data['date'])->subDay()->toDateString()) {
                throw ValidationException::withMessages(['date' => 'أغلق الأيام الفاصلة أولًا حتى لا تضيع حركات نقدية من الرصيد المرحّل.']);
            }
            if (! $prior && ! isset($data['opening_balance'])) {
                throw ValidationException::withMessages(['opening_balance' => 'أدخل رصيد افتتاح أول يوم للفرع.']);
            }
            $opening = $prior?->actual_closing ?? $data['opening_balance'];
            $live = $this->cash->forDay((int) $data['location_id'], $data['date']);
            if ($live['waiting_expenses']) {
                throw ValidationException::withMessages(['cash' => 'يوجد مصروف خرج من الدرج وينتظر موافقة المدير. وافق عليه من صفحة المصروفات ثم أقفل اليوم.']);
            }
            if ($live['unclassified_expenses'] || $live['foreign_cash_supplier_payments']
                || $live['unclassified_cash_payroll'] || $live['foreign_cash_payroll']) {
                throw ValidationException::withMessages([
                    'cash' => 'لا يمكن إقفال اليوم: توجد مصروفات بلا طريقة دفع أو دفعات نقدية لموردين/موظفين بعملة مجهولة أو غير أساسية. راجعها أولًا.',
                ]);
            }
            $expected = $this->cash->expected($opening, $live['components']);
            if ($expected < 0) {
                throw ValidationException::withMessages(['cash' => 'الرصيد المتوقع سالب؛ راجع الحركات الخارجة والرصيد الافتتاحي قبل الإقفال.']);
            }
            if (abs((float) $data['actual_closing'] - $expected) > 0.005 && blank($data['note'] ?? null)) {
                throw ValidationException::withMessages(['note' => 'اكتب سبب فرق الصندوق قبل الإقفال.']);
            }

            return DailyCashReconciliation::query()->create([
                'location_id' => $data['location_id'], 'business_date' => $data['date'],
                'opening_balance' => $opening, ...$live['components'],
                'expected_closing' => $expected, 'actual_closing' => $data['actual_closing'],
                'variance' => round((float) $data['actual_closing'] - $expected, 2),
                'note' => $data['note'] ?? null, 'closed_by' => $request->user()->id,
                'closed_at' => now(),
            ]);
        });
        ActivityLogger::log(
            userId: $request->user()->id, action: 'branch_cash.day_closed', module: 'finance',
            recordType: 'daily_cash_reconciliations', recordId: $closed->id,
            oldValues: null, newValues: $closed->only(['business_date', 'opening_balance', 'expected_closing', 'actual_closing', 'variance']),
        );

        return redirect()->route('daily-cash.index', ['location_id' => $data['location_id'], 'date' => $data['date']])
            ->with('success', 'تم حفظ مطابقة خزينة الفرع وإقفال اليوم.');
    }

    /** Today was closed too early: selling goes on, and the day is counted again at its end. */
    public function reopen(Request $request, DailyCashReconciliation $reconciliation): RedirectResponse
    {
        $this->permit($request, 'financial.cash.close');
        $this->assertLocation($request, (int) $reconciliation->location_id);
        $date = $reconciliation->business_date->toDateString();

        $old = DB::transaction(function () use ($reconciliation, $date): array {
            Location::query()->whereKey($reconciliation->location_id)->lockForUpdate()->firstOrFail();
            $locked = DailyCashReconciliation::query()->lockForUpdate()->findOrFail($reconciliation->id);
            if ($date !== \App\Support\BusinessTime::today()) {
                throw ValidationException::withMessages(['date' => 'إعادة الفتح ممكنة لليوم الحالي فقط. صحّح الأيام السابقة بحركة موثقة في يوم لاحق.']);
            }
            $old = $locked->attributesToArray();
            $locked->delete();

            return $old;
        });
        // The figures that were counted stay in the log.
        ActivityLogger::log(
            userId: $request->user()->id, action: 'branch_cash.day_reopened', module: 'finance',
            recordType: 'daily_cash_reconciliations', recordId: $reconciliation->id,
            oldValues: $old, newValues: null,
        );

        return redirect()->route('daily-cash.index', ['location_id' => $reconciliation->location_id, 'date' => $date])
            ->with('success', 'أُعيد فتح صندوق اليوم، والبيع النقدي متاح.');
    }

    /** Closing today stops cash sales until midnight, so it waits for the cashiers to finish. */
    private function assertNobodySelling(int $locationId, string $date): void
    {
        if ($date !== \App\Support\BusinessTime::today()) {
            return;
        }
        $open = CashSession::query()->with('employee')->where('location_id', $locationId)
            ->where('status', \App\Enums\CashSessionStatus::Open->value)->get();
        if ($open->isNotEmpty()) {
            $names = $open->map(fn (CashSession $session) => $session->employee?->full_name)->filter()->unique()->implode('، ');
            throw ValidationException::withMessages([
                'date' => 'توجد وردية كاشير مفتوحة'.($names !== '' ? " ({$names})" : '').'. أغلق الوردية أولًا، لأن إقفال اليوم يوقف البيع النقدي حتى منتصف الليل.',
            ]);
        }
    }

    private function assertDayEditable(int $locationId, string $date): void
    {
        if (DailyCashReconciliation::query()->where('location_id', $locationId)
            ->where('business_date', '>=', $date)->exists()) {
            throw ValidationException::withMessages(['date' => 'هذا اليوم أو يوم لاحق مقفل؛ لا يمكن تغيير حركاته النقدية.']);
        }
    }

    private function permit(Request $request, string $permission): void
    {
        abort_unless($request->user()->isAdmin() || $request->user()->can($permission), 403);
    }

    private function locations(Request $request)
    {
        $ids = $request->user()->isAdmin()
            ? Location::query()->where('type', 'branch')->pluck('id')
            : collect([$request->user()->primaryLocation()?->id])->filter();
        $locations = Location::query()->where('type', 'branch')->whereIn('id', $ids)->orderBy('name')->get();
        abort_if($locations->isEmpty(), 403, 'لا يوجد فرع مرتبط بالحساب.');

        return $locations;
    }

    private function assertLocation(Request $request, int $locationId): void
    {
        abort_unless($this->locations($request)->contains('id', $locationId), 403);
    }
}
