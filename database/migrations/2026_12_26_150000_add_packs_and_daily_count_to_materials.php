<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'pack_size')) {
            Schema::table('products', function (Blueprint $table): void {
                // How the material lies on the shelf: a carton of 500 pieces, a bucket of 5 kg.
                $table->string('pack_unit', 20)->nullable();
                $table->decimal('pack_size', 12, 3)->nullable();
            });
        }

        if (! Schema::hasColumn('location_products', 'daily_count')) {
            Schema::table('location_products', function (Blueprint $table): void {
                // In the short daily count: yes, no, or decided by what the material costs (null).
                $table->boolean('daily_count')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('location_products', 'daily_count')) {
            Schema::table('location_products', fn (Blueprint $table) => $table->dropColumn('daily_count'));
        }

        if (Schema::hasColumn('products', 'pack_size')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['pack_unit', 'pack_size']));
        }
    }
};
