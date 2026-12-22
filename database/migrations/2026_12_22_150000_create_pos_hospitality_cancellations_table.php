<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'pos_hospitality_cancellations',
            function (Blueprint $table): void {
                $table->id();

                $table->uuid('operation_token');

                $table->foreignId('order_id')
                    ->constrained('orders')
                    ->restrictOnDelete();

                $table->foreignId('actor_id')
                    ->constrained('users')
                    ->restrictOnDelete();

                $table->timestamp('created_at')
                    ->useCurrent();

                $table->unique(
                    ['order_id', 'operation_token'],
                    'pos_hospitality_cancel_order_token_unique'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'pos_hospitality_cancellations'
        );
    }
};
