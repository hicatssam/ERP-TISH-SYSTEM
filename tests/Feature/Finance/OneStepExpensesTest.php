<?php

namespace Tests\Feature\Finance;

use App\Models\AccountingAccount;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Module;
use App\Services\Finance\DailyCashReconciliationService;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SellsAtTheRestaurant;
use Tests\TestCase;

/** Fuel, bills, money from the drawer and setting the project up: written once, counted in the right place. */
class OneStepExpensesTest extends TestCase
{
    use RefreshDatabase;
    use SellsAtTheRestaurant;

    private const DECEMBER = ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->openRestaurant();
        foreach (['expenses', 'accounting', 'cash_sessions', 'financial', 'payments'] as $code) {
            Module::query()->updateOrCreate(['code' => $code], ['name' => $code, 'type' => 'core', 'is_active' => true]);
        }
        app(ModuleService::class)->invalidate();
        foreach (['expenses.view', 'expenses.create', 'expenses.approve', 'expenses.approve_own', 'expenses.post', 'expenses.void', 'expense_categories.manage',
            'reports.export', 'financial.cash.close', 'accounting.reports.view', 'costing.view'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        foreach (['cash_sessions.open_own', 'cash_sessions.close_own'] as $name) {
            Role::findByName('Cashier', 'web')->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
    }

    private function kind(string $code): ExpenseCategory
    {
        return ExpenseCategory::query()->where('code', $code)->firstOrFail();
    }

    private function write(string $kind, float $amount, string $source, array $with = [])
    {
        return $this->actingAs($this->admin)->post(route('costing.expenses.store'), $with + ['location_id' => $this->branch->id,
            'expense_category_id' => $this->kind($kind)->id, 'amount' => $amount, 'source' => $source, 'expense_date' => '2026-12-24']);
    }

    private function balance(string $code): float
    {
        return round((float) DB::table('accounting_journal_lines as line')->join('accounting_accounts as account', 'account.id', '=', 'line.accounting_account_id')
            ->where('account.code', $code)->sum(DB::raw('line.debit - line.credit')), 2);
    }

    private function of(string $kind): string
    {
        return AccountingAccount::query()->findOrFail($this->kind($kind)->accounting_account_id)->code;
    }

    private function openShift(float $opening = 100): CashSession
    {
        $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.shift.start'), ['location_id' => $this->branch->id, 'opening_balance' => $opening])->assertOk();

        return CashSession::query()->sole();
    }

    private function spend(float $amount, ?string $key = null)
    {
        return $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.shift.expense'), ['location_id' => $this->branch->id, 'amount' => $amount,
            'expense_category_id' => $this->kind('CLEANING')->id, 'description' => 'أكياس', 'request_key' => $key ?? (string) Str::uuid()]);
    }

    #[Test]
    public function an_expense_is_in_the_books_with_one_save_and_each_kind_has_its_line(): void
    {
        $this->write('FUEL', 120, 'method:'.$this->cash->id)->assertSessionHasNoErrors()->assertRedirect(route('costing.expenses.index'));
        $this->write('ELECTRICITY', 80, 'method:'.$this->bank->id, ['description' => 'فاتورة كهرباء'])->assertSessionHasNoErrors();
        $this->write('FUEL', 30, 'owner')->assertSessionHasNoErrors();

        $this->assertSame(['posted'], Expense::query()->get()->map->statusValue()->unique()->values()->all());
        $this->assertNotSame($this->of('FUEL'), $this->of('ELECTRICITY'));
        $this->assertSame([150.0, 80.0, 0.0], [$this->balance($this->of('FUEL')), $this->balance($this->of('ELECTRICITY')), $this->balance('6000')]);
        // From the till, from the bank, and what the owner put in.
        $this->assertSame([-120.0, -80.0, -30.0], [$this->balance('1000'), $this->balance('1010'), $this->balance('3000')]);
        $this->assertSame(120.0, app(DailyCashReconciliationService::class)->forDay($this->branch->id, '2026-12-24')['components']['expenses']);
        $this->assertSame(0, app(DailyCashReconciliationService::class)->forDay($this->branch->id, '2026-12-24')['unclassified_expenses']);

        // One branch: the form already carries it.
        $this->get(route('costing.expenses.index'))->assertOk()->assertSee('name="location_id" value="'.$this->branch->id.'"', false);
        $page = $this->get(route('costing.expenses.index'))->assertOk()->assertSee('₪230')->assertSee('من مال صاحب المشروع');
        $this->assertSame([150.0, 80.0], $page->viewData('kinds')->pluck('amount')->values()->all());
        $this->assertSame(30.0, $page->viewData('owner'));
        $this->get(route('accounting.books.statements', ['from' => '2026-12-01', 'to' => '2026-12-24']))->assertOk()->assertSee('مصروف محروقات')->assertSee('مصروف كهرباء');
        $this->assertSame(-230.0, (float) $this->get(route('costing.profitability', self::DECEMBER))->assertOk()->viewData('summary')['books']['net']);
        foreach (['xlsx', 'pdf', 'print'] as $format) {
            $this->get(route('reports.native.export', ['report' => 'expenses', 'format' => $format]))->assertOk();
        }
    }

    #[Test]
    public function setting_the_project_up_is_kept_apart_from_the_profit_of_the_month(): void
    {
        // Paid in August, before the first month was opened here.
        $this->write('SETUP-EQUIPMENT', 9000, 'owner', ['expense_date' => '2026-08-15'])->assertSessionHasNoErrors()
            ->assertRedirect(route('costing.expenses.index', ['kind' => 'setup']));
        $this->write('SETUP-DECOR', 1000, 'method:'.$this->bank->id)->assertSessionHasNoErrors();
        $this->write('FUEL', 50, 'owner')->assertSessionHasNoErrors();

        $setup = $this->get(route('costing.expenses.index', ['kind' => 'setup']))->assertOk()->assertSee('15/08/2026');
        $this->assertSame([10000.0, 9000.0], [$setup->viewData('total'), $setup->viewData('owner')]);
        $this->assertSame(50.0, $this->get(route('costing.expenses.index'))->assertOk()->viewData('total'));

        $profit = $this->get(route('costing.profitability', self::DECEMBER))->assertOk();
        $this->assertSame(-50.0, (float) $profit->viewData('summary')['books']['net']);
        $this->assertSame(['محروقات'], $profit->viewData('expenseBreakdown')->pluck('name')->all());
        $this->assertSame('asset', AccountingAccount::query()->where('code', $this->of('SETUP-EQUIPMENT'))->value('type'));
        $position = $this->get(route('accounting.books.statements', ['from' => '2026-12-01', 'to' => '2026-12-24']))->assertOk()->viewData('report')['position'];
        $this->assertSame([900000, 0], [$position['assets'], $position['difference']]);

        // An expense of a month that is not open is still refused: only the set-up may be written late.
        $this->write('FUEL', 5, 'owner', ['expense_date' => '2026-08-15'])->assertSessionHasErrors('financial_period');
        $this->assertSame(3, Expense::query()->count());
    }

    #[Test]
    public function money_from_the_drawer_is_not_a_shortage_of_the_cashier(): void
    {
        $session = $this->openShift();
        $this->spend(15)->assertForbidden();
        Role::findByName('Cashier', 'web')->givePermissionTo('restaurant_pos.drawer_expense');
        $this->sale();                                                      // 35 in cash
        $key = (string) Str::uuid();
        $this->spend(15, $key)->assertOk()->assertJsonPath('state.spent', 15);
        $this->spend(15, $key)->assertOk()->assertJsonPath('state.spent', 15);
        $expense = Expense::query()->sole();
        $this->assertSame(['submitted', 0.0], [$expense->statusValue(), $this->balance('1000') - 35.0]);

        // The manager agrees with one tap.
        $this->actingAs($this->admin)->get(route('costing.expenses.index'))->assertOk()->assertSee('بانتظار موافقة المدير (1)')->assertSee('درج كاشير الصباح');
        $this->post(route('costing.expenses.review', $expense), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('posted', $expense->fresh()->statusValue());
        $this->assertSame([15.0, 20.0], [$this->balance($this->of('CLEANING')), $this->balance('1000')]);

        // The manager writes one from the same drawer, and one by mistake.
        $this->write('FUEL', 20, 'drawer:'.$session->id)->assertSessionHasNoErrors();
        $this->write('FUEL', 500, 'drawer:'.$session->id)->assertSessionHasNoErrors();
        $wrong = Expense::query()->latest('id')->first();
        $this->post(route('costing.expenses.void', $wrong), ['reason' => 'كتبتها غلط', 'mistake' => 1])->assertSessionHasNoErrors();
        $this->assertSame([0.0, 20.0], [$this->balance('1000'), $this->balance($this->of('FUEL'))]);
        $this->assertSame(35.0, app(DailyCashReconciliationService::class)->forDay($this->branch->id, '2026-12-24')['components']['expenses']);

        $this->spend(10)->assertOk()->assertJsonPath('state.spent', 45);

        // One the manager refuses is owed by the cashier again, and cannot come back once the drawer is counted.
        $this->spend(3)->assertOk()->assertJsonPath('state.spent', 48);
        $refused = Expense::query()->latest('id')->first();
        $this->actingAs($this->admin)->post(route('costing.expenses.review', $refused), ['decision' => 'reject', 'reason' => 'بدون فاتورة'])->assertSessionHasNoErrors();
        $this->put(route('costing.expenses.update', $refused), ['location_id' => $this->branch->id, 'expense_category_id' => $refused->expense_category_id,
            'amount' => 3, 'source' => 'drawer:'.$session->id, 'expense_date' => '2026-12-24'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $refused->fresh()->statusValue());
        $closed = $this->actingAs($this->cashier->fresh())->postJson(route('restaurant.pos.shift.end'), ['location_id' => $this->branch->id, 'actual_cash' => 90, 'unpaid_seen' => 0])
            ->assertOk()->json('closed');
        $this->assertEquals(['expected' => 90, 'expenses' => 45, 'actual' => 90, 'variance' => 0], $closed);
        $this->actingAs($this->admin)->get(route('cash-sessions.report', $session))->assertOk()->assertSee('مصروفات من الدرج')->assertSee('45.00');

        // The day waits for the expense nobody has agreed to yet.
        $day = ['location_id' => $this->branch->id, 'date' => '2026-12-24', 'opening_balance' => 100, 'actual_closing' => 90];
        $this->post(route('daily-cash.close'), $day)->assertSessionHasErrors(['cash' => 'يوجد مصروف خرج من الدرج وينتظر موافقة المدير. وافق عليه من صفحة المصروفات ثم أقفل اليوم.']);
        $this->post(route('costing.expenses.review', Expense::query()->where('status', 'submitted')->sole()), ['decision' => 'approve'])->assertSessionHasNoErrors();

        // A counted drawer does not change afterwards.
        $this->post(route('costing.expenses.submit', $refused))->assertSessionHasErrors('source');
        $this->write('FUEL', 5, 'drawer:'.$session->id)->assertSessionHasErrors('source');
        $this->post(route('costing.expenses.void', $expense), ['reason' => 'غلط', 'mistake' => 1])->assertSessionHasErrors('reason');
        $this->post(route('costing.expenses.void', $expense), ['reason' => 'رجعوا المبلغ', 'mistake' => 0])->assertSessionHasNoErrors();
        $this->assertSame(15.0, $this->balance('1160'));
        $this->post(route('daily-cash.close'), $day)->assertSessionHasNoErrors();
    }

    #[Test]
    public function whoever_may_not_approve_leaves_it_waiting(): void
    {
        $clerk = $this->person('موظف المكتب');
        $clerk->givePermissionTo(['expenses.view', 'expenses.create']);
        $this->actingAs($clerk)->post(route('costing.expenses.store'), ['expense_category_id' => $this->kind('RENT')->id, 'amount' => 700,
            'source' => 'method:'.$this->bank->id, 'expense_date' => '2026-12-24'])->assertSessionHasNoErrors();
        $rent = Expense::query()->sole();
        $this->assertSame(['submitted', 0.0], [$rent->statusValue(), $this->balance('1010')]);
        $this->get(route('costing.expenses.index'))->assertOk()->assertDontSee('>موافقة<', false);
        $this->post(route('costing.expenses.review', $rent), ['decision' => 'approve'])->assertForbidden();
        $this->post(route('costing.expenses.store'), ['expense_category_id' => $this->kind('RENT')->id, 'amount' => 1, 'expense_date' => '2026-12-24'])->assertSessionHasErrors('source');
    }

    #[Test]
    public function a_new_kind_needs_only_a_name_and_a_used_one_does_not_change_sides(): void
    {
        $this->actingAs($this->admin)->post(route('costing.expense-categories.store'), ['name' => 'صيانة المولد', 'classification' => 'maintenance'])->assertSessionHasNoErrors();
        $kind = ExpenseCategory::query()->where('name', 'صيانة المولد')->sole();
        $this->write($kind->code, 60, 'owner')->assertSessionHasNoErrors();
        $this->put(route('costing.expense-categories.update', $kind), ['name' => 'صيانة المولد', 'classification' => 'setup'])->assertSessionHasErrors('classification');
        $this->put(route('costing.expense-categories.update', $kind), ['name' => 'المولد', 'classification' => 'utilities'])->assertSessionHasNoErrors();
        $this->assertSame('مصروف المولد', AccountingAccount::query()->where('code', $this->of($kind->code))->value('name'));
        $this->assertSame(60.0, $this->balance($this->of($kind->code)));
    }
}
