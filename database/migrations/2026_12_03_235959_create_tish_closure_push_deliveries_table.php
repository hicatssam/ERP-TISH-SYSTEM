<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tish_closure_push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_id');
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('created_by');
            $table->date('send_date');
            $table->date('closure_date');
            $table->string('notice_type',20);
            $table->string('status',20);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamps();

            $table->unique(
                ['subscription_id','send_date','closure_date'],
                'tish_closure_delivery_unique'
            );

            $table->index(['location_id','created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tish_closure_push_deliveries');
    }
};
