<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const TYPES = [
        ['FUEL', 'محروقات', 'operating'],
        ['GAS', 'غاز', 'operating'],
        ['ELECTRICITY', 'كهرباء', 'utilities'],
        ['WATER', 'مياه', 'utilities'],
        ['INTERNET', 'إنترنت واتصالات', 'utilities'],
        ['RENT', 'إيجار', 'occupancy'],
        ['MAINTENANCE', 'صيانة', 'maintenance'],
        ['TRANSPORT', 'نقل ومواصلات', 'operating'],
        ['CLEANING', 'نظافة', 'operating'],
        ['MARKETING', 'دعاية وتسويق', 'selling'],
        ['FEES', 'رسوم ورخص سنوية', 'administrative'],
        ['OTHER', 'مصاريف أخرى', 'other'],
        ['SETUP-DECOR', 'ديكور وتشطيب', 'setup'],
        ['SETUP-EQUIPMENT', 'معدات وأجهزة', 'setup'],
        ['SETUP-FURNITURE', 'أثاث وطاولات', 'setup'],
        ['SETUP-LICENSE', 'رخص ورسوم التأسيس', 'setup'],
        ['SETUP-OTHER', 'تأسيس آخر', 'setup'],
    ];

    public function up(): void
    {
        $this->add('expense_categories', 'accounting_account_id', fn (Blueprint $table) => $table->foreignId('accounting_account_id')
            ->nullable()->constrained('accounting_accounts')->restrictOnDelete());
        $this->add('expenses', 'paid_by_owner', fn (Blueprint $table) => $table->boolean('paid_by_owner')->default(false));
        $this->add('expenses', 'cash_session_id', fn (Blueprint $table) => $table->foreignId('cash_session_id')
            ->nullable()->constrained('cash_sessions')->restrictOnDelete());
        $this->add('expenses', 'entered_by_mistake', fn (Blueprint $table) => $table->boolean('entered_by_mistake')->default(false));
        $this->add('expenses', 'request_key', fn (Blueprint $table) => $table->uuid('request_key')->nullable()->unique());
        $this->add('cash_sessions', 'cash_expenses', fn (Blueprint $table) => $table->decimal('cash_expenses', 12, 2)->default(0));

        foreach (self::TYPES as $order => [$code, $name, $classification]) {
            if (! DB::table('expense_categories')->where('code', $code)->orWhere('name', $name)->exists()) {
                DB::table('expense_categories')->insert(['code' => $code, 'name' => $name, 'classification' => $classification,
                    'is_active' => true, 'is_system' => false, 'sort_order' => ($order + 1) * 5, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // Nobody receives it here: the manager gives it to whoever may pay from the drawer.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('restaurant_pos.drawer_expense', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('expense_categories')->whereIn('code', array_column(self::TYPES, 0))->where('is_system', false)
            ->whereNotExists(fn ($query) => $query->from('expenses')->whereColumn('expenses.expense_category_id', 'expense_categories.id'))->delete();
        foreach ([['expense_categories', 'accounting_account_id', true], ['expenses', 'cash_session_id', true], ['expenses', 'request_key', false],
            ['expenses', 'paid_by_owner', false], ['expenses', 'entered_by_mistake', false], ['cash_sessions', 'cash_expenses', false]] as [$name, $column, $foreign]) {
            if (Schema::hasColumn($name, $column)) {
                Schema::table($name, function (Blueprint $table) use ($column, $foreign): void {
                    if ($foreign) {
                        $table->dropForeign([$column]);
                    }
                    if ($column === 'request_key') {
                        $table->dropUnique([$column]);
                    }
                    $table->dropColumn($column);
                });
            }
        }
        Permission::query()->where('name', 'restaurant_pos.drawer_expense')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function add(string $table, string $column, Closure $define): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $define);
        }
    }
};
