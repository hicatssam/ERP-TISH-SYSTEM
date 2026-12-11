<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dateTime(
                'customer_payment_retry_used_at'
            )->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {

            $table->foreignId('retry_of_payment_id')
                ->nullable()
                ->constrained('payments')
                ->restrictOnDelete();

            $table->unique(
                'retry_of_payment_id',
                'payments_retry_original_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['retry_of_payment_id']);
            $table->dropUnique('payments_retry_original_unique');
            $table->dropColumn('retry_of_payment_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('customer_payment_retry_used_at');
        });
    }
};
