<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_followup_notes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('author_name');
            $table->text('body');
            $table->boolean('print_on_invoice')->default(false);
            $table->uuid('request_token');
            $table->timestamps();

            $table->unique(['order_id', 'request_token']);
            $table->index(['order_id', 'print_on_invoice']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_followup_notes');
    }
};
