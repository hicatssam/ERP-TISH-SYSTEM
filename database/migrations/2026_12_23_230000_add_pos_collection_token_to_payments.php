<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->uuid('pos_collection_token')->nullable();
            $table->string('pos_collection_hash', 64)->nullable();

            $table->unique(
                ['order_type', 'order_id', 'pos_collection_token'],
                'payments_pos_collection_token_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(
                'payments_pos_collection_token_unique'
            );

            $table->dropColumn([
                'pos_collection_token',
                'pos_collection_hash',
            ]);
        });
    }
};
