<?php

use App\Models\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sales_channels', 'collected_by')) {
            Schema::table('sales_channels', fn (Blueprint $table) => $table->string('collected_by', 20)->default('restaurant'));
        }
        if (! Schema::hasColumn('orders', 'collected_by_channel')) {
            Schema::table('orders', fn (Blueprint $table) => $table->boolean('collected_by_channel')->default(false));
        }
        if (! Schema::hasColumn('sales_channel_commissions', 'kind')) {
            Schema::table('sales_channel_commissions', function (Blueprint $table): void {
                // commission, collection (the channel took the customer's money) or adjustment.
                $table->string('kind', 20)->default('commission');
                $table->string('note', 300)->nullable();
                $table->uuid('request_key')->nullable()->unique();
                $table->foreignId('sales_ledger_entry_id')->nullable()->unique()->constrained('sales_ledger_entries')->restrictOnDelete();
            });
            Schema::table('sales_channel_commissions', fn (Blueprint $table) => $table->unsignedBigInteger('order_id')->nullable()->change());
        }
        // Never active, so no screen offers it: only an order its channel collected uses it.
        DB::table('payment_methods')->insertOrIgnore(['name' => 'Sales channel', 'name_ar' => 'قبضتها قناة البيع',
            'code' => PaymentMethod::SALES_CHANNEL, 'type' => 'other', 'is_active' => false, 'requires_verification' => false,
            'requires_reference' => false, 'sort_order' => 999, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // What was recorded on the channels' accounts stays.
    }
};
