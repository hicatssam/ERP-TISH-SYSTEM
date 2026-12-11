<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incoming_bank_transfers', function (Blueprint $table) {

            $table->string('bank_reference', 120)->nullable();

            $table->string('sender_account_last4', 4)->nullable();

            $table->unique(
                ['location_payment_account_id', 'bank_reference'],
                'incoming_account_bank_ref_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('incoming_bank_transfers', function (Blueprint $table) {

            $table->dropUnique(
                'incoming_account_bank_ref_unique'
            );

            $table->dropColumn([
                'bank_reference',
                'sender_account_last4',
            ]);
        });
    }
};
