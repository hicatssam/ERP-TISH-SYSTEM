<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ACCOUNTS = [
        ['2450', 'مستحقات قنوات البيع', 'liability'],
        ['6450', 'عمولات قنوات البيع', 'expense'],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'sales_channel_reference')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('sales_channel_reference', 60)->nullable();
                $table->index(['sales_channel_id', 'sales_channel_reference'], 'orders_channel_reference_index');
            });
        }
        if (! Schema::hasColumn('accounting_vouchers', 'sales_channel_id')) {
            Schema::table('accounting_vouchers', fn (Blueprint $table) => $table->foreignId('sales_channel_id')
                ->nullable()->constrained('sales_channels')->restrictOnDelete());
        }
        if (! Schema::hasTable('sales_channel_commissions')) {
            Schema::create('sales_channel_commissions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sales_channel_id')->constrained('sales_channels')->restrictOnDelete();
                $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
                $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
                // What the order added to the debt; a correction or a cancellation is a row of its own, below zero when it lowers it.
                $table->decimal('amount', 14, 2);
                $table->date('entry_date');
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->index(['sales_channel_id', 'location_id', 'entry_date'], 'channel_commissions_lookup');
            });
        }
        foreach (self::ACCOUNTS as [$code, $name, $type]) {
            DB::table('accounting_accounts')->insertOrIgnore(['code' => $code, 'name' => $name, 'type' => $type, 'subtype' => null,
                'is_active' => true, 'is_system' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // The accounts and what was booked on them stay in the books.
        if (Schema::hasTable('sales_channel_commissions') && ! DB::table('sales_channel_commissions')->exists()) {
            Schema::drop('sales_channel_commissions');
        }
    }
};
