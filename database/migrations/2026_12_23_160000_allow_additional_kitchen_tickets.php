<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kitchen_tickets', function (Blueprint $table) {
            $table->index(
                ['order_id', 'kitchen_station_id'],
                'kt_order_station_idx'
            );
        });

        Schema::table('kitchen_tickets', function (Blueprint $table) {
            $table->dropUnique('kt_order_station_uq');
        });
    }

    public function down(): void
    {
        $duplicates = DB::table('kitchen_tickets')
            ->select('order_id', 'kitchen_station_id')
            ->groupBy('order_id', 'kitchen_station_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new \RuntimeException(
                'Cannot restore single-ticket constraint: additional tickets exist.'
            );
        }

        Schema::table('kitchen_tickets', function (Blueprint $table) {
            $table->unique(
                ['order_id', 'kitchen_station_id'],
                'kt_order_station_uq'
            );
        });

        Schema::table('kitchen_tickets', function (Blueprint $table) {
            $table->dropIndex('kt_order_station_idx');
        });
    }
};
