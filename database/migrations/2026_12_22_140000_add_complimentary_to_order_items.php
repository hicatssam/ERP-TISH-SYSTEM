<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('is_complimentary')
                ->default(false);
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->boolean('is_complimentary')
                ->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('is_complimentary');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('is_complimentary');
        });
    }
};
