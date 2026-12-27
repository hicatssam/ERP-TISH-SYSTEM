<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tish_order_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1 to 5
            $table->json('reasons')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['location_id', 'created_at']);
        });

        Schema::table('tish_push_subscriptions', function (Blueprint $table): void {
            $table->timestamp('feedback_asked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tish_push_subscriptions', fn (Blueprint $table) => $table->dropColumn('feedback_asked_at'));
        Schema::dropIfExists('tish_order_feedback');
    }
};
