<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {

            $table->foreignId('incoming_bank_transfer_id')
                ->nullable()
                ->constrained('incoming_bank_transfers')
                ->restrictOnDelete();

            $table->unique(
                'incoming_bank_transfer_id',
                'payments_incoming_transfer_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {

            $table->dropForeign([
                'incoming_bank_transfer_id'
            ]);

            $table->dropUnique(
                'payments_incoming_transfer_unique'
            );

            $table->dropColumn(
                'incoming_bank_transfer_id'
            );
        });
    }
};
