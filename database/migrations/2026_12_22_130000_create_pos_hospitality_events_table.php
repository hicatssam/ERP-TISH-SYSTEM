<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'pos_hospitality_events',
            function (Blueprint $table): void {
                $table->id();

                $table->uuid('operation_token')->unique();
                $table->char('request_hash', 64);

                $table->foreignId('order_id')
                    ->constrained('orders')
                    ->restrictOnDelete();

                $table->foreignId('invoice_id')
                    ->constrained('invoices')
                    ->restrictOnDelete();

                $table->foreignId('order_item_id')
                    ->nullable()
                    ->constrained('order_items')
                    ->restrictOnDelete();

                $table->foreignId('actor_id')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->string('mode', 32);
                $table->string('reason', 300);

                $table->unsignedBigInteger(
                    'gross_before_cents'
                );

                $table->unsignedBigInteger(
                    'gross_after_cents'
                );

                $table->unsignedBigInteger(
                    'hospitality_before_cents'
                );

                $table->unsignedBigInteger(
                    'hospitality_after_cents'
                );

                $table->unsignedBigInteger(
                    'net_before_cents'
                );

                $table->unsignedBigInteger(
                    'net_after_cents'
                );

                $table->json('metadata')->nullable();

                $table->timestamp('created_at')
                    ->useCurrent();

                $table->index([
                    'order_id', 'created_at'
                ]);

                $table->index([
                    'actor_id', 'created_at'
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'pos_hospitality_events'
        );
    }
};
