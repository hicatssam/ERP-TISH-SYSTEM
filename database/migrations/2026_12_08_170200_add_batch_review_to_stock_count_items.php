<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn(
            'stock_count_items', 'batch_review'
        )) {
            Schema::table(
                'stock_count_items',
                function (Blueprint $table) {
                    $table->json('batch_review')->nullable();
                }
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn(
            'stock_count_items', 'batch_review'
        )) {
            Schema::table(
                'stock_count_items',
                function (Blueprint $table) {
                    $table->dropColumn('batch_review');
                }
            );
        }
    }
};
