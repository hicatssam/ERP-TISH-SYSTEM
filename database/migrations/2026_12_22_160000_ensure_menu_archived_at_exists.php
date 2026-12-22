<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn(
            'restaurant_menu_items',
            'menu_archived_at'
        )) {
            Schema::table(
                'restaurant_menu_items',
                function (Blueprint $table): void {
                    $table->timestamp('menu_archived_at')
                        ->nullable();
                }
            );
        }
    }

    public function down(): void
    {
        // Preserve archive history and pre-existing production columns.
        // This compatibility migration is intentionally non-destructive.
    }
};
