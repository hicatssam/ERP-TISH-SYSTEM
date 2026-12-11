<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders',function(Blueprint $table) {
            $table->enum('payment_arrangement',[
                'pay_now',
                'deposit',
                'partial_payment',
                'pay_on_pickup',
                'pending_verification',
                'on_account',
                'complimentary',
            ])->default('pay_now')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('orders')
            ->where('payment_arrangement','complimentary')->exists()) {
            throw new RuntimeException(
                'Cannot remove complimentary arrangement with existing orders.'
            );
        }

        Schema::table('orders',function(Blueprint $table) {
            $table->enum('payment_arrangement',[
                'pay_now',
                'deposit',
                'partial_payment',
                'pay_on_pickup',
                'pending_verification',
                'on_account',
            ])->default('pay_now')->change();
        });
    }
};
