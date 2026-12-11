<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tish_meal_push_subscriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('location_id')
                ->constrained('locations')
                ->cascadeOnDelete();

            $table->string('endpoint_hash', 64);
            $table->text('endpoint');
            $table->text('p256dh');
            $table->text('auth_secret');

            $table->string('language', 5)->default('ar');

            $table->boolean('is_active')->default(true);
            $table->timestamp('consented_at');
            $table->timestamp('unsubscribed_at')->nullable();

            $table->timestamps();

            $table->unique(['location_id', 'endpoint_hash']);
            $table->index(['location_id', 'is_active']);
        });

        Schema::create('tish_meal_push_deliveries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('subscription_id')
                ->constrained('tish_meal_push_subscriptions')
                ->cascadeOnDelete();

            $table->date('service_date');
            $table->string('meal_period', 20);
            $table->string('event_type', 20);

            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['subscription_id', 'service_date', 'meal_period', 'event_type'],
                'tish_meal_delivery_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tish_meal_push_deliveries');
        Schema::dropIfExists('tish_meal_push_subscriptions');
    }
};
