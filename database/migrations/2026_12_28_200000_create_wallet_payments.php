<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_payments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('phone_hint', 20);
            $table->string('status', 20);
            $table->string('provider_reference', 190)->nullable()->unique();
            $table->unsignedTinyInteger('wrong_codes')->default(0);
            $table->string('reason', 40)->nullable();
            $table->timestamp('code_sent_at')->nullable();
            $table->timestamp('charged_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments')->nullOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'status']);
            $table->index(['location_id', 'status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_payments');
    }
};
