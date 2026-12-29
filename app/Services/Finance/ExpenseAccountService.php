<?php

namespace App\Services\Finance;

use App\Enums\ExpenseCategoryType;
use App\Models\AccountingAccount;
use App\Models\ExpenseCategory;
use Illuminate\Support\Facades\DB;

/** Every kind of expense has a line of its own in the income statement; what the project was set up with is an asset. */
class ExpenseAccountService
{
    public const GENERAL = '6000';
    private const SALARIES = '6100';

    public function for(ExpenseCategory $category): AccountingAccount
    {
        return DB::transaction(function () use ($category): AccountingAccount {
            $locked = ExpenseCategory::query()->lockForUpdate()->findOrFail($category->id);
            if ($locked->accounting_account_id) {
                return AccountingAccount::query()->findOrFail($locked->accounting_account_id);
            }
            $setup = $locked->classification === ExpenseCategoryType::Setup;
            $account = $locked->classification === ExpenseCategoryType::Payroll
                ? AccountingAccount::query()->where('code', self::SALARIES)->firstOrFail()
                : $this->open($locked->name, $setup);
            $locked->update(['accounting_account_id' => $account->id]);

            return $account;
        });
    }

    /** The statement calls the kind by the name it has now. Shared accounts keep theirs. */
    public function rename(ExpenseCategory $category): void
    {
        AccountingAccount::query()->whereKey($category->accounting_account_id)->whereNotIn('code', [self::GENERAL, self::SALARIES])
            ->update(['name' => $this->name($category->name, $category->isSetup())]);
    }

    private function name(string $name, bool $setup): string
    {
        return ($setup ? 'تأسيس: ' : 'مصروف ').$name;
    }

    private function open(string $name, bool $setup): AccountingAccount
    {
        // Locking the general account keeps two new kinds from taking the same number.
        $general = AccountingAccount::query()->where('code', self::GENERAL)->lockForUpdate()->firstOrFail();
        [$first, $last] = $setup ? [1501, 1599] : [6001, 6099];
        $taken = AccountingAccount::query()->whereBetween('code', [(string) $first, (string) $last])->pluck('code')->all();
        for ($code = $first; $code <= $last; $code++) {
            if (! in_array((string) $code, $taken, true)) {
                return AccountingAccount::query()->create(['code' => (string) $code, 'name' => $this->name($name, $setup),
                    'type' => $setup ? 'asset' : 'expense', 'is_active' => true, 'is_system' => true]);
            }
        }
        abort_if($setup, 422, 'بلغ عدد أنواع التأسيس الحد الأقصى.');

        return $general;
    }
}
