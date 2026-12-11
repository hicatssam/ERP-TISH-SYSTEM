<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('customer_evidence_mode', 20)->nullable();
            $table->string('sender_account_last4', 4)->nullable();
            $table->dateTime('claimed_transfer_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'customer_evidence_mode',
                'sender_account_last4',
                'claimed_transfer_at',
            ]);
        });
    }
};
