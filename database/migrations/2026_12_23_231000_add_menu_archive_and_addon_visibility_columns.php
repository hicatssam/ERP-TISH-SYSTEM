<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RestaurantMenuController reads and writes these columns, but no migration
 * created them. Each one is guarded because production may already have it.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['show_as_addon_qr', 'show_as_addon_pos'] as $column) {
            if (! Schema::hasColumn('restaurant_menu_items', $column)) {
                Schema::table('restaurant_menu_items', function (Blueprint $table) use ($column) {
                    $table->boolean($column)->default(true);
                });
            }
        }

        if (! Schema::hasColumn('restaurant_menu_items', 'menu_archived_at')) {
            Schema::table('restaurant_menu_items', function (Blueprint $table) {
                $table->timestamp('menu_archived_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: the columns may predate this migration and
        // dropping them would silently restore archived menu items.
    }
};
