<?php

namespace App\Http\Controllers\Finance;

use App\Enums\ExpenseCategoryType;
use App\Enums\ExpenseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\ReviewExpenseRequest;
use App\Http\Requests\Finance\StoreExpenseRequest;
use App\Http\Requests\Finance\UpdateExpenseRequest;
use App\Http\Requests\Finance\VoidExpenseRequest;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\DailyCashReconciliation;
use App\Models\Location;
use App\Models\PaymentMethod;
use App\Services\ActivityLogger;
use App\Services\Finance\ExpenseWorkflowService;
use App\Support\BusinessTime;
use App\Support\SmartNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        private ExpenseWorkflowService $workflow,
    ) {}

    public function index(Request $request): View
    {
        $data = $this->reportData($request);

        return view('finance.expenses.index', $data + [
            'expenses' => $data['query']->with(['category', 'creator', 'paymentMethod', 'cashSession.employee'])
                ->latest('expense_date')->latest('id')->paginate(30)->withQueryString(),
            'waiting' => $this->visible($request)->whereIn('status', ['submitted', 'approved'])
                ->with(['category', 'creator', 'paymentMethod', 'cashSession.employee'])->oldest('id')->get(),
            'statuses' => ExpenseStatus::cases(),
        ] + $this->choices($request, $this->resolvedLocationId($request)));
    }

    /** Expenses of the chosen days, or everything the project was set up with, by kind. */
    public function reportData(Request $request): array
    {
        $request->validate([
            'kind' => ['nullable', Rule::in(['setup'])],
            'status' => ['nullable', Rule::enum(ExpenseStatus::class)],
            'category_id' => ['nullable', 'integer', 'exists:expense_categories,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $setup = $request->input('kind') === 'setup';
        $from = $request->input('date_from') ?: ($setup ? null : BusinessTime::now()->startOfMonth()->toDateString());
        $to = $request->input('date_to') ?: ($setup ? null : max((string) $from, BusinessTime::today()));

        $all = $this->visible($request)
            ->whereHas('category', fn ($category) => $category->where('classification', $setup ? '=' : '!=', ExpenseCategoryType::Setup->value))
            ->when($from, fn ($query) => $query->whereDate('expense_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('expense_date', '<=', $to));
        $kinds = (clone $all)->where('status', ExpenseStatus::Posted)->with('category')->get(['id', 'expense_category_id', 'amount', 'paid_by_owner'])
            ->groupBy('expense_category_id')->map(fn ($rows) => ['name' => $rows->first()->category->name, 'count' => $rows->count(),
                'amount' => round((float) $rows->sum('amount'), 2), 'owner' => round((float) $rows->where('paid_by_owner', true)->sum('amount'), 2)])
            ->sortByDesc('amount');

        return [
            'setup' => $setup, 'from' => $from, 'to' => $to,
            'kinds' => $kinds, 'total' => round((float) $kinds->sum('amount'), 2), 'owner' => round((float) $kinds->sum('owner'), 2),
            'query' => $all->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
                ->when($request->filled('category_id'), fn ($query) => $query->where('expense_category_id', $request->integer('category_id'))),
        ];
    }

    public function create(Request $request): View
    {
        return view('finance.expenses.form', ['expense' => new Expense(), 'mode' => 'create'] + $this->choices($request, $this->resolvedLocationId($request)));
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $expense = $this->workflow->record(
            $request->expense($this->enforcedLocationId($request, $request->input('location_id'))), $request->user()
        );
        $amount = '₪'.SmartNumber::format((float) $expense->amount, 2);

        return redirect()->route('costing.expenses.index', $expense->category->isSetup() ? ['kind' => 'setup'] : [])
            ->with('success', $expense->statusValue() === ExpenseStatus::Posted->value
                ? "تم تسجيل {$expense->category->name} بقيمة {$amount}."
                : "تم حفظ {$expense->category->name} بقيمة {$amount}، وينتظر موافقة المدير.");
    }

    public function show(Request $request, Expense $expense): View
    {
        $this->assertExpenseVisible($request, $expense);

        return view('finance.expenses.show', [
            'expense' => $expense->load([
                'category', 'location', 'financialPeriod', 'creator', 'submittedBy',
                'approvedBy', 'rejectedBy', 'postedBy', 'voidedBy', 'paymentMethod', 'cashSession.employee',
            ]),
        ]);
    }

    public function edit(Request $request, Expense $expense): View
    {
        $this->assertExpenseVisible($request, $expense);
        abort_unless($request->user()->can('expenses.update'), 403);

        if (! $expense->isEditable()) {
            abort(409, 'لا يمكن تعديل المصروف في حالته الحالية.');
        }

        return view('finance.expenses.form', ['expense' => $expense, 'mode' => 'edit'] + $this->choices($request, (int) $expense->location_id));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->assertExpenseVisible($request, $expense);
        $this->workflow->updateDraft($expense,
            $request->expense($this->enforcedLocationId($request, $request->input('location_id'))), $request->user());

        return redirect()->route('costing.expenses.show', $expense)->with('success', 'تم تحديث مسودة المصروف.');
    }

    public function submit(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.submit'), 403);
        $this->assertExpenseVisible($request, $expense);
        $this->workflow->submit($expense, $request->user());

        return back()->with('success', 'تم إرسال المصروف للاعتماد.');
    }

    public function review(ReviewExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->assertExpenseVisible($request, $expense);
        $data = $request->validated();

        if ($data['decision'] === 'approve') {
            if ($request->user()->can('expenses.post')) {
                $this->workflow->settle($expense, $request->user());
                return back()->with('success', 'تمت الموافقة، وسُجّل المصروف في الحسابات.');
            }
            $this->workflow->approve($expense, $request->user());
            return back()->with('success', 'تم اعتماد المصروف.');
        }

        $this->workflow->reject($expense, $data['reason'], $request->user());
        return back()->with('success', 'تم رفض المصروف وإعادته لصاحبه للمراجعة.');
    }

    public function post(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($request->user()->can('expenses.post'), 403);
        $this->assertExpenseVisible($request, $expense);
        $this->workflow->post($expense, $request->user());

        return back()->with('success', 'تم ترحيل المصروف للفترة المالية والسجل المالي.');
    }

    public function void(VoidExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->assertExpenseVisible($request, $expense);
        $this->workflow->void($expense, $request->validated('reason'), $request->user(), $request->boolean('mistake'));

        return back()->with('success', 'تم إلغاء المصروف، وبقي أثره في السجل.');
    }

    public function classifyPaymentMethod(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() || ($request->user()->can('expenses.post') && $request->user()->can('expenses.view')), 403);
        $this->assertExpenseVisible($request, $expense);
        $data = $request->validate([
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
        ]);

        DB::transaction(function () use ($expense, $data): void {
            \App\Models\Location::query()->whereKey($expense->location_id)->lockForUpdate()->firstOrFail();
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_method_id || $locked->paid_by_owner || ! in_array($locked->statusValue(), ['posted', 'void'], true)) {
                throw ValidationException::withMessages(['payment_method_id' => 'يمكن تصنيف طريقة دفع مصروف مرحّل غير مصنّف فقط.']);
            }
            if ($locked->financialPeriod && ! $locked->financialPeriod->isOpen()) {
                throw ValidationException::withMessages(['payment_method_id' => 'الفترة المالية لهذا المصروف مغلقة؛ لا يمكن تعديل تصنيف المستند الأصلي.']);
            }
            if (DailyCashReconciliation::query()->where('location_id', $locked->location_id)
                ->where('business_date', '>=', $locked->expense_date->toDateString())->exists()) {
                throw ValidationException::withMessages(['payment_method_id' => 'يوجد إقفال لهذا اليوم أو يوم لاحق؛ لا يمكن تغيير تصنيف النقد التاريخي.']);
            }
            $locked->update(['payment_method_id' => $data['payment_method_id']]);
        });
        ActivityLogger::log(
            userId: $request->user()->id, action: 'expense.payment_method_classified', module: 'finance',
            recordType: 'expenses', recordId: $expense->id,
            oldValues: ['payment_method_id' => null], newValues: ['payment_method_id' => $data['payment_method_id']],
        );

        return back()->with('success', 'تم تحديد طريقة الدفع للمصروف مع حفظ أثر التعديل.');
    }

    private function visible(Request $request): Builder
    {
        $locationId = $this->resolvedLocationId($request);

        return Expense::query()->when($locationId, fn ($query) => $query->where('location_id', $locationId));
    }

    /** What the form offers: the kinds, and where the money can come from. */
    private function choices(Request $request, ?int $locationId): array
    {
        $locations = $this->visibleLocations($request);
        $locationId ??= $locations->count() === 1 ? (int) $locations->first()->id : null;

        return [
            'categories' => ExpenseCategory::active()->orderBy('sort_order')->orderBy('name')->get(),
            'paymentMethods' => PaymentMethod::active()->orderBy('sort_order')->get(),
            'drawers' => CashSession::query()->with(['employee', 'location'])->where('status', 'open')
                ->whereIn('location_id', $locations->pluck('id')->push($locationId)->filter())->latest('opened_at')->get(),
            'locations' => $locations,
            'locationId' => $locationId,
        ];
    }

    private function assertExpenseVisible(Request $request, Expense $expense): void
    {
        $user = $request->user();

        if ($user->isAdmin() || $user->can('expenses.view_all_locations')) {
            return;
        }

        abort_unless((int) ($user->primaryLocation()?->id ?? 0) === (int) $expense->location_id, 403);
    }

    private function enforcedLocationId(Request $request, mixed $requested): int
    {
        $user = $request->user();

        if ($user->isAdmin() || $user->can('expenses.view_all_locations')) {
            $id = (int) $requested;
            abort_unless($id > 0 && Location::query()->active()->whereKey($id)->exists(), 422, 'الموقع غير صالح.');
            return $id;
        }

        $id = (int) ($user->primaryLocation()?->id ?? 0);
        abort_unless($id > 0, 422, 'لا يوجد موقع رئيسي مرتبط بالمستخدم.');
        return $id;
    }

    private function resolvedLocationId(Request $request): ?int
    {
        $user = $request->user();

        if ($user->isAdmin() || $user->can('expenses.view_all_locations')) {
            return $request->filled('location_id') ? $request->integer('location_id') : null;
        }

        $id = (int) ($user->primaryLocation()?->id ?? 0);
        return $id > 0 ? $id : null;
    }

    private function visibleLocations(Request $request)
    {
        $user = $request->user();

        return ($user->isAdmin() || $user->can('expenses.view_all_locations'))
            ? Location::query()->active()->orderBy('name')->get()
            : collect();
    }
}
